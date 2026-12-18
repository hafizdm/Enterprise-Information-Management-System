<?php

namespace Tests\Feature\Travel;

use App\Models\Division;
use App\Models\Position;
use App\Models\Travel\TravelRfp;
use App\Models\Travel\Vendor;
use App\Models\User;
use App\Services\Travel\TravelFinanceDashboardService;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TravelFinanceDashboardKpiTest extends TestCase
{
    use RefreshDatabase;

    protected TravelFinanceDashboardService $service;
    protected Vendor $vendor;
    protected User $creator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $division = Division::create(['name' => 'Corporate', 'code' => 'CORP', 'is_active' => true]);
        $position = Position::create(['name' => 'Staff', 'code' => 'STF', 'division_id' => $division->id, 'is_active' => true]);

        $this->creator = User::create([
            'username' => 'creator.test',
            'email' => 'creator@test.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);

        $this->vendor = Vendor::create([
            'name' => 'PT Travel Vendor Utama',
            'code' => 'TVU',
            'is_active' => true,
        ]);

        $this->service = app(TravelFinanceDashboardService::class);
    }

    /**
     * Helper to create TravelRfp with minimal required fields.
     */
    protected function createRfp(array $attributes = []): TravelRfp
    {
        static $seq = 1;
        $dpp = $attributes['total_dpp'] ?? 10000000;
        $vatRate = $attributes['vat_rate'] ?? 0.11;
        $vat = $attributes['vat_amount'] ?? round($dpp * $vatRate, 2);
        $total = $attributes['total_expenses'] ?? ($dpp + $vat);

        return TravelRfp::create(array_merge([
            'rfp_number' => 'RFP-TEST-' . str_pad($seq++, 4, '0', STR_PAD_LEFT),
            'rfp_date' => Carbon::now()->format('Y-m-d'),
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-' . uniqid(),
            'total_dpp' => $dpp,
            'vat_rate' => $vatRate,
            'vat_amount' => $vat,
            'total_expenses' => $total,
            'status' => 'unpaid',
            'created_by' => $this->creator->id,
        ], $attributes));
    }

    /**
     * 1. Total Invoiced menghitung RFP unpaid dan paid.
     * 2. Total Invoiced mengecualikan cancelled.
     */
    public function test_total_invoiced_sums_unpaid_and_paid_and_excludes_cancelled(): void
    {
        Carbon::setTestNow('2026-11-15 10:00:00');

        // Unpaid RFP in current month: 11,100,000
        $this->createRfp([
            'rfp_date' => '2026-11-05',
            'total_dpp' => 10000000,
            'vat_amount' => 1100000,
            'total_expenses' => 11100000,
            'status' => 'unpaid',
        ]);

        // Paid RFP in current month: 22,200,000
        $this->createRfp([
            'rfp_date' => '2026-11-10',
            'total_dpp' => 20000000,
            'vat_amount' => 2200000,
            'total_expenses' => 22200000,
            'status' => 'paid',
            'paid_at' => '2026-11-12 14:00:00',
        ]);

        // Cancelled RFP in current month: 5,550,000 (MUST BE EXCLUDED)
        $this->createRfp([
            'rfp_date' => '2026-11-08',
            'total_dpp' => 5000000,
            'vat_amount' => 550000,
            'total_expenses' => 5550000,
            'status' => 'cancelled',
        ]);

        $data = $this->service->getDashboardData(['period' => 'this_month']);

        $this->assertEquals(33300000.0, $data['kpi']['total_invoiced']);
        $this->assertEquals(3300000.0, $data['kpi']['total_vat']);
    }

    /**
     * 3. Paid Expenses berdasarkan paid_at.
     * 4. Paid Expenses tidak berdasarkan rfp_date.
     */
    public function test_paid_expenses_relies_strictly_on_paid_at_not_rfp_date(): void
    {
        Carbon::setTestNow('2026-11-15 10:00:00');

        // Case A: RFP date in October, but paid in November
        $this->createRfp([
            'rfp_date' => '2026-10-25',
            'total_expenses' => 15000000,
            'status' => 'paid',
            'paid_at' => '2026-11-03 09:00:00',
        ]);

        // Case B: RFP date in November, but paid in December (should NOT count in November Paid Expenses)
        $this->createRfp([
            'rfp_date' => '2026-11-20',
            'total_expenses' => 25000000,
            'status' => 'paid',
            'paid_at' => '2026-12-05 11:00:00',
        ]);

        // Case C: RFP date in November, unpaid
        $this->createRfp([
            'rfp_date' => '2026-11-15',
            'total_expenses' => 10000000,
            'status' => 'unpaid',
        ]);

        $novData = $this->service->getDashboardData(['period' => 'this_month']); // November 2026

        // Invoiced in Nov: Case B (25M) + Case C (10M) = 35M
        $this->assertEquals(35000000.0, $novData['kpi']['total_invoiced']);

        // Paid in Nov: Case A ONLY (15M)
        $this->assertEquals(15000000.0, $novData['kpi']['paid_expenses']);
    }

    /**
     * 5. Current Outstanding hanya menghitung unpaid.
     * 6. Current Outstanding tidak terpengaruh filter periode.
     */
    public function test_current_outstanding_sums_all_unpaid_rfps_regardless_of_filter_period(): void
    {
        Carbon::setTestNow('2026-11-15 10:00:00');

        // Unpaid from October: 10,000,000
        $this->createRfp([
            'rfp_date' => '2026-10-10',
            'total_expenses' => 10000000,
            'status' => 'unpaid',
        ]);

        // Unpaid from November: 20,000,000
        $this->createRfp([
            'rfp_date' => '2026-11-05',
            'total_expenses' => 20000000,
            'status' => 'unpaid',
        ]);

        // Paid in November: 50,000,000 (not outstanding)
        $this->createRfp([
            'rfp_date' => '2026-11-01',
            'total_expenses' => 50000000,
            'status' => 'paid',
            'paid_at' => '2026-11-02 10:00:00',
        ]);

        // Cancelled: 99,000,000 (not outstanding)
        $this->createRfp([
            'rfp_date' => '2026-11-01',
            'total_expenses' => 99000000,
            'status' => 'cancelled',
        ]);

        // Check for November filter
        $novData = $this->service->getDashboardData(['period' => 'this_month']);
        $this->assertEquals(30000000.0, $novData['kpi']['current_outstanding']);

        // Check for October filter (Current outstanding MUST remain 30,000,000)
        $octData = $this->service->getDashboardData(['period' => 'last_month']);
        $this->assertEquals(30000000.0, $octData['kpi']['current_outstanding']);
    }

    /**
     * 7. Historical Outstanding menghitung RFP unpaid yang sudah ada pada akhir periode.
     * 8. Historical Outstanding memasukkan RFP yang dibayar setelah akhir periode.
     * 9. Historical Outstanding mengecualikan RFP yang dibayar sebelum atau pada akhir periode.
     * 10. Historical Outstanding mengecualikan RFP yang dibuat setelah akhir periode.
     */
    public function test_historical_outstanding_rules_at_cut_off_date(): void
    {
        Carbon::setTestNow('2026-11-15 10:00:00');

        // We want to test historical cut-off as of end of October 2026 (2026-10-31 23:59:59)
        // Rule 7: RFP created in Oct, still unpaid today -> INCLUDED in Oct cut-off
        $this->createRfp([
            'rfp_date' => '2026-10-15',
            'total_expenses' => 10000000,
            'status' => 'unpaid',
        ]);

        // Rule 8: RFP created in Oct, paid in November (after Oct cut-off) -> INCLUDED in Oct cut-off
        $this->createRfp([
            'rfp_date' => '2026-10-20',
            'total_expenses' => 20000000,
            'status' => 'paid',
            'paid_at' => '2026-11-05 10:00:00',
        ]);

        // Rule 9: RFP created in Oct, paid IN October (before or on Oct 31) -> EXCLUDED in Oct cut-off
        $this->createRfp([
            'rfp_date' => '2026-10-10',
            'total_expenses' => 30000000,
            'status' => 'paid',
            'paid_at' => '2026-10-28 16:00:00',
        ]);

        // Rule 10: RFP created in November (after Oct cut-off) -> EXCLUDED in Oct cut-off
        $this->createRfp([
            'rfp_date' => '2026-11-02',
            'total_expenses' => 40000000,
            'status' => 'unpaid',
        ]);

        // Cancelled in Oct -> EXCLUDED
        $this->createRfp([
            'rfp_date' => '2026-10-05',
            'total_expenses' => 50000000,
            'status' => 'cancelled',
        ]);

        $octData = $this->service->getDashboardData(['period' => 'last_month']);

        // Historical outstanding as of 2026-10-31 should be 10M + 20M = 30M
        $this->assertEquals(30000000.0, $octData['kpi']['historical_outstanding']);
    }

    /**
     * 11. Total VAT dihitung satu kali per RFP.
     */
    public function test_total_vat_is_summed_once_per_rfp_header(): void
    {
        Carbon::setTestNow('2026-11-15 10:00:00');

        $this->createRfp([
            'rfp_date' => '2026-11-01',
            'vat_amount' => 1100000,
            'total_expenses' => 11100000,
            'status' => 'unpaid',
        ]);

        $this->createRfp([
            'rfp_date' => '2026-11-05',
            'vat_amount' => 2200000,
            'total_expenses' => 22200000,
            'status' => 'paid',
            'paid_at' => '2026-11-06 10:00:00',
        ]);

        $data = $this->service->getDashboardData(['period' => 'this_month']);

        $this->assertEquals(3300000.0, $data['kpi']['total_vat']);
    }

    /**
     * 12-17: Test all period presets and custom date range.
     */
    public function test_period_filter_presets_and_custom_range(): void
    {
        Carbon::setTestNow('2026-11-15 10:00:00');

        // New Option 1: All
        $all = $this->service->resolvePeriod(['period' => 'all']);
        $this->assertEquals('all', $all['preset']);
        $this->assertEquals('month', $all['granularity']);

        // New Option 2: This Year
        $thisYear = $this->service->resolvePeriod(['period' => 'this_year', 'year' => '2026']);
        $this->assertEquals('2026-01-01', $thisYear['start_date']);
        $this->assertEquals('2026-12-31', $thisYear['end_date']);
        $this->assertEquals('month', $thisYear['granularity']);

        // New Option 3: Monthly
        $monthly = $this->service->resolvePeriod(['period' => 'monthly', 'month' => '2026-11']);
        $this->assertEquals('2026-11-01', $monthly['start_date']);
        $this->assertEquals('2026-11-30', $monthly['end_date']);
        $this->assertEquals('day', $monthly['granularity']);

        // New Option 4: Weekly (Monday to Sunday)
        $weekly = $this->service->resolvePeriod(['period' => 'weekly', 'week' => '2026-W46']);
        $this->assertEquals('2026-11-09', $weekly['start_date']); // Monday of W46
        $this->assertEquals('2026-11-15', $weekly['end_date']);   // Sunday of W46
        $this->assertEquals('day', $weekly['granularity']);

        // New Option 5: Daily
        $daily = $this->service->resolvePeriod(['period' => 'daily', 'date' => '2026-11-15']);
        $this->assertEquals('2026-11-15', $daily['start_date']);
        $this->assertEquals('2026-11-15', $daily['end_date']);
        $this->assertEquals('single_day', $daily['granularity']);

        // Legacy compatibility: This Month
        $thisMonth = $this->service->resolvePeriod(['period' => 'this_month']);
        $this->assertEquals('2026-11-01', $thisMonth['start_date']);
        $this->assertEquals('2026-11-30', $thisMonth['end_date']);

        // Legacy compatibility: Last Month
        $lastMonth = $this->service->resolvePeriod(['period' => 'last_month']);
        $this->assertEquals('2026-10-01', $lastMonth['start_date']);
        $this->assertEquals('2026-10-31', $lastMonth['end_date']);

        // Legacy compatibility: Last 3 Months
        $last3 = $this->service->resolvePeriod(['period' => 'last_3_months']);
        $this->assertEquals('2026-09-01', $last3['start_date']);
        $this->assertEquals('2026-11-30', $last3['end_date']);

        // Legacy compatibility: Last 6 Months
        $last6 = $this->service->resolvePeriod(['period' => 'last_6_months']);
        $this->assertEquals('2026-06-01', $last6['start_date']);
        $this->assertEquals('2026-11-30', $last6['end_date']);

        // Legacy compatibility: Custom Date Range
        $custom = $this->service->resolvePeriod([
            'period' => 'custom',
            'start_date' => '2026-05-10',
            'end_date' => '2026-08-20',
        ]);
        $this->assertEquals('2026-05-10', $custom['start_date']);
        $this->assertEquals('2026-08-20', $custom['end_date']);
    }

    /**
     * 18. Validasi tanggal tidak valid.
     */
    public function test_custom_period_invalid_date_format_throws_validation_exception(): void
    {
        $this->expectException(ValidationException::class);

        $this->service->resolvePeriod([
            'period' => 'custom',
            'start_date' => 'invalid-date',
            'end_date' => '2026-11-30',
        ]);
    }

    /**
     * 19. Validasi tanggal awal lebih besar dari tanggal akhir.
     */
    public function test_custom_period_start_date_after_end_date_throws_validation_exception(): void
    {
        $this->expectException(ValidationException::class);

        $this->service->resolvePeriod([
            'period' => 'custom',
            'start_date' => '2026-12-01',
            'end_date' => '2026-11-30',
        ]);
    }
}
