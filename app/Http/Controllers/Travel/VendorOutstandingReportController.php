<?php

namespace App\Http\Controllers\Travel;

use App\Http\Controllers\Controller;
use App\Models\Travel\TravelRfp;
use App\Models\Travel\Vendor;
use App\Services\Notification\Exceptions\DuplicateDeliveryRequestException;
use App\Services\Notification\NotificationSettingService;
use App\Services\Notification\VendorOutstandingReportDeliveryService;
use App\Services\Travel\SimpleXlsxExporter;
use App\Services\Travel\VendorOutstandingReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class VendorOutstandingReportController extends Controller
{
    public function __construct(
        protected VendorOutstandingReportService $reportService,
        protected SimpleXlsxExporter $xlsxExporter,
        protected NotificationSettingService $notificationSettingService,
        protected VendorOutstandingReportDeliveryService $deliveryService
    ) {}

    /**
     * Display the Vendor Outstanding Report for Finance.
     */
    public function index(Request $request): View|RedirectResponse
    {
        Gate::authorize('viewVendorOutstandingReport', TravelRfp::class);

        $filters = $this->reportService->normalizeFilters($request->query());
        $perPage = $filters['per_page'];
        $allowedPerPage = [5, 10, 25, 50, 100];

        $rfps = $this->reportService
            ->buildReportQuery($filters)
            ->paginate($perPage)
            ->withQueryString();

        // Calculate and attach age and aging bucket properties to each RFP item
        $rfps->getCollection()->transform(function ($rfp) {
            $rfp->age_days = $this->reportService->calculateAgeDays($rfp->rfp_date);
            $rfp->aging_bucket = $this->reportService->determineAgingBucket($rfp->age_days);
            $rfp->aging_bucket_label = $this->reportService->getAgingBucketLabel($rfp->aging_bucket);

            return $rfp;
        });

        if ($rfps->currentPage() > $rfps->lastPage() && $rfps->total() > 0) {
            return redirect()->route('travel.finance.outstanding-report.index', array_merge($request->query(), [
                'page' => $rfps->lastPage(),
            ]));
        }

        $summary = $this->reportService->getSummary($filters);
        $vendorRecap = $this->reportService->getVendorRecap($filters);
        $vendors = Vendor::where('is_active', true)->orderBy('name')->get();
        $agingBuckets = $this->reportService->getAgingBuckets();
        $emailRecipientPreview = $this->notificationSettingService->resolveRecipients(
            NotificationSettingService::MODULE_TRAVEL,
            NotificationSettingService::TYPE_OUTSTANDING_REPORT,
            NotificationSettingService::CHANNEL_EMAIL
        );
        $manualSendToken = (string) Str::uuid();

        return view('travel.finance.reports.vendor_outstandings', compact(
            'rfps',
            'summary',
            'vendorRecap',
            'filters',
            'vendors',
            'agingBuckets',
            'perPage',
            'allowedPerPage',
            'emailRecipientPreview',
            'manualSendToken'
        ));
    }

    /**
     * Enqueue manual Vendor Outstanding Report email delivery (asynchronous via Queue).
     * Never generates PDF or calls Microsoft Graph synchronously inside the HTTP request.
     */
    public function sendEmail(Request $request): RedirectResponse
    {
        Gate::authorize('viewVendorOutstandingReport', TravelRfp::class);

        $validated = $request->validate([
            'client_request_token' => ['nullable', 'string', 'max:100'],
            'vendor_id' => ['nullable'],
            'aging_bucket' => ['nullable', 'string', 'max:50'],
            'date_from' => ['nullable', 'string', 'max:30'],
            'date_to' => ['nullable', 'string', 'max:30'],
            'search' => ['nullable', 'string', 'max:255'],
            'sort_by' => ['nullable', 'string', 'max:50'],
            'sort_dir' => ['nullable', 'string', 'max:10'],
            'per_page' => ['nullable'],
        ]);

        $rawFilterInput = $request->only([
            'vendor_id',
            'aging_bucket',
            'date_from',
            'date_to',
            'search',
            'sort_by',
            'sort_dir',
            'per_page',
        ]);

        $redirectQuery = array_filter(
            $rawFilterInput,
            static fn ($val) => $val !== null && $val !== ''
        );

        $resolved = $this->notificationSettingService->resolveRecipients(
            NotificationSettingService::MODULE_TRAVEL,
            NotificationSettingService::TYPE_OUTSTANDING_REPORT,
            NotificationSettingService::CHANNEL_EMAIL
        );

        if (!$resolved['is_deliverable']) {
            $errorMessage = $resolved['failure_reason']
                ?? 'Pengiriman email tidak dapat dilakukan karena tidak terdapat penerima utama (TO) aktif.';

            return redirect()
                ->route('travel.finance.outstanding-report.index', $redirectQuery)
                ->with('error', $errorMessage)
                ->withErrors(['recipients_to' => $errorMessage]);
        }

        $filters = $this->reportService->normalizeFilters($rawFilterInput);

        try {
            $log = $this->deliveryService->createDeliveryRequest(
                triggerType: 'manual',
                triggeredByUserId: (int) $request->user()->id,
                rawFilters: $filters,
                clientRequestToken: $validated['client_request_token'] ?? null,
                dispatchJob: true
            );
        } catch (DuplicateDeliveryRequestException $e) {
            return redirect()
                ->route('travel.finance.outstanding-report.index', $redirectQuery)
                ->with(
                    'warning',
                    'Permintaan pengiriman email ini sudah tercatat di antrean pengiriman (' . $e->deliveryRequestKey . ') sehingga tidak dibuat duplikat.'
                );
        }

        return redirect()
            ->route('travel.finance.outstanding-report.index', $redirectQuery)
            ->with(
                'success',
                'Permintaan pengiriman email Vendor Outstanding Report telah masuk ke antrean pengiriman (Ref: ' . $log->delivery_request_key . ').'
            );
    }

    /**
     * Export Vendor Outstanding Report as native OpenXML Excel (.xlsx).
     * Exports all records matching the active filters (not restricted to current pagination page).
     */
    public function exportExcel(Request $request): Response
    {
        Gate::authorize('viewVendorOutstandingReport', TravelRfp::class);

        $filters = $this->reportService->normalizeFilters($request->query());
        $rfps = $this->reportService->buildReportQuery($filters)->get();

        $rfps->transform(function ($rfp) {
            $rfp->age_days = $this->reportService->calculateAgeDays($rfp->rfp_date);
            $rfp->aging_bucket = $this->reportService->determineAgingBucket($rfp->age_days);
            $rfp->aging_bucket_label = $this->reportService->getAgingBucketLabel($rfp->aging_bucket);

            return $rfp;
        });

        $summary = $this->reportService->getSummary($filters);
        $vendorRecap = $this->reportService->getVendorRecap($filters);
        $selectedVendor = !empty($filters['vendor_id']) ? Vendor::find($filters['vendor_id']) : null;
        $meta = $this->reportService->buildExportMeta($filters, $selectedVendor);

        $binary = $this->xlsxExporter->generateVendorOutstandingReportXlsx($rfps, $vendorRecap, $summary, $meta);
        $filename = 'vendor-outstanding-report-' . now()->format('Ymd-His') . '.xlsx';

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'max-age=0, no-cache, no-store, must-revalidate',
            'Pragma' => 'public',
        ]);
    }

    /**
     * Export Vendor Outstanding Report as A4 Landscape PDF.
     * Exports all records matching the active filters (not restricted to current pagination page).
     */
    public function exportPdf(Request $request): Response
    {
        Gate::authorize('viewVendorOutstandingReport', TravelRfp::class);

        $filters = $this->reportService->normalizeFilters($request->query());
        $rfps = $this->reportService->buildReportQuery($filters)->get();

        $rfps->transform(function ($rfp) {
            $rfp->age_days = $this->reportService->calculateAgeDays($rfp->rfp_date);
            $rfp->aging_bucket = $this->reportService->determineAgingBucket($rfp->age_days);
            $rfp->aging_bucket_label = $this->reportService->getAgingBucketLabel($rfp->aging_bucket);

            return $rfp;
        });

        $summary = $this->reportService->getSummary($filters);
        $vendorRecap = $this->reportService->getVendorRecap($filters);
        $selectedVendor = !empty($filters['vendor_id']) ? Vendor::find($filters['vendor_id']) : null;
        $meta = $this->reportService->buildExportMeta($filters, $selectedVendor);

        $filename = 'vendor-outstanding-report-' . now()->format('Ymd-His') . '.pdf';

        $pdf = Pdf::loadView('travel.finance.reports.vendor_outstandings_pdf', compact(
            'rfps',
            'summary',
            'vendorRecap',
            'filters',
            'meta'
        ))->setPaper('a4', 'landscape');

        return $pdf->download($filename);
    }
}
