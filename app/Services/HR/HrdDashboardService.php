<?php

namespace App\Services\HR;

use App\Models\Division;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\Spd;
use App\Models\SpdReport;
use App\Models\Travel\TravelBooking;
use App\Models\Travel\TravelRequest;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class HrdDashboardService
{
    /**
     * Build dashboard summary strictly from HRD-accessible data
     * (Employees, Leave Requests, SPD & Reports, and Travel Queue/Bookings).
     */
    public function getDashboardData(): array
    {
        // 1. Employee Overview
        $totalEmployees = Employee::count();
        $employeeStatusCounts = Employee::query()
            ->selectRaw("COALESCE(NULLIF(employee_status, ''), 'Unspecified') as status_label, COUNT(*) as total")
            ->groupBy('status_label')
            ->pluck('total', 'status_label');

        $permanentEmployees = (int) ($employeeStatusCounts['Permanent'] ?? 0);
        $otherStatusEmployees = max(0, $totalEmployees - $permanentEmployees);

        $linkedActiveAccounts = Employee::query()
            ->whereHas('user', fn ($q) => $q->where('is_active', true))
            ->count();

        $divisionCountsById = Employee::query()
            ->selectRaw('division_id, COUNT(*) as total')
            ->whereNotNull('division_id')
            ->groupBy('division_id')
            ->pluck('total', 'division_id');

        $divisions = Division::query()
            ->orderBy('name')
            ->get()
            ->map(function (Division $div) use ($divisionCountsById) {
                $div->employees_count = (int) ($divisionCountsById[$div->id] ?? 0);
                return $div;
            })
            ->sortByDesc('employees_count')
            ->values();

        $recentEmployees = Employee::query()
            ->with(['division', 'position'])
            ->latest()
            ->limit(5)
            ->get();

        // 2. Leave Overview
        $totalLeaveRequests = LeaveRequest::count();
        $leavePendingCount = LeaveRequest::whereIn('status', ['pending_manager', 'pending_hr'])->count();
        $leaveApprovedCount = LeaveRequest::where('status', 'approved')->count();
        $leaveRejectedCount = LeaveRequest::where('status', 'rejected')->count();

        // 3. SPD & SPD Report Overview
        $totalSpds = Spd::count();
        $spdPendingCount = Spd::whereIn('status', ['pending_manager', 'pending_approval', 'pending_document', 'submitted'])->count();
        $spdApprovedCount = Spd::where('status', 'approved')->count();
        $spdRejectedCount = Spd::whereIn('status', ['rejected', 'cancelled'])->count();
        $approvedSpdReportsCount = SpdReport::where('status_report', 'approved')->count();

        // 4. Travel Queue & Bookings Overview (HRD Operational Scope, no Finance RFP/VAT data)
        $travelQueuePendingCount = TravelRequest::whereIn('status', ['pending', 'in_inquiry', 'quoted', 'waiting_confirmation'])->count();
        $travelBookedCount = TravelRequest::where('status', 'booked')->count();
        $travelTicketIssuedCount = TravelRequest::where('status', 'ticket_issued')->count();
        $travelCancelledCount = TravelRequest::where('status', 'cancelled')->count();

        $bookingConfirmedPendingTicket = TravelBooking::whereIn('status', ['draft', 'confirmed'])->count();
        $bookingVerifiedCount = TravelBooking::where('status', 'verified')->count();

        // 5. Pending Actions for HRD Follow-Up
        $pendingActions = $this->buildPendingActions();

        // 6. Recent HRD Activities from actual records
        $recentActivities = $this->buildRecentActivities();

        return [
            'summary' => [
                'total_employees' => $totalEmployees,
                'permanent_employees' => $permanentEmployees,
                'other_status_employees' => $otherStatusEmployees,
                'linked_active_accounts' => $linkedActiveAccounts,
                'total_divisions' => $divisions->count(),

                'total_leave_requests' => $totalLeaveRequests,
                'leave_pending' => $leavePendingCount,
                'leave_approved' => $leaveApprovedCount,
                'leave_rejected' => $leaveRejectedCount,

                'total_spds' => $totalSpds,
                'spd_pending' => $spdPendingCount,
                'spd_approved' => $spdApprovedCount,
                'spd_rejected' => $spdRejectedCount,
                'spd_reports_approved' => $approvedSpdReportsCount,

                'travel_queue_pending' => $travelQueuePendingCount,
                'travel_booked' => $travelBookedCount,
                'travel_ticket_issued' => $travelTicketIssuedCount,
                'travel_cancelled' => $travelCancelledCount,
                'booking_pending_verification' => $bookingConfirmedPendingTicket,
                'booking_verified' => $bookingVerifiedCount,
            ],
            'division_chart' => [
                'labels' => $divisions->pluck('name')->values()->all(),
                'counts' => $divisions->pluck('employees_count')->map(fn ($v) => (int) $v)->values()->all(),
            ],
            'pending_actions' => $pendingActions,
            'recent_activities' => $recentActivities,
            'recent_employees' => $recentEmployees,
        ];
    }

    /**
     * Collect real pending HRD follow-up items across Travel, Bookings, Leave, and SPD.
     */
    protected function buildPendingActions(): Collection
    {
        $items = collect();

        $pendingTravelRequests = TravelRequest::query()
            ->with('project')
            ->whereIn('status', ['pending', 'in_inquiry', 'quoted', 'waiting_confirmation'])
            ->latest('updated_at')
            ->limit(4)
            ->get();

        foreach ($pendingTravelRequests as $tr) {
            $statusLabel = match ($tr->status) {
                'in_inquiry' => 'In Inquiry',
                'quoted' => 'Quoted',
                'waiting_confirmation' => 'Waiting Confirmation',
                default => 'Pending',
            };

            $items->push([
                'module' => 'Travel Queue',
                'title' => $tr->request_number,
                'subtitle' => ($tr->project->name ?? 'SPD / Internal') . ' · ' . $statusLabel,
                'status_label' => $statusLabel,
                'status_tone' => $tr->status === 'quoted' ? 'info' : 'warning',
                'timestamp' => $tr->updated_at ?? $tr->created_at,
                'url' => route('travel.requests.show', $tr),
            ]);
        }

        $pendingBookings = TravelBooking::query()
            ->with('vendor')
            ->whereIn('status', ['draft', 'confirmed'])
            ->latest('updated_at')
            ->limit(3)
            ->get();

        foreach ($pendingBookings as $booking) {
            $items->push([
                'module' => 'Booking & Tiket',
                'title' => $booking->booking_number,
                'subtitle' => ($booking->vendor->name ?? 'Vendor Travel') . ' · Menunggu tiket/verifikasi',
                'status_label' => ucfirst($booking->status),
                'status_tone' => 'warning',
                'timestamp' => $booking->updated_at ?? $booking->created_at,
                'url' => route('travel.bookings.show', $booking),
            ]);
        }

        $pendingLeaves = LeaveRequest::query()
            ->with('employee')
            ->whereIn('status', ['pending_manager', 'pending_hr'])
            ->latest('created_at')
            ->limit(3)
            ->get();

        foreach ($pendingLeaves as $leave) {
            $items->push([
                'module' => 'Leave',
                'title' => $leave->employee->full_name ?? 'Employee',
                'subtitle' => ucfirst($leave->leave_type) . ' Leave · ' . (int) $leave->total_days . ' hari',
                'status_label' => $leave->status === 'pending_hr' ? 'Pending HR' : 'Pending Manager',
                'status_tone' => 'warning',
                'timestamp' => $leave->created_at,
                'url' => route('leave-monitoring.show', $leave),
            ]);
        }

        $pendingSpds = Spd::query()
            ->with(['employee', 'project'])
            ->whereIn('status', ['pending_manager', 'pending_approval', 'pending_document', 'submitted'])
            ->latest('created_at')
            ->limit(3)
            ->get();

        foreach ($pendingSpds as $spd) {
            $items->push([
                'module' => 'SPD',
                'title' => $spd->spd_number ?: ('SPD #' . $spd->id),
                'subtitle' => ($spd->employee->full_name ?? 'Employee') . ' · ' . ($spd->destination ?? '-'),
                'status_label' => ucfirst(str_replace('_', ' ', $spd->status)),
                'status_tone' => 'warning',
                'timestamp' => $spd->created_at,
                'url' => route('spds.show', $spd),
            ]);
        }

        return $items
            ->sortByDesc(fn (array $item) => $item['timestamp'] instanceof Carbon ? $item['timestamp']->timestamp : 0)
            ->take(6)
            ->values();
    }

    /**
     * Collect real recent HRD activities from Leave, SPD, Travel, and Employee records.
     */
    protected function buildRecentActivities(): Collection
    {
        $activities = collect();

        $recentLeaves = LeaveRequest::query()
            ->with('employee')
            ->latest('updated_at')
            ->limit(3)
            ->get();

        foreach ($recentLeaves as $leave) {
            $activities->push([
                'module' => 'Leave',
                'actor' => $leave->employee->full_name ?? 'Employee',
                'action' => strtoupper($leave->status),
                'description' => ucfirst($leave->leave_type) . ' leave (' . (int) $leave->total_days . ' hari)',
                'timestamp' => $leave->updated_at ?? $leave->created_at,
                'url' => route('leave-monitoring.show', $leave),
            ]);
        }

        $recentSpds = Spd::query()
            ->with('employee')
            ->latest('updated_at')
            ->limit(3)
            ->get();

        foreach ($recentSpds as $spd) {
            $activities->push([
                'module' => 'SPD',
                'actor' => $spd->employee->full_name ?? 'Employee',
                'action' => strtoupper($spd->status),
                'description' => ($spd->spd_number ?: ('SPD #' . $spd->id)) . ' ke ' . ($spd->destination ?? '-'),
                'timestamp' => $spd->updated_at ?? $spd->created_at,
                'url' => route('spds.show', $spd),
            ]);
        }

        $recentTravels = TravelRequest::query()
            ->with('project')
            ->latest('updated_at')
            ->limit(3)
            ->get();

        foreach ($recentTravels as $tr) {
            $activities->push([
                'module' => 'Travel',
                'actor' => $tr->request_number,
                'action' => strtoupper(str_replace('_', ' ', $tr->status)),
                'description' => ($tr->project->name ?? 'SPD Travel') . ' (' . ($tr->origin ?? '-') . ' → ' . ($tr->destination ?? '-') . ')',
                'timestamp' => $tr->updated_at ?? $tr->created_at,
                'url' => route('travel.requests.show', $tr),
            ]);
        }

        $recentBookings = TravelBooking::query()
            ->with('vendor')
            ->latest('updated_at')
            ->limit(2)
            ->get();

        foreach ($recentBookings as $booking) {
            $activities->push([
                'module' => 'Booking',
                'actor' => $booking->booking_number,
                'action' => strtoupper($booking->status),
                'description' => ($booking->category_label ?? 'Travel') . ' · ' . ($booking->vendor->name ?? 'Vendor'),
                'timestamp' => $booking->updated_at ?? $booking->created_at,
                'url' => route('travel.bookings.show', $booking),
            ]);
        }

        return $activities
            ->sortByDesc(fn (array $item) => $item['timestamp'] instanceof Carbon ? $item['timestamp']->timestamp : 0)
            ->take(6)
            ->values();
    }
}
