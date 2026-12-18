<?php

namespace Tests\Feature\Travel;

use App\Models\Division;
use App\Models\Position;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MainDashboardFinanceIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected User $financeUser;
    protected User $bodUser;
    protected User $adminUser;
    protected User $gaHoUser;
    protected User $hrdUser;
    protected User $siteUser;
    protected User $employeeUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $division = Division::create(['name' => 'Corporate', 'code' => 'CORP', 'is_active' => true]);
        $position = Position::create(['name' => 'Staff', 'code' => 'STF', 'division_id' => $division->id, 'is_active' => true]);

        // 1. Finance User
        $this->financeUser = User::create([
            'username' => 'finance.test',
            'email' => 'finance@test.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->financeUser->assignRole('Finance');

        // 2. Board of Director User
        $this->bodUser = User::create([
            'username' => 'bod.test',
            'email' => 'bod@test.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->bodUser->assignRole('Board of Director');

        // 3. System Administrator User
        $this->adminUser = User::create([
            'username' => 'admin.test',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->adminUser->assignRole('System Administrator');

        // 4. GA HO User
        $this->gaHoUser = User::create([
            'username' => 'gaho.test',
            'email' => 'gaho@test.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->gaHoUser->assignRole('GA HO');

        // 5. HRD User
        $this->hrdUser = User::create([
            'username' => 'hrd.test',
            'email' => 'hrd@test.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->hrdUser->assignRole('HRD');

        // 6. HR/GA Site User
        $this->siteUser = User::create([
            'username' => 'site.test',
            'email' => 'site@test.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->siteUser->assignRole('HR/GA Site');

        // 7. Regular Employee User
        $this->employeeUser = User::create([
            'username' => 'employee.test',
            'email' => 'employee@test.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->employeeUser->assignRole('Employee');
    }

    /**
     * Test 1: Finance can access main dashboard.
     */
    public function test_finance_can_open_main_dashboard(): void
    {
        $response = $this->actingAs($this->financeUser)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertViewIs('dashboard');
    }

    /**
     * Test 2: Finance can see travel finance dashboard section.
     */
    public function test_finance_can_see_travel_finance_dashboard_section(): void
    {
        $response = $this->actingAs($this->financeUser)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Travel Finance Dashboard');
        $response->assertSee('id="travel-finance-dashboard-section"', false);
        $response->assertSee('Finance &amp; Executive Access', false);
        $response->assertSee('finance-kpi-total-invoiced', false);
        $response->assertSee('finance-kpi-paid-expenses', false);
        $response->assertSee('finance-kpi-current-outstanding', false);
        $response->assertSee('finance-kpi-historical-outstanding', false);
        $response->assertSee('finance-kpi-vat', false);
        $response->assertViewHas('financeData');
        $financeData = $response->viewData('financeData');
        $this->assertIsArray($financeData);
        $this->assertArrayHasKey('kpi', $financeData);
        $this->assertArrayHasKey('period_meta', $financeData);

        // Finance hides general widgets
        $response->assertDontSee('Total Employees');
        $response->assertDontSee('Active Projects');
        $response->assertDontSee('Pending Requests');
        $response->assertDontSee('Total Documents');
        $response->assertDontSee('Request Overview');
        $response->assertDontSee('Project Status');
        $response->assertDontSee('Employees by Department');
        $response->assertDontSee('Quick Actions');

        // Finance sees Recent Activities (with user scope label)
        $response->assertSee('Recent Activities');
        $response->assertSee('Aktivitas terbaru akun Anda');
    }

    /**
     * Test 3: Board of Director can access main dashboard.
     */
    public function test_board_of_director_can_open_main_dashboard(): void
    {
        $response = $this->actingAs($this->bodUser)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertViewIs('dashboard');
    }

    /**
     * Test 4: Board of Director can see travel finance dashboard section.
     */
    public function test_board_of_director_can_see_travel_finance_dashboard_section(): void
    {
        $response = $this->actingAs($this->bodUser)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Travel Finance Dashboard');
        $response->assertSee('id="travel-finance-dashboard-section"', false);
        $response->assertSee('finance-kpi-total-invoiced', false);
        $response->assertSee('finance-kpi-paid-expenses', false);
        $response->assertSee('finance-kpi-current-outstanding', false);
        $response->assertSee('finance-kpi-historical-outstanding', false);
        $response->assertSee('finance-kpi-vat', false);
        $response->assertViewHas('financeData');
        $financeData = $response->viewData('financeData');
        $this->assertIsArray($financeData);
        $this->assertArrayHasKey('kpi', $financeData);

        // BOD still sees general widgets
        $response->assertSee('Total Employees');
        $response->assertSee('Active Projects');
        $response->assertSee('Pending Requests');
        $response->assertSee('Total Documents');
        $response->assertSee('Request Overview');
        $response->assertSee('Project Status');
        $response->assertSee('Employees by Department');
        $response->assertSee('Quick Actions');
    }

    /**
     * Test 5: System Administrator can open main dashboard but CANNOT see travel finance section.
     */
    public function test_system_administrator_can_open_dashboard_but_cannot_see_travel_finance_section(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Administrator Dashboard'); // Dedicated Administrator dashboard
        $response->assertDontSee('Travel Finance Dashboard');
        $response->assertDontSee('id="travel-finance-dashboard-section"', false);
        $response->assertViewHas('financeData', null);
    }

    /**
     * Test 6: GA HO can open main dashboard but CANNOT see travel finance section.
     */
    public function test_ga_ho_can_open_dashboard_but_cannot_see_travel_finance_section(): void
    {
        $response = $this->actingAs($this->gaHoUser)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Total Employees');
        $response->assertDontSee('Travel Finance Dashboard');
        $response->assertDontSee('id="travel-finance-dashboard-section"', false);
        $response->assertViewHas('financeData', null);
    }

    /**
     * Test 7: HRD HO CANNOT see travel finance section.
     */
    public function test_hrd_cannot_see_travel_finance_section(): void
    {
        $response = $this->actingAs($this->hrdUser)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Total Employees');
        $response->assertDontSee('Travel Finance Dashboard');
        $response->assertDontSee('id="travel-finance-dashboard-section"', false);
        $response->assertViewHas('financeData', null);
    }

    /**
     * Test 8: Employee CANNOT see travel finance section.
     */
    public function test_employee_cannot_see_travel_finance_section(): void
    {
        $response = $this->actingAs($this->employeeUser)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Total Employees');
        $response->assertDontSee('Travel Finance Dashboard');
        $response->assertDontSee('id="travel-finance-dashboard-section"', false);
        $response->assertViewHas('financeData', null);
    }

    /**
     * Test 9: HR/GA Site CANNOT see travel finance section.
     */
    public function test_site_user_cannot_see_travel_finance_section(): void
    {
        $response = $this->actingAs($this->siteUser)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Total Employees');
        $response->assertDontSee('Travel Finance Dashboard');
        $response->assertDontSee('id="travel-finance-dashboard-section"', false);
        $response->assertViewHas('financeData', null);
    }

    /**
     * Test 10: Existing general dashboard features remain functional and uncorrupted.
     */
    public function test_general_dashboard_features_remain_functional(): void
    {
        // Unauthenticated redirect to login
        $guestResponse = $this->get(route('dashboard'));
        $guestResponse->assertRedirect(route('login'));

        // Authenticated user sees core structure
        $response = $this->actingAs($this->employeeUser)->get(route('dashboard'));
        $response->assertStatus(200);
        $response->assertSee("Overview of your organization's information and activities.", false);
        $response->assertSee('Total Employees');
        $response->assertSee('Active Projects');
        $response->assertSee('Pending Requests');
        $response->assertSee('Total Documents');
    }

    /**
     * Test 11: Finance Recent Activities displays only actions performed by authenticated user.
     */
    public function test_finance_recent_activities_shows_only_authenticated_user_actions(): void
    {
        $vendor = \App\Models\Travel\Vendor::create([
            'name' => 'PT Vendor Finance Activity',
            'code' => 'VFA',
            'is_active' => true,
        ]);

        // Another finance user
        $otherFinanceUser = User::create([
            'username' => 'other.finance',
            'email' => 'other.finance@test.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $otherFinanceUser->assignRole('Finance');

        // 1. Activity by this finance user (payment confirmation)
        $rfp1 = \App\Models\Travel\TravelRfp::create([
            'rfp_number' => 'RFP-MINE-001',
            'rfp_date' => now()->toDateString(),
            'vendor_id' => $vendor->id,
            'invoice_number' => 'INV-MINE-001',
            'total_dpp' => 10000000,
            'vat_rate' => 0.11,
            'vat_amount' => 1100000,
            'total_expenses' => 11100000,
            'status' => 'paid',
            'created_by' => $this->financeUser->id,
            'paid_by' => $this->financeUser->id,
            'paid_at' => now(),
        ]);

        \App\Models\Travel\TravelRfpStatusHistory::create([
            'travel_rfp_id' => $rfp1->id,
            'from_status' => 'unpaid',
            'to_status' => 'paid',
            'changed_by' => $this->financeUser->id,
            'payment_date' => now()->toDateString(),
        ]);

        // 2. Activity by OTHER finance user
        $rfp2 = \App\Models\Travel\TravelRfp::create([
            'rfp_number' => 'RFP-OTHER-002',
            'rfp_date' => now()->toDateString(),
            'vendor_id' => $vendor->id,
            'invoice_number' => 'INV-OTHER-002',
            'total_dpp' => 20000000,
            'vat_rate' => 0.11,
            'vat_amount' => 2200000,
            'total_expenses' => 22200000,
            'status' => 'paid',
            'created_by' => $otherFinanceUser->id,
            'paid_by' => $otherFinanceUser->id,
            'paid_at' => now(),
        ]);

        \App\Models\Travel\TravelRfpStatusHistory::create([
            'travel_rfp_id' => $rfp2->id,
            'from_status' => 'unpaid',
            'to_status' => 'paid',
            'changed_by' => $otherFinanceUser->id,
            'payment_date' => now()->toDateString(),
        ]);

        $response = $this->actingAs($this->financeUser)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('RFP-MINE-001');
        $response->assertDontSee('RFP-OTHER-002');
    }

    /**
     * Test 12: Finance Recent Activities displays empty state when user has no activities.
     */
    public function test_finance_recent_activities_shows_empty_state_when_no_activities(): void
    {
        $response = $this->actingAs($this->financeUser)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Belum ada aktivitas terbaru.');
    }
}
