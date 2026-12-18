<?php

namespace App\Models\Notification;

use App\Models\User;
use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class NotificationSchedule extends Model
{
    use HasFactory;

    protected $table = 'notification_schedules';

    protected $fillable = [
        'notification_setting_id',
        'frequency_type',
        'day_of_week',
        'time_of_day',
        'timezone',
        'anchor_date',
        'monthly_type',
        'day_of_month',
        'monthly_week_ordinal',
        'monthly_day_of_week',
        'is_active',
        'send_when_empty',
        'last_run_at',
        'next_run_at',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'day_of_week' => 'integer',
        'day_of_month' => 'integer',
        'monthly_day_of_week' => 'integer',
        'is_active' => 'boolean',
        'send_when_empty' => 'boolean',
        'anchor_date' => 'date',
        'last_run_at' => 'datetime',
        'next_run_at' => 'datetime',
    ];

    public function setting(): BelongsTo
    {
        return $this->belongsTo(NotificationSetting::class, 'notification_setting_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function setAttribute($key, $value)
    {
        if (in_array($key, ['last_run_at', 'next_run_at'], true) && $value instanceof DateTimeInterface) {
            $value = Carbon::instance($value)->copy()->setTimezone(config('app.timezone', 'UTC'));
        }

        return parent::setAttribute($key, $value);
    }

    public function nextRunAtInScheduleTimezone(): ?Carbon
    {
        return $this->next_run_at
            ? $this->next_run_at->copy()->setTimezone($this->timezone ?: 'Asia/Jakarta')
            : null;
    }

    public function lastRunAtInScheduleTimezone(): ?Carbon
    {
        return $this->last_run_at
            ? $this->last_run_at->copy()->setTimezone($this->timezone ?: 'Asia/Jakarta')
            : null;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeDue($query, CarbonInterface|string|null $asOfOrTimezone = null)
    {
        $appTz = config('app.timezone', 'UTC');

        if ($asOfOrTimezone instanceof CarbonInterface) {
            $comparisonTime = Carbon::instance($asOfOrTimezone)->copy()->setTimezone($appTz);
        } elseif (is_string($asOfOrTimezone) && $asOfOrTimezone !== '') {
            $comparisonTime = now($asOfOrTimezone)->setTimezone($appTz);
        } else {
            $comparisonTime = now($appTz);
        }

        return $query->where('is_active', true)
            ->whereNotNull('next_run_at')
            ->where('next_run_at', '<=', $comparisonTime);
    }
}
