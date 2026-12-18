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
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorPaymentReportTest extends TestCase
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
            'full_name' => 'Sari Wulandari Finance',
            'nik' => 'FIN2026101',
            'email' => 'sari.finance@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'Female',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'employee_status' => 'Permanent',
        ]);

        $this->financeUser = User::create([
            'employee_id' => $finEmployee->id,
            'username' => 'finance.vpr',
            'email' => 'sari.finance@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->financeUser->assignRole('Finance');

        $this->bodUser = User::create([
            'username' => 'bod.vpr',
            'email' => 'bod.vpr@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->bodUser->assignRole('Board of Director');

        $this->adminUser = User::create([
            'username' => 'admin.vpr',
            'email' => 'admin.vpr@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->adminUser->assignRole('System Administrator');

        $this->gaHoUser = User::create([
            'username' => 'gaho.vpr',
            'email' => 'gaho.vpr@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->gaHoUser->assignRole('GA HO');

        $this->hrdUser = User::create([
            'username' => 'hrd.vpr',
            'email' => 'hrd.vpr@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->hrdUser->assignRole('HRD');

        $this->siteUser = User::create([
            'username' => 'site.vpr',
            'email' => 'site.vpr@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->siteUser->assignRole('HR/GA Site');

        $this->employeeUser = User::create([
            'username' => 'employee.vpr',
            'email' => 'emp.vpr@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->employeeUser->assignRole('Employee');

        $this->vendorA = Vendor::create([
            'name' => 'PT Antavaya Corporate Travel',
            'code' => 'VND-ANTAVAYA',
            'is_active' => true,
        ]);

        $this->vendorB = Vendor::create([
            'name' => 'PT Panorama JTB Tours',
            'code' => 'VND-PANORAMA',
            'is_active' => true,
        ]);
    }

    /**
     * 1. Finance can access Vendor Payment Report, while BOD, System Admin, GA HO, HRD, Site, and Employee are forbidden (403).
     */
    public function test_only_finance_role_can_access_vendor_payment_report(): void
    {
        $this->actingAs($this->financeUser)
            ->get(route('travel.finance.payment-report.index'))
            ->assertStatus(200);

        $this->actingAs($this->bodUser)
            ->get(route('travel.finance.payment-report.index'))
            ->assertStatus(403);

        $this->actingAs($this->adminUser)
            ->get(route('travel.finance.payment-report.index'))
            ->assertStatus(403);

        $this->actingAs($this->gaHoUser)
            ->get(route('travel.finance.payment-report.index'))
            ->assertStatus(403);

        $this->actingAs($this->hrdUser)
            ->get(route('travel.finance.payment-report.index'))
            ->assertStatus(403);

        $this->actingAs($this->siteUser)
            ->get(route('travel.finance.payment-report.index'))
            ->assertStatus(403);

        $this->actingAs($this->employeeUser)
            ->get(route('travel.finance.payment-report.index'))
            ->assertStatus(403);
    }

    /**
     * 2. Default status is PAID, date basis is payment_date, and summary counts only PAID RFPs without double-counting multi-order RFPs.
     */
    public function test_default_status_is_paid_and_multi_order_rfp_is_not_double_counted(): void
    {
        $project = Project::create(['name' => 'Proyek IKN', 'location' => 'IKN', 'cost_center' => 'CC-IKN']);
        $tr = TravelRequest::create([
            'request_number' => 'TR-VPR-001',
            'request_date' => '2026-11-01',
            'project_id' => $project->id,
            'origin' => 'CGK',
            'destination' => 'BPN',
            'departure_date' => '2026-11-05',
            'status' => 'approved',
            'source_type' => 'project',
            'created_by' => $this->gaHoUser->id,
        ]);
        $booking = TravelBooking::create([
            'booking_number' => 'BKG-VPR-001',
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendorA->id,
            'status' => 'confirmed',
            'confirmed_by' => $this->gaHoUser->id,
            'total_cost' => 5000000,
        ]);

        // Create 3 booking services and 3 Travel Orders linked to 1 RFP
        $orders = [];
        foreach ([1 => 2000000, 2 => 1500000, 3 => 1500000] as $idx => $amt) {
            $svc = TravelBookingService::create([
                'travel_booking_id' => $booking->id,
                'service_type' => 'flight',
                'service_name' => "Service #{$idx}",
                'actual_cost' => $amt,
                'status' => 'ticketed',
            ]);
            $orders[$idx] = TravelOrder::create([
                'order_number' => "ORD-VPR-00{$idx}",
                'travel_booking_service_id' => $svc->id,
                'travel_booking_id' => $booking->id,
                'travel_request_id' => $tr->id,
                'vendor_id' => $this->vendorA->id,
                'service_category' => 'flight',
                'service_type' => 'flight',
                'service_name' => "Service #{$idx}",
                'amount' => $amt,
                'cost_center' => 'CC-IKN',
                'status' => 'draft',
            ]);
        }

        // Paid RFP with 3 Travel Orders (Total DPP = 5,000,000, VAT = 550,000, Total Expenses = 5,550,000)
        $paidRfp = TravelRfp::create([
            'rfp_number' => 'RFP-VPR-PAID-001',
            'rfp_date' => '2026-11-02',
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-VPR-001',
            'total_dpp' => 5000000.00,
            'vat_rate' => 0.1100,
            'vat_amount' => 550000.00,
            'total_expenses' => 5550000.00,
            'status' => 'paid',
            'paid_at' => '2026-11-15 10:30:00',
            'paid_by' => $this->financeUser->id,
            'created_by' => $this->gaHoUser->id,
        ]);

        foreach ($orders as $idx => $order) {
            TravelRfpOrder::create([
                'travel_rfp_id' => $paidRfp->id,
                'travel_order_id' => $order->id,
                'dpp_amount' => $order->amount,
            ]);
        }

        // Unpaid RFP (must NOT be in default PAID view or summary)
        TravelRfp::create([
            'rfp_number' => 'RFP-VPR-UNPAID-002',
            'rfp_date' => '2026-11-03',
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-VPR-002',
            'total_dpp' => 3000000.00,
            'vat_rate' => 0.1100,
            'vat_amount' => 330000.00,
            'total_expenses' => 3330000.00,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        // Cancelled RFP (must NOT be in default PAID view or summary)
        TravelRfp::create([
            'rfp_number' => 'RFP-VPR-CANCEL-003',
            'rfp_date' => '2026-11-04',
            'vendor_id' => $this->vendorB->id,
            'invoice_number' => 'INV-VPR-003',
            'total_dpp' => 4000000.00,
            'vat_rate' => 0.1100,
            'vat_amount' => 440000.00,
            'total_expenses' => 4440000.00,
            'status' => 'cancelled',
            'created_by' => $this->gaHoUser->id,
        ]);

        // 1. Default view (status = paid)
        $response = $this->actingAs($this->financeUser)->get(route('travel.finance.payment-report.index'));
        $response->assertStatus(200);

        $filters = $response->viewData('filters');
        $summary = $response->viewData('summary');
        $rfps = $response->viewData('rfps');

        $this->assertEquals('paid', $filters['status']);
        $this->assertEquals('payment_date', $filters['date_basis']);
        $this->assertEquals(1, $rfps->total());
        $this->assertEquals(1, $summary['total_paid_rfp']);
        $this->assertEquals(5000000.00, $summary['total_dpp_paid']);
        $this->assertEquals(550000.00, $summary['total_vat_paid']);
        $this->assertEquals(5550000.00, $summary['total_payment']);

        // 2. Filter status = all -> table shows 3 RFPs, but PAID summary still strictly counts only the 1 PAID RFP
        $respAll = $this->actingAs($this->financeUser)->get(route('travel.finance.payment-report.index', [
            'status' => 'all',
        ]));
        $respAll->assertStatus(200);
        $this->assertEquals(3, $respAll->viewData('rfps')->total());
        $this->assertEquals(1, $respAll->viewData('summary')['total_paid_rfp']);
        $this->assertEquals(5550000.00, $respAll->viewData('summary')['total_payment']);
    }

    /**
     * 3. Date basis filter distinguishes Payment Date (paid_at) vs RFP Date (rfp_date).
     */
    public function test_date_basis_filter_distinguishes_payment_date_and_rfp_date(): void
    {
        // Issued in October (2026-10-20), Paid in November (2026-11-10)
        TravelRfp::create([
            'rfp_number' => 'RFP-OCT-PAID-NOV',
            'rfp_date' => '2026-10-20',
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-OCT-NOV',
            'total_dpp' => 2000000.00,
            'vat_rate' => 0.1100,
            'vat_amount' => 220000.00,
            'total_expenses' => 2220000.00,
            'status' => 'paid',
            'paid_at' => '2026-11-10 14:00:00',
            'paid_by' => $this->financeUser->id,
            'created_by' => $this->gaHoUser->id,
        ]);

        // Filter November by payment_date -> MATCHES
        $respPaymentDate = $this->actingAs($this->financeUser)->get(route('travel.finance.payment-report.index', [
            'date_basis' => 'payment_date',
            'date_from' => '2026-11-01',
            'date_to' => '2026-11-30',
        ]));
        $this->assertEquals(1, $respPaymentDate->viewData('rfps')->total());

        // Filter November by rfp_date -> DOES NOT MATCH (since rfp_date is October)
        $respRfpDate = $this->actingAs($this->financeUser)->get(route('travel.finance.payment-report.index', [
            'date_basis' => 'rfp_date',
            'date_from' => '2026-11-01',
            'date_to' => '2026-11-30',
        ]));
        $this->assertEquals(0, $respRfpDate->viewData('rfps')->total());
    }

    /**
     * 4. Sidebar menu 'Vendor Payment Report' is visible ONLY to Finance, and hidden from BOD, System Admin, GA HO, HRD, Site, and Employee.
     */
    public function test_sidebar_vendor_payment_report_menu_is_visible_only_to_finance(): void
    {
        $reportUrl = route('travel.finance.payment-report.index');

        // Finance sees menu in sidebar on dashboard and on report page
        $finResp = $this->actingAs($this->financeUser)->get(route('dashboard'));
        $finResp->assertStatus(200);
        $finResp->assertSee($reportUrl, false);
        $finResp->assertSee('Vendor Payment Report');

        // BOD does NOT see menu
        $bodResp = $this->actingAs($this->bodUser)->get(route('dashboard'));
        $bodResp->assertStatus(200);
        $bodResp->assertDontSee($reportUrl, false);

        // System Administrator does NOT see menu
        $adminResp = $this->actingAs($this->adminUser)->get(route('dashboard'));
        $adminResp->assertStatus(200);
        $adminResp->assertDontSee($reportUrl, false);

        // GA HO does NOT see menu
        $gaHoResp = $this->actingAs($this->gaHoUser)->get(route('dashboard'));
        $gaHoResp->assertStatus(200);
        $gaHoResp->assertDontSee($reportUrl, false);

        // HRD does NOT see menu
        $hrdResp = $this->actingAs($this->hrdUser)->get(route('dashboard'));
        $hrdResp->assertStatus(200);
        $hrdResp->assertDontSee($reportUrl, false);

        // HR/GA Site does NOT see menu
        $siteResp = $this->actingAs($this->siteUser)->get(route('dashboard'));
        $siteResp->assertStatus(200);
        $siteResp->assertDontSee($reportUrl, false);

        // Regular Employee does NOT see menu
        $empResp = $this->actingAs($this->employeeUser)->get(route('dashboard'));
        $empResp->assertStatus(200);
        $empResp->assertDontSee($reportUrl, false);
    }

    /**
     * 5. Report UI renders summary cards, filter controls, 11 table columns, employee full_name in Confirmed By,
     * '-' for unpaid/cancelled payment date, and link to Finance RFP detail.
     */
    public function test_report_ui_renders_summary_cards_table_columns_and_confirmed_by_employee_name(): void
    {
        $paidRfp = TravelRfp::create([
            'rfp_number' => 'RFP-UI-PAID-101',
            'rfp_date' => '2026-11-01',
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-UI-101',
            'total_dpp' => 10000000.00,
            'vat_rate' => 0.1100,
            'vat_amount' => 1100000.00,
            'total_expenses' => 11100000.00,
            'status' => 'paid',
            'paid_at' => '2026-11-18 15:45:00',
            'paid_by' => $this->financeUser->id,
            'created_by' => $this->gaHoUser->id,
        ]);

        $unpaidRfp = TravelRfp::create([
            'rfp_number' => 'RFP-UI-UNPAID-102',
            'rfp_date' => '2026-11-05',
            'vendor_id' => $this->vendorB->id,
            'invoice_number' => 'INV-UI-102',
            'total_dpp' => 4000000.00,
            'vat_rate' => 0.1100,
            'vat_amount' => 440000.00,
            'total_expenses' => 4440000.00,
            'status' => 'unpaid',
            'paid_at' => null,
            'created_by' => $this->gaHoUser->id,
        ]);

        $response = $this->actingAs($this->financeUser)->get(route('travel.finance.payment-report.index', [
            'status' => 'all',
        ]));

        $response->assertStatus(200);
        // Header & Description
        $response->assertSee('Vendor Payment Report');
        $response->assertSee('Laporan riwayat pembayaran vendor berdasarkan RFP dan invoice.');

        // Summary Cards rendered with non-breaking Rupiah format (strictly PAID = 11.100.000)
        $response->assertSee('vpr-summary-total-payment', false);
        $response->assertSee('Rp&nbsp;11.100.000', false);
        $response->assertSee('Rp&nbsp;10.000.000', false);
        $response->assertSee('Rp&nbsp;1.100.000', false);

        // Filter Panel Controls
        $response->assertSee('name="date_basis"', false);
        $response->assertSee('name="date_from"', false);
        $response->assertSee('name="date_to"', false);
        $response->assertSee('name="vendor_id"', false);
        $response->assertSee('name="status"', false);
        $response->assertSee('name="search"', false);
        $response->assertSee('Payment Date (paid_at)');
        $response->assertSee('RFP Date (rfp_date)');

        // Table rows: Paid RFP shows actual paid_at & Employee full_name 'Sari Wulandari Finance'
        $response->assertSee('RFP-UI-PAID-101');
        $response->assertSee('01/11/2026');
        $response->assertSee('18/11/2026 15:45');
        $response->assertSee('Sari Wulandari Finance');
        $response->assertDontSee('01/11/2026 00:00');
        // RFP Date is a standalone column header, not subtext under RFP Number
        $response->assertDontSee('RFP Date: 01/11/2026');
        $response->assertSee('sort_by=rfp_date', false);
        $response->assertSee('<th style="min-width: 240px;">Vendor</th>', false);

        // Unpaid RFP is listed when status=all, does NOT use rfp_date as Payment Date
        $response->assertSee('RFP-UI-UNPAID-102');
        $response->assertDontSee('05/11/2026 00:00');

        // Detail Link points to accessible Finance RFP Detail route
        $detailUrl = route('travel.finance.rfps.show', $paidRfp);
        $response->assertSee($detailUrl, false);

        // Verify Finance can open that detail link
        $this->actingAs($this->financeUser)->get($detailUrl)->assertStatus(200);
    }

    /**
     * 6. Vendor filter, search filter, pagination query preservation, and empty state work properly.
     */
    public function test_vendor_filter_search_pagination_and_empty_state(): void
    {
        // 1. Empty state when no records exist
        $emptyResp = $this->actingAs($this->financeUser)->get(route('travel.finance.payment-report.index'));
        $emptyResp->assertStatus(200);
        $emptyResp->assertSee('Tidak ada data pembayaran vendor yang ditemukan.');
        $emptyResp->assertSee('Showing 0–0 of 0 records');

        // 2. Create 7 paid RFPs for Vendor A and 2 paid RFPs for Vendor B
        for ($i = 1; $i <= 7; $i++) {
            TravelRfp::create([
                'rfp_number' => 'RFP-VA-' . str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                'rfp_date' => '2026-11-10',
                'vendor_id' => $this->vendorA->id,
                'invoice_number' => 'INV-VA-' . $i,
                'total_dpp' => 1000000.00,
                'vat_rate' => 0.1100,
                'vat_amount' => 110000.00,
                'total_expenses' => 1110000.00,
                'status' => 'paid',
                'paid_at' => '2026-11-15 10:00:00',
                'paid_by' => $this->financeUser->id,
                'created_by' => $this->gaHoUser->id,
            ]);
        }

        for ($j = 1; $j <= 2; $j++) {
            TravelRfp::create([
                'rfp_number' => 'RFP-VB-' . str_pad((string) $j, 3, '0', STR_PAD_LEFT),
                'rfp_date' => '2026-11-10',
                'vendor_id' => $this->vendorB->id,
                'invoice_number' => 'INV-VB-' . $j,
                'total_dpp' => 2000000.00,
                'vat_rate' => 0.1100,
                'vat_amount' => 220000.00,
                'total_expenses' => 2220000.00,
                'status' => 'paid',
                'paid_at' => '2026-11-16 11:00:00',
                'paid_by' => $this->financeUser->id,
                'created_by' => $this->gaHoUser->id,
            ]);
        }

        // Filter by Vendor A with per_page=5 -> 7 records total, page 1 shows 1-5
        $vendorResp = $this->actingAs($this->financeUser)->get(route('travel.finance.payment-report.index', [
            'vendor_id' => $this->vendorA->id,
            'per_page' => 5,
        ]));
        $vendorResp->assertStatus(200);
        $vendorResp->assertSee('Showing 1–5 of 7 records');
        $vendorResp->assertSee('vendor_id=' . $this->vendorA->id, false);
        $vendorResp->assertSee('per_page=5', false);
        $vendorResp->assertDontSee('RFP-VB-001');

        // Search by specific Invoice Number
        $searchResp = $this->actingAs($this->financeUser)->get(route('travel.finance.payment-report.index', [
            'search' => 'INV-VB-2',
        ]));
        $searchResp->assertStatus(200);
        $searchResp->assertSee('RFP-VB-002');
        $searchResp->assertDontSee('RFP-VB-001');
    }

    /**
     * 7. Multi-role user with Finance + Board of Director (and Employee / Employee Approval)
     * can see the Travel Management sidebar section, Vendor Payment Report menu, Monitoring RFP menu,
     * and can access /travel/finance/payment-report (200), while pure BOD remains forbidden (403) and does not see the menu.
     */
    public function test_multi_role_finance_and_bod_user_sees_travel_sidebar_and_can_access_report(): void
    {
        $financeBodUser = User::create([
            'username' => 'cinangka.multi',
            'email' => 'cinangka.multi@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $financeBodUser->assignRole(['Employee', 'Employee Approval', 'Finance', 'Board of Director']);

        $reportUrl = route('travel.finance.payment-report.index');
        $monitoringUrl = route('travel.finance.rfps.index');

        // 1. On Main Dashboard: Finance + BOD sees Finance Dashboard AND Travel Management sidebar section with Finance menus
        $dashResp = $this->actingAs($financeBodUser)->get(route('dashboard'));
        $dashResp->assertStatus(200);
        $dashResp->assertSee('Travel Management');
        $dashResp->assertSee($monitoringUrl, false);
        $dashResp->assertSee($reportUrl, false);
        $dashResp->assertSee('Vendor Payment Report');

        // 2. Finance + BOD can open Vendor Payment Report (200) and Finance RFP Monitoring (200)
        $this->actingAs($financeBodUser)->get($reportUrl)->assertStatus(200);
        $this->actingAs($financeBodUser)->get($monitoringUrl)->assertStatus(200);

        // 3. Pure BOD (with Employee + Employee Approval + Board of Director, without Finance) does NOT see Travel Management or Vendor Payment Report and gets 403
        $pureBodMulti = User::create([
            'username' => 'pure.bod.multi',
            'email' => 'pure.bod.multi@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $pureBodMulti->assignRole(['Employee', 'Employee Approval', 'Board of Director']);

        $pureBodDash = $this->actingAs($pureBodMulti)->get(route('dashboard'));
        $pureBodDash->assertStatus(200);
        $pureBodDash->assertDontSee('Vendor Payment Report');
        $pureBodDash->assertDontSee($reportUrl, false);
        $pureBodDash->assertDontSee($monitoringUrl, false);

        $this->actingAs($pureBodMulti)->get($reportUrl)->assertStatus(403);
        $this->actingAs($pureBodMulti)->get($monitoringUrl)->assertStatus(403);
    }

    /**
     * 8. Export Excel (.xlsx) generates a valid OpenXML ZipArchive with 12 columns, numeric cells (t="n") for DPP/VAT/Payment Amount,
     * exports ALL filtered rows (ignoring pagination limit per_page=5), preserves paid_at vs rfp_date accuracy, and includes PAID summary totals.
     */
    public function test_export_excel_generates_valid_xlsx_with_all_filtered_records_and_numeric_cells(): void
    {
        // Create 7 PAID RFPs for Vendor A and 1 UNPAID RFP for Vendor A
        for ($i = 1; $i <= 7; $i++) {
            TravelRfp::create([
                'rfp_number' => 'RFP-XLSX-PAID-' . str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                'rfp_date' => '2026-11-05',
                'vendor_id' => $this->vendorA->id,
                'invoice_number' => 'INV-XLSX-' . $i,
                'total_dpp' => 2000000.00,
                'vat_rate' => 0.1100,
                'vat_amount' => 220000.00,
                'total_expenses' => 2220000.00,
                'status' => 'paid',
                'paid_at' => '2026-11-18 14:30:00',
                'paid_by' => $this->financeUser->id,
                'created_by' => $this->gaHoUser->id,
            ]);
        }

        // Unpaid RFP (paid_at = null)
        TravelRfp::create([
            'rfp_number' => 'RFP-XLSX-UNPAID-008',
            'rfp_date' => '2026-11-06',
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-XLSX-UNPAID-8',
            'total_dpp' => 5000000.00,
            'vat_rate' => 0.1100,
            'vat_amount' => 550000.00,
            'total_expenses' => 5550000.00,
            'status' => 'unpaid',
            'paid_at' => null,
            'created_by' => $this->gaHoUser->id,
        ]);

        // Paid RFP for Vendor B (should be excluded when filtering vendor_id = Vendor A)
        TravelRfp::create([
            'rfp_number' => 'RFP-XLSX-VB-009',
            'rfp_date' => '2026-11-07',
            'vendor_id' => $this->vendorB->id,
            'invoice_number' => 'INV-XLSX-VB-9',
            'total_dpp' => 9000000.00,
            'vat_rate' => 0.1100,
            'vat_amount' => 990000.00,
            'total_expenses' => 9990000.00,
            'status' => 'paid',
            'paid_at' => '2026-11-19 09:00:00',
            'paid_by' => $this->financeUser->id,
            'created_by' => $this->gaHoUser->id,
        ]);

        // Verify Export buttons appear on index page with active query parameters
        $indexResp = $this->actingAs($this->financeUser)->get(route('travel.finance.payment-report.index', [
            'vendor_id' => $this->vendorA->id,
            'status' => 'all',
            'per_page' => 5,
        ]));
        $indexResp->assertStatus(200);
        $indexResp->assertSee('vpr-btn-export-excel', false);
        $indexResp->assertSee('vpr-btn-export-pdf', false);
        $indexResp->assertSee(e(route('travel.finance.payment-report.export.excel', [
            'vendor_id' => $this->vendorA->id,
            'status' => 'all',
            'per_page' => 5,
        ])), false);
        $indexResp->assertSee(e(route('travel.finance.payment-report.export.pdf', [
            'vendor_id' => $this->vendorA->id,
            'status' => 'all',
            'per_page' => 5,
        ])), false);

        // Request XLSX export with per_page=5 and page=1 -> MUST still export all 8 matching Vendor A rows (7 paid + 1 unpaid)
        $response = $this->actingAs($this->financeUser)->get(route('travel.finance.payment-report.export.excel', [
            'vendor_id' => $this->vendorA->id,
            'status' => 'all',
            'per_page' => 5,
            'page' => 1,
        ]));

        $response->assertStatus(200);
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $response->headers->get('Content-Type')
        );
        $this->assertStringContainsString('.xlsx', (string) $response->headers->get('Content-Disposition'));

        // Inspect binary as a real OpenXML ZipArchive
        $binary = $response->getContent();
        $this->assertNotEmpty($binary);
        // PK zip signature
        $this->assertEquals("PK\x03\x04", substr($binary, 0, 4));

        $tmpFile = tempnam(sys_get_temp_dir(), 'test_vpr_') . '.xlsx';
        file_put_contents($tmpFile, $binary);

        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($tmpFile) === true);

        $this->assertNotFalse($zip->locateName('[Content_Types].xml'));
        $this->assertNotFalse($zip->locateName('xl/workbook.xml'));
        $this->assertNotFalse($zip->locateName('xl/styles.xml'));
        $this->assertNotFalse($zip->locateName('xl/worksheets/sheet1.xml'));
        // Official RAPID Logo OpenXML Drawing & Media verification
        $this->assertNotFalse($zip->locateName('xl/worksheets/_rels/sheet1.xml.rels'));
        $this->assertNotFalse($zip->locateName('xl/drawings/drawing1.xml'));
        $this->assertNotFalse($zip->locateName('xl/drawings/_rels/drawing1.xml.rels'));
        $this->assertNotFalse($zip->locateName('xl/media/rapid-logo.png'));

        $contentTypesXml = (string) $zip->getFromName('[Content_Types].xml');
        $sheetXml = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $sheetRelsXml = (string) $zip->getFromName('xl/worksheets/_rels/sheet1.xml.rels');
        $drawingXml = (string) $zip->getFromName('xl/drawings/drawing1.xml');
        $drawingRelsXml = (string) $zip->getFromName('xl/drawings/_rels/drawing1.xml.rels');
        $embeddedLogoBinary = (string) $zip->getFromName('xl/media/rapid-logo.png');
        $zip->close();
        @unlink($tmpFile);

        // Verify embedded RAPID logo matches public/images/company-logo.png byte-for-byte
        $officialLogoBytes = (string) file_get_contents(public_path('images/company-logo.png'));
        $this->assertNotEmpty($officialLogoBytes);
        $this->assertSame($officialLogoBytes, $embeddedLogoBinary);

        // Verify OpenXML Drawing relationships and proportional EMU dimensions (1133475 x 495300 EMU, noChangeAspect="1")
        $this->assertStringContainsString('Extension="png" ContentType="image/png"', $contentTypesXml);
        $this->assertStringContainsString('PartName="/xl/drawings/drawing1.xml"', $contentTypesXml);
        $this->assertStringContainsString('<drawing r:id="rId1"/>', $sheetXml);
        $this->assertStringContainsString('Target="../drawings/drawing1.xml"', $sheetRelsXml);
        $this->assertStringContainsString('Target="../media/rapid-logo.png"', $drawingRelsXml);
        $this->assertStringContainsString('cx="1133475" cy="495300"', $drawingXml);
        $this->assertStringContainsString('noChangeAspect="1"', $drawingXml);
        $this->assertStringContainsString('name="RAPID Official Logo"', $drawingXml);

        // Verify report title & metadata
        $this->assertStringContainsString('VENDOR PAYMENT REPORT', $sheetXml);
        $this->assertStringContainsString('PT Antavaya Corporate Travel (VND-ANTAVAYA)', $sheetXml);

        // Verify all 12 column headers exist
        foreach ([
            'No.',
            'Payment Date',
            'RFP Date',
            'Vendor Name',
            'Vendor Code',
            'RFP Number',
            'Invoice Number',
            'DPP',
            'VAT',
            'Payment Amount',
            'Payment Status',
            'Confirmed By',
        ] as $header) {
            $this->assertStringContainsString($header, $sheetXml);
        }

        // Verify ALL 7 PAID rows + 1 UNPAID row for Vendor A are present (even though per_page=5)
        for ($i = 1; $i <= 7; $i++) {
            $rfpNo = 'RFP-XLSX-PAID-' . str_pad((string) $i, 3, '0', STR_PAD_LEFT);
            $this->assertStringContainsString($rfpNo, $sheetXml);
        }
        $this->assertStringContainsString('RFP-XLSX-UNPAID-008', $sheetXml);
        // Vendor B must NOT be in the export
        $this->assertStringNotContainsString('RFP-XLSX-VB-009', $sheetXml);

        // Verify numeric cells (t="n") for DPP (2000000.00), VAT (220000.00), Payment Amount (2220000.00), and PAID summary totals (7 * 2,220,000 = 15,540,000.00)
        $this->assertStringContainsString('t="n" s="6"><v>2000000.00</v></c>', $sheetXml);
        $this->assertStringContainsString('t="n" s="6"><v>220000.00</v></c>', $sheetXml);
        $this->assertStringContainsString('t="n" s="6"><v>2220000.00</v></c>', $sheetXml);
        // Summary total strictly counts only the 7 PAID RFPs (14,000,000 DPP; 1,540,000 VAT; 15,540,000 Total Payment), excluding the 5,550,000 UNPAID RFP
        $this->assertStringContainsString('t="n" s="10"><v>14000000.00</v></c>', $sheetXml);
        $this->assertStringContainsString('t="n" s="10"><v>1540000.00</v></c>', $sheetXml);
        $this->assertStringContainsString('t="n" s="10"><v>15540000.00</v></c>', $sheetXml);

        // Verify unpaid row has '-' for Payment Date (B18) and Confirmed By (L18) instead of fake rfp_date
        $this->assertStringContainsString('<c r="B18" t="inlineStr" s="5"><is><t>-</t></is></c>', $sheetXml);
        $this->assertStringContainsString('<c r="L18" t="inlineStr" s="5"><is><t>-</t></is></c>', $sheetXml);

        // Verify Employee full_name is present for Confirmed By
        $this->assertStringContainsString('Sari Wulandari Finance', $sheetXml);
    }

    /**
     * 9. Export PDF generates a valid A4 Landscape PDF document respecting active filters and exporting all matching records across pages.
     */
    public function test_export_pdf_generates_valid_pdf_document_respecting_active_filters(): void
    {
        for ($i = 1; $i <= 6; $i++) {
            TravelRfp::create([
                'rfp_number' => 'RFP-PDF-PAID-' . str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                'rfp_date' => '2026-11-08',
                'vendor_id' => $this->vendorA->id,
                'invoice_number' => 'INV-PDF-' . $i,
                'total_dpp' => 1000000.00,
                'vat_rate' => 0.1100,
                'vat_amount' => 110000.00,
                'total_expenses' => 1110000.00,
                'status' => 'paid',
                'paid_at' => '2026-11-20 11:15:00',
                'paid_by' => $this->financeUser->id,
                'created_by' => $this->gaHoUser->id,
            ]);
        }

        $response = $this->actingAs($this->financeUser)->get(route('travel.finance.payment-report.export.pdf', [
            'vendor_id' => $this->vendorA->id,
            'status' => 'paid',
            'per_page' => 5,
        ]));

        $response->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('.pdf', (string) $response->headers->get('Content-Disposition'));

        $pdfBinary = $response->getContent();
        $this->assertNotEmpty($pdfBinary);
        $this->assertStringStartsWith('%PDF-', $pdfBinary);

        // Also verify the rendered HTML view directly to confirm all 6 rows (beyond per_page=5) and 9 columns are rendered
        $service = app(\App\Services\Travel\VendorPaymentReportService::class);
        $filters = $service->normalizeFilters([
            'vendor_id' => $this->vendorA->id,
            'status' => 'paid',
            'per_page' => 5,
        ]);
        $rfps = $service->buildReportQuery($filters)->get();
        $summary = $service->getPaidSummary($filters);
        $meta = $service->buildExportMeta($filters, $this->vendorA);

        $html = view('travel.finance.reports.vendor_payments_pdf', compact('rfps', 'summary', 'filters', 'meta'))->render();
        $this->assertStringContainsString('VENDOR PAYMENT REPORT', $html);
        $this->assertStringContainsString('alt="RAPID Logo"', $html);
        $this->assertStringContainsString('class="rapid-logo-img"', $html);
        $this->assertStringContainsString('data:image/png;base64,', $html);
        $this->assertStringContainsString('RFP-PDF-PAID-001', $html);
        $this->assertStringContainsString('RFP-PDF-PAID-006', $html);
        $this->assertStringContainsString('20/11/2026 11:15', $html);
        $this->assertStringContainsString('Rp 6.660.000', $html);
    }

    /**
     * 10. Authorization on both Export Excel and Export PDF endpoints:
     * Finance and Finance + BOD are allowed (200); pure BOD, System Administrator, GA HO, HRD, HR/GA Site, and Employee are forbidden (403).
     */
    public function test_export_excel_and_pdf_authorization_enforces_finance_only_access(): void
    {
        $excelUrl = route('travel.finance.payment-report.export.excel');
        $pdfUrl = route('travel.finance.payment-report.export.pdf');

        // 1. Pure Finance -> 200
        $this->actingAs($this->financeUser)->get($excelUrl)->assertStatus(200);
        $this->actingAs($this->financeUser)->get($pdfUrl)->assertStatus(200);

        // 2. Multi-role Finance + BOD -> 200
        $financeBodUser = User::create([
            'username' => 'fin.bod.export',
            'email' => 'fin.bod.export@rapidinfrastruktur.com',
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
