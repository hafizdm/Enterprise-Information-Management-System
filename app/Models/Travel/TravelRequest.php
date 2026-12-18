<?php

namespace App\Models\Travel;

use App\Models\Project;
use App\Models\Spd;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class TravelRequest extends Model
{
    use SoftDeletes;

    protected $table = 'travel_requests';

    protected $fillable = [
        'request_number',
        'source_type',
        'spd_id',
        'project_id',
        'travel_category',
        'status',
        'request_date',
        'departure_date',
        'departure_time_window',
        'return_date',
        'return_time_window',
        'ticket_booking_plan',
        'origin',
        'destination',
        'preferred_airline',
        'preferred_hotel',
        'need_flight',
        'need_hotel',
        'need_local_transport',
        'notes',
        'is_auto_synced',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'request_date' => 'date',
            'departure_date' => 'date',
            'return_date' => 'date',
            'need_flight' => 'boolean',
            'need_hotel' => 'boolean',
            'need_local_transport' => 'boolean',
            'is_auto_synced' => 'boolean',
        ];
    }

    public function spd(): BelongsTo
    {
        return $this->belongsTo(Spd::class, 'spd_id');
    }

    public function spds(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Spd::class, 'travel_request_spds', 'travel_request_id', 'spd_id')
            ->withTimestamps();
    }

    public function getTicketBookingPlanLabelAttribute(): string
    {
        return match ($this->ticket_booking_plan) {
            'one_way' => 'One Way',
            'mixed' => 'Campuran (PP & One Way)',
            'hotel' => 'Akomodasi Hotel',
            default => 'PP',
        };
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function passengers(): HasMany
    {
        return $this->hasMany(TravelRequestPassenger::class, 'travel_request_id');
    }

    public function flightPassengers(): HasMany
    {
        return $this->hasMany(TravelRequestPassenger::class, 'travel_request_id')
            ->where(function ($q) {
                $q->whereNull('ticket_booking_plan')
                  ->orWhere('ticket_booking_plan', '!=', 'hotel');
            });
    }

    public function hotelGuests(): HasMany
    {
        return $this->hasMany(TravelRequestPassenger::class, 'travel_request_id')
            ->where('ticket_booking_plan', 'hotel');
    }

    public function getHotelCityAttribute(): ?string
    {
        return $this->hotelGuests->first()?->destination ?: ($this->need_hotel ? $this->destination : null);
    }

    public function getHotelCheckInAttribute(): ?\Illuminate\Support\Carbon
    {
        return $this->hotelGuests->first()?->departure_date ?: ($this->need_hotel ? $this->departure_date : null);
    }

    public function getHotelCheckOutAttribute(): ?\Illuminate\Support\Carbon
    {
        return $this->hotelGuests->first()?->return_date ?: ($this->need_hotel ? $this->return_date : null);
    }

    public function getHotelRoomsAttribute(): ?int
    {
        if ($this->hotelGuests->isEmpty()) {
            return null;
        }

        if ($this->source_type === 'spd') {
            $sum = 0;
            foreach ($this->hotelGuests as $guest) {
                $val = $guest->return_time_window;
                $sum += ($val !== null && $val !== '' && is_numeric($val)) ? (int) $val : 1;
            }
            return $sum > 0 ? $sum : 1;
        }

        $val = $this->hotelGuests->first()?->return_time_window;
        return ($val !== null && $val !== '' && is_numeric($val)) ? (int) $val : 1;
    }

    /**
     * Extract clean requestor-authored notes for external vendor emails,
     * excluding internal HR/GA HO approval, revision, cancellation, or SPD auto-sync system logs.
     */
    public function getRequestorNotesAttribute(): ?string
    {
        if ($this->source_type === 'spd') {
            $this->loadMissing(['spds', 'spd']);
            $spds = $this->spds->isNotEmpty() ? $this->spds : collect([$this->spd])->filter();

            $spdNotes = $spds
                ->map(fn ($spd) => trim((string) ($spd?->note ?? '')))
                ->filter(fn ($note) => $note !== '')
                ->unique()
                ->values();

            return $spdNotes->isNotEmpty() ? $spdNotes->implode("\n") : null;
        }

        $raw = trim((string) ($this->notes ?? ''));
        if ($raw === '') {
            return null;
        }

        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $cleanLines = [];

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '') {
                continue;
            }

            if (
                preg_match('/^\[Disetujui oleh HR\/GA HO:.*\]$/i', $trimmed)
                || preg_match('/^\[Catatan Revisi dari HR\/GA HO.*$/i', $trimmed)
                || preg_match('/^\[Cancelled by .*$/i', $trimmed)
                || preg_match('/^\[Dibatalkan .*$/i', $trimmed)
                || preg_match('/^Auto-synced from SPD #.*$/i', $trimmed)
                || preg_match('/^Gabungan SPD \(.*$/i', $trimmed)
                || preg_match('/^Catatan HR\/GA HO:.*$/i', $trimmed)
            ) {
                continue;
            }

            $cleanLines[] = $trimmed;
        }

        $joined = trim(implode("\n", $cleanLines));

        return $joined !== '' ? $joined : null;
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(TravelInquiry::class, 'travel_request_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(TravelBooking::class, 'travel_request_id');
    }

    public function travelOrders(): HasMany
    {
        return $this->hasMany(TravelOrder::class, 'travel_request_id');
    }

    /**
     * Resolve unique service categories required for this Travel Request in canonical order.
     *
     * @return array<int, string>
     */
    public function getRequiredServiceCategories(): array
    {
        $this->loadMissing('passengers');

        $categories = [];

        if ($this->source_type === 'spd') {
            if ($this->need_flight) {
                $categories[] = TravelBooking::CATEGORY_FLIGHT;
            }
            if ($this->need_hotel) {
                $categories[] = TravelBooking::CATEGORY_HOTEL;
            }
            if ($this->need_local_transport) {
                $categories[] = TravelBooking::CATEGORY_GROUND_TRANSPORT;
            }
            if (empty($categories)) {
                $categories[] = TravelBooking::CATEGORY_FLIGHT;
            }
        } elseif ($this->passengers->isNotEmpty()) {
            foreach ($this->passengers as $pax) {
                $cat = TravelBookingService::mapServiceTypeToCategory($pax->service_type ?? 'flight');
                $categories[] = $cat;
            }
        } else {
            if ($this->need_flight) {
                $categories[] = TravelBooking::CATEGORY_FLIGHT;
            }
            if ($this->need_hotel) {
                $categories[] = TravelBooking::CATEGORY_HOTEL;
            }
            if ($this->need_local_transport) {
                $categories[] = TravelBooking::CATEGORY_GROUND_TRANSPORT;
            }
            if (empty($categories)) {
                $categories[] = TravelBooking::CATEGORY_FLIGHT;
            }
        }

        $categories = array_values(array_unique($categories));

        $order = [
            TravelBooking::CATEGORY_FLIGHT => 1,
            TravelBooking::CATEGORY_HOTEL => 2,
            TravelBooking::CATEGORY_GROUND_TRANSPORT => 3,
            TravelBooking::CATEGORY_OTHER => 4,
        ];

        usort($categories, static fn (string $a, string $b): int => ($order[$a] ?? 99) <=> ($order[$b] ?? 99));

        return $categories;
    }

    /**
     * Filter passengers belonging to a specific service category.
     */
    public function getPassengersForCategory(?string $category): \Illuminate\Support\Collection
    {
        $this->loadMissing(['passengers.project', 'passengers.spd.project']);

        if (!$category) {
            return $this->passengers;
        }

        $filtered = $this->passengers->filter(function ($pax) use ($category) {
            return TravelBookingService::mapServiceTypeToCategory($pax->service_type ?? 'flight') === $category;
        })->values();

        if ($filtered->isEmpty() && $this->source_type === 'spd') {
            if ($category === TravelBooking::CATEGORY_HOTEL && $this->need_hotel) {
                return $this->passengers;
            }
            if ($category === TravelBooking::CATEGORY_FLIGHT && $this->need_flight) {
                return $this->passengers;
            }
            return collect();
        }

        return $filtered;
    }

    /**
     * Determine which required categories do not yet have an active (non-cancelled/expired) inquiry.
     *
     * @return array<int, string>
     */
    public function getPendingInquiryCategories(): array
    {
        $this->loadMissing('inquiries', 'passengers');

        $activeInquiries = $this->inquiries->filter(function ($inq) {
            return !in_array($inq->status, ['cancelled', 'expired'], true);
        });

        // Legacy combined inquiry (no category suffix) already covers the whole Travel Request
        if ($activeInquiries->contains(fn ($inq) => $inq->service_category === null)) {
            return [];
        }

        $coveredCategories = $activeInquiries
            ->pluck('service_category')
            ->filter()
            ->unique()
            ->all();

        return array_values(array_diff($this->getRequiredServiceCategories(), $coveredCategories));
    }

    /**
     * Evaluasi dan perbarui agregasi status Travel Request berdasarkan status category bookings aktif.
     */
    public function evaluateStatusAggregation(): string
    {
        $this->loadMissing(['bookings', 'inquiries']);

        // Status awal yang tidak boleh diubah oleh agregasi booking
        if (in_array($this->status, ['pending', 'in_inquiry', 'quoted', 'approved', 'completed'], true)) {
            return $this->status;
        }

        $activeBookings = $this->bookings->where('status', '!=', 'cancelled');

        if ($activeBookings->isEmpty()) {
            if ($this->bookings->isNotEmpty()) {
                // Seluruh booking dibatalkan
                if ($this->status !== 'cancelled') {
                    $this->update(['status' => 'cancelled']);
                }
                return 'cancelled';
            }
            return $this->status;
        }

        $totalActive = $activeBookings->count();
        $verifiedCount = $activeBookings->where('status', 'verified')->count();

        // Check if every active category inquiry has at least one verified booking for that category
        $activeCategoryInquiries = $this->inquiries->filter(function ($inq) {
            return !in_array($inq->status, ['cancelled', 'expired'], true) && !empty($inq->service_category);
        });

        $allActiveCategoriesVerified = true;
        foreach ($activeCategoryInquiries as $catInq) {
            $hasVerifiedForCat = $activeBookings
                ->where('service_category', $catInq->service_category)
                ->where('status', 'verified')
                ->isNotEmpty();

            if (!$hasVerifiedForCat) {
                $allActiveCategoriesVerified = false;
                break;
            }
        }

        // Hanya bertransisi ke ticket_issued jika SELURUH category booking aktif telah mencapai status verified
        // dan seluruh inquiry kategori aktif telah memiliki booking terverifikasi
        if ($verifiedCount === $totalActive && $totalActive > 0 && $allActiveCategoriesVerified) {
            $newStatus = 'ticket_issued';
        } else {
            // Masih ada category booking yang confirmed / partially_issued / ticket_issued atau kategori inquiry belum terverifikasi
            $newStatus = 'booked';
        }

        if ($this->status !== $newStatus) {
            $this->update(['status' => $newStatus]);
        }

        return $newStatus;
    }

    public static function generateRequestNumber(): string
    {
        $yearMonth = date('Ym');
        $prefix = "TR-{$yearMonth}-";
        $lastNumber = static::where('request_number', 'LIKE', "{$prefix}%")
            ->orderBy('id', 'desc')
            ->value('request_number');

        if ($lastNumber) {
            $seq = (int) substr($lastNumber, -4) + 1;
        } else {
            $seq = 1;
        }

        return $prefix . str_pad((string)$seq, 4, '0', STR_PAD_LEFT);
    }
}
