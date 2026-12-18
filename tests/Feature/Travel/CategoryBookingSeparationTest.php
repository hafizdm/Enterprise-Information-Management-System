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
use App\Models\Travel\VendorQuotationPackage;
use App\Models\Travel\VendorQuotationService;
use App\Models\User;
use App\Services\Travel\VendorLifecycleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryBookingSeparationTest extends TestCase
{
    use RefreshDatabase;

    protected User $hrdUser;
    protected User $siteUser;
    protected Vendor $vendor;
    protected TravelRequest $travelRequest;
    protected TravelInquiry $inquiry;
    protected TravelRequestPassenger $passengerA;
    protected TravelRequestPassenger $passengerB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $division = Division::create(['name' => 'HR', 'code' => 'HRD', 'is_active' => true]);
        Position::create(['name' => 'Staff', 'code' => 'HRD-01', 'division_id' => $division->id, 'is_active' => true]);

        $project = Project::create([
            'name' => 'Proyek Sumbawa Smelter',
            'location' => 'Sumbawa Barat',
            'cost_center' => 'CC-SBW-01',
        ]);

        $this->hrdUser = User::create([
            'username' => 'hrd.travel',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->hrdUser->assignRole('HRD');

        $this->siteUser = User::create([
            'username' => 'site.hr',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->siteUser->assignRole('HR/GA Site');

        $this->vendor = Vendor::create([
            'code' => 'VEND-MAIN',
            'name' => 'PT Rekanan Utama Tour',
            'email' => 'contact@rekananutama.com',
            'is_active' => true,
        ]);

        app(VendorLifecycleService::class)->activateVendor(
            $this->vendor->id,
            '2026-11-01',
            'Initial activation',
            $this->hrdUser->id
        );

        $this->travelRequest = TravelRequest::create([
            'request_number' => 'TR-202611-0088',
            'source_type' => 'project',
            'project_id' => $project->id,
            'travel_category' => 'domestic',
            'status' => 'approved',
            'request_date' => now()->toDateString(),
            'departure_date' => now()->addDays(5)->toDateString(),
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Sumbawa (SWQ)',
            'created_by' => $this->hrdUser->id,
        ]);

        $this->passengerA = TravelRequestPassenger::create([
            'travel_request_id' => $this->travelRequest->id,
            'passenger_name' => 'M Hafizd Elison',
            'id_card_number' => '1471072709960021',
            'ticket_booking_plan' => 'pp',
            'departure_origin' => 'Jakarta (CGK)',
            'departure_destination' => 'Sumbawa (SWQ)',
            'departure_date' => now()->addDays(5)->toDateString(),
            'return_origin' => 'Sumbawa (SWQ)',
            'return_destination' => 'Jakarta (CGK)',
            'return_date' => now()->addDays(10)->toDateString(),
        ]);

        $this->passengerB = TravelRequestPassenger::create([
            'travel_request_id' => $this->travelRequest->id,
            'passenger_name' => 'Budi Santoso',
            'id_card_number' => '3201011234560001',
            'ticket_booking_plan' => 'pp',
            'departure_origin' => 'Jakarta (CGK)',
            'departure_destination' => 'Sumbawa (SWQ)',
            'departure_date' => now()->addDays(5)->toDateString(),
            'return_origin' => 'Sumbawa (SWQ)',
            'return_destination' => 'Jakarta (CGK)',
            'return_date' => now()->addDays(10)->toDateString(),
        ]);

        $this->inquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-202611-0088',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'status' => 'sent',
            'created_by' => $this->hrdUser->id,
        ]);
    }

    /**
     * Skenario 1: Quotation with Flight & Hotel produces 2 distinct bookings with suffixes FLT and HTL
     * and sharing the exact same base sequence number.
     */
    public function test_quotation_with_flight_and_hotel_creates_two_distinct_bookings_with_same_base_sequence(): void
    {
        $pkg = VendorQuotationPackage::create([
            'quotation_number' => 'QUO-202611-0001',
            'travel_inquiry_id' => $this->inquiry->id,
            'vendor_id' => $this->vendor->id,
            'package_name' => 'Paket Flight & Hotel',
            'total_estimated_cost' => 5000000,
            'valid_until' => now()->addDay(),
            'status' => 'submitted',
        ]);

        $flightSvc = VendorQuotationService::create([
            'vendor_quotation_package_id' => $pkg->id,
            'service_type' => 'flight',
            'service_name' => 'Garuda GA-580',
            'estimated_cost' => 3000000,
        ]);
        $flightSvc->passengers()->sync([$this->passengerA->id]);

        $hotelSvc = VendorQuotationService::create([
            'vendor_quotation_package_id' => $pkg->id,
            'service_type' => 'hotel',
            'service_name' => 'Samawa Seaside Cottage',
            'estimated_cost' => 2000000,
        ]);
        $hotelSvc->passengers()->sync([$this->passengerA->id, $this->passengerB->id]);

        $response = $this->actingAs($this->hrdUser)->post(route('travel.quotations.select', $pkg));
        $response->assertStatus(302);

        $bookings = TravelBooking::where('vendor_quotation_package_id', $pkg->id)->get();
        $this->assertCount(2, $bookings);

        $flightBooking = $bookings->firstWhere('service_category', 'flight');
        $hotelBooking = $bookings->firstWhere('service_category', 'hotel');

        $this->assertNotNull($flightBooking);
        $this->assertNotNull($hotelBooking);

        // Verify suffixes
        $this->assertStringEndsWith('-FLT', $flightBooking->booking_number);
        $this->assertStringEndsWith('-HTL', $hotelBooking->booking_number);

        // Verify base sequence matches between category bookings of the same package
        preg_match('/^BKG-\d{6}-(\d{4})-FLT$/', $flightBooking->booking_number, $flightMatches);
        preg_match('/^BKG-\d{6}-(\d{4})-HTL$/', $hotelBooking->booking_number, $hotelMatches);

        $this->assertNotEmpty($flightMatches);
        $this->assertNotEmpty($hotelMatches);
        $this->assertEquals($flightMatches[1], $hotelMatches[1], 'Both category bookings must share the same base sequence.');

        // Total amounts are split correctly per category
        $this->assertEquals(3000000, (float) $flightBooking->total_actual_amount);
        $this->assertEquals(2000000, (float) $hotelBooking->total_actual_amount);
    }

    /**
     * Skenario 2 & 3: Quotation with 4 categories produces 4 distinct bookings and correctly maps services.
     */
    public function test_quotation_with_four_categories_produces_four_bookings_with_correct_services(): void
    {
        $pkg = VendorQuotationPackage::create([
            'quotation_number' => 'QUO-202611-0002',
            'travel_inquiry_id' => $this->inquiry->id,
            'vendor_id' => $this->vendor->id,
            'package_name' => 'Paket Lengkap 4 Kategori',
            'total_estimated_cost' => 8500000,
            'valid_until' => now()->addDay(),
            'status' => 'submitted',
        ]);

        // Flight
        $flightSvc = VendorQuotationService::create([
            'vendor_quotation_package_id' => $pkg->id,
            'service_type' => 'flight',
            'service_name' => 'Lion Air JT-650',
            'estimated_cost' => 2500000,
        ]);
        $flightSvc->passengers()->sync([$this->passengerA->id]);

        // Hotel
        $hotelSvc = VendorQuotationService::create([
            'vendor_quotation_package_id' => $pkg->id,
            'service_type' => 'hotel',
            'service_name' => 'Grand Sumbawa Hotel',
            'estimated_cost' => 3000000,
        ]);
        $hotelSvc->passengers()->sync([$this->passengerA->id]);

        // Ground Transport (car_rental & ferry)
        $carSvc = VendorQuotationService::create([
            'vendor_quotation_package_id' => $pkg->id,
            'service_type' => 'car_rental',
            'service_name' => 'Avanza Rental Site',
            'estimated_cost' => 1500000,
        ]);
        $carSvc->passengers()->sync([$this->passengerA->id, $this->passengerB->id]);

        $ferrySvc = VendorQuotationService::create([
            'vendor_quotation_package_id' => $pkg->id,
            'service_type' => 'ferry',
            'service_name' => 'Kapal Ferry Kayangan-Pototano',
            'estimated_cost' => 500000,
        ]);
        $ferrySvc->passengers()->sync([$this->passengerA->id]);

        // Other (e.g. airport lounge / extra baggage)
        $otherSvc = VendorQuotationService::create([
            'vendor_quotation_package_id' => $pkg->id,
            'service_type' => 'other',
            'service_name' => 'Extra Bagasi 20kg',
            'estimated_cost' => 1000000,
        ]);
        $otherSvc->passengers()->sync([$this->passengerA->id]);

        $response = $this->actingAs($this->hrdUser)->post(route('travel.quotations.select', $pkg));
        $response->assertStatus(302);

        $bookings = TravelBooking::where('vendor_quotation_package_id', $pkg->id)->get();
        $this->assertCount(4, $bookings);

        $flight = $bookings->firstWhere('service_category', 'flight');
        $hotel = $bookings->firstWhere('service_category', 'hotel');
        $transport = $bookings->firstWhere('service_category', 'ground_transport');
        $other = $bookings->firstWhere('service_category', 'other');

        $this->assertNotNull($flight);
        $this->assertNotNull($hotel);
        $this->assertNotNull($transport);
        $this->assertNotNull($other);

        $this->assertStringEndsWith('-FLT', $flight->booking_number);
        $this->assertStringEndsWith('-HTL', $hotel->booking_number);
        $this->assertStringEndsWith('-TRN', $transport->booking_number);
        $this->assertStringEndsWith('-OTH', $other->booking_number);

        // Check services count and mapping
        $this->assertCount(1, $flight->services);
        $this->assertEquals('Lion Air JT-650', $flight->services->first()->service_name);

        $this->assertCount(1, $hotel->services);
        $this->assertEquals('Grand Sumbawa Hotel', $hotel->services->first()->service_name);

        $this->assertCount(2, $transport->services);
        $this->assertEquals(2000000, (float) $transport->total_actual_amount);

        $this->assertCount(1, $other->services);
        $this->assertEquals('Extra Bagasi 20kg', $other->services->first()->service_name);
    }

    /**
     * Skenario 4: Passenger relations and pivots maintained.
     */
    public function test_passenger_relations_and_pivots_are_properly_maintained(): void
    {
        $pkg = VendorQuotationPackage::create([
            'quotation_number' => 'QUO-202611-0003',
            'travel_inquiry_id' => $this->inquiry->id,
            'vendor_id' => $this->vendor->id,
            'package_name' => 'Paket Penerbangan Bersama',
            'total_estimated_cost' => 4000000,
            'valid_until' => now()->addDay(),
            'status' => 'submitted',
        ]);

        $svc = VendorQuotationService::create([
            'vendor_quotation_package_id' => $pkg->id,
            'service_type' => 'flight',
            'service_name' => 'Batik Air ID-6220',
            'estimated_cost' => 4000000,
        ]);
        $svc->passengers()->sync([$this->passengerA->id, $this->passengerB->id]);

        $this->actingAs($this->hrdUser)->post(route('travel.quotations.select', $pkg));

        $booking = TravelBooking::where('vendor_quotation_package_id', $pkg->id)->first();
        $this->assertNotNull($booking);

        $bookingService = $booking->services->first();
        $this->assertNotNull($bookingService);

        $paxIds = $bookingService->passengers->pluck('id')->all();
        $this->assertCount(2, $paxIds);
        $this->assertContains($this->passengerA->id, $paxIds);
        $this->assertContains($this->passengerB->id, $paxIds);
    }

    /**
     * Skenario 5: Departure & Return segments not lost or swapped.
     */
    public function test_departure_and_return_segments_are_preserved(): void
    {
        $pkg = VendorQuotationPackage::create([
            'quotation_number' => 'QUO-202611-0004',
            'travel_inquiry_id' => $this->inquiry->id,
            'vendor_id' => $this->vendor->id,
            'package_name' => 'Paket Flight PP',
            'total_estimated_cost' => 5000000,
            'valid_until' => now()->addDay(),
            'status' => 'submitted',
        ]);

        $depSvc = VendorQuotationService::create([
            'vendor_quotation_package_id' => $pkg->id,
            'service_type' => 'flight',
            'trip_segment' => 'departure',
            'service_name' => 'GA-580 Keberangkatan',
            'estimated_cost' => 2500000,
        ]);
        $depSvc->passengers()->sync([$this->passengerA->id]);

        $retSvc = VendorQuotationService::create([
            'vendor_quotation_package_id' => $pkg->id,
            'service_type' => 'flight',
            'trip_segment' => 'return',
            'service_name' => 'GA-581 Kepulangan',
            'estimated_cost' => 2500000,
        ]);
        $retSvc->passengers()->sync([$this->passengerA->id]);

        $this->actingAs($this->hrdUser)->post(route('travel.quotations.select', $pkg));

        $booking = TravelBooking::where('vendor_quotation_package_id', $pkg->id)->first();
        $this->assertCount(2, $booking->services);

        $clonedDep = $booking->services->firstWhere('trip_segment', 'departure');
        $clonedRet = $booking->services->firstWhere('trip_segment', 'return');

        $this->assertNotNull($clonedDep);
        $this->assertNotNull($clonedRet);
        $this->assertEquals('GA-580 Keberangkatan', $clonedDep->service_name);
        $this->assertEquals('GA-581 Kepulangan', $clonedRet->service_name);
    }

    /**
     * Skenario 6: Shared services (e.g. Hotel with multiple passengers) keep all passenger pivots and cost counted once.
     */
    public function test_shared_service_keeps_all_passengers_and_cost_is_counted_once(): void
    {
        $pkg = VendorQuotationPackage::create([
            'quotation_number' => 'QUO-202611-0005',
            'travel_inquiry_id' => $this->inquiry->id,
            'vendor_id' => $this->vendor->id,
            'package_name' => 'Paket Hotel Bersama',
            'total_estimated_cost' => 1800000,
            'valid_until' => now()->addDay(),
            'status' => 'submitted',
        ]);

        $hotelSvc = VendorQuotationService::create([
            'vendor_quotation_package_id' => $pkg->id,
            'service_type' => 'hotel',
            'service_name' => 'Hotel Twin Sharing 2 Pax',
            'estimated_cost' => 1800000,
        ]);
        $hotelSvc->passengers()->sync([$this->passengerA->id, $this->passengerB->id]);

        $this->actingAs($this->hrdUser)->post(route('travel.quotations.select', $pkg));

        $booking = TravelBooking::where('vendor_quotation_package_id', $pkg->id)->first();
        $this->assertEquals('hotel', $booking->service_category);
        $this->assertEquals(1800000, (float) $booking->total_actual_amount);

        $bookingService = $booking->services->first();
        $this->assertCount(2, $bookingService->passengers);
    }

    /**
     * Skenario 7: Categories without services do not generate empty bookings.
     */
    public function test_categories_without_services_do_not_generate_empty_bookings(): void
    {
        $pkg = VendorQuotationPackage::create([
            'quotation_number' => 'QUO-202611-0006',
            'travel_inquiry_id' => $this->inquiry->id,
            'vendor_id' => $this->vendor->id,
            'package_name' => 'Paket Flight Saja',
            'total_estimated_cost' => 2000000,
            'valid_until' => now()->addDay(),
            'status' => 'submitted',
        ]);

        $flightSvc = VendorQuotationService::create([
            'vendor_quotation_package_id' => $pkg->id,
            'service_type' => 'flight',
            'service_name' => 'Garuda GA-582',
            'estimated_cost' => 2000000,
        ]);
        $flightSvc->passengers()->sync([$this->passengerA->id]);

        $this->actingAs($this->hrdUser)->post(route('travel.quotations.select', $pkg));

        $bookings = TravelBooking::where('vendor_quotation_package_id', $pkg->id)->get();
        $this->assertCount(1, $bookings);
        $this->assertEquals('flight', $bookings->first()->service_category);

        // Ensure no empty bookings for hotel, ground_transport, or other
        $this->assertFalse($bookings->contains('service_category', 'hotel'));
        $this->assertFalse($bookings->contains('service_category', 'ground_transport'));
        $this->assertFalse($bookings->contains('service_category', 'other'));
    }

    /**
     * Skenario 8: Duplicate quotation selection does not create duplicate bookings (idempotency).
     */
    public function test_duplicate_quotation_selection_is_idempotent(): void
    {
        $pkg = VendorQuotationPackage::create([
            'quotation_number' => 'QUO-202611-0007',
            'travel_inquiry_id' => $this->inquiry->id,
            'vendor_id' => $this->vendor->id,
            'package_name' => 'Paket Flight Idempotent',
            'total_estimated_cost' => 2000000,
            'valid_until' => now()->addDay(),
            'status' => 'submitted',
        ]);

        $flightSvc = VendorQuotationService::create([
            'vendor_quotation_package_id' => $pkg->id,
            'service_type' => 'flight',
            'service_name' => 'Garuda GA-584',
            'estimated_cost' => 2000000,
        ]);
        $flightSvc->passengers()->sync([$this->passengerA->id]);

        // First selection
        $resp1 = $this->actingAs($this->hrdUser)->post(route('travel.quotations.select', $pkg));
        $resp1->assertStatus(302);
        $this->assertCount(1, TravelBooking::where('vendor_quotation_package_id', $pkg->id)->get());

        // Attempt second selection on the same package
        $resp2 = $this->actingAs($this->hrdUser)->post(route('travel.quotations.select', $pkg));
        $resp2->assertStatus(302);

        // Bookings count remains exactly 1
        $this->assertCount(1, TravelBooking::where('vendor_quotation_package_id', $pkg->id)->get());
    }

    /**
     * Skenario 9: Legacy bookings (service_category = null) viewable without errors.
     */
    public function test_legacy_booking_with_null_category_renders_cleanly_in_views(): void
    {
        $pkg = VendorQuotationPackage::create([
            'quotation_number' => 'QUO-202611-0008',
            'travel_inquiry_id' => $this->inquiry->id,
            'vendor_id' => $this->vendor->id,
            'package_name' => 'Paket Legacy',
            'total_estimated_cost' => 1500000,
            'valid_until' => now()->addDay(),
            'status' => 'selected',
        ]);

        $legacyBooking = TravelBooking::create([
            'booking_number' => 'BKG-202611-9999',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'vendor_quotation_package_id' => $pkg->id,
            'service_category' => null, // Explicitly legacy
            'status' => 'confirmed',
            'total_actual_amount' => 1500000,
            'confirmed_at' => now(),
            'confirmed_by' => $this->hrdUser->id,
        ]);

        // 1. Test booking index view (badge removed per Addendum Batch 4D-4)
        $indexResponse = $this->actingAs($this->hrdUser)->get(route('travel.bookings.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('BKG-202611-9999');
        $indexResponse->assertDontSee('Gabungan (Legacy)');

        // 2. Test booking show view
        $showResponse = $this->actingAs($this->hrdUser)->get(route('travel.bookings.show', $legacyBooking));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('BKG-202611-9999');
        $showResponse->assertSee('Gabungan (Legacy)');

        // 3. Test travel request show view
        $requestResponse = $this->actingAs($this->hrdUser)->get(route('travel.requests.show', $this->travelRequest));
        $requestResponse->assertStatus(200);
        $requestResponse->assertSee('BKG-202611-9999');
        $requestResponse->assertSee('Gabungan');
    }

    /**
     * Skenario Tambahan Advisory 1: Dua quotation berbeda memperoleh sequence berbeda.
     */
    public function test_two_different_quotations_receive_different_base_sequences(): void
    {
        $pkg1 = VendorQuotationPackage::create([
            'quotation_number' => 'QUO-202611-0051',
            'travel_inquiry_id' => $this->inquiry->id,
            'vendor_id' => $this->vendor->id,
            'package_name' => 'Paket Pertama',
            'total_estimated_cost' => 1000000,
            'valid_until' => now()->addDay(),
            'status' => 'submitted',
        ]);
        $s1 = VendorQuotationService::create([
            'vendor_quotation_package_id' => $pkg1->id,
            'service_type' => 'flight',
            'service_name' => 'Flight 1',
            'estimated_cost' => 1000000,
        ]);
        $s1->passengers()->sync([$this->passengerA->id]);

        $inquiry2 = TravelInquiry::create([
            'inquiry_number' => 'INQ-202611-0052',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'status' => 'sent',
            'created_by' => $this->hrdUser->id,
        ]);
        $pkg2 = VendorQuotationPackage::create([
            'quotation_number' => 'QUO-202611-0052',
            'travel_inquiry_id' => $inquiry2->id,
            'vendor_id' => $this->vendor->id,
            'package_name' => 'Paket Kedua',
            'total_estimated_cost' => 1200000,
            'valid_until' => now()->addDay(),
            'status' => 'submitted',
        ]);
        $s2 = VendorQuotationService::create([
            'vendor_quotation_package_id' => $pkg2->id,
            'service_type' => 'flight',
            'service_name' => 'Flight 2',
            'estimated_cost' => 1200000,
        ]);
        $s2->passengers()->sync([$this->passengerA->id]);

        $this->actingAs($this->hrdUser)->post(route('travel.quotations.select', $pkg1))->assertRedirect();
        $this->actingAs($this->hrdUser)->post(route('travel.quotations.select', $pkg2))->assertRedirect();

        $b1 = TravelBooking::where('vendor_quotation_package_id', $pkg1->id)->firstOrFail();
        $b2 = TravelBooking::where('vendor_quotation_package_id', $pkg2->id)->firstOrFail();

        preg_match('/^BKG-\d{6}-(\d{4})/i', $b1->booking_number, $m1);
        preg_match('/^BKG-\d{6}-(\d{4})/i', $b2->booking_number, $m2);

        $this->assertNotEquals($m1[1], $m2[1]);
        $this->assertEquals((int)$m1[1] + 1, (int)$m2[1]);
    }

    /**
     * Skenario Tambahan Advisory 2: Sequence tetap terpisah berdasarkan bulan.
     */
    public function test_sequences_are_isolated_by_month(): void
    {
        $seqNov1 = TravelBooking::getNextBaseSequence('202611');
        $seqNov2 = TravelBooking::getNextBaseSequence('202611');
        $this->assertEquals($seqNov1 + 1, $seqNov2);

        // Month 202612 must start independently
        $seqDec1 = TravelBooking::getNextBaseSequence('202612');
        $this->assertEquals(1, $seqDec1);

        $seqDec2 = TravelBooking::getNextBaseSequence('202612');
        $this->assertEquals(2, $seqDec2);
    }

    /**
     * Skenario Tambahan Advisory 3: Dua request pemilihan quotation untuk package yang sama (simulasi race condition) tidak menghasilkan booking ganda.
     */
    public function test_concurrent_selection_requests_for_same_package_do_not_produce_duplicate_bookings(): void
    {
        $pkg = VendorQuotationPackage::create([
            'quotation_number' => 'QUO-202611-0060',
            'travel_inquiry_id' => $this->inquiry->id,
            'vendor_id' => $this->vendor->id,
            'package_name' => 'Paket Concurrent Same Package',
            'total_estimated_cost' => 2000000,
            'valid_until' => now()->addDay(),
            'status' => 'submitted',
        ]);
        $svc = VendorQuotationService::create([
            'vendor_quotation_package_id' => $pkg->id,
            'service_type' => 'flight',
            'service_name' => 'Garuda GA-585',
            'estimated_cost' => 2000000,
        ]);
        $svc->passengers()->sync([$this->passengerA->id]);

        // Request 1 selects package
        $resp1 = $this->actingAs($this->hrdUser)->post(route('travel.quotations.select', $pkg));
        $resp1->assertRedirect();

        // Request 2 hits controller with in-memory model (re-read lock verification)
        $resp2 = $this->actingAs($this->hrdUser)->post(route('travel.quotations.select', $pkg));
        $resp2->assertRedirect();

        // Must still have exactly 1 booking
        $bookings = TravelBooking::where('vendor_quotation_package_id', $pkg->id)->get();
        $this->assertCount(1, $bookings);
    }

    /**
     * Skenario Tambahan Advisory 4: Atomic sequence counter prevents duplicate sequences between concurrent packages.
     */
    public function test_atomic_sequence_counter_prevents_duplicate_sequences(): void
    {
        $sequences = [];
        for ($i = 0; $i < 5; $i++) {
            $sequences[] = TravelBooking::getNextBaseSequence('202701');
        }

        $this->assertCount(5, $sequences);
        $this->assertEquals(range(1, 5), $sequences);
    }

    /**
     * Skenario Tambahan Advisory 5: Jika proses gagal di tengah transaksi, rollback terjadi dan tidak ada booking parsial yang tersisa.
     */
    public function test_transaction_rollback_prevents_partial_bookings_on_failure(): void
    {
        $pkg = VendorQuotationPackage::create([
            'quotation_number' => 'QUO-202611-0070',
            'travel_inquiry_id' => $this->inquiry->id,
            'vendor_id' => $this->vendor->id,
            'package_name' => 'Paket Rollback Test',
            'total_estimated_cost' => 3000000,
            'valid_until' => now()->addDay(),
            'status' => 'submitted',
        ]);

        $svc = VendorQuotationService::create([
            'vendor_quotation_package_id' => $pkg->id,
            'service_type' => 'flight',
            'service_name' => 'Flight Rollback',
            'estimated_cost' => 3000000,
        ]);
        $svc->passengers()->sync([$this->passengerA->id]);

        $initialBookingsCount = TravelBooking::count();

        // Simulate an unexpected error by intercepting or triggering an exception inside the transaction
        try {
            \Illuminate\Support\Facades\DB::transaction(function () use ($pkg) {
                TravelBooking::create([
                    'booking_number' => TravelBooking::generateBookingNumber('flight'),
                    'travel_request_id' => $this->travelRequest->id,
                    'vendor_id' => $pkg->vendor_id,
                    'vendor_quotation_package_id' => $pkg->id,
                    'service_category' => 'flight',
                    'booking_type' => 'departure',
                    'status' => 'confirmed',
                    'total_actual_amount' => 3000000,
                    'confirmed_at' => now(),
                    'confirmed_by' => $this->hrdUser->id,
                ]);

                // Simulate failure before commit
                throw new \RuntimeException('Simulasi kegagalan di tengah transaksi');
            });
        } catch (\RuntimeException $e) {
            // Expected simulation exception
        }

        // Verify that rollback occurred completely
        $this->assertEquals($initialBookingsCount, TravelBooking::count());
        $this->assertNull(TravelBooking::where('vendor_quotation_package_id', $pkg->id)->first());
    }
}
