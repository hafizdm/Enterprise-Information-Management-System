<?php

namespace App\Policies\Travel;

use App\Models\Travel\TravelRfp;
use App\Models\User;

class TravelRfpPolicy
{
    /**
     * Determine whether the user can view GA HO RFP list (travel.rfps.index).
     * Strictly reserved for GA HO (or explicit rfp management permission).
     * Admin, Finance, HRD, and Site are forbidden.
     */
    public function viewAny(User $user): bool
    {
        // 1. Admin roles do not have operational GA HO access
        if ($user->hasRole(['System Administrator', 'Super Admin', 'Admin', 'Management'])) {
            return false;
        }

        // 2. Finance uses dedicated monitoring (/travel/finance/rfps)
        if ($user->hasRole('Finance')) {
            return false;
        }

        // 3. HRD and Site without explicit RFP permission are forbidden
        if ($user->hasRole(['HRD', 'HR/GA Site']) && !$user->can('travel.rfp-manage')) {
            return false;
        }

        // 4. GA HO or explicit travel.rfp-create / travel.rfp-manage permission
        return $user->hasRole('GA HO')
            || $user->can('travel.rfp-create')
            || $user->can('travel.rfp-manage');
    }

    /**
     * Determine whether the user can view the specific RFP.
     * Accessible by GA HO (for operations) and Finance (for monitoring/payment audit).
     * Admin, HRD, Site are forbidden.
     */
    public function view(User $user, TravelRfp $rfp): bool
    {
        // 1. Admin roles do not have operational access
        if ($user->hasRole(['System Administrator', 'Super Admin', 'Admin', 'Management'])) {
            return false;
        }

        // 2. HRD and Site without explicit permission are forbidden
        if ($user->hasRole(['HRD', 'HR/GA Site']) && !$user->can('travel.rfp-view') && !$user->can('travel.rfp-manage')) {
            return false;
        }

        // 3. GA HO and Finance
        return $user->hasRole('GA HO')
            || $user->hasRole('Finance')
            || $user->can('travel.rfp-view')
            || $user->can('travel.rfp-monitor')
            || $user->can('travel.rfp-manage');
    }

    /**
     * Determine whether the user can create an RFP.
     * Strictly reserved for GA HO.
     */
    public function create(User $user): bool
    {
        // 1. Admin roles
        if ($user->hasRole(['System Administrator', 'Super Admin', 'Admin'])) {
            return false;
        }

        // 2. Finance cannot create RFPs
        if ($user->hasRole('Finance') && !$user->can('travel.rfp-create')) {
            return false;
        }

        // 3. HRD and Site cannot create RFPs
        if ($user->hasRole(['HRD', 'HR/GA Site']) && !$user->can('travel.rfp-create')) {
            return false;
        }

        return $user->hasRole('GA HO')
            || $user->can('travel.rfp-create');
    }

    /**
     * Determine whether the user can update the RFP / upload invoice.
     * Strictly reserved for GA HO on unpaid RFPs.
     */
    public function update(User $user, TravelRfp $rfp): bool
    {
        if ($rfp->status === 'paid') {
            return false;
        }

        // 1. Admin roles
        if ($user->hasRole(['System Administrator', 'Super Admin', 'Admin'])) {
            return false;
        }

        // 2. Finance cannot manage/update RFPs as GA HO
        if ($user->hasRole('Finance') && !$user->can('travel.rfp-manage')) {
            return false;
        }

        // 3. HRD and Site cannot update RFPs
        if ($user->hasRole(['HRD', 'HR/GA Site']) && !$user->can('travel.rfp-manage')) {
            return false;
        }

        return $user->hasRole('GA HO')
            || $user->can('travel.rfp-manage');
    }

    /**
     * Determine whether the user can download the invoice file.
     * Accessible by GA HO and Finance.
     */
    public function downloadInvoice(User $user, TravelRfp $rfp): bool
    {
        // 1. Admin roles do not have operational access
        if ($user->hasRole(['System Administrator', 'Super Admin', 'Admin', 'Management'])) {
            return false;
        }

        // 2. HRD and Site
        if ($user->hasRole(['HRD', 'HR/GA Site']) && !$user->can('travel.rfp-view') && !$user->can('travel.rfp-manage')) {
            return false;
        }

        return $user->hasRole('GA HO')
            || $user->hasRole('Finance')
            || $user->can('travel.rfp-view')
            || $user->can('travel.rfp-monitor')
            || $user->can('travel.rfp-manage');
    }

    /**
     * Determine whether the user can access Finance RFP Monitoring.
     * Strictly reserved for Finance.
     * Admin, GA HO, HRD, Site are forbidden.
     */
    public function monitor(User $user): bool
    {
        // 1. Admin roles do not have operational Finance monitoring access
        if ($user->hasRole(['System Administrator', 'Super Admin', 'Admin', 'Management'])) {
            return false;
        }

        // 2. GA HO cannot access Finance Monitoring
        if ($user->hasRole('GA HO') && !$user->can('travel.rfp-monitor')) {
            return false;
        }

        // 3. HRD and HR/GA Site are strictly forbidden
        if ($user->hasRole(['HRD', 'HR/GA Site']) && !$user->can('travel.rfp-monitor')) {
            return false;
        }

        // 4. Finance role or user with explicit travel.rfp-monitor permission
        return $user->hasRole('Finance')
            || $user->can('travel.rfp-monitor');
    }

    /**
     * Determine whether the user can confirm payment (Mark as Paid).
     * Strictly reserved for Finance.
     * Admin, GA HO, HRD, Site are forbidden.
     */
    public function markAsPaid(User $user, TravelRfp $rfp): bool
    {
        // 1. Cannot mark as paid if already paid or cancelled
        if ($rfp->status === 'paid' || $rfp->status === 'cancelled') {
            return false;
        }

        // 2. Admin roles cannot mark as paid
        if ($user->hasRole(['System Administrator', 'Super Admin', 'Admin'])) {
            return false;
        }

        // 3. GA HO is strictly forbidden from marking as paid
        if ($user->hasRole('GA HO') && !$user->can('travel.rfp-mark-paid')) {
            return false;
        }

        // 4. HRD and HR/GA Site are strictly forbidden
        if ($user->hasRole(['HRD', 'HR/GA Site']) && !$user->can('travel.rfp-mark-paid')) {
            return false;
        }

        // 5. Finance role or user with explicit travel.rfp-mark-paid permission
        return $user->hasRole('Finance')
            || $user->can('travel.rfp-mark-paid');
    }

    /**
     * Determine whether the user can set or update RFP due date.
     * Strictly reserved for Finance on UNPAID RFPs.
     */
    public function updateDueDate(User $user, TravelRfp $rfp): bool
    {
        if ($rfp->status !== 'unpaid') {
            return false;
        }

        if ($user->hasRole(['System Administrator', 'Super Admin', 'Admin', 'Management'])) {
            return false;
        }

        if ($user->hasRole(['GA HO', 'HRD', 'HR/GA Site']) && !$user->can('travel.rfp-monitor')) {
            return false;
        }

        return $user->hasRole('Finance')
            || $user->can('travel.rfp-monitor');
    }

    /**
     * Determine whether the user can view and export the Vendor Payment Report.
     * Strictly reserved for Finance.
     * System Administrator, BOD, GA HO, HRD, Site, and Employee are forbidden.
     */
    public function viewVendorPaymentReport(User $user): bool
    {
        if ($user->hasRole(['System Administrator', 'Super Admin', 'Admin', 'Management'])) {
            return false;
        }

        if ($user->hasRole(['GA HO', 'HRD', 'HR/GA Site']) && !$user->can('travel.vendor-payment-report-view')) {
            return false;
        }

        return $user->hasRole('Finance')
            || $user->can('travel.vendor-payment-report-view');
    }

    /**
     * Determine whether the user can view and export the Vendor Outstanding Report.
     * Strictly reserved for Finance (including multi-role Finance + BOD).
     * System Administrator: DENY unless they hold the legitimate permission.
     * BOD-only, GA HO, HRD, Site, and Employee without legitimate permission are forbidden.
     */
    public function viewVendorOutstandingReport(User $user): bool
    {
        // 1. Admin roles are denied unless they explicitly hold the legitimate permission
        if ($user->hasRole(['System Administrator', 'Super Admin', 'Admin', 'Management'])) {
            return $user->can('travel.vendor-outstanding-report-view');
        }

        // 2. GA HO, HRD, and Site without explicit permission are forbidden
        if ($user->hasRole(['GA HO', 'HRD', 'HR/GA Site']) && !$user->can('travel.vendor-outstanding-report-view')) {
            return false;
        }

        // 3. Finance role (including Finance + BOD) or explicit permission
        return $user->hasRole('Finance')
            || $user->can('travel.vendor-outstanding-report-view');
    }
}
