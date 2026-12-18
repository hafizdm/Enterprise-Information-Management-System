<?php

namespace App\Models\Travel;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TravelBooking extends Model
{
    public const CATEGORY_FLIGHT = 'flight';
    public const CATEGORY_HOTEL = 'hotel';
    public const CATEGORY_GROUND_TRANSPORT = 'ground_transport';
    public const CATEGORY_OTHER = 'other';

    public const CATEGORIES = [
        self::CATEGORY_FLIGHT,
        self::CATEGORY_HOTEL,
        self::CATEGORY_GROUND_TRANSPORT,
        self::CATEGORY_OTHER,
    ];

    public const CATEGORY_SUFFIXES = [
        self::CATEGORY_FLIGHT => 'FLT',
        self::CATEGORY_HOTEL => 'HTL',
        self::CATEGORY_GROUND_TRANSPORT => 'TRN',
        self::CATEGORY_OTHER => 'OTH',
    ];

    public const CATEGORY_LABELS = [
        self::CATEGORY_FLIGHT => 'Pesawat (Flight)',
        self::CATEGORY_HOTEL => 'Hotel & Akomodasi',
        self::CATEGORY_GROUND_TRANSPORT => 'Transportasi Darat & Laut',
        self::CATEGORY_OTHER => 'Layanan Lainnya',
    ];

    public const CATEGORY_ICONS = [
        self::CATEGORY_FLIGHT => 'bi-airplane',
        self::CATEGORY_HOTEL => 'bi-building',
        self::CATEGORY_GROUND_TRANSPORT => 'bi-car-front',
        self::CATEGORY_OTHER => 'bi-box-seam',
    ];

    public const CATEGORY_BADGE_CLASSES = [
        self::CATEGORY_FLIGHT => 'bg-primary',
        self::CATEGORY_HOTEL => 'bg-info text-dark',
        self::CATEGORY_GROUND_TRANSPORT => 'bg-warning text-dark',
        self::CATEGORY_OTHER => 'bg-secondary',
    ];

    protected $table = 'travel_bookings';

    protected $fillable = [
        'booking_number',
        'booking_type',
        'service_category',
        'travel_request_id',
        'vendor_id',
        'vendor_quotation_package_id',
        'status',
        'total_actual_amount',
        'confirmed_at',
        'confirmed_by',
        'notes',
        'graph_conversation_id',
        'graph_draft_message_id',
    ];

    public function getCategoryLabelAttribute(): string
    {
        if (!$this->service_category) {
            return 'Gabungan (Legacy)';
        }
        return self::CATEGORY_LABELS[$this->service_category] ?? ucfirst($this->service_category);
    }

    public function getCategoryIconAttribute(): string
    {
        if (!$this->service_category) {
            return 'bi-collection';
        }
        return self::CATEGORY_ICONS[$this->service_category] ?? 'bi-tag';
    }

    public function getCategoryBadgeClassAttribute(): string
    {
        if (!$this->service_category) {
            return 'bg-secondary';
        }
        return self::CATEGORY_BADGE_CLASSES[$this->service_category] ?? 'bg-secondary';
    }

    public function getCategorySuffixAttribute(): ?string
    {
        if (!$this->service_category) {
            return null;
        }
        return self::CATEGORY_SUFFIXES[$this->service_category] ?? strtoupper($this->service_category);
    }

    protected function casts(): array
    {
        return [
            'confirmed_at' => 'datetime',
            'total_actual_amount' => 'decimal:2',
        ];
    }

    public function travelRequest(): BelongsTo
    {
        return $this->belongsTo(TravelRequest::class, 'travel_request_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function quotationPackage(): BelongsTo
    {
        return $this->belongsTo(VendorQuotationPackage::class, 'vendor_quotation_package_id');
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function services(): HasMany
    {
        return $this->hasMany(TravelBookingService::class, 'travel_booking_id');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(TravelTicket::class, 'travel_booking_id');
    }

    public function emailMessages(): HasMany
    {
        return $this->hasMany(VendorEmailMessage::class, 'travel_booking_id')->orderBy('sent_or_received_at', 'asc');
    }

    public function travelOrders(): HasMany
    {
        return $this->hasMany(TravelOrder::class, 'travel_booking_id');
    }

    /**
     * Evaluasi dan perbarui agregasi status booking kategori secara terpusat.
     */
    public function evaluateStatusAggregation(): string
    {
        // Ambil seluruh services dan tiket terupdate
        $this->loadMissing(['services.tickets', 'travelOrders']);

        $activeServices = $this->services->where('status', '!=', 'cancelled');

        if ($activeServices->isEmpty()) {
            if ($this->status !== 'cancelled') {
                $this->update(['status' => 'cancelled']);
            }
            return 'cancelled';
        }

        $totalActive = $activeServices->count();
        $ticketedCount = $activeServices->where('status', 'ticketed')->count();

        // Cek ketersediaan dokumen fisik pada setiap service aktif
        $servicesWithUploadedDocs = $activeServices->filter(function ($svc) {
            return $svc->tickets->isNotEmpty();
        })->count();

        // 1. Jika seluruh service aktif sudah ticketed dan memiliki Travel Order
        if ($ticketedCount === $totalActive && $totalActive > 0) {
            $newStatus = 'verified';
        }
        // 2. Sebagian service aktif terverifikasi (ticketed)
        elseif ($ticketedCount > 0) {
            $newStatus = 'partially_issued';
        }
        // 3. Seluruh service aktif sudah memiliki berkas tiket yang diunggah, tapi belum terverifikasi
        elseif ($servicesWithUploadedDocs === $totalActive && $totalActive > 0) {
            $newStatus = 'ticket_issued';
        }
        // 4. Belum ada service yang terverifikasi dan belum seluruhnya memiliki dokumen unggahan
        else {
            $newStatus = 'confirmed';
        }

        if ($this->status !== $newStatus) {
            $this->update(['status' => $newStatus]);
        }

        // Trigger agregasi pada parent TravelRequest jika ada
        if ($this->travelRequest) {
            $this->travelRequest->evaluateStatusAggregation();
        }

        return $newStatus;
    }

    /**
     * Periksa apakah booking memiliki layanan yang sudah ticketed, tiket terverifikasi, atau Travel Order yang sudah terbit.
     */
    public function hasVerifiedTicketsOrOrders(): bool
    {
        return in_array($this->status, ['verified', 'partially_issued', 'completed'], true)
            || $this->services()->where('status', 'ticketed')->exists()
            || $this->tickets()->where('is_verified', true)->exists()
            || $this->travelOrders()->exists();
    }

    public static function getNextBaseSequence(?string $periodYm = null): int
    {
        $yearMonth = $periodYm ?? date('Ym');
        $prefix = "BKG-{$yearMonth}-";

        if (Schema::hasTable('travel_booking_sequences')) {
            // Ensure record exists for this period_ym (concurrency-safe across MySQL and SQLite)
            $driver = DB::getDriverName();
            if ($driver === 'mysql') {
                DB::statement("
                    INSERT INTO `travel_booking_sequences` (`period_ym`, `current_sequence`, `created_at`, `updated_at`)
                    VALUES (?, 0, NOW(), NOW())
                    ON DUPLICATE KEY UPDATE `updated_at` = NOW()
                ", [$yearMonth]);
            } else {
                TravelBookingSequence::firstOrCreate(
                    ['period_ym' => $yearMonth],
                    ['current_sequence' => 0]
                );
            }

            // Acquire exclusive row-level lock on the period sequence record
            $seqRecord = TravelBookingSequence::where('period_ym', $yearMonth)
                ->lockForUpdate()
                ->first();

            if ($seqRecord) {
                // Always inspect existing booking_number records for this month to self-heal any out-of-sync sequence
                $bookings = static::where('booking_number', 'LIKE', "{$prefix}%")->pluck('booking_number');
                $maxSeq = 0;
                foreach ($bookings as $bkgNum) {
                    if (preg_match('/^BKG-\d{6}-(\d{4})/i', $bkgNum, $matches)) {
                        $num = (int) $matches[1];
                        if ($num > $maxSeq) {
                            $maxSeq = $num;
                        }
                    }
                }

                $nextSeq = max((int) $seqRecord->current_sequence, $maxSeq) + 1;

                // Ensure candidate base sequence is never colliding with any existing booking number in DB
                while (static::where('booking_number', 'LIKE', $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT) . '%')->exists()) {
                    $nextSeq++;
                }

                $seqRecord->update(['current_sequence' => $nextSeq]);
                return $nextSeq;
            }
        }

        // Fallback for unmigrated database: calculate max from existing travel_bookings with lock
        $bookings = static::where('booking_number', 'LIKE', "{$prefix}%")
            ->lockForUpdate()
            ->pluck('booking_number');

        $maxSeq = 0;
        foreach ($bookings as $bkgNum) {
            if (preg_match('/^BKG-\d{6}-(\d{4})/i', $bkgNum, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxSeq) {
                    $maxSeq = $num;
                }
            }
        }

        return $maxSeq + 1;
    }

    public static function generateBookingNumber(?string $category = null, ?int $explicitSeq = null, ?string $periodYm = null): string
    {
        $yearMonth = $periodYm ?? date('Ym');
        $prefix = "BKG-{$yearMonth}-";

        $seq = $explicitSeq ?? static::getNextBaseSequence($yearMonth);
        $baseNumber = $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);

        if ($category) {
            $suffix = self::CATEGORY_SUFFIXES[$category] ?? strtoupper($category);
            return "{$baseNumber}-{$suffix}";
        }

        return $baseNumber;
    }
}
