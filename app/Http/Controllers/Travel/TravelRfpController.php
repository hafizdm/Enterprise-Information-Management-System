<?php

namespace App\Http\Controllers\Travel;

use App\Http\Controllers\Controller;
use App\Models\Travel\TravelOrder;
use App\Models\Travel\TravelRfp;
use App\Models\Travel\Vendor;
use App\Services\Travel\TravelRfpService;
use App\Services\Travel\TravelTaxConfigService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;

class TravelRfpController extends Controller
{
    public function __construct(
        protected TravelRfpService $rfpService,
        protected TravelTaxConfigService $taxConfigService
    ) {}

    /**
     * Display a listing of RFPs.
     */
    public function index(Request $request): View|RedirectResponse
    {
        Gate::authorize('viewAny', TravelRfp::class);

        $query = TravelRfp::with([
            'vendor',
            'creator',
            'travelOrders',
        ])->latest('id');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('rfp_number', 'LIKE', "%{$search}%")
                    ->orWhere('invoice_number', 'LIKE', "%{$search}%");
            });
        }

        if ($vendorId = $request->input('vendor_id')) {
            $query->where('vendor_id', $vendorId);
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('rfp_date', '>=', $dateFrom);
        }

        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('rfp_date', '<=', $dateTo);
        }

        $allowedPerPage = [5, 10, 25, 50, 100];
        $requestedPerPage = (int) $request->input('per_page', 10);
        $perPage = in_array($requestedPerPage, $allowedPerPage, true) ? $requestedPerPage : 10;

        $rfps = $query->paginate($perPage)->withQueryString();

        if ($rfps->currentPage() > $rfps->lastPage() && $rfps->total() > 0) {
            return redirect()->route('travel.rfps.index', array_merge($request->query(), [
                'page' => $rfps->lastPage(),
            ]));
        }

        $vendors = Vendor::where('is_active', true)->orderBy('name')->get();

        return view('travel.rfps.index', compact('rfps', 'vendors', 'perPage', 'allowedPerPage'));
    }

    /**
     * Show the form for creating a new RFP.
     */
    public function create(Request $request): View
    {
        Gate::authorize('create', TravelRfp::class);

        $vendors = Vendor::where('is_active', true)->orderBy('name')->get();

        $creditLimitService = app(\App\Services\Travel\VendorCreditLimitService::class);
        $vendorCreditData = [];
        foreach ($vendors as $v) {
            $vendorCreditData[$v->id] = $creditLimitService->getCreditSummary($v);
        }

        // Ambil Travel Orders yang belum tergabung dalam RFP aktif dan tidak dibatalkan
        $availableOrders = TravelOrder::whereNull('travel_rfp_id')
            ->where('status', '!=', 'cancelled')
            ->with([
                'vendor',
                'booking',
                'bookingService.booking',
                'bookingService.passengers',
                'bookingService.quotationService.passengers',
                'travelRequest.project',
                'activeTicket.passenger',
            ])
            ->latest('id')
            ->get();

        $activeVatRate = $this->taxConfigService->getActiveVatRate();

        return view('travel.rfps.create', compact('vendors', 'availableOrders', 'activeVatRate', 'vendorCreditData'));
    }

    /**
     * Store a newly created RFP in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', TravelRfp::class);

        $validated = $request->validate([
            'rfp_number' => ['required', 'string', 'max:100', 'unique:travel_rfps,rfp_number'],
            'due_date' => ['nullable', 'date', 'after_or_equal:' . now()->toDateString()],
            'vendor_id' => ['required', 'integer', 'exists:vendors,id'],
            'invoice_number' => ['required', 'string', 'max:100'],
            'travel_order_ids' => ['required', 'array', 'min:1'],
            'travel_order_ids.*' => ['required', 'integer', 'exists:travel_orders,id'],
            'dpp_amounts' => ['nullable', 'array'],
            'dpp_amounts.*' => ['nullable', 'numeric', 'min:0'],
            'invoice_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'rfp_number.required' => 'Nomor RFP wajib diisi.',
            'rfp_number.unique' => 'Nomor RFP ini sudah pernah digunakan.',
            'vendor_id.required' => 'Rekanan vendor wajib dipilih.',
            'invoice_number.required' => 'Nomor Invoice wajib diisi.',
            'travel_order_ids.required' => 'Pilih minimal satu Travel Order untuk membuat RFP.',
            'travel_order_ids.min' => 'Pilih minimal satu Travel Order untuk membuat RFP.',
            'dpp_amounts.*.numeric' => 'Nominal DPP harus berupa angka yang valid.',
            'dpp_amounts.*.min' => 'Nominal DPP tidak boleh bernilai negatif.',
            'invoice_file.file' => 'Berkas invoice yang diunggah tidak valid.',
            'invoice_file.mimes' => 'Berkas invoice harus berupa dokumen PDF atau gambar (JPG, JPEG, PNG).',
            'invoice_file.max' => 'Ukuran file melebihi batas maksimal 10 MB. Silakan kompres file atau pilih file lain.',
            'invoice_file.uploaded' => 'Ukuran file melebihi batas maksimal 10 MB. Silakan kompres file atau pilih file lain.',
            'due_date.date' => 'Format tanggal jatuh tempo tidak valid.',
            'due_date.after_or_equal' => 'Tanggal jatuh tempo tidak boleh lebih awal dari tanggal RFP.',
        ]);

        $rfp = $this->rfpService->createRfp($validated, $request->file('invoice_file'), $request->user());

        return redirect()->route('travel.rfps.show', $rfp)
            ->with('success', "RFP #{$rfp->rfp_number} berhasil dibuat dengan total {$rfp->travelOrders()->count()} Travel Order.");
    }

    /**
     * Display the specified RFP.
     */
    public function show(TravelRfp $rfp): View
    {
        Gate::authorize('view', $rfp);

        $rfp->loadMissing([
            'vendor',
            'creator.employee',
            'paidBy.employee',
            'travelOrders.rfpOrder',
            'travelOrders.booking',
            'travelOrders.bookingService.passengers',
            'travelOrders.bookingService.quotationService.passengers',
            'travelOrders.travelRequest.project',
            'travelOrders.activeTicket.passenger',
            'travelOrders.tickets',
        ]);

        return view('travel.rfps.show', compact('rfp'));
    }

    /**
     * Securely download or view invoice document.
     */
    public function downloadInvoice(TravelRfp $rfp): StreamedResponse
    {
        Gate::authorize('downloadInvoice', $rfp);

        abort_unless(
            $rfp->invoice_file_path && Storage::disk('local')->exists($rfp->invoice_file_path),
            404,
            'Berkas invoice tidak ditemukan pada penyimpanan server.'
        );

        return Storage::disk('local')->download($rfp->invoice_file_path, $rfp->invoice_file_name ?? 'invoice.pdf');
    }

    /**
     * Upload or update invoice document for the RFP.
     */
    public function uploadInvoice(Request $request, TravelRfp $rfp): RedirectResponse
    {
        Gate::authorize('update', $rfp);

        $validated = $request->validate([
            'invoice_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'invoice_number' => ['nullable', 'string', 'max:100'],
            'due_date' => ['nullable', 'date', 'after_or_equal:' . $rfp->rfp_date->toDateString()],
        ], [
            'invoice_file.required' => 'Pilih berkas invoice untuk diunggah.',
            'invoice_file.file' => 'Berkas invoice yang diunggah tidak valid.',
            'invoice_file.mimes' => 'Berkas invoice harus berupa PDF atau gambar (JPG, JPEG, PNG).',
            'invoice_file.max' => 'Ukuran file melebihi batas maksimal 10 MB. Silakan kompres file atau pilih file lain.',
            'invoice_file.uploaded' => 'Ukuran file melebihi batas maksimal 10 MB. Silakan kompres file atau pilih file lain.',
            'due_date.date' => 'Format tanggal jatuh tempo tidak valid.',
            'due_date.after_or_equal' => 'Tanggal jatuh tempo tidak boleh lebih awal dari tanggal RFP.',
        ]);

        $oldDueDate = $rfp->due_date?->toDateString();
        $hasDueDateField = $request->has('due_date');
        $updatedRfp = $this->rfpService->uploadInvoice(
            $rfp,
            $request->file('invoice_file'),
            $validated['invoice_number'] ?? null,
            $request->user(),
            $validated['due_date'] ?? null,
            $hasDueDateField
        );

        $newDueDate = $updatedRfp->due_date?->toDateString();
        if ($hasDueDateField && $oldDueDate !== $newDueDate) {
            app(\App\Services\SystemActivityLogger::class)->log([
                'module' => 'Travel',
                'feature' => 'Travel RFP Due Date',
                'action' => \App\Services\SystemActivityLogger::ACTION_UPDATE,
                'description' => "Due Date RFP #{$updatedRfp->rfp_number} diperbarui saat unggah invoice.",
                'subject' => $updatedRfp,
                'status' => \App\Services\SystemActivityLogger::STATUS_SUCCESS,
                'old_values' => ['due_date' => $oldDueDate],
                'new_values' => ['due_date' => $newDueDate],
                'properties' => ['rfp_number' => $updatedRfp->rfp_number, 'invoice_number' => $updatedRfp->invoice_number],
            ]);
        }

        return redirect()->route('travel.rfps.show', $rfp)
            ->with('success', 'Dokumen invoice berhasil diunggah.');
    }

    /**
     * Mark RFP as Paid by Finance or Admin.
     */
    public function markAsPaid(Request $request, TravelRfp $rfp): RedirectResponse
    {
        Gate::authorize('markAsPaid', $rfp);

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->rfpService->markAsPaid($rfp, $request->user(), $validated['notes'] ?? null);

        return redirect()->back()
            ->with('success', "Pembayaran RFP #{$rfp->rfp_number} berhasil dikonfirmasi sebagai LUNAS (PAID).");
    }
}
