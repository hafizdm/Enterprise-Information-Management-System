<?php

namespace Tests\Feature\Travel;

use App\Models\Division;
use App\Models\Employee;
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
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RfpManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $gaHoUser;
    protected User $hrdUser;
    protected User $financeUser;
    protected User $siteUser;
    protected User $employeeUser;
    protected User $adminUser;
    protected Project $project;
    protected Vendor $vendorA;
    protected Vendor $vendorB;
    protected TravelRequest $travelRequest;
    protected TravelBooking $bookingA;
    protected TravelBooking $bookingB;
    protected TravelOrder $order1;
    protected TravelOrder $order2;
    protected TravelOrder $orderFromOtherVendor;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        // Seed roles & permissions
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $division = Division::create(['name' => 'HR & GA', 'code' => 'HRGA', 'is_active' => true]);
        $position = Position::create(['name' => 'Staff GA HO', 'code' => 'GA-01', 'division_id' => $division->id, 'is_active' => true]);

        // 1. Dedicated GA HO User (Role: GA HO)
        $this->gaHoUser = User::create([
            'username' => 'ga.ho.tester',
            'email' => 'ga.ho@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->gaHoUser->assignRole('GA HO');

        // 2. HRD User (Role: HRD - should NOT have RFP access by default)
        $this->hrdUser = User::create([
            'username' => 'hrd.tester',
            'email' => 'hrd@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->hrdUser->assignRole('HRD');

        // 3. Finance User (Role: Finance)
        $this->financeUser = User::create([
            'username' => 'finance.tester',
            'email' => 'finance@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->financeUser->assignRole('Finance');

        // 4. HR/GA Site User (Role: HR/GA Site)
        $this->siteUser = User::create([
            'username' => 'site.tester',
            'email' => 'site@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->siteUser->assignRole('HR/GA Site');

        // 5. Admin User (Role: System Administrator)
        $this->adminUser = User::create([
            'username' => 'admin.tester',
            'email' => 'admin@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->adminUser->assignRole('System Administrator');

        // 6. Regular Employee User (Role: Employee)
        $this->employeeUser = User::create([
            'username' => 'employee.regular',
            'email' => 'emp@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->employeeUser->assignRole('Employee');

        // Proyek & Vendors
        $this->project = Project::create([
            'name' => 'Proyek Jembatan Pulau Balang',
            'location' => 'Penajam Paser Utara',
            'cost_center' => 'CC-IKN-01',
        ]);

        $this->vendorA = Vendor::create([
            'code' => 'VEND-ANTAVAYA',
            'name' => 'PT Antavaya Tour & Travel',
            'email' => 'corporate@antavaya.co.id',
            'bank_name' => 'Bank Central Asia (BCA)',
            'bank_account_number' => '1234567890',
            'bank_account_holder' => 'PT Antavaya Tour & Travel',
            'is_active' => true,
        ]);

        \App\Models\Travel\VendorCreditLimit::create([
            'vendor_id' => $this->vendorA->id,
            'credit_limit' => 50000000.00,
            'effective_date' => now()->toDateString(),
            'notes' => 'Plafon kredit awal pengujian RfpManagementTest',
            'updated_by' => $this->financeUser->id,
        ]);

        $this->vendorB = Vendor::create([
            'code' => 'VEND-PANORAMA',
            'name' => 'PT Panorama JTB Tours',
            'email' => 'corporate@panorama.co.id',
            'is_active' => true,
        ]);

        \App\Models\Travel\VendorCreditLimit::create([
            'vendor_id' => $this->vendorB->id,
            'credit_limit' => 50000000.00,
            'effective_date' => now()->toDateString(),
            'notes' => 'Plafon kredit awal pengujian RfpManagementTest Vendor B',
            'updated_by' => $this->financeUser->id,
        ]);

        // Travel Request
        $this->travelRequest = TravelRequest::create([
            'request_number' => 'TR-202611-0010',
            'source_type' => 'project',
            'project_id' => $this->project->id,
            'status' => 'booked',
            'request_date' => now()->toDateString(),
            'departure_date' => now()->addDays(2)->toDateString(),
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Balikpapan (BPN)',
            'created_by' => $this->gaHoUser->id,
        ]);

        $pax1 = TravelRequestPassenger::create([
            'travel_request_id' => $this->travelRequest->id,
            'passenger_name' => 'Budi Santoso',
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Balikpapan (BPN)',
            'departure_date' => now()->addDays(2)->toDateString(),
            'id_card_type' => 'ktp',
            'id_card_number' => '3201010101010001',
        ]);

        $pax2 = TravelRequestPassenger::create([
            'travel_request_id' => $this->travelRequest->id,
            'passenger_name' => 'Siti Aminah',
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Balikpapan (BPN)',
            'departure_date' => now()->addDays(2)->toDateString(),
            'id_card_type' => 'ktp',
            'id_card_number' => '3201010101010002',
        ]);

        // Bookings
        $this->bookingA = TravelBooking::create([
            'booking_number' => 'BKG-202611-0010-FLT',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendorA->id,
            'service_category' => 'flight',
            'status' => 'verified',
            'total_actual_amount' => 2672000.00,
            'confirmed_at' => now(),
            'confirmed_by' => $this->gaHoUser->id,
        ]);

        $this->bookingB = TravelBooking::create([
            'booking_number' => 'BKG-202611-0010-HTL',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendorB->id,
            'service_category' => 'hotel',
            'status' => 'verified',
            'total_actual_amount' => 1500000.00,
            'confirmed_at' => now(),
            'confirmed_by' => $this->gaHoUser->id,
        ]);

        // Services
        $svc1 = TravelBookingService::create([
            'travel_booking_id' => $this->bookingA->id,
            'service_type' => 'flight',
            'trip_segment' => 'departure',
            'service_name' => 'Garuda Indonesia GA-580 CGK-BPN',
            'service_date' => now()->addDays(2)->toDateString(),
            'actual_cost' => 1677000.00,
            'status' => 'ticketed',
        ]);
        $svc1->passengers()->attach([$pax1->id]);

        $svc2 = TravelBookingService::create([
            'travel_booking_id' => $this->bookingA->id,
            'service_type' => 'flight',
            'trip_segment' => 'departure',
            'service_name' => 'Citilink QG-420 CGK-BPN',
            'service_date' => now()->addDays(2)->toDateString(),
            'actual_cost' => 995000.00,
            'status' => 'ticketed',
        ]);
        $svc2->passengers()->attach([$pax2->id]);

        $svcOther = TravelBookingService::create([
            'travel_booking_id' => $this->bookingB->id,
            'service_type' => 'hotel',
            'service_name' => 'Hotel Gran Senyiur Balikpapan',
            'service_date' => now()->addDays(2)->toDateString(),
            'actual_cost' => 1500000.00,
            'status' => 'ticketed',
        ]);
        $svcOther->passengers()->attach([$pax1->id, $pax2->id]);

        // Travel Orders
        $this->order1 = TravelOrder::create([
            'order_number' => 'ORD-202611-0001',
            'travel_booking_service_id' => $svc1->id,
            'travel_booking_id' => $this->bookingA->id,
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendorA->id,
            'service_category' => 'flight',
            'service_type' => 'flight',
            'service_name' => $svc1->service_name,
            'trip_segment' => 'departure',
            'amount' => 1677000.00,
            'cost_center' => 'CC-IKN-01',
            'status' => 'draft',
        ]);

        $this->order2 = TravelOrder::create([
            'order_number' => 'ORD-202611-0002',
            'travel_booking_service_id' => $svc2->id,
            'travel_booking_id' => $this->bookingA->id,
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendorA->id,
            'service_category' => 'flight',
            'service_type' => 'flight',
            'service_name' => $svc2->service_name,
            'trip_segment' => 'departure',
            'amount' => 995000.00,
            'cost_center' => 'CC-IKN-01',
            'status' => 'draft',
        ]);

        $this->orderFromOtherVendor = TravelOrder::create([
            'order_number' => 'ORD-202611-0003',
            'travel_booking_service_id' => $svcOther->id,
            'travel_booking_id' => $this->bookingB->id,
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendorB->id,
            'service_category' => 'hotel',
            'service_type' => 'hotel',
            'service_name' => $svcOther->service_name,
            'trip_segment' => null,
            'amount' => 1500000.00,
            'cost_center' => 'CC-IKN-01',
            'status' => 'draft',
        ]);
    }

    /**
     * Test 1: Role GA HO is available and can view RFP index and create form.
     */
    public function test_ga_ho_role_is_available_and_can_access_rfp_management(): void
    {
        $this->assertTrue(Role::where('name', 'GA HO')->exists());
        $this->assertTrue($this->gaHoUser->hasRole('GA HO'));
        $this->assertTrue($this->gaHoUser->can('travel.rfp-view'));
        $this->assertTrue($this->gaHoUser->can('travel.rfp-create'));
        $this->assertTrue($this->gaHoUser->can('travel.rfp-manage'));

        $response = $this->actingAs($this->gaHoUser)->get(route('travel.rfps.index'));
        $response->assertStatus(200);
        $response->assertSee('RFP &amp; Invoice', false);
        $response->assertSee('Add RFP');

        $createResponse = $this->actingAs($this->gaHoUser)->get(route('travel.rfps.create'));
        $createResponse->assertStatus(200);
        $createResponse->assertSee('Buat Request for Payment (RFP) Baru');
        $createResponse->assertSee('ORD-202611-0001');
        $createResponse->assertSee('ORD-202611-0002');
    }

    /**
     * Test 2: GA HO can create RFP with multiple Travel Orders.
     */
    public function test_ga_ho_can_create_rfp_with_multiple_travel_orders(): void
    {
        config(['travel.vat.rate' => 0.011]);

        $payload = [
            'rfp_number' => 'RFP-GA-202611-001',
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-ANTAVAYA-8891',
            'travel_order_ids' => [$this->order1->id, $this->order2->id],
            'notes' => 'RFP tagihan penerbangan IKN November 2026',
        ];

        $response = $this->actingAs($this->gaHoUser)->post(route('travel.rfps.store'), $payload);

        $response->assertRedirect();
        $this->assertDatabaseHas('travel_rfps', [
            'rfp_number' => 'RFP-GA-202611-001',
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-ANTAVAYA-8891',
            'total_dpp' => 2672000.00,
            'vat_rate' => 0.011,
            'vat_amount' => 29392.00,
            'total_expenses' => 2701392.00,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        $rfp = TravelRfp::where('rfp_number', 'RFP-GA-202611-001')->first();
        $this->assertNotNull($rfp);
        $this->assertCount(2, $rfp->travelOrders);
    }

    /**
     * Test 3: Finance can view RFP index and detail, download invoice, but CANNOT create or update RFP.
     */
    public function test_finance_can_view_rfp_and_download_invoice_but_cannot_create_or_modify(): void
    {
        $rfp = TravelRfp::create([
            'rfp_number' => 'RFP-FINANCE-VIEW',
            'rfp_date' => now()->toDateString(),
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-FIN-01',
            'total_dpp' => 1677000.00,
            'vat_rate' => 0.011,
            'vat_amount' => 18447.00,
            'total_expenses' => 1695447.00,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        // Finance cannot access GA HO index, but accesses dedicated Finance monitoring
        $indexResp = $this->actingAs($this->financeUser)->get(route('travel.rfps.index'));
        $indexResp->assertStatus(403);

        $finMonitoringResp = $this->actingAs($this->financeUser)->get(route('travel.finance.rfps.index'));
        $finMonitoringResp->assertStatus(200);

        $showResp = $this->actingAs($this->financeUser)->get(route('travel.finance.rfps.show', $rfp));
        $showResp->assertStatus(200);
        $showResp->assertSee('RFP-FINANCE-VIEW');

        // Finance CANNOT access create page
        $createResp = $this->actingAs($this->financeUser)->get(route('travel.rfps.create'));
        $createResp->assertStatus(403);

        // Finance CANNOT store RFP
        $storeResp = $this->actingAs($this->financeUser)->post(route('travel.rfps.store'), [
            'rfp_number' => 'RFP-FINANCE-ILLEGAL',
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-001',
            'travel_order_ids' => [$this->order1->id],
        ]);
        $storeResp->assertStatus(403);
    }

    /**
     * Test 4: HRD without explicit RFP permission is strictly denied access and does not see RFP in sidebar.
     */
    public function test_hrd_without_permission_is_strictly_denied_access_to_rfp(): void
    {
        $rfp = TravelRfp::create([
            'rfp_number' => 'RFP-HRD-DENIED',
            'rfp_date' => now()->toDateString(),
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-HRD-01',
            'total_dpp' => 1677000.00,
            'vat_rate' => 0.011,
            'vat_amount' => 18447.00,
            'total_expenses' => 1695447.00,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        // HRD cannot view index
        $indexResp = $this->actingAs($this->hrdUser)->get(route('travel.rfps.index'));
        $indexResp->assertStatus(403);

        // HRD cannot view show
        $showResp = $this->actingAs($this->hrdUser)->get(route('travel.rfps.show', $rfp));
        $showResp->assertStatus(403);

        // HRD cannot create
        $createResp = $this->actingAs($this->hrdUser)->get(route('travel.rfps.create'));
        $createResp->assertStatus(403);

        // HRD cannot store
        $storeResp = $this->actingAs($this->hrdUser)->post(route('travel.rfps.store'), [
            'rfp_number' => 'RFP-HRD-ILLEGAL',
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-001',
            'travel_order_ids' => [$this->order1->id],
        ]);
        $storeResp->assertStatus(403);

        // When HRD views dashboard or orders, sidebar menu must NOT contain RFP & Invoice link
        $ordersResp = $this->actingAs($this->hrdUser)->get(route('travel.orders.index'));
        $ordersResp->assertStatus(200);
        $ordersResp->assertDontSee(route('travel.rfps.index'));
    }

    /**
     * Test 5: HR/GA Site is strictly denied access to RFP.
     */
    public function test_hr_ga_site_is_denied_access_to_rfp(): void
    {
        $responseIndex = $this->actingAs($this->siteUser)->get(route('travel.rfps.index'));
        $responseIndex->assertStatus(403);

        $responseCreate = $this->actingAs($this->siteUser)->get(route('travel.rfps.create'));
        $responseCreate->assertStatus(403);

        $responseStore = $this->actingAs($this->siteUser)->post(route('travel.rfps.store'), [
            'rfp_number' => 'RFP-SITE-ILLEGAL',
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-001',
            'travel_order_ids' => [$this->order1->id],
        ]);
        $responseStore->assertStatus(403);
    }

    /**
     * Test 6: Regular Employee is strictly denied access to RFP.
     */
    public function test_regular_employee_is_denied_access_to_rfp(): void
    {
        $responseIndex = $this->actingAs($this->employeeUser)->get(route('travel.rfps.index'));
        $responseIndex->assertStatus(403);

        $responseCreate = $this->actingAs($this->employeeUser)->get(route('travel.rfps.create'));
        $responseCreate->assertStatus(403);

        $responseStore = $this->actingAs($this->employeeUser)->post(route('travel.rfps.store'), [
            'rfp_number' => 'RFP-EMP-ILLEGAL',
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-001',
            'travel_order_ids' => [$this->order1->id],
        ]);
        $responseStore->assertStatus(403);
    }

    /**
     * Test 7: Super Admin / Admin does NOT automatically have operational access to RFP and is forbidden (403).
     */
    public function test_admin_cannot_access_rfp_operations(): void
    {
        $indexResp = $this->actingAs($this->adminUser)->get(route('travel.rfps.index'));
        $indexResp->assertStatus(403);

        $createResp = $this->actingAs($this->adminUser)->get(route('travel.rfps.create'));
        $createResp->assertStatus(403);
    }

    /**
     * Test 8: Sidebar navigation strictly role-based:
     * - Admin does NOT see Travel Management section.
     * - GA HO sees only RFP & Invoice (does NOT see Travel Orders or Finance Monitoring).
     * - Finance sees only Monitoring RFP & Invoice (does NOT see GA HO RFP or Travel Orders).
     * - HRD sees Travel Orders (does NOT see RFP & Invoice or Finance Monitoring).
     */
    public function test_sidebar_navigation_visibility_by_permission(): void
    {
        // 1. Admin does NOT see Travel Management menu in sidebar
        $adminResp = $this->actingAs($this->adminUser)->get(route('dashboard'));
        $adminResp->assertStatus(200);
        $adminResp->assertDontSee('id="travelManagementSection"', false);
        $adminResp->assertDontSee(route('travel.rfps.index'));
        $adminResp->assertDontSee(route('travel.finance.rfps.index'));
        $adminResp->assertDontSee(route('travel.orders.index'));

        // 2. GA HO sees RFP & Invoice, does NOT see Travel Orders or Finance Monitoring
        $gaResp = $this->actingAs($this->gaHoUser)->get(route('travel.rfps.index'));
        $gaResp->assertStatus(200);
        $gaResp->assertSee(route('travel.rfps.index'));
        $gaResp->assertDontSee(route('travel.finance.rfps.index'));
        $gaResp->assertDontSee(route('travel.orders.index'));

        // 3. Finance sees Monitoring RFP & Invoice, does NOT see GA HO RFP or Travel Orders
        $finResp = $this->actingAs($this->financeUser)->get(route('travel.finance.rfps.index'));
        $finResp->assertStatus(200);
        $finResp->assertSee(route('travel.finance.rfps.index'));
        $finResp->assertDontSee(route('travel.rfps.index'));
        $finResp->assertDontSee(route('travel.orders.index'));

        // 4. HRD sees Travel Orders, does NOT see RFP & Invoice or Finance Monitoring
        $hrdResp = $this->actingAs($this->hrdUser)->get(route('travel.orders.index'));
        $hrdResp->assertStatus(200);
        $hrdResp->assertSee(route('travel.orders.index'));
        $hrdResp->assertDontSee(route('travel.rfps.index'));
        $hrdResp->assertDontSee(route('travel.finance.rfps.index'));

        // 5. Regular Employee does NOT see RFP & Invoice or Travel Orders
        $empResp = $this->actingAs($this->employeeUser)->get(route('dashboard'));
        $empResp->assertStatus(200);
        $empResp->assertDontSee(route('travel.rfps.index'));
        $empResp->assertDontSee(route('travel.finance.rfps.index'));
        $empResp->assertDontSee(route('travel.orders.index'));
    }

    /**
     * Test 8b: Travel Order Register is strictly restricted to HRD and denied (403) to GA HO and Finance.
     */
    public function test_travel_order_register_is_strictly_restricted_to_hrd_and_denied_to_ga_ho_and_finance(): void
    {
        // 1. HRD can access Travel Order Register and Detail
        $this->actingAs($this->hrdUser)->get(route('travel.orders.index'))->assertStatus(200);
        $this->actingAs($this->hrdUser)->get(route('travel.orders.show', $this->order1))->assertStatus(200);

        // 2. GA HO gets 403 on Travel Order Register and Detail
        $this->actingAs($this->gaHoUser)->get(route('travel.orders.index'))->assertStatus(403);
        $this->actingAs($this->gaHoUser)->get(route('travel.orders.show', $this->order1))->assertStatus(403);

        // 3. Finance gets 403 on Travel Order Register and Detail
        $this->actingAs($this->financeUser)->get(route('travel.orders.index'))->assertStatus(403);
        $this->actingAs($this->financeUser)->get(route('travel.orders.show', $this->order1))->assertStatus(403);

        // 4. GA HO can STILL view and select eligible Travel Orders on the Add RFP page
        $createResp = $this->actingAs($this->gaHoUser)->get(route('travel.rfps.create'));
        $createResp->assertStatus(200);
        $createResp->assertSee('ORD-202611-0001');
        $createResp->assertSee('ORD-202611-0002');
    }

    /**
     * Test 9: RFP cannot combine Travel Orders from different vendors.
     */
    public function test_rfp_cannot_combine_travel_orders_from_different_vendors(): void
    {
        $payload = [
            'rfp_number' => 'RFP-GA-INVALID-VENDOR',
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-001',
            'travel_order_ids' => [$this->order1->id, $this->orderFromOtherVendor->id],
        ];

        $response = $this->actingAs($this->gaHoUser)->post(route('travel.rfps.store'), $payload);

        $response->assertSessionHasErrors('travel_order_ids');
        $this->assertDatabaseMissing('travel_rfps', [
            'rfp_number' => 'RFP-GA-INVALID-VENDOR',
        ]);
    }

    /**
     * Test 10: Travel Order cannot be added to two active RFPs.
     */
    public function test_travel_order_cannot_be_added_to_two_active_rfps(): void
    {
        $payload1 = [
            'rfp_number' => 'RFP-FIRST',
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-001',
            'travel_order_ids' => [$this->order1->id],
        ];
        $this->actingAs($this->gaHoUser)->post(route('travel.rfps.store'), $payload1);

        $this->order1->refresh();
        $this->assertNotNull($this->order1->travel_rfp_id);

        $payload2 = [
            'rfp_number' => 'RFP-SECOND',
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-002',
            'travel_order_ids' => [$this->order1->id, $this->order2->id],
        ];
        $response = $this->actingAs($this->gaHoUser)->post(route('travel.rfps.store'), $payload2);

        $response->assertSessionHasErrors('travel_order_ids');
        $this->assertDatabaseMissing('travel_rfps', [
            'rfp_number' => 'RFP-SECOND',
        ]);
    }

    /**
     * Test 11: Changing tax config later does not alter existing RFP values or snapshots.
     */
    public function test_changing_tax_config_later_does_not_alter_existing_rfp_values(): void
    {
        config(['travel.vat.rate' => 0.011]);

        $payload = [
            'rfp_number' => 'RFP-IMMUTABLE-TAX',
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-TAX-01',
            'travel_order_ids' => [$this->order1->id],
        ];

        $this->actingAs($this->gaHoUser)->post(route('travel.rfps.store'), $payload);

        $rfp = TravelRfp::where('rfp_number', 'RFP-IMMUTABLE-TAX')->first();
        $this->assertNotNull($rfp);
        $this->assertEquals(0.011, (float) $rfp->vat_rate);
        $this->assertEquals(18447.00, (float) $rfp->vat_amount);

        // Change config to 12%
        config(['travel.vat.rate' => 0.12]);

        $rfp->refresh();
        $this->assertEquals(0.011, (float) $rfp->vat_rate);
        $this->assertEquals(18447.00, (float) $rfp->vat_amount);
        $this->assertEquals(1695447.00, (float) $rfp->total_expenses);
    }

    /**
     * Test 12: Invoice upload lifecycle and authorization protection.
     */
    public function test_invoice_upload_lifecycle_and_authorization(): void
    {
        $payload = [
            'rfp_number' => 'RFP-NO-INVOICE',
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-PENDING-FILE',
            'travel_order_ids' => [$this->order1->id],
        ];

        $this->actingAs($this->gaHoUser)->post(route('travel.rfps.store'), $payload);

        $rfp = TravelRfp::where('rfp_number', 'RFP-NO-INVOICE')->first();
        $this->assertNotNull($rfp);
        $this->assertNull($rfp->invoice_file_path);

        $fakeFile = UploadedFile::fake()->create('vendor_invoice_official.pdf', 500, 'application/pdf');

        $uploadResponse = $this->actingAs($this->gaHoUser)->post(route('travel.rfps.invoice.upload', $rfp), [
            'invoice_file' => $fakeFile,
            'invoice_number' => 'INV-UPDATED-FILE',
        ]);

        $uploadResponse->assertRedirect();
        $rfp->refresh();
        $this->assertNotNull($rfp->invoice_file_path);
        Storage::disk('local')->assertExists($rfp->invoice_file_path);

        // Authorized: GA HO & Finance can download
        $downloadGa = $this->actingAs($this->gaHoUser)->get(route('travel.rfps.invoice.download', $rfp));
        $downloadGa->assertStatus(200);

        $downloadFin = $this->actingAs($this->financeUser)->get(route('travel.rfps.invoice.download', $rfp));
        $downloadFin->assertStatus(200);

        // Unauthorized: HRD, Site, Employee get 403
        $this->actingAs($this->hrdUser)->get(route('travel.rfps.invoice.download', $rfp))->assertStatus(403);
        $this->actingAs($this->siteUser)->get(route('travel.rfps.invoice.download', $rfp))->assertStatus(403);
        $this->actingAs($this->employeeUser)->get(route('travel.rfps.invoice.download', $rfp))->assertStatus(403);
    }

    /**
     * Test 13: Existing permissions for HRD, Finance, and HR/GA Site are preserved.
     */
    public function test_existing_permissions_for_all_roles_are_preserved(): void
    {
        // HRD retains full operational travel and HR permissions
        $this->assertTrue($this->hrdUser->can('travel.manage'));
        $this->assertTrue($this->hrdUser->can('travel.view-queue'));
        $this->assertTrue($this->hrdUser->can('travel.final-booking'));
        $this->assertTrue($this->hrdUser->can('travel.verify-ticket'));
        $this->assertTrue($this->hrdUser->can('spd.view-any'));
        $this->assertTrue($this->hrdUser->can('leave.view-any'));

        // Finance retains financial approval permissions
        $this->assertTrue($this->financeUser->can('ca.approve'));
        $this->assertTrue($this->financeUser->can('rfp.approve'));
        $this->assertTrue($this->financeUser->can('report.view'));
        $this->assertTrue($this->financeUser->can('report.export'));

        // HR/GA Site retains site request permissions
        $this->assertTrue($this->siteUser->can('travel.site-request'));
        $this->assertTrue($this->siteUser->can('travel.view-queue'));
    }

    /**
     * Test 14: GA HO can edit DPP amounts per Travel Order, saving actual invoice DPP to travel_rfp_orders
     * while preserving original travel_orders.amount and recalculating Total DPP, VAT, and Total Expenses.
     */
    public function test_ga_ho_can_edit_dpp_amounts_and_preserve_original_travel_order_amount(): void
    {
        config(['travel.vat.rate' => 0.011]);

        // 1. Check create form displays default DPP from travel_orders.amount and all 10 redesigned columns
        $createResp = $this->actingAs($this->gaHoUser)->get(route('travel.rfps.create'));
        $createResp->assertStatus(200);
        $createResp->assertSee('No. Travel Order');
        $createResp->assertSee('Booking Code');
        $createResp->assertSee('Passenger');
        $createResp->assertSee('Rute');
        $createResp->assertSee('Provider / Layanan');
        $createResp->assertSee('Type Layanan');
        $createResp->assertSee('Cost Center');
        $createResp->assertSee('Order Price');
        $createResp->assertSee('DPP');
        $createResp->assertSee('overflow-x: auto', false);
        $createResp->assertSee('BKG-202611-0010-FLT');
        $createResp->assertSee('Rp 1.677.000');
        $createResp->assertSee('Rp 995.000');
        $createResp->assertSee('value="1677000"', false);
        $createResp->assertSee('value="995000"', false);

        // 2. Submit RFP with edited DPP amounts (e.g. 1.750.000 and 2.250.000 -> Total DPP 4.000.000)
        $payload = [
            'rfp_number' => 'RFP-GA-EDITABLE-DPP',
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-CUSTOM-DPP-01',
            'travel_order_ids' => [$this->order1->id, $this->order2->id],
            'dpp_amounts' => [
                $this->order1->id => 1750000,
                $this->order2->id => 2250000,
            ],
        ];

        $storeResp = $this->actingAs($this->gaHoUser)->post(route('travel.rfps.store'), $payload);
        $storeResp->assertRedirect();

        $rfp = TravelRfp::where('rfp_number', 'RFP-GA-EDITABLE-DPP')->first();
        $this->assertNotNull($rfp);

        // 3. Verify travel_rfp_orders stores the edited actual DPP amounts
        $this->assertDatabaseHas('travel_rfp_orders', [
            'travel_rfp_id' => $rfp->id,
            'travel_order_id' => $this->order1->id,
            'dpp_amount' => 1750000.00,
        ]);
        $this->assertDatabaseHas('travel_rfp_orders', [
            'travel_rfp_id' => $rfp->id,
            'travel_order_id' => $this->order2->id,
            'dpp_amount' => 2250000.00,
        ]);

        // 4. Verify travel_orders.amount is NOT altered (remains original 1.677.000 and 995.000)
        $this->order1->refresh();
        $this->order2->refresh();
        $this->assertEquals(1677000.00, (float) $this->order1->amount);
        $this->assertEquals(995000.00, (float) $this->order2->amount);

        // 5. Verify Total DPP, VAT, and Total Expenses use the edited invoice DPP
        // Total DPP = 1.750.000 + 2.250.000 = 4.000.000
        // VAT (1.1%) = 44.000
        // Total Expenses = 4.044.000
        $this->assertEquals(4000000.00, (float) $rfp->total_dpp);
        $this->assertEquals(44000.00, (float) $rfp->vat_amount);
        $this->assertEquals(4044000.00, (float) $rfp->total_expenses);

        // 6. Verify RFP Detail page displays the actual invoice DPP and recalculated totals
        $showResp = $this->actingAs($this->gaHoUser)->get(route('travel.rfps.show', $rfp));
        $showResp->assertStatus(200);
        $showResp->assertSee('Rp 1.750.000');
        $showResp->assertSee('Rp 2.250.000');
        $showResp->assertSee('Rp 4.000.000');
        $showResp->assertSee('Rp 44.000');
        $showResp->assertSee('Rp 4.044.000');
    }

    /**
     * Test 15: Negative DPP amount is rejected by backend validation.
     */
    public function test_negative_dpp_amount_is_rejected_by_backend_validation(): void
    {
        $payload = [
            'rfp_number' => 'RFP-NEGATIVE-DPP',
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-NEG-01',
            'travel_order_ids' => [$this->order1->id],
            'dpp_amounts' => [
                $this->order1->id => -150000,
            ],
        ];

        $response = $this->actingAs($this->gaHoUser)->post(route('travel.rfps.store'), $payload);
        $response->assertSessionHasErrors();
        $this->assertDatabaseMissing('travel_rfps', [
            'rfp_number' => 'RFP-NEGATIVE-DPP',
        ]);
    }

    /**
     * Test 16: Project/Cost Center display avoids duplicate project name, and Provider display falls back to '-'.
     */
    public function test_project_cost_center_and_provider_display_rules(): void
    {
        // Case A: Project cost_center already contains project short name & code in parentheses
        $projectTarahan = Project::create([
            'name' => 'MK Storage Tank Tarahan',
            'location' => 'Lampung',
            'cost_center' => 'MK Tarahan (24-3-3-B-001)',
        ]);

        $this->travelRequest->update(['project_id' => $projectTarahan->id]);
        $this->order1->update(['cost_center' => 'MK Tarahan (24-3-3-B-001)']);
        $this->order1->refresh();

        $this->assertEquals('MK Tarahan (24-3-3-B-001)', $this->order1->project_cost_center_display);
        $this->assertEquals('FLIGHT', $this->order1->type_order_display);
        $this->assertEquals('Garuda Indonesia GA-580 CGK-BPN', $this->order1->provider_display);
        $this->assertEquals('BKG-202611-0010-FLT', $this->order1->booking_code_display);

        // Case B: Empty provider name falls back to '-'
        $this->order1->service_name = '';
        $this->order1->bookingService->service_name = '';
        $this->assertEquals('-', $this->order1->provider_display);
    }

    /**
     * Test 17: Invoice upload size validation (5 MB accepted, 10 MB accepted, > 10 MB rejected with clear warning).
     */
    public function test_invoice_upload_size_limits_and_client_warning_ui(): void
    {
        // 1. Verify UI contains client-side file size warning & valid file info containers
        $createResp = $this->actingAs($this->gaHoUser)->get(route('travel.rfps.create'));
        $createResp->assertStatus(200);
        $createResp->assertSee('id="invoiceFileWarning"', false);
        $createResp->assertSee('Ukuran file melebihi batas maksimal 10 MB. Silakan kompres file atau pilih file lain.');
        $createResp->assertSee('id="invoiceFileInfo"', false);
        $createResp->assertSee('id="invoiceFileName"', false);
        $createResp->assertSee('id="invoiceFileSize"', false);
        $createResp->assertSee('MAX_INVOICE_SIZE_BYTES = 10 * 1024 * 1024', false);

        // 2. File > 10 MB (10500 KB) is rejected by backend with exact message
        $oversizedFile = UploadedFile::fake()->create('invoice_huge.pdf', 10500, 'application/pdf');
        $overResp = $this->actingAs($this->gaHoUser)->post(route('travel.rfps.store'), [
            'rfp_number' => 'RFP-OVERSIZED-11MB',
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-HUGE-01',
            'travel_order_ids' => [$this->order1->id],
            'invoice_file' => $oversizedFile,
        ]);
        $overResp->assertSessionHasErrors([
            'invoice_file' => 'Ukuran file melebihi batas maksimal 10 MB. Silakan kompres file atau pilih file lain.',
        ]);
        $this->assertDatabaseMissing('travel_rfps', ['rfp_number' => 'RFP-OVERSIZED-11MB']);

        // 3. File 5 MB (5120 KB) is accepted
        $file5Mb = UploadedFile::fake()->create('invoice_5mb.pdf', 5120, 'application/pdf');
        $resp5Mb = $this->actingAs($this->gaHoUser)->post(route('travel.rfps.store'), [
            'rfp_number' => 'RFP-VALID-5MB',
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-5MB-01',
            'travel_order_ids' => [$this->order1->id],
            'invoice_file' => $file5Mb,
        ]);
        $resp5Mb->assertRedirect();
        $this->assertDatabaseHas('travel_rfps', [
            'rfp_number' => 'RFP-VALID-5MB',
            'invoice_file_name' => 'invoice_5mb.pdf',
        ]);

        // 4. File 10 MB (10240 KB) is accepted at boundary
        $file10Mb = UploadedFile::fake()->create('invoice_10mb.pdf', 10240, 'application/pdf');
        $resp10Mb = $this->actingAs($this->gaHoUser)->post(route('travel.rfps.store'), [
            'rfp_number' => 'RFP-VALID-10MB',
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-10MB-01',
            'travel_order_ids' => [$this->order2->id],
            'invoice_file' => $file10Mb,
        ]);
        $resp10Mb->assertRedirect();
        $this->assertDatabaseHas('travel_rfps', [
            'rfp_number' => 'RFP-VALID-10MB',
            'invoice_file_name' => 'invoice_10mb.pdf',
        ]);
    }

    /**
     * Test 18: RFP List displays all 13 separated columns, TERLAMPIR / TIDAK TERLAMPIR badges,
     * separated Vendor Name & Code, and horizontal scroll.
     */
    public function test_rfp_list_displays_13_separated_columns_and_upload_invoice_indicators(): void
    {
        // Create RFP 1 without file (TIDAK TERLAMPIR)
        $this->actingAs($this->gaHoUser)->post(route('travel.rfps.store'), [
            'rfp_number' => 'RFP-LIST-NO-FILE',
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-NO-FILE-01',
            'travel_order_ids' => [$this->order1->id],
        ]);

        // Create RFP 2 with file (TERLAMPIR)
        $file = UploadedFile::fake()->create('invoice_attached.pdf', 200, 'application/pdf');
        $this->actingAs($this->gaHoUser)->post(route('travel.rfps.store'), [
            'rfp_number' => 'RFP-LIST-WITH-FILE',
            'vendor_id' => $this->vendorB->id,
            'invoice_number' => 'INV-WITH-FILE-02',
            'travel_order_ids' => [$this->orderFromOtherVendor->id],
            'invoice_file' => $file,
        ]);

        $resp = $this->actingAs($this->gaHoUser)->get(route('travel.rfps.index'));
        $resp->assertStatus(200);

        // Verify 13 column headers
        $resp->assertSee('No. RFP');
        $resp->assertSee('RFP Date');
        $resp->assertSee('Invoice Number');
        $resp->assertSee('Upload Invoice');
        $resp->assertSee('Rekanan Vendor');
        $resp->assertSee('Kode Vendor');
        $resp->assertSee('Jumlah Order');
        $resp->assertSee('Total DPP');
        $resp->assertSee('VAT / PPN');
        $resp->assertSee('Total Expenses');
        $resp->assertSee('Status');
        $resp->assertSee('Aksi');
        $resp->assertSee('overflow-x: auto', false);

        // Verify data rows & indicators
        $resp->assertSee('RFP-LIST-NO-FILE');
        $resp->assertSee('RFP-LIST-WITH-FILE');
        $resp->assertSee('TIDAK TERLAMPIR');
        $resp->assertSee('TERLAMPIR');
        $resp->assertSee('PT Antavaya Tour & Travel');
        $resp->assertSee('VEND-ANTAVAYA');
        $resp->assertSee('PT Panorama JTB Tours');
        $resp->assertSee('VEND-PANORAMA');
    }

    /**
     * Test 19: RFP List dynamic server-side pagination (5, 10, 25, 50, 100) and filter preservation.
     */
    public function test_rfp_list_dynamic_server_side_pagination_and_filter_preservation(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            TravelRfp::create([
                'rfp_number' => 'RFP-PAGE-' . str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                'rfp_date' => now()->toDateString(),
                'vendor_id' => $this->vendorA->id,
                'invoice_number' => 'INV-PAGE-' . $i,
                'total_dpp' => 1000000.00,
                'vat_rate' => 0.011,
                'vat_amount' => 11000.00,
                'total_expenses' => 1011000.00,
                'status' => 'unpaid',
                'created_by' => $this->gaHoUser->id,
            ]);
        }

        // 1. Default pagination is 10 per page
        $defaultResp = $this->actingAs($this->gaHoUser)->get(route('travel.rfps.index'));
        $defaultResp->assertStatus(200);
        $defaultResp->assertSee('Showing 1–10 of 12 records');
        $defaultResp->assertSee('card-footer', false);
        $defaultResp->assertSee('id="per_page_select"', false);
        $defaultResp->assertSee('value="5"', false);
        $defaultResp->assertSee('value="10"', false);
        $defaultResp->assertSee('value="25"', false);
        $defaultResp->assertSee('value="50"', false);
        $defaultResp->assertSee('value="100"', false);
        $defaultResp->assertSee('Show');
        $defaultResp->assertSee('entries');
        $defaultResp->assertSee('Previous');
        $defaultResp->assertSee('Next');

        // per_page selector is located in footer, not in card-header
        $content = $defaultResp->getContent();
        $tablePos = strpos($content, '<table');
        $perPagePos = strpos($content, 'id="per_page_select"');
        $this->assertGreaterThan($tablePos, $perPagePos, 'per_page_select should be below table in card-footer');

        // 2. per_page = 5 shows 5 records
        $page5Resp = $this->actingAs($this->gaHoUser)->get(route('travel.rfps.index', [
            'per_page' => 5,
            'status' => 'unpaid',
        ]));
        $page5Resp->assertStatus(200);
        $page5Resp->assertSee('Showing 1–5 of 12 records');
        $page5Resp->assertSee('per_page=5', false);
        $page5Resp->assertSee('status=unpaid', false);

        // 3. per_page = 25 shows all 12 records
        $page25Resp = $this->actingAs($this->gaHoUser)->get(route('travel.rfps.index', ['per_page' => 25]));
        $page25Resp->assertStatus(200);
        $page25Resp->assertSee('Showing 1–12 of 12 records');

        // 4. Invalid per_page = 999 falls back safely to 10
        $invalidResp = $this->actingAs($this->gaHoUser)->get(route('travel.rfps.index', ['per_page' => 999]));
        $invalidResp->assertStatus(200);
        $invalidResp->assertSee('Showing 1–10 of 12 records');

        // 5. Out of bounds page redirects to lastPage
        $oobResp = $this->actingAs($this->gaHoUser)->get(route('travel.rfps.index', ['page' => 99, 'per_page' => 10]));
        $oobResp->assertRedirect(route('travel.rfps.index', ['page' => 2, 'per_page' => 10]));
    }

    /**
     * Test 20: Travel Order Register displays effective status (UNPAID / PAID) when attached to RFP
     * while strictly preserving underlying operational travel_orders.status in database.
     */
    public function test_travel_order_register_displays_effective_status_and_preserves_operational_status(): void
    {
        // 1. Before RFP: order1 has status 'draft', Register shows 'DRAFT' and Detail shows 'DRAFT'
        $this->assertEquals('draft', $this->order1->status);
        $this->assertEquals('DRAFT', $this->order1->effective_status);
        $detailBeforeRfp = $this->actingAs($this->hrdUser)->get(route('travel.orders.show', $this->order1));
        $detailBeforeRfp->assertStatus(200);
        $detailBeforeRfp->assertSee('DRAFT');

        // 2. GA HO creates RFP with order1
        $this->actingAs($this->gaHoUser)->post(route('travel.rfps.store'), [
            'rfp_number' => 'RFP-STATUS-SYNC-01',
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-SYNC-01',
            'travel_order_ids' => [$this->order1->id],
        ]);

        $this->order1->refresh();
        // Operational status in DB MUST remain 'draft'
        $this->assertEquals('draft', $this->order1->status);
        // Effective status MUST be 'UNPAID'
        $this->assertEquals('UNPAID', $this->order1->effective_status);

        // Verify Travel Order Register UI (viewed by HRD) shows UNPAID, and does NOT show RFP/Invoice number on main table
        $regRespUnpaid = $this->actingAs($this->hrdUser)->get(route('travel.orders.index', ['search' => 'ORD-202611-0001']));
        $regRespUnpaid->assertStatus(200);
        $regRespUnpaid->assertSee('ORD-202611-0001');
        $regRespUnpaid->assertSee('UNPAID');
        $regRespUnpaid->assertDontSee('RFP-STATUS-SYNC-01');
        $regRespUnpaid->assertDontSee('INV-SYNC-01');

        // Detail page of Travel Order consistently shows Effective Status (UNPAID) and RFP/Invoice info, without confusing 'Status Order Asli'
        $detailResp = $this->actingAs($this->hrdUser)->get(route('travel.orders.show', $this->order1));
        $detailResp->assertStatus(200);
        $detailResp->assertSee('UNPAID');
        $detailResp->assertDontSee('Status Order Asli');
        $detailResp->assertDontSee('Status Operasional Asli');
        $detailResp->assertSee('RFP-STATUS-SYNC-01');
        $detailResp->assertSee('INV-SYNC-01');

        // 3. When RFP is marked as PAID, Travel Order Register and Detail both show PAID while DB status remains 'draft'
        $rfp = TravelRfp::where('rfp_number', 'RFP-STATUS-SYNC-01')->first();
        $rfp->update(['status' => 'paid']);

        $this->order1->refresh();
        $this->assertEquals('draft', $this->order1->status);
        $this->assertEquals('PAID', $this->order1->effective_status);

        $regRespPaid = $this->actingAs($this->hrdUser)->get(route('travel.orders.index', ['search' => 'ORD-202611-0001']));
        $regRespPaid->assertStatus(200);
        $regRespPaid->assertSee('PAID');

        $detailRespPaid = $this->actingAs($this->hrdUser)->get(route('travel.orders.show', $this->order1));
        $detailRespPaid->assertStatus(200);
        $detailRespPaid->assertSee('PAID');
        $detailRespPaid->assertDontSee('Status Order Asli');
        $detailRespPaid->assertDontSee('Status Operasional Asli');
    }
}
