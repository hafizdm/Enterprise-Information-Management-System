<?php

namespace App\Policies\Travel;

use App\Models\Travel\VendorQuotationPackage;
use App\Models\User;

class VendorQuotationPolicy
{
    public function view(User $user, VendorQuotationPackage $package): bool
    {
        if ($user->can('travel.manage') || $user->hasRole('HRD')) {
            return true;
        }

        if ($user->can('travel.site-request') || $user->hasRole('HR/GA Site')) {
            return $package->inquiry && $package->inquiry->travelRequest && $package->inquiry->travelRequest->created_by === $user->id;
        }

        return $user->can('travel.review-quotation') ||
            $user->can('travel.select-quotation');
    }

    public function create(User $user): bool
    {
        return $user->can('travel.review-quotation') ||
            $user->can('travel.manage') ||
            $user->hasRole('HRD');
    }

    public function select(User $user, VendorQuotationPackage $package): bool
    {
        if (!in_array($package->status, ['submitted', 'selected'], true)) {
            return false;
        }

        if (!$user->can('travel.manage') && !$user->hasRole('HRD')) {
            if ($user->can('travel.site-request') || $user->hasRole('HR/GA Site')) {
                if (!$package->inquiry || !$package->inquiry->travelRequest || $package->inquiry->travelRequest->created_by !== $user->id) {
                    return false;
                }
            }
        }

        return $user->can('travel.select-quotation') ||
            $user->can('travel.review-quotation') ||
            $user->can('travel.manage') ||
            $user->hasRole('HRD');
    }
}
