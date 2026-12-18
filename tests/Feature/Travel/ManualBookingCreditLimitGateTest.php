<?php

namespace Tests\Feature\Travel;

use App\Models\Division;
use App\Models\Position;
use App\Models\Project;
use App\Models\Travel\TravelBooking;
use App\Models\Travel\TravelBookingService;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\TravelRequestPassenger;
use App\Models\Travel\VendorCategoryContact;
use App\Models\Travel\TravelVendorControl;
use App\Models\Travel\Vendor;
use App\Models\Travel\VendorCategoryContact as LegacyVendorCategoryContact;
use App\Models\Travel\VendorCreditLimit;
use App\Models\User;
use App\Services\Travel\VendorCreditLimitService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ManualBookingCreditLimitGateTest extends TestCase
{
    use RefreshDatabase;

    protected User $gaHoUser;
    protected User $hrdUser;
    protected User $siteUser;
    protected User $financeUser;
    protected Vendor $vendorA;
    protected Vendor $vendorB;
    protected Project $project;
    protected TravelRequest $travelRequest;
    protected TravelRequestPassenger $passengerA;
    protected TravelRequestPassenger $passengerB;
    protected VendorCreditLimitService $creditLimitService;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $division = Division::create(['name' => 'General Affairs', 'code' => 'GA', 'is_active' => true]);
        Position::create(['name' => 'GA Officer', 'code' => 'GA-01', 'division_id' => $division->id, 'is_active' => true]);

        $this->gaHoUser = User::create([
            'username' => 'ga.ho.manual',
            'email' => 'ga.ho.manual@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->gaHoUser->assignRole('GA HO');
        $this->gaHoUser->givePermissionTo('travel.final-booking');
        $this->gaHoUser->givePermissionTo('travel.manage');

        $this->hrdUser = User::create([
            'username' => 'hrd.manual',
            'email' => 'hrd.manual@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->hrdUser->assignRole('HRD');

        $this->siteUser = User::create([
            'username' => 'site.manual',
            'email' => 'site.manual@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->siteUser->assignRole('HR/GA Site');

        $this->financeUser = User::create([
            'username' => 'finance.manual',
            'email' => 'finance.manual@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->financeUser->assignRole('Finance');

        $this->project = Project::create([
            'code' => 'PRJ-IKN-MNL',
            'name' => 'Proyek Bandara VVIP IKN',
            'location' => 'Penajam Paser Utara',
            'cost_center' => 'CC-IKN-MNL',
        ]);

        $this->vendorA = Vendor::create([
            'name' => 'PT Antavaya Corporate Travel',
            'code' => 'VND-ANTA-MNL',
            'service_type' => 'flight',
            'contact_person' => 'Budi Antavaya',
            'phone' => '021-5551111',
            'email' => 'corporate@antavaya.co.id',
            'is_active' => true,
        ]);

        $this->vendorB = Vendor::create([
            'name' => 'PT Dwidaya World Wide',
            'code' => 'VND-DWID-MNL',
            'service_type' => 'flight',
            'contact_person' => 'Dewi Dwidaya',
            'phone' => '021-5552222',
            'email' => 'corporate@dwidaya.co.id',
            'is_active' => true,
        ]);

        // Category contacts support
        foreach (['flight', 'hotel', 'ground_transport', 'other'] as $cat) {
            VendorCategoryContact::create([
                'vendor_id' => $this->vendorA->id,
                'service_category' => $cat,
                'pic_name' => 'PIC A ' . $cat,
                'email_to' => "a.{$cat}@antavaya.co.id",
            ]);

            VendorCategoryContact::create([
                'vendor_id' => $this->vendorB->id,
                'service_category' => $cat,
                'pic_name' => 'PIC B ' . $cat,
                'email_to' => "b.{$cat}@dwidaya.co.id",
            ]);
        }

        // Set default active vendor
        TravelVendorControl::updateOrCreate(
            ['id' => 1],
            ['active_vendor_id' => $this->vendorA->id]
        );

        $this->travelRequest = TravelRequest::create([
            'request_number' => 'TR-202611-MNL01',
            'source_type' => 'project',
            'project_id' => $this->project->id,
            'status' => 'approved',
            'request_date' => now()->toDateString(),
            'departure_date' => now()->addDays(3)->toDateString(),
            'return_date' => now()->addDays(6)->toDateString(),
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Balikpapan (BPN)',
            'created_by' => $this->siteUser->id,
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

        $this->creditLimitService = app(VendorCreditLimitService::class);
    }

    /**
     * Helper to construct manual booking payload for flights.
     */
    protected function buildFlightPayload(array $paxIds, float $unitCost, ?int $vendorId = null): array
    {
        $payload = [
            'communication_channel' => 'direct',
            'vendor_pic_name' => 'Budi Antavaya',
            'services' => [],
        ];

        if ($vendorId) {
            $payload['vendor_id'] = $vendorId;
        }

        foreach ($paxIds as $pid) {
            $payload['services'][] = [
                'service_type' => 'flight',
                'trip_segment' => 'departure',
                'service_name' => 'Garuda GA-501',
                'service_date' => now()->addDays(3)->toDateString(),
                'actual_cost' => $unitCost,
                'passenger_ids' => [$pid],
            ];
        }

        return $payload;
    }

    /**
     * Helper to set vendor credit limit.
     */
    protected function setVendorCreditLimit(Vendor $vendor, float $limit): VendorCreditLimit
    {
        return VendorCreditLimit::updateOrCreate(
            ['vendor_id' => $vendor->id],
            [
                'credit_limit' => $limit,
                'effective_date' => now()->toDateString(),
                'updated_by' => $this->financeUser->id,
                'notes' => 'Limit Operasional',
            ]
        );
    }

    /**
     * 1. Manual Booking succeeds when Available Credit is sufficient.
     */
    public function test_manual_booking_succeeds_when_available_credit_is_sufficient(): void
    {
        $this->setVendorCreditLimit($this->vendorA, 50000000);

        $payload = $this->buildFlightPayload([$this->passengerA->id, $this->passengerB->id], 2500000); // 2 * 2.5M = Rp 5M

        $response = $this->actingAs($this->gaHoUser)
            ->post(route('travel.requests.manual-booking', $this->travelRequest), $payload);

        $response->assertStatus(302);
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('travel_bookings', [
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendorA->id,
            'status' => 'confirmed',
            'total_actual_amount' => 5000000.00,
        ]);
        $this->assertDatabaseCount('travel_booking_services', 2);
    }

    /**
     * 2. Manual Booking rejected when nominal exceeds Available Credit.
     */
    public function test_manual_booking_rejected_when_nominal_exceeds_available_credit(): void
    {
        $this->setVendorCreditLimit($this->vendorA, 10000000);

        // Total required is Rp 15M (2 * 7.5M) > Rp 10M Available Credit
        $payload = $this->buildFlightPayload([$this->passengerA->id, $this->passengerB->id], 7500000);

        $response = $this->actingAs($this->gaHoUser)
            ->from(route('travel.requests.show', $this->travelRequest))
            ->post(route('travel.requests.manual-booking', $this->travelRequest), $payload);

        $response->assertStatus(302);
        $response->assertRedirect(route('travel.requests.show', $this->travelRequest));
        $response->assertSessionHasErrors(['credit_limit']);

        $errorMsg = session('errors')->first('credit_limit');
        $this->assertStringContainsString('Credit Limit Tidak Mencukupi', $errorMsg);
        $this->assertStringContainsString('Pencatatan pemesanan manual', $errorMsg);
        $this->assertStringContainsString('Rp 15.000.000', $errorMsg);
        $this->assertStringContainsString('Rp 10.000.000', $errorMsg);
        $this->assertStringContainsString('Kekurangan plafon: Rp 5.000.000', $errorMsg);
    }

    /**
     * 3. Manual Booking rejected when Available Credit is zero.
     */
    public function test_manual_booking_rejected_when_available_credit_is_zero(): void
    {
        $this->setVendorCreditLimit($this->vendorA, 20000000);

        // Create an existing confirmed booking with Rp 20M to exhaust Available Credit
        $existingBooking = TravelBooking::create([
            'booking_number' => 'BK-EXISTING-ZERO',
            'booking_type' => 'departure',
            'service_category' => 'flight',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendorA->id,
            'status' => 'confirmed',
            'confirmed_by' => $this->gaHoUser->id,
            'total_actual_amount' => 20000000,
        ]);
        TravelBookingService::create([
            'travel_booking_id' => $existingBooking->id,
            'service_type' => 'flight',
            'service_name' => 'Flight A',
            'service_date' => now()->toDateString(),
            'actual_cost' => 20000000,
            'status' => 'booked',
        ]);

        $summary = $this->creditLimitService->getCreditSummary($this->vendorA);
        $this->assertEquals(0.00, $summary['available_credit']);

        $payload = $this->buildFlightPayload([$this->passengerA->id], 1000000);

        $response = $this->actingAs($this->gaHoUser)
            ->post(route('travel.requests.manual-booking', $this->travelRequest), $payload);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['credit_limit']);
    }

    /**
     * 4. Booking is not created when validation fails.
     */
    public function test_booking_is_not_created_when_validation_fails(): void
    {
        $this->setVendorCreditLimit($this->vendorA, 5000000);

        $payload = $this->buildFlightPayload([$this->passengerA->id, $this->passengerB->id], 6000000); // Rp 12M > Rp 5M

        $this->actingAs($this->gaHoUser)
            ->post(route('travel.requests.manual-booking', $this->travelRequest), $payload);

        $this->assertEquals(0, TravelBooking::count());
        $this->assertEquals('approved', $this->travelRequest->fresh()->status);
    }

    /**
     * 5. Booking Service is not created when validation fails.
     */
    public function test_booking_service_is_not_created_when_validation_fails(): void
    {
        $this->setVendorCreditLimit($this->vendorA, 3000000);

        $payload = $this->buildFlightPayload([$this->passengerA->id, $this->passengerB->id], 4000000); // Rp 8M > Rp 3M

        $this->actingAs($this->gaHoUser)
            ->post(route('travel.requests.manual-booking', $this->travelRequest), $payload);

        $this->assertEquals(0, TravelBookingService::count());
    }

    /**
     * 6. Vendor checked is actual vendor.
     */
    public function test_vendor_checked_is_actual_vendor(): void
    {
        // Vendor A has low limit (Rp 5M)
        $this->setVendorCreditLimit($this->vendorA, 5000000);
        // Vendor B has high limit (Rp 100M)
        $this->setVendorCreditLimit($this->vendorB, 100000000);

        // Payload for Rp 10M targeting Vendor A explicitly -> Rejected
        $payloadA = $this->buildFlightPayload([$this->passengerA->id], 10000000, $this->vendorA->id);
        $resA = $this->actingAs($this->gaHoUser)
            ->post(route('travel.requests.manual-booking', $this->travelRequest), $payloadA);
        $resA->assertSessionHasErrors(['credit_limit']);
        $this->assertEquals(0, TravelBooking::count());

        // Payload for Rp 10M targeting Vendor B explicitly -> Succeeded
        $payloadB = $this->buildFlightPayload([$this->passengerA->id], 10000000, $this->vendorB->id);
        $resB = $this->actingAs($this->gaHoUser)
            ->post(route('travel.requests.manual-booking', $this->travelRequest), $payloadB);
        $resB->assertSessionHas('success');
        $this->assertDatabaseHas('travel_bookings', [
            'vendor_id' => $this->vendorB->id,
            'total_actual_amount' => 10000000.00,
        ]);
    }

    /**
     * 7. Validation amount matches sum of booking service actual costs (shared and individual).
     */
    public function test_validation_amount_matches_sum_of_booking_service_actual_costs(): void
    {
        $this->setVendorCreditLimit($this->vendorA, 10000000);

        // Test Shared Service: Hotel booking for multiple passengers (e.g. 2 pax sharing 1 hotel room for Rp 12.000.000)
        $payloadHotel = [
            'communication_channel' => 'direct',
            'services' => [
                [
                    'service_type' => 'hotel',
                    'service_name' => 'Grand Senyiur Balikpapan',
                    'service_date' => now()->addDays(3)->toDateString(),
                    'service_end_date' => now()->addDays(5)->toDateString(),
                    'actual_cost' => 12000000, // Shared cost for whole room
                    'passenger_ids' => [$this->passengerA->id, $this->passengerB->id],
                ],
            ],
        ];

        $response = $this->actingAs($this->gaHoUser)
            ->post(route('travel.requests.manual-booking', $this->travelRequest), $payloadHotel);

        $response->assertSessionHasErrors(['credit_limit']);
        $errorMsg = session('errors')->first('credit_limit');
        // Validates that required amount is exactly Rp 12.000.000 (not multiplied by 2)
        $this->assertStringContainsString('Rp 12.000.000', $errorMsg);
        $this->assertStringContainsString('Kekurangan plafon: Rp 2.000.000', $errorMsg);
    }

    /**
     * 8. Reserved Credit increases after Manual Booking succeeds.
     */
    public function test_reserved_credit_increases_after_manual_booking_succeeds(): void
    {
        $this->setVendorCreditLimit($this->vendorA, 50000000);

        $initialSummary = $this->creditLimitService->getCreditSummary($this->vendorA);
        $this->assertEquals(0.00, $initialSummary['reserved_credit']);
        $this->assertEquals(50000000.00, $initialSummary['available_credit']);

        $payload = $this->buildFlightPayload([$this->passengerA->id, $this->passengerB->id], 3500000); // Total Rp 7M

        $this->actingAs($this->gaHoUser)
            ->post(route('travel.requests.manual-booking', $this->travelRequest), $payload);

        $postSummary = $this->creditLimitService->getCreditSummary($this->vendorA);
        $this->assertEquals(7000000.00, $postSummary['reserved_credit']);
        $this->assertEquals(43000000.00, $postSummary['available_credit']);
    }

    /**
     * 9. Different vendors have isolated credit calculations.
     */
    public function test_different_vendors_have_isolated_credit_calculations(): void
    {
        $this->setVendorCreditLimit($this->vendorA, 30000000);
        $this->setVendorCreditLimit($this->vendorB, 40000000);

        // Book Rp 15M on Vendor A
        $payloadA = $this->buildFlightPayload([$this->passengerA->id], 15000000, $this->vendorA->id);
        $this->actingAs($this->gaHoUser)
            ->post(route('travel.requests.manual-booking', $this->travelRequest), $payloadA);

        $summaryA = $this->creditLimitService->getCreditSummary($this->vendorA);
        $this->assertEquals(15000000.00, $summaryA['reserved_credit']);
        $this->assertEquals(15000000.00, $summaryA['available_credit']);

        // Vendor B should remain completely untouched
        $summaryB = $this->creditLimitService->getCreditSummary($this->vendorB);
        $this->assertEquals(0.00, $summaryB['reserved_credit']);
        $this->assertEquals(40000000.00, $summaryB['available_credit']);
    }

    /**
     * 10. Failed booking rolls back database transaction.
     */
    public function test_failed_booking_rolls_back_database_transaction(): void
    {
        $this->setVendorCreditLimit($this->vendorA, 5000000);

        $payload = $this->buildFlightPayload([$this->passengerA->id, $this->passengerB->id], 10000000); // Rp 20M > Rp 5M

        $this->actingAs($this->gaHoUser)
            ->post(route('travel.requests.manual-booking', $this->travelRequest), $payload);

        $this->assertDatabaseCount('travel_bookings', 0);
        $this->assertDatabaseCount('travel_booking_services', 0);
    }

    /**
     * 11. VAT is not included in Reserved Credit.
     */
    public function test_vat_is_not_included_in_reserved_credit(): void
    {
        $this->setVendorCreditLimit($this->vendorA, 50000000);

        // Net ticket cost is Rp 4.000.000 (DPP)
        $payload = $this->buildFlightPayload([$this->passengerA->id], 4000000);

        $this->actingAs($this->gaHoUser)
            ->post(route('travel.requests.manual-booking', $this->travelRequest), $payload);

        $summary = $this->creditLimitService->getCreditSummary($this->vendorA);
        // Reserved credit must be exactly DPP Rp 4.000.000, not 4.440.000 (with 11% VAT)
        $this->assertEquals(4000000.00, $summary['reserved_credit']);
    }

    /**
     * 12. Existing Manual Booking workflow without credit limit still works smoothly.
     */
    public function test_existing_manual_booking_without_credit_limit_still_works(): void
    {
        // vendorA has NO credit limit configured
        $this->assertNull(VendorCreditLimit::where('vendor_id', $this->vendorA->id)->first());

        $payload = $this->buildFlightPayload([$this->passengerA->id], 2500000);

        $response = $this->actingAs($this->gaHoUser)
            ->post(route('travel.requests.manual-booking', $this->travelRequest), $payload);

        $response->assertStatus(302);
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('travel_bookings', [
            'vendor_id' => $this->vendorA->id,
            'total_actual_amount' => 2500000.00,
        ]);
    }

    /**
     * 13. Travel Request behavior remains unchanged.
     */
    public function test_travel_request_behavior_remains_unchanged(): void
    {
        // Vendor A is over limit
        $this->setVendorCreditLimit($this->vendorA, 1000000);
        $existingBooking = TravelBooking::create([
            'booking_number' => 'BK-EXISTING-TR',
            'booking_type' => 'departure',
            'service_category' => 'flight',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendorA->id,
            'status' => 'confirmed',
            'confirmed_by' => $this->gaHoUser->id,
            'total_actual_amount' => 1000000,
        ]);
        TravelBookingService::create([
            'travel_booking_id' => $existingBooking->id,
            'service_type' => 'flight',
            'service_name' => 'Flight A',
            'service_date' => now()->toDateString(),
            'actual_cost' => 1000000,
            'status' => 'booked',
        ]);

        $summary = $this->creditLimitService->getCreditSummary($this->vendorA);
        $this->assertEquals(0.00, $summary['available_credit']);

        // Site user creates a new Travel Request - should NOT check vendor credit limit
        $response = $this->actingAs($this->siteUser)->post(route('travel.requests.store'), [
            'project_id' => $this->project->id,
            'travel_category' => 'domestic',
            'request_date' => now()->toDateString(),
            'passengers' => [
                [
                    'passenger_name' => 'New Requester',
                    'id_card_type' => 'ktp',
                    'id_card_number' => '3171010099887766',
                    'travel_purpose' => 'rota_on',
                    'service_type' => 'flight',
                    'ticket_booking_plan' => 'one_way',
                    'origin' => 'Jakarta (CGK)',
                    'destination' => 'Balikpapan (BPN)',
                    'departure_date' => now()->addDays(5)->toDateString(),
                ],
            ],
        ]);

        $response->assertStatus(302);
        $newTr = TravelRequest::where('request_number', '!=', $this->travelRequest->request_number)->first();
        $this->assertNotNull($newTr);
        $this->assertEquals('pending', $newTr->status);
    }
}
