<?php

namespace App\Models\Notification;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationThresholdState extends Model
{
    use HasFactory;

    protected $table = 'notification_threshold_states';

    protected $fillable = [
        'notification_setting_id',
        'subject_type',
        'subject_id',
        'threshold_key',
        'is_breached',
        'episode_number',
        'breached_at',
        'recovered_at',
        'last_evaluated_value',
        'last_delivery_log_id',
    ];

    protected $casts = [
        'subject_id' => 'integer',
        'is_breached' => 'boolean',
        'episode_number' => 'integer',
        'breached_at' => 'datetime',
        'recovered_at' => 'datetime',
        'last_evaluated_value' => 'decimal:2',
    ];

    public function setting(): BelongsTo
    {
        return $this->belongsTo(NotificationSetting::class, 'notification_setting_id');
    }

    public function lastDeliveryLog(): BelongsTo
    {
        return $this->belongsTo(NotificationDeliveryLog::class, 'last_delivery_log_id');
    }
}
