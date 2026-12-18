<?php

namespace Tests\Feature\Travel;

use App\Enums\Travel\PassengerTravelPurpose;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Project;
use App\Models\Spd;
use App\Models\Travel\TravelBooking;
use App\Models\Travel\TravelBookingService;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\TravelRequestPassenger;
use App\Models\Travel\Vendor;
use App\Models\User;
use App\Services\Travel\TravelRequestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class PassengerTravelPurposeTest extends TestCase
{
    use RefreshDatabase;

    protected User $hrdUser;
    protected User $siteUser;
    protected Project $testProject;
    protected Employee $employeeA;
    protected Vendor $vendor;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Queue::fake();

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $division = Division::create(['name' => 'Engineering', 'code' => 'ENG', 'is_active' => true]);
        $position = Position::create(['name' => 'Engineer', 'code' => 'ENG-01', 'division_id' => $division->id, 'is_active' => true]);

        $this->testProject = Project::create([
            'name' => 'Proyek IKN Phase 6.3',
            'location' => 'Penajam Paser Utara',
            'cost_center' => 'CC-IKN-63',
        ]);

        $this->employeeA = Employee::create([
            'nik' => 'EMP-63-001',
            'nik_ktp' => '6401010101900001',
            'full_name' => 'Ahmad Fauzi',
            'email' => 'ahmad.fauzi@rapid-infra.co.id',
            'religion' => 'Islam',
            'gender' => 'male',
            'phone_number' => '081234567890',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'project_id' => $this->testProject->id,
            'employee_status' => 'permanent',
        ]);

        $this->hrdUser = User::create([
            'username' => 'hrd.travel',
            'email' => 'hrd.travel@rapid-infra.co.id',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->hrdUser->assignRole('HRD');

        $this->siteUser = User::create([
            'username' => 'site.hr',
            'email' => 'site.hr@rapid-infra.co.id',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->siteUser->assignRole('HR/GA Site');

        $this->vendor = Vendor::create([
            'code' => 'VND-63-01',
            'name' => 'PT Travel Test',
            'email' => 'sales@traveltest.co.id',
            'phone' => '021-5550001',
            'is_active' => true,
        ]);
    }

    public function test_project_travel_create_renders_per_passenger_travel_purpose_options_without_global_header_field(): void
    {
        $response = $this->actingAs($this->siteUser)->get(route('travel.requests.create'));

        $response->assertStatus(200);
        $response->assertSee('name="passengers[0][travel_purpose]"', false);
        $response->assertSee('-- Pilih Travel Purpose --', false);

        foreach (PassengerTravelPurpose::options() as $value => $label) {
            $response->assertSee('value="' . $value . '"', false);
            $response->assertSee($label, false);
        }

        // Pastikan tidak ada field global header travel_purpose
        $response->assertDontSee('name="travel_purpose"', false);
        // Pastikan JS clone reset menjaga selectedIndex = 0
        $response->assertSee('sel.selectedIndex = 0;', false);
    }

    public function test_project_travel_store_requires_valid_travel_purpose_per_passenger(): void
    {
        $basePayload = [
            'project_id' => $this->testProject->id,
            'travel_category' => 'domestic',
            'request_date' => '2026-12-01',
            'passengers' => [
                [
                    'passenger_name' => 'Budi Santoso',
                    'id_card_type' => 'ktp',
                    'id_card_number' => '3171012345678901',
                    'gender' => 'male',
                    'phone_number' => '08123456789',
                    'service_type' => 'flight',
                    'origin' => 'Jakarta (CGK)',
                    'destination' => 'Balikpapan (BPN)',
                    'ticket_booking_plan' => 'one_way',
                    'departure_date' => '2026-12-10',
                    'departure_time_window' => 'Pagi',
                ],
            ],
        ];

        // Kosong / tidak dikirim
        $missingResponse = $this->actingAs($this->siteUser)->post(route('travel.requests.store'), $basePayload);
        $missingResponse->assertSessionHasErrors(['passengers.0.travel_purpose']);

        // Nilai tidak valid
        $invalidPayload = $basePayload;
        $invalidPayload['passengers'][0]['travel_purpose'] = 'invalid_purpose';
        $invalidResponse = $this->actingAs($this->siteUser)->post(route('travel.requests.store'), $invalidPayload);
        $invalidResponse->assertSessionHasErrors(['passengers.0.travel_purpose']);
    }

    public function test_project_travel_store_saves_independent_travel_purposes_across_cards_and_displays_read_only(): void
    {
        $payload = [
            'project_id' => $this->testProject->id,
            'travel_category' => 'domestic',
            'request_date' => '2026-12-01',
            'passengers' => [
                [
                    'passenger_name' => 'Hafizd Muhammad',
                    'id_card_type' => 'ktp',
                    'id_card_number' => '1471072709960021',
                    'gender' => 'male',
                    'phone_number' => '08123456789',
                    'travel_purpose' => 'rota_on',
                    'service_type' => 'flight',
                    'origin' => 'Jakarta (CGK)',
                    'destination' => 'Balikpapan (BPN)',
                    'ticket_booking_plan' => 'one_way',
                    'departure_date' => '2026-12-10',
                    'departure_time_window' => 'Pagi',
                ],
                [
                    'passenger_name' => 'Hafizd Muhammad',
                    'id_card_type' => 'ktp',
                    'id_card_number' => '1471072709960021',
                    'gender' => 'male',
                    'phone_number' => '08123456789',
                    'travel_purpose' => 'mobilization',
                    'service_type' => 'hotel',
                    'hotel_city' => 'Balikpapan',
                    'hotel_check_in' => '2026-12-10',
                    'hotel_check_out' => '2026-12-12',
                    'hotel_rooms' => 1,
                ],
            ],
        ];

        $response = $this->actingAs($this->siteUser)->post(route('travel.requests.store'), $payload);
        $response->assertRedirect();

        $tr = TravelRequest::latest('id')->firstOrFail();
        $flightPax = $tr->flightPassengers->firstOrFail();
        $hotelGuest = $tr->hotelGuests->firstOrFail();

        $this->assertEquals('rota_on', $flightPax->travel_purpose);
        $this->assertNull($flightPax->return_travel_purpose);
        $this->assertEquals('mobilization', $hotelGuest->travel_purpose);
        $this->assertNull($hotelGuest->return_travel_purpose);

        $showResponse = $this->actingAs($this->hrdUser)->get(route('travel.requests.show', $tr));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('ROTA ON', false);
        $showResponse->assertSee('MOBILIZATION', false);
    }

    public function test_spd_pp_auto_sync_sets_visit_on_and_visit_off_for_flight_and_visit_on_for_hotel(): void
    {
        $spd = Spd::create([
            'spd_number' => 'SPD/2026/12/0101',
            'document_year' => 2026,
            'document_sequence' => 101,
            'employee_id' => $this->employeeA->id,
            'project_id' => $this->testProject->id,
            'manager_id' => $this->employeeA->id,
            'approval_document_id' => $this->employeeA->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta (CGK)',
            'destination' => 'Lombok (LOP)',
            'date_departure' => '2026-12-10',
            'date_return' => '2026-12-14',
            'total_days' => 5,
            'transportation' => 'plane',
            'preferred_airline' => 'Garuda Indonesia',
            'preferred_hotel' => 'Hotel Santika',
            'ticket_booking_plan' => 'pp',
            'purpose' => 'Site audit',
            'status' => 'approved',
            'created_by' => $this->hrdUser->id,
        ]);

        $service = app(TravelRequestService::class);
        $tr = $service->syncFromApprovedSpd($spd);

        $this->assertNotNull($tr);
        $flightPax = $tr->flightPassengers->firstOrFail();
        $hotelGuest = $tr->hotelGuests->firstOrFail();

        $this->assertEquals('visit_on', $flightPax->travel_purpose);
        $this->assertEquals('visit_off', $flightPax->return_travel_purpose);
        $this->assertEquals('visit_on', $hotelGuest->travel_purpose);
        $this->assertNull($hotelGuest->return_travel_purpose);

        // Repeat sync preserves data & travel purpose
        $service->syncPassengersForRequest($tr);
        $flightPax->refresh();
        $hotelGuest->refresh();

        $this->assertEquals('6401010101900001', $flightPax->id_card_number);
        $this->assertEquals('081234567890', $flightPax->phone_number);
        $this->assertEquals('visit_on', $flightPax->travel_purpose);
        $this->assertEquals('visit_off', $flightPax->return_travel_purpose);
        $this->assertEquals('visit_on', $hotelGuest->travel_purpose);
        $this->assertNull($hotelGuest->return_travel_purpose);
    }

    public function test_spd_one_way_auto_sync_sets_visit_on_and_null_return_purpose(): void
    {
        $spd = Spd::create([
            'spd_number' => 'SPD/2026/12/0102',
            'document_year' => 2026,
            'document_sequence' => 102,
            'employee_id' => $this->employeeA->id,
            'project_id' => $this->testProject->id,
            'manager_id' => $this->employeeA->id,
            'approval_document_id' => $this->employeeA->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta (CGK)',
            'destination' => 'Surabaya (SUB)',
            'date_departure' => '2026-12-10',
            'date_return' => '2026-12-10',
            'total_days' => 1,
            'transportation' => 'plane',
            'ticket_booking_plan' => 'one_way',
            'purpose' => 'One-way inspection',
            'status' => 'approved',
            'created_by' => $this->hrdUser->id,
        ]);

        $tr = app(TravelRequestService::class)->syncFromApprovedSpd($spd);
        $this->assertNotNull($tr);

        $flightPax = $tr->flightPassengers->firstOrFail();
        $this->assertEquals('visit_on', $flightPax->travel_purpose);
        $this->assertNull($flightPax->return_travel_purpose);
    }

    public function test_spd_unknown_or_empty_ticket_booking_plan_yields_null_travel_purpose(): void
    {
        $spd = Spd::create([
            'spd_number' => 'SPD/2026/12/0103',
            'document_year' => 2026,
            'document_sequence' => 103,
            'employee_id' => $this->employeeA->id,
            'project_id' => $this->testProject->id,
            'manager_id' => $this->employeeA->id,
            'approval_document_id' => $this->employeeA->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta (CGK)',
            'destination' => 'Balikpapan (BPN)',
            'date_departure' => '2026-12-10',
            'date_return' => '2026-12-12',
            'total_days' => 3,
            'transportation' => 'plane',
            'ticket_booking_plan' => 'pp',
            'purpose' => 'Unknown plan test',
            'status' => 'approved',
            'created_by' => $this->hrdUser->id,
        ]);

        // Simulasikan nilai ticket_booking_plan tidak dikenal
        DB::table('spds')->where('id', $spd->id)->update(['ticket_booking_plan' => 'unknown_plan']);
        $spd->refresh();

        $tr = app(TravelRequestService::class)->syncFromApprovedSpd($spd);
        $this->assertNotNull($tr);

        $flightPax = $tr->flightPassengers->firstOrFail();
        $this->assertNull($flightPax->travel_purpose);
        $this->assertNull($flightPax->return_travel_purpose);
    }

    public function test_spd_create_form_does_not_expose_travel_purpose_input(): void
    {
        $response = $this->actingAs($this->hrdUser)->get(route('spds.create'));

        $response->assertStatus(200);
        $response->assertDontSee('name="travel_purpose"', false);
        $response->assertDontSee('name="return_travel_purpose"', false);
    }

    public function test_booking_show_displays_segment_aware_travel_purpose_and_handles_legacy_null(): void
    {
        $trSpd = TravelRequest::create([
            'request_number' => 'TRV-202612-0901',
            'source_type' => 'spd',
            'project_id' => $this->testProject->id,
            'request_date' => '2026-12-01',
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Balikpapan (BPN)',
            'departure_date' => '2026-12-10',
            'return_date' => '2026-12-14',
            'need_flight' => true,
            'status' => 'booking_process',
            'created_by' => $this->hrdUser->id,
        ]);

        $paxPp = TravelRequestPassenger::create([
            'travel_request_id' => $trSpd->id,
            'employee_id' => $this->employeeA->id,
            'passenger_name' => 'Ahmad Fauzi',
            'service_type' => 'flight',
            'travel_purpose' => 'visit_on',
            'return_travel_purpose' => 'visit_off',
        ]);

        $this->assertEquals('VISIT ON', $paxPp->resolveTravelPurposeLabelForSegment('departure'));
        $this->assertEquals('VISIT OFF', $paxPp->resolveTravelPurposeLabelForSegment('return'));
        $this->assertEquals('VISIT ON', $paxPp->resolveTravelPurposeLabelForSegment(null));

        $returnBooking = TravelBooking::create([
            'booking_number' => 'BKG-202612-0901',
            'travel_request_id' => $trSpd->id,
            'vendor_id' => $this->vendor->id,
            'status' => 'confirmed',
            'total_actual_amount' => 1500000,
            'confirmed_at' => now(),
            'confirmed_by' => $this->hrdUser->id,
        ]);

        $bookingService = TravelBookingService::create([
            'travel_booking_id' => $returnBooking->id,
            'service_type' => 'flight',
            'trip_segment' => 'return',
            'service_name' => 'Garuda Return',
            'actual_cost' => 1500000,
            'status' => 'booked',
        ]);
        $bookingService->passengers()->attach($paxPp->id);

        $bookingResponse = $this->actingAs($this->hrdUser)->get(route('travel.bookings.show', $returnBooking));
        $bookingResponse->assertStatus(200);
        $bookingResponse->assertSee('VISIT OFF', false);

        $html = $bookingResponse->getContent();
        $posPenumpang = strpos($html, '>Penumpang</th>');
        $posPurpose = strpos($html, '>Travel Purpose</th>');
        $posNik = strpos($html, '>NIK</th>');

        $this->assertNotFalse($posPenumpang);
        $this->assertNotFalse($posPurpose);
        $this->assertNotFalse($posNik);
        $this->assertTrue($posPenumpang < $posPurpose && $posPurpose < $posNik, 'Kolom Travel Purpose harus berada di antara Penumpang dan NIK');

        // Pastikan di dalam sel Penumpang tidak ada badge Travel Purpose lagi
        $this->assertSame(
            1,
            preg_match('/<td>\s*<div[^>]*>\s*<span>Ahmad Fauzi<\/span>\s*<\/div>\s*<\/td>/s', $html),
            'Kolom Penumpang hanya boleh berisi nama penumpang tanpa badge Travel Purpose'
        );

        // Legacy null passenger on TravelRequest & Booking
        $legacyTr = TravelRequest::create([
            'request_number' => 'TRV-202612-0902',
            'source_type' => 'project',
            'project_id' => $this->testProject->id,
            'request_date' => '2026-12-01',
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Surabaya (SUB)',
            'departure_date' => '2026-12-10',
            'need_flight' => true,
            'status' => 'pending',
            'created_by' => $this->siteUser->id,
        ]);

        $legacyPax = TravelRequestPassenger::create([
            'travel_request_id' => $legacyTr->id,
            'passenger_name' => 'Legacy Passenger',
            'service_type' => 'flight',
            'travel_purpose' => null,
            'return_travel_purpose' => null,
        ]);

        $this->assertNull($legacyPax->resolveTravelPurposeLabelForSegment('departure'));

        $legacyShow = $this->actingAs($this->hrdUser)->get(route('travel.requests.show', $legacyTr));
        $legacyShow->assertStatus(200);
        $legacyShow->assertSee('Legacy Passenger', false);
    }
}
