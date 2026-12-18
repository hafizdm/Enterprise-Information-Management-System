<?php

namespace App\Models\Travel;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VendorEmailMessage extends Model
{
    protected $table = 'vendor_email_messages';

    protected $fillable = [
        'travel_inquiry_id',
        'travel_booking_id',
        'direction',
        'sender_email',
        'recipient_email',
        'subject',
        'body_preview',
        'body_html',
        'body_text',
        'graph_message_id',
        'graph_conversation_id',
        'internet_message_id',
        'in_reply_to',
        'has_attachments',
        'matching_status',
        'manual_review_notes',
        'manual_reviewed_by',
        'manual_reviewed_at',
        'sent_or_received_at',
    ];

    protected function casts(): array
    {
        return [
            'has_attachments' => 'boolean',
            'manual_reviewed_at' => 'datetime',
            'sent_or_received_at' => 'datetime',
        ];
    }

    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(TravelInquiry::class, 'travel_inquiry_id');
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(TravelBooking::class, 'travel_booking_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manual_reviewed_by');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(VendorEmailAttachment::class, 'vendor_email_message_id');
    }

    public function isOutbound(): bool
    {
        return $this->direction === 'outbound';
    }

    public function isInbound(): bool
    {
        return $this->direction === 'inbound';
    }
}
