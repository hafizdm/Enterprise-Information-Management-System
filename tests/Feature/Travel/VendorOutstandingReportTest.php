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
use App\Models\Travel\TravelRfp;
use App\Models\Travel\TravelRfpOrder;
use App\Models\Travel\Vendor;
use App\Models\Travel\VendorCreditLimit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class VendorOutstandingReportTest extends TestCase
{
    use RefreshDatabase;

    protected User $financeUser;
    protected User $bodUser;
    protected User $adminUser;
    protected User $gaHoUser;
    protected User $hrdUser;
    protected User $siteUser;
    protected User $employeeUser;
    protected Vendor $vendorA;
    protected Vendor $vendorB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $division = Division::create(['name' => 'Finance & Accounting', 'code' => 'FA', 'is_active' => true]);
        $position = Position::create(['name' => 'Finance Officer', 'code' => 'FA-01', 'division_id' => $division->id, 'is_active' => true]);

        $finEmployee = Employee::create([
            'user_id' => null,
            'full_name' => 'Dewi Finance',
            'nik' => 'FIN2026201',
            'email' => 'dewi.finance@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'Female',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'employee_status' => 'Permanent',
        ]);

        $this->financeUser = User::create([
            'employee_id' => $finEmployee->id,
            'username' => 'finance.vor',
            'email' => 'dewi.finance@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->financeUser->assignRole('Finance');

        $this->bodUser = User::create([
            'username' => 'bod.vor',
            'email' => 'bod.vor@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->bodUser->assignRole('Board of Director');

        $this->adminUser = User::create([
            'username' => 'admin.vor',
            'email' => 'admin.vor@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->adminUser->assignRole('System Administrator');

        $this->gaHoUser = User::create([
            'username' => 'gaho.vor',
            'email' => 'gaho.vor@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->gaHoUser->assignRole('GA HO');

        $this->hrdUser = User::create([
            'username' => 'hrd.vor',
            'email' => 'hrd.vor@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->hrdUser->assignRole('HRD');

        $this->siteUser = User::create([
            'username' => 'site.vor',
            'email' => 'site.vor@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->siteUser->assignRole('HR/GA Site');

        $this->employeeUser = User::create([
            'username' => 'employee.vor',
            'email' => 'emp.vor@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->employeeUser->assignRole('Employee');

        $this->vendorA = Vendor::create([
            'name' => 'PT Antavaya Corporate Travel',
            'code' => 'VND-ANTAVAYA',
            'bank_name' => 'Bank Mandiri',
            'bank_account_number' => '1234567890',
            'bank_account_holder' => 'PT Antavaya Corporate Travel',
            'is_active' => true,
        ]);

        $this->vendorB = Vendor::create([
            'name' => 'PT Panorama JTB Tours',
            'code' => 'VND-PANORAMA',
            'bank_name' => 'BCA',
            'bank_account_number' => '9876543210',
            'bank_account_holder' => 'PT Panorama JTB Tours',
            'is_active' => true,
        ]);
    }

    /**
     * 1. Authorization: Finance and Finance + BOD are ALLOWED (200),
     * while BOD-only, System Administrator, GA HO, HRD, Site, and Employee are FORBIDDEN (403).
     */
    public function test_authorization_finance_and_finance_bod_allowed_others_denied(): void
    {
        $url = route('travel.finance.outstanding-report.index');

        // Pure Finance -> 200
        $this->actingAs($this->financeUser)
            ->get($url)
            ->assertStatus(200);

        // Multi-role Finance + BOD -> 200
        $financeBodUser = User::create([
            'username' => 'fin.bod.vor',
            'email' => 'fin.bod.vor@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $financeBodUser->assignRole(['Employee', 'Employee Approval', 'Finance', 'Board of Director']);

        $this->actingAs($financeBodUser)
            ->get($url)
            ->assertStatus(200);

        // BOD-only -> 403
        $this->actingAs($this->bodUser)
            ->get($url)
            ->assertStatus(403);

        // System Administrator without permission -> 403
        $this->actingAs($this->adminUser)
            ->get($url)
            ->assertStatus(403);

        // GA HO -> 403
        $this->actingAs($this->gaHoUser)
            ->get($url)
            ->assertStatus(403);

        // HRD -> 403
        $this->actingAs($this->hrdUser)
            ->get($url)
            ->assertStatus(403);

        // Site -> 403
        $this->actingAs($this->siteUser)
            ->get($url)
            ->assertStatus(403);

        // Employee -> 403
        $this->actingAs($this->employeeUser)
            ->get($url)
            ->assertStatus(403);
    }

    /**
     * 2. System Administrator with explicit legitimate permission is ALLOWED.
     */
    public function test_system_administrator_with_explicit_permission_allowed(): void
    {
        $url = route('travel.finance.outstanding-report.index');

        $this->adminUser->givePermissionTo('travel.vendor-outstanding-report-view');

        $this->actingAs($this->adminUser)
            ->get($url)
            ->assertStatus(200);
    }

    /**
     * 3. Summary strictly calculates only UNPAID RFPs.
     * PAID and CANCELLED RFPs must NOT enter outstanding amount or count.
     * Total Expenses, DPP, and VAT are calculated separately.
     */
    public function test_summary_strictly_calculates_only_unpaid_rfps(): void
    {
        // 1. Unpaid RFP (Outstanding)
        TravelRfp::create([
            'rfp_number' => 'RFP-VOR-UNPAID-001',
            'rfp_date' => Carbon::today()->toDateString(),
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-VOR-001',
            'total_dpp' => 10000000.00,
            'vat_rate' => 0.1100,
            'vat_amount' => 1100000.00,
            'total_expenses' => 11100000.00,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        // 2. Paid RFP (Must NOT be counted)
        TravelRfp::create([
            'rfp_number' => 'RFP-VOR-PAID-002',
            'rfp_date' => Carbon::today()->subDays(10)->toDateString(),
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-VOR-002',
            'total_dpp' => 5000000.00,
            'vat_rate' => 0.1100,
            'vat_amount' => 550000.00,
            'total_expenses' => 5550000.00,
            'status' => 'paid',
            'paid_at' => Carbon::now(),
            'paid_by' => $this->financeUser->id,
            'created_by' => $this->gaHoUser->id,
        ]);

        // 3. Cancelled RFP (Must NOT be counted)
        TravelRfp::create([
            'rfp_number' => 'RFP-VOR-CANCEL-003',
            'rfp_date' => Carbon::today()->subDays(5)->toDateString(),
            'vendor_id' => $this->vendorB->id,
            'invoice_number' => 'INV-VOR-003',
            'total_dpp' => 3000000.00,
            'vat_rate' => 0.1100,
            'vat_amount' => 330000.00,
            'total_expenses' => 3330000.00,
            'status' => 'cancelled',
            'created_by' => $this->gaHoUser->id,
        ]);

        $response = $this->actingAs($this->financeUser)
            ->get(route('travel.finance.outstanding-report.index'));

        $response->assertStatus(200);

        $summary = $response->viewData('summary');
        $rfps = $response->viewData('rfps');

        // Only 1 unpaid RFP must be present
        $this->assertEquals(1, $rfps->total());
        $this->assertEquals('RFP-VOR-UNPAID-001', $rfps->first()->rfp_number);

        // Summary assertions
        $this->assertEquals(1, $summary['total_unpaid_rfp']);
        $this->assertEquals(10000000.00, $summary['total_outstanding_dpp']);
        $this->assertEquals(1100000.00, $summary['total_outstanding_vat']);
        $this->assertEquals(11100000.00, $summary['total_outstanding_amount']);
    }

    /**
     * 4. Multi-order RFP is not double-counted.
     * Even if an RFP has multiple associated Travel Orders, header aggregation must prevent duplication.
     */
    public function test_no_double_counting_with_multi_order_rfp(): void
    {
        $project = Project::create(['name' => 'Proyek IKN 2', 'location' => 'IKN', 'cost_center' => 'CC-IKN-2']);
        $tr = TravelRequest::create([
            'request_number' => 'TR-VOR-001',
            'request_date' => Carbon::today()->toDateString(),
            'project_id' => $project->id,
            'origin' => 'CGK',
            'destination' => 'BPN',
            'departure_date' => Carbon::today()->addDays(5)->toDateString(),
            'status' => 'approved',
            'source_type' => 'project',
            'created_by' => $this->gaHoUser->id,
        ]);

        $booking = TravelBooking::create([
            'booking_number' => 'BK-VOR-001',
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendorA->id,
            'status' => 'confirmed',
            'confirmed_by' => $this->gaHoUser->id,
            'total_cost' => 3000000,
        ]);

        $service1 = TravelBookingService::create([
            'travel_booking_id' => $booking->id,
            'service_type' => 'flight',
            'service_name' => 'Flight CGK-BPN',
            'actual_cost' => 2000000.00,
            'status' => 'ticketed',
        ]);

        $service2 = TravelBookingService::create([
            'travel_booking_id' => $booking->id,
            'service_type' => 'hotel',
            'service_name' => 'Hotel Balikpapan',
            'actual_cost' => 1000000.00,
            'status' => 'ticketed',
        ]);

        $order1 = TravelOrder::create([
            'order_number' => 'TO-VOR-001',
            'travel_booking_id' => $booking->id,
            'travel_booking_service_id' => $service1->id,
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendorA->id,
            'amount' => 2000000.00,
            'service_category' => 'flight',
            'service_type' => 'flight',
            'service_name' => 'Flight CGK-BPN',
            'status' => 'submitted_to_finance',
            'cost_center' => 'CC-IKN-2',
            'created_by' => $this->gaHoUser->id,
        ]);

        $order2 = TravelOrder::create([
            'order_number' => 'TO-VOR-002',
            'travel_booking_id' => $booking->id,
            'travel_booking_service_id' => $service2->id,
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendorA->id,
            'amount' => 1000000.00,
            'service_category' => 'hotel',
            'service_type' => 'hotel',
            'service_name' => 'Hotel Balikpapan',
            'status' => 'submitted_to_finance',
            'cost_center' => 'CC-IKN-2',
            'created_by' => $this->gaHoUser->id,
        ]);

        // Create 1 RFP encompassing both orders (Total DPP: 3,000,000, VAT: 330,000, Total Expenses: 3,330,000)
        $rfp = TravelRfp::create([
            'rfp_number' => 'RFP-VOR-MULTI-001',
            'rfp_date' => Carbon::today()->toDateString(),
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-VOR-MULTI-001',
            'total_dpp' => 3000000.00,
            'vat_rate' => 0.1100,
            'vat_amount' => 330000.00,
            'total_expenses' => 3330000.00,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        TravelRfpOrder::create([
            'travel_rfp_id' => $rfp->id,
            'travel_order_id' => $order1->id,
            'dpp_amount' => 2000000.00,
        ]);

        TravelRfpOrder::create([
            'travel_rfp_id' => $rfp->id,
            'travel_order_id' => $order2->id,
            'dpp_amount' => 1000000.00,
        ]);

        $response = $this->actingAs($this->financeUser)
            ->get(route('travel.finance.outstanding-report.index'));

        $summary = $response->viewData('summary');

        // Total outstanding MUST be 3,330,000 (NOT duplicated to 6,660,000)
        $this->assertEquals(3330000.00, $summary['total_outstanding_amount']);
        $this->assertEquals(3000000.00, $summary['total_outstanding_dpp']);
        $this->assertEquals(330000.00, $summary['total_outstanding_vat']);
        $this->assertEquals(1, $summary['total_unpaid_rfp']);
    }

    /**
     * 5. Aging bucket classification across all ranges:
     * - 0–30 hari
     * - 31–60 hari
     * - 61–90 hari
     * - > 90 hari
     */
    public function test_aging_bucket_classification_across_all_ranges(): void
    {
        $today = Carbon::today();

        // 1. Bucket 0–30 Hari (5 days old)
        TravelRfp::create([
            'rfp_number' => 'RFP-VOR-AGE-01',
            'rfp_date' => $today->copy()->subDays(5)->toDateString(),
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-VOR-AGE-01',
            'total_dpp' => 1000000.00,
            'vat_rate' => 0.1100,
            'vat_amount' => 110000.00,
            'total_expenses' => 1110000.00,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        // 2. Bucket 31–60 Hari (40 days old)
        TravelRfp::create([
            'rfp_number' => 'RFP-VOR-AGE-02',
            'rfp_date' => $today->copy()->subDays(40)->toDateString(),
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-VOR-AGE-02',
            'total_dpp' => 2000000.00,
            'vat_rate' => 0.1100,
            'vat_amount' => 220000.00,
            'total_expenses' => 2220000.00,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        // 3. Bucket 61–90 Hari (70 days old)
        TravelRfp::create([
            'rfp_number' => 'RFP-VOR-AGE-03',
            'rfp_date' => $today->copy()->subDays(70)->toDateString(),
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-VOR-AGE-03',
            'total_dpp' => 3000000.00,
            'vat_rate' => 0.1100,
            'vat_amount' => 330000.00,
            'total_expenses' => 3330000.00,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        // 4. Bucket > 90 Hari (120 days old)
        TravelRfp::create([
            'rfp_number' => 'RFP-VOR-AGE-04',
            'rfp_date' => $today->copy()->subDays(120)->toDateString(),
            'vendor_id' => $this->vendorB->id,
            'invoice_number' => 'INV-VOR-AGE-04',
            'total_dpp' => 4000000.00,
            'vat_rate' => 0.1100,
            'vat_amount' => 440000.00,
            'total_expenses' => 4440000.00,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        $response = $this->actingAs($this->financeUser)
            ->get(route('travel.finance.outstanding-report.index'));

        $summary = $response->viewData('summary');
        $breakdown = $summary['aging_breakdown'];

        // Assert counts in breakdown
        $this->assertEquals(1, $breakdown['0_30']['count']);
        $this->assertEquals(1110000.00, $breakdown['0_30']['amount']);
        $this->assertEquals('0–30 Hari', $breakdown['0_30']['label']);

        $this->assertEquals(1, $breakdown['31_60']['count']);
        $this->assertEquals(2220000.00, $breakdown['31_60']['amount']);
        $this->assertEquals('31–60 Hari', $breakdown['31_60']['label']);

        $this->assertEquals(1, $breakdown['61_90']['count']);
        $this->assertEquals(3330000.00, $breakdown['61_90']['amount']);
        $this->assertEquals('61–90 Hari', $breakdown['61_90']['label']);

        $this->assertEquals(1, $breakdown['over_90']['count']);
        $this->assertEquals(4440000.00, $breakdown['over_90']['amount']);
        $this->assertEquals('> 90 Hari', $breakdown['over_90']['label']);
    }

    /**
     * 6. Filter by Vendor works correctly.
     */
    public function test_filter_by_vendor(): void
    {
        TravelRfp::create([
            'rfp_number' => 'RFP-VOR-VNDA-01',
            'rfp_date' => Carbon::today()->toDateString(),
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-VOR-VNDA-01',
            'total_dpp' => 1000000.00,
            'vat_rate' => 0.1100,
            'vat_amount' => 110000.00,
            'total_expenses' => 1110000.00,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        TravelRfp::create([
            'rfp_number' => 'RFP-VOR-VNDB-01',
            'rfp_date' => Carbon::today()->toDateString(),
            'vendor_id' => $this->vendorB->id,
            'invoice_number' => 'INV-VOR-VNDB-01',
            'total_dpp' => 2000000.00,
            'vat_rate' => 0.1100,
            'vat_amount' => 220000.00,
            'total_expenses' => 2220000.00,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        $response = $this->actingAs($this->financeUser)->get(route('travel.finance.outstanding-report.index', [
            'vendor_id' => $this->vendorA->id,
        ]));

        $response->assertStatus(200);
        $rfps = $response->viewData('rfps');
        $summary = $response->viewData('summary');

        $this->assertEquals(1, $rfps->total());
        $this->assertEquals('RFP-VOR-VNDA-01', $rfps->first()->rfp_number);
        $this->assertEquals(1110000.00, $summary['total_outstanding_amount']);
    }

    /**
     * 7. Filter by Date Range works correctly.
     */
    public function test_filter_by_date_range(): void
    {
        TravelRfp::create([
            'rfp_number' => 'RFP-VOR-OCT-01',
            'rfp_date' => '2026-10-15',
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-VOR-OCT-01',
            'total_dpp' => 1000000.00,
            'vat_rate' => 0.1100,
            'vat_amount' => 110000.00,
            'total_expenses' => 1110000.00,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        TravelRfp::create([
            'rfp_number' => 'RFP-VOR-NOV-01',
            'rfp_date' => '2026-11-10',
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-VOR-NOV-01',
            'total_dpp' => 2000000.00,
            'vat_rate' => 0.1100,
            'vat_amount' => 220000.00,
            'total_expenses' => 2220000.00,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        $response = $this->actingAs($this->financeUser)->get(route('travel.finance.outstanding-report.index', [
            'date_from' => '2026-11-01',
            'date_to' => '2026-11-30',
        ]));

        $response->assertStatus(200);
        $rfps = $response->viewData('rfps');

        $this->assertEquals(1, $rfps->total());
        $this->assertEquals('RFP-VOR-NOV-01', $rfps->first()->rfp_number);
    }

    /**
     * 8. Filter by Aging Bucket works correctly.
     */
    public function test_filter_by_aging_bucket(): void
    {
        $today = Carbon::today();

        // 10 days old -> 0_30
        TravelRfp::create([
            'rfp_number' => 'RFP-VOR-BUCKET-01',
            'rfp_date' => $today->copy()->subDays(10)->toDateString(),
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-VOR-B-01',
            'total_dpp' => 1000000.00,
            'vat_rate' => 0.1100,
            'vat_amount' => 110000.00,
            'total_expenses' => 1110000.00,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        // 75 days old -> 61_90
        TravelRfp::create([
            'rfp_number' => 'RFP-VOR-BUCKET-02',
            'rfp_date' => $today->copy()->subDays(75)->toDateString(),
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-VOR-B-02',
            'total_dpp' => 3000000.00,
            'vat_rate' => 0.1100,
            'vat_amount' => 330000.00,
            'total_expenses' => 3330000.00,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        // Filter 61_90
        $response = $this->actingAs($this->financeUser)->get(route('travel.finance.outstanding-report.index', [
            'aging_bucket' => '61_90',
        ]));

        $response->assertStatus(200);
        $rfps = $response->viewData('rfps');
        $this->assertEquals(1, $rfps->total());
        $this->assertEquals('RFP-VOR-BUCKET-02', $rfps->first()->rfp_number);
    }

    /**
     * 9. Search filter matches RFP number, invoice number, or vendor name.
     */
    public function test_search_filter_matches_rfp_number_invoice_number_and_vendor(): void
    {
        TravelRfp::create([
            'rfp_number' => 'RFP-SPECIAL-SEARCH-999',
            'rfp_date' => Carbon::today()->toDateString(),
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-SPECIAL-888',
            'total_dpp' => 1000000.00,
            'vat_rate' => 0.1100,
            'vat_amount' => 110000.00,
            'total_expenses' => 1110000.00,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        TravelRfp::create([
            'rfp_number' => 'RFP-OTHER-111',
            'rfp_date' => Carbon::today()->toDateString(),
            'vendor_id' => $this->vendorB->id,
            'invoice_number' => 'INV-OTHER-222',
            'total_dpp' => 2000000.00,
            'vat_rate' => 0.1100,
            'vat_amount' => 220000.00,
            'total_expenses' => 2220000.00,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        // 1. Search by RFP number
        $respRfp = $this->actingAs($this->financeUser)->get(route('travel.finance.outstanding-report.index', [
            'search' => 'SEARCH-999',
        ]));
        $this->assertEquals(1, $respRfp->viewData('rfps')->total());
        $this->assertEquals('RFP-SPECIAL-SEARCH-999', $respRfp->viewData('rfps')->first()->rfp_number);

        // 2. Search by Invoice number
        $respInv = $this->actingAs($this->financeUser)->get(route('travel.finance.outstanding-report.index', [
            'search' => 'SPECIAL-888',
        ]));
        $this->assertEquals(1, $respInv->viewData('rfps')->total());

        // 3. Search by Vendor name
        $respVnd = $this->actingAs($this->financeUser)->get(route('travel.finance.outstanding-report.index', [
            'search' => 'Panorama',
        ]));
        $this->assertEquals(1, $respVnd->viewData('rfps')->total());
        $this->assertEquals('RFP-OTHER-111', $respVnd->viewData('rfps')->first()->rfp_number);
    }

    /**
     * 10. Vendor Recapitulation integrates existing VendorCreditLimitService.
     */
    public function test_vendor_recap_integrates_vendor_credit_limit_service(): void
    {
        // Setup credit limit for Vendor A: 50,000,000
        VendorCreditLimit::create([
            'vendor_id' => $this->vendorA->id,
            'credit_limit' => 50000000.00,
            'effective_date' => Carbon::today()->subMonths(1)->toDateString(),
            'updated_by' => $this->financeUser->id,
        ]);

        // Unpaid RFP for Vendor A: DPP 15,000,000, Total Expenses 16,650,000
        TravelRfp::create([
            'rfp_number' => 'RFP-VOR-CREDIT-01',
            'rfp_date' => Carbon::today()->subDays(10)->toDateString(),
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-VOR-CR-01',
            'total_dpp' => 15000000.00,
            'vat_rate' => 0.1100,
            'vat_amount' => 1650000.00,
            'total_expenses' => 16650000.00,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        $response = $this->actingAs($this->financeUser)->get(route('travel.finance.outstanding-report.index'));

        $vendorRecap = $response->viewData('vendorRecap');

        $this->assertCount(1, $vendorRecap);
        $recapA = $vendorRecap->first();

        $this->assertEquals($this->vendorA->id, $recapA['vendor_id']);
        $this->assertTrue($recapA['has_credit_limit']);
        $this->assertEquals(50000000.00, $recapA['credit_limit']);
        $this->assertEquals(15000000.00, $recapA['used_credit']); // used credit = total_dpp
        $this->assertEquals(35000000.00, $recapA['available_credit']); // 50M - 15M = 35M
        $this->assertEquals(16650000.00, $recapA['total_outstanding']);
        $this->assertEquals(1, $recapA['unpaid_rfp_count']);
        $this->assertEquals('Bank Mandiri', $recapA['bank_name']);
    }

    /**
     * 11. Empty data state is handled gracefully without errors.
     */
    public function test_empty_data_handled_gracefully(): void
    {
        $response = $this->actingAs($this->financeUser)
            ->get(route('travel.finance.outstanding-report.index'));

        $response->assertStatus(200);

        $summary = $response->viewData('summary');
        $vendorRecap = $response->viewData('vendorRecap');
        $rfps = $response->viewData('rfps');

        $this->assertEquals(0, $summary['total_unpaid_rfp']);
        $this->assertEquals(0.0, $summary['total_outstanding_amount']);
        $this->assertEquals(0.0, $summary['total_outstanding_dpp']);
        $this->assertEquals(0.0, $summary['total_outstanding_vat']);
        $this->assertTrue($vendorRecap->isEmpty());
        $this->assertEquals(0, $rfps->total());
    }

    /**
     * 12. Sidebar navigation visibility:
     * - Finance: sees Vendor Financial Reports with Payment Report and Outstanding Report.
     * - Finance + BOD: sees Vendor Financial Reports with Payment Report and Outstanding Report.
     * - BOD-only: does NOT see Vendor Financial Reports.
     * - System Administrator, GA HO, HRD, Site, Employee: do NOT see Vendor Financial Reports.
     */
    public function test_sidebar_navigation_visibility_for_finance_and_finance_bod_and_hidden_for_others(): void
    {
        // 1. Pure Finance
        $respFinance = $this->actingAs($this->financeUser)->get(route('travel.finance.outstanding-report.index'));
        $respFinance->assertStatus(200);
        $respFinance->assertSee('Vendor Financial Reports');
        $respFinance->assertSee('Payment Report');
        $respFinance->assertSee('Outstanding Report');

        // 2. Multi-role Finance + BOD
        $financeBodUser = User::create([
            'username' => 'fin.bod.nav',
            'email' => 'fin.bod.nav@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $financeBodUser->assignRole(['Employee', 'Employee Approval', 'Finance', 'Board of Director']);

        $respFinBod = $this->actingAs($financeBodUser)->get(route('travel.finance.outstanding-report.index'));
        $respFinBod->assertStatus(200);
        $respFinBod->assertSee('Vendor Financial Reports');
        $respFinBod->assertSee('Payment Report');
        $respFinBod->assertSee('Outstanding Report');

        // 3. BOD-only on main dashboard
        $respBod = $this->actingAs($this->bodUser)->get(route('dashboard'));
        $respBod->assertStatus(200);
        $respBod->assertDontSee('Vendor Financial Reports');
        $respBod->assertDontSee(route('travel.finance.outstanding-report.index'));
        $respBod->assertDontSee(route('travel.finance.payment-report.index'));

        // 4. GA HO on dashboard
        $respGaHo = $this->actingAs($this->gaHoUser)->get(route('dashboard'));
        $respGaHo->assertStatus(200);
        $respGaHo->assertDontSee('Vendor Financial Reports');

        // 5. HRD on dashboard
        $respHrd = $this->actingAs($this->hrdUser)->get(route('dashboard'));
        $respHrd->assertStatus(200);
        $respHrd->assertDontSee('Vendor Financial Reports');

        // 6. System Administrator on dashboard
        $respAdmin = $this->actingAs($this->adminUser)->get(route('dashboard'));
        $respAdmin->assertStatus(200);
        $respAdmin->assertDontSee('Vendor Financial Reports');
    }

    /**
     * 13. UI renders all required sections with Indonesian Rupiah formatting,
     * vendor summary includes reserved credit, aging badges are present,
     * and strictly forbids the terms "Overdue" or "Jatuh Tempo".
     */
    public function test_ui_renders_all_required_sections_and_no_forbidden_terms(): void
    {
        // Create an unpaid RFP
        $rfp = TravelRfp::create([
            'rfp_number' => 'RFP-UI-TEST-001',
            'rfp_date' => Carbon::today()->subDays(15)->toDateString(),
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-UI-TEST-001',
            'total_dpp' => 5000000.00,
            'vat_rate' => 0.1100,
            'vat_amount' => 550000.00,
            'total_expenses' => 5550000.00,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        $response = $this->actingAs($this->financeUser)->get(route('travel.finance.outstanding-report.index'));
        $response->assertStatus(200);
        $html = $response->getContent();

        // 1. Bagian 1 - Summary Cards
        $response->assertSee('Total Outstanding Payables');
        $response->assertSee('Total Unpaid RFPs');
        $response->assertSee('Total Outstanding DPP');
        $response->assertSee('Total Outstanding VAT');
        $response->assertSee('Rp 5.550.000');

        // 2. Bagian 2 - Filter
        $response->assertSee('Semua Vendor');
        $response->assertSee('Aging Bucket');
        $response->assertSee('Dari Tanggal RFP');
        $response->assertSee('Sampai Tanggal RFP');
        $response->assertSee('Filter');

        // 3. Bagian 3 - Vendor Summary Table
        $response->assertSee('Rekapitulasi Outstanding per Vendor');
        $response->assertSee('PT Antavaya Corporate Travel');
        $response->assertSee('VND-ANTAVAYA');
        $response->assertSee('Credit Limit');
        $response->assertSee('Reserved Credit');
        $response->assertSee('Used Credit');
        $response->assertSee('Available Credit');

        // 4. Bagian 4 - Detailed Unpaid RFP Table
        $response->assertSee('Rincian Tagihan RFP Unpaid');
        $response->assertSee('RFP-UI-TEST-001');
        $response->assertSee('INV-UI-TEST-001');
        $response->assertSee('Rp 5.000.000');
        $response->assertSee('Rp 550.000');
        $response->assertSee(route('travel.finance.rfps.show', $rfp));

        // 5. Aging Badge text
        $response->assertSee('0–30 Hari');

        // 6. Strict check: NO "Overdue" or "Jatuh Tempo"
        $this->assertStringNotContainsStringIgnoringCase('Overdue', $html);
        $this->assertStringNotContainsStringIgnoringCase('Jatuh Tempo', $html);
    }

    /**
     * 14. Export Excel generates a valid OpenXML (.xlsx) file with Vendor Recap,
     * Detailed Unpaid RFP tables, RAPID official logo, numeric cells, and respects active filters across pages.
     */
    public function test_export_excel_generates_valid_openxml_file_with_recap_and_rfp_tables_and_respects_filters(): void
    {
        // Credit limit for vendor A
        VendorCreditLimit::create([
            'vendor_id' => $this->vendorA->id,
            'credit_limit' => 50000000.00,
            'effective_date' => Carbon::today()->subMonths(1)->toDateString(),
            'updated_by' => $this->financeUser->id,
        ]);

        // 4 unpaid RFPs for Vendor A across different dates
        for ($i = 1; $i <= 4; $i++) {
            TravelRfp::create([
                'rfp_number' => 'RFP-VOR-XLSX-' . str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                'rfp_date' => Carbon::today()->subDays($i * 10)->toDateString(),
                'vendor_id' => $this->vendorA->id,
                'invoice_number' => 'INV-VOR-XLSX-' . $i,
                'total_dpp' => 2000000.00,
                'vat_rate' => 0.1100,
                'vat_amount' => 220000.00,
                'total_expenses' => 2220000.00,
                'status' => 'unpaid',
                'created_by' => $this->gaHoUser->id,
            ]);
        }

        // 1 unpaid RFP for Vendor B (should be excluded when filtered by Vendor A)
        TravelRfp::create([
            'rfp_number' => 'RFP-VOR-XLSX-VB-001',
            'rfp_date' => Carbon::today()->subDays(5)->toDateString(),
            'vendor_id' => $this->vendorB->id,
            'invoice_number' => 'INV-VOR-VB-1',
            'total_dpp' => 3000000.00,
            'vat_rate' => 0.1100,
            'vat_amount' => 330000.00,
            'total_expenses' => 3330000.00,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        // 1 PAID RFP for Vendor A (must NEVER appear in outstanding report)
        TravelRfp::create([
            'rfp_number' => 'RFP-VOR-PAID-001',
            'rfp_date' => Carbon::today()->subDays(20)->toDateString(),
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-VOR-PAID-1',
            'total_dpp' => 4000000.00,
            'vat_rate' => 0.1100,
            'vat_amount' => 440000.00,
            'total_expenses' => 4440000.00,
            'status' => 'paid',
            'paid_at' => Carbon::now()->toDateTimeString(),
            'created_by' => $this->gaHoUser->id,
        ]);

        // 1. Check index page displays export buttons with query string preserved
        $indexResp = $this->actingAs($this->financeUser)->get(route('travel.finance.outstanding-report.index', [
            'vendor_id' => $this->vendorA->id,
            'per_page' => 2,
        ]));
        $indexResp->assertStatus(200);
        $indexResp->assertSee('vor-btn-export-excel', false);
        $indexResp->assertSee('vor-btn-export-pdf', false);
        $indexResp->assertSee(e(route('travel.finance.outstanding-report.export.excel', [
            'vendor_id' => $this->vendorA->id,
            'per_page' => 2,
        ])), false);
        $indexResp->assertSee(e(route('travel.finance.outstanding-report.export.pdf', [
            'vendor_id' => $this->vendorA->id,
            'per_page' => 2,
        ])), false);

        // 2. Request XLSX export with per_page=2 and page=1 -> MUST export all 4 matching Vendor A rows
        $response = $this->actingAs($this->financeUser)->get(route('travel.finance.outstanding-report.export.excel', [
            'vendor_id' => $this->vendorA->id,
            'per_page' => 2,
            'page' => 1,
        ]));

        $response->assertStatus(200);
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $response->headers->get('Content-Type')
        );
        $this->assertStringContainsString('.xlsx', (string) $response->headers->get('Content-Disposition'));

        $binary = $response->getContent();
        $this->assertNotEmpty($binary);
        $this->assertEquals("PK\x03\x04", substr($binary, 0, 4));

        $tmpFile = tempnam(sys_get_temp_dir(), 'test_vor_') . '.xlsx';
        file_put_contents($tmpFile, $binary);

        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($tmpFile) === true);

        $this->assertNotFalse($zip->locateName('[Content_Types].xml'));
        $this->assertNotFalse($zip->locateName('xl/workbook.xml'));
        $this->assertNotFalse($zip->locateName('xl/styles.xml'));
        $this->assertNotFalse($zip->locateName('xl/worksheets/sheet1.xml'));
        $this->assertNotFalse($zip->locateName('xl/worksheets/_rels/sheet1.xml.rels'));
        $this->assertNotFalse($zip->locateName('xl/drawings/drawing1.xml'));
        $this->assertNotFalse($zip->locateName('xl/drawings/_rels/drawing1.xml.rels'));
        $this->assertNotFalse($zip->locateName('xl/media/rapid-logo.png'));

        $contentTypesXml = (string) $zip->getFromName('[Content_Types].xml');
        $sheetXml = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $drawingXml = (string) $zip->getFromName('xl/drawings/drawing1.xml');
        $embeddedLogoBinary = (string) $zip->getFromName('xl/media/rapid-logo.png');
        $zip->close();
        @unlink($tmpFile);

        // Verify logo bytes match company-logo.png
        $officialLogoBytes = (string) file_get_contents(public_path('images/company-logo.png'));
        $this->assertNotEmpty($officialLogoBytes);
        $this->assertSame($officialLogoBytes, $embeddedLogoBinary);

        // Verify drawing dimensions and aspect lock
        $this->assertStringContainsString('cx="1133475" cy="495300"', $drawingXml);
        $this->assertStringContainsString('name="RAPID Official Logo"', $drawingXml);

        // Verify report headers and titles
        $this->assertStringContainsString('VENDOR OUTSTANDING REPORT', $sheetXml);
        $this->assertStringContainsString('PT Antavaya Corporate Travel (VND-ANTAVAYA)', $sheetXml);
        $this->assertStringContainsString('RINGKASAN METRIK OUTSTANDING', $sheetXml);
        $this->assertStringContainsString('REKAPITULASI OUTSTANDING PER VENDOR', $sheetXml);
        $this->assertStringContainsString('RINCIAN TAGIHAN RFP UNPAID', $sheetXml);

        // Verify Vendor A details in recapitulation
        $this->assertStringContainsString('PT Antavaya Corporate Travel', $sheetXml);
        $this->assertStringContainsString('VND-ANTAVAYA', $sheetXml);
        $this->assertStringContainsString('t="n" s="6"><v>50000000.00</v></c>', $sheetXml); // credit limit

        // Verify ALL 4 Vendor A unpaid RFPs exist in the export
        for ($i = 1; $i <= 4; $i++) {
            $rfpNo = 'RFP-VOR-XLSX-' . str_pad((string) $i, 3, '0', STR_PAD_LEFT);
            $this->assertStringContainsString($rfpNo, $sheetXml);
        }

        // Verify Vendor B and Paid RFP are NOT in the export
        $this->assertStringNotContainsString('RFP-VOR-XLSX-VB-001', $sheetXml);
        $this->assertStringNotContainsString('RFP-VOR-PAID-001', $sheetXml);

        // Verify numeric cells: 4 * 2,000,000 DPP = 8,000,000; 4 * 220,000 VAT = 880,000; 4 * 2,220,000 Total = 8,880,000
        $this->assertStringContainsString('t="n" s="6"><v>2000000.00</v></c>', $sheetXml);
        $this->assertStringContainsString('t="n" s="6"><v>220000.00</v></c>', $sheetXml);
        $this->assertStringContainsString('t="n" s="6"><v>2220000.00</v></c>', $sheetXml);
        // Summary total row
        $this->assertStringContainsString('t="n" s="10"><v>8000000.00</v></c>', $sheetXml);
        $this->assertStringContainsString('t="n" s="10"><v>880000.00</v></c>', $sheetXml);
        $this->assertStringContainsString('t="n" s="10"><v>8880000.00</v></c>', $sheetXml);
    }

    /**
     * 15. Export PDF generates a valid A4 Landscape PDF document respecting active filters.
     */
    public function test_export_pdf_generates_valid_pdf_document_respecting_active_filters(): void
    {
        for ($i = 1; $i <= 3; $i++) {
            TravelRfp::create([
                'rfp_number' => 'RFP-VOR-PDF-' . str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                'rfp_date' => Carbon::today()->subDays($i * 5)->toDateString(),
                'vendor_id' => $this->vendorA->id,
                'invoice_number' => 'INV-VOR-PDF-' . $i,
                'total_dpp' => 1500000.00,
                'vat_rate' => 0.1100,
                'vat_amount' => 165000.00,
                'total_expenses' => 1665000.00,
                'status' => 'unpaid',
                'created_by' => $this->gaHoUser->id,
            ]);
        }

        $response = $this->actingAs($this->financeUser)->get(route('travel.finance.outstanding-report.export.pdf', [
            'vendor_id' => $this->vendorA->id,
            'per_page' => 2,
        ]));

        $response->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('.pdf', (string) $response->headers->get('Content-Disposition'));

        $pdfBinary = $response->getContent();
        $this->assertNotEmpty($pdfBinary);
        $this->assertStringStartsWith('%PDF-', $pdfBinary);

        // Verify HTML template content directly
        $service = app(\App\Services\Travel\VendorOutstandingReportService::class);
        $filters = $service->normalizeFilters([
            'vendor_id' => $this->vendorA->id,
            'per_page' => 2,
        ]);
        $rfps = $service->buildReportQuery($filters)->get();
        $rfps->transform(function ($rfp) use ($service) {
            $rfp->age_days = $service->calculateAgeDays($rfp->rfp_date);
            $rfp->aging_bucket = $service->determineAgingBucket($rfp->age_days);
            $rfp->aging_bucket_label = $service->getAgingBucketLabel($rfp->aging_bucket);
            return $rfp;
        });

        $summary = $service->getSummary($filters);
        $vendorRecap = $service->getVendorRecap($filters);
        $meta = $service->buildExportMeta($filters, $this->vendorA);

        $html = view('travel.finance.reports.vendor_outstandings_pdf', compact(
            'rfps',
            'summary',
            'vendorRecap',
            'filters',
            'meta'
        ))->render();

        $this->assertStringContainsString('VENDOR OUTSTANDING REPORT', $html);
        $this->assertStringContainsString('alt="RAPID Logo"', $html);
        $this->assertStringContainsString('class="rapid-logo-img"', $html);
        $this->assertStringContainsString('data:image/png;base64,', $html);
        $this->assertStringContainsString('REKAPITULASI OUTSTANDING PER VENDOR', $html);
        $this->assertStringContainsString('RINCIAN TAGIHAN RFP UNPAID', $html);
        $this->assertStringContainsString('RFP-VOR-PDF-001', $html);
        $this->assertStringContainsString('RFP-VOR-PDF-003', $html);
        $this->assertStringContainsString('Rp 4.995.000', $html); // 3 * 1,665,000
    }

    /**
     * 16. Authorization on Export Excel and PDF endpoints:
     * Finance and Finance + BOD are allowed (200); pure BOD, System Administrator, GA HO, HRD, HR/GA Site, and Employee are forbidden (403).
     */
    public function test_export_excel_and_pdf_authorization_enforces_finance_only_access(): void
    {
        $excelUrl = route('travel.finance.outstanding-report.export.excel');
        $pdfUrl = route('travel.finance.outstanding-report.export.pdf');

        // 1. Pure Finance -> 200
        $this->actingAs($this->financeUser)->get($excelUrl)->assertStatus(200);
        $this->actingAs($this->financeUser)->get($pdfUrl)->assertStatus(200);

        // 2. Multi-role Finance + BOD -> 200
        $financeBodUser = User::create([
            'username' => 'fin.bod.vor.export',
            'email' => 'fin.bod.vor.export@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $financeBodUser->assignRole(['Employee', 'Employee Approval', 'Finance', 'Board of Director']);
        $this->actingAs($financeBodUser)->get($excelUrl)->assertStatus(200);
        $this->actingAs($financeBodUser)->get($pdfUrl)->assertStatus(200);

        // 3. Pure BOD -> 403
        $this->actingAs($this->bodUser)->get($excelUrl)->assertStatus(403);
        $this->actingAs($this->bodUser)->get($pdfUrl)->assertStatus(403);

        // 4. System Administrator -> 403
        $this->actingAs($this->adminUser)->get($excelUrl)->assertStatus(403);
        $this->actingAs($this->adminUser)->get($pdfUrl)->assertStatus(403);

        // 5. GA HO -> 403
        $this->actingAs($this->gaHoUser)->get($excelUrl)->assertStatus(403);
        $this->actingAs($this->gaHoUser)->get($pdfUrl)->assertStatus(403);

        // 6. HRD -> 403
        $this->actingAs($this->hrdUser)->get($excelUrl)->assertStatus(403);
        $this->actingAs($this->hrdUser)->get($pdfUrl)->assertStatus(403);

        // 7. HR/GA Site -> 403
        $this->actingAs($this->siteUser)->get($excelUrl)->assertStatus(403);
        $this->actingAs($this->siteUser)->get($pdfUrl)->assertStatus(403);

        // 8. Regular Employee -> 403
        $this->actingAs($this->employeeUser)->get($excelUrl)->assertStatus(403);
        $this->actingAs($this->employeeUser)->get($pdfUrl)->assertStatus(403);
    }
}
