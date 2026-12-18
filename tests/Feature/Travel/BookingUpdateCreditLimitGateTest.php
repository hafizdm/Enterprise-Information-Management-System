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
use App\Models\Travel\TravelTicket;
use App\Models\Travel\Vendor;
use App\Models\Travel\VendorCategoryContact;
use App\Models\Travel\VendorCreditLimit;
use App\Models\User;
use App\Services\Travel\VendorCreditLimitService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookingUpdateCreditLimitGateTest extends TestCase
{
    use RefreshDatabase;

    protected User $gaHoUser;
    protected User $financeUser;
    protected Vendor $vendor;
    protected Project $project;
    protected TravelRequest $travelRequest;
    protected TravelRequestPassenger $passengerA;
    protected TravelRequestPassenger $passengerB;
    protected TravelBooking $booking;
    protected TravelBookingService $serviceA;
    protected TravelBookingService $serviceB;
    protected VendorCreditLimitService $creditLimitService;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $division = Division::create(['name' => 'General Affairs', 'code' => 'GA', 'is_active' => true]);
        Position::create(['name' => 'GA Officer', 'code' => 'GA-01', 'division_id' => $division->id, 'is_active' => true]);

        $this->gaHoUser = User::create([
            'username' => 'ga.ho.updater',
            'email' => 'ga.ho.updater@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->gaHoUser->assignRole('GA HO');
        $this->gaHoUser->givePermissionTo('travel.final-booking');
        $this->gaHoUser->givePermissionTo('travel.manage');

        $this->financeUser = User::create([
            'username' => 'finance.updater',
            'email' => 'finance.updater@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->financeUser->assignRole('Finance');

        $this->project = Project::create([
            'code' => 'PRJ-IKN-UPD',
            'name' => 'Proyek Bandara VVIP IKN',
            'location' => 'Penajam Paser Utara',
            'cost_center' => 'CC-IKN-UPD',
        ]);

        $this->vendor = Vendor::create([
            'name' => 'PT Antavaya Corporate Travel',
            'code' => 'VND-ANTA-UPD',
            'service_type' => 'flight',
            'contact_person' => 'Budi Antavaya',
            'phone' => '021-5551111',
            'email' => 'corporate@antavaya.co.id',
            'is_active' => true,
        ]);

        foreach (['flight', 'hotel', 'ground_transport', 'other'] as $cat) {
            VendorCategoryContact::create([
                'vendor_id' => $this->vendor->id,
                'service_category' => $cat,
                'pic_name' => 'PIC ' . $cat,
                'email_to' => "{$cat}@antavaya.co.id",
            ]);
        }

        $this->travelRequest = TravelRequest::create([
            'request_number' => 'TR-202611-UPD01',
            'source_type' => 'project',
            'project_id' => $this->project->id,
            'status' => 'booked',
            'request_date' => now()->toDateString(),
            'departure_date' => now()->addDays(3)->toDateString(),
            'return_date' => now()->addDays(6)->toDateString(),
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Balikpapan (BPN)',
            'created_by' => $this->gaHoUser->id,
        ]);

        $this->passengerA = TravelRequestPassenger::create([
            'travel_request_id' => $this->travelRequest->id,
            'passenger_name' => 'Ahmad Engineer',
            'id_card_number' => '3171010011223344',
            'ticket_booking_plan' => 'pp',
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Balikpapan (BPN)',
            'departure_date' => now()->addDays(3)->toDateString(),
            'return_date' => now()->addDays(6)->toDateString(),
        ]);

        $this->passengerB = TravelRequestPassenger::create([
            'travel_request_id' => $this->travelRequest->id,
            'passenger_name' => 'Bambang Supervisor',
            'id_card_number' => '3171010011223355',
            'ticket_booking_plan' => 'pp',
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Balikpapan (BPN)',
            'departure_date' => now()->addDays(3)->toDateString(),
            'return_date' => now()->addDays(6)->toDateString(),
        ]);

        // Base booking with 2 services @ Rp 5.000.000 = Rp 10.000.000 total
        $this->booking = TravelBooking::create([
            'booking_number' => 'BK-FLI-202611-0099',
            'booking_type' => 'departure',
            'service_category' => 'flight',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'status' => 'confirmed',
            'total_actual_amount' => 10000000.00,
            'confirmed_at' => now(),
            'confirmed_by' => $this->gaHoUser->id,
            'notes' => 'Catatan awal booking',
        ]);

        $this->serviceA = TravelBookingService::create([
            'travel_booking_id' => $this->booking->id,
            'service_type' => 'flight',
            'trip_segment' => 'departure',
            'service_name' => 'Garuda GA-501',
            'flight_number' => 'GA-501',
            'service_date' => now()->addDays(3)->toDateString(),
            'actual_cost' => 5000000.00,
            'status' => 'booked',
        ]);
        $this->serviceA->passengers()->sync([$this->passengerA->id]);

        $this->serviceB = TravelBookingService::create([
            'travel_booking_id' => $this->booking->id,
            'service_type' => 'flight',
            'trip_segment' => 'departure',
            'service_name' => 'Garuda GA-501',
            'flight_number' => 'GA-501',
            'service_date' => now()->addDays(3)->toDateString(),
            'actual_cost' => 5000000.00,
            'status' => 'booked',
        ]);
        $this->serviceB->passengers()->sync([$this->passengerB->id]);

        $this->creditLimitService = app(VendorCreditLimitService::class);
    }

    /**
     * Helper to set vendor credit limit.
     */
    protected function setVendorCreditLimit(float $limit): VendorCreditLimit
    {
        return VendorCreditLimit::updateOrCreate(
            ['vendor_id' => $this->vendor->id],
            [
                'credit_limit' => $limit,
                'effective_date' => now()->toDateString(),
                'updated_by' => $this->financeUser->id,
                'notes' => 'Limit Operasional',
            ]
        );
    }

    /**
     * Helper to build update payload.
     */
    protected function buildUpdatePayload(float $costA, float $costB, ?string $notes = null, ?string $flightNo = 'GA-501'): array
    {
        return [
            'notes' => $notes ?? $this->booking->notes,
            'services' => [
                [
                    'id' => $this->serviceA->id,
                    'service_type' => 'flight',
                    'trip_segment' => 'departure',
                    'service_name' => 'Garuda GA-501',
                    'flight_number' => $flightNo,
                    'service_date' => now()->addDays(3)->toDateString(),
                    'actual_cost' => $costA,
                    'passenger_ids' => [$this->passengerA->id],
                ],
                [
                    'id' => $this->serviceB->id,
                    'service_type' => 'flight',
                    'trip_segment' => 'departure',
                    'service_name' => 'Garuda GA-501',
                    'flight_number' => $flightNo,
                    'service_date' => now()->addDays(3)->toDateString(),
                    'actual_cost' => $costB,
                    'passenger_ids' => [$this->passengerB->id],
                ],
            ],
        ];
    }

    /**
     * 1. Harga booking tidak berubah: perubahan lain yang diizinkan tetap dapat disimpan tanpa validasi kenaikan kredit.
     */
    public function test_booking_price_unchanged_allows_other_updates(): void
    {
        // Plafon Rp 10M, Reserved saat ini Rp 10M, Available Credit = 0.
        $this->setVendorCreditLimit(10000000.00);

        $summaryBefore = $this->creditLimitService->getCreditSummary($this->vendor);
        $this->assertEquals(0.00, $summaryBefore['available_credit']);

        // Update catatan dan nomor penerbangan tanpa mengubah nominal harga (5M + 5M = 10M)
        $payload = $this->buildUpdatePayload(5000000.00, 5000000.00, 'Catatan diperbarui GA HO', 'GA-999');

        $response = $this->actingAs($this->gaHoUser)
            ->put(route('travel.bookings.update', $this->booking), $payload);

        $response->assertStatus(302);
        $response->assertSessionHas('success');

        $this->booking->refresh();
        $this->assertEquals('Catatan diperbarui GA HO', $this->booking->notes);
        $this->assertEquals(10000000.00, $this->booking->total_actual_amount);
        $this->assertEquals('GA-999', $this->serviceA->fresh()->flight_number);
    }

    /**
     * 2. Harga booking diturunkan: berhasil dan Reserved Credit berkurang.
     */
    public function test_booking_price_decreased_succeeds_and_reduces_reserved_credit(): void
    {
        // Plafon Rp 50M. Booking awal Rp 10M. Reserved awal = Rp 10M, Available = Rp 40M.
        $this->setVendorCreditLimit(50000000.00);

        // Turunkan harga dari 10M ke 7M (3.5M + 3.5M)
        $payload = $this->buildUpdatePayload(3500000.00, 3500000.00);

        $response = $this->actingAs($this->gaHoUser)
            ->put(route('travel.bookings.update', $this->booking), $payload);

        $response->assertStatus(302);
        $response->assertSessionHas('success');

        $this->booking->refresh();
        $this->assertEquals(7000000.00, $this->booking->total_actual_amount);
        $this->assertEquals(3500000.00, $this->serviceA->fresh()->actual_cost);
        $this->assertEquals(3500000.00, $this->serviceB->fresh()->actual_cost);

        // Reserved Credit berkurang menjadi Rp 7M dan Available Credit bertambah menjadi Rp 43M
        $summaryAfter = $this->creditLimitService->getCreditSummary($this->vendor);
        $this->assertEquals(7000000.00, $summaryAfter['reserved_credit']);
        $this->assertEquals(43000000.00, $summaryAfter['available_credit']);
    }

    /**
     * 3. Harga booking dinaikkan dalam batas Available Credit: berhasil.
     */
    public function test_booking_price_increased_within_available_credit_succeeds(): void
    {
        // Plafon Rp 50M. Booking awal Rp 10M. Reserved awal = Rp 10M, Available = Rp 40M.
        $this->setVendorCreditLimit(50000000.00);

        // Naikkan harga dari 10M ke 16M (8M + 8M). Kenaikan = Rp 6M <= Rp 40M Available.
        $payload = $this->buildUpdatePayload(8000000.00, 8000000.00);

        $response = $this->actingAs($this->gaHoUser)
            ->put(route('travel.bookings.update', $this->booking), $payload);

        $response->assertStatus(302);
        $response->assertSessionHas('success');

        $this->booking->refresh();
        $this->assertEquals(16000000.00, $this->booking->total_actual_amount);
        $this->assertEquals(8000000.00, $this->serviceA->fresh()->actual_cost);
        $this->assertEquals(8000000.00, $this->serviceB->fresh()->actual_cost);

        // Reserved Credit menjadi Rp 16M dan Available Credit menjadi Rp 34M
        $summaryAfter = $this->creditLimitService->getCreditSummary($this->vendor);
        $this->assertEquals(16000000.00, $summaryAfter['reserved_credit']);
        $this->assertEquals(34000000.00, $summaryAfter['available_credit']);
    }

    /**
     * 4. Harga booking dinaikkan tepat sebesar Available Credit: berhasil.
     */
    public function test_booking_price_increased_exactly_by_available_credit_succeeds(): void
    {
        // Plafon Rp 25M. Booking awal Rp 10M. Reserved awal = Rp 10M, Available = Rp 15M.
        $this->setVendorCreditLimit(25000000.00);

        // Naikkan harga dari 10M ke 25M (12.5M + 12.5M). Kenaikan = Rp 15M == Available Rp 15M.
        $payload = $this->buildUpdatePayload(12500000.00, 12500000.00);

        $response = $this->actingAs($this->gaHoUser)
            ->put(route('travel.bookings.update', $this->booking), $payload);

        $response->assertStatus(302);
        $response->assertSessionHas('success');

        $this->booking->refresh();
        $this->assertEquals(25000000.00, $this->booking->total_actual_amount);

        // Reserved Credit = Rp 25M, Available Credit = Rp 0.00
        $summaryAfter = $this->creditLimitService->getCreditSummary($this->vendor);
        $this->assertEquals(25000000.00, $summaryAfter['reserved_credit']);
        $this->assertEquals(0.00, $summaryAfter['available_credit']);
    }

    /**
     * 5. Harga booking dinaikkan melebihi Available Credit: ditolak.
     */
    public function test_booking_price_increased_exceeding_available_credit_is_rejected(): void
    {
        // Plafon Rp 20M. Booking awal Rp 10M. Reserved awal = Rp 10M, Available = Rp 10M.
        $this->setVendorCreditLimit(20000000.00);

        // Coba naikkan harga dari 10M ke 25M (12.5M + 12.5M). Kenaikan = Rp 15M > Available Rp 10M.
        $payload = $this->buildUpdatePayload(12500000.00, 12500000.00);

        $response = $this->actingAs($this->gaHoUser)
            ->put(route('travel.bookings.update', $this->booking), $payload);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['credit_limit']);

        $errorMsg = session('errors')->first('credit_limit');
        $this->assertStringContainsString('Perubahan harga tidak dapat disimpan', $errorMsg);
        $this->assertStringContainsString('Rp 15.000.000', $errorMsg);
        $this->assertStringContainsString('Rp 10.000.000', $errorMsg);
        $this->assertStringContainsString('Kekurangan plafon: Rp 5.000.000', $errorMsg);
    }

    /**
     * 6. Penolakan tidak mengubah nilai booking maupun service.
     */
    public function test_rejection_leaves_booking_and_services_unchanged(): void
    {
        $this->setVendorCreditLimit(15000000.00); // Available = 15M - 10M = 5M

        // Coba naikkan harga ke 30M (kenaikan 20M > 5M)
        $payload = $this->buildUpdatePayload(15000000.00, 15000000.00);

        $this->actingAs($this->gaHoUser)
            ->put(route('travel.bookings.update', $this->booking), $payload);

        $this->booking->refresh();
        $this->assertEquals(10000000.00, $this->booking->total_actual_amount);
        $this->assertEquals(5000000.00, $this->serviceA->fresh()->actual_cost);
        $this->assertEquals(5000000.00, $this->serviceB->fresh()->actual_cost);

        // Reserved Credit tetap Rp 10M
        $summary = $this->creditLimitService->getCreditSummary($this->vendor);
        $this->assertEquals(10000000.00, $summary['reserved_credit']);
        $this->assertEquals(5000000.00, $summary['available_credit']);
    }

    /**
     * 7. Booking dengan verified ticket tidak dapat diubah.
     */
    public function test_booking_with_verified_ticket_cannot_be_updated(): void
    {
        $this->setVendorCreditLimit(50000000.00);

        // Tambahkan tiket terverifikasi pada serviceA
        TravelTicket::create([
            'travel_booking_id' => $this->booking->id,
            'travel_booking_service_id' => $this->serviceA->id,
            'travel_request_passenger_id' => $this->passengerA->id,
            'ticket_number' => 'TKT-1234567890',
            'file_path' => 'tickets/dummy.pdf',
            'file_name' => 'dummy.pdf',
            'uploaded_by' => $this->gaHoUser->id,
            'is_verified' => true,
            'verified_at' => now(),
            'verified_by' => $this->gaHoUser->id,
        ]);
        $this->serviceA->update(['status' => 'ticketed']);
        $this->booking->update(['status' => 'verified']);

        $payload = $this->buildUpdatePayload(6000000.00, 6000000.00);

        $response = $this->actingAs($this->gaHoUser)
            ->put(route('travel.bookings.update', $this->booking), $payload);

        $response->assertStatus(302);
        $response->assertSessionHas('error');
        $this->assertStringContainsString('Perubahan tidak diizinkan', session('error'));

        $this->booking->refresh();
        $this->assertEquals(10000000.00, $this->booking->total_actual_amount);
    }

    /**
     * 8. Booking yang sudah memiliki Travel Order tidak dapat diubah.
     */
    public function test_booking_with_travel_order_cannot_be_updated(): void
    {
        $this->setVendorCreditLimit(50000000.00);

        // Buat Travel Order resmi untuk serviceA
        TravelOrder::create([
            'order_number' => 'ORD-202611-0001',
            'travel_booking_service_id' => $this->serviceA->id,
            'travel_booking_id' => $this->booking->id,
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'service_category' => 'flight',
            'service_type' => 'flight',
            'service_name' => $this->serviceA->service_name,
            'amount' => 5000000.00,
            'status' => 'draft',
        ]);

        $payload = $this->buildUpdatePayload(7000000.00, 7000000.00);

        $response = $this->actingAs($this->gaHoUser)
            ->put(route('travel.bookings.update', $this->booking), $payload);

        $response->assertStatus(302);
        $response->assertSessionHas('error');
        $this->assertStringContainsString('Travel Order yang telah diterbitkan', session('error'));

        $this->booking->refresh();
        $this->assertEquals(10000000.00, $this->booking->total_actual_amount);
    }

    /**
     * 9. Vendor tanpa konfigurasi Credit Limit mengikuti perilaku kompatibilitas (diizinkan).
     */
    public function test_vendor_without_credit_limit_allows_price_adjustment(): void
    {
        // Pastikan tidak ada konfigurasi limit pada vendor
        $this->assertNull(VendorCreditLimit::where('vendor_id', $this->vendor->id)->first());

        // Naikkan harga secara bebas
        $payload = $this->buildUpdatePayload(15000000.00, 15000000.00);

        $response = $this->actingAs($this->gaHoUser)
            ->put(route('travel.bookings.update', $this->booking), $payload);

        $response->assertStatus(302);
        $response->assertSessionHas('success');

        $this->booking->refresh();
        $this->assertEquals(30000000.00, $this->booking->total_actual_amount);
        $this->assertEquals(15000000.00, $this->serviceA->fresh()->actual_cost);
    }

    /**
     * 10. Perubahan harga tidak mengubah perhitungan Used Credit.
     */
    public function test_booking_price_adjustment_does_not_affect_used_credit(): void
    {
        $this->setVendorCreditLimit(100000000.00);

        // Buat dummy unpaid RFP untuk vendor terkait senilai Rp 20M
        TravelRfp::create([
            'rfp_number' => 'RFP-202611-0001',
            'rfp_date' => now()->toDateString(),
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-001',
            'total_dpp' => 20000000.00,
            'vat_rate' => 0.11,
            'vat_amount' => 2200000.00,
            'total_expenses' => 22200000.00,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        $usedBefore = $this->creditLimitService->calculateUsedCredit($this->vendor);
        $this->assertEquals(20000000.00, $usedBefore);

        // Naikkan harga booking dari 10M ke 14M (kenaikan Rp 4M)
        $payload = $this->buildUpdatePayload(7000000.00, 7000000.00);
        $this->actingAs($this->gaHoUser)
            ->put(route('travel.bookings.update', $this->booking), $payload);

        // Used Credit harus tetap Rp 20M tidak berubah sama sekali
        $usedAfter = $this->creditLimitService->calculateUsedCredit($this->vendor);
        $this->assertEquals(20000000.00, $usedAfter);

        // Reserved Credit yang berubah (dari 10M ke 14M)
        $this->assertEquals(14000000.00, $this->creditLimitService->getReservedCredit($this->vendor));
        // Available Credit = 100M - 14M - 20M = 66M
        $this->assertEquals(66000000.00, $this->creditLimitService->calculateAvailableCredit($this->vendor));
    }
}
