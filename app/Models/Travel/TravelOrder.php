<?php

namespace App\Models\Travel;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;

class TravelOrder extends Model
{
    protected $table = 'travel_orders';

    protected $fillable = [
        'order_number',
        'travel_booking_service_id',
        'travel_booking_id',
        'travel_request_id',
        'vendor_id',
        'travel_rfp_id',
        'travel_ticket_id',
        'service_category',
        'service_type',
        'service_name',
        'trip_segment',
        'amount',
        'cost_center',
        'rfp_number',
        'invoice_number',
        'invoice_file_path',
        'invoice_file_name',
        'status',
        'submitted_at',
        'submitted_by',
        'received_at',
        'received_by',
        'is_correction_pending',
        'admin_notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'submitted_at' => 'datetime',
            'received_at' => 'datetime',
            'is_correction_pending' => 'boolean',
        ];
    }

    public function bookingService(): BelongsTo
    {
        return $this->belongsTo(TravelBookingService::class, 'travel_booking_service_id');
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(TravelBooking::class, 'travel_booking_id');
    }

    public function travelRequest(): BelongsTo
    {
        return $this->belongsTo(TravelRequest::class, 'travel_request_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function activeTicket(): BelongsTo
    {
        return $this->belongsTo(TravelTicket::class, 'travel_ticket_id');
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    /**
     * Seluruh dokumen tiket/voucher yang terhubung ke service dari Travel Order ini.
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(TravelTicket::class, 'travel_booking_service_id', 'travel_booking_service_id');
    }

    /**
     * Seluruh dokumen tiket/voucher yang sudah terverifikasi.
     */
    public function verifiedTickets(): HasMany
    {
        return $this->tickets()->where('is_verified', true)->orderByDesc('id');
    }

    public function rfp(): BelongsTo
    {
        return $this->belongsTo(TravelRfp::class, 'travel_rfp_id');
    }

    public function rfpOrder(): HasOne
    {
        return $this->hasOne(TravelRfpOrder::class, 'travel_order_id');
    }

    /**
     * Resolve TravelRequestPassenger records associated with this Travel Order.
     */
    public function resolvePassengers(): Collection
    {
        $svc = $this->bookingService;
        if ($svc) {
            $paxList = $svc->passengers->isNotEmpty()
                ? $svc->passengers
                : ($svc->quotationService?->passengers ?? collect());

            if ($paxList->isNotEmpty()) {
                return $paxList;
            }
        }

        if ($this->activeTicket && $this->activeTicket->passenger) {
            return collect([$this->activeTicket->passenger]);
        }

        if ($this->travelRequest && $this->travelRequest->passengers->isNotEmpty()) {
            return $this->travelRequest->passengers;
        }

        return collect();
    }

    /**
     * Get passenger names formatted for display.
     */
    public function getPassengerNamesAttribute(): string
    {
        $paxList = $this->resolvePassengers();
        if ($paxList->isNotEmpty()) {
            $names = $paxList->pluck('passenger_name')->filter()->implode(', ');
            if ($names !== '') {
                return $names;
            }
        }

        return '-';
    }

    /**
     * Get formatted travel purpose label(s) for this Travel Order and its trip segment.
     */
    public function getTravelPurposeDisplayAttribute(): string
    {
        $effectiveSegment = $this->trip_segment
            ?: ($this->bookingService?->trip_segment
                ?: ($this->bookingService?->quotationService?->trip_segment
                    ?: ($this->booking?->booking_type === 'return' ? 'return' : null)));

        $labels = $this->resolvePassengers()
            ->map(fn (TravelRequestPassenger $pax) => $pax->resolveTravelPurposeLabelForSegment($effectiveSegment))
            ->filter(fn (?string $label) => filled($label))
            ->unique()
            ->values();

        return $labels->isNotEmpty() ? $labels->implode(', ') : '-';
    }

    /**
     * Get booking code display from related TravelBooking.
     */
    public function getBookingCodeDisplayAttribute(): string
    {
        $code = trim((string) ($this->booking?->booking_number ?? ''));
        if ($code !== '') {
            return $code;
        }

        $ref = trim((string) ($this->bookingService?->booking_reference ?? ''));
        if ($ref !== '') {
            return $ref;
        }

        return '-';
    }

    /**
     * Get route display formatted (Origin → Destination, or location for hotel/other services).
     * Accurately reverses the route for return trip segments (destination → origin).
     */
    public function getRouteDisplayAttribute(): string
    {
        $svc = $this->bookingService;
        $segment = strtolower(trim((string) ($this->trip_segment ?: ($svc?->trip_segment ?: ($this->activeTicket?->trip_direction ?? '')))));
        $isReturn = in_array($segment, ['return', 'inbound'], true);
        $category = strtolower(trim((string) ($this->service_category ?: ($this->service_type ?: ($svc?->category ?? '')))));

        if ($svc) {
            $firstPax = $svc->passengers->first() ?? $svc->quotationService?->passengers?->first();
            if ($firstPax) {
                $origin = trim((string) ($firstPax->origin ?? ''));
                $destination = trim((string) ($firstPax->destination ?? ''));

                // Untuk akomodasi Hotel, gunakan data lokasi/kota/nama hotel (destination)
                if ($category === 'hotel') {
                    if ($destination !== '') {
                        return $destination;
                    }
                    if ($origin !== '') {
                        return $origin;
                    }
                    if (!empty($this->service_name)) {
                        return $this->service_name;
                    }
                }

                if ($origin !== '' && $destination !== '') {
                    return $isReturn ? "{$destination} → {$origin}" : "{$origin} → {$destination}";
                }
                if ($destination !== '') {
                    return $destination;
                }
                if ($origin !== '') {
                    return $origin;
                }
            }

            // Jika penumpang tidak memiliki data rute tetapi ada rute pada service_details
            if ($category !== 'hotel' && !empty($svc->service_details) && str_contains($svc->service_details, 'Rute:')) {
                return trim(str_replace(['Rute: ', '->'], ['', '→'], $svc->service_details));
            }
        }

        $tr = $this->travelRequest;
        if ($tr) {
            $origin = trim((string) ($tr->origin ?? ''));
            $destination = trim((string) ($tr->destination ?? ''));

            if ($category === 'hotel') {
                if ($destination !== '') {
                    return $destination;
                }
                if ($origin !== '') {
                    return $origin;
                }
                if (!empty($this->service_name)) {
                    return $this->service_name;
                }
            }

            if ($origin !== '' && $destination !== '') {
                return $isReturn ? "{$destination} → {$origin}" : "{$origin} → {$destination}";
            }
            if ($destination !== '') {
                return $destination;
            }
            if ($origin !== '') {
                return $origin;
            }
        }

        return '-';
    }

    /**
     * Get departure date display formatted.
     */
    public function getDepartureDateDisplayAttribute(): string
    {
        $svc = $this->bookingService;
        if ($svc && $svc->service_date) {
            return $svc->service_date->format('d/m/Y');
        }

        if ($svc) {
            $firstPax = $svc->passengers->first() ?? $svc->quotationService?->passengers?->first();
            if ($firstPax && $firstPax->departure_date) {
                return $firstPax->departure_date->format('d/m/Y');
            }
        }

        $tr = $this->travelRequest;
        if ($tr && $tr->departure_date) {
            return $tr->departure_date->format('d/m/Y');
        }

        return '-';
    }

    /**
     * Get provider / service detail display (airline, hotel name, transport provider).
     */
    public function getProviderDisplayAttribute(): string
    {
        $name = trim((string) ($this->service_name ?: ($this->bookingService?->service_name ?? '')));
        if ($name === '' || $name === '-') {
            return '-';
        }

        return $name;
    }

    /**
     * Get order type display (FLIGHT, HOTEL, TRANSPORT, OTHER).
     */
    public function getTypeOrderDisplayAttribute(): string
    {
        $cat = trim((string) ($this->service_category ?: ($this->bookingService?->category ?? '')));
        return match ($cat) {
            'flight' => 'FLIGHT',
            'hotel' => 'HOTEL',
            'ground_transport' => 'TRANSPORT',
            'other' => 'OTHER',
            default => $cat !== '' ? strtoupper(str_replace('_', ' ', $cat)) : '-',
        };
    }

    /**
     * Get actual invoice DPP amount (from travel_rfp_orders if linked, otherwise original order amount).
     */
    public function getInvoiceDppAmountAttribute(): string
    {
        if ($this->relationLoaded('rfpOrder') && $this->rfpOrder) {
            return (string) $this->rfpOrder->dpp_amount;
        }

        $rfpOrder = $this->rfpOrder()->first();
        if ($rfpOrder) {
            return (string) $rfpOrder->dpp_amount;
        }

        return (string) $this->amount;
    }

    /**
     * Get project & cost center display without duplicating project name.
     */
    public function getProjectCostCenterDisplayAttribute(): string
    {
        $project = $this->travelRequest?->project
            ?? $this->bookingService?->passengers?->first()?->project
            ?? $this->travelRequest?->spd?->project;

        $projectName = trim((string) ($project?->name ?? ''));
        $cc = trim((string) ($this->cost_center ?: ($project?->cost_center ?? '')));

        if ($cc !== '') {
            // If cost_center already contains parentheses (e.g. "MK Tarahan (24-3-3-B-001)")
            // or already contains the project name, return cost_center directly without duplicating
            if ((str_contains($cc, '(') && str_contains($cc, ')'))
                || $projectName === ''
                || stripos($cc, $projectName) !== false) {
                return $cc;
            }

            // If project name already contains the cost_center code
            if (stripos($projectName, $cc) !== false) {
                return $projectName;
            }

            return "{$projectName} ({$cc})";
        }

        if ($projectName !== '') {
            return $projectName;
        }

        return '-';
    }

    /**
     * Resolve related RFP via travel_rfp_id foreign key or travel_rfp_orders pivot relation.
     */
    public function resolveRelatedRfp(): ?TravelRfp
    {
        if ($this->travel_rfp_id) {
            $rfp = $this->rfp;
            if ($rfp) {
                return $rfp;
            }
        }

        if ($this->relationLoaded('rfpOrder') && $this->rfpOrder) {
            $rfp = $this->rfpOrder->rfp;
            if ($rfp) {
                return $rfp;
            }
        }

        $pivot = $this->rfpOrder()->with('rfp')->first();
        if ($pivot && $pivot->rfp) {
            return $pivot->rfp;
        }

        return null;
    }

    /**
     * Get effective status for display based on RFP database relation.
     * Never alters or overwrites the underlying operational travel_orders.status.
     */
    public function getEffectiveStatusAttribute(): string
    {
        $relatedRfp = $this->resolveRelatedRfp();

        if ($relatedRfp) {
            return match ($relatedRfp->status) {
                'paid' => 'PAID',
                'unpaid' => 'UNPAID',
                'cancelled' => strtoupper(str_replace('_', ' ', $this->status)),
                default => 'RFP CREATED',
            };
        }

        return strtoupper(str_replace('_', ' ', $this->status));
    }

    /**
     * Get badge CSS class for effective status.
     */
    public function getEffectiveStatusBadgeAttribute(): string
    {
        return match ($this->effective_status) {
            'PAID' => 'bg-success text-white',
            'UNPAID' => 'bg-warning text-dark',
            'RFP CREATED' => 'bg-info text-dark',
            'READY FOR FINANCE' => 'bg-info text-dark',
            'SUBMITTED TO FINANCE' => 'bg-warning text-dark',
            'RECEIVED BY FINANCE' => 'bg-success text-white',
            default => 'bg-secondary text-white',
        };
    }
}
