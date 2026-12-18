<?php

namespace App\Models\Travel;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Vendor extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'contact_person',
        'phone',
        'email',
        'address',
        'bank_name',
        'bank_account_number',
        'bank_account_holder',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function activeHistories(): HasMany
    {
        return $this->hasMany(VendorActiveHistory::class, 'vendor_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'vendor_id');
    }

    public function categoryContacts(): HasMany
    {
        return $this->hasMany(VendorCategoryContact::class, 'vendor_id');
    }

    public function creditLimit(): HasOne
    {
        return $this->hasOne(VendorCreditLimit::class, 'vendor_id');
    }

    public function creditLimitHistories(): HasMany
    {
        return $this->hasMany(VendorCreditLimitHistory::class, 'vendor_id')->latest('id');
    }

    public function rfps(): HasMany
    {
        return $this->hasMany(TravelRfp::class, 'vendor_id');
    }

    public function travelOrders(): HasMany
    {
        return $this->hasMany(TravelOrder::class, 'vendor_id');
    }

    /**
     * Get specific category contact record.
     */
    public function getContactForCategory(string $category): ?VendorCategoryContact
    {
        if ($this->relationLoaded('categoryContacts')) {
            return $this->categoryContacts->firstWhere('service_category', $category);
        }

        return $this->categoryContacts()->where('service_category', $category)->first();
    }

    /**
     * Resolve email_to for a specific category, falling back to main vendor email.
     */
    public function getEmailToForCategory(string $category): ?string
    {
        $contact = $this->getContactForCategory($category);
        return (!empty($contact?->email_to)) ? $contact->email_to : $this->email;
    }
}
