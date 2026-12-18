<?php

namespace Tests\Feature\Travel;

use App\Models\Division;
use App\Models\Position;
use App\Models\Travel\TravelOrder;
use App\Models\Travel\TravelRfp;
use App\Models\Travel\TravelRfpOrder;
use App\Models\Travel\Vendor;
use App\Models\User;
use App\Services\Travel\TravelFinanceDashboardService;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceDashboardRedesignTest extends TestCase
{
    use RefreshDatabase;

    protected User $financeUser;
    protected User $bodUser;
    protected Vendor $vendor;
    protected TravelFinanceDashboardService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $division = Division::create(['name' => 'Corporate', 'code' => 'CORP', 'is_active' => true]);
        $position = Position::create(['name' => 'Staff', 'code' => 'STF', 'division_id' => $division->id, 'is_active' => true]);

        $this->financeUser = User::create([
            'username' => 'finance.redesign',
            'email' => 'finance.redesign@test.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->financeUser->assignRole('Finance');

        $this->bodUser = User::create([
            'username' => 'bod.redesign',
            'email' => 'bod.redesign@test.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->bodUser->assignRole('Board of Director');

        $this->vendor = Vendor::create([
            'name' => 'PT Vendor Redesign Test',
            'code' => 'VRT',
            'is_active' => true,
        ]);

        $this->service = app(TravelFinanceDashboardService::class);
    }

    protected function createRfp(array $attributes = []): TravelRfp
    {
        static $seq = 200;
        $dpp = $attributes['total_dpp'] ?? 10000000;
        $vatRate = $attributes['vat_rate'] ?? 0.11;
        $vat = $attributes['vat_amount'] ?? round($dpp * $vatRate, 2);
        $total = $attributes['total_expenses'] ?? ($dpp + $vat);

        return TravelRfp::create(array_merge([
            'rfp_number' => 'RFP-REDESIGN-' . str_pad($seq++, 4, '0', STR_PAD_LEFT),
            'rfp_date' => Carbon::now()->format('Y-m-d'),
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-' . uniqid(),
            'total_dpp' => $dpp,
            'vat_rate' => $vatRate,
            'vat_amount' => $vat,
            'total_expenses' => $total,
            'status' => 'unpaid',
            'created_by' => $this->financeUser->id,
        ], $attributes));
    }

    /**
     * Test 1: Single dropdown Period filter supports 'all', 'this_year', 'monthly', 'weekly', 'daily'.
     */
    public function test_period_dropdown_supports_all_five_exact_options(): void
    {
        Carbon::setTestNow('2026-11-20 10:00:00');

        // 1. All
        $resAll = $this->actingAs($this->financeUser)->get(route('dashboard', ['finance_period' => 'all']));
        $resAll->assertStatus(200);
        $dataAll = $resAll->viewData('financeData');
        $this->assertEquals('all', $dataAll['period_meta']['preset']);
        $this->assertEquals('month', $dataAll['period_meta']['granularity']);

        // 2. This Year
        $resYear = $this->actingAs($this->financeUser)->get(route('dashboard', ['finance_period' => 'this_year']));
        $resYear->assertStatus(200);
        $dataYear = $resYear->viewData('financeData');
        $this->assertEquals('this_year', $dataYear['period_meta']['preset']);
        $this->assertEquals('2026-01-01', $dataYear['period_meta']['start_date']);
        $this->assertEquals('2026-12-31', $dataYear['period_meta']['end_date']);

        // 3. Monthly
        $resMonth = $this->actingAs($this->financeUser)->get(route('dashboard', [
            'finance_period' => 'monthly',
            'finance_month' => '2026-11',
        ]));
        $resMonth->assertStatus(200);
        $dataMonth = $resMonth->viewData('financeData');
        $this->assertEquals('monthly', $dataMonth['period_meta']['preset']);
        $this->assertEquals('2026-11-01', $dataMonth['period_meta']['start_date']);
        $this->assertEquals('2026-11-30', $dataMonth['period_meta']['end_date']);
        $this->assertEquals('day', $dataMonth['period_meta']['granularity']);

        // 4. Weekly
        $resWeek = $this->actingAs($this->financeUser)->get(route('dashboard', [
            'finance_period' => 'weekly',
            'finance_week' => '2026-W47',
        ]));
        $resWeek->assertStatus(200);
        $dataWeek = $resWeek->viewData('financeData');
        $this->assertEquals('weekly', $dataWeek['period_meta']['preset']);
        $this->assertEquals('day', $dataWeek['period_meta']['granularity']);

        // 5. Daily
        $resDay = $this->actingAs($this->financeUser)->get(route('dashboard', [
            'finance_period' => 'daily',
            'finance_date' => '2026-11-20',
        ]));
        $resDay->assertStatus(200);
        $dataDay = $resDay->viewData('financeData');
        $this->assertEquals('daily', $dataDay['period_meta']['preset']);
        $this->assertEquals('2026-11-20', $dataDay['period_meta']['start_date']);
        $this->assertEquals('2026-11-20', $dataDay['period_meta']['end_date']);
        $this->assertEquals('single_day', $dataDay['period_meta']['granularity']);
    }

    /**
     * Test 2: UI contains redesigned single dropdown with calendar icon and no old horizontal button group.
     */
    public function test_ui_contains_redesigned_single_dropdown_and_no_legacy_button_group(): void
    {
        $response = $this->actingAs($this->financeUser)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('id="periodDropdownMenu"', false);
        $response->assertSee('Periode Laporan');
        $response->assertSee('bi bi-calendar3', false);

        // Ensure legacy button group text is not present as standalone buttons
        $response->assertDontSee('role="group" aria-label="Finance Period Filter"', false);
        $response->assertDontSee('3 Bulan');
        $response->assertDontSee('6 Bulan');
    }

    /**
     * Test 3: Rupiah formatting is tabular-nums and non-breaking.
     */
    public function test_rupiah_formatting_uses_non_breaking_prefix_and_tabular_nums(): void
    {
        Carbon::setTestNow('2026-11-20 10:00:00');

        $this->createRfp([
            'rfp_date' => '2026-11-10',
            'total_expenses' => 12835656,
            'status' => 'unpaid',
        ]);

        $response = $this->actingAs($this->financeUser)->get(route('dashboard', ['finance_period' => 'this_year']));

        $response->assertStatus(200);
        // Assert Rp&nbsp;12.835.656 format
        $response->assertSee('Rp&nbsp;12.835.656', false);
        $response->assertSee('finance-stat-card', false);
    }

    /**
     * Test 4: Polished filter group, Cost Center colgroup proportions, and natural card heights.
     */
    public function test_polished_filter_controls_and_cost_center_table_layout(): void
    {
        Carbon::setTestNow('2026-11-20 10:00:00');

        $response = $this->actingAs($this->financeUser)->get(route('dashboard', ['finance_period' => 'this_year']));

        $response->assertStatus(200);
        // Integrated filter group classes
        $response->assertSee('fd-filter-group', false);
        $response->assertSee('fd-control fd-control-range fd-num', false);
        $response->assertSee('fd-control fd-control-btn dropdown-toggle', false);
        $response->assertSee('01 Jan 2026 – 31 Dec 2026');

        // Cost center table proportions and progress share layout
        $response->assertSee('fd-cc-table', false);
        $response->assertSee('<col style="width: 40%;">', false);
        $response->assertSee('<col style="width: 28%;">', false);
        $response->assertSee('<col style="width: 32%;">', false);

        // No invalid fractional Bootstrap classes remain
        $response->assertDontSee('me-1.5', false);
        $response->assertDontSee('py-1.5', false);
        $response->assertDontSee('gap-1.5', false);
    }
}
