<?php

namespace App\Models\Travel;

use Illuminate\Database\Eloquent\Model;

class TravelOrderSequence extends Model
{
    protected $table = 'travel_order_sequences';

    protected $fillable = [
        'year_month',
        'next_sequence',
    ];

    protected function casts(): array
    {
        return [
            'next_sequence' => 'integer',
        ];
    }
}
