<?php

namespace App\Models\Travel;

use App\Enums\Travel\PassengerTravelPurpose;
use App\Models\Employee;
use App\Models\Project;
use App\Models\Spd;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class TravelRequestPassenger extends Model
{
    protected $table = 'travel_request_passengers';

    protected $fillable = [
        'travel_request_id',
        'spd_id',
        'employee_id',
        'project_id',
        'passenger_name',
        'id_card_type',
        'id_card_number',
        'phone_number',
        'gender',
        'place_of_birth',
        'date_of_birth',
        'specific_needs',
        'travel_purpose',
        'return_travel_purpose',
        'origin',
        'destination',
        'departure_date',
        'departure_time_window',
        'return_date',
        'return_time_window',
        'ticket_booking_plan',
        'preferred_airline',
        'preferred_hotel',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'departure_date' => 'date',
            'return_date' => 'date',
        ];
    }

    public function travelRequest(): BelongsTo
    {
        return $this->belongsTo(TravelRequest::class, 'travel_request_id');
    }

    public function spd(): BelongsTo
    {
        return $this->belongsTo(Spd::class, 'spd_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function quotationServices(): BelongsToMany
    {
        return $this->belongsToMany(
            VendorQuotationService::class,
            'vendor_quotation_service_passengers',
            'travel_request_passenger_id',
            'vendor_quotation_service_id'
        )->withTimestamps();
    }

    public function bookingServices(): BelongsToMany
    {
        return $this->belongsToMany(
            TravelBookingService::class,
            'travel_booking_service_passengers',
            'travel_request_passenger_id',
            'travel_booking_service_id'
        )->withTimestamps();
    }

    public function getServiceTypeAttribute(): string
    {
        if ($this->ticket_booking_plan === 'hotel') {
            return 'hotel';
        }
        if ($this->ticket_booking_plan === 'car_rental') {
            return 'car_rental';
        }
        if ($this->ticket_booking_plan === 'other') {
            return 'other';
        }
        if (!empty($this->preferred_airline)) {
            $pref = strtolower($this->preferred_airline);
            if (str_contains($pref, '[train]') || str_contains($pref, 'kereta')) {
                return 'train';
            }
            if (str_contains($pref, '[bus]') || str_contains($pref, 'bus')) {
                return 'bus';
            }
            if (str_contains($pref, '[ferry]') || str_contains($pref, 'kapal')) {
                return 'ferry';
            }
            if (str_contains($pref, '[car_rental]') || str_contains($pref, 'rental')) {
                return 'car_rental';
            }
        }
        return 'flight';
    }

    public function getServiceTypeLabelAttribute(): string
    {
        return match ($this->service_type) {
            'hotel' => 'Hotel / Penginapan',
            'train' => 'Kereta Api',
            'bus' => 'Bus Travel',
            'ferry' => 'Kapal Laut',
            'car_rental' => 'Rental Mobil',
            'other' => 'Layanan Lainnya',
            default => 'Pesawat (Flight)',
        };
    }

    public function getTicketBookingPlanLabelAttribute(): string
    {
        if ($this->ticket_booking_plan === 'hotel') {
            return 'Akomodasi Hotel';
        }
        return $this->ticket_booking_plan === 'one_way' ? 'One Way' : 'PP';
    }

    public function resolveTravelPurposeForSegment(?string $tripSegment = null): ?string
    {
        if ($tripSegment === 'return' && $this->return_travel_purpose !== null) {
            return $this->return_travel_purpose;
        }

        return $this->travel_purpose;
    }

    public function resolveTravelPurposeLabelForSegment(?string $tripSegment = null): ?string
    {
        return PassengerTravelPurpose::labelFor($this->resolveTravelPurposeForSegment($tripSegment));
    }

    public function getTravelPurposeLabelAttribute(): ?string
    {
        return PassengerTravelPurpose::labelFor($this->travel_purpose);
    }

    public function getReturnTravelPurposeLabelAttribute(): ?string
    {
        return PassengerTravelPurpose::labelFor($this->return_travel_purpose);
    }
}
