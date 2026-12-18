<?php

namespace Tests\Feature\Travel;

use App\Models\Division;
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
use App\Services\Travel\TravelRfpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TravelOrderStatusConsistencyTest extends TestCase
{
    use RefreshDatabase;

    protected User $hrdUser;
    protected User $gaHoUser;
    protected User $financeUser;
    protected Vendor $vendor;
    protected Project $project;
    protected TravelRequest $request;
    protected TravelBooking $booking;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $division = Division::create(['name' => 'General Operations', 'code' => 'GO', 'is_active' => true]);
        $position = Position::create(['name' => 'Officer', 'code' => 'GO-01', 'division_id' => $division->id, 'is_active' => true]);

        $this->hrdUser = User::create([
            'username' => 'hrd_officer',
            'email' => 'hrd@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->hrdUser->assignRole('HRD');

        $this->gaHoUser = User::create([
            'username' => 'gaho_officer',
            'email' => 'gaho@rapidinfrastruktur.com',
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

        $this->project = Project::create([
            'name' => 'Proyek IKN Jembatan',
            'location' => 'Penajam Paser Utara',
            'cost_center' => 'CC-IKN-01',
        ]);

        $this->vendor = Vendor::create([
            'name' => 'Vendor Panorama',
            'code' => 'VND-PAN',
            'service_type' => 'flight',
            'is_active' => true,
        ]);

        $this->request = TravelRequest::create([
            'request_number' => 'TR-SYNC-001',
            'request_date' => now()->toDateString(),
            'project_id' => $this->project->id,
            'origin' => 'Jakarta',
            'destination' => 'Balikpapan',
            'departure_date' => now()->addDays(3)->toDateString(),
            'status' => 'approved',
            'source_type' => 'project',
            'created_by' => $this->hrdUser->id,
        ]);

        $this->booking = TravelBooking::create([
            'booking_number' => 'BKG-SYNC-001',
            'travel_request_id' => $this->request->id,
            'vendor_id' => $this->vendor->id,
            'status' => 'confirmed',
            'confirmed_by' => $this->hrdUser->id,
            'total_cost' => 1000000,
        ]);
    }

    protected function createOrder(string $orderNumber, float $amount = 1000000): TravelOrder
    {
        $svc = TravelBookingService::create([
            'travel_booking_id' => $this->booking->id,
            'service_type' => 'flight',
            'service_name' => 'Garuda GA-501',
            'actual_cost' => $amount,
            'status' => 'ticketed',
        ]);

        return TravelOrder::create([
            'order_number' => $orderNumber,
            'travel_booking_service_id' => $svc->id,
            'travel_booking_id' => $this->booking->id,
            'travel_request_id' => $this->request->id,
            'vendor_id' => $this->vendor->id,
            'service_category' => 'flight',
            'service_type' => 'flight',
            'service_name' => 'Garuda GA-501',
            'cost_center' => $this->project->cost_center,
            'amount' => $amount,
            'status' => 'draft',
        ]);
    }

    /**
     * Kondisi 1: Travel Order tanpa RFP.
     * Index dan Detail keduanya menampilkan status operasional aslinya (DRAFT).
     */
    public function test_condition_1_order_without_rfp_displays_draft_consistently(): void
    {
        $order = $this->createOrder('ORD-SYNC-DRAFT-01');

        $this->assertNull($order->travel_rfp_id);
        $this->assertEquals('draft', $order->status);
        $this->assertEquals('DRAFT', $order->effective_status);

        // 1. Verifikasi Index
        $indexResp = $this->actingAs($this->hrdUser)->get(route('travel.orders.index', ['search' => 'ORD-SYNC-DRAFT-01']));
        $indexResp->assertStatus(200);
        $indexResp->assertSee('ORD-SYNC-DRAFT-01');
        $indexResp->assertSee('DRAFT');

        // 2. Verifikasi Detail
        $detailResp = $this->actingAs($this->hrdUser)->get(route('travel.orders.show', $order));
        $detailResp->assertStatus(200);
        $detailResp->assertSee('ORD-SYNC-DRAFT-01');
        $detailResp->assertSee('DRAFT');
        $detailResp->assertSee('Status Travel Order');
        $detailResp->assertDontSee('Status Order Asli');
        $detailResp->assertDontSee('Status Operasional Asli');
        $detailResp->assertSee('Belum ditagihkan dalam RFP Vendor');

        // 3. Verifikasi Filter Index
        $filterDraftResp = $this->actingAs($this->hrdUser)->get(route('travel.orders.index', ['status' => 'draft', 'search' => 'ORD-SYNC-DRAFT-01']));
        $filterDraftResp->assertSee('ORD-SYNC-DRAFT-01');
        $filterDraftResp->assertSee('Total: 1 order');

        $filterUnpaidResp = $this->actingAs($this->hrdUser)->get(route('travel.orders.index', ['status' => 'unpaid', 'search' => 'ORD-SYNC-DRAFT-01']));
        $filterUnpaidResp->assertSee('Total: 0 order');

        $filterPaidResp = $this->actingAs($this->hrdUser)->get(route('travel.orders.index', ['status' => 'paid', 'search' => 'ORD-SYNC-DRAFT-01']));
        $filterPaidResp->assertSee('Total: 0 order');
    }

    /**
     * Kondisi 2: Travel Order dengan RFP UNPAID.
     * Index dan Detail keduanya menampilkan UNPAID.
     * Tidak ada label 'Status Order Asli' dan tidak ada status 'DRAFT' yang membingungkan.
     */
    public function test_condition_2_order_with_unpaid_rfp_displays_unpaid_consistently(): void
    {
        $order = $this->createOrder('ORD-SYNC-UNPAID-01');

        $rfp = TravelRfp::create([
            'rfp_number' => 'RFP-SYNC-UNPAID-01',
            'rfp_date' => now()->toDateString(),
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-SYNC-UNPAID-01',
            'total_dpp' => 1000000,
            'vat_rate' => 0.11,
            'vat_amount' => 110000,
            'total_expenses' => 1110000,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        TravelRfpOrder::create([
            'travel_rfp_id' => $rfp->id,
            'travel_order_id' => $order->id,
            'dpp_amount' => 1000000,
        ]);

        $order->update([
            'travel_rfp_id' => $rfp->id,
            'rfp_number' => $rfp->rfp_number,
            'invoice_number' => $rfp->invoice_number,
        ]);

        // DB status tetap 'draft', tetapi effective_status adalah 'UNPAID'
        $order->refresh();
        $this->assertEquals('draft', $order->status);
        $this->assertEquals('UNPAID', $order->effective_status);

        // 1. Verifikasi Index
        $indexResp = $this->actingAs($this->hrdUser)->get(route('travel.orders.index', ['search' => 'ORD-SYNC-UNPAID-01']));
        $indexResp->assertStatus(200);
        $indexResp->assertSee('ORD-SYNC-UNPAID-01');
        $indexResp->assertSee('UNPAID');

        // 2. Verifikasi Detail
        $detailResp = $this->actingAs($this->hrdUser)->get(route('travel.orders.show', $order));
        $detailResp->assertStatus(200);
        $detailResp->assertSee('ORD-SYNC-UNPAID-01');
        $detailResp->assertSee('UNPAID');
        $detailResp->assertSee('Status Travel Order');
        $detailResp->assertSee('RFP-SYNC-UNPAID-01');
        $detailResp->assertSee('INV-SYNC-UNPAID-01');
        // Tidak menampilkan label lama yang membingungkan
        $detailResp->assertDontSee('Status Order Asli');
        $detailResp->assertDontSee('Status Operasional Asli');

        // 3. Verifikasi Filter Index
        $filterUnpaidResp = $this->actingAs($this->hrdUser)->get(route('travel.orders.index', ['status' => 'unpaid', 'search' => 'ORD-SYNC-UNPAID-01']));
        $filterUnpaidResp->assertSee('ORD-SYNC-UNPAID-01');
        $filterUnpaidResp->assertSee('Total: 1 order');

        $filterDraftResp = $this->actingAs($this->hrdUser)->get(route('travel.orders.index', ['status' => 'draft', 'search' => 'ORD-SYNC-UNPAID-01']));
        $filterDraftResp->assertSee('Total: 0 order');

        $filterPaidResp = $this->actingAs($this->hrdUser)->get(route('travel.orders.index', ['status' => 'paid', 'search' => 'ORD-SYNC-UNPAID-01']));
        $filterPaidResp->assertSee('Total: 0 order');
    }

    /**
     * Kondisi 3: Travel Order dengan RFP PAID.
     * Index dan Detail keduanya menampilkan PAID.
     * Tidak ada label 'Status Order Asli' dan tidak ada status 'DRAFT' yang membingungkan.
     */
    public function test_condition_3_order_with_paid_rfp_displays_paid_consistently(): void
    {
        $order = $this->createOrder('ORD-SYNC-PAID-01');

        $rfp = TravelRfp::create([
            'rfp_number' => 'RFP-SYNC-PAID-01',
            'rfp_date' => now()->toDateString(),
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-SYNC-PAID-01',
            'total_dpp' => 1000000,
            'vat_rate' => 0.11,
            'vat_amount' => 110000,
            'total_expenses' => 1110000,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        TravelRfpOrder::create([
            'travel_rfp_id' => $rfp->id,
            'travel_order_id' => $order->id,
            'dpp_amount' => 1000000,
        ]);

        $order->update([
            'travel_rfp_id' => $rfp->id,
            'rfp_number' => $rfp->rfp_number,
            'invoice_number' => $rfp->invoice_number,
        ]);

        // Finance melakukan konfirmasi pembayaran (Mark as Paid) via service
        $rfpService = app(TravelRfpService::class);
        $rfpService->markAsPaid($rfp, $this->financeUser, 'Lunas transfer Bank Mandiri');

        $order->refresh();
        $this->assertEquals('draft', $order->status); // DB status tetap 'draft'
        $this->assertEquals('PAID', $order->effective_status); // Effective status adalah 'PAID'

        // 1. Verifikasi Index
        $indexResp = $this->actingAs($this->hrdUser)->get(route('travel.orders.index', ['search' => 'ORD-SYNC-PAID-01']));
        $indexResp->assertStatus(200);
        $indexResp->assertSee('ORD-SYNC-PAID-01');
        $indexResp->assertSee('PAID');

        // 2. Verifikasi Detail
        $detailResp = $this->actingAs($this->hrdUser)->get(route('travel.orders.show', $order));
        $detailResp->assertStatus(200);
        $detailResp->assertSee('ORD-SYNC-PAID-01');
        $detailResp->assertSee('PAID');
        $detailResp->assertSee('Status Travel Order');
        $detailResp->assertSee('RFP-SYNC-PAID-01');
        $detailResp->assertSee('INV-SYNC-PAID-01');
        // Tidak menampilkan label lama atau status DRAFT
        $detailResp->assertDontSee('Status Order Asli');
        $detailResp->assertDontSee('Status Operasional Asli');

        // 3. Verifikasi Filter Index
        $filterPaidResp = $this->actingAs($this->hrdUser)->get(route('travel.orders.index', ['status' => 'paid', 'search' => 'ORD-SYNC-PAID-01']));
        $filterPaidResp->assertSee('ORD-SYNC-PAID-01');
        $filterPaidResp->assertSee('Total: 1 order');

        $filterDraftResp = $this->actingAs($this->hrdUser)->get(route('travel.orders.index', ['status' => 'draft', 'search' => 'ORD-SYNC-PAID-01']));
        $filterDraftResp->assertSee('Total: 0 order');

        $filterUnpaidResp = $this->actingAs($this->hrdUser)->get(route('travel.orders.index', ['status' => 'unpaid', 'search' => 'ORD-SYNC-PAID-01']));
        $filterUnpaidResp->assertSee('Total: 0 order');
    }
}
