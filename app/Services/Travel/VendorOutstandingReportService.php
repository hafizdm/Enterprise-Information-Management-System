<?php

namespace App\Services\Travel;

use App\Models\Travel\TravelRfp;
use App\Models\Travel\Vendor;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class VendorOutstandingReportService
{
    public const AGING_ALL = 'all';
    public const AGING_0_30 = '0_30';
    public const AGING_31_60 = '31_60';
    public const AGING_61_90 = '61_90';
    public const AGING_OVER_90 = 'over_90';

    public const ALLOWED_SORTS = [
        'rfp_date',
        'rfp_number',
        'invoice_number',
        'total_dpp',
        'vat_amount',
        'total_expenses',
    ];

    public function __construct(
        protected VendorCreditLimitService $creditLimitService
    ) {}

    /**
     * Get list of aging buckets and their human-readable labels.
     * Note: In accordance with business rules, labels must NOT use "Overdue" or "Jatuh Tempo".
     *
     * @return array<string, string>
     */
    public function getAgingBuckets(): array
    {
        return [
            self::AGING_ALL => 'Semua Bucket',
            self::AGING_0_30 => '0–30 Hari',
            self::AGING_31_60 => '31–60 Hari',
            self::AGING_61_90 => '61–90 Hari',
            self::AGING_OVER_90 => '> 90 Hari',
        ];
    }

    /**
     * Calculate age in days from rfp_date to today.
     */
    public function calculateAgeDays(?string $rfpDate): int
    {
        if (empty($rfpDate)) {
            return 0;
        }

        $date = Carbon::parse($rfpDate)->startOfDay();
        $today = Carbon::today();

        return max(0, (int) $date->diffInDays($today, false));
    }

    /**
     * Classify age in days into standard aging bucket.
     */
    public function determineAgingBucket(int $ageDays): string
    {
        if ($ageDays <= 30) {
            return self::AGING_0_30;
        }

        if ($ageDays <= 60) {
            return self::AGING_31_60;
        }

        if ($ageDays <= 90) {
            return self::AGING_61_90;
        }

        return self::AGING_OVER_90;
    }

    /**
     * Get human-readable label for an aging bucket.
     */
    public function getAgingBucketLabel(string $bucket): string
    {
        $buckets = $this->getAgingBuckets();

        return $buckets[$bucket] ?? '0–30 Hari';
    }

    /**
     * Normalize and sanitize incoming query filters.
     *
     * @param array<string, mixed> $input
     * @return array{
     *     vendor_id: int|null,
     *     aging_bucket: string,
     *     aging_bucket_label: string,
     *     date_from: string|null,
     *     date_to: string|null,
     *     search: string|null,
     *     sort_by: string,
     *     sort_dir: string,
     *     per_page: int
     * }
     */
    public function normalizeFilters(array $input): array
    {
        $vendorId = !empty($input['vendor_id']) && is_numeric($input['vendor_id'])
            ? (int) $input['vendor_id']
            : null;

        $allowedBuckets = array_keys($this->getAgingBuckets());
        $rawBucket = strtolower(trim((string) ($input['aging_bucket'] ?? self::AGING_ALL)));
        $agingBucket = in_array($rawBucket, $allowedBuckets, true) ? $rawBucket : self::AGING_ALL;

        $dateFrom = $this->sanitizeDate($input['date_from'] ?? null);
        $dateTo = $this->sanitizeDate($input['date_to'] ?? null);

        if ($dateFrom && $dateTo && Carbon::parse($dateFrom)->gt(Carbon::parse($dateTo))) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        $search = isset($input['search']) && trim((string) $input['search']) !== ''
            ? trim((string) $input['search'])
            : null;

        $rawSortBy = strtolower(trim((string) ($input['sort_by'] ?? 'rfp_date')));
        $sortBy = in_array($rawSortBy, self::ALLOWED_SORTS, true) ? $rawSortBy : 'rfp_date';

        $rawSortDir = strtolower(trim((string) ($input['sort_dir'] ?? 'desc')));
        $sortDir = in_array($rawSortDir, ['asc', 'desc'], true) ? $rawSortDir : 'desc';

        $allowedPerPage = [5, 10, 25, 50, 100];
        $requestedPerPage = (int) ($input['per_page'] ?? 10);
        $perPage = in_array($requestedPerPage, $allowedPerPage, true) ? $requestedPerPage : 10;

        return [
            'vendor_id' => $vendorId,
            'aging_bucket' => $agingBucket,
            'aging_bucket_label' => $this->getAgingBucketLabel($agingBucket),
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'search' => $search,
            'sort_by' => $sortBy,
            'sort_dir' => $sortDir,
            'per_page' => $perPage,
        ];
    }

    /**
     * Build the base Eloquent query for UNPAID RFPs with filters applied.
     * Strictly filters status = 'unpaid'. PAID and CANCELLED RFPs are never returned.
     *
     * @param array<string, mixed> $filters
     */
    public function buildBaseQuery(array $filters = []): Builder
    {
        $query = TravelRfp::query()->where('status', 'unpaid');

        if (!empty($filters['vendor_id'])) {
            $query->where('vendor_id', $filters['vendor_id']);
        }

        if (!empty($filters['date_from']) && !empty($filters['date_to'])) {
            $query->whereBetween('rfp_date', [$filters['date_from'], $filters['date_to']]);
        } elseif (!empty($filters['date_from'])) {
            $query->where('rfp_date', '>=', $filters['date_from']);
        } elseif (!empty($filters['date_to'])) {
            $query->where('rfp_date', '<=', $filters['date_to']);
        }

        if (!empty($filters['aging_bucket']) && $filters['aging_bucket'] !== self::AGING_ALL) {
            $today = Carbon::today();
            switch ($filters['aging_bucket']) {
                case self::AGING_0_30:
                    $query->where('rfp_date', '>=', $today->copy()->subDays(30)->toDateString());
                    break;
                case self::AGING_31_60:
                    $query->whereBetween('rfp_date', [
                        $today->copy()->subDays(60)->toDateString(),
                        $today->copy()->subDays(31)->toDateString(),
                    ]);
                    break;
                case self::AGING_61_90:
                    $query->whereBetween('rfp_date', [
                        $today->copy()->subDays(90)->toDateString(),
                        $today->copy()->subDays(61)->toDateString(),
                    ]);
                    break;
                case self::AGING_OVER_90:
                    $query->where('rfp_date', '<', $today->copy()->subDays(90)->toDateString());
                    break;
            }
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function (Builder $q) use ($search) {
                $q->where('rfp_number', 'like', "%{$search}%")
                    ->orWhere('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('vendor', function (Builder $vq) use ($search) {
                        $vq->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    });
            });
        }

        return $query;
    }

    /**
     * Build report query for paginated table with sorting and relations.
     *
     * @param array<string, mixed> $filters
     */
    public function buildReportQuery(array $filters): Builder
    {
        $query = $this->buildBaseQuery($filters)
            ->with(['vendor', 'creator']);

        $sortBy = $filters['sort_by'] ?? 'rfp_date';
        $sortDir = $filters['sort_dir'] ?? 'desc';

        $query->orderBy($sortBy, $sortDir);

        if ($sortBy !== 'id') {
            $query->orderBy('id', 'desc');
        }

        return $query;
    }

    /**
     * Calculate summary metrics for UNPAID RFPs.
     * Zero double counting: aggregation runs directly on `travel_rfps`.
     *
     * @param array<string, mixed> $filters
     * @return array{
     *     total_outstanding_amount: float,
     *     total_unpaid_rfp: int,
     *     total_outstanding_dpp: float,
     *     total_outstanding_vat: float,
     *     aging_breakdown: array<string, array{count: int, amount: float}>
     * }
     */
    public function getSummary(array $filters = []): array
    {
        $agg = $this->buildBaseQuery($filters)
            ->selectRaw('
                COUNT(id) as total_unpaid_rfp,
                COALESCE(SUM(total_dpp), 0) as total_outstanding_dpp,
                COALESCE(SUM(vat_amount), 0) as total_outstanding_vat,
                COALESCE(SUM(total_expenses), 0) as total_outstanding_amount
            ')
            ->first();

        // Calculate aging breakdown counts and amounts across the filtered unpaid base
        $today = Carbon::today();
        $d30 = $today->copy()->subDays(30)->toDateString();
        $d31 = $today->copy()->subDays(31)->toDateString();
        $d60 = $today->copy()->subDays(60)->toDateString();
        $d61 = $today->copy()->subDays(61)->toDateString();
        $d90 = $today->copy()->subDays(90)->toDateString();

        // Sub-filter queries for aging buckets (inheriting vendor, search, date range filters)
        $agingFilters = $filters;
        unset($agingFilters['aging_bucket']); // evaluate full distribution if not constrained

        $baseAgingQuery = $this->buildBaseQuery($agingFilters);

        $aging0_30Agg = (clone $baseAgingQuery)
            ->where('rfp_date', '>=', $d30)
            ->selectRaw('COUNT(id) as cnt, COALESCE(SUM(total_expenses), 0) as amt')
            ->first();

        $aging31_60Agg = (clone $baseAgingQuery)
            ->whereBetween('rfp_date', [$d60, $d31])
            ->selectRaw('COUNT(id) as cnt, COALESCE(SUM(total_expenses), 0) as amt')
            ->first();

        $aging61_90Agg = (clone $baseAgingQuery)
            ->whereBetween('rfp_date', [$d90, $d61])
            ->selectRaw('COUNT(id) as cnt, COALESCE(SUM(total_expenses), 0) as amt')
            ->first();

        $agingOver90Agg = (clone $baseAgingQuery)
            ->where('rfp_date', '<', $d90)
            ->selectRaw('COUNT(id) as cnt, COALESCE(SUM(total_expenses), 0) as amt')
            ->first();

        return [
            'total_outstanding_amount' => (float) ($agg->total_outstanding_amount ?? 0.0),
            'total_unpaid_rfp' => (int) ($agg->total_unpaid_rfp ?? 0),
            'total_outstanding_dpp' => (float) ($agg->total_outstanding_dpp ?? 0.0),
            'total_outstanding_vat' => (float) ($agg->total_outstanding_vat ?? 0.0),
            'aging_breakdown' => [
                self::AGING_0_30 => [
                    'label' => '0–30 Hari',
                    'count' => (int) ($aging0_30Agg->cnt ?? 0),
                    'amount' => (float) ($aging0_30Agg->amt ?? 0.0),
                ],
                self::AGING_31_60 => [
                    'label' => '31–60 Hari',
                    'count' => (int) ($aging31_60Agg->cnt ?? 0),
                    'amount' => (float) ($aging31_60Agg->amt ?? 0.0),
                ],
                self::AGING_61_90 => [
                    'label' => '61–90 Hari',
                    'count' => (int) ($aging61_90Agg->cnt ?? 0),
                    'amount' => (float) ($aging61_90Agg->amt ?? 0.0),
                ],
                self::AGING_OVER_90 => [
                    'label' => '> 90 Hari',
                    'count' => (int) ($agingOver90Agg->cnt ?? 0),
                    'amount' => (float) ($agingOver90Agg->amt ?? 0.0),
                ],
            ],
        ];
    }

    /**
     * Get vendor-level recapitulation (Vendor Summary) for UNPAID RFPs.
     * Integrates existing VendorCreditLimitService for limit, used credit, and available credit.
     *
     * @param array<string, mixed> $filters
     * @return Collection<int, array<string, mixed>>
     */
    public function getVendorRecap(array $filters = []): Collection
    {
        $vendorAggs = $this->buildBaseQuery($filters)
            ->selectRaw('
                vendor_id,
                COUNT(id) as unpaid_rfp_count,
                COALESCE(SUM(total_dpp), 0) as total_dpp,
                COALESCE(SUM(vat_amount), 0) as total_vat,
                COALESCE(SUM(total_expenses), 0) as total_outstanding,
                MIN(rfp_date) as oldest_rfp_date
            ')
            ->groupBy('vendor_id')
            ->get();

        if ($vendorAggs->isEmpty()) {
            return collect();
        }

        $vendorIds = $vendorAggs->pluck('vendor_id')->filter()->unique();
        $vendors = Vendor::whereIn('id', $vendorIds)->get()->keyBy('id');

        return $vendorAggs->map(function ($agg) use ($vendors) {
            /** @var Vendor|null $vendor */
            $vendor = $vendors->get($agg->vendor_id);

            $creditSummary = $vendor ? $this->creditLimitService->getCreditSummary($vendor) : [
                'has_limit' => false,
                'credit_limit' => 0.0,
                'reserved_credit' => 0.0,
                'used_credit' => 0.0,
                'available_credit' => 0.0,
                'usage_percentage' => 0.0,
            ];

            $oldestAgeDays = $agg->oldest_rfp_date ? $this->calculateAgeDays($agg->oldest_rfp_date) : 0;
            $oldestBucket = $this->determineAgingBucket($oldestAgeDays);

            return [
                'vendor_id' => (int) $agg->vendor_id,
                'vendor_name' => $vendor?->name ?? 'Unknown Vendor',
                'vendor_code' => $vendor?->code ?? '-',
                'bank_name' => $vendor?->bank_name,
                'bank_account_number' => $vendor?->bank_account_number,
                'bank_account_holder' => $vendor?->bank_account_holder,
                'unpaid_rfp_count' => (int) $agg->unpaid_rfp_count,
                'total_dpp' => (float) $agg->total_dpp,
                'total_vat' => (float) $agg->total_vat,
                'total_outstanding' => (float) $agg->total_outstanding,
                'oldest_rfp_date' => $agg->oldest_rfp_date,
                'oldest_age_days' => $oldestAgeDays,
                'oldest_aging_bucket' => $oldestBucket,
                'oldest_aging_bucket_label' => $this->getAgingBucketLabel($oldestBucket),
                'has_credit_limit' => (bool) ($creditSummary['has_limit'] ?? false),
                'credit_limit' => (float) ($creditSummary['credit_limit'] ?? 0.0),
                'reserved_credit' => (float) ($creditSummary['reserved_credit'] ?? 0.0),
                'used_credit' => (float) ($creditSummary['used_credit'] ?? 0.0),
                'available_credit' => (float) ($creditSummary['available_credit'] ?? 0.0),
                'usage_percentage' => (float) ($creditSummary['usage_percentage'] ?? 0.0),
            ];
        })->sortByDesc('total_outstanding')->values();
    }

    /**
     * Build formatted metadata array for Excel (.xlsx) and PDF report headers.
     *
     * @param array<string, mixed> $filters Normalized filters
     * @param Vendor|null $selectedVendor Optional vendor model if vendor_id is filtered
     * @return array{
     *     period_display: string,
     *     vendor_display: string,
     *     aging_bucket_label: string,
     *     search_query: string|null,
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

        $agingBucketLabel = $this->getAgingBucketLabel($filters['aging_bucket'] ?? self::AGING_ALL);

        return [
            'period_display' => $periodDisplay,
            'vendor_display' => $vendorDisplay,
            'aging_bucket_label' => $agingBucketLabel,
            'search_query' => $filters['search'] ?? null,
            'exported_at' => now()->format('d/m/Y H:i:s'),
        ];
    }

    /**
     * Helper to sanitize date input.
     */
    protected function sanitizeDate(?string $date): ?string
    {
        if (empty($date)) {
            return null;
        }

        try {
            return Carbon::parse($date)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }
}
