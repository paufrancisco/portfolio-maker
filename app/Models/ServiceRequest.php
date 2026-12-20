<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceRequest extends Model
{
    public const TIMEZONE = 'Asia/Manila';

    public const TYPES = [
        'thesis_build' => 'Thesis: system consultation',
        'thesis_debug' => 'Thesis: debug my project',
        'math_tutor' => 'Math tutor (recorded walkthrough)',
        'programming_tutor' => 'Programming tutor (recorded walkthrough)',
    ];

    public const STATUSES = [
        'received' => 'Received',
        'quoted' => 'Quoted',
        'payment_submitted' => 'Payment submitted',
        'paid' => 'Paid',
        'delivered' => 'Delivered',
        'rejected' => 'Rejected',
    ];

    protected $fillable = [
        'type', 'email', 'phone', 'details', 'attachment_path', 'token', 'status',
        'quote_amount', 'quote_note', 'delivery_url', 'admin_note', 'paid_at',
        'payment_reference', 'payment_proof_path', 'payment_submitted_at',
        'meeting_url', 'meeting_at', 'reschedule_requested_at', 'reschedule_note',
    ];

    protected $casts = [
        'quote_amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'payment_submitted_at' => 'datetime',
        'meeting_at' => 'datetime',
        'reschedule_requested_at' => 'datetime',
    ];

    public function changeRequests(): HasMany
    {
        return $this->hasMany(ChangeRequest::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function meetingAtLabel(): ?string
    {
        return $this->meeting_at?->timezone(self::TIMEZONE)->format('D, M j, Y \a\t g:i A').' (PH time)';
    }

    public function meetingAtInput(): ?string
    {
        return $this->meeting_at?->timezone(self::TIMEZONE)->format('Y-m-d\TH:i');
    }
}
