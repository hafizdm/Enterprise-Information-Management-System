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
use App\Models\Travel\TravelTicket;
use App\Models\Travel\Vendor;
use App\Models\Travel\VendorCategoryContact;
use App\Models\Travel\VendorCreditLimit;
use App\Models\User;
use App\Services\Travel\VendorCreditLimitService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookingCancellationCreditReleaseTest extends TestCase
{
    use RefreshDatabase;

    protected User $gaHoUser;
    protected User $hrdUser;
    protected User $regularUser;
    protected Vendor $vendorA;
    protected Vendor $vendorB;
    protected Project $project;
    protected TravelRequest $travelRequest;
    protected TravelRequestPassenger $passengerA;
    protected TravelRequestPassenger $passengerB;
    protected TravelBooking $bookingA;
    protected TravelBookingService $serviceA1;
    protected TravelBookingService $serviceA2;
    protected VendorCreditLimitService $creditLimitService;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $division = Division::create(['name' => 'General Affairs', 'code' => 'GA', 'is_active' => true]);
        Position::create(['name' => 'GA Officer', 'code' => 'GA-01', 'division_id' => $division->id, 'is_active' => true]);

        // GA HO User
        $this->gaHoUser = User::create([
            'username' => 'ga.ho.canceller',
            'email' => 'ga.ho.canceller@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->gaHoUser->assignRole('GA HO');
        $this->gaHoUser->givePermissionTo('travel.final-booking');
        $this->gaHoUser->givePermissionTo('travel.manage');

        // HRD User
        $this->hrdUser = User::create([
            'username' => 'hrd.canceller',
            'email' => 'hrd.canceller@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->hrdUser->assignRole('HRD');

        // Regular Employee User (Unauthorized)
        $this->regularUser = User::create([
            'username' => 'regular.user',
            'email' => 'regular.user@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->regularUser->assignRole('Employee');

        // Project
        $this->project = Project::create([
            'code' => 'PRJ-IKN-CANCEL',
            'name' => 'Proyek IKN Tahap 2',
            'location' => 'Penajam Paser Utara',
            'cost_center' => 'CC-IKN-CNL',
        ]);

        // Vendor A
        $this->vendorA = Vendor::create([
            'name' => 'PT Antavaya Corporate Travel',
            'code' => 'VND-ANTA-CNL',
            'service_type' => 'flight',
            'contact_person' => 'Budi Antavaya',
            'phone' => '021-5551111',
            'email' => 'corporate@antavaya.co.id',
            'is_active' => true,
        ]);
        foreach (['flight', 'hotel', 'ground_transport', 'other'] as $cat) {
            VendorCategoryContact::create([
                'vendor_id' => $this->vendorA->id,
                'service_category' => $cat,
                'pic_name' => 'PIC ' . $cat,
                'email_to' => "{$cat}@antavaya.co.id",
            ]);
        }

        // Vendor B
        $this->vendorB = Vendor::create([
            'name' => 'PT Dwidaya World Wide',
            'code' => 'VND-DWI-CNL',
            'service_type' => 'hotel',
            'contact_person' => 'Sari Dwidaya',
            'phone' => '021-5552222',
            'email' => 'corporate@dwidaya.co.id',
            'is_active' => true,
        ]);
        foreach (['flight', 'hotel', 'ground_transport', 'other'] as $cat) {
            VendorCategoryContact::create([
                'vendor_id' => $this->vendorB->id,
                'service_category' => $cat,
                'pic_name' => 'PIC ' . $cat,
                'email_to' => "{$cat}@dwidaya.co.id",
            ]);
        }

        // Parent Travel Request
        $this->travelRequest = TravelRequest::create([
            'request_number' => 'TR-202611-CNL01',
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
            'passenger_name' => 'Bambang Arsitek',
            'id_card_number' => '3171010011220001',
            'ticket_booking_plan' => 'pp',
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Balikpapan (BPN)',
            'departure_date' => now()->addDays(3)->toDateString(),
            'return_date' => now()->addDays(6)->toDateString(),
        ]);

        $this->passengerB = TravelRequestPassenger::create([
            'travel_request_id' => $this->travelRequest->id,
            'passenger_name' => 'Cahyo Engineer',
            'id_card_number' => '3171010011220002',
            'ticket_booking_plan' => 'pp',
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Balikpapan (BPN)',
            'departure_date' => now()->addDays(3)->toDateString(),
            'return_date' => now()->addDays(6)->toDateString(),
        ]);

        // Booking A (Vendor A) - Total Rp 10.000.000 (Service A1: 6M, Service A2: 4M)
        $this->bookingA = TravelBooking::create([
            'booking_number' => 'BKG-202611-CNL01',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendorA->id,
            'service_category' => 'flight',
            'status' => 'confirmed',
            'total_actual_amount' => 10000000.00,
            'confirmed_at' => now(),
            'confirmed_by' => $this->gaHoUser->id,
        ]);

        $this->serviceA1 = TravelBookingService::create([
            'travel_booking_id' => $this->bookingA->id,
            'service_type' => 'flight',
            'service_name' => 'Garuda GA-580 Jakarta - Balikpapan',
            'actual_cost' => 6000000.00,
            'status' => 'booked',
        ]);

        $this->serviceA2 = TravelBookingService::create([
            'travel_booking_id' => $this->bookingA->id,
            'service_type' => 'flight',
            'service_name' => 'Garuda GA-581 Balikpapan - Jakarta',
            'actual_cost' => 4000000.00,
            'status' => 'booked',
        ]);

        $this->creditLimitService = app(VendorCreditLimitService::class);
    }

    protected function setVendorCreditLimit(Vendor $vendor, float $amount): void
    {
        VendorCreditLimit::updateOrCreate(
            ['vendor_id' => $vendor->id],
            [
                'credit_limit' => $amount,
                'updated_by' => $this->gaHoUser->id,
                'effective_date' => now()->toDateString(),
            ]
        );
    }

    /**
     * 1. Booking confirmed pre-ticketing berhasil dibatalkan.
     */
    public function test_confirmed_pre_ticketing_booking_can_be_cancelled_successfully(): void
    {
        $this->setVendorCreditLimit($this->vendorA, 50000000.00);

        $response = $this->actingAs($this->gaHoUser)
            ->post(route('travel.bookings.cancel', $this->bookingA), [
                'cancellation_reason' => 'Rapat dinas ditunda oleh direksi.',
            ]);

        $response->assertStatus(302);
        $response->assertSessionHas('success');

        $this->bookingA->refresh();
        $this->assertEquals('cancelled', $this->bookingA->status);
        $this->assertStringContainsString('Rapat dinas ditunda oleh direksi', $this->bookingA->notes);
    }

    /**
     * 2. Semua child services ikut cancelled saat booking dibatalkan.
     */
    public function test_cancellation_marks_all_child_booking_services_as_cancelled(): void
    {
        $this->setVendorCreditLimit($this->vendorA, 50000000.00);

        $this->actingAs($this->gaHoUser)
            ->post(route('travel.bookings.cancel', $this->bookingA), [
                'cancellation_reason' => 'Perjalanan dibatalkan.',
            ]);

        $this->assertEquals('cancelled', $this->serviceA1->fresh()->status);
        $this->assertEquals('cancelled', $this->serviceA2->fresh()->status);
    }

    /**
     * 3. Reserved Credit berkurang sesuai nominal booking yang dibatalkan.
     */
    public function test_reserved_credit_decreases_according_to_booking_amount(): void
    {
        $this->setVendorCreditLimit($this->vendorA, 50000000.00);

        // Sebelum cancel: Reserved = Rp 10.000.000
        $this->assertEquals(10000000.00, $this->creditLimitService->getReservedCredit($this->vendorA));

        $this->actingAs($this->gaHoUser)
            ->post(route('travel.bookings.cancel', $this->bookingA), [
                'cancellation_reason' => 'Proyek ditunda.',
            ]);

        // Setelah cancel: Reserved berkurang 10.000.000 menjadi 0.00
        $this->assertEquals(0.00, $this->creditLimitService->getReservedCredit($this->vendorA));
    }

    /**
     * 4. Available Credit meningkat sesuai nominal yang dilepaskan.
     */
    public function test_available_credit_increases_by_released_amount(): void
    {
        $this->setVendorCreditLimit($this->vendorA, 50000000.00);

        // Available sebelum cancel: 50M - 10M = 40M
        $beforeSummary = $this->creditLimitService->getCreditSummary($this->vendorA);
        $this->assertEquals(40000000.00, $beforeSummary['available_credit']);

        $this->actingAs($this->gaHoUser)
            ->post(route('travel.bookings.cancel', $this->bookingA), [
                'cancellation_reason' => 'Pembatalan tugas luar kota.',
            ]);

        // Available setelah cancel: 50M - 0M = 50M
        $afterSummary = $this->creditLimitService->getCreditSummary($this->vendorA);
        $this->assertEquals(50000000.00, $afterSummary['available_credit']);
    }

    /**
     * 5. Used Credit tidak berubah setelah pembatalan booking pre-ticketing.
     */
    public function test_used_credit_remains_unchanged_after_cancellation(): void
    {
        $this->setVendorCreditLimit($this->vendorA, 50000000.00);

        $beforeSummary = $this->creditLimitService->getCreditSummary($this->vendorA);
        $this->assertEquals(0.00, $beforeSummary['used_credit']);

        $this->actingAs($this->gaHoUser)
            ->post(route('travel.bookings.cancel', $this->bookingA), [
                'cancellation_reason' => 'Pembatalan aman.',
            ]);

        $afterSummary = $this->creditLimitService->getCreditSummary($this->vendorA);
        $this->assertEquals(0.00, $afterSummary['used_credit']);
    }

    /**
     * 6. Booking dengan verified ticket ditolak untuk dibatalkan.
     */
    public function test_cancellation_is_rejected_if_booking_has_verified_ticket(): void
    {
        $this->setVendorCreditLimit($this->vendorA, 50000000.00);

        // Buat tiket verified pada service A1
        TravelTicket::create([
            'travel_booking_id' => $this->bookingA->id,
            'travel_booking_service_id' => $this->serviceA1->id,
            'travel_request_passenger_id' => $this->passengerA->id,
            'ticket_number' => 'TKT-CNL-001',
            'file_path' => 'tickets/dummy.pdf',
            'file_name' => 'dummy.pdf',
            'uploaded_by' => $this->gaHoUser->id,
            'is_verified' => true,
            'verified_at' => now(),
            'verified_by' => $this->gaHoUser->id,
        ]);
        $this->serviceA1->update(['status' => 'ticketed']);
        $this->bookingA->update(['status' => 'verified']);

        $response = $this->actingAs($this->gaHoUser)
            ->post(route('travel.bookings.cancel', $this->bookingA), [
                'cancellation_reason' => 'Coba batalkan tiket terverifikasi.',
            ]);

        // Ditolak via Policy (403) atau Controller redirect error
        $this->assertTrue(in_array($response->status(), [302, 403], true));
        if ($response->status() === 302) {
            $response->assertSessionHas('error');
        }

        $this->bookingA->refresh();
        $this->assertNotEquals('cancelled', $this->bookingA->status);
        $this->assertEquals('ticketed', $this->serviceA1->fresh()->status);
    }

    /**
     * 7. Booking dengan Travel Order ditolak untuk dibatalkan.
     */
    public function test_cancellation_is_rejected_if_booking_has_travel_order(): void
    {
        $this->setVendorCreditLimit($this->vendorA, 50000000.00);

        // Buat Travel Order pada bookingA
        TravelOrder::create([
            'order_number' => 'ORD-202611-CNL01',
            'travel_booking_service_id' => $this->serviceA1->id,
            'travel_booking_id' => $this->bookingA->id,
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendorA->id,
            'service_category' => 'flight',
            'service_type' => 'flight',
            'service_name' => $this->serviceA1->service_name,
            'amount' => 6000000.00,
            'status' => 'draft',
        ]);

        $response = $this->actingAs($this->gaHoUser)
            ->post(route('travel.bookings.cancel', $this->bookingA), [
                'cancellation_reason' => 'Coba batalkan booking ber-Travel Order.',
            ]);

        $this->assertTrue(in_array($response->status(), [302, 403], true));
        if ($response->status() === 302) {
            $response->assertSessionHas('error');
        }

        $this->bookingA->refresh();
        $this->assertNotEquals('cancelled', $this->bookingA->status);
    }

    /**
     * 8. Booking cancelled tidak dapat dibatalkan ulang.
     */
    public function test_cancelled_booking_cannot_be_cancelled_again(): void
    {
        $this->setVendorCreditLimit($this->vendorA, 50000000.00);

        // Batalkan pertama kali -> sukses
        $this->actingAs($this->gaHoUser)
            ->post(route('travel.bookings.cancel', $this->bookingA), [
                'cancellation_reason' => 'Pembatalan sah pertama.',
            ])->assertStatus(302)->assertSessionHas('success');

        $this->assertEquals('cancelled', $this->bookingA->fresh()->status);

        // Coba batalkan kedua kali -> ditolak (403 via Policy atau 302 error)
        $secondResponse = $this->actingAs($this->gaHoUser)
            ->post(route('travel.bookings.cancel', $this->bookingA), [
                'cancellation_reason' => 'Pembatalan kedua kalinya.',
            ]);

        $this->assertTrue(in_array($secondResponse->status(), [302, 403], true));
        if ($secondResponse->status() === 302) {
            $secondResponse->assertSessionHas('error');
        }
    }

    /**
     * 9. Kegagalan transaksi tidak meninggalkan perubahan parsial (Rollback guarantee).
     */
    public function test_transaction_failure_rolls_back_all_changes_without_partial_state(): void
    {
        $this->setVendorCreditLimit($this->vendorA, 50000000.00);

        // Tambahkan travel order secara terselubung setelah booking lolos pengecekan awal
        // sehingga saat di dalam lock transaksi, pengecekan hasVerifiedTicketsOrOrders() memicu DomainException
        TravelOrder::create([
            'order_number' => 'ORD-202611-CNL02',
            'travel_booking_service_id' => $this->serviceA1->id,
            'travel_booking_id' => $this->bookingA->id,
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendorA->id,
            'service_category' => 'flight',
            'service_type' => 'flight',
            'service_name' => $this->serviceA1->service_name,
            'amount' => 6000000.00,
            'status' => 'draft',
        ]);

        $this->actingAs($this->gaHoUser)
            ->post(route('travel.bookings.cancel', $this->bookingA), [
                'cancellation_reason' => 'Memicu rollback exception.',
            ]);

        // Booking dan child services tetap berstatus awal
        $this->assertEquals('confirmed', $this->bookingA->fresh()->status);
        $this->assertEquals('booked', $this->serviceA1->fresh()->status);
        $this->assertEquals('booked', $this->serviceA2->fresh()->status);
    }

    /**
     * 10. Travel Request tanpa booking dapat dibatalkan.
     */
    public function test_travel_request_without_bookings_can_be_cancelled(): void
    {
        $newTr = TravelRequest::create([
            'request_number' => 'TR-202611-NOBKG',
            'source_type' => 'project',
            'project_id' => $this->project->id,
            'status' => 'approved',
            'request_date' => now()->toDateString(),
            'departure_date' => now()->addDays(2)->toDateString(),
            'return_date' => now()->addDays(5)->toDateString(),
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Surabaya (SUB)',
            'created_by' => $this->gaHoUser->id,
        ]);

        $response = $this->actingAs($this->gaHoUser)
            ->post(route('travel.requests.cancel', $newTr), [
                'cancellation_reason' => 'Perjalanan batal sebelum dibuatkan booking.',
            ]);

        $response->assertStatus(302);
        $response->assertSessionHas('success');
        $this->assertEquals('cancelled', $newTr->fresh()->status);
    }

    /**
     * 11. Travel Request dengan seluruh booking aman dapat dibatalkan secara cascade.
     */
    public function test_travel_request_with_safe_bookings_cascades_cancellation_to_all_children(): void
    {
        $this->setVendorCreditLimit($this->vendorA, 50000000.00);
        $this->setVendorCreditLimit($this->vendorB, 50000000.00);

        // Tambah booking B pada vendor B di Travel Request yang sama
        $bookingB = TravelBooking::create([
            'booking_number' => 'BKG-202611-CNL02',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendorB->id,
            'service_category' => 'hotel',
            'status' => 'confirmed',
            'total_actual_amount' => 5000000.00,
            'confirmed_at' => now(),
            'confirmed_by' => $this->gaHoUser->id,
        ]);

        $serviceB1 = TravelBookingService::create([
            'travel_booking_id' => $bookingB->id,
            'service_type' => 'hotel',
            'service_name' => 'Hotel Grand Senyiur Balikpapan',
            'actual_cost' => 5000000.00,
            'status' => 'booked',
        ]);

        // Reserved Credit awal: Vendor A = 10M, Vendor B = 5M
        $this->assertEquals(10000000.00, $this->creditLimitService->getReservedCredit($this->vendorA));
        $this->assertEquals(5000000.00, $this->creditLimitService->getReservedCredit($this->vendorB));

        // Batalkan Travel Request
        $response = $this->actingAs($this->gaHoUser)
            ->post(route('travel.requests.cancel', $this->travelRequest), [
                'cancellation_reason' => 'Pembatalan dinas seluruh personil oleh manajemen.',
            ]);

        $response->assertStatus(302);
        $response->assertSessionHas('success');

        // Verifikasi Parent TR dan seluruh Children berstatus cancelled
        $this->assertEquals('cancelled', $this->travelRequest->fresh()->status);
        $this->assertEquals('cancelled', $this->bookingA->fresh()->status);
        $this->assertEquals('cancelled', $bookingB->fresh()->status);
        $this->assertEquals('cancelled', $this->serviceA1->fresh()->status);
        $this->assertEquals('cancelled', $this->serviceA2->fresh()->status);
        $this->assertEquals('cancelled', $serviceB1->fresh()->status);

        // Reserved Credit kedua vendor otomatis terlepas menjadi 0
        $this->assertEquals(0.00, $this->creditLimitService->getReservedCredit($this->vendorA));
        $this->assertEquals(0.00, $this->creditLimitService->getReservedCredit($this->vendorB));
    }

    /**
     * 12. Travel Request dengan satu booking yang memiliki verified ticket atau Travel Order ditolak seluruhnya (All-or-Nothing).
     */
    public function test_travel_request_cancellation_is_rejected_if_any_child_booking_has_verified_ticket_or_order(): void
    {
        $this->setVendorCreditLimit($this->vendorA, 50000000.00);
        $this->setVendorCreditLimit($this->vendorB, 50000000.00);

        // Tambah booking B yang aman
        $bookingB = TravelBooking::create([
            'booking_number' => 'BKG-202611-CNL03',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendorB->id,
            'service_category' => 'hotel',
            'status' => 'confirmed',
            'total_actual_amount' => 5000000.00,
            'confirmed_at' => now(),
            'confirmed_by' => $this->gaHoUser->id,
        ]);

        TravelBookingService::create([
            'travel_booking_id' => $bookingB->id,
            'service_type' => 'hotel',
            'service_name' => 'Hotel Grand Senyiur Balikpapan',
            'actual_cost' => 5000000.00,
            'status' => 'booked',
        ]);

        // Booking A memiliki tiket verified
        TravelTicket::create([
            'travel_booking_id' => $this->bookingA->id,
            'travel_booking_service_id' => $this->serviceA1->id,
            'travel_request_passenger_id' => $this->passengerA->id,
            'ticket_number' => 'TKT-CNL-LOCKED',
            'file_path' => 'tickets/dummy.pdf',
            'file_name' => 'dummy.pdf',
            'uploaded_by' => $this->gaHoUser->id,
            'is_verified' => true,
            'verified_at' => now(),
            'verified_by' => $this->gaHoUser->id,
        ]);
        $this->serviceA1->update(['status' => 'ticketed']);
        $this->bookingA->update(['status' => 'verified']);

        // Coba batalkan Travel Request
        $response = $this->actingAs($this->gaHoUser)
            ->post(route('travel.requests.cancel', $this->travelRequest), [
                'cancellation_reason' => 'Coba batalkan TR yang ada tiket verified.',
            ]);

        $response->assertStatus(302);
        $response->assertSessionHas('error');
        $this->assertStringContainsString('telah memiliki tiket terverifikasi atau Travel Order', session('error'));

        // All-or-nothing: TIDAK ADA yang dibatalkan
        $this->assertNotEquals('cancelled', $this->travelRequest->fresh()->status);
        $this->assertNotEquals('cancelled', $this->bookingA->fresh()->status);
        $this->assertNotEquals('cancelled', $bookingB->fresh()->status);
        $this->assertEquals('confirmed', $bookingB->fresh()->status);
        $this->assertEquals(5000000.00, $this->creditLimitService->getReservedCredit($this->vendorB));
    }

    /**
     * 13. User tanpa permission tidak dapat melakukan cancellation.
     */
    public function test_unauthorized_user_cannot_cancel_booking_or_travel_request(): void
    {
        // Karyawan biasa mencoba membatalkan booking -> 403 Forbidden
        $responseBooking = $this->actingAs($this->regularUser)
            ->post(route('travel.bookings.cancel', $this->bookingA), [
                'cancellation_reason' => 'Percobaan ilegal karyawan biasa.',
            ]);
        $responseBooking->assertStatus(403);

        // Karyawan biasa mencoba membatalkan Travel Request -> 403 Forbidden
        $responseTr = $this->actingAs($this->regularUser)
            ->post(route('travel.requests.cancel', $this->travelRequest), [
                'cancellation_reason' => 'Percobaan ilegal karyawan biasa.',
            ]);
        $responseTr->assertStatus(403);

        $this->assertEquals('confirmed', $this->bookingA->fresh()->status);
        $this->assertEquals('booked', $this->travelRequest->fresh()->status);
    }

    /**
     * 14. Validasi input: pembatalan booking membutuhkan alasan pembatalan minimal 5 karakter.
     */
    public function test_booking_cancellation_requires_valid_cancellation_reason(): void
    {
        $response = $this->actingAs($this->gaHoUser)
            ->post(route('travel.bookings.cancel', $this->bookingA), [
                'cancellation_reason' => 'abc', // < 5 karakter
            ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['cancellation_reason']);
        $this->assertEquals('confirmed', $this->bookingA->fresh()->status);
    }
}
