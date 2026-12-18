<?php

namespace App\Http\Controllers\Travel;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Travel\TravelOrder;
use App\Models\Travel\TravelTicket;
use App\Models\Travel\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;

class TravelOrderController extends Controller
{
    /**
     * Display a listing of the travel orders.
     */
    public function index(Request $request): View|RedirectResponse
    {
        Gate::authorize('viewAny', TravelOrder::class);

        $user = $request->user();

        $query = TravelOrder::with([
            'booking',
            'travelRequest.project',
            'travelRequest.passengers',
            'vendor',
            'rfp',
            'rfpOrder.rfp',
            'bookingService.passengers',
            'bookingService.quotationService.passengers',
            'activeTicket.passenger',
        ])->latest('id');

        // Scoping Hybrid untuk HR/GA Site
        if (($user->hasRole('HR/GA Site') || $user->can('travel.site-request'))
            && !$user->hasRole(['HRD', 'System Administrator', 'Super Admin', 'Admin', 'Management'])
            && !$user->can('travel.manage')) {

            $userProjectId = $user->employee?->project_id;

            $query->whereHas('travelRequest', function ($q) use ($user, $userProjectId) {
                $q->where('source_type', 'project')
                    ->where(function ($sub) use ($user, $userProjectId) {
                        $sub->where('created_by', $user->id);
                        if ($userProjectId) {
                            $sub->orWhere('project_id', $userProjectId);
                        }
                    });
            });
        }

        // Filters & Search
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'LIKE', "%{$search}%")
                    ->orWhere('service_name', 'LIKE', "%{$search}%")
                    ->orWhereHas('booking', fn ($b) => $b->where('booking_number', 'LIKE', "%{$search}%"))
                    ->orWhereHas('travelRequest', fn ($tr) => $tr->where('request_number', 'LIKE', "%{$search}%"));
            });
        }

        if ($vendorId = $request->input('vendor_id')) {
            $query->where('vendor_id', $vendorId);
        }

        if ($category = $request->input('service_category')) {
            $query->where('service_category', $category);
        }

        if ($status = $request->input('status')) {
            if ($status === 'draft') {
                $query->where('status', 'draft')
                    ->where(function ($q) {
                        $q->whereNull('travel_rfp_id')
                            ->orWhereHas('rfp', fn ($sub) => $sub->where('status', 'cancelled'));
                    })
                    ->whereDoesntHave('rfpOrder', function ($q) {
                        $q->whereHas('rfp', fn ($sub) => $sub->whereIn('status', ['unpaid', 'paid']));
                    });
            } elseif ($status === 'unpaid') {
                $query->where(function ($q) {
                    $q->whereHas('rfp', fn ($sub) => $sub->where('status', 'unpaid'))
                        ->orWhereHas('rfpOrder.rfp', fn ($sub) => $sub->where('status', 'unpaid'));
                });
            } elseif ($status === 'paid') {
                $query->where(function ($q) {
                    $q->whereHas('rfp', fn ($sub) => $sub->where('status', 'paid'))
                        ->orWhereHas('rfpOrder.rfp', fn ($sub) => $sub->where('status', 'paid'));
                });
            } elseif ($status === 'rfp_created') {
                $query->where(function ($q) {
                    $q->whereNotNull('travel_rfp_id')
                        ->orWhereHas('rfpOrder');
                });
            } else {
                $query->where('status', $status);
            }
        }

        if ($projectId = $request->input('project_id')) {
            $query->whereHas('travelRequest', fn ($tr) => $tr->where('project_id', $projectId));
        }

        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $allowedPerPage = [5, 10, 25, 50, 100];
        $requestedPerPage = (int) $request->input('per_page', 10);
        $perPage = in_array($requestedPerPage, $allowedPerPage, true) ? $requestedPerPage : 10;

        $orders = $query->paginate($perPage)->withQueryString();

        if ($orders->currentPage() > $orders->lastPage() && $orders->total() > 0) {
            return redirect()->route('travel.orders.index', array_merge($request->query(), [
                'page' => $orders->lastPage(),
            ]));
        }

        $vendors = Vendor::where('is_active', true)->orderBy('name')->get();
        $projects = Project::orderBy('name')->get();

        return view('travel.orders.index', compact('orders', 'vendors', 'projects', 'perPage', 'allowedPerPage'));
    }

    /**
     * Display the specified travel order.
     */
    public function show(TravelOrder $order): View
    {
        Gate::authorize('view', $order);

        $order->loadMissing([
            'rfp',
            'rfpOrder.rfp',
            'bookingService.passengers',
            'bookingService.quotationService.passengers',
            'booking.travelRequest.passengers',
            'travelRequest.project',
            'travelRequest.creator',
            'vendor',
            'tickets.uploadedBy.employee',
            'tickets.uploadedBy.vendor',
            'tickets.verifiedBy.employee',
            'tickets.passenger',
            'activeTicket',
            'submittedBy',
            'receivedBy',
        ]);

        return view('travel.orders.show', compact('order'));
    }

    /**
     * Securely download or view ticket document related to this travel order.
     */
    public function downloadTicket(TravelOrder $order, TravelTicket $ticket): StreamedResponse
    {
        Gate::authorize('view', $order);

        // Security check: pastikan ticket benar-benar milik service dari order ini
        abort_unless((int) $ticket->travel_booking_service_id === (int) $order->travel_booking_service_id, 404, 'Berkas tiket tidak terkait dengan Travel Order ini.');

        abort_unless(Storage::disk('local')->exists($ticket->file_path), 404, 'Berkas tiket fisik tidak ditemukan pada server.');

        return Storage::disk('local')->download($ticket->file_path, $ticket->file_name);
    }
}
