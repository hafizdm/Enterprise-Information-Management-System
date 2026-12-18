<?php

namespace App\Policies\Travel;

use App\Models\Travel\Vendor;
use App\Models\User;

class VendorPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('travel.vendor-manage')
            || $user->can('travel.vendor-credit-limit-view');
    }

    public function view(User $user, Vendor $vendor): bool
    {
        return $user->can('travel.vendor-manage')
            || $user->can('travel.vendor-credit-limit-view');
    }

    public function viewCreditLimit(User $user, Vendor $vendor): bool
    {
        return $user->can('travel.vendor-credit-limit-view')
            || $user->can('travel.vendor-credit-limit-manage');
    }

    public function manageCreditLimit(User $user, Vendor $vendor): bool
    {
        return $user->can('travel.vendor-credit-limit-manage');
    }

    public function create(User $user): bool
    {
        return $user->can('travel.vendor-manage');
    }

    public function update(User $user, Vendor $vendor): bool
    {
        return $user->can('travel.vendor-manage');
    }

    public function delete(User $user, Vendor $vendor): bool
    {
        return $user->can('travel.vendor-manage');
    }

    public function activate(User $user, Vendor $vendor): bool
    {
        return $user->can('travel.vendor-manage');
    }
}
