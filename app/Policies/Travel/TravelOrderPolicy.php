<?php

namespace App\Policies\Travel;

use App\Models\Travel\TravelOrder;
use App\Models\User;

class TravelOrderPolicy
{
    /**
     * Determine whether the user can view any travel orders.
     */
    public function viewAny(User $user): bool
    {
        if ($user->hasRole(['System Administrator', 'Super Admin', 'Admin', 'Management'])) {
            return true;
        }

        // GA HO and Finance do not have access to Travel Order Register
        if ($user->hasRole(['GA HO', 'Finance']) && !$user->hasRole('HRD') && !$user->can('travel.manage')) {
            return false;
        }

        return $user->hasRole('HRD') ||
            $user->can('travel.manage') ||
            $user->can('travel.view-queue') ||
            $user->can('travel.final-booking') ||
            $user->can('travel.site-request') ||
            $user->hasRole('HR/GA Site');
    }

    /**
     * Determine whether the user can view the specific travel order.
     */
    public function view(User $user, TravelOrder $order): bool
    {
        if ($user->hasRole(['System Administrator', 'Super Admin', 'Admin', 'Management'])) {
            return true;
        }

        if ($user->hasRole('HRD') ||
            $user->can('travel.manage') ||
            $user->can('travel.final-booking')) {
            return true;
        }

        // GA HO and Finance do not have access to Travel Order detail in Register
        if ($user->hasRole(['GA HO', 'Finance'])) {
            return false;
        }

        $tr = $order->travelRequest;
        if (!$tr) {
            return false;
        }

        // HR/GA Site: scoping hybrid (pembuat project travel atau berada di proyek yang sama)
        if ($user->hasRole('HR/GA Site') || $user->can('travel.site-request')) {
            if ($tr->source_type !== 'project') {
                return false;
            }

            $userProjectId = $user->employee?->project_id;
            return (int) $tr->created_by === (int) $user->id
                || ($userProjectId && (int) $tr->project_id === (int) $userProjectId);
        }

        // Employee/Passenger: hanya jika employee terkait merupakan penumpang di order ini
        if ($user->employee) {
            $employeeId = $user->employee->id;
            if ($tr->spd && $tr->spd->employee_id === $employeeId) {
                return true;
            }
            if ($tr->spds()->where('spds.employee_id', $employeeId)->exists()) {
                return true;
            }
            if ($tr->passengers()->where('employee_id', $employeeId)->exists()) {
                return true;
            }
        }

        return false;
    }
}
