<?php

namespace App\Http\Controllers;

use App\Models\ServiceRequest;
use App\Support\ChangeRequestNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ServiceChangeRequestController extends Controller
{
    public function store(Request $request, string $token): RedirectResponse
    {
        $serviceRequest = ServiceRequest::where('token', $token)->firstOrFail();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'min:10', 'max:2000'],
            'images' => ['nullable', 'array', 'max:4'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:3072', 'dimensions:max_width=5000,max_height=5000'],
        ]);

        $urls = $this->storeImages($request);

        $changeRequest = DB::transaction(function () use ($serviceRequest, $validated, $urls) {
            $changeRequest = $serviceRequest->changeRequests()->create([
                'title' => $validated['title'],
                'status' => 'pending',
                'last_message_at' => now(),
                'customer_read_at' => now(),
            ]);

            $changeRequest->messages()->create([
                'user_id' => null,
                'is_admin' => false,
                'body' => $validated['body'],
                'image_urls' => $urls ?: null,
            ]);

            return $changeRequest;
        });

        ChangeRequestNotifier::toAdmins(
            'New change request',
            "{$serviceRequest->email} sent a new change request: \"{$validated['title']}\"\n\n"
            .Str::limit($validated['body'], 300)
            ."\n\nOpen it here:\n".route('admin.change-requests.show', $changeRequest)
        );

        return redirect()->route('services.changes.show', [$token, $changeRequest->id]);
    }

    public function show(string $token, int $changeRequestId): Response
    {
        $serviceRequest = ServiceRequest::where('token', $token)->firstOrFail();
        $changeRequest = $serviceRequest->changeRequests()->findOrFail($changeRequestId);

        $changeRequest->update(['customer_read_at' => now()]);

        $messages = $changeRequest->messages()
            ->oldest('id')
            ->get()
            ->map(fn ($m) => [
                'id' => $m->id,
                'body' => $m->body,
                'is_admin' => $m->is_admin,
                'author' => $m->is_admin ? 'Admin' : 'You',
                'image_urls' => $m->image_urls ?? [],
                'created_at' => $m->created_at->toIso8601String(),
            ])
            ->values();

        return Inertia::render('Services/ChangeShow', [
            'token' => $token,
            'request_label' => $serviceRequest->typeLabel(),
            'changeRequest' => [
                'id' => $changeRequest->id,
                'title' => $changeRequest->title,
                'status' => $changeRequest->status,
                'status_label' => $changeRequest->statusLabel(),
                'type_label' => $changeRequest->typeLabel(),
                'quote_amount' => $changeRequest->quote_amount,
                'quote_note' => $changeRequest->quote_note,
                'messages' => $messages,
            ],
        ]);
    }

    public function reply(Request $request, string $token, int $changeRequestId): RedirectResponse
    {
        $serviceRequest = ServiceRequest::where('token', $token)->firstOrFail();
        $changeRequest = $serviceRequest->changeRequests()->findOrFail($changeRequestId);

        $validated = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:2000'],
            'images' => ['nullable', 'array', 'max:4'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:3072', 'dimensions:max_width=5000,max_height=5000'],
        ]);

        $urls = $this->storeImages($request);

        DB::transaction(function () use ($changeRequest, $validated, $urls) {
            $changeRequest->messages()->create([
                'user_id' => null,
                'is_admin' => false,
                'body' => $validated['body'],
                'image_urls' => $urls ?: null,
            ]);

            $changeRequest->update([
                'last_message_at' => now(),
                'customer_read_at' => now(),
            ]);
        });

        ChangeRequestNotifier::toAdmins(
            'New customer message',
            "{$serviceRequest->email} replied on \"{$changeRequest->title}\":\n\n"
            .Str::limit($validated['body'], 300)
            ."\n\nOpen it here:\n".route('admin.change-requests.show', $changeRequest)
        );

        return back();
    }

    private function storeImages(Request $request): array
    {
        $urls = [];

        foreach ($request->file('images', []) as $file) {
            $path = Storage::disk('images')->putFile('change-requests', $file, 'public');

            if ($path) {
                $urls[] = Storage::disk('images')->url($path);
            }
        }

        return $urls;
    }
}
