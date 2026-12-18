<?php

namespace App\Models\Travel;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorCreditLimitHistory extends Model
{
    use HasFactory;

    protected $table = 'vendor_credit_limit_histories';

    protected $fillable = [
        'vendor_id',
        'previous_limit',
        'new_limit',
        'effective_date',
        'reason',
        'changed_by',
    ];

    protected function casts(): array
    {
        return [
            'previous_limit' => 'decimal:2',
            'new_limit' => 'decimal:2',
            'effective_date' => 'date',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
