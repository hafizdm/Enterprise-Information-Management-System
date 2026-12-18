<?php

namespace Tests\Feature\Travel;

use App\Models\Division;
use App\Models\Position;
use App\Models\Project;
use App\Models\Travel\TravelBooking;
use App\Models\Travel\TravelBookingService;
use App\Models\Travel\TravelOrder;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\TravelRequestPassenger;
use App\Models\Travel\TravelRfp;
use App\Models\Travel\TravelRfpOrder;
use App\Models\Travel\Vendor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TravelRoleBasedNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected User $gaHoUser;
    protected User $financeUser;
    protected User $hrdUser;
    protected User $siteUser;
    protected Vendor $vendor;
    protected TravelRfp $rfp;
    protected TravelOrder $order;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $division = Division::create(['name' => 'General Operations', 'code' => 'GO', 'is_active' => true]);
        $position = Position::create(['name' => 'Officer', 'code' => 'GO-01', 'division_id' => $division->id, 'is_active' => true]);

        // 1. ADMIN (System Administrator)
        $this->adminUser = User::create([
            'username' => 'sysadmin',
            'email' => 'admin@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->adminUser->assignRole('System Administrator');

        // 2. GA HO
        $this->gaHoUser = User::create([
            'username' => 'gaho_officer',
            'email' => 'gaho@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->gaHoUser->assignRole('GA HO');

        // 3. Finance
        $this->financeUser = User::create([
            'username' => 'finance_officer',
            'email' => 'finance@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->financeUser->assignRole('Finance');

        // 4. HRD
        $this->hrdUser = User::create([
            'username' => 'hrd_officer',
            'email' => 'hrd@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->hrdUser->assignRole('HRD');

        // 5. HR/GA Site
        $this->siteUser = User::create([
            'username' => 'site_officer',
            'email' => 'site@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->siteUser->assignRole('HR/GA Site');

        $project = Project::create([
            'name' => 'Proyek IKN',
            'location' => 'Penajam Paser Utara',
            'cost_center' => 'CC-IKN-01',
        ]);

        $this->vendor = Vendor::create([
            'name' => 'Vendor Panorama',
            'code' => 'VND-PAN',
            'service_type' => 'flight',
            'is_active' => true,
        ]);

        $req = TravelRequest::create([
            'request_number' => 'TR-ROLE-001',
            'request_date' => now()->toDateString(),
            'project_id' => $project->id,
            'origin' => 'Jakarta',
            'destination' => 'Balikpapan',
            'departure_date' => now()->addDays(5)->toDateString(),
            'status' => 'approved',
            'source_type' => 'project',
            'created_by' => $this->hrdUser->id,
        ]);

        $bkg = TravelBooking::create([
            'booking_number' => 'BKG-ROLE-001',
            'travel_request_id' => $req->id,
            'vendor_id' => $this->vendor->id,
            'status' => 'confirmed',
            'confirmed_by' => $this->hrdUser->id,
            'total_cost' => 1000000,
        ]);

        $svc = TravelBookingService::create([
            'travel_booking_id' => $bkg->id,
            'service_type' => 'flight',
            'service_name' => 'Garuda GA-101',
            'actual_cost' => 1000000,
            'status' => 'ticketed',
        ]);

        $this->order = TravelOrder::create([
            'order_number' => 'TO-ROLE-001',
            'travel_booking_id' => $bkg->id,
            'travel_booking_service_id' => $svc->id,
            'travel_request_id' => $req->id,
            'vendor_id' => $this->vendor->id,
            'service_type' => 'flight',
            'service_category' => 'flight',
            'service_name' => 'Garuda GA-101',
            'cost_center' => 'CC-IKN-01',
            'amount' => 1000000,
            'status' => 'draft',
        ]);

        $this->rfp = TravelRfp::create([
            'rfp_number' => 'RFP-ROLE-001',
            'rfp_date' => now()->toDateString(),
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-ROLE-001',
            'total_dpp' => 1000000,
            'vat_rate' => 0.11,
            'vat_amount' => 110000,
            'total_expenses' => 1110000,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        TravelRfpOrder::create([
            'travel_rfp_id' => $this->rfp->id,
            'travel_order_id' => $this->order->id,
            'dpp_amount' => 1000000,
        ]);

        $this->order->update(['travel_rfp_id' => $this->rfp->id]);
    }

    /**
     * Skenario 1. ADMIN: tidak melihat menu Travel Management dan tidak dapat membuka URL Finance/RFP secara langsung.
     */
    public function test_scenario_1_admin_no_travel_management_and_no_rfp_url_access(): void
    {
        // 1. Sidebar: ADMIN does NOT see Travel Management section and its menus
        $dashboardResp = $this->actingAs($this->adminUser)->get(route('dashboard'));
        $dashboardResp->assertStatus(200);
        $dashboardResp->assertDontSee('id="travelManagementSection"', false);
        $dashboardResp->assertDontSee(route('travel.requests.index'));
        $dashboardResp->assertDontSee(route('travel.bookings.index'));
        $dashboardResp->assertDontSee(route('travel.orders.index'));
        $dashboardResp->assertDontSee(route('travel.rfps.index'));
        $dashboardResp->assertDontSee(route('travel.finance.rfps.index'));
        // In Phase 5.5.1 Enhancement, Admin sees Vendor Travel under Master Data
        $dashboardResp->assertSee(route('travel.vendors.index'));

        // 2. Direct URL access: ADMIN is forbidden (403) from GA HO RFP routes
        $this->actingAs($this->adminUser)->get(route('travel.rfps.index'))->assertStatus(403);
        $this->actingAs($this->adminUser)->get(route('travel.rfps.create'))->assertStatus(403);
        $this->actingAs($this->adminUser)->get(route('travel.rfps.show', $this->rfp))->assertStatus(403);
        $this->actingAs($this->adminUser)->get(route('travel.rfps.invoice.download', $this->rfp))->assertStatus(403);

        // 3. Direct URL access: ADMIN is forbidden (403) from Finance Monitoring routes
        $this->actingAs($this->adminUser)->get(route('travel.finance.rfps.index'))->assertStatus(403);
        $this->actingAs($this->adminUser)->get(route('travel.finance.rfps.show', $this->rfp))->assertStatus(403);
        $this->actingAs($this->adminUser)->post(route('travel.finance.rfps.mark-as-paid', $this->rfp))->assertStatus(403);
    }

    /**
     * Skenario 2. GA HO: melihat RFP & Invoice, dapat menjalankan fungsi RFP, tetapi tidak dapat membuka Finance Monitoring.
     */
    public function test_scenario_2_ga_ho_sees_rfp_can_manage_cannot_access_finance_monitoring(): void
    {
        // 1. Sidebar: GA HO sees ONLY RFP & Invoice, does NOT see Travel Orders or Finance Monitoring
        $indexResp = $this->actingAs($this->gaHoUser)->get(route('travel.rfps.index'));
        $indexResp->assertStatus(200);
        $indexResp->assertSee(route('travel.rfps.index'));
        $indexResp->assertDontSee(route('travel.finance.rfps.index'));
        $indexResp->assertDontSee(route('travel.orders.index'));
        $indexResp->assertDontSee(route('travel.bookings.index'));

        // 2. Can run GA HO RFP functions: create page and show page
        $this->actingAs($this->gaHoUser)->get(route('travel.rfps.create'))->assertStatus(200);
        $this->actingAs($this->gaHoUser)->get(route('travel.rfps.show', $this->rfp))->assertStatus(200);

        // 3. Direct URL access: GA HO is forbidden (403) from Finance Monitoring routes
        $this->actingAs($this->gaHoUser)->get(route('travel.finance.rfps.index'))->assertStatus(403);
        $this->actingAs($this->gaHoUser)->get(route('travel.finance.rfps.show', $this->rfp))->assertStatus(403);
        $this->actingAs($this->gaHoUser)->post(route('travel.finance.rfps.mark-as-paid', $this->rfp))->assertStatus(403);

        // 4. GA HO is forbidden (403) from Travel Orders register
        $this->actingAs($this->gaHoUser)->get(route('travel.orders.index'))->assertStatus(403);
    }

    /**
     * Skenario 3. Finance: melihat Monitoring RFP & Invoice, dapat melihat detail dan mengonfirmasi pembayaran sesuai permission.
     */
    public function test_scenario_3_finance_sees_monitoring_can_confirm_payment_cannot_manage_rfp(): void
    {
        // 1. Sidebar: Finance sees ONLY Monitoring RFP & Invoice, does NOT see GA HO RFP & Invoice or Travel Orders
        $indexResp = $this->actingAs($this->financeUser)->get(route('travel.finance.rfps.index'));
        $indexResp->assertStatus(200);
        $indexResp->assertSee(route('travel.finance.rfps.index'));
        $indexResp->assertDontSee(route('travel.rfps.index'));
        $indexResp->assertDontSee(route('travel.orders.index'));

        // 2. Can view Finance Monitoring detail
        $this->actingAs($this->financeUser)->get(route('travel.finance.rfps.show', $this->rfp))->assertStatus(200);

        // 3. Can confirm payment (Mark as Paid)
        $this->actingAs($this->financeUser)
            ->post(route('travel.finance.rfps.mark-as-paid', $this->rfp), ['notes' => 'Lunas'])
            ->assertRedirect();
        $this->assertEquals('paid', $this->rfp->fresh()->status);

        // 4. Finance CANNOT access GA HO RFP create or index directly
        $this->actingAs($this->financeUser)->get(route('travel.rfps.index'))->assertStatus(403);
        $this->actingAs($this->financeUser)->get(route('travel.rfps.create'))->assertStatus(403);
    }

    /**
     * Skenario 4. HRD: tetap dapat mengakses Travel Order sesuai kewenangannya, tanpa akses Finance atau GA HO.
     */
    public function test_scenario_4_hrd_has_travel_orders_no_finance_or_ga_ho_access(): void
    {
        // 1. Sidebar: HRD sees Travel Orders, does NOT see RFP & Invoice or Finance Monitoring
        $ordersResp = $this->actingAs($this->hrdUser)->get(route('travel.orders.index'));
        $ordersResp->assertStatus(200);
        $ordersResp->assertSee(route('travel.orders.index'));
        $ordersResp->assertDontSee(route('travel.rfps.index'));
        $ordersResp->assertDontSee(route('travel.finance.rfps.index'));

        // 2. HRD can view Travel Orders and Bookings
        $this->actingAs($this->hrdUser)->get(route('travel.orders.index'))->assertStatus(200);
        $this->actingAs($this->hrdUser)->get(route('travel.orders.show', $this->order))->assertStatus(200);

        // 3. HRD CANNOT access GA HO RFP or Finance Monitoring
        $this->actingAs($this->hrdUser)->get(route('travel.rfps.index'))->assertStatus(403);
        $this->actingAs($this->hrdUser)->get(route('travel.rfps.create'))->assertStatus(403);
        $this->actingAs($this->hrdUser)->get(route('travel.finance.rfps.index'))->assertStatus(403);
        $this->actingAs($this->hrdUser)->get(route('travel.finance.rfps.show', $this->rfp))->assertStatus(403);
    }

    /**
     * Skenario 5. HRGA Site: tidak mendapatkan akses GA HO maupun Finance tanpa permission yang memang diberikan.
     */
    public function test_scenario_5_site_no_ga_ho_or_finance_access(): void
    {
        // 1. Site cannot access GA HO RFP
        $this->actingAs($this->siteUser)->get(route('travel.rfps.index'))->assertStatus(403);
        $this->actingAs($this->siteUser)->get(route('travel.rfps.create'))->assertStatus(403);

        // 2. Site cannot access Finance Monitoring
        $this->actingAs($this->siteUser)->get(route('travel.finance.rfps.index'))->assertStatus(403);
        $this->actingAs($this->siteUser)->get(route('travel.finance.rfps.show', $this->rfp))->assertStatus(403);

        // 3. Sidebar: Site sees Antrean Travel, does NOT see RFP or Finance Monitoring
        $queueResp = $this->actingAs($this->siteUser)->get(route('travel.requests.index'));
        $queueResp->assertStatus(200);
        $queueResp->assertDontSee(route('travel.rfps.index'));
        $queueResp->assertDontSee(route('travel.finance.rfps.index'));
    }
}
