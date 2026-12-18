<?php

namespace App\Models\Travel;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class VendorQuotationService extends Model
{
    public const INDIVIDUAL_SERVICE_TYPES = ['flight', 'train', 'bus', 'ferry'];
    public const SHARED_SERVICE_TYPES = ['hotel', 'car_rental', 'other'];

    protected $table = 'vendor_quotation_services';

    protected $fillable = [
        'vendor_quotation_package_id',
        'service_type',
        'trip_segment',
        'service_name',
        'flight_number',
        'service_date',
        'service_end_date',
        'service_time',
        'service_details',
        'estimated_cost',
    ];

    protected function casts(): array
    {
        return [
            'service_date' => 'date',
            'service_end_date' => 'date',
            'estimated_cost' => 'decimal:2',
        ];
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(VendorQuotationPackage::class, 'vendor_quotation_package_id');
    }

    public function passengers(): BelongsToMany
    {
        return $this->belongsToMany(
            TravelRequestPassenger::class,
            'vendor_quotation_service_passengers',
            'vendor_quotation_service_id',
            'travel_request_passenger_id'
        )->withTimestamps();
    }

    public function isIndividualServiceType(): bool
    {
        return in_array($this->service_type, self::INDIVIDUAL_SERVICE_TYPES, true);
    }

    public static function mapServiceTypeToCategory(string $serviceType): string
    {
        return match ($serviceType) {
            'flight' => 'flight',
            'hotel' => 'hotel',
            'train', 'bus', 'car_rental', 'ferry' => 'ground_transport',
            default => 'other',
        };
    }

    public function getCategoryAttribute(): string
    {
        return self::mapServiceTypeToCategory($this->service_type);
    }

    public function getSegmentLabelAttribute(): string
    {
        return match ($this->trip_segment) {
            'departure' => 'Keberangkatan (Departure)',
            'return' => 'Kepulangan (Return)',
            default => '-',
        };
    }
}
