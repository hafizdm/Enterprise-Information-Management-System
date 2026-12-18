<?php

namespace App\Models\Travel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorCategoryContact extends Model
{
    use HasFactory;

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

    protected $fillable = [
        'vendor_id',
        'service_category',
        'pic_name',
        'email_to',
        'email_cc',
        'notes',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    /**
     * Get email CC addresses as a clean list of strings.
     *
     * @return array<int, string>
     */
    public function getCcEmailsAttribute(): array
    {
        if (empty($this->email_cc)) {
            return [];
        }

        $emails = preg_split('/[;,]+/', (string) $this->email_cc);
        if (!$emails) {
            return [];
        }

        return array_values(array_filter(
            array_map('trim', $emails),
            fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL) !== false
        ));
    }

    /**
     * Get human readable label for the service category.
     */
    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORY_LABELS[$this->service_category] ?? ucfirst((string) $this->service_category);
    }

    /**
     * Get bootstrap icon class for the service category.
     */
    public function getCategoryIconAttribute(): string
    {
        return self::CATEGORY_ICONS[$this->service_category] ?? 'bi-tag';
    }
}
