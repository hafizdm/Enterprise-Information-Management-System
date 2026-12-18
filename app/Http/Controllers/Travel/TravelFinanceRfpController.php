<?php

namespace App\Http\Controllers\Travel;

use App\Http\Controllers\Controller;
use App\Models\Travel\TravelRfp;
use App\Models\Travel\Vendor;
use App\Services\Travel\TravelRfpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TravelFinanceRfpController extends Controller
{
    public function __construct(
        protected TravelRfpService $rfpService
    ) {}

    /**
     * Display a listing of RFPs for Finance Monitoring.
     */
    public function index(Request $request): View|RedirectResponse
    {
        Gate::authorize('monitor', TravelRfp::class);

        $query = TravelRfp::with([
            'vendor',
            'creator',
            'paidBy.employee',
            'travelOrders.travelRequest.project',
        ])->latest('id');

        // 1. Search by No. RFP or Invoice Number
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('rfp_number', 'LIKE', "%{$search}%")
                    ->orWhere('invoice_number', 'LIKE', "%{$search}%");
            });
        }

        // 2. Filter by Vendor
        if ($vendorId = $request->input('vendor_id')) {
            $query->where('vendor_id', $vendorId);
        }

        // 3. Filter by Payment Status (unpaid, paid)
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        // 4. Filter by RFP Date Period
        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('rfp_date', '>=', $dateFrom);
        }

        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('rfp_date', '<=', $dateTo);
        }

        // 5. Filter by Due Status (strictly on UNPAID RFPs)
        if ($dueStatus = $request->input('due_status')) {
            $today = \Carbon\Carbon::today()->toDateString();
            $query->where('status', 'unpaid');

            match ($dueStatus) {
                TravelRfp::DUE_STATUS_OVERDUE => $query->whereNotNull('due_date')->whereDate('due_date', '<', $today),
                TravelRfp::DUE_STATUS_DUE_TODAY => $query->whereDate('due_date', '=', $today),
                TravelRfp::DUE_STATUS_UPCOMING => $query->whereNotNull('due_date')->whereDate('due_date', '>', $today),
                TravelRfp::DUE_STATUS_NO_DUE_DATE => $query->whereNull('due_date'),
                default => null,
            };
        }

        // Pagination whitelist: 5, 10, 25, 50, 100 (default: 10)
        $allowedPerPage = [5, 10, 25, 50, 100];
        $requestedPerPage = (int) $request->input('per_page', 10);
        $perPage = in_array($requestedPerPage, $allowedPerPage, true) ? $requestedPerPage : 10;

        $rfps = $query->paginate($perPage)->withQueryString();

        if ($rfps->currentPage() > $rfps->lastPage() && $rfps->total() > 0) {
            return redirect()->route('travel.finance.rfps.index', array_merge($request->query(), [
                'page' => $rfps->lastPage(),
            ]));
        }

        $vendors = Vendor::where('is_active', true)->orderBy('name')->get();

        return view('travel.finance.rfps.index', compact('rfps', 'vendors', 'perPage', 'allowedPerPage'));
    }

    /**
     * Display RFP details for Finance.
     */
    public function show(TravelRfp $rfp): View
    {
        Gate::authorize('monitor', TravelRfp::class);

        $rfp->loadMissing([
            'vendor',
            'creator.employee',
            'paidBy.employee',
            'statusHistories.changedBy.employee',
            'travelOrders.rfpOrder',
            'travelOrders.booking',
            'travelOrders.bookingService.passengers',
            'travelOrders.bookingService.quotationService.passengers',
            'travelOrders.travelRequest.project',
            'travelOrders.activeTicket.passenger',
            'travelOrders.tickets',
        ]);

        return view('travel.finance.rfps.show', compact('rfp'));
    }

    /**
     * Mark RFP as Paid by Finance.
     */
    public function markAsPaid(Request $request, TravelRfp $rfp): RedirectResponse
    {
        Gate::authorize('markAsPaid', $rfp);

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $oldStatus = $rfp->status;
        $this->rfpService->markAsPaid($rfp, $request->user(), $validated['notes'] ?? null);

        app(\App\Services\SystemActivityLogger::class)->log([
            'module' => 'Finance',
            'feature' => 'Travel RFP Payment',
            'action' => \App\Services\SystemActivityLogger::ACTION_APPROVE,
            'description' => "Pembayaran RFP #{$rfp->rfp_number} dikonfirmasi sebagai LUNAS (PAID).",
            'subject' => $rfp,
            'status' => \App\Services\SystemActivityLogger::STATUS_SUCCESS,
            'old_values' => ['status' => $oldStatus],
            'new_values' => ['status' => 'paid', 'notes' => $validated['notes'] ?? null],
            'properties' => ['rfp_number' => $rfp->rfp_number, 'total_expenses' => $rfp->total_expenses],
        ]);

        return redirect()->back()
            ->with('success', "Pembayaran RFP #{$rfp->rfp_number} berhasil dikonfirmasi sebagai LUNAS (PAID).");
    }

    /**
     * Set or update RFP due date by Finance.
     */
    public function updateDueDate(Request $request, TravelRfp $rfp): RedirectResponse
    {
        Gate::authorize('updateDueDate', $rfp);

        $validated = $request->validate([
            'due_date' => ['nullable', 'date', 'after_or_equal:' . $rfp->rfp_date->toDateString()],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'due_date.date' => 'Format tanggal jatuh tempo tidak valid.',
            'due_date.after_or_equal' => 'Tanggal jatuh tempo tidak boleh lebih awal dari tanggal RFP (' . $rfp->rfp_date->format('d/m/Y') . ').',
        ]);

        $result = $this->rfpService->updateDueDate($rfp, $validated['due_date'] ?? null, $request->user());
        $updatedRfp = $result['rfp'];

        app(\App\Services\SystemActivityLogger::class)->log([
            'module' => 'Finance',
            'feature' => 'Travel RFP Due Date',
            'action' => \App\Services\SystemActivityLogger::ACTION_UPDATE,
            'description' => "Due Date RFP #{$updatedRfp->rfp_number} diperbarui oleh Finance.",
            'subject' => $updatedRfp,
            'status' => \App\Services\SystemActivityLogger::STATUS_SUCCESS,
            'old_values' => ['due_date' => $result['old_due_date']],
            'new_values' => [
                'due_date' => $result['new_due_date'],
                'notes' => $validated['notes'] ?? null,
            ],
            'properties' => [
                'rfp_number' => $updatedRfp->rfp_number,
                'invoice_number' => $updatedRfp->invoice_number,
            ],
        ]);

        $msg = $result['new_due_date']
            ? "Due Date RFP #{$updatedRfp->rfp_number} berhasil diperbarui menjadi " . $updatedRfp->due_date->format('d/m/Y') . '.'
            : "Due Date RFP #{$updatedRfp->rfp_number} berhasil dikosongkan.";

        return redirect()->back()->with('success', $msg);
    }
}
