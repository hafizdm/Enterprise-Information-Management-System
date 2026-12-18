<?php

namespace Tests\Feature\Travel;

use App\Models\Division;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Project;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\TravelRequestPassenger;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class PassengerBirthInformationTest extends TestCase
{
    use RefreshDatabase;

    protected User $hrdUser;
    protected User $siteUser;
    protected Project $testProject;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Queue::fake();

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $division = Division::create(['name' => 'Engineering', 'code' => 'ENG', 'is_active' => true]);
        $position = Position::create(['name' => 'Engineer', 'code' => 'ENG-01', 'division_id' => $division->id, 'is_active' => true]);

        $this->testProject = Project::create([
            'name' => 'Proyek IKN Phase 6.3.6',
            'location' => 'Penajam Paser Utara',
            'cost_center' => 'CC-IKN-636',
        ]);

        Employee::create([
            'nik' => 'EMP-636-001',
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
    }

    public function test_create_form_displays_optional_birth_fields_and_clone_resets_both_to_empty(): void
    {
        $response = $this->actingAs($this->siteUser)->get(route('travel.requests.create'));

        $response->assertStatus(200);
        $response->assertSee('name="passengers[0][place_of_birth]"', false);
        $response->assertSee('name="passengers[0][date_of_birth]"', false);
        $response->assertSee('Contoh: Jakarta', false);
        $response->assertSee('dd/mm/yyyy', false);
        $response->assertDontSee('name="place_of_birth"', false);
        $response->assertDontSee('name="date_of_birth"', false);

        $html = $response->getContent();
        $this->assertSame(
            0,
            preg_match('/name="passengers\[0\]\[(place_of_birth|date_of_birth)\]"[^>]*\brequired\b/', $html),
            'Field place_of_birth dan date_of_birth tidak boleh memiliki atribut required'
        );

        // Pastikan JS clone tidak mengisi default hari ini pada pax-dob-input
        $response->assertSee("!input.classList.contains('pax-dob-input')", false);
    }

    public function test_project_travel_allows_empty_birth_fields_and_saves_null(): void
    {
        $payload = [
            'project_id' => $this->testProject->id,
            'travel_category' => 'domestic',
            'request_date' => '2026-12-03',
            'passengers' => [
                [
                    'passenger_name' => 'Budi Tanpa Lahir',
                    'id_card_type' => 'ktp',
                    'id_card_number' => '3171012345678901',
                    'gender' => 'male',
                    'place_of_birth' => '',
                    'date_of_birth' => '',
                    'phone_number' => '08123456789',
                    'travel_purpose' => 'rota_on',
                    'service_type' => 'flight',
                    'origin' => 'Jakarta (CGK)',
                    'destination' => 'Balikpapan (BPN)',
                    'ticket_booking_plan' => 'one_way',
                    'departure_date' => '2026-12-10',
                    'departure_time_window' => 'Pagi',
                ],
            ],
        ];

        $response = $this->actingAs($this->siteUser)->post(route('travel.requests.store'), $payload);
        $response->assertRedirect();

        $tr = TravelRequest::latest('id')->firstOrFail();
        $pax = $tr->passengers->firstOrFail();

        $this->assertNull($pax->place_of_birth);
        $this->assertNull($pax->date_of_birth);
    }

    public function test_project_travel_saves_different_birth_information_per_passenger_card_and_displays_on_detail(): void
    {
        $payload = [
            'project_id' => $this->testProject->id,
            'travel_category' => 'domestic',
            'request_date' => '2026-12-03',
            'passengers' => [
                [
                    'passenger_name' => 'Masduki Ribut',
                    'id_card_type' => 'ktp',
                    'id_card_number' => '324455423533',
                    'gender' => 'male',
                    'place_of_birth' => 'Jakarta',
                    'date_of_birth' => '1990-05-14',
                    'phone_number' => '08111111111',
                    'travel_purpose' => 'rota_on',
                    'service_type' => 'flight',
                    'origin' => 'Jakarta (CGK)',
                    'destination' => 'Lombok (LOP)',
                    'ticket_booking_plan' => 'one_way',
                    'departure_date' => '2026-12-10',
                    'departure_time_window' => 'Pagi',
                ],
                [
                    'passenger_name' => 'Etik Setiadi',
                    'id_card_type' => 'ktp',
                    'id_card_number' => '345452342324',
                    'gender' => 'female',
                    'place_of_birth' => 'Surabaya',
                    'date_of_birth' => '1994-11-22',
                    'phone_number' => '08222222222',
                    'travel_purpose' => 'mobilization',
                    'service_type' => 'hotel',
                    'hotel_city' => 'Mataram',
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

        $this->assertEquals('Jakarta', $flightPax->place_of_birth);
        $this->assertEquals('1990-05-14', $flightPax->date_of_birth?->toDateString());

        $this->assertEquals('Surabaya', $hotelGuest->place_of_birth);
        $this->assertEquals('1994-11-22', $hotelGuest->date_of_birth?->toDateString());

        $showResponse = $this->actingAs($this->hrdUser)->get(route('travel.requests.show', $tr));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('Tempat Lahir', false);
        $showResponse->assertSee('Tanggal Lahir', false);
        $showResponse->assertSee('Jakarta', false);
        $showResponse->assertSee('14/05/1990', false);
        $showResponse->assertSee('Surabaya', false);
        $showResponse->assertSee('22/11/1994', false);
    }

    public function test_detail_view_handles_legacy_null_birth_fields_gracefully(): void
    {
        $legacyTr = TravelRequest::create([
            'request_number' => 'TRV-202612-0999',
            'source_type' => 'project',
            'project_id' => $this->testProject->id,
            'request_date' => '2026-12-03',
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Surabaya (SUB)',
            'departure_date' => '2026-12-10',
            'need_flight' => true,
            'status' => 'pending',
            'created_by' => $this->siteUser->id,
        ]);

        TravelRequestPassenger::create([
            'travel_request_id' => $legacyTr->id,
            'passenger_name' => 'Legacy Null Birth',
            'service_type' => 'flight',
            'place_of_birth' => null,
            'date_of_birth' => null,
        ]);

        $response = $this->actingAs($this->hrdUser)->get(route('travel.requests.show', $legacyTr));
        $response->assertStatus(200);
        $response->assertSee('Legacy Null Birth', false);
        $response->assertSee('-', false);
    }
}
