<?php

namespace App\Services\Travel;

use App\Models\Travel\TravelRfp;
use App\Models\Travel\Vendor;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class VendorPaymentReportService
{
    public const DATE_BASIS_PAYMENT = 'payment_date';
    public const DATE_BASIS_RFP = 'rfp_date';

    public const STATUS_ALL = 'all';
    public const STATUS_PAID = 'paid';
    public const STATUS_UNPAID = 'unpaid';
    public const STATUS_CANCELLED = 'cancelled';

    /**
     * Allowed sorting columns to prevent SQL injection.
     */
    public const ALLOWED_SORTS = [
        'paid_at',
        'rfp_date',
        'rfp_number',
        'invoice_number',
        'total_dpp',
        'vat_amount',
        'total_expenses',
        'status',
    ];

    /**
     * Normalize and validate incoming filter parameters with approved defaults:
     * - Default status = 'paid'
     * - Default date_basis = 'payment_date'
     * - Default date range = current month (unless explicitly cleared/reset or omitted)
     *
     * @param array<string, mixed> $input
     * @return array{
     *     status: string,
     *     date_basis: string,
     *     date_basis_label: string,
     *     date_from: string|null,
     *     date_to: string|null,
     *     vendor_id: int|null,
     *     search: string|null,
     *     sort_by: string,
     *     sort_dir: string,
     *     per_page: int
     * }
     */
    public function normalizeFilters(array $input): array
    {
        $allowedStatuses = [
            self::STATUS_ALL,
            self::STATUS_PAID,
            self::STATUS_UNPAID,
            self::STATUS_CANCELLED,
        ];
        $rawStatus = strtolower(trim((string) ($input['status'] ?? self::STATUS_PAID)));
        $status = in_array($rawStatus, $allowedStatuses, true) ? $rawStatus : self::STATUS_PAID;

        $allowedDateBases = [self::DATE_BASIS_PAYMENT, self::DATE_BASIS_RFP];
        $rawBasis = strtolower(trim((string) ($input['date_basis'] ?? self::DATE_BASIS_PAYMENT)));
        $dateBasis = in_array($rawBasis, $allowedDateBases, true) ? $rawBasis : self::DATE_BASIS_PAYMENT;

        $dateBasisLabel = $dateBasis === self::DATE_BASIS_PAYMENT
            ? 'Payment Date (paid_at)'
            : 'RFP Date (rfp_date)';

        // Date range: if neither date_from nor date_to nor explicit filter submission flag is provided,
        // keep null if explicitly passed as empty string, or use provided valid Y-m-d dates.
        $dateFrom = $this->sanitizeDate($input['date_from'] ?? null);
        $dateTo = $this->sanitizeDate($input['date_to'] ?? null);

        // Ensure date_from <= date_to if both are present
        if ($dateFrom && $dateTo && Carbon::parse($dateFrom)->gt(Carbon::parse($dateTo))) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        $vendorId = !empty($input['vendor_id']) && is_numeric($input['vendor_id'])
            ? (int) $input['vendor_id']
            : null;

        $search = isset($input['search']) && trim((string) $input['search']) !== ''
            ? trim((string) $input['search'])
            : null;

        $rawSortBy = strtolower(trim((string) ($input['sort_by'] ?? ($dateBasis === self::DATE_BASIS_PAYMENT ? 'paid_at' : 'rfp_date'))));
        $sortBy = in_array($rawSortBy, self::ALLOWED_SORTS, true) ? $rawSortBy : 'paid_at';

        $rawSortDir = strtolower(trim((string) ($input['sort_dir'] ?? 'desc')));
        $sortDir = in_array($rawSortDir, ['asc', 'desc'], true) ? $rawSortDir : 'desc';

        $allowedPerPage = [5, 10, 25, 50, 100];
        $requestedPerPage = (int) ($input['per_page'] ?? 10);
        $perPage = in_array($requestedPerPage, $allowedPerPage, true) ? $requestedPerPage : 10;

        return [
            'status' => $status,
            'date_basis' => $dateBasis,
            'date_basis_label' => $dateBasisLabel,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'vendor_id' => $vendorId,
            'search' => $search,
            'sort_by' => $sortBy,
            'sort_dir' => $sortDir,
            'per_page' => $perPage,
        ];
    }

    /**
     * Build the base header query on `travel_rfps` without joining child orders
     * (strictly preventing double-counting).
     *
     * @param array<string, mixed> $filters Normalized filters
     * @return Builder<TravelRfp>
     */
    public function buildBaseQuery(array $filters): Builder
    {
        $query = TravelRfp::query();

        // 1. Filter by Payment Status
        if ($filters['status'] !== self::STATUS_ALL) {
            $query->where('status', $filters['status']);
        }

        // 2. Filter by Vendor
        if (!empty($filters['vendor_id'])) {
            $query->where('vendor_id', $filters['vendor_id']);
        }

        // 3. Search by RFP Number, Invoice Number, or Vendor Name/Code
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function (Builder $q) use ($search) {
                $q->where('rfp_number', 'LIKE', "%{$search}%")
                    ->orWhere('invoice_number', 'LIKE', "%{$search}%")
                    ->orWhereHas('vendor', function (Builder $vq) use ($search) {
                        $vq->where('name', 'LIKE', "%{$search}%")
                            ->orWhere('code', 'LIKE', "%{$search}%");
                    });
            });
        }

        // 4. Filter by Date Basis (Payment Date = paid_at vs RFP Date = rfp_date)
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;

        if ($dateFrom || $dateTo) {
            if ($filters['date_basis'] === self::DATE_BASIS_PAYMENT) {
                // Payment Date basis: strictly uses travel_rfps.paid_at.
                // Never falls back to rfp_date. Records with null paid_at (unpaid/cancelled) are naturally excluded when filtering by a payment date range.
                $query->whereNotNull('paid_at');
                if ($dateFrom) {
                    $query->where('paid_at', '>=', Carbon::parse($dateFrom)->startOfDay());
                }
                if ($dateTo) {
                    $query->where('paid_at', '<=', Carbon::parse($dateTo)->endOfDay());
                }
            } else {
                // RFP Date basis: uses travel_rfps.rfp_date (applicable to all statuses)
                if ($dateFrom) {
                    $query->whereDate('rfp_date', '>=', $dateFrom);
                }
                if ($dateTo) {
                    $query->whereDate('rfp_date', '<=', $dateTo);
                }
            }
        }

        return $query;
    }

    /**
     * Build the ordered query with eager-loaded relations for table display and exports.
     *
     * @param array<string, mixed> $filters Normalized filters
     * @return Builder<TravelRfp>
     */
    public function buildReportQuery(array $filters): Builder
    {
        return $this->buildBaseQuery($filters)
            ->with([
                'vendor',
                'paidBy.employee',
                'creator.employee',
            ])
            ->orderBy($filters['sort_by'], $filters['sort_dir'])
            ->orderBy('id', 'desc');
    }

    /**
     * Calculate summary cards strictly from PAID RFPs matching the active filter criteria.
     *
     * Business Rule:
     * - Only PAID transactions are counted as actual payments.
     * - Unpaid and Cancelled RFPs never contribute to Total Payment, Total Paid RFP, Total DPP Paid, or Total VAT Paid.
     * - Calculated directly on `travel_rfps` header table without joining `travel_rfp_orders` or `travel_orders` (zero double-counting).
     *
     * @param array<string, mixed> $filters Normalized filters
     * @return array{
     *     total_payment: float,
     *     total_paid_rfp: int,
     *     total_dpp_paid: float,
     *     total_vat_paid: float
     * }
     */
    public function getPaidSummary(array $filters): array
    {
        // If user explicitly filtered by 'unpaid' or 'cancelled', actual PAID summary for that filtered dataset is 0.
        if (in_array($filters['status'], [self::STATUS_UNPAID, self::STATUS_CANCELLED], true)) {
            return [
                'total_payment' => 0.0,
                'total_paid_rfp' => 0,
                'total_dpp_paid' => 0.0,
                'total_vat_paid' => 0.0,
            ];
        }

        $agg = $this->buildBaseQuery($filters)
            ->where('status', self::STATUS_PAID)
            ->selectRaw('
                COUNT(id) as total_paid_rfp,
                COALESCE(SUM(total_dpp), 0) as total_dpp_paid,
                COALESCE(SUM(vat_amount), 0) as total_vat_paid,
                COALESCE(SUM(total_expenses), 0) as total_payment
            ')
            ->first();

        return [
            'total_payment' => (float) ($agg->total_payment ?? 0.0),
            'total_paid_rfp' => (int) ($agg->total_paid_rfp ?? 0),
            'total_dpp_paid' => (float) ($agg->total_dpp_paid ?? 0.0),
            'total_vat_paid' => (float) ($agg->total_vat_paid ?? 0.0),
        ];
    }

    /**
     * Build formatted metadata array for Excel (.xlsx) and PDF report headers.
     *
     * @param array<string, mixed> $filters Normalized filters
     * @param Vendor|null $selectedVendor Optional vendor model if vendor_id is filtered
     * @return array{
     *     period_display: string,
     *     date_basis_label: string,
     *     vendor_display: string,
     *     status_display: string,
     *     exported_at: string
     * }
     */
    public function buildExportMeta(array $filters, ?Vendor $selectedVendor = null): array
    {
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;

        if ($dateFrom && $dateTo) {
            $periodDisplay = Carbon::parse($dateFrom)->format('d/m/Y') . ' s/d ' . Carbon::parse($dateTo)->format('d/m/Y');
        } elseif ($dateFrom) {
            $periodDisplay = 'Mulai ' . Carbon::parse($dateFrom)->format('d/m/Y');
        } elseif ($dateTo) {
            $periodDisplay = 'Sampai ' . Carbon::parse($dateTo)->format('d/m/Y');
        } else {
            $periodDisplay = 'Semua Periode';
        }

        $vendorDisplay = 'Semua Vendor';
        if ($selectedVendor) {
            $vendorDisplay = trim((string) $selectedVendor->name) . (!empty($selectedVendor->code) ? ' (' . $selectedVendor->code . ')' : '');
        }

        $statusMap = [
            self::STATUS_ALL => 'ALL (Paid, Unpaid, Cancelled)',
            self::STATUS_PAID => 'PAID',
            self::STATUS_UNPAID => 'UNPAID',
            self::STATUS_CANCELLED => 'CANCELLED',
        ];
        $statusDisplay = $statusMap[$filters['status'] ?? self::STATUS_PAID] ?? strtoupper((string) ($filters['status'] ?? 'PAID'));

        return [
            'period_display' => $periodDisplay,
            'date_basis_label' => (string) ($filters['date_basis_label'] ?? 'Payment Date (paid_at)'),
            'vendor_display' => $vendorDisplay,
            'status_display' => $statusDisplay,
            'exported_at' => now()->format('d/m/Y H:i:s'),
        ];
    }

    /**
     * Sanitize a Y-m-d date string; returns null if empty or invalid.
     */
    protected function sanitizeDate(mixed $value): ?string
    {
        if (!is_string($value) || trim($value) === '') {
            return null;
        }

        $trimmed = trim($value);
        try {
            $parsed = Carbon::createFromFormat('Y-m-d', $trimmed);
            return $parsed && $parsed->format('Y-m-d') === $trimmed ? $trimmed : null;
        } catch (\Exception $e) {
            return null;
        }
    }
}
