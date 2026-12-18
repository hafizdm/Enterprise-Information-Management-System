<?php

namespace App\Services\Travel;

use App\Models\Travel\TravelRfp;
use App\Models\Travel\TravelRfpStatusHistory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TravelFinanceDashboardService
{
    /**
     * Supported period presets.
     */
    public const PERIOD_ALL = 'all';
    public const PERIOD_THIS_YEAR = 'this_year';
    public const PERIOD_MONTHLY = 'monthly';
    public const PERIOD_WEEKLY = 'weekly';
    public const PERIOD_DAILY = 'daily';

    // Backward-compatibility aliases for existing legacy tests
    public const PERIOD_THIS_MONTH = 'this_month';
    public const PERIOD_LAST_MONTH = 'last_month';
    public const PERIOD_LAST_3_MONTHS = 'last_3_months';
    public const PERIOD_LAST_6_MONTHS = 'last_6_months';
    public const PERIOD_CUSTOM = 'custom';

    /**
     * Calculate and return the 5 financial KPIs, Expense Trend, Cost Center Breakdown, and metadata.
     *
     * @param array{
     *     period?: string,
     *     year?: int|string|null,
     *     month?: string|null,
     *     week?: string|null,
     *     date?: string|null,
     *     start_date?: string|null,
     *     end_date?: string|null
     * } $filters
     * @param User|null $user Authenticated user for fetching user-specific activities
     * @return array{
     *     period_meta: array{
     *         preset: string,
     *         start_date: string,
     *         end_date: string,
     *         label: string,
     *         granularity: string,
     *         year?: string,
     *         month?: string,
     *         week?: string,
     *         date?: string
     *     },
     *     kpi: array{
     *         total_invoiced: float,
     *         paid_expenses: float,
     *         current_outstanding: float,
     *         historical_outstanding: float,
     *         total_vat: float
     *     },
     *     trend: array{
     *         labels: array<string>,
     *         paid_series: array<float>,
     *         unpaid_series: array<float>
     *     },
     *     cost_center_breakdown: array{
     *         items: array<array{
     *             cost_center: string,
     *             total_dpp: float,
     *             percentage: float
     *         }>,
     *         total_dpp: float,
     *         rfp_header_total_dpp: float,
     *         discrepancy: float
     *     },
     *     recent_activities: array<array{
     *         title: string,
     *         description: string,
     *         time_ago: string,
     *         icon: string,
     *         badge_color: string,
     *         created_at: string
     *     }>
     * }
     * @throws ValidationException
     */
    public function getDashboardData(array $filters = [], ?User $user = null): array
    {
        $periodMeta = $this->resolvePeriod($filters);

        $startDate = $periodMeta['start_date'];
        $endDate = $periodMeta['end_date'];
        $endOfDay = Carbon::parse($endDate)->endOfDay();

        // 1. KPI 1: Total Invoiced Expenses (status unpaid/paid, rfp_date in period)
        // 5. KPI 5: Total VAT (status unpaid/paid, rfp_date in period)
        $invoicedAgg = TravelRfp::query()
            ->whereIn('status', ['unpaid', 'paid'])
            ->whereBetween('rfp_date', [$startDate, $endDate])
            ->selectRaw('COALESCE(SUM(total_expenses), 0) as total_invoiced, COALESCE(SUM(vat_amount), 0) as total_vat')
            ->first();

        $totalInvoiced = (float) ($invoicedAgg->total_invoiced ?? 0.0);
        $totalVat = (float) ($invoicedAgg->total_vat ?? 0.0);

        // 2. KPI 2: Paid Expenses (status paid, paid_at in period)
        $paidAgg = TravelRfp::query()
            ->where('status', 'paid')
            ->whereBetween('paid_at', [
                Carbon::parse($startDate)->startOfDay(),
                $endOfDay
            ])
            ->selectRaw('COALESCE(SUM(total_expenses), 0) as total_paid')
            ->first();

        $paidExpenses = (float) ($paidAgg->total_paid ?? 0.0);

        // 3. KPI 3: Current Outstanding Payables (all currently unpaid RFPs, unfiltered by period)
        $currentOutstandingAgg = TravelRfp::query()
            ->where('status', 'unpaid')
            ->selectRaw('COALESCE(SUM(total_expenses), 0) as total_outstanding')
            ->first();

        $currentOutstanding = (float) ($currentOutstandingAgg->total_outstanding ?? 0.0);

        // 4. KPI 4: Historical Outstanding Payables (as of end of selected period)
        // Rule: rfp_date <= endDate AND status != 'cancelled'
        // AND (status = 'unpaid' OR (status = 'paid' AND paid_at > endOfDay))
        $historicalOutstandingAgg = TravelRfp::query()
            ->where('rfp_date', '<=', $endDate)
            ->where('status', '!=', 'cancelled')
            ->where(function ($query) use ($endOfDay) {
                $query->where('status', 'unpaid')
                    ->orWhere(function ($q) use ($endOfDay) {
                        $q->where('status', 'paid')
                            ->where('paid_at', '>', $endOfDay);
                    });
            })
            ->selectRaw('COALESCE(SUM(total_expenses), 0) as total_historical_outstanding')
            ->first();

        $historicalOutstanding = (float) ($historicalOutstandingAgg->total_historical_outstanding ?? 0.0);

        // Expense Trend: Aggregation matches period granularity (monthly, daily, single-day)
        $trend = $this->getDynamicExpenseTrend($startDate, $endDate, $periodMeta['granularity']);

        // Cost Center Breakdown (DPP allocation within selected period)
        $costCenterBreakdown = $this->getCostCenterBreakdown($startDate, $endDate);

        // User-Specific Recent Activities
        $recentActivities = $user ? $this->getUserRecentActivities($user, 10) : [];

        return [
            'period_meta' => $periodMeta,
            'kpi' => [
                'total_invoiced' => $totalInvoiced,
                'paid_expenses' => $paidExpenses,
                'current_outstanding' => $currentOutstanding,
                'historical_outstanding' => $historicalOutstanding,
                'total_vat' => $totalVat,
            ],
            'trend' => $trend,
            'cost_center_breakdown' => $costCenterBreakdown,
            'recent_activities' => $recentActivities,
        ];
    }

    /**
     * Dynamic Expense Trend generator supporting Monthly, Daily, and Single-Day aggregation.
     *
     * @param string $startDate YYYY-MM-DD
     * @param string $endDate YYYY-MM-DD
     * @param string $granularity 'month'|'day'|'single_day'
     * @return array{
     *     labels: array<string>,
     *     paid_series: array<float>,
     *     unpaid_series: array<float>
     * }
     */
    public function getDynamicExpenseTrend(string $startDate, string $endDate, string $granularity): array
    {
        $startCarbon = Carbon::parse($startDate);
        $endCarbon = Carbon::parse($endDate);
        $isMysql = DB::connection()->getDriverName() === 'mysql';

        $slots = [];

        if ($granularity === 'month') {
            $cursor = $startCarbon->copy()->startOfMonth();
            $endLimit = $endCarbon->copy()->endOfMonth();

            while ($cursor->lte($endLimit)) {
                $key = $cursor->format('Y-m');
                $slots[$key] = [
                    'label' => $cursor->format('M Y'),
                    'paid' => 0.0,
                    'unpaid' => 0.0,
                ];
                $cursor->addMonth();
            }

            $paidExpr = $isMysql ? "DATE_FORMAT(paid_at, '%Y-%m')" : "strftime('%Y-%m', paid_at)";
            $unpaidExpr = $isMysql ? "DATE_FORMAT(rfp_date, '%Y-%m')" : "strftime('%Y-%m', rfp_date)";
        } elseif ($granularity === 'single_day') {
            $key = $startCarbon->format('Y-m-d');
            $slots[$key] = [
                'label' => $startCarbon->format('d M Y'),
                'paid' => 0.0,
                'unpaid' => 0.0,
            ];

            $paidExpr = $isMysql ? "DATE_FORMAT(paid_at, '%Y-%m-%d')" : "strftime('%Y-%m-%d', paid_at)";
            $unpaidExpr = $isMysql ? "DATE_FORMAT(rfp_date, '%Y-%m-%d')" : "strftime('%Y-%m-%d', rfp_date)";
        } else {
            // 'day' granularity (for Weekly, Monthly)
            $cursor = $startCarbon->copy()->startOfDay();
            $endLimit = $endCarbon->copy()->endOfDay();

            while ($cursor->lte($endLimit)) {
                $key = $cursor->format('Y-m-d');
                $slots[$key] = [
                    'label' => $cursor->format('d M'),
                    'paid' => 0.0,
                    'unpaid' => 0.0,
                ];
                $cursor->addDay();
            }

            $paidExpr = $isMysql ? "DATE_FORMAT(paid_at, '%Y-%m-%d')" : "strftime('%Y-%m-%d', paid_at)";
            $unpaidExpr = $isMysql ? "DATE_FORMAT(rfp_date, '%Y-%m-%d')" : "strftime('%Y-%m-%d', rfp_date)";
        }

        // Query Paid Series by paid_at (status = 'paid')
        $paidResults = TravelRfp::query()
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$startCarbon->copy()->startOfDay(), $endCarbon->copy()->endOfDay()])
            ->selectRaw("{$paidExpr} as slot_key, COALESCE(SUM(total_expenses), 0) as total")
            ->groupBy('slot_key')
            ->get();

        foreach ($paidResults as $row) {
            $k = (string) $row->slot_key;
            if (isset($slots[$k])) {
                $slots[$k]['paid'] = (float) $row->total;
            }
        }

        // Query Unpaid Series by rfp_date (status = 'unpaid')
        $unpaidResults = TravelRfp::query()
            ->where('status', 'unpaid')
            ->whereBetween('rfp_date', [$startDate, $endDate])
            ->selectRaw("{$unpaidExpr} as slot_key, COALESCE(SUM(total_expenses), 0) as total")
            ->groupBy('slot_key')
            ->get();

        foreach ($unpaidResults as $row) {
            $k = (string) $row->slot_key;
            if (isset($slots[$k])) {
                $slots[$k]['unpaid'] = (float) $row->total;
            }
        }

        $labels = [];
        $paidSeries = [];
        $unpaidSeries = [];

        foreach ($slots as $slot) {
            $labels[] = $slot['label'];
            $paidSeries[] = $slot['paid'];
            $unpaidSeries[] = $slot['unpaid'];
        }

        return [
            'labels' => $labels,
            'paid_series' => $paidSeries,
            'unpaid_series' => $unpaidSeries,
        ];
    }

    /**
     * Backward-compatible 6-month Expense Trend helper (used by legacy tests).
     */
    public function getExpenseTrend(string $endDate, int $months = 6): array
    {
        $endCarbon = Carbon::parse($endDate)->endOfMonth();
        $startCarbon = $endCarbon->copy()->subMonths($months - 1)->startOfMonth();

        return $this->getDynamicExpenseTrend(
            $startCarbon->format('Y-m-d'),
            $endCarbon->format('Y-m-d'),
            'month'
        );
    }

    /**
     * Calculate Cost Center Breakdown for the selected period.
     */
    public function getCostCenterBreakdown(string $startDate, string $endDate): array
    {
        $rows = DB::table('travel_rfp_orders')
            ->join('travel_rfps', 'travel_rfps.id', '=', 'travel_rfp_orders.travel_rfp_id')
            ->leftJoin('travel_orders', 'travel_orders.id', '=', 'travel_rfp_orders.travel_order_id')
            ->whereIn('travel_rfps.status', ['unpaid', 'paid'])
            ->whereBetween('travel_rfps.rfp_date', [$startDate, $endDate])
            ->selectRaw("
                COALESCE(NULLIF(TRIM(travel_orders.cost_center), ''), 'NON-PROJECT / HO UNALLOCATED') as cost_center,
                COALESCE(SUM(travel_rfp_orders.dpp_amount), 0) as total_dpp
            ")
            ->groupBy('cost_center')
            ->orderByDesc('total_dpp')
            ->get();

        $totalAllocatedDpp = (float) $rows->sum('total_dpp');

        $headerDppAgg = TravelRfp::query()
            ->whereIn('status', ['unpaid', 'paid'])
            ->whereBetween('rfp_date', [$startDate, $endDate])
            ->selectRaw('COALESCE(SUM(total_dpp), 0) as header_dpp')
            ->first();

        $rfpHeaderTotalDpp = (float) ($headerDppAgg->header_dpp ?? 0.0);
        $discrepancy = round($rfpHeaderTotalDpp - $totalAllocatedDpp, 2);

        $items = [];
        foreach ($rows as $row) {
            $dpp = (float) $row->total_dpp;
            $percentage = $totalAllocatedDpp > 0 ? round(($dpp / $totalAllocatedDpp) * 100, 2) : 0.0;
            $items[] = [
                'cost_center' => (string) $row->cost_center,
                'total_dpp' => $dpp,
                'percentage' => $percentage,
            ];
        }

        return [
            'items' => $items,
            'total_dpp' => $totalAllocatedDpp,
            'rfp_header_total_dpp' => $rfpHeaderTotalDpp,
            'discrepancy' => $discrepancy,
        ];
    }

    /**
     * Retrieve verifiable recent activities specifically performed by the given user.
     */
    public function getUserRecentActivities(User $user, int $limit = 10): array
    {
        $activities = [];

        $statusHistories = TravelRfpStatusHistory::with(['rfp.vendor'])
            ->where('changed_by', $user->id)
            ->latest('id')
            ->take($limit)
            ->get();

        foreach ($statusHistories as $history) {
            $rfpNumber = $history->rfp?->rfp_number ?? 'RFP';
            $vendorName = $history->rfp?->vendor?->name ?? 'Vendor';
            $amountFormatted = $history->rfp?->total_expenses ? 'Rp ' . number_format($history->rfp->total_expenses, 0, ',', '.') : '';

            if ($history->to_status === 'paid') {
                $activities[] = [
                    'title' => 'Pembayaran RFP Dikonfirmasi',
                    'description' => "Pembayaran {$rfpNumber} ({$vendorName}) telah diselesaikan ({$amountFormatted})",
                    'time_ago' => $history->created_at ? $history->created_at->diffForHumans() : '-',
                    'icon' => 'bi-check-circle',
                    'badge_color' => 'success',
                    'created_at' => $history->created_at ? $history->created_at->toIso8601String() : '',
                    'timestamp' => $history->created_at ? $history->created_at->timestamp : 0,
                ];
            } elseif ($history->to_status === 'cancelled') {
                $activities[] = [
                    'title' => 'RFP Dibatalkan',
                    'description' => "RFP {$rfpNumber} telah dibatalkan",
                    'time_ago' => $history->created_at ? $history->created_at->diffForHumans() : '-',
                    'icon' => 'bi-x-circle',
                    'badge_color' => 'danger',
                    'created_at' => $history->created_at ? $history->created_at->toIso8601String() : '',
                    'timestamp' => $history->created_at ? $history->created_at->timestamp : 0,
                ];
            } else {
                $activities[] = [
                    'title' => 'Status RFP Diperbarui',
                    'description' => "Status {$rfpNumber} diubah ke {$history->to_status}",
                    'time_ago' => $history->created_at ? $history->created_at->diffForHumans() : '-',
                    'icon' => 'bi-arrow-repeat',
                    'badge_color' => 'info',
                    'created_at' => $history->created_at ? $history->created_at->toIso8601String() : '',
                    'timestamp' => $history->created_at ? $history->created_at->timestamp : 0,
                ];
            }
        }

        $createdRfps = TravelRfp::with(['vendor'])
            ->where('created_by', $user->id)
            ->latest('id')
            ->take($limit)
            ->get();

        foreach ($createdRfps as $rfp) {
            $vendorName = $rfp->vendor?->name ?? 'Vendor';
            $amountFormatted = 'Rp ' . number_format($rfp->total_expenses, 0, ',', '.');
            $activities[] = [
                'title' => 'RFP Baru Diterbitkan',
                'description' => "RFP {$rfp->rfp_number} untuk {$vendorName} ({$amountFormatted})",
                'time_ago' => $rfp->created_at ? $rfp->created_at->diffForHumans() : '-',
                'icon' => 'bi-receipt',
                'badge_color' => 'primary',
                'created_at' => $rfp->created_at ? $rfp->created_at->toIso8601String() : '',
                'timestamp' => $rfp->created_at ? $rfp->created_at->timestamp : 0,
            ];
        }

        usort($activities, function ($a, $b) {
            return $b['timestamp'] <=> $a['timestamp'];
        });

        $finalActivities = array_slice($activities, 0, $limit);

        return array_map(function ($item) {
            unset($item['timestamp']);
            return $item;
        }, $finalActivities);
    }

    /**
     * Resolve and validate period filters into concrete date boundaries, labels, and granularity.
     *
     * Supported options:
     * 1. all
     * 2. this_year
     * 3. monthly (with month=YYYY-MM selector)
     * 4. weekly (with week=YYYY-Www selector)
     * 5. daily (with date=YYYY-MM-DD selector)
     * + Legacy aliases: this_month, last_month, last_3_months, last_6_months, custom
     *
     * @param array<string, mixed> $filters
     * @return array{
     *     preset: string,
     *     start_date: string,
     *     end_date: string,
     *     label: string,
     *     granularity: string,
     *     year?: string,
     *     month?: string,
     *     week?: string,
     *     date?: string
     * }
     * @throws ValidationException
     */
    public function resolvePeriod(array $filters): array
    {
        $preset = $filters['period'] ?? self::PERIOD_THIS_YEAR;
        $now = Carbon::now();

        switch ($preset) {
            case self::PERIOD_ALL:
                // Earliest RFP date in system, fallback to 1 year ago or start of current year
                $earliestRfp = TravelRfp::where('status', '!=', 'cancelled')->min('rfp_date');
                $start = $earliestRfp ? Carbon::parse($earliestRfp)->startOfDay() : $now->copy()->subYear()->startOfMonth();
                $end = $now->copy()->endOfDay();
                $label = 'Semua Periode (' . $start->format('d/m/Y') . ' - ' . $end->format('d/m/Y') . ')';
                $granularity = 'month';
                break;

            case self::PERIOD_THIS_YEAR:
                $year = !empty($filters['year']) ? (int) $filters['year'] : $now->year;
                $start = Carbon::createFromDate($year, 1, 1)->startOfDay();
                $end = Carbon::createFromDate($year, 12, 31)->endOfDay();
                $label = 'Tahun ' . $year;
                $granularity = 'month';
                break;

            case self::PERIOD_MONTHLY:
                $monthInput = $filters['month'] ?? $now->format('Y-m');
                try {
                    $parsed = Carbon::createFromFormat('Y-m', $monthInput);
                } catch (\Exception $e) {
                    throw ValidationException::withMessages([
                        'month' => ['Format bulan tidak valid. Gunakan format YYYY-MM.'],
                    ]);
                }
                $start = $parsed->copy()->startOfMonth();
                $end = $parsed->copy()->endOfMonth();
                $label = 'Bulan ' . $start->translatedFormat('F Y');
                $granularity = 'day';
                break;

            case self::PERIOD_WEEKLY:
                // Week format expected: YYYY-Www or fallback to current week
                $weekInput = $filters['week'] ?? null;
                if (!empty($weekInput) && preg_match('/^(\d{4})-W(\d{2})$/', $weekInput, $matches)) {
                    $year = (int) $matches[1];
                    $weekNum = (int) $matches[2];
                    $start = Carbon::now()->setISODate($year, $weekNum, 1)->startOfDay(); // Monday
                    $end = Carbon::now()->setISODate($year, $weekNum, 7)->endOfDay();   // Sunday
                } else {
                    $start = $now->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
                    $end = $now->copy()->endOfWeek(Carbon::SUNDAY)->endOfDay();
                }
                $label = 'Minggu (' . $start->format('d M') . ' - ' . $end->format('d M Y') . ')';
                $granularity = 'day';
                break;

            case self::PERIOD_DAILY:
                $dateInput = $filters['date'] ?? $now->format('Y-m-d');
                try {
                    $parsed = Carbon::createFromFormat('Y-m-d', $dateInput);
                } catch (\Exception $e) {
                    throw ValidationException::withMessages([
                        'date' => ['Format tanggal tidak valid. Gunakan format YYYY-MM-DD.'],
                    ]);
                }
                $start = $parsed->copy()->startOfDay();
                $end = $parsed->copy()->endOfDay();
                $label = $start->format('d M Y');
                $granularity = 'single_day';
                break;

            // Legacy presets for test suite compatibility
            case self::PERIOD_LAST_MONTH:
                $start = $now->copy()->subMonth()->startOfMonth();
                $end = $now->copy()->subMonth()->endOfMonth();
                $label = 'Bulan Lalu (' . $start->format('M Y') . ')';
                $granularity = 'day';
                break;

            case self::PERIOD_LAST_3_MONTHS:
                $start = $now->copy()->subMonths(2)->startOfMonth();
                $end = $now->copy()->endOfMonth();
                $label = '3 Bulan Terakhir (' . $start->format('M Y') . ' - ' . $end->format('M Y') . ')';
                $granularity = 'month';
                break;

            case self::PERIOD_LAST_6_MONTHS:
                $start = $now->copy()->subMonths(5)->startOfMonth();
                $end = $now->copy()->endOfMonth();
                $label = '6 Bulan Terakhir (' . $start->format('M Y') . ' - ' . $end->format('M Y') . ')';
                $granularity = 'month';
                break;

            case self::PERIOD_CUSTOM:
                $startRaw = $filters['start_date'] ?? null;
                $endRaw = $filters['end_date'] ?? null;

                if (empty($startRaw) || empty($endRaw)) {
                    throw ValidationException::withMessages([
                        'custom_date' => ['Tanggal awal dan tanggal akhir wajib diisi untuk periode kustom.'],
                    ]);
                }

                try {
                    $start = Carbon::createFromFormat('Y-m-d', $startRaw)->startOfDay();
                } catch (\Exception $e) {
                    throw ValidationException::withMessages([
                        'start_date' => ['Format tanggal awal tidak valid. Gunakan format YYYY-MM-DD.'],
                    ]);
                }

                try {
                    $end = Carbon::createFromFormat('Y-m-d', $endRaw)->endOfDay();
                } catch (\Exception $e) {
                    throw ValidationException::withMessages([
                        'end_date' => ['Format tanggal akhir tidak valid. Gunakan format YYYY-MM-DD.'],
                    ]);
                }

                if ($start->gt($end)) {
                    throw ValidationException::withMessages([
                        'start_date' => ['Tanggal awal tidak boleh lebih besar dari tanggal akhir.'],
                    ]);
                }

                $label = 'Kustom (' . $start->format('d/m/Y') . ' - ' . $end->format('d/m/Y') . ')';
                $granularity = $start->diffInMonths($end) > 2 ? 'month' : 'day';
                break;

            case self::PERIOD_THIS_MONTH:
                $start = $now->copy()->startOfMonth();
                $end = $now->copy()->endOfMonth();
                $label = 'Bulan Berjalan (' . $start->format('M Y') . ')';
                $granularity = 'day';
                break;

            default:
                $preset = self::PERIOD_THIS_YEAR;
                $start = $now->copy()->startOfYear();
                $end = $now->copy()->endOfYear();
                $label = 'Tahun ' . $now->year;
                $granularity = 'month';
                break;
        }

        return [
            'preset' => $preset,
            'start_date' => $start->format('Y-m-d'),
            'end_date' => $end->format('Y-m-d'),
            'label' => $label,
            'granularity' => $granularity,
            'year' => (string) ($filters['year'] ?? $now->year),
            'month' => (string) ($filters['month'] ?? $now->format('Y-m')),
            'week' => (string) ($filters['week'] ?? $now->format('o-\WW')),
            'date' => (string) ($filters['date'] ?? $now->format('Y-m-d')),
        ];
    }
}
