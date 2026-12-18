<?php

namespace App\Policies\Travel;

use App\Models\Travel\TravelBooking;
use App\Models\Travel\TravelTicket;
use App\Models\User;

class TravelTicketPolicy
{
    public function view(User $user, TravelTicket $ticket): bool
    {
        if ($user->can('travel.manage') || $user->hasRole('HRD') || $user->hasRole(['Super Admin', 'Admin', 'Management'])) {
            return true;
        }

        $tr = $ticket->booking?->travelRequest;
        if (!$tr) {
            return false;
        }

        if ($user->can('travel.site-request') || $user->hasRole('HR/GA Site')) {
            return $tr->source_type === 'project' && $tr->created_by === $user->id;
        }

        // Allow passenger / employee (single or merged SPDs) to view/download their ticket
        if ($user->employee) {
            if ($tr->spd && $tr->spd->employee_id === $user->employee->id) {
                return true;
            }
            if ($tr->spds()->where('spds.employee_id', $user->employee->id)->exists()) {
                return true;
            }
            if ($tr->passengers()->where('employee_id', $user->employee->id)->exists()) {
                return true;
            }
        }

        return false;
    }

    public function upload(User $user, TravelBooking $booking): bool
    {
        if (in_array($booking->status, ['cancelled', 'completed'])) {
            return false;
        }

        return $user->can('travel.verify-ticket') ||
            $user->can('travel.manage') ||
            $user->hasRole('HRD');
    }

    public function verify(User $user, TravelTicket $ticket): bool
    {
        return $user->can('travel.verify-ticket') ||
            $user->can('travel.manage') ||
            $user->hasRole('HRD');
    }
}
