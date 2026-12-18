<?php

namespace App\Models\Travel;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TravelRfp extends Model
{
    public const DUE_STATUS_NO_DUE_DATE = 'no_due_date';
    public const DUE_STATUS_UPCOMING = 'upcoming';
    public const DUE_STATUS_DUE_TODAY = 'due_today';
    public const DUE_STATUS_OVERDUE = 'overdue';

    protected $table = 'travel_rfps';

    protected $fillable = [
        'rfp_number',
        'rfp_date',
        'due_date',
        'vendor_id',
        'invoice_number',
        'invoice_file_path',
        'invoice_file_name',
        'total_dpp',
        'vat_rate',
        'vat_amount',
        'total_expenses',
        'tax_config_snapshot',
        'status',
        'notes',
        'created_by',
        'paid_at',
        'paid_by',
    ];

    protected function casts(): array
    {
        return [
            'rfp_date' => 'date',
            'due_date' => 'date',
            'total_dpp' => 'decimal:2',
            'vat_rate' => 'decimal:4',
            'vat_amount' => 'decimal:2',
            'total_expenses' => 'decimal:2',
            'tax_config_snapshot' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function paidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function rfpOrders(): HasMany
    {
        return $this->hasMany(TravelRfpOrder::class, 'travel_rfp_id');
    }

    public function travelOrders(): HasMany
    {
        return $this->hasMany(TravelOrder::class, 'travel_rfp_id');
    }

    public function travelOrdersViaPivot(): BelongsToMany
    {
        return $this->belongsToMany(
            TravelOrder::class,
            'travel_rfp_orders',
            'travel_rfp_id',
            'travel_order_id'
        )->withPivot('dpp_amount')->withTimestamps();
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(TravelRfpStatusHistory::class, 'travel_rfp_id')->latest('id');
    }

    /**
     * Get consolidated Cost Center display from associated Travel Orders.
     */
    public function getCostCenterDisplayAttribute(): string
    {
        $costCenters = $this->travelOrders
            ->map(function ($order) {
                return $order->cost_center
                    ?: ($order->travelRequest?->project?->cost_center
                    ?? $order->travelRequest?->project?->name
                    ?? null);
            })
            ->filter()
            ->unique()
            ->values();

        if ($costCenters->isNotEmpty()) {
            return $costCenters->implode(', ');
        }

        return '-';
    }

    /**
     * Evaluate due status strictly for unpaid RFPs using calendar date comparison.
     */
    public function getDueStatusAttribute(): ?string
    {
        if ($this->status !== 'unpaid') {
            return null;
        }

        if (!$this->due_date) {
            return self::DUE_STATUS_NO_DUE_DATE;
        }

        $today = Carbon::today();
        $due = $this->due_date->copy()->startOfDay();

        if ($due->lt($today)) {
            return self::DUE_STATUS_OVERDUE;
        }

        if ($due->equalTo($today)) {
            return self::DUE_STATUS_DUE_TODAY;
        }

        return self::DUE_STATUS_UPCOMING;
    }

    /**
     * Return structured badge & label metadata for UI and reports.
     *
     * @return array{key: ?string, label: string, badge_class: string, days_diff: ?int}
     */
    public function getDueStatusMetaAttribute(): array
    {
        $status = $this->due_status;

        if ($status === null) {
            return [
                'key' => null,
                'label' => $this->status === 'paid' ? 'Paid' : 'Cancelled',
                'badge_class' => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
                'days_diff' => null,
            ];
        }

        if ($status === self::DUE_STATUS_NO_DUE_DATE) {
            return [
                'key' => self::DUE_STATUS_NO_DUE_DATE,
                'label' => 'No Due Date',
                'badge_class' => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
                'days_diff' => null,
            ];
        }

        $today = Carbon::today();
        $due = $this->due_date->copy()->startOfDay();
        $daysDiff = (int) $today->diffInDays($due, false);

        return match ($status) {
            self::DUE_STATUS_OVERDUE => [
                'key' => self::DUE_STATUS_OVERDUE,
                'label' => 'Overdue (' . abs($daysDiff) . ' hr)',
                'badge_class' => 'bg-danger text-white',
                'days_diff' => $daysDiff,
            ],
            self::DUE_STATUS_DUE_TODAY => [
                'key' => self::DUE_STATUS_DUE_TODAY,
                'label' => 'Due Today',
                'badge_class' => 'bg-warning text-dark',
                'days_diff' => 0,
            ],
            default => [
                'key' => self::DUE_STATUS_UPCOMING,
                'label' => 'Upcoming (H-' . $daysDiff . ')',
                'badge_class' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
                'days_diff' => $daysDiff,
            ],
        };
    }
}
