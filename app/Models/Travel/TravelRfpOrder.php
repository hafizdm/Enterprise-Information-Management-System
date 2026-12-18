<?php

namespace App\Models\Travel;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TravelRfpOrder extends Model
{
    protected $table = 'travel_rfp_orders';

    protected $fillable = [
        'travel_rfp_id',
        'travel_order_id',
        'dpp_amount',
    ];

    protected function casts(): array
    {
        return [
            'dpp_amount' => 'decimal:2',
        ];
    }

    public function rfp(): BelongsTo
    {
        return $this->belongsTo(TravelRfp::class, 'travel_rfp_id');
    }

    public function travelOrder(): BelongsTo
    {
        return $this->belongsTo(TravelOrder::class, 'travel_order_id');
    }
}
