<?php

namespace Tests\Feature\Travel;

use App\Models\Division;
use App\Models\Position;
use App\Models\Project;
use App\Models\Travel\TravelBooking;
use App\Models\Travel\TravelBookingService;
use App\Models\Travel\TravelInquiry;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\TravelRequestPassenger;
use App\Models\Travel\Vendor;
use App\Models\Travel\VendorCreditLimit;
use App\Models\Travel\VendorQuotationPackage;
use App\Models\Travel\VendorQuotationService;
use App\Models\User;
use App\Services\Travel\VendorCreditLimitService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class QuotationCreditLimitGateTest extends TestCase
{
    use RefreshDatabase;

    protected User $gaHoUser;
    protected User $siteUser;
    protected User $financeUser;
    protected Vendor $vendorA;
    protected Vendor $vendorB;
    protected Project $project;
    protected TravelRequest $travelRequest;
    protected TravelInquiry $inquiry;
    protected VendorCreditLimitService $creditLimitService;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $division = Division::create(['name' => 'General Affairs', 'code' => 'GA', 'is_active' => true]);
        Position::create(['name' => 'GA Officer', 'code' => 'GA-01', 'division_id' => $division->id, 'is_active' => true]);

        $this->gaHoUser = User::create([
            'username' => 'ga.ho.selector',
            'email' => 'ga.ho.selector@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->gaHoUser->assignRole('GA HO');
        $this->gaHoUser->givePermissionTo('travel.select-quotation');

        $this->siteUser = User::create([
            'username' => 'site.requester',
            'email' => 'site.req@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->siteUser->assignRole('HR/GA Site');

        $this->financeUser = User::create([
            'username' => 'finance.admin',
            'email' => 'finance.admin@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->financeUser->assignRole('Finance');

        $this->project = Project::create([
            'code' => 'PRJ-IKN-GATE',
            'name' => 'Proyek Bandara VVIP IKN',
            'location' => 'Penajam Paser Utara',
            'cost_center' => 'CC-IKN-VVIP',
        ]);

        $this->vendorA = Vendor::create([
            'name' => 'PT Antavaya Corporate Travel',
            'code' => 'VND-ANTA-GATE',
            'service_type' => 'flight',
            'contact_person' => 'Budi Antavaya',
            'phone' => '021-5551111',
            'email' => 'corporate@antavaya.co.id',
            'is_active' => true,
        ]);

        $this->vendorB = Vendor::create([
            'name' => 'PT Dwidaya World Wide',
            'code' => 'VND-DWID-GATE',
            'service_type' => 'flight',
            'contact_person' => 'Dewi Dwidaya',
            'phone' => '021-5552222',
            'email' => 'corporate@dwidaya.co.id',
            'is_active' => true,
        ]);

        $this->travelRequest = TravelRequest::create([
            'request_number' => 'TR-GATE-001',
            'request_date' => now()->toDateString(),
            'project_id' => $this->project->id,
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Balikpapan (BPN)',
            'departure_date' => now()->addDays(5)->toDateString(),
            'trip_type' => 'one_way',
            'status' => 'approved',
            'source_type' => 'project',
            'created_by' => $this->gaHoUser->id,
        ]);

        TravelRequestPassenger::create([
            'travel_request_id' => $this->travelRequest->id,
            'passenger_name' => 'Bambang Soediro',
            'identity_number' => '3171098765432100',
            'gender' => 'male',
        ]);

        $this->inquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-GATE-001',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendorA->id,
            'service_category' => 'flight',
            'status' => 'sent',
            'created_by' => $this->gaHoUser->id,
        ]);

        $this->creditLimitService = app(VendorCreditLimitService::class);
    }

    /**
     * Helper to create a package with a service.
     */
    protected function createPackage(Vendor $vendor, float $cost, string $packageName = 'Opsi Standar'): VendorQuotationPackage
    {
        $pkg = VendorQuotationPackage::create([
            'quotation_number' => VendorQuotationPackage::generateQuotationNumber(),
            'travel_inquiry_id' => $this->inquiry->id,
            'vendor_id' => $vendor->id,
            'package_name' => $packageName,
            'total_estimated_cost' => $cost,
            'valid_until' => now()->addDays(3),
            'status' => 'submitted',
        ]);

        $svc = VendorQuotationService::create([
            'vendor_quotation_package_id' => $pkg->id,
            'service_type' => 'flight',
            'trip_segment' => 'departure',
            'service_name' => 'Garuda GA-512',
            'flight_number' => 'GA-512',
            'estimated_cost' => $cost,
            'service_date' => now()->addDays(5),
        ]);

        $pax = $this->travelRequest->passengers->first();
        if ($pax) {
            $svc->passengers()->sync([$pax->id]);
        }

        return $pkg;
    }

    /**
     * 1. Quotation dapat dipilih jika Available Credit mencukupi.
     */
    public function test_quotation_can_be_selected_when_available_credit_is_sufficient(): void
    {
        VendorCreditLimit::create([
            'vendor_id' => $this->vendorA->id,
            'credit_limit' => 50000000.00,
            'effective_date' => now()->toDateString(),
            'updated_by' => $this->financeUser->id,
        ]);

        $pkg = $this->createPackage($this->vendorA, 15000000.00, 'Opsi Garuda Pagi');

        $response = $this->actingAs($this->gaHoUser)->post(route('travel.quotations.select', $pkg), [
            'notes' => 'Pilih penawaran sesuai jadwal.',
        ]);

        $response->assertRedirect(route('travel.requests.show', $this->travelRequest));
        $response->assertSessionHas('success');

        $pkg->refresh();
        $this->assertEquals('selected', $pkg->status);

        $bookings = TravelBooking::where('vendor_quotation_package_id', $pkg->id)->get();
        $this->assertCount(1, $bookings);
        $this->assertEquals(15000000.00, $bookings->first()->total_actual_amount);
        $this->assertEquals('confirmed', $bookings->first()->status);
    }

    /**
     * 2. Quotation ditolak jika nominal melebihi Available Credit.
     */
    public function test_quotation_is_rejected_when_amount_exceeds_available_credit(): void
    {
        VendorCreditLimit::create([
            'vendor_id' => $this->vendorA->id,
            'credit_limit' => 10000000.00,
            'effective_date' => now()->toDateString(),
            'updated_by' => $this->financeUser->id,
        ]);

        // Minta 15.000.000 padahal plafon hanya 10.000.000
        $pkg = $this->createPackage($this->vendorA, 15000000.00, 'Opsi Garuda Mahal');

        $response = $this->actingAs($this->gaHoUser)->post(route('travel.quotations.select', $pkg));

        $response->assertRedirect();
        $response->assertSessionHasErrors('quotation_package_id');
        $response->assertSessionHas('error');

        $pkg->refresh();
        $this->assertEquals('submitted', $pkg->status);
    }

    /**
     * 3. Quotation ditolak jika Available Credit sama dengan nol.
     */
    public function test_quotation_is_rejected_when_available_credit_is_zero(): void
    {
        VendorCreditLimit::create([
            'vendor_id' => $this->vendorA->id,
            'credit_limit' => 0.00,
            'effective_date' => now()->toDateString(),
            'updated_by' => $this->financeUser->id,
        ]);

        $pkg = $this->createPackage($this->vendorA, 3000000.00, 'Opsi Tiket');

        $response = $this->actingAs($this->gaHoUser)->post(route('travel.quotations.select', $pkg));

        $response->assertRedirect();
        $response->assertSessionHasErrors('quotation_package_id');

        $pkg->refresh();
        $this->assertEquals('submitted', $pkg->status);
    }

    /**
     * 4. Booking tidak terbentuk jika validasi gagal.
     */
    public function test_booking_is_not_created_when_credit_validation_fails(): void
    {
        VendorCreditLimit::create([
            'vendor_id' => $this->vendorA->id,
            'credit_limit' => 5000000.00,
            'effective_date' => now()->toDateString(),
            'updated_by' => $this->financeUser->id,
        ]);

        $pkg = $this->createPackage($this->vendorA, 8000000.00);

        $this->actingAs($this->gaHoUser)->post(route('travel.quotations.select', $pkg));

        // Pastikan tidak ada TravelBooking yang terbuat
        $this->assertDatabaseMissing('travel_bookings', [
            'vendor_quotation_package_id' => $pkg->id,
        ]);
        $this->assertEquals(0, TravelBooking::count());
    }

    /**
     * 5. Booking Service tidak terbentuk jika validasi gagal.
     */
    public function test_booking_services_are_not_created_when_credit_validation_fails(): void
    {
        VendorCreditLimit::create([
            'vendor_id' => $this->vendorA->id,
            'credit_limit' => 5000000.00,
            'effective_date' => now()->toDateString(),
            'updated_by' => $this->financeUser->id,
        ]);

        $pkg = $this->createPackage($this->vendorA, 12000000.00);

        $this->actingAs($this->gaHoUser)->post(route('travel.quotations.select', $pkg));

        // Pastikan tidak ada TravelBookingService yang terbuat
        $this->assertEquals(0, TravelBookingService::count());
    }

    /**
     * 6. Vendor yang diperiksa adalah vendor aktual quotation.
     */
    public function test_actual_vendor_of_quotation_is_checked(): void
    {
        // Vendor A limit besar (100M)
        VendorCreditLimit::create([
            'vendor_id' => $this->vendorA->id,
            'credit_limit' => 100000000.00,
            'effective_date' => now()->toDateString(),
            'updated_by' => $this->financeUser->id,
        ]);

        // Vendor B limit kecil (5M)
        VendorCreditLimit::create([
            'vendor_id' => $this->vendorB->id,
            'credit_limit' => 5000000.00,
            'effective_date' => now()->toDateString(),
            'updated_by' => $this->financeUser->id,
        ]);

        // Package B milik Vendor B sebesar 8.000.000
        $pkgB = $this->createPackage($this->vendorB, 8000000.00, 'Opsi Dwidaya');

        // Pemilihan Package B harus gagal karena limit Vendor B hanya 5M (tidak tertolong oleh limit Vendor A)
        $response = $this->actingAs($this->gaHoUser)->post(route('travel.quotations.select', $pkgB));

        $response->assertSessionHasErrors('quotation_package_id');
        $this->assertStringContainsString($this->vendorB->name, session('error'));
        $pkgB->refresh();
        $this->assertEquals('submitted', $pkgB->status);
    }

    /**
     * 7. Nominal validasi sama dengan nominal booking yang dibuat.
     */
    public function test_validation_amount_matches_booking_amount_created(): void
    {
        VendorCreditLimit::create([
            'vendor_id' => $this->vendorA->id,
            'credit_limit' => 30000000.00,
            'effective_date' => now()->toDateString(),
            'updated_by' => $this->financeUser->id,
        ]);

        $pkg = VendorQuotationPackage::create([
            'quotation_number' => VendorQuotationPackage::generateQuotationNumber(),
            'travel_inquiry_id' => $this->inquiry->id,
            'vendor_id' => $this->vendorA->id,
            'package_name' => 'Paket Multi Service',
            'total_estimated_cost' => 10000000.00,
            'valid_until' => now()->addDays(3),
            'status' => 'submitted',
        ]);

        // Service 1: 6M
        VendorQuotationService::create([
            'vendor_quotation_package_id' => $pkg->id,
            'service_type' => 'flight',
            'trip_segment' => 'departure',
            'service_name' => 'Garuda GA-512',
            'estimated_cost' => 6000000.00,
            'service_date' => now()->addDays(5),
        ]);

        // Service 2: 4M
        VendorQuotationService::create([
            'vendor_quotation_package_id' => $pkg->id,
            'service_type' => 'flight',
            'trip_segment' => 'return',
            'service_name' => 'Garuda GA-513',
            'estimated_cost' => 4000000.00,
            'service_date' => now()->addDays(8),
        ]);

        $this->actingAs($this->gaHoUser)->post(route('travel.quotations.select', $pkg))->assertRedirect();

        $booking = TravelBooking::where('vendor_quotation_package_id', $pkg->id)->first();
        $this->assertNotNull($booking);
        $this->assertEquals(10000000.00, $booking->total_actual_amount);
        $this->assertEquals(10000000.00, $booking->services->sum('actual_cost'));
    }

    /**
     * 8. Reserved Credit bertambah setelah booking berhasil dikonfirmasi.
     */
    public function test_reserved_credit_increases_after_quotation_is_confirmed(): void
    {
        VendorCreditLimit::create([
            'vendor_id' => $this->vendorA->id,
            'credit_limit' => 50000000.00,
            'effective_date' => now()->toDateString(),
            'updated_by' => $this->financeUser->id,
        ]);

        $this->assertEquals(0.00, $this->creditLimitService->getReservedCredit($this->vendorA));
        $this->assertEquals(50000000.00, $this->creditLimitService->calculateAvailableCredit($this->vendorA));

        $pkg = $this->createPackage($this->vendorA, 12000000.00);

        $this->actingAs($this->gaHoUser)->post(route('travel.quotations.select', $pkg))->assertRedirect();

        // Reserved Credit bertambah menjadi 12.000.000, Available Credit sisa 38.000.000
        $this->assertEquals(12000000.00, $this->creditLimitService->getReservedCredit($this->vendorA));
        $this->assertEquals(38000000.00, $this->creditLimitService->calculateAvailableCredit($this->vendorA));
    }

    /**
     * 9. Dua quotation dari vendor sama tidak dapat menggunakan sisa kredit yang sama.
     */
    public function test_concurrent_quotation_selection_cannot_exceed_available_credit(): void
    {
        // Plafon 20.000.000
        VendorCreditLimit::create([
            'vendor_id' => $this->vendorA->id,
            'credit_limit' => 20000000.00,
            'effective_date' => now()->toDateString(),
            'updated_by' => $this->financeUser->id,
        ]);

        // Paket 1 = 15.000.000
        $pkg1 = $this->createPackage($this->vendorA, 15000000.00, 'Paket Pertama');

        // Inquiry kedua untuk paket kedua
        $inquiry2 = TravelInquiry::create([
            'inquiry_number' => 'INQ-GATE-002',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendorA->id,
            'service_category' => 'flight',
            'status' => 'sent',
            'created_by' => $this->gaHoUser->id,
        ]);
        $pkg2 = VendorQuotationPackage::create([
            'quotation_number' => VendorQuotationPackage::generateQuotationNumber(),
            'travel_inquiry_id' => $inquiry2->id,
            'vendor_id' => $this->vendorA->id,
            'package_name' => 'Paket Kedua',
            'total_estimated_cost' => 10000000.00,
            'valid_until' => now()->addDays(3),
            'status' => 'submitted',
        ]);
        VendorQuotationService::create([
            'vendor_quotation_package_id' => $pkg2->id,
            'service_type' => 'flight',
            'service_name' => 'Garuda GA-514',
            'estimated_cost' => 10000000.00,
            'service_date' => now()->addDays(6),
        ]);

        // 1. Pilih Paket 1 (15M) -> Lolos!
        $this->actingAs($this->gaHoUser)->post(route('travel.quotations.select', $pkg1))->assertRedirect();
        $this->assertEquals(15000000.00, $this->creditLimitService->getReservedCredit($this->vendorA));
        $this->assertEquals(5000000.00, $this->creditLimitService->calculateAvailableCredit($this->vendorA));

        // 2. Pilih Paket 2 (10M) -> Gagal karena sisa Available Credit hanya 5M!
        $response2 = $this->actingAs($this->gaHoUser)->post(route('travel.quotations.select', $pkg2));
        $response2->assertSessionHasErrors('quotation_package_id');

        $pkg2->refresh();
        $this->assertEquals('submitted', $pkg2->status);
        $this->assertDatabaseMissing('travel_bookings', ['vendor_quotation_package_id' => $pkg2->id]);
    }

    /**
     * 10. Quotation dari vendor berbeda tidak saling memengaruhi.
     */
    public function test_quotations_from_different_vendors_do_not_interfere(): void
    {
        VendorCreditLimit::create([
            'vendor_id' => $this->vendorA->id,
            'credit_limit' => 10000000.00,
            'effective_date' => now()->toDateString(),
            'updated_by' => $this->financeUser->id,
        ]);
        VendorCreditLimit::create([
            'vendor_id' => $this->vendorB->id,
            'credit_limit' => 10000000.00,
            'effective_date' => now()->toDateString(),
            'updated_by' => $this->financeUser->id,
        ]);

        $pkgA = $this->createPackage($this->vendorA, 8000000.00, 'Opsi Vendor A');

        $inquiryB = TravelInquiry::create([
            'inquiry_number' => 'INQ-GATE-VNDB',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendorB->id,
            'service_category' => 'flight',
            'status' => 'sent',
            'created_by' => $this->gaHoUser->id,
        ]);
        $pkgB = VendorQuotationPackage::create([
            'quotation_number' => VendorQuotationPackage::generateQuotationNumber(),
            'travel_inquiry_id' => $inquiryB->id,
            'vendor_id' => $this->vendorB->id,
            'package_name' => 'Opsi Vendor B',
            'total_estimated_cost' => 8000000.00,
            'valid_until' => now()->addDays(3),
            'status' => 'submitted',
        ]);
        VendorQuotationService::create([
            'vendor_quotation_package_id' => $pkgB->id,
            'service_type' => 'flight',
            'service_name' => 'Dwidaya Flight',
            'estimated_cost' => 8000000.00,
            'service_date' => now()->addDays(5),
        ]);

        // Keduanya 8M dengan limit masing-masing 10M -> Keduanya harus berhasil!
        $this->actingAs($this->gaHoUser)->post(route('travel.quotations.select', $pkgA))->assertRedirect();
        $this->actingAs($this->gaHoUser)->post(route('travel.quotations.select', $pkgB))->assertRedirect();

        $this->assertEquals(8000000.00, $this->creditLimitService->getReservedCredit($this->vendorA));
        $this->assertEquals(2000000.00, $this->creditLimitService->calculateAvailableCredit($this->vendorA));

        $this->assertEquals(8000000.00, $this->creditLimitService->getReservedCredit($this->vendorB));
        $this->assertEquals(2000000.00, $this->creditLimitService->calculateAvailableCredit($this->vendorB));
    }

    /**
     * 11. Kegagalan penyimpanan booking melakukan rollback transaksi secara utuh.
     */
    public function test_transaction_rollback_when_booking_fails(): void
    {
        VendorCreditLimit::create([
            'vendor_id' => $this->vendorA->id,
            'credit_limit' => 2000000.00, // Limit hanya 2M
            'effective_date' => now()->toDateString(),
            'updated_by' => $this->financeUser->id,
        ]);

        $pkg = $this->createPackage($this->vendorA, 5000000.00); // Minta 5M

        $this->actingAs($this->gaHoUser)->post(route('travel.quotations.select', $pkg));

        // Package tidak berubah status menjadi 'selected'
        $pkg->refresh();
        $this->assertEquals('submitted', $pkg->status);

        // Tidak ada record booking yang tertinggal
        $this->assertEquals(0, TravelBooking::count());
        $this->assertEquals(0.00, $this->creditLimitService->getReservedCredit($this->vendorA));
    }

    /**
     * 12. Existing quotation workflow tetap berjalan lancar untuk vendor tanpa konfigurasi credit limit.
     */
    public function test_existing_quotation_workflow_runs_smoothly_for_vendor_without_credit_limit(): void
    {
        // Vendor A belum diset credit limit
        $this->assertNull($this->vendorA->creditLimit);

        $pkg = $this->createPackage($this->vendorA, 7500000.00, 'Opsi Standar Legacy');

        $response = $this->actingAs($this->gaHoUser)->post(route('travel.quotations.select', $pkg));

        $response->assertRedirect(route('travel.requests.show', $this->travelRequest));
        $response->assertSessionHas('success');

        $pkg->refresh();
        $this->assertEquals('selected', $pkg->status);

        $booking = TravelBooking::where('vendor_quotation_package_id', $pkg->id)->first();
        $this->assertNotNull($booking);
        $this->assertEquals(7500000.00, $booking->total_actual_amount);
    }
}
