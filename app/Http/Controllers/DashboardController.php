<?php

namespace App\Http\Controllers;

use App\Services\Admin\AdminDashboardService;
use App\Services\HR\HrdDashboardService;
use App\Services\Travel\TravelFinanceDashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected ?TravelFinanceDashboardService $financeDashboardService = null,
        protected ?AdminDashboardService $adminDashboardService = null,
        protected ?HrdDashboardService $hrdDashboardService = null
    ) {
        $this->financeDashboardService = $financeDashboardService ?? app(TravelFinanceDashboardService::class);
        $this->adminDashboardService = $adminDashboardService ?? app(AdminDashboardService::class);
        $this->hrdDashboardService = $hrdDashboardService ?? app(HrdDashboardService::class);
    }

    /**
     * Display the main EIMS dashboard.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $financeData = null;
        $adminData = null;
        $hrdData = null;

        if ($user && $user->hasRole('System Administrator')) {
            $adminData = $this->adminDashboardService->getDashboardData();
        }

        // If user has permission to view travel finance dashboard, calculate and supply data
        if ($user && $user->can('travel.finance-dashboard-view')) {
            $filters = [
                'period' => $request->query('finance_period', TravelFinanceDashboardService::PERIOD_THIS_YEAR),
                'year' => $request->query('finance_year'),
                'month' => $request->query('finance_month'),
                'week' => $request->query('finance_week'),
                'date' => $request->query('finance_date'),
                'start_date' => $request->query('finance_start_date'),
                'end_date' => $request->query('finance_end_date'),
            ];

            try {
                $financeData = $this->financeDashboardService->getDashboardData($filters, $user);
            } catch (\Illuminate\Validation\ValidationException $e) {
                // If invalid filter is passed, fallback to default (this_year) with error message
                $financeData = $this->financeDashboardService->getDashboardData([
                    'period' => TravelFinanceDashboardService::PERIOD_THIS_YEAR,
                ], $user);
                $financeData['filter_error'] = $e->getMessage();
            }
        }

        if (
            $user &&
            $user->hasRole('HRD') &&
            !$user->hasRole('System Administrator') &&
            !$user->can('travel.finance-dashboard-view')
        ) {
            $hrdData = $this->hrdDashboardService->getDashboardData();
        }

        return view('dashboard', [
            'financeData' => $financeData,
            'adminData' => $adminData,
            'hrdData' => $hrdData,
        ]);
    }

    /**
     * Display the dedicated Administrator dashboard (System Administrator only).
     */
    public function adminDashboard(Request $request): View
    {
        abort_unless($request->user()?->hasRole('System Administrator'), 403);

        return view('dashboard', [
            'financeData' => null,
            'adminData' => $this->adminDashboardService->getDashboardData(),
        ]);
    }
}
