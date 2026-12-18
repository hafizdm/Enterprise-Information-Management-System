<?php

namespace App\Models\Travel;

use Illuminate\Database\Eloquent\Model;

class TravelBookingSequence extends Model
{
    protected $table = 'travel_booking_sequences';

    protected $fillable = [
        'period_ym',
        'current_sequence',
    ];

    protected function casts(): array
    {
        return [
            'current_sequence' => 'integer',
        ];
    }
}
