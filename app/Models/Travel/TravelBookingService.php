<?php

namespace App\Models\Travel;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TravelBookingService extends Model
{
    protected $table = 'travel_booking_services';

    protected $fillable = [
        'travel_booking_id',
        'vendor_quotation_service_id',
        'service_type',
        'trip_segment',
        'service_name',
        'flight_number',
        'service_date',
        'service_end_date',
        'service_time',
        'service_details',
        'booking_reference',
        'actual_cost',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'service_date' => 'date',
            'service_end_date' => 'date',
            'actual_cost' => 'decimal:2',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(TravelBooking::class, 'travel_booking_id');
    }

    public function quotationService(): BelongsTo
    {
        return $this->belongsTo(VendorQuotationService::class, 'vendor_quotation_service_id');
    }

    public function passengers(): BelongsToMany
    {
        return $this->belongsToMany(
            TravelRequestPassenger::class,
            'travel_booking_service_passengers',
            'travel_booking_service_id',
            'travel_request_passenger_id'
        )->withTimestamps();
    }

    public function isIndividualServiceType(): bool
    {
        return in_array($this->service_type, VendorQuotationService::INDIVIDUAL_SERVICE_TYPES, true);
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

    public function tickets(): HasMany
    {
        return $this->hasMany(TravelTicket::class, 'travel_booking_service_id');
    }

    public function travelOrder(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(TravelOrder::class, 'travel_booking_service_id');
    }
}
