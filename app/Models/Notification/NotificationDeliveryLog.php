<?php

namespace App\Models\Notification;

use App\Models\User;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class NotificationDeliveryLog extends Model
{
    use HasFactory;

    public const STATUS_QUEUED = 'queued';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_ACCEPTED_BY_GRAPH = 'accepted_by_graph';
    public const STATUS_SKIPPED = 'skipped';
    public const STATUS_FAILED = 'failed';

    public const TRIGGER_MANUAL = 'manual';
    public const TRIGGER_SCHEDULED = 'scheduled';
    public const TRIGGER_EVENT = 'event';
    public const TRIGGER_THRESHOLD = 'threshold';

    protected $table = 'notification_delivery_logs';

    protected $fillable = [
        'notification_setting_id',
        'module',
        'notification_type',
        'channel',
        'trigger_type',
        'triggered_by',
        'subject',
        'recipients_to_snapshot',
        'recipients_cc_snapshot',
        'attachment_meta',
        'context_meta',
        'total_outstanding_amount',
        'unpaid_rfp_count',
        'delivery_request_key',
        'status',
        'graph_status',
        'attempts',
        'graph_message_id',
        'internet_message_id',
        'error_message',
        'sent_at',
        'failed_at',
    ];

    protected $casts = [
        'recipients_to_snapshot' => 'array',
        'recipients_cc_snapshot' => 'array',
        'attachment_meta' => 'array',
        'context_meta' => 'array',
        'total_outstanding_amount' => 'decimal:2',
        'unpaid_rfp_count' => 'integer',
        'attempts' => 'integer',
        'sent_at' => 'datetime',
        'failed_at' => 'datetime',
    ];

    public function setAttribute($key, $value)
    {
        if (in_array($key, ['sent_at', 'failed_at'], true) && $value instanceof DateTimeInterface) {
            $value = Carbon::instance($value)->copy()->setTimezone(config('app.timezone', 'UTC'));
        }

        return parent::setAttribute($key, $value);
    }

    public function setting(): BelongsTo
    {
        return $this->belongsTo(NotificationSetting::class, 'notification_setting_id');
    }

    public function triggeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by');
    }

    public function scopeSuccessful($query)
    {
        return $query->where('status', self::STATUS_ACCEPTED_BY_GRAPH);
    }

    public function scopeFailed($query)
    {
        return $query->where('status', self::STATUS_FAILED);
    }

    public function scopeSkipped($query)
    {
        return $query->where('status', self::STATUS_SKIPPED);
    }
}
