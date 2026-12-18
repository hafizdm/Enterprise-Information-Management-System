<?php

namespace Tests\Feature\Travel;

use App\Models\Division;
use App\Models\Position;
use App\Models\Project;
use App\Models\Travel\TravelBooking;
use App\Models\Travel\TravelBookingService;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\TravelRequestPassenger;
use App\Models\Travel\Vendor;
use App\Models\Travel\VendorCategoryContact;
use App\Models\Travel\VendorCreditLimit;
use App\Models\User;
use App\Services\Travel\VendorCreditLimitService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookingUiGuidanceAndOperatorAlertsTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected User $gaHoUser;
    protected User $hrdUser;
    protected User $financeUser;
    protected User $employeeUser;
    protected User $siteUser;
    protected Vendor $vendor;
    protected Project $project;
    protected TravelRequest $travelRequest;
    protected TravelRequestPassenger $passenger;
    protected TravelBooking $booking;
    protected TravelBookingService $service1;
    protected TravelBookingService $service2;
    protected VendorCreditLimitService $creditLimitService;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        $division = Division::create(['name' => 'General Affairs', 'code' => 'GA', 'is_active' => true]);
        Position::create(['name' => 'GA Officer', 'code' => 'GA-01', 'division_id' => $division->id, 'is_active' => true]);

        // 1. System Administrator
        $this->adminUser = User::create([
            'username' => 'admin.operator',
            'email' => 'admin.operator@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->adminUser->assignRole('System Administrator');
        $this->adminUser->givePermissionTo('travel.vendor-credit-limit-view');
        $this->adminUser->givePermissionTo('travel.vendor-credit-limit-manage');

        // 2. GA HO
        $this->gaHoUser = User::create([
            'username' => 'ga.ho.operator',
            'email' => 'ga.ho.operator@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->gaHoUser->assignRole('GA HO');
        $this->gaHoUser->givePermissionTo('travel.final-booking');
        $this->gaHoUser->givePermissionTo('travel.manage');
        $this->gaHoUser->givePermissionTo('travel.vendor-credit-limit-view');

        // 3. HRD
        $this->hrdUser = User::create([
            'username' => 'hrd.operator',
            'email' => 'hrd.operator@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->hrdUser->assignRole('HRD');
        $this->hrdUser->givePermissionTo('travel.vendor-credit-limit-view');

        // 4. Finance
        $this->financeUser = User::create([
            'username' => 'finance.operator',
            'email' => 'finance.operator@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->financeUser->assignRole('Finance');
        $this->financeUser->givePermissionTo('travel.vendor-credit-limit-view');

        // 5. Employee (Unauthorized to view credit)
        $this->employeeUser = User::create([
            'username' => 'employee.traveler',
            'email' => 'employee.traveler@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->employeeUser->assignRole('Employee');

        // 6. HR/GA Site (Unauthorized to view credit)
        $this->siteUser = User::create([
            'username' => 'site.operator',
            'email' => 'site.operator@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->siteUser->assignRole('HR/GA Site');

        // Project
        $this->project = Project::create([
            'code' => 'PRJ-IKN-UI',
            'name' => 'Proyek IKN Nusantara',
            'location' => 'Penajam Paser Utara',
            'cost_center' => 'CC-IKN-UI',
        ]);

        // Vendor
        $this->vendor = Vendor::create([
            'name' => 'PT Antavaya Corporate Travel',
            'code' => 'VND-ANTA-UI',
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

        // Travel Request
        $this->travelRequest = TravelRequest::create([
            'request_number' => 'TR-202611-UI01',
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

        $this->passenger = TravelRequestPassenger::create([
            'travel_request_id' => $this->travelRequest->id,
            'passenger_name' => 'Dwi Arsitek',
            'id_card_number' => '3171010011223399',
            'ticket_booking_plan' => 'pp',
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Balikpapan (BPN)',
            'departure_date' => now()->addDays(3)->toDateString(),
            'return_date' => now()->addDays(6)->toDateString(),
        ]);

        // Booking: Total Rp 8.000.000 (Service 1: 5M, Service 2: 3M)
        $this->booking = TravelBooking::create([
            'booking_number' => 'BKG-202611-UI01',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'service_category' => 'flight',
            'status' => 'confirmed',
            'total_actual_amount' => 8000000.00,
            'confirmed_at' => now(),
            'confirmed_by' => $this->gaHoUser->id,
        ]);

        $this->service1 = TravelBookingService::create([
            'travel_booking_id' => $this->booking->id,
            'service_type' => 'flight',
            'service_name' => 'Garuda GA-580 Jakarta - Balikpapan',
            'actual_cost' => 5000000.00,
            'status' => 'booked',
        ]);

        $this->service2 = TravelBookingService::create([
            'travel_booking_id' => $this->booking->id,
            'service_type' => 'flight',
            'service_name' => 'Garuda GA-581 Balikpapan - Jakarta',
            'actual_cost' => 3000000.00,
            'status' => 'booked',
        ]);

        // Attach passenger to services
        $this->service1->passengers()->attach($this->passenger->id);
        $this->service2->passengers()->attach($this->passenger->id);

        $this->creditLimitService = app(VendorCreditLimitService::class);
    }

    protected function setVendorCreditLimit(float $amount): void
    {
        VendorCreditLimit::updateOrCreate(
            ['vendor_id' => $this->vendor->id],
            [
                'credit_limit' => $amount,
                'updated_by' => $this->adminUser->id,
                'effective_date' => now()->toDateString(),
            ]
        );
    }

    /**
     * 1. System Administrator dapat melihat widget credit limit lengkap pada booking detail.
     */
    public function test_system_administrator_sees_vendor_credit_limit_widget_on_booking_detail(): void
    {
        $this->setVendorCreditLimit(50000000.00);

        $response = $this->actingAs($this->adminUser)
            ->get(route('travel.bookings.show', $this->booking));

        $response->assertStatus(200);
        $response->assertSee('id="vendorCreditLimitSection"', false);
        $response->assertSee('Status Plafon Kredit Rekanan');
        $response->assertSee('50.000.000'); // Limit
        $response->assertSee('8.000.000');  // Reserved
        $response->assertSee('42.000.000'); // Available
    }

    /**
     * 2. GA HO dapat melihat informasi kredit secara read-only pada booking detail.
     */
    public function test_ga_ho_sees_vendor_credit_limit_widget_on_booking_detail(): void
    {
        $this->setVendorCreditLimit(50000000.00);

        $response = $this->actingAs($this->gaHoUser)
            ->get(route('travel.bookings.show', $this->booking));

        $response->assertStatus(200);
        $response->assertSee('id="vendorCreditLimitSection"', false);
        $response->assertSee('Credit Limit (Plafon)');
        $response->assertSee('Reserved Credit (Booking)');
        $response->assertSee('Available Credit (Sisa)');
        $response->assertSee('42.000.000');
    }

    /**
     * 3. HRD dan Finance dapat melihat informasi kredit pada booking detail.
     */
    public function test_hrd_and_finance_see_vendor_credit_limit_widget_on_booking_detail(): void
    {
        $this->setVendorCreditLimit(50000000.00);

        // HRD
        $hrdResponse = $this->actingAs($this->hrdUser)
            ->get(route('travel.bookings.show', $this->booking));
        $hrdResponse->assertStatus(200);
        $hrdResponse->assertSee('id="vendorCreditLimitSection"', false);

        // Finance
        $finResponse = $this->actingAs($this->financeUser)
            ->get(route('travel.bookings.show', $this->booking));
        $finResponse->assertStatus(200);
        $finResponse->assertSee('id="vendorCreditLimitSection"', false);
    }

    /**
     * 4. Role tanpa permission (Employee / Site) tidak menerima data kredit dari controller maupun HTML.
     */
    public function test_unauthorized_user_does_not_see_credit_limit_widget_or_numbers(): void
    {
        $this->setVendorCreditLimit(50000000.00);

        // Create an employee linked to the passenger to allow viewing the booking document
        $emp = \App\Models\Employee::create([
            'nik' => 'EMP-001',
            'full_name' => 'Dwi Arsitek',
            'email' => 'dwi.emp1@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'male',
            'division_id' => 1,
            'position_id' => 1,
            'employee_status' => 'permanent',
            'user_id' => $this->employeeUser->id,
        ]);
        $this->passenger->update(['employee_id' => $emp->id]);
        $this->employeeUser->update(['employee_id' => $emp->id]);

        $response = $this->actingAs($this->employeeUser)
            ->get(route('travel.bookings.show', $this->booking));

        $response->assertStatus(200);
        $response->assertDontSee('id="vendorCreditLimitSection"', false);
        $response->assertDontSee('Status Plafon Kredit Rekanan');
        $response->assertDontSee('Available Credit Vendor:');
        $response->assertDontSee('id="previewAvailableCredit"', false);
        $response->assertDontSee('50.000.000'); // Tidak boleh membocorkan limit 50M
        $response->assertDontSee('42.000.000'); // Tidak boleh membocorkan available 42M
    }

    /**
     * 5. Price adjustment modal memuat dynamic cost preview dan Available Credit untuk user berizin.
     */
    public function test_price_adjustment_modal_displays_cost_preview_and_available_credit_to_authorized_user(): void
    {
        $this->setVendorCreditLimit(20000000.00); // Limit 20M, Reserved 8M -> Available 12M

        $response = $this->actingAs($this->gaHoUser)
            ->get(route('travel.bookings.show', $this->booking));

        $response->assertStatus(200);
        $response->assertSee('id="priceAdjustmentPreviewPanel"', false);
        $response->assertSee('Ringkasan &amp; Simulasi Perubahan Biaya', false);
        $response->assertSee('Total Biaya Saat Ini:');
        $response->assertSee('8.000.000');
        $response->assertSee('Available Credit Vendor:');
        $response->assertSee('id="previewAvailableCredit"', false);
        $response->assertSee('data-available="12000000"', false);
        $response->assertSee('12.000.000');
    }

    /**
     * 6. Price adjustment modal tidak menyertakan elemen atau atribut kredit untuk user tanpa izin.
     */
    public function test_price_adjustment_modal_hides_credit_data_from_unauthorized_user(): void
    {
        $this->setVendorCreditLimit(20000000.00);

        // Operator yang berhak edit booking (travel.manage) tetapi TIDAK punya izin lihat kredit (travel.vendor-credit-limit-view)
        $operatorWithoutCredit = User::create([
            'username' => 'operator.no.credit',
            'email' => 'operator.no.credit@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $operatorWithoutCredit->givePermissionTo('travel.manage');

        $response = $this->actingAs($operatorWithoutCredit)
            ->get(route('travel.bookings.show', $this->booking));

        $response->assertStatus(200);
        $response->assertSee('id="editBookingModal"', false);
        $response->assertSee('id="priceAdjustmentPreviewPanel"', false);
        // Informasi kredit tidak boleh dirender
        $response->assertDontSee('Available Credit Vendor:');
        $response->assertDontSee('id="previewAvailableCredit"', false);
        $response->assertDontSee('data-available=', false);
        $response->assertDontSee('12.000.000');
    }

    /**
     * 7. Cancellation modal menampilkan nama vendor, estimasi kredit dilepaskan, dan notice proteksi untuk user berhak.
     */
    public function test_cancellation_modal_displays_vendor_name_and_released_credit_for_authorized_user(): void
    {
        $this->setVendorCreditLimit(50000000.00);

        $response = $this->actingAs($this->gaHoUser)
            ->get(route('travel.bookings.show', $this->booking));

        $response->assertStatus(200);
        $response->assertSee('id="cancelBookingModal"', false);
        $response->assertSee('PT Antavaya Corporate Travel');
        $response->assertSee('Estimasi Kredit Dilepaskan:');
        $response->assertSee('8.000.000');
        $response->assertSee('Status Used Credit:');
        $response->assertSee('Tidak Berubah');
        $response->assertSee('Peringatan Proteksi:');
    }

    /**
     * 8. Halaman booking detail tetap aman jika vendor belum memiliki credit limit terkonfigurasi.
     */
    public function test_booking_detail_handles_vendor_without_credit_limit_gracefully(): void
    {
        // Jangan panggil setVendorCreditLimit()
        $response = $this->actingAs($this->gaHoUser)
            ->get(route('travel.bookings.show', $this->booking));

        $response->assertStatus(200);
        $response->assertSee('id="vendorCreditLimitSection"', false);
        $response->assertSee('Plafon Belum Dikonfigurasi');
        $response->assertSee('belum memiliki plafon kredit aktif yang dikonfigurasi');
    }

    /**
     * 9. Backend validation tetap memblokir kenaikan biaya yang melebihi Available Credit.
     */
    public function test_backend_validation_still_strictly_enforces_available_credit(): void
    {
        $this->setVendorCreditLimit(10000000.00); // Limit 10M, Reserved 8M -> Available 2M

        // Coba naikkan biaya service1 menjadi 10M (kenaikan 5M > Available 2M)
        $payload = [
            'notes' => 'Mencoba menaikkan melebihi limit',
            'services' => [
                [
                    'id' => $this->service1->id,
                    'service_type' => 'flight',
                    'service_name' => 'Garuda GA-580',
                    'flight_number' => 'GA-580',
                    'service_date' => now()->addDays(3)->toDateString(),
                    'service_time' => '08:00',
                    'booking_reference' => 'PNR-1',
                    'actual_cost' => 10000000.00,
                    'passenger_ids' => ["{$this->passenger->id}:departure"],
                ],
                [
                    'id' => $this->service2->id,
                    'service_type' => 'flight',
                    'service_name' => 'Garuda GA-581',
                    'flight_number' => 'GA-581',
                    'service_date' => now()->addDays(6)->toDateString(),
                    'service_time' => '17:00',
                    'booking_reference' => 'PNR-2',
                    'actual_cost' => 3000000.00,
                    'passenger_ids' => ["{$this->passenger->id}:return"],
                ],
            ],
        ];

        $response = $this->actingAs($this->gaHoUser)
            ->put(route('travel.bookings.update', $this->booking), $payload);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['credit_limit']);

        $this->booking->refresh();
        $this->assertEquals(8000000.00, $this->booking->total_actual_amount);
    }
}
