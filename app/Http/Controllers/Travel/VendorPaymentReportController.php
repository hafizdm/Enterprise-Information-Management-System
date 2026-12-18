<?php

namespace App\Http\Controllers\Travel;

use App\Http\Controllers\Controller;
use App\Models\Travel\TravelRfp;
use App\Models\Travel\Vendor;
use App\Services\Travel\SimpleXlsxExporter;
use App\Services\Travel\VendorPaymentReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class VendorPaymentReportController extends Controller
{
    public function __construct(
        protected VendorPaymentReportService $reportService,
        protected SimpleXlsxExporter $xlsxExporter
    ) {}

    /**
     * Display the Vendor Payment Report for Finance.
     */
    public function index(Request $request): View|RedirectResponse
    {
        Gate::authorize('viewVendorPaymentReport', TravelRfp::class);

        $filters = $this->reportService->normalizeFilters($request->query());
        $perPage = $filters['per_page'];
        $allowedPerPage = [5, 10, 25, 50, 100];

        $rfps = $this->reportService
            ->buildReportQuery($filters)
            ->paginate($perPage)
            ->withQueryString();

        if ($rfps->currentPage() > $rfps->lastPage() && $rfps->total() > 0) {
            return redirect()->route('travel.finance.payment-report.index', array_merge($request->query(), [
                'page' => $rfps->lastPage(),
            ]));
        }

        $summary = $this->reportService->getPaidSummary($filters);
        $vendors = Vendor::where('is_active', true)->orderBy('name')->get();

        return view('travel.finance.reports.vendor_payments', compact(
            'rfps',
            'summary',
            'filters',
            'vendors',
            'perPage',
            'allowedPerPage'
        ));
    }

    /**
     * Export Vendor Payment Report as native OpenXML Excel (.xlsx).
     * Exports all records matching the active filters (not restricted to current pagination page).
     */
    public function exportExcel(Request $request): Response
    {
        Gate::authorize('viewVendorPaymentReport', TravelRfp::class);

        $filters = $this->reportService->normalizeFilters($request->query());
        $rfps = $this->reportService->buildReportQuery($filters)->get();
        $summary = $this->reportService->getPaidSummary($filters);
        $selectedVendor = !empty($filters['vendor_id']) ? Vendor::find($filters['vendor_id']) : null;
        $meta = $this->reportService->buildExportMeta($filters, $selectedVendor);

        $binary = $this->xlsxExporter->generateVendorPaymentReportXlsx($rfps, $summary, $meta);
        $filename = 'vendor-payment-report-' . now()->format('Ymd-His') . '.xlsx';

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'max-age=0, no-cache, no-store, must-revalidate',
            'Pragma' => 'public',
        ]);
    }

    /**
     * Export Vendor Payment Report as A4 Landscape PDF.
     * Exports all records matching the active filters (not restricted to current pagination page).
     */
    public function exportPdf(Request $request): Response
    {
        Gate::authorize('viewVendorPaymentReport', TravelRfp::class);

        $filters = $this->reportService->normalizeFilters($request->query());
        $rfps = $this->reportService->buildReportQuery($filters)->get();
        $summary = $this->reportService->getPaidSummary($filters);
        $selectedVendor = !empty($filters['vendor_id']) ? Vendor::find($filters['vendor_id']) : null;
        $meta = $this->reportService->buildExportMeta($filters, $selectedVendor);

        $filename = 'vendor-payment-report-' . now()->format('Ymd-His') . '.pdf';

        $pdf = Pdf::loadView('travel.finance.reports.vendor_payments_pdf', compact(
            'rfps',
            'summary',
            'filters',
            'meta'
        ))->setPaper('a4', 'landscape');

        return $pdf->download($filename);
    }
}
