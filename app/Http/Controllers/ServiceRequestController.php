<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ServiceRequestController extends Controller
{
    public function create(Request $request): Response
    {
        $type = $request->query('type');

        return Inertia::render('Services/Create', [
            'types' => ServiceRequest::TYPES,
            'selectedType' => is_string($type) && array_key_exists($type, ServiceRequest::TYPES) ? $type : 'thesis_build',
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', Rule::in(array_keys(ServiceRequest::TYPES))],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{7,30}$/'],
            'details' => ['required', 'string', 'min:10', 'max:5000'],
            'attachment' => ['nullable', 'file', 'max:10240', 'mimes:pdf,zip,doc,docx,txt,png,jpg,jpeg'],
        ]);

        $path = null;

        if ($request->hasFile('attachment')) {
            $stored = Storage::disk('s3')->putFile('service-requests', $request->file('attachment'));
            $path = $stored ?: null;
        }

        $serviceRequest = ServiceRequest::create([
            'type' => $validated['type'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'details' => $validated['details'],
            'attachment_path' => $path,
            'token' => Str::random(40),
        ]);

        $this->ensureClientAccount($serviceRequest->email);

        $url = route('services.show', $serviceRequest->token);

        try {
            Mail::raw(
                "We received your request ({$serviceRequest->typeLabel()}).\n\nTrack its status here:\n{$url}\n\nKeep this link private. Anyone with it can view your request.",
                fn ($message) => $message->to($serviceRequest->email)->subject('We received your request')
            );

            $admins = User::where('is_admin', true)->pluck('email')->all();

            if ($admins) {
                Mail::raw(
                    "New request: {$serviceRequest->typeLabel()}\nFrom: {$serviceRequest->email}\n\n{$serviceRequest->details}",
                    fn ($message) => $message->to($admins)->subject('New service request')
                );
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('services.show', $serviceRequest->token)->with('submitted', true);
    }

    private function ensureClientAccount(string $email): void
    {
        try {
            $email = Str::lower($email);

            if (User::whereRaw('lower(email) = ?', [$email])->exists()) {
                return;
            }

            $base = substr(preg_replace('/[^a-z0-9]/', '', Str::before($email, '@')), 0, 6) ?: 'user';
            $username = $base;
            $suffix = 2;

            while (User::where('username', $username)->exists()) {
                $username = $base.$suffix++;
            }

            $password = Str::password(12, symbols: false);

            $user = new User([
                'name' => Str::before($email, '@'),
                'email' => $email,
                'password' => $password,
            ]);
            $user->forceFill(['username' => $username, 'email_verified_at' => now()])->save();

            Mail::raw(
                "Your account on The Thesis Hub is ready.\n\nUsername: {$username}\n(You can also sign in with your email.)\nPassword: {$password}\n\nSign in here:\n".route('login')."\n\nChange your password from Profile after signing in.",
                fn ($message) => $message->to($email)->subject('Your Thesis Hub account')
            );
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function pay(Request $request, string $token): RedirectResponse
    {
        $serviceRequest = ServiceRequest::where('token', $token)->firstOrFail();

        // Only a quoted request can receive a payment proof
        abort_unless($serviceRequest->status === 'quoted', 422);

        $validated = $request->validate([
            'reference_no' => ['required', 'string', 'max:50'],
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $path = Storage::disk('s3')->putFile('service-requests/payments', $validated['proof']);

        if (! $path) {
            return back()->withErrors(['proof' => 'The proof could not be uploaded. Please try again.']);
        }

        $oldPath = $serviceRequest->payment_proof_path;

        $serviceRequest->update([
            'payment_reference' => $validated['reference_no'],
            'payment_proof_path' => $path,
            'payment_submitted_at' => now(),
            'status' => 'payment_submitted',
            'admin_note' => null,
        ]);

        if ($oldPath) {
            try {
                Storage::disk('s3')->delete($oldPath);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        try {
            $admins = User::where('is_admin', true)->pluck('email')->all();

            if ($admins) {
                Mail::raw(
                    "A client submitted payment proof.\n\nRequest: {$serviceRequest->typeLabel()}\nFrom: {$serviceRequest->email}\nReference: {$serviceRequest->payment_reference}\n\nReview it here:\n".route('admin.requests.show', $serviceRequest->id),
                    fn ($message) => $message->to($admins)->subject('Payment proof submitted')
                );
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('services.show', $serviceRequest->token)->with('status', 'Payment submitted.');
    }

    public function reschedule(Request $request, string $token): RedirectResponse
    {
        $serviceRequest = ServiceRequest::where('token', $token)->firstOrFail();

        abort_unless($serviceRequest->meeting_at, 422);

        $validated = $request->validate([
            'note' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $serviceRequest->update([
            'reschedule_requested_at' => now(),
            'reschedule_note' => $validated['note'],
        ]);

        try {
            $admins = User::where('is_admin', true)->pluck('email')->all();

            if ($admins) {
                Mail::raw(
                    "A client asked to reschedule.\n\nRequest: {$serviceRequest->typeLabel()}\nFrom: {$serviceRequest->email}\nPhone: {$serviceRequest->phone}\nCurrent time: {$serviceRequest->meetingAtLabel()}\n\nNote: {$validated['note']}\n\nSet a new time here:\n".route('admin.requests.show', $serviceRequest->id),
                    fn ($message) => $message->to($admins)->subject('Reschedule requested')
                );
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('services.show', $serviceRequest->token);
    }

    public function show(string $token): Response
    {
        $serviceRequest = ServiceRequest::where('token', $token)->firstOrFail();

        $review = Review::where('service_request_id', $serviceRequest->id)->first();

        $changes = $serviceRequest->changeRequests()
            ->latest('last_message_at')
            ->get()
            ->map(fn ($cr) => [
                'id' => $cr->id,
                'title' => $cr->title,
                'status' => $cr->status,
                'status_label' => $cr->statusLabel(),
                'type_label' => $cr->typeLabel(),
                'quote_amount' => $cr->quote_amount,
                'unread' => $cr->last_message_at !== null
                    && ($cr->customer_read_at === null || $cr->customer_read_at->lt($cr->last_message_at)),
            ])
            ->values();

        return Inertia::render('Services/Show', [
            'token' => $token,
            'submitted' => (bool) session('submitted'),
            'changes' => $changes,
            'payment' => [
                'qr_url' => config('portfolio.qr_path'),
                'wallet_label' => config('portfolio.wallet_label'),
            ],
            'serviceRequest' => [
                'type_label' => $serviceRequest->typeLabel(),
                'status' => $serviceRequest->status,
                'status_label' => $serviceRequest->statusLabel(),
                'details' => $serviceRequest->details,
                'email' => $serviceRequest->email,
                'phone' => $serviceRequest->phone,
                'meeting_url' => $serviceRequest->meeting_url,
                'meeting_at_label' => $serviceRequest->meetingAtLabel(),
                'reschedule_pending' => $serviceRequest->reschedule_requested_at !== null,
                'reschedule_note' => $serviceRequest->reschedule_note,
                'quote_amount' => $serviceRequest->quote_amount,
                'quote_note' => $serviceRequest->quote_note,
                'can_pay' => $serviceRequest->status === 'quoted',
                'can_request_change' => in_array($serviceRequest->status, ['paid', 'delivered'], true),
                'payment_reference' => $serviceRequest->payment_reference,
                'payment_note' => $serviceRequest->status === 'quoted' ? $serviceRequest->admin_note : null,
                'delivery_url' => $serviceRequest->status === 'delivered' ? $serviceRequest->delivery_url : null,
                'created_at' => $serviceRequest->created_at->toDayDateTimeString(),
                'can_review' => $serviceRequest->status === 'delivered' && ! $review,
                'review' => $review ? ['rating' => $review->rating, 'comment' => $review->comment, 'status' => $review->status] : null,
            ],
        ]);
    }
}
