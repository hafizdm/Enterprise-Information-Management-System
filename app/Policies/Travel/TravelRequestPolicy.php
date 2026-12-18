<?php

namespace App\Policies\Travel;

use App\Models\Travel\TravelRequest;
use App\Models\User;

class TravelRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('travel.view-queue') ||
            $user->can('travel.site-request') ||
            $user->can('travel.manage') ||
            $user->hasRole('HRD');
    }

    public function view(User $user, TravelRequest $travelRequest): bool
    {
        if ($user->can('travel.manage') || $user->hasRole('HRD') || $user->hasRole(['Super Admin', 'Admin', 'Management'])) {
            return true;
        }

        if ($user->can('travel.site-request') || $user->hasRole('HR/GA Site')) {
            if ($travelRequest->source_type === 'project' && $travelRequest->created_by === $user->id) {
                return true;
            }
            if ($travelRequest->source_type === 'spd') {
                return false;
            }
        }

        // Allow employee traveler to view their own travel request (single or merged SPDs)
        if ($user->employee) {
            if ($travelRequest->spd && $travelRequest->spd->employee_id === $user->employee->id) {
                return true;
            }
            if ($travelRequest->spds()->where('spds.employee_id', $user->employee->id)->exists()) {
                return true;
            }
            if ($travelRequest->passengers()->where('employee_id', $user->employee->id)->exists()) {
                return true;
            }
        }

        return false;
    }

    public function mergeSpds(User $user): bool
    {
        return $user->can('travel.manage') || $user->hasRole('HRD') || $user->hasRole(['Super Admin', 'Admin']);
    }

    public function createReturnBooking(User $user, TravelRequest $travelRequest): bool
    {
        if ($travelRequest->status === 'cancelled') {
            return false;
        }

        return $user->can('travel.manage') || $user->can('travel.final-booking') || $user->hasRole('HRD') || $user->hasRole(['Super Admin', 'Admin']);
    }

    public function createManualBooking(User $user, TravelRequest $travelRequest): bool
    {
        $allowedStatuses = ['approved', 'in_inquiry', 'quoted', 'booked', 'ticket_issued'];
        if (!in_array($travelRequest->status, $allowedStatuses, true)) {
            return false;
        }

        return $user->can('travel.manage')
            || $user->can('travel.final-booking')
            || $user->hasRole('HRD')
            || $user->hasRole(['Super Admin', 'Admin']);
    }

    public function approve(User $user, TravelRequest $travelRequest): bool
    {
        $canReview = $travelRequest->status === 'pending' ||
            ($travelRequest->status === 'in_inquiry' && !$travelRequest->inquiries()->exists());

        if (!$canReview) {
            return false;
        }

        return $user->can('travel.manage') || $user->hasRole('HRD');
    }

    public function requestRevision(User $user, TravelRequest $travelRequest): bool
    {
        $canReview = $travelRequest->status === 'pending' ||
            ($travelRequest->status === 'in_inquiry' && !$travelRequest->inquiries()->exists());

        if (!$canReview) {
            return false;
        }

        return $user->can('travel.manage') || $user->hasRole('HRD');
    }

    public function create(User $user): bool
    {
        return $user->can('travel.site-request') ||
            $user->can('travel.manage');
    }

    public function update(User $user, TravelRequest $travelRequest): bool
    {
        if ($user->can('travel.manage')) {
            return in_array($travelRequest->status, ['pending', 'in_inquiry']);
        }

        if ($user->can('travel.site-request') && $travelRequest->created_by === $user->id) {
            return $travelRequest->status === 'pending';
        }

        return false;
    }

    public function cancel(User $user, TravelRequest $travelRequest): bool
    {
        if (in_array($travelRequest->status, ['completed', 'cancelled'], true)) {
            return false;
        }

        return $user->can('travel.manage') ||
            $user->hasRole('HRD') ||
            $user->hasRole(['GA HO', 'Super Admin', 'Admin', 'System Administrator']);
    }

    /**
     * Determine if a user can delete the given Travel Request.
     *
     * Rules:
     * - SPD Travel Request: HR/GA HO can delete it.
     * - Project Travel Request: Only the requestor who created it can delete it.
     *   (HR/GA HO who is not the creator cannot delete Project Travel of other users).
     */
    public function delete(User $user, TravelRequest $travelRequest): bool
    {
        // 1. Hanya request dengan status 'pending' yang boleh dihapus
        // Status approved, revision, cancelled, booked, ticket_issued, dll. tidak boleh dihapus
        if ($travelRequest->status !== 'pending') {
            return false;
        }

        // 2. SPD Travel Request: HR/GA HO berhak menghapus
        if ($travelRequest->source_type === 'spd') {
            return $user->can('travel.manage')
                || $user->hasRole('HRD')
                || $user->hasRole(['Super Admin', 'Admin']);
        }

        // 3. Project Travel: Hanya requestor pembuat yang berhak menghapus
        if ($travelRequest->source_type === 'project') {
            return (int) $travelRequest->created_by === (int) $user->id;
        }

        return false;
    }
}
