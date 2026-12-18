<?php

namespace App\Policies\Travel;

use App\Models\Travel\TravelBooking;
use App\Models\User;

class TravelBookingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('travel.view-queue') ||
            $user->can('travel.manage') ||
            $user->can('travel.final-booking') ||
            $user->hasRole('HRD');
    }

    public function view(User $user, TravelBooking $booking): bool
    {
        if ($user->can('travel.manage') || $user->hasRole('HRD') || $user->hasRole(['Super Admin', 'Admin', 'Management', 'System Administrator']) || $user->can('travel.vendor-credit-limit-view')) {
            return true;
        }

        $tr = $booking->travelRequest;
        if (!$tr) {
            return false;
        }

        if ($user->can('travel.site-request') || $user->hasRole('HR/GA Site')) {
            return $tr->source_type === 'project' && $tr->created_by === $user->id;
        }

        // Allow employee traveler/passenger to view booking documents (including merged SPDs)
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

    public function update(User $user, TravelBooking $booking): bool
    {
        if ($booking->status === 'cancelled') {
            return false;
        }

        return $user->can('travel.manage')
            || $user->can('travel.final-booking')
            || $user->hasRole('HRD')
            || $user->hasRole(['Super Admin', 'Admin']);
    }

    public function sendFinalConfirmation(User $user, TravelBooking $booking): bool
    {
        if ($booking->status !== 'confirmed') {
            return false;
        }

        $alreadySent = $booking->emailMessages()
            ->where('direction', 'outbound')
            ->where('subject', 'LIKE', '%Final Booking Confirmation%')
            ->exists();

        if ($alreadySent) {
            return false;
        }

        return $user->can('travel.final-booking') ||
            $user->can('travel.manage') ||
            $user->hasRole('HRD');
    }

    public function issueTicket(User $user, TravelBooking $booking): bool
    {
        if ($booking->status !== 'confirmed') {
            return false;
        }

        return $user->can('travel.final-booking') ||
            $user->can('travel.manage') ||
            $user->can('travel.verify-ticket') ||
            $user->hasRole('HRD');
    }

    public function cancel(User $user, TravelBooking $booking): bool
    {
        // Booking cancelled tidak boleh dibatalkan ulang
        if ($booking->status === 'cancelled') {
            return false;
        }

        // Booking hanya boleh dibatalkan jika berstatus confirmed dan belum memiliki tiket terverifikasi atau Travel Order
        if ($booking->status !== 'confirmed' || $booking->hasVerifiedTicketsOrOrders()) {
            return false;
        }

        return $user->can('travel.final-booking') ||
            $user->can('travel.manage') ||
            $user->hasRole('HRD') ||
            $user->hasRole(['GA HO', 'Super Admin', 'Admin', 'System Administrator']);
    }
}
