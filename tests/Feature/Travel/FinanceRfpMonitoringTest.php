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
use App\Models\Travel\TravelRfpStatusHistory;
use App\Models\Travel\Vendor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FinanceRfpMonitoringTest extends TestCase
{
    use RefreshDatabase;

    protected User $financeUser;
    protected User $gaHoUser;
    protected User $hrdUser;
    protected User $siteUser;
    protected User $adminUser;
    protected Vendor $vendorA;
    protected Project $projectA;
    protected TravelRequest $travelRequestA;
    protected TravelBooking $bookingA;
    protected TravelOrder $order1;
    protected TravelOrder $order2;
    protected TravelRfp $rfpA;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $division = Division::create(['name' => 'Finance & Accounting', 'code' => 'FA', 'is_active' => true]);
        $position = Position::create(['name' => 'Finance Officer', 'code' => 'FA-01', 'division_id' => $division->id, 'is_active' => true]);

        // 1. Finance User
        $this->financeUser = User::create([
            'username' => 'finance.officer',
            'email' => 'finance.officer@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->financeUser->assignRole('Finance');

        // 2. GA HO User
        $this->gaHoUser = User::create([
            'username' => 'ga.ho.officer',
            'email' => 'ga.ho@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->gaHoUser->assignRole('GA HO');

        // 3. HRD User
        $this->hrdUser = User::create([
            'username' => 'hrd.manager',
            'email' => 'hrd@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->hrdUser->assignRole('HRD');

        // 4. Site User
        $this->siteUser = User::create([
            'username' => 'site.officer',
            'email' => 'site@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->siteUser->assignRole('HR/GA Site');

        // 5. Admin User
        $this->adminUser = User::create([
            'username' => 'admin.finance',
            'email' => 'admin.finance@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->adminUser->assignRole('System Administrator');

        // Project with Cost Center
        $this->projectA = Project::create([
            'name' => 'Proyek IKN Jembatan Pulau Balang',
            'location' => 'Penajam Paser Utara',
            'cost_center' => 'CC-IKN-01',
        ]);

        // Vendor
        $this->vendorA = Vendor::create([
            'name' => 'PT Panorama Tours Indonesia',
            'code' => 'VND-PANORAMA',
            'service_type' => 'flight',
            'is_active' => true,
            'bank_name' => 'Bank Mandiri',
            'bank_account_number' => '123-00-9876543-2',
            'bank_account_holder' => 'PT Panorama Tours Indonesia',
        ]);

        // Travel Request
        $this->travelRequestA = TravelRequest::create([
            'request_number' => 'TR-FIN-001',
            'request_date' => now()->toDateString(),
            'project_id' => $this->projectA->id,
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Balikpapan (BPN)',
            'departure_date' => now()->addDays(5)->toDateString(),
            'return_date' => now()->addDays(10)->toDateString(),
            'trip_type' => 'round_trip',
            'status' => 'approved',
            'source_type' => 'project',
            'created_by' => $this->financeUser->id,
        ]);

        TravelRequestPassenger::create([
            'travel_request_id' => $this->travelRequestA->id,
            'passenger_name' => 'Ahmad Fauzi Finance',
            'identity_number' => '3171012345678901',
            'gender' => 'male',
        ]);

        // Booking
        $this->bookingA = TravelBooking::create([
            'booking_number' => 'BKG-FIN-001',
            'travel_request_id' => $this->travelRequestA->id,
            'vendor_id' => $this->vendorA->id,
            'status' => 'confirmed',
            'confirmed_by' => $this->financeUser->id,
            'total_cost' => 5000000,
        ]);

        $service1 = TravelBookingService::create([
            'travel_booking_id' => $this->bookingA->id,
            'service_type' => 'flight',
            'service_name' => 'Garuda Indonesia GA-512',
            'category' => 'flight',
            'booking_reference' => 'REF-GA-101',
            'service_date' => now()->addDays(5),
            'actual_cost' => 3000000,
            'status' => 'ticketed',
        ]);

        $service2 = TravelBookingService::create([
            'travel_booking_id' => $this->bookingA->id,
            'service_type' => 'hotel',
            'service_name' => 'Hotel Novotel Balikpapan',
            'category' => 'hotel',
            'booking_reference' => 'REF-HTL-102',
            'service_date' => now()->addDays(5),
            'actual_cost' => 2000000,
            'status' => 'ticketed',
        ]);

        // Orders
        $this->order1 = TravelOrder::create([
            'order_number' => 'TO-FIN-001',
            'travel_booking_id' => $this->bookingA->id,
            'travel_booking_service_id' => $service1->id,
            'travel_request_id' => $this->travelRequestA->id,
            'vendor_id' => $this->vendorA->id,
            'service_type' => 'flight',
            'service_category' => 'flight',
            'service_name' => 'Garuda Indonesia GA-512',
            'cost_center' => 'CC-IKN-01',
            'amount' => 3000000,
            'status' => 'draft',
        ]);

        $this->order2 = TravelOrder::create([
            'order_number' => 'TO-FIN-002',
            'travel_booking_id' => $this->bookingA->id,
            'travel_booking_service_id' => $service2->id,
            'travel_request_id' => $this->travelRequestA->id,
            'vendor_id' => $this->vendorA->id,
            'service_type' => 'hotel',
            'service_category' => 'hotel',
            'service_name' => 'Hotel Novotel Balikpapan',
            'cost_center' => 'CC-IKN-01',
            'amount' => 2000000,
            'status' => 'draft',
        ]);

        // File invoice
        $invoiceFile = UploadedFile::fake()->create('invoice-vendor.pdf', 300, 'application/pdf');
        $filePath = $invoiceFile->store('travel/invoices', 'local');

        // Create RFP
        $this->rfpA = TravelRfp::create([
            'rfp_number' => 'RFP-FIN-2026-001',
            'rfp_date' => now()->toDateString(),
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-PAN-8899',
            'invoice_file_path' => $filePath,
            'invoice_file_name' => 'invoice-vendor.pdf',
            'total_dpp' => 5000000,
            'vat_rate' => 0.11,
            'vat_amount' => 550000,
            'total_expenses' => 5550000,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        // Pivot orders
        TravelRfpOrder::create([
            'travel_rfp_id' => $this->rfpA->id,
            'travel_order_id' => $this->order1->id,
            'dpp_amount' => 3000000,
        ]);

        TravelRfpOrder::create([
            'travel_rfp_id' => $this->rfpA->id,
            'travel_order_id' => $this->order2->id,
            'dpp_amount' => 2000000,
        ]);

        $this->order1->update(['travel_rfp_id' => $this->rfpA->id]);
        $this->order2->update(['travel_rfp_id' => $this->rfpA->id]);
    }

    /**
     * 1. Finance dapat membuka monitoring RFP & Invoice.
     */
    public function test_finance_can_access_monitoring_page(): void
    {
        $response = $this->actingAs($this->financeUser)->get(route('travel.finance.rfps.index'));

        $response->assertStatus(200);
        $response->assertSee('Finance — Monitoring RFP &amp; Invoice', false);
        $response->assertSee('RFP-FIN-2026-001');
        $response->assertSee('INV-PAN-8899');
        $response->assertSee('CC-IKN-01');
        $response->assertSee('PT Panorama Tours Indonesia');
        $response->assertSee('5.000.000');
        $response->assertSee('550.000');
        $response->assertSee('5.550.000');
        $response->assertSee('UNPAID');
    }

    /**
     * 2. Finance dapat melihat detail RFP.
     */
    public function test_finance_can_view_rfp_detail(): void
    {
        $response = $this->actingAs($this->financeUser)->get(route('travel.finance.rfps.show', $this->rfpA));

        $response->assertStatus(200);
        $response->assertSee('RFP-FIN-2026-001');
        $response->assertSee('INV-PAN-8899');
        $response->assertSee('PT Panorama Tours Indonesia');
        $response->assertSee('VND-PANORAMA');
        $response->assertSee('CC-IKN-01');
        $response->assertSee('5.000.000');
        $response->assertSee('550.000');
        $response->assertSee('5.550.000');
        $response->assertSee('TO-FIN-001');
        $response->assertSee('TO-FIN-002');
        $response->assertSee('Ahmad Fauzi Finance');
        $response->assertSee('Garuda Indonesia GA-512');
        $response->assertSee('Hotel Novotel Balikpapan');

        // Verifikasi struktur card terpadu dan 10 kolom tabel selaras dengan GA HO
        $response->assertSee('Rincian RFP &amp; Tagihan', false);
        $response->assertSee('No. Travel Order');
        $response->assertSee('No. Tiket / Kode Booking');
        $response->assertSee('Passenger');
        $response->assertSee('Route');
        $response->assertSee('Provider / Layanan');
        $response->assertSee('Type Layanan');
        $response->assertSee('Cost Center');
        $response->assertSee('Order Price');
        $response->assertSee('DPP Aktual');

        // Verifikasi ringkasan perhitungan dalam card yang sama
        $response->assertSee('Ringkasan Tagihan');
        $response->assertSee('Total DPP:');
        $response->assertSee('VAT / PPN (11%):');
        $response->assertSee('TOTAL EXPENSES:');

        // Verifikasi bagian audit dan aksi pembayaran
        $response->assertSee('Riwayat Perubahan Status &amp; Audit Pembayaran', false);
        $response->assertSee('Aksi Pembayaran Finance');
        $response->assertSee('markAsPaidDetailModal');
    }

    /**
     * Test layout alignment and 10 column sequence on Finance RFP detail table.
     */
    public function test_finance_rfp_detail_has_exact_10_columns_in_order(): void
    {
        $response = $this->actingAs($this->financeUser)->get(route('travel.finance.rfps.show', $this->rfpA));
        $response->assertStatus(200);

        $content = $response->getContent();

        $expectedHeaders = [
            '<th style="width: 45px;" class="text-center">No.</th>',
            '<th>No. Travel Order</th>',
            '<th>No. Tiket / Kode Booking</th>',
            '<th>Passenger</th>',
            '<th>Route</th>',
            '<th>Provider / Layanan</th>',
            '<th>Type Layanan</th>',
            '<th>Cost Center</th>',
            '<th class="text-end">Order Price</th>',
            '<th class="text-end">DPP Aktual</th>',
        ];

        $lastPos = 0;
        foreach ($expectedHeaders as $header) {
            $pos = strpos($content, $header, $lastPos);
            $this->assertNotFalse($pos, "Header [{$header}] tidak ditemukan setelah header sebelumnya.");
            $lastPos = $pos + strlen($header);
        }

        // Verifikasi scroll wrapper
        $this->assertStringContainsString('class="table-responsive" style="overflow-x: auto; max-width: 100%;"', $content);
    }

    /**
     * 3. Finance dapat mengunduh invoice jika tersedia.
     */
    public function test_finance_can_download_invoice(): void
    {
        $response = $this->actingAs($this->financeUser)->get(route('travel.rfps.invoice.download', $this->rfpA));

        $response->assertStatus(200);
        $response->assertHeader('content-disposition');
    }

    /**
     * 4. GA HO tidak dapat Mark as Paid (Forbidden 403).
     */
    public function test_ga_ho_cannot_mark_as_paid(): void
    {
        $response = $this->actingAs($this->gaHoUser)->post(route('travel.finance.rfps.mark-as-paid', $this->rfpA), [
            'notes' => 'Attempted payment by GA HO',
        ]);

        $response->assertStatus(403);
        $this->assertEquals('unpaid', $this->rfpA->fresh()->status);
    }

    /**
     * 5. HRD, HR/GA Site, GA HO, dan ADMIN tidak dapat membuka Finance Monitoring (Forbidden 403).
     */
    public function test_unauthorized_roles_cannot_access_finance_monitoring(): void
    {
        // 1. HRD cannot access
        $this->actingAs($this->hrdUser)->get(route('travel.finance.rfps.index'))->assertStatus(403);
        $this->actingAs($this->hrdUser)->get(route('travel.finance.rfps.show', $this->rfpA))->assertStatus(403);

        // 2. Site cannot access
        $this->actingAs($this->siteUser)->get(route('travel.finance.rfps.index'))->assertStatus(403);
        $this->actingAs($this->siteUser)->get(route('travel.finance.rfps.show', $this->rfpA))->assertStatus(403);

        // 3. GA HO cannot access Finance Monitoring
        $this->actingAs($this->gaHoUser)->get(route('travel.finance.rfps.index'))->assertStatus(403);
        $this->actingAs($this->gaHoUser)->get(route('travel.finance.rfps.show', $this->rfpA))->assertStatus(403);

        // 4. ADMIN cannot access Finance Monitoring or operational RFP
        $this->actingAs($this->adminUser)->get(route('travel.finance.rfps.index'))->assertStatus(403);
        $this->actingAs($this->adminUser)->get(route('travel.finance.rfps.show', $this->rfpA))->assertStatus(403);
        $this->actingAs($this->adminUser)->post(route('travel.finance.rfps.mark-as-paid', $this->rfpA))->assertStatus(403);
        $this->actingAs($this->adminUser)->get(route('travel.rfps.invoice.download', $this->rfpA))->assertStatus(403);
    }

    /**
     * 5b. Finance tidak dapat membuka route GA HO (travel.rfps.index, travel.rfps.create).
     */
    public function test_finance_cannot_access_ga_ho_rfp_management(): void
    {
        $this->actingAs($this->financeUser)->get(route('travel.rfps.index'))->assertStatus(403);
        $this->actingAs($this->financeUser)->get(route('travel.rfps.create'))->assertStatus(403);
    }

    /**
     * 6 & 7. Finance dapat mengonfirmasi pembayaran, tanggal dan user tercatat otomatis.
     */
    public function test_finance_can_mark_as_paid_and_records_user_and_timestamp(): void
    {
        $response = $this->actingAs($this->financeUser)->post(route('travel.finance.rfps.mark-as-paid', $this->rfpA), [
            'notes' => 'Pembayaran via Giro Mandiri #GIRO-99881',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $rfpFresh = $this->rfpA->fresh();
        $this->assertEquals('paid', $rfpFresh->status);
        $this->assertNotNull($rfpFresh->paid_at);
        $this->assertEquals($this->financeUser->id, $rfpFresh->paid_by);
    }

    /**
     * 8. Pembayaran tidak dapat dikonfirmasi dua kali pada RFP yang sudah PAID.
     */
    public function test_cannot_mark_as_paid_twice(): void
    {
        // First payment confirmation
        $this->actingAs($this->financeUser)->post(route('travel.finance.rfps.mark-as-paid', $this->rfpA), [
            'notes' => 'Pembayaran pertama',
        ]);
        $this->assertEquals('paid', $this->rfpA->fresh()->status);

        // Second payment attempt
        $secondResp = $this->actingAs($this->financeUser)->post(route('travel.finance.rfps.mark-as-paid', $this->rfpA), [
            'notes' => 'Percobaan pembayaran kedua',
        ]);

        $secondResp->assertStatus(403);
    }

    /**
     * 9. Riwayat pembayaran tercatat dalam tabel travel_rfp_status_histories.
     */
    public function test_payment_history_is_recorded(): void
    {
        $this->actingAs($this->financeUser)->post(route('travel.finance.rfps.mark-as-paid', $this->rfpA), [
            'notes' => 'Catatan audit Finance untuk pembayaran',
        ]);

        $this->assertDatabaseHas('travel_rfp_status_histories', [
            'travel_rfp_id' => $this->rfpA->id,
            'from_status' => 'unpaid',
            'to_status' => 'paid',
            'changed_by' => $this->financeUser->id,
            'notes' => 'Catatan audit Finance untuk pembayaran',
        ]);

        $this->assertCount(1, $this->rfpA->fresh()->statusHistories);
    }

    /**
     * 10 & 11. Status Travel Order Register mengikuti status RFP sementara status operasional asli tidak berubah.
     */
    public function test_travel_order_status_reflects_rfp_payment_while_operational_status_is_preserved(): void
    {
        // Sebelum bayar: RFP UNPAID -> effective_status UNPAID
        $this->assertEquals('unpaid', $this->rfpA->status);
        $this->assertEquals('draft', $this->order1->status);
        $this->assertEquals('UNPAID', $this->order1->effective_status);

        // Finance Mark as Paid
        $this->actingAs($this->financeUser)->post(route('travel.finance.rfps.mark-as-paid', $this->rfpA));

        // Sesudah bayar: RFP PAID -> effective_status PAID
        $this->assertEquals('paid', $this->rfpA->fresh()->status);
        $this->assertEquals('PAID', $this->order1->fresh()->effective_status);
        $this->assertEquals('PAID', $this->order2->fresh()->effective_status);

        // Operational status tetap 'draft' (tidak ditimpa permanen)
        $this->assertEquals('draft', $this->order1->fresh()->status);
        $this->assertEquals('draft', $this->order2->fresh()->status);
    }

    /**
     * 12. Filtering dan Server-Side Pagination pada Finance Monitoring.
     */
    public function test_finance_monitoring_filters_and_pagination(): void
    {
        for ($i = 2; $i <= 12; $i++) {
            TravelRfp::create([
                'rfp_number' => 'RFP-FIN-BATCH-' . str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                'rfp_date' => now()->toDateString(),
                'vendor_id' => $this->vendorA->id,
                'invoice_number' => 'INV-BATCH-' . $i,
                'total_dpp' => 1000000,
                'vat_rate' => 0.11,
                'vat_amount' => 110000,
                'total_expenses' => 1110000,
                'status' => $i % 2 === 0 ? 'unpaid' : 'paid',
                'created_by' => $this->gaHoUser->id,
            ]);
        }

        // Total RFPs = 12. Default per_page = 10
        $respDefault = $this->actingAs($this->financeUser)->get(route('travel.finance.rfps.index'));
        $respDefault->assertStatus(200);
        $respDefault->assertSee('Showing 1–10 of 12 records');

        // per_page = 5 with status filter
        $respPage5 = $this->actingAs($this->financeUser)->get(route('travel.finance.rfps.index', [
            'per_page' => 5,
            'status' => 'unpaid',
        ]));
        $respPage5->assertStatus(200);
        $respPage5->assertSee('per_page=5', false);
        $respPage5->assertSee('status=unpaid', false);

        // Filter by search
        $respSearch = $this->actingAs($this->financeUser)->get(route('travel.finance.rfps.index', [
            'search' => 'INV-PAN-8899',
        ]));
        $respSearch->assertStatus(200);
        $respSearch->assertSee('RFP-FIN-2026-001');
    }

    /**
     * 13. Finance RFP Monitoring displays actual paid_at for paid RFPs, '-' for unpaid/cancelled,
     * and 'Data tidak tersedia' if a paid RFP has null paid_at (never falls back to rfp_date).
     */
    public function test_finance_monitoring_table_displays_actual_paid_date_and_handles_all_statuses(): void
    {
        // Update existing rfpA to be paid on a date DIFFERENT from rfp_date
        $this->rfpA->update([
            'rfp_date' => '2026-11-01',
            'status' => 'paid',
            'paid_at' => '2026-11-18 14:35:00',
            'paid_by' => $this->financeUser->id,
        ]);

        // Unpaid RFP on 2026-11-02
        $unpaidRfp = TravelRfp::create([
            'rfp_number' => 'RFP-FIN-UNPAID-002',
            'rfp_date' => '2026-11-02',
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-UNPAID-002',
            'total_dpp' => 2000000,
            'vat_rate' => 0.11,
            'vat_amount' => 220000,
            'total_expenses' => 2220000,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        // Cancelled RFP on 2026-11-03
        $cancelledRfp = TravelRfp::create([
            'rfp_number' => 'RFP-FIN-CANCEL-003',
            'rfp_date' => '2026-11-03',
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-CANCEL-003',
            'total_dpp' => 1500000,
            'vat_rate' => 0.11,
            'vat_amount' => 165000,
            'total_expenses' => 1665000,
            'status' => 'cancelled',
            'created_by' => $this->gaHoUser->id,
        ]);

        // Legacy/corrupted Paid RFP with null paid_at on 2026-11-04
        $missingPaidAtRfp = TravelRfp::create([
            'rfp_number' => 'RFP-FIN-NOPAIDAT-004',
            'rfp_date' => '2026-11-04',
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-NOPAIDAT-004',
            'total_dpp' => 1000000,
            'vat_rate' => 0.11,
            'vat_amount' => 110000,
            'total_expenses' => 1110000,
            'status' => 'paid',
            'paid_at' => null,
            'created_by' => $this->gaHoUser->id,
        ]);

        $response = $this->actingAs($this->financeUser)->get(route('travel.finance.rfps.index'));
        $response->assertStatus(200);

        // Column header exists
        $response->assertSee('<th>RFP Date</th>', false);
        $response->assertSee('<th class="text-center">Payment Status</th>', false);
        $response->assertSee('<th class="text-center">Paid Date</th>', false);

        // Paid RFP shows rfp_date (01/11/2026) and actual paid_at (18/11/2026 14:35)
        $response->assertSee('01/11/2026');
        $response->assertSee('18/11/2026 14:35');
        $response->assertDontSee('01/11/2026 00:00');

        // Paid RFP with null paid_at shows 'Data tidak tersedia', NOT 04/11/2026 as paid date
        $response->assertSee('Data tidak tersedia');
    }

    /**
     * 14. Finance RFP Detail structured card displays Tanggal Pembayaran (paid_at) and Dikonfirmasi Oleh (Employee full_name).
     */
    public function test_finance_rfp_detail_displays_structured_paid_date_and_employee_full_name(): void
    {
        $division = Division::first();
        $position = Position::first();

        $financeEmployee = Employee::create([
            'user_id' => null,
            'full_name' => 'Rina Kartika Finance',
            'nik' => 'FIN2026001',
            'email' => 'rina.finance@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'Female',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'employee_status' => 'Permanent',
        ]);
        $this->financeUser->update(['employee_id' => $financeEmployee->id]);

        // 1. Unpaid state: structured fields show '-'
        $unpaidResp = $this->actingAs($this->financeUser)->get(route('travel.finance.rfps.show', $this->rfpA));
        $unpaidResp->assertStatus(200);
        $unpaidResp->assertSee('Tanggal Pembayaran');
        $unpaidResp->assertSee('Dikonfirmasi Oleh');
        $unpaidResp->assertDontSee('Rina Kartika Finance');

        // 2. Paid state with different rfp_date and paid_at
        $this->rfpA->update([
            'rfp_date' => '2026-11-05',
            'status' => 'paid',
            'paid_at' => '2026-11-20 09:15:00',
            'paid_by' => $this->financeUser->id,
        ]);

        $paidResp = $this->actingAs($this->financeUser)->get(route('travel.finance.rfps.show', $this->rfpA));
        $paidResp->assertStatus(200);
        $paidResp->assertSee('05/11/2026');
        $paidResp->assertSee('20/11/2026 09:15');
        $paidResp->assertSee('Rina Kartika Finance');
    }

    /**
     * 15. GA HO RFP Detail displays Employee full_name of payer and safe fallback when Employee is absent.
     */
    public function test_ga_ho_rfp_detail_displays_payer_employee_full_name_and_safe_fallback(): void
    {
        $division = Division::first();
        $position = Position::first();

        $financeEmployee = Employee::create([
            'user_id' => null,
            'full_name' => 'Bambang Wijaya Finance',
            'nik' => 'FIN2026002',
            'email' => 'bambang.finance@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'Male',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'employee_status' => 'Permanent',
        ]);
        $this->financeUser->update(['employee_id' => $financeEmployee->id]);

        $this->rfpA->update([
            'rfp_date' => '2026-11-01',
            'status' => 'paid',
            'paid_at' => '2026-11-19 16:40:00',
            'paid_by' => $this->financeUser->id,
        ]);

        $respWithEmployee = $this->actingAs($this->gaHoUser)->get(route('travel.rfps.show', $this->rfpA));
        $respWithEmployee->assertStatus(200);
        $respWithEmployee->assertSee('19/11/2026 16:40');
        $respWithEmployee->assertSee('oleh <strong>Bambang Wijaya Finance</strong>', false);
        $respWithEmployee->assertDontSee('oleh <strong>finance.officer</strong>', false);

        // Fallback when user has no employee record
        $this->financeUser->update(['employee_id' => null]);
        $respFallback = $this->actingAs($this->gaHoUser)->get(route('travel.rfps.show', $this->rfpA->fresh()));
        $respFallback->assertStatus(200);
        $respFallback->assertSee('oleh <strong>finance.officer</strong>', false);
    }

    /**
     * 16. Travel Order Detail displays RFP Tanggal Pembayaran when paid, '-' when unpaid/cancelled,
     * and preserves Travel Order operational status.
     */
    public function test_travel_order_detail_displays_rfp_paid_date_consistently(): void
    {
        // 1. When RFP is unpaid
        $this->rfpA->update([
            'rfp_date' => '2026-11-01',
            'status' => 'unpaid',
            'paid_at' => null,
        ]);

        $unpaidOrderResp = $this->actingAs($this->hrdUser)->get(route('travel.orders.show', $this->order1));
        $unpaidOrderResp->assertStatus(200);
        $unpaidOrderResp->assertSee('Tanggal Pembayaran: <strong>-</strong>', false);
        $this->assertEquals('draft', $this->order1->fresh()->status);

        // 2. When RFP is paid on 2026-11-21 11:20
        $this->rfpA->update([
            'status' => 'paid',
            'paid_at' => '2026-11-21 11:20:00',
            'paid_by' => $this->financeUser->id,
        ]);

        $paidOrderResp = $this->actingAs($this->hrdUser)->get(route('travel.orders.show', $this->order1));
        $paidOrderResp->assertStatus(200);
        $paidOrderResp->assertSee('Tanggal Pembayaran: <strong>21/11/2026 11:20</strong>', false);
        $this->assertEquals('draft', $this->order1->fresh()->status);
        $this->assertEquals('PAID', $this->order1->fresh()->effective_status);
    }
}
