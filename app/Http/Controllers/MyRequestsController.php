<?php

namespace App\Http\Controllers;

use App\Models\ServiceRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class MyRequestsController extends Controller
{
    public function index(Request $request): Response
    {
        $email = Str::lower($request->user()->email);

        $requests = ServiceRequest::whereRaw('lower(email) = ?', [$email])
            ->withCount('changeRequests')
            ->latest('id')
            ->get()
            ->map(fn (ServiceRequest $r) => [
                'id' => $r->id,
                'type' => $r->typeLabel(),
                'status' => $r->status,
                'status_label' => $r->statusLabel(),
                'quote_amount' => $r->quote_amount,
                'threads' => $r->change_requests_count,
                'meeting_at' => $r->meetingAtLabel(),
                'reschedule_pending' => $r->reschedule_requested_at !== null,
                'created_at' => $r->created_at->toDateString(),
                'url' => route('services.show', $r->token),
            ]);

        return Inertia::render('My/Requests', [
            'requests' => $requests,
        ]);
    }
}
