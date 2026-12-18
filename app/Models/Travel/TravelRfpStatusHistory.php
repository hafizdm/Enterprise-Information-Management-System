<?php

namespace App\Models\Travel;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TravelRfpStatusHistory extends Model
{
    protected $table = 'travel_rfp_status_histories';

    protected $fillable = [
        'travel_rfp_id',
        'from_status',
        'to_status',
        'changed_by',
        'payment_date',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'payment_date' => 'date',
        ];
    }

    public function rfp(): BelongsTo
    {
        return $this->belongsTo(TravelRfp::class, 'travel_rfp_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
