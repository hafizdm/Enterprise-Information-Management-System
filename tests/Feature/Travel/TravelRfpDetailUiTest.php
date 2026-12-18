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
use App\Models\Travel\TravelTicket;
use App\Models\Travel\Vendor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TravelRfpDetailUiTest extends TestCase
{
    use RefreshDatabase;

    protected User $gaHoUser;
    protected User $financeUser;
    protected Employee $gaHoEmployee;
    protected Vendor $vendor;
    protected Project $project;
    protected TravelRequest $request;
    protected TravelBooking $booking;
    protected TravelBookingService $service;
    protected TravelTicket $ticket;
    protected TravelOrder $order1;
    protected TravelOrder $order2;
    protected TravelRfp $rfp;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $division = Division::create(['name' => 'General Operations', 'code' => 'GO', 'is_active' => true]);
        $position = Position::create(['name' => 'Officer', 'code' => 'GO-01', 'division_id' => $division->id, 'is_active' => true]);

        $this->project = Project::create([
            'name' => 'Proyek IKN Jembatan',
            'location' => 'Penajam Paser Utara',
            'cost_center' => 'CC-IKN-01',
        ]);

        // GA HO Employee dengan nama lengkap
        $this->gaHoEmployee = Employee::create([
            'user_id' => null,
            'full_name' => 'Hafizd Muhammad',
            'nik' => 'HO202206021',
            'email' => 'hafizd.muhammad@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'Male',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'employee_status' => 'Permanent',
        ]);

        $this->gaHoUser = User::create([
            'employee_id' => $this->gaHoEmployee->id,
            'username' => 'HO202206021',
            'email' => 'hafizd.muhammad@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->gaHoUser->assignRole('GA HO');

        $this->financeUser = User::create([
            'username' => 'finance_officer',
            'email' => 'finance@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->financeUser->assignRole('Finance');

        $this->vendor = Vendor::create([
            'name' => 'PT Panorama JTB Tours',
            'code' => 'VND-PANORAMA',
            'service_type' => 'flight',
            'bank_name' => 'Bank Mandiri',
            'bank_account_number' => '123-00-998877-6',
            'bank_account_holder' => 'PT Panorama JTB Tours',
            'is_active' => true,
        ]);

        $this->request = TravelRequest::create([
            'request_number' => 'TR-RFP-UI-001',
            'request_date' => now()->toDateString(),
            'project_id' => $this->project->id,
            'origin' => 'Jakarta',
            'destination' => 'Balikpapan',
            'departure_date' => now()->addDays(5)->toDateString(),
            'status' => 'approved',
            'source_type' => 'project',
            'created_by' => $this->gaHoUser->id,
        ]);

        $this->booking = TravelBooking::create([
            'booking_number' => 'BKG-GA-8899',
            'travel_request_id' => $this->request->id,
            'vendor_id' => $this->vendor->id,
            'status' => 'confirmed',
            'confirmed_by' => $this->gaHoUser->id,
            'total_cost' => 4500000,
        ]);

        $this->service = TravelBookingService::create([
            'travel_booking_id' => $this->booking->id,
            'service_type' => 'flight',
            'service_name' => 'Garuda GA-580 CGK-BPN',
            'actual_cost' => 2500000,
            'status' => 'ticketed',
        ]);

        $fakePdf = UploadedFile::fake()->create('ticket.pdf', 100, 'application/pdf');
        $storedTicket = $fakePdf->store('travel/tickets', 'local');

        $this->ticket = TravelTicket::create([
            'ticket_number' => '126-GA580-001',
            'travel_booking_id' => $this->booking->id,
            'travel_booking_service_id' => $this->service->id,
            'ticket_type' => 'flight_eticket',
            'file_path' => $storedTicket,
            'file_name' => 'ticket.pdf',
            'uploaded_by' => $this->gaHoUser->id,
            'uploaded_at' => now(),
            'is_verified' => true,
        ]);

        $this->order1 = TravelOrder::create([
            'order_number' => 'ORD-RFP-001',
            'travel_booking_service_id' => $this->service->id,
            'travel_booking_id' => $this->booking->id,
            'travel_request_id' => $this->request->id,
            'vendor_id' => $this->vendor->id,
            'travel_ticket_id' => $this->ticket->id,
            'service_category' => 'flight',
            'service_type' => 'flight',
            'service_name' => 'Garuda GA-580 CGK-BPN',
            'cost_center' => 'CC-IKN-01',
            'amount' => 2500000,
            'status' => 'draft',
        ]);

        $serviceHotel = TravelBookingService::create([
            'travel_booking_id' => $this->booking->id,
            'service_type' => 'hotel',
            'service_name' => 'Grand Jatra Hotel',
            'actual_cost' => 2000000,
            'status' => 'ticketed',
        ]);

        $this->order2 = TravelOrder::create([
            'order_number' => 'ORD-RFP-002',
            'travel_booking_service_id' => $serviceHotel->id,
            'travel_booking_id' => $this->booking->id,
            'travel_request_id' => $this->request->id,
            'vendor_id' => $this->vendor->id,
            'service_category' => 'hotel',
            'service_type' => 'hotel',
            'service_name' => 'Grand Jatra Hotel',
            'cost_center' => 'CC-IKN-01',
            'amount' => 2000000,
            'status' => 'draft',
        ]);

        $fakeInvoice = UploadedFile::fake()->create('invoice_panorama.pdf', 300, 'application/pdf');
        $invoicePath = $fakeInvoice->store('travel/invoices', 'local');

        $this->rfp = TravelRfp::create([
            'rfp_number' => 'RFP-202611-0088',
            'rfp_date' => now()->toDateString(),
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-PAN-8899',
            'invoice_file_path' => $invoicePath,
            'invoice_file_name' => 'invoice_panorama.pdf',
            'total_dpp' => 4500000,
            'vat_rate' => 0.0110,
            'vat_amount' => 49500,
            'total_expenses' => 4549500,
            'tax_config_snapshot' => [
                'tax_name' => 'PPN Pasal 4 ayat (1) huruf a UU HPP',
                'rate_percentage' => '1.1%',
                'formula' => 'round(total_dpp * vat_rate, 2)',
                'calculated_at' => now()->toIso8601String(),
            ],
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        TravelRfpOrder::create([
            'travel_rfp_id' => $this->rfp->id,
            'travel_order_id' => $this->order1->id,
            'dpp_amount' => 2500000,
        ]);

        TravelRfpOrder::create([
            'travel_rfp_id' => $this->rfp->id,
            'travel_order_id' => $this->order2->id,
            'dpp_amount' => 2000000,
        ]);

        $this->order1->update(['travel_rfp_id' => $this->rfp->id]);
        $this->order2->update(['travel_rfp_id' => $this->rfp->id]);
    }

    /**
     * 1. Nama pembuat RFP menampilkan nama lengkap Employee, bukan username atau ID.
     */
    public function test_rfp_creator_displays_employee_full_name_not_username(): void
    {
        $response = $this->actingAs($this->gaHoUser)->get(route('travel.rfps.show', $this->rfp));
        $response->assertStatus(200);

        // Menampilkan nama lengkap Employee
        $response->assertSee('oleh <strong>Hafizd Muhammad</strong>', false);
        // Tidak menampilkan username sebagai identitas pembuat
        $response->assertDontSee('oleh <strong>HO202206021</strong>', false);
    }

    /**
     * 2. Fallback "Tidak diketahui" jika user pembuat tidak terhubung ke Employee.
     */
    public function test_rfp_creator_fallback_when_employee_not_found(): void
    {
        $orphanUser = User::create([
            'username' => 'orphan_user',
            'email' => 'orphan@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $orphanUser->assignRole('GA HO');

        $this->rfp->update(['created_by' => $orphanUser->id]);

        $response = $this->actingAs($this->gaHoUser)->get(route('travel.rfps.show', $this->rfp));
        $response->assertStatus(200);
        $response->assertSee('oleh <strong>Tidak diketahui</strong>', false);
        $response->assertDontSee('oleh <strong>orphan_user</strong>', false);
    }

    /**
     * 3. Card Rincian Travel Order dan Perhitungan Pajak disatukan menjadi satu card:
     * "Rincian RFP & Tagihan" dengan lebar penuh (col-12).
     */
    public function test_unified_card_rincian_rfp_dan_tagihan_is_full_width(): void
    {
        $response = $this->actingAs($this->gaHoUser)->get(route('travel.rfps.show', $this->rfp));
        $response->assertStatus(200);

        $response->assertSee('Rincian RFP &amp; Tagihan', false);
        // Card berada di col-12
        $response->assertSee('col-12', false);
        // Tidak ada judul card terpisah yang lama
        $response->assertDontSee('Rincian Travel Order Tergabung');
    }

    /**
     * 4. Bagian A: Tabel berbentuk horizontal dengan 10 kolom berurutan.
     */
    public function test_travel_order_table_has_10_columns_in_exact_order(): void
    {
        $response = $this->actingAs($this->gaHoUser)->get(route('travel.rfps.show', $this->rfp));
        $response->assertStatus(200);

        $content = $response->getContent();
        $cols = [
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

        $prevPos = -1;
        foreach ($cols as $col) {
            $pos = strpos($content, $col);
            $this->assertNotFalse($pos, "Kolom '{$col}' tidak ditemukan di tabel");
            $this->assertGreaterThan($prevPos, $pos, "Urutan kolom '{$col}' tidak sesuai urutan yang ditentukan");
            $prevPos = $pos;
        }

        // Verifikasi data No. Tiket / Kode Booking
        $response->assertSee('126-GA580-001');
        $response->assertSee('BKG-GA-8899');

        // Verifikasi Order Price & DPP Aktual
        $response->assertSee('Rp 2.500.000');
        $response->assertSee('Rp 2.000.000');
    }

    /**
     * 5. Bagian B: Ringkasan Perhitungan Pajak & Tagihan dan Snapshot Konfigurasi Pajak berada di bawah tabel.
     */
    public function test_summary_and_tax_snapshot_below_table(): void
    {
        $response = $this->actingAs($this->gaHoUser)->get(route('travel.rfps.show', $this->rfp));
        $response->assertStatus(200);

        // Ringkasan Tagihan Nominal
        $response->assertSee('Ringkasan Tagihan');
        $response->assertSee('Total DPP:');
        $response->assertSee('Rp 4.500.000');
        $response->assertSee('VAT / PPN (1.1%):');
        $response->assertSee('Rp 49.500');
        $response->assertSee('TOTAL EXPENSES:');
        $response->assertSee('Rp 4.549.500');

        // Snapshot Konfigurasi Pajak Historis
        $response->assertSee('Snapshot Konfigurasi Pajak');
        $response->assertSee('PPN Pasal 4 ayat (1) huruf a UU HPP');
        $response->assertSee('1.1%');
        $response->assertSee('round(total_dpp * vat_rate, 2)');

        // Horizontal scrollbar styling terisolasi pada wrapper tabel
        $response->assertSee('overflow-x: auto; max-width: 100%;', false);
    }
}
