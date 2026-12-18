<?php

namespace App\Models\Travel;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TravelInquiry extends Model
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

    public const SUFFIX_TO_CATEGORY = [
        'FLT' => self::CATEGORY_FLIGHT,
        'HTL' => self::CATEGORY_HOTEL,
        'TRN' => self::CATEGORY_GROUND_TRANSPORT,
        'OTH' => self::CATEGORY_OTHER,
    ];

    protected $table = 'travel_inquiries';

    protected $fillable = [
        'inquiry_number',
        'travel_request_id',
        'vendor_id',
        'sender_email',
        'recipient_email',
        'graph_message_id',
        'graph_conversation_id',
        'internet_message_id',
        'status',
        'deadline_at',
        'notes',
        'sent_at',
        'email_queued_at',
        'email_attempts',
        'email_failed_at',
        'email_last_error',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'email_queued_at' => 'datetime',
            'email_failed_at' => 'datetime',
            'email_attempts' => 'integer',
            'deadline_at' => 'datetime',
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

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(VendorQuotationPackage::class, 'travel_inquiry_id');
    }

    public function emailMessages(): HasMany
    {
        return $this->hasMany(VendorEmailMessage::class, 'travel_inquiry_id')->orderBy('sent_or_received_at', 'asc');
    }

    public function scopeForVendor(Builder $query, int $vendorId): Builder
    {
        return $query->where('vendor_id', $vendorId);
    }

    public function getServiceCategoryAttribute(): ?string
    {
        if (preg_match('/-(FLT|HTL|TRN|OTH)$/i', (string) $this->inquiry_number, $matches)) {
            $suffix = strtoupper($matches[1]);
            return self::SUFFIX_TO_CATEGORY[$suffix] ?? null;
        }

        return null;
    }

    public function getCategoryLabelAttribute(): string
    {
        if (!$this->service_category) {
            return 'Gabungan (Legacy)';
        }

        return VendorCategoryContact::CATEGORY_LABELS[$this->service_category] ?? ucfirst($this->service_category);
    }

    public function getCategoryIconAttribute(): string
    {
        if (!$this->service_category) {
            return 'bi-collection';
        }

        return VendorCategoryContact::CATEGORY_ICONS[$this->service_category] ?? 'bi-tag';
    }

    public function getCategoryBadgeClassAttribute(): string
    {
        if (!$this->service_category) {
            return 'bg-secondary';
        }

        return TravelBooking::CATEGORY_BADGE_CLASSES[$this->service_category] ?? 'bg-secondary';
    }

    public function getCategorySuffixAttribute(): ?string
    {
        if (!$this->service_category) {
            return null;
        }

        return self::CATEGORY_SUFFIXES[$this->service_category] ?? strtoupper($this->service_category);
    }

    public function buildVendorEmailSubject(): string
    {
        $submittedAt = ($this->created_at ?? now())
            ->copy()
            ->timezone('Asia/Jakarta')
            ->locale('id')
            ->translatedFormat('d F Y');

        $servicePrefix = match ($this->service_category) {
            self::CATEGORY_FLIGHT => 'Pemesanan Tiket Pesawat',
            self::CATEGORY_HOTEL => 'Pemesanan Akomodasi Hotel',
            self::CATEGORY_GROUND_TRANSPORT => 'Pemesanan Transportasi Darat & Laut',
            self::CATEGORY_OTHER => 'Pemesanan Layanan Perjalanan',
            default => 'Pemesanan Perjalanan Dinas',
        };

        return "{$servicePrefix} Periode {$submittedAt} - PT. Rapid Infrastruktur Indonesia [{$this->inquiry_number}]";
    }

    public function getCategoryPassengersAttribute(): Collection
    {
        if (!$this->travelRequest) {
            return collect();
        }

        return $this->travelRequest->getPassengersForCategory($this->service_category);
    }

    public static function getNextBaseSequence(?string $periodYm = null): int
    {
        $yearMonth = $periodYm ?? date('Ym');
        $prefix = "INQ-{$yearMonth}-";

        $inquiries = static::where('inquiry_number', 'LIKE', "{$prefix}%")
            ->lockForUpdate()
            ->pluck('inquiry_number');

        $maxSeq = 0;
        foreach ($inquiries as $inqNum) {
            if (preg_match('/^INQ-\d{6}-(\d{4})(?:-(?:FLT|HTL|TRN|OTH))?$/i', (string) $inqNum, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxSeq) {
                    $maxSeq = $num;
                }
            }
        }

        $nextSeq = $maxSeq + 1;

        while (static::where('inquiry_number', 'LIKE', $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT) . '%')->exists()) {
            $nextSeq++;
        }

        return $nextSeq;
    }

    public static function generateInquiryNumber(?string $category = null, ?int $explicitSeq = null, ?string $periodYm = null): string
    {
        $yearMonth = $periodYm ?? date('Ym');
        $prefix = "INQ-{$yearMonth}-";

        $seq = $explicitSeq ?? static::getNextBaseSequence($yearMonth);
        $baseNumber = $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);

        if ($category) {
            $suffix = self::CATEGORY_SUFFIXES[$category] ?? strtoupper($category);
            return "{$baseNumber}-{$suffix}";
        }

        return $baseNumber;
    }

    /**
     * Jalankan callback di bawah MySQL named advisory lock khusus sekuens inquiry.
     * Lock selalu dilepas pada finally block baik saat eksekusi berhasil maupun terjadi error/exception.
     * Jika database driver bukan MySQL (misal SQLite di lingkungan testing), callback langsung dieksekusi.
     */
    public static function withSequenceLock(?string $periodYm, callable $callback): mixed
    {
        $yearMonth = $periodYm ?? date('Ym');
        $driver = DB::getDriverName();

        if ($driver !== 'mysql') {
            return $callback();
        }

        $lockName = "travel_inquiry_seq_{$yearMonth}";
        $lockTimeout = 10;
        $acquired = false;

        try {
            $lockResult = DB::selectOne("SELECT GET_LOCK(?, ?) as lk", [$lockName, $lockTimeout]);
            $acquired = ($lockResult && (int) ($lockResult->lk ?? 0) === 1);

            if (!$acquired) {
                throw new \RuntimeException("Gagal memperoleh MySQL sequence advisory lock [{$lockName}] setelah timeout {$lockTimeout} detik.");
            }

            return $callback();
        } finally {
            if ($acquired) {
                try {
                    DB::selectOne("SELECT RELEASE_LOCK(?) as rk", [$lockName]);
                } catch (\Throwable $e) {
                    Log::warning("Gagal melepas MySQL advisory lock {$lockName}: " . $e->getMessage());
                }
            }
        }
    }

    /**
     * Evaluasi apakah QueryException disebabkan spesifik oleh pelanggaran unique constraint pada inquiry_number.
     */
    public static function isDuplicateInquiryNumberException(QueryException $e): bool
    {
        $code = (string) $e->getCode();
        $msg = $e->getMessage();

        if ($code !== '23000') {
            return false;
        }

        return str_contains($msg, 'travel_inquiries_inquiry_number_unique')
            || str_contains($msg, 'travel_inquiries.inquiry_number')
            || (str_contains($msg, 'Duplicate entry') && str_contains($msg, 'inquiry_number'));
    }
}
