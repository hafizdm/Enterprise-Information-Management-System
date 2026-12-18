<?php

namespace App\Models\Notification;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class NotificationSetting extends Model
{
    use HasFactory;

    protected $table = 'notification_settings';

    protected $fillable = [
        'module',
        'notification_type',
        'channel',
        'name',
        'description',
        'template_config',
        'threshold_config',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'template_config' => 'array',
        'threshold_config' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * All recipients configured for this notification setting.
     */
    public function recipients(): HasMany
    {
        return $this->hasMany(NotificationRecipient::class, 'notification_setting_id');
    }

    /**
     * Active 'TO' recipients.
     */
    public function toRecipients(): HasMany
    {
        return $this->hasMany(NotificationRecipient::class, 'notification_setting_id')
            ->where('recipient_type', 'to')
            ->where('is_active', true);
    }

    /**
     * Active 'CC' recipients.
     */
    public function ccRecipients(): HasMany
    {
        return $this->hasMany(NotificationRecipient::class, 'notification_setting_id')
            ->where('recipient_type', 'cc')
            ->where('is_active', true);
    }

    /**
     * Single schedule configuration for this notification setting.
     */
    public function schedule(): HasOne
    {
        return $this->hasOne(NotificationSchedule::class, 'notification_setting_id');
    }

    /**
     * Delivery audit logs.
     */
    public function deliveryLogs(): HasMany
    {
        return $this->hasMany(NotificationDeliveryLog::class, 'notification_setting_id');
    }

    /**
     * Configuration change audit logs.
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(NotificationSettingAuditLog::class, 'notification_setting_id');
    }

    /**
     * Episode-based threshold states associated with this setting.
     */
    public function thresholdStates(): HasMany
    {
        return $this->hasMany(NotificationThresholdState::class, 'notification_setting_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForModule($query, string $module)
    {
        return $query->where('module', $module);
    }

    public function scopeForType($query, string $module, string $type, string $channel = 'email')
    {
        return $query->where('module', $module)
            ->where('notification_type', $type)
            ->where('channel', $channel);
    }
}
