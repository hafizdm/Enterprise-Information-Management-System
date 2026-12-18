<?php

namespace App\Policies\Travel;

use App\Models\Travel\TravelInquiry;
use App\Models\User;

class TravelInquiryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('travel.inquiry') ||
            $user->can('travel.manage') ||
            $user->can('travel.view-queue');
    }

    public function view(User $user, TravelInquiry $inquiry): bool
    {
        if ($user->can('travel.manage') || $user->hasRole('HRD')) {
            return true;
        }

        if ($user->can('travel.site-request') || $user->hasRole('HR/GA Site')) {
            return $inquiry->travelRequest
                && $inquiry->travelRequest->source_type === 'project'
                && $inquiry->travelRequest->created_by === $user->id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->can('travel.inquiry') ||
            $user->can('travel.manage') ||
            $user->hasRole('HRD');
    }

    public function resend(User $user, TravelInquiry $inquiry): bool
    {
        if (in_array($inquiry->status, ['cancelled', 'expired'], true)) {
            return false;
        }

        return $user->can('travel.inquiry') ||
            $user->can('travel.manage') ||
            $user->hasRole('HRD');
    }

    public function createQuotation(User $user, TravelInquiry $inquiry): bool
    {
        if (in_array($inquiry->status, ['cancelled', 'expired', 'quoted'], true)) {
            return false;
        }

        if ($inquiry->quotations()->where('status', 'selected')->exists()) {
            return false;
        }

        return $user->can('travel.review-quotation') ||
            $user->can('travel.manage') ||
            $user->hasRole('HRD');
    }

    public function revision(User $user, TravelInquiry $inquiry): bool
    {
        if (!in_array($inquiry->status, ['vendor_replied', 'needs_manual_review'], true)) {
            return false;
        }

        return $user->can('travel.inquiry') ||
            $user->can('travel.manage') ||
            $user->hasRole('HRD');
    }

    public function reject(User $user, TravelInquiry $inquiry): bool
    {
        if (in_array($inquiry->status, ['cancelled', 'expired'], true)) {
            return false;
        }

        // Once a quotation is selected or booking for this category is confirmed, inquiry can no longer be rejected
        if ($inquiry->quotations()->where('status', 'selected')->exists()) {
            return false;
        }

        if ($inquiry->travelRequest) {
            $bkgQuery = $inquiry->travelRequest->bookings()
                ->whereIn('status', ['confirmed', 'partially_issued', 'ticket_issued', 'verified', 'completed']);
            if ($inquiry->service_category) {
                $bkgQuery->where('service_category', $inquiry->service_category);
            }
            if ($bkgQuery->exists()) {
                return false;
            }
        }

        return $user->can('travel.inquiry') ||
            $user->can('travel.manage') ||
            $user->hasRole('HRD');
    }

    public function poll(User $user, TravelInquiry $inquiry): bool
    {
        if (in_array($inquiry->status, ['cancelled', 'expired'], true)) {
            return false;
        }

        return $user->can('travel.inquiry') ||
            $user->can('travel.manage') ||
            $user->hasRole('HRD');
    }
}
