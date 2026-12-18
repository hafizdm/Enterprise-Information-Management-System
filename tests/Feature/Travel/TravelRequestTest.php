<?php

namespace Tests\Feature\Travel;

use App\Jobs\Travel\SyncApprovedSpdToTravelJob;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Project;
use App\Models\Spd;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\TravelRequestPassenger;
use App\Models\User;
use App\Services\Travel\TravelRequestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TravelRequestTest extends TestCase
{
    use RefreshDatabase;

    protected User $hrdUser;
    protected User $siteUser;
    protected User $adminUser;
    protected User $regularEmployeeUser;
    protected Project $testProject;
    protected Employee $employeeTraveler;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $division = Division::create(['name' => 'Engineering', 'code' => 'ENG', 'is_active' => true]);
        $position = Position::create(['name' => 'Engineer', 'code' => 'ENG-01', 'division_id' => $division->id, 'is_active' => true]);

        $this->testProject = Project::create([
            'name' => 'Proyek IKN Tol',
            'location' => 'Penajam Paser Utara',
            'cost_center' => 'CC-IKN-01',
        ]);

        $this->employeeTraveler = Employee::create([
            'nik' => 'EMP-TRV-001',
            'full_name' => 'Budi Santoso',
            'email' => 'budi.santoso@rapid-infra.co.id',
            'religion' => 'Islam',
            'gender' => 'male',
            'phone_number' => '08123456789',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'project_id' => $this->testProject->id,
            'employee_status' => 'permanent',
        ]);

        // HR/GA HO uses existing HRD role
        $this->hrdUser = User::create([
            'username' => 'hrd.travel',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->hrdUser->assignRole('HRD');

        // Site HR/GA uses role HR/GA Site
        $this->siteUser = User::create([
            'username' => 'site.hr',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->siteUser->assignRole('HR/GA Site');

        // Administrator without travel operational access
        $this->adminUser = User::create([
            'username' => 'admin.system',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->adminUser->assignRole('System Administrator');

        $this->regularEmployeeUser = User::create([
            'username' => 'regular.user',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->regularEmployeeUser->assignRole('Employee');
    }

    public function test_guest_is_redirected_to_login_from_travel_requests(): void
    {
        $response = $this->get(route('travel.requests.index'));
        $response->assertStatus(302);
        $response->assertRedirect('/login');
    }

    public function test_unauthorized_user_cannot_access_central_queue(): void
    {
        $response = $this->actingAs($this->regularEmployeeUser)->get(route('travel.requests.index'));
        $response->assertStatus(403);
    }

    public function test_system_admin_without_travel_permission_cannot_access_central_queue(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('travel.requests.index'));
        $response->assertStatus(403);
    }

    public function test_site_hr_role_can_view_central_queue(): void
    {
        $response = $this->actingAs($this->siteUser)->get(route('travel.requests.index'));
        $response->assertStatus(200);
        $response->assertSee('Antrean Permintaan Perjalanan');
    }

    public function test_hrd_ho_role_can_view_central_queue(): void
    {
        $response = $this->actingAs($this->hrdUser)->get(route('travel.requests.index'));
        $response->assertStatus(200);
        $response->assertSee('Antrean Permintaan Perjalanan');
    }

    public function test_site_user_can_create_project_travel_request_with_manual_multi_passenger_input(): void
    {
        // Notice: Passengers are completely manually input, NO employee_id or relation to employees
        $payload = [
            'project_id' => $this->testProject->id,
            'travel_category' => 'domestic',
            'request_date' => now()->toDateString(),
            'departure_date' => now()->addDays(5)->toDateString(),
            'departure_time_window' => 'Pagi 07:00 - 10:00',
            'return_date' => now()->addDays(10)->toDateString(),
            'return_time_window' => 'Sore 16:00 - 19:00',
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Balikpapan (BPN)',
            'need_flight' => 1,
            'need_hotel' => 1,
            'need_local_transport' => 1,
            'notes' => 'Mobilisasi tim konstruksi lapangan.',
            'passengers' => [
                [
                    'passenger_name' => 'Dr. Robert Kurniawan',
                    'id_card_type' => 'ktp',
                    'id_card_number' => '3171012345678901',
                    'gender' => 'male',
                    'phone_number' => '08123456789',
                    'specific_needs' => 'Bagasi 20kg alat ukur',
                ],
                [
                    'passenger_name' => 'Michael Smith (Expert Consultant)',
                    'id_card_type' => 'passport',
                    'id_card_number' => 'A12345678',
                    'gender' => 'male',
                    'phone_number' => '+628198765432',
                    'specific_needs' => 'Vegetarian meal',
                ],
            ],
        ];

        $response = $this->actingAs($this->siteUser)->post(route('travel.requests.store'), $payload);
        $response->assertStatus(302);

        $this->assertDatabaseHas('travel_requests', [
            'source_type' => 'project',
            'project_id' => $this->testProject->id,
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Balikpapan (BPN)',
            'status' => 'pending',
            'need_flight' => 1,
            'need_hotel' => 1,
            'need_local_transport' => 1,
            'created_by' => $this->siteUser->id,
        ]);

        $travelRequest = TravelRequest::where('source_type', 'project')->first();
        $this->assertNotNull($travelRequest);
        $this->assertCount(2, $travelRequest->passengers);

        // Verify manual input data in passengers table
        $p1 = $travelRequest->passengers->where('passenger_name', 'Dr. Robert Kurniawan')->first();
        $this->assertNotNull($p1);
        $this->assertEquals('ktp', $p1->id_card_type);
        $this->assertEquals('3171012345678901', $p1->id_card_number);
        $this->assertNull($p1->employee_id); // No employee relation required

        $p2 = $travelRequest->passengers->where('passenger_name', 'Michael Smith (Expert Consultant)')->first();
        $this->assertNotNull($p2);
        $this->assertEquals('passport', $p2->id_card_type);
        $this->assertEquals('A12345678', $p2->id_card_number);
        $this->assertEquals('Vegetarian meal', $p2->specific_needs);
        $this->assertNull($p2->employee_id);
    }

    public function test_spd_sync_job_creates_travel_request_idempotently(): void
    {
        $spd = Spd::create([
            'spd_number' => 'SPD/2026/11/0001',
            'document_year' => 2026,
            'document_sequence' => 1,
            'employee_id' => $this->employeeTraveler->id,
            'project_id' => $this->testProject->id,
            'manager_id' => $this->employeeTraveler->id,
            'approval_document_id' => $this->employeeTraveler->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta',
            'destination' => 'Surabaya',
            'date_departure' => now()->addDays(3)->toDateString(),
            'date_return' => now()->addDays(7)->toDateString(),
            'total_days' => 4,
            'transportation' => 'plane',
            'purpose' => 'Inspeksi berkala',
            'status' => 'approved',
            'created_by' => $this->hrdUser->id,
        ]);

        // Dispatch sync job
        $service = app(TravelRequestService::class);
        $job = new SyncApprovedSpdToTravelJob($spd->id);
        $job->handle($service);

        $this->assertDatabaseHas('travel_requests', [
            'source_type' => 'spd',
            'spd_id' => $spd->id,
            'origin' => 'Jakarta',
            'destination' => 'Surabaya',
            'need_flight' => 1,
            'status' => 'pending',
        ]);

        $tr = TravelRequest::where('spd_id', $spd->id)->first();
        $this->assertNotNull($tr);
        $this->assertCount(1, $tr->passengers);
        $this->assertEquals('Budi Santoso', $tr->passengers->first()->passenger_name);

        // Run again to verify idempotency
        $job->handle($service);
        $this->assertEquals(1, TravelRequest::where('spd_id', $spd->id)->count());
    }

    public function test_reconcile_command_syncs_missing_approved_spds(): void
    {
        $spd = Spd::create([
            'spd_number' => 'SPD/RECON/001',
            'document_year' => 2026,
            'document_sequence' => 2,
            'employee_id' => $this->employeeTraveler->id,
            'project_id' => $this->testProject->id,
            'manager_id' => $this->employeeTraveler->id,
            'approval_document_id' => $this->employeeTraveler->id,
            'travel_type' => 'domestic',
            'from' => 'Bandung',
            'destination' => 'Medan',
            'date_departure' => now()->addDays(2)->toDateString(),
            'date_return' => now()->addDays(5)->toDateString(),
            'total_days' => 3,
            'transportation' => 'plane',
            'purpose' => 'Reconciliation test',
            'status' => 'pending_manager',
            'created_by' => $this->hrdUser->id,
        ]);

        Spd::where('id', $spd->id)->update(['status' => 'approved']);

        $this->assertDatabaseMissing('travel_requests', ['spd_id' => $spd->id]);

        $this->artisan('travel:reconcile-spd-requests')
            ->assertExitCode(0);

        $this->assertDatabaseHas('travel_requests', [
            'spd_id' => $spd->id,
            'origin' => 'Bandung',
            'destination' => 'Medan',
        ]);
    }

    public function test_sync_passenger_maps_valid_nik_correctly(): void
    {
        $division = Division::first();
        $position = Position::first();

        $employee = Employee::create([
            'nik' => 'HO20260099',
            'nik_ktp' => '3201234567890001',
            'full_name' => 'Valid KTP Citizen',
            'email' => 'citizen@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'female',
            'phone_number' => '0811223344',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'project_id' => $this->testProject->id,
            'employee_status' => 'permanent',
        ]);

        $spd = Spd::create([
            'spd_number' => 'SPD/NIK/001',
            'document_year' => 2026,
            'document_sequence' => 10,
            'employee_id' => $employee->id,
            'project_id' => $this->testProject->id,
            'manager_id' => $employee->id,
            'approval_document_id' => $employee->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta',
            'destination' => 'Surabaya',
            'date_departure' => now()->addDays(2)->toDateString(),
            'date_return' => now()->addDays(5)->toDateString(),
            'total_days' => 3,
            'transportation' => 'plane',
            'purpose' => 'Test valid NIK mapping',
            'status' => 'approved',
            'created_by' => $this->hrdUser->id,
        ]);

        $service = app(TravelRequestService::class);
        $tr = $service->syncFromApprovedSpd($spd);

        $passenger = $tr->passengers->first();
        $this->assertEquals('Valid KTP Citizen', $passenger->passenger_name);
        $this->assertEquals('3201234567890001', $passenger->id_card_number);
        $this->assertEquals('female', $passenger->gender);
    }

    public function test_sync_passenger_does_not_fallback_to_employee_number_or_username(): void
    {
        $division = Division::first();
        $position = Position::first();

        // Employee where nik is an employee number (HO20250320)
        $employee = Employee::create([
            'nik' => 'HO20250320',
            'full_name' => 'Gilbert Tester',
            'email' => 'gilbert@rapidinfrastruktur.com',
            'religion' => 'Kristen',
            'gender' => 'male',
            'phone_number' => '0812999988',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'project_id' => $this->testProject->id,
            'employee_status' => 'permanent',
        ]);

        User::create([
            'employee_id' => $employee->id,
            'username' => 'HO20250320',
            'email' => 'gilbert@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);

        $spd = Spd::create([
            'spd_number' => 'SPD/NIK/002',
            'document_year' => 2026,
            'document_sequence' => 11,
            'employee_id' => $employee->id,
            'project_id' => $this->testProject->id,
            'manager_id' => $employee->id,
            'approval_document_id' => $employee->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta',
            'destination' => 'Balikpapan',
            'date_departure' => now()->addDays(2)->toDateString(),
            'date_return' => now()->addDays(5)->toDateString(),
            'total_days' => 3,
            'transportation' => 'plane',
            'purpose' => 'Test employee number ignored',
            'status' => 'approved',
            'created_by' => $this->hrdUser->id,
        ]);

        $service = app(TravelRequestService::class);
        $tr = $service->syncFromApprovedSpd($spd);

        $passenger = $tr->passengers->first();
        $this->assertEquals('Gilbert Tester', $passenger->passenger_name);
        // ID card number must be null because HO20250320 is an employee number / username, not a KTP
        $this->assertNull($passenger->id_card_number);
        $this->assertEquals('male', $passenger->gender);
    }

    public function test_sync_passenger_with_empty_or_null_nik_stores_null(): void
    {
        $division = Division::first();
        $position = Position::first();

        $employee = Employee::create([
            'nik' => '',
            'full_name' => 'No NIK Employee',
            'email' => 'nonik@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'male',
            'phone_number' => '0812333344',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'project_id' => $this->testProject->id,
            'employee_status' => 'permanent',
        ]);

        $spd = Spd::create([
            'spd_number' => 'SPD/NIK/003',
            'document_year' => 2026,
            'document_sequence' => 12,
            'employee_id' => $employee->id,
            'project_id' => $this->testProject->id,
            'manager_id' => $employee->id,
            'approval_document_id' => $employee->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta',
            'destination' => 'Semarang',
            'date_departure' => now()->addDays(2)->toDateString(),
            'date_return' => now()->addDays(5)->toDateString(),
            'total_days' => 3,
            'transportation' => 'plane',
            'purpose' => 'Test null NIK',
            'status' => 'approved',
            'created_by' => $this->hrdUser->id,
        ]);

        $service = app(TravelRequestService::class);
        $tr = $service->syncFromApprovedSpd($spd);

        $passenger = $tr->passengers->first();
        $this->assertNull($passenger->id_card_number);
    }

    /**
     * Batch 4F (1 & 2): Request Hotel-only dapat dibuat tanpa Flight dan tidak membuat data penerbangan kosong.
     */
    public function test_batch_4f_hotel_only_project_travel_request_can_be_created_without_flight_data(): void
    {
        $division = Division::first();
        $position = Position::first();

        $empGuest = Employee::create([
            'nik' => 'EMP-HTL-01',
            'nik_ktp' => '6471012233440001',
            'full_name' => 'Hendra Wijaya (Site Engineer)',
            'email' => 'hendra@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'male',
            'phone_number' => '0811555666',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'project_id' => $this->testProject->id,
            'employee_status' => 'permanent',
        ]);

        $payload = [
            'project_id' => $this->testProject->id,
            'travel_category' => 'domestic',
            'request_date' => '2026-11-18',
            'need_flight' => 0,
            'need_hotel' => 1,
            'preferred_hotel' => 'Hotel Santika Premiere',
            'hotel_city' => 'Balikpapan',
            'hotel_check_in' => '2026-11-22',
            'hotel_check_out' => '2026-11-25',
            'hotel_rooms' => 2,
            'notes' => 'Transportasi dipesan di luar EIMS, hanya butuh akomodasi hotel.',
            'hotel_guests' => [
                [
                    'employee_id' => $empGuest->id,
                ],
                [
                    'passenger_name' => 'Ir. Bambang Konsultan (Non-Employee)',
                    'id_card_type' => 'ktp',
                    'id_card_number' => '3174059988770002',
                    'gender' => 'male',
                    'phone_number' => '081299988877',
                    'specific_needs' => 'Non-smoking room',
                ],
            ],
        ];

        $response = $this->actingAs($this->siteUser)->post(route('travel.requests.store'), $payload);
        $response->assertRedirect();

        $tr = TravelRequest::latest('id')->firstOrFail();
        $this->assertFalse($tr->need_flight);
        $this->assertTrue($tr->need_hotel);
        $this->assertEquals('hotel', $tr->ticket_booking_plan);

        // Tidak ada data penumpang penerbangan kosong yang dibuat
        $this->assertCount(0, $tr->flightPassengers);
        // Data tamu hotel tersimpan lengkap (Employee & Non-Employee)
        $this->assertCount(2, $tr->hotelGuests);
        $this->assertEquals('Balikpapan', $tr->hotel_city);
        $this->assertEquals('2026-11-22', $tr->hotel_check_in->toDateString());
        $this->assertEquals('2026-11-25', $tr->hotel_check_out->toDateString());
        $this->assertEquals(2, $tr->hotel_rooms);

        // Tampil kembali pada halaman detail request
        $showResp = $this->actingAs($this->siteUser)->get(route('travel.requests.show', $tr));
        $showResp->assertOk();
        $showResp->assertSee('Rincian Kebutuhan Hotel');
        $showResp->assertSee('Balikpapan');
        $showResp->assertSee('22/11/2026');
        $showResp->assertSee('25/11/2026');
        $showResp->assertSee('2 Kamar');
        $showResp->assertSee('Hendra Wijaya (Site Engineer)');
        $showResp->assertSee('6471012233440001');
        $showResp->assertSee('Ir. Bambang Konsultan (Non-Employee)');
    }

    /**
     * Batch 4F (3, 4, 5, 6): Flight dan Hotel bersamaan, tamu Hotel independen dari penumpang Flight,
     * penumpang Flight tidak otomatis menjadi tamu Hotel, dan orang yang sama boleh tercatat di keduanya.
     */
    public function test_batch_4f_flight_and_hotel_together_keeps_passengers_and_hotel_guests_independent(): void
    {
        $payload = [
            'project_id' => $this->testProject->id,
            'travel_category' => 'domestic',
            'request_date' => '2026-11-18',
            'need_flight' => 1,
            'need_hotel' => 1,
            'hotel_form_enabled' => 1,
            'hotel_city' => 'Sumbawa Besar',
            'hotel_check_in' => '2026-11-23',
            'hotel_check_out' => '2026-11-27',
            'hotel_rooms' => 1,
            'passengers' => [
                [
                    'passenger_name' => 'M Hafizd Elison',
                    'id_card_type' => 'ktp',
                    'id_card_number' => '1471072709960021',
                    'origin' => 'Jakarta (CGK)',
                    'destination' => 'Sumbawa (SWQ)',
                    'ticket_booking_plan' => 'pp',
                    'departure_date' => '2026-11-23',
                    'return_date' => '2026-11-27',
                ],
                [
                    'passenger_name' => 'Alif Nugraha (Hanya Pesawat)',
                    'id_card_type' => 'ktp',
                    'id_card_number' => '3201011234560001',
                    'origin' => 'Jakarta (CGK)',
                    'destination' => 'Sumbawa (SWQ)',
                    'ticket_booking_plan' => 'one_way',
                    'departure_date' => '2026-11-23',
                ],
            ],
            'hotel_guests' => [
                // Orang yang sama dengan penumpang Flight #1
                [
                    'passenger_name' => 'M Hafizd Elison',
                    'id_card_type' => 'ktp',
                    'id_card_number' => '1471072709960021',
                ],
                // Tamu khusus Hotel yang tidak ikut penerbangan
                [
                    'passenger_name' => 'Rudi Hartono (Hanya Menginap Hotel)',
                    'id_card_type' => 'ktp',
                    'id_card_number' => '5204019988770003',
                ],
            ],
        ];

        $response = $this->actingAs($this->siteUser)->post(route('travel.requests.store'), $payload);
        $response->assertRedirect();

        $tr = TravelRequest::latest('id')->firstOrFail();

        // Penumpang Flight (2 orang) dan Tamu Hotel (2 orang) tersimpan secara independen
        $this->assertCount(2, $tr->flightPassengers);
        $this->assertCount(2, $tr->hotelGuests);

        // Alif Nugraha (penumpang Flight #2) TIDAK otomatis menjadi tamu Hotel
        $this->assertFalse($tr->hotelGuests->contains('passenger_name', 'Alif Nugraha (Hanya Pesawat)'));
        // Rudi Hartono (tamu Hotel #2) TIDAK masuk ke penumpang Flight
        $this->assertFalse($tr->flightPassengers->contains('passenger_name', 'Rudi Hartono (Hanya Menginap Hotel)'));
        // M Hafizd Elison tercatat di keduanya tanpa percampuran rute/tanggal
        $this->assertTrue($tr->flightPassengers->contains('passenger_name', 'M Hafizd Elison'));
        $this->assertTrue($tr->hotelGuests->contains('passenger_name', 'M Hafizd Elison'));

        $showResp = $this->actingAs($this->siteUser)->get(route('travel.requests.show', $tr));
        $showResp->assertOk();
        $showResp->assertSee('Alif Nugraha (Hanya Pesawat)');
        $showResp->assertSee('Rudi Hartono (Hanya Menginap Hotel)');
        $showResp->assertSee('Sumbawa Besar');
    }

    /**
     * Batch 4F (7): Validasi Hotel (check-in wajib, check-out > check-in, kamar >= 1, minimal 1 tamu).
     */
    public function test_batch_4f_hotel_validation_rejects_invalid_dates_rooms_and_empty_guests(): void
    {
        $invalidPayload = [
            'project_id' => $this->testProject->id,
            'travel_category' => 'domestic',
            'request_date' => '2026-11-18',
            'need_flight' => 0,
            'need_hotel' => 1,
            'hotel_city' => '',
            'hotel_check_in' => '2026-11-25',
            'hotel_check_out' => '2026-11-22', // Sebelum check-in!
            'hotel_rooms' => 0, // Bukan bilangan positif
            'hotel_guests' => [],
        ];

        $response = $this->actingAs($this->siteUser)->post(route('travel.requests.store'), $invalidPayload);
        $response->assertSessionHasErrors([
            'hotel_city',
            'hotel_check_out',
            'hotel_rooms',
            'hotel_guests',
        ]);
    }

    /**
     * Batch 4F-1: Create Project Travel form does NOT have Employee dropdown/autofill, only manual entry.
     */
    public function test_batch_4f_1_form_has_no_employee_dropdown(): void
    {
        $response = $this->actingAs($this->siteUser)->get(route('travel.requests.create'));
        $response->assertOk();
        $response->assertDontSee('Pilih dari Employee');
        $response->assertDontSee('employee-select');
        $response->assertSee('Identitas Peserta');
        $response->assertSee('Nama Lengkap (Sesuai KTP/Paspor)');
        $response->assertSee('Jenis Identitas');
        $response->assertSee('Nomor Identitas (NIK/Paspor)');
        $response->assertSee('Jenis Kelamin');
        $response->assertSee('Nomor Telepon / WhatsApp');
        $response->assertSee('Kebutuhan Khusus');
    }

    /**
     * Batch 4F: Unified Form — Project Travel hanya dengan Flight (Pesawat).
     */
    public function test_batch_4f_unified_form_flight_only_creates_request(): void
    {
        $payload = [
            'project_id' => $this->testProject->id,
            'travel_category' => 'domestic',
            'request_date' => '2026-11-18',
            'passengers' => [
                [
                    'passenger_name' => 'Ahmad Dani',
                    'id_card_type' => 'ktp',
                    'id_card_number' => '3174011122330001',
                    'gender' => 'male',
                    'phone_number' => '081234567890',
                    'travel_purpose' => 'rota_on',
                    'service_type' => 'flight',
                    'origin' => 'Jakarta (CGK)',
                    'destination' => 'Balikpapan (BPN)',
                    'ticket_booking_plan' => 'pp',
                    'departure_date' => '2026-11-25',
                    'departure_time_window' => 'Pagi 07:00 - 10:00',
                    'return_date' => '2026-11-29',
                    'return_time_window' => 'Sore 16:00 - 19:00',
                ],
            ],
        ];

        $response = $this->actingAs($this->siteUser)->post(route('travel.requests.store'), $payload);
        $response->assertRedirect();

        $tr = TravelRequest::latest('id')->firstOrFail();
        $this->assertTrue($tr->need_flight);
        $this->assertFalse($tr->need_hotel);
        $this->assertEquals('pp', $tr->ticket_booking_plan);
        $this->assertCount(1, $tr->flightPassengers);
        $this->assertCount(0, $tr->hotelGuests);

        $pax = $tr->flightPassengers->first();
        $this->assertEquals('Ahmad Dani', $pax->passenger_name);
        $this->assertEquals('Jakarta (CGK)', $pax->origin);
        $this->assertEquals('Balikpapan (BPN)', $pax->destination);
        $this->assertEquals('2026-11-25', $pax->departure_date->toDateString());
        $this->assertEquals('2026-11-29', $pax->return_date->toDateString());
        $this->assertEquals('flight', $pax->service_type);
    }

    /**
     * Batch 4F: Unified Form — Project Travel hanya dengan Hotel (Penginapan).
     */
    public function test_batch_4f_unified_form_hotel_only_creates_request(): void
    {
        $payload = [
            'project_id' => $this->testProject->id,
            'travel_category' => 'domestic',
            'request_date' => '2026-11-18',
            'passengers' => [
                [
                    'passenger_name' => 'Siti Nurhaliza',
                    'id_card_type' => 'ktp',
                    'id_card_number' => '3201015566770002',
                    'gender' => 'female',
                    'phone_number' => '081298765432',
                    'travel_purpose' => 'rota_on',
                    'service_type' => 'hotel',
                    'hotel_city' => 'Samarinda',
                    'hotel_check_in' => '2026-11-26',
                    'hotel_check_out' => '2026-11-30',
                    'hotel_rooms' => 1,
                    'specific_needs' => 'Non-smoking room single bed',
                ],
            ],
        ];

        $response = $this->actingAs($this->siteUser)->post(route('travel.requests.store'), $payload);
        $response->assertRedirect();

        $tr = TravelRequest::latest('id')->firstOrFail();
        $this->assertFalse($tr->need_flight);
        $this->assertTrue($tr->need_hotel);
        $this->assertEquals('hotel', $tr->ticket_booking_plan);
        $this->assertCount(0, $tr->flightPassengers);
        $this->assertCount(1, $tr->hotelGuests);

        $this->assertEquals('Samarinda', $tr->hotel_city);
        $this->assertEquals('2026-11-26', $tr->hotel_check_in->toDateString());
        $this->assertEquals('2026-11-30', $tr->hotel_check_out->toDateString());
        $this->assertEquals(1, $tr->hotel_rooms);

        $guest = $tr->hotelGuests->first();
        $this->assertEquals('Siti Nurhaliza', $guest->passenger_name);
        $this->assertEquals('hotel', $guest->service_type);
        $this->assertEquals('Non-smoking room single bed', $guest->specific_needs);
    }

    /**
     * Batch 4F: Unified Form — Satu orang dapat memiliki dua baris layanan berbeda (Flight dan Hotel).
     */
    public function test_batch_4f_unified_form_one_person_two_services_creates_distinct_records(): void
    {
        $payload = [
            'project_id' => $this->testProject->id,
            'travel_category' => 'domestic',
            'request_date' => '2026-11-18',
            'passengers' => [
                // Baris 1: Hafizd Muhammad - Flight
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
                    'ticket_booking_plan' => 'pp',
                    'departure_date' => '2026-12-01',
                    'departure_time_window' => 'Pagi',
                    'return_date' => '2026-12-05',
                    'return_time_window' => 'Sore',
                ],
                // Baris 2: Hafizd Muhammad - Hotel
                [
                    'passenger_name' => 'Hafizd Muhammad',
                    'id_card_type' => 'ktp',
                    'id_card_number' => '1471072709960021',
                    'gender' => 'male',
                    'phone_number' => '08123456789',
                    'travel_purpose' => 'rota_on',
                    'service_type' => 'hotel',
                    'hotel_city' => 'Balikpapan',
                    'hotel_check_in' => '2026-12-01',
                    'hotel_check_out' => '2026-12-05',
                    'hotel_rooms' => 1,
                    'specific_needs' => 'Kamar lantai atas',
                ],
            ],
        ];

        $response = $this->actingAs($this->siteUser)->post(route('travel.requests.store'), $payload);
        $response->assertRedirect();

        $tr = TravelRequest::latest('id')->firstOrFail();
        $this->assertTrue($tr->need_flight);
        $this->assertTrue($tr->need_hotel);

        // Kedua baris tersimpan dengan relasi yang benar dan tanpa duplicate constraint violation
        $this->assertCount(1, $tr->flightPassengers);
        $this->assertCount(1, $tr->hotelGuests);

        $flightPax = $tr->flightPassengers->first();
        $hotelGuest = $tr->hotelGuests->first();

        $this->assertEquals('Hafizd Muhammad', $flightPax->passenger_name);
        $this->assertEquals('flight', $flightPax->service_type);
        $this->assertEquals('Jakarta (CGK)', $flightPax->origin);
        $this->assertEquals('Balikpapan (BPN)', $flightPax->destination);

        $this->assertEquals('Hafizd Muhammad', $hotelGuest->passenger_name);
        $this->assertEquals('hotel', $hotelGuest->service_type);
        $this->assertEquals('Balikpapan', $hotelGuest->destination);
        $this->assertEquals('2026-12-01', $hotelGuest->departure_date->toDateString());
        $this->assertEquals('2026-12-05', $hotelGuest->return_date->toDateString());
        $this->assertEquals('1', $hotelGuest->return_time_window);

        // Verifikasi pada halaman detail request
        $showResp = $this->actingAs($this->siteUser)->get(route('travel.requests.show', $tr));
        $showResp->assertOk();
        $showResp->assertSee('Hafizd Muhammad');
        $showResp->assertSee('Jakarta (CGK)');
        $showResp->assertSee('Rincian Kebutuhan Hotel');
        $showResp->assertSee('Balikpapan');
    }

    /**
     * Batch 4F: Unified Form — Flight One Way tersimpan dengan benar tanpa return date.
     */
    public function test_batch_4f_unified_form_flight_one_way_saves_correctly(): void
    {
        $payload = [
            'project_id' => $this->testProject->id,
            'travel_category' => 'domestic',
            'request_date' => '2026-11-18',
            'passengers' => [
                [
                    'passenger_name' => 'Doni Siregar',
                    'id_card_type' => 'ktp',
                    'id_card_number' => '1271012345670001',
                    'gender' => 'male',
                    'travel_purpose' => 'rota_on',
                    'service_type' => 'flight',
                    'origin' => 'Surabaya (SUB)',
                    'destination' => 'Banjarmasin (BDJ)',
                    'ticket_booking_plan' => 'one_way',
                    'departure_date' => '2026-12-10',
                    'departure_time_window' => 'Siang',
                ],
            ],
        ];

        $response = $this->actingAs($this->siteUser)->post(route('travel.requests.store'), $payload);
        $response->assertRedirect();

        $tr = TravelRequest::latest('id')->firstOrFail();
        $this->assertEquals('one_way', $tr->ticket_booking_plan);
        $this->assertNull($tr->return_date);

        $pax = $tr->flightPassengers->first();
        $this->assertEquals('one_way', $pax->ticket_booking_plan);
        $this->assertEquals('2026-12-10', $pax->departure_date->toDateString());
        $this->assertNull($pax->return_date);
    }

    /**
     * Batch 4F-2: Conditional Return Schedule for Flight — One Way cleans return schedule and saves as NULL.
     */
    public function test_batch_4f_2_switching_pp_to_one_way_clears_return_schedule(): void
    {
        // Simulasi jika form mengirimkan stale return_date saat plan adalah one_way
        $payload = [
            'project_id' => $this->testProject->id,
            'travel_category' => 'domestic',
            'request_date' => '2026-11-18',
            'passengers' => [
                [
                    'passenger_name' => 'Dimas Anggara',
                    'id_card_type' => 'ktp',
                    'id_card_number' => '3271019988770001',
                    'gender' => 'male',
                    'travel_purpose' => 'rota_on',
                    'service_type' => 'flight',
                    'origin' => 'Jakarta (CGK)',
                    'destination' => 'Medan (KNO)',
                    'ticket_booking_plan' => 'one_way',
                    'departure_date' => '2026-12-15',
                    'departure_time_window' => 'Pagi',
                    'return_date' => '2026-12-20', // Stale return date yang harus dibersihkan
                    'return_time_window' => 'Sore', // Stale return time yang harus dibersihkan
                ],
            ],
        ];

        $response = $this->actingAs($this->siteUser)->post(route('travel.requests.store'), $payload);
        $response->assertRedirect();

        $tr = TravelRequest::latest('id')->firstOrFail();
        $this->assertEquals('one_way', $tr->ticket_booking_plan);
        $this->assertNull($tr->return_date);
        $this->assertNull($tr->return_time_window);

        $pax = $tr->flightPassengers->first();
        $this->assertEquals('one_way', $pax->ticket_booking_plan);
        $this->assertEquals('2026-12-15', $pax->departure_date->toDateString());
        $this->assertNull($pax->return_date);
        $this->assertNull($pax->return_time_window);
    }

    /**
     * Batch 4F: Unified Form — Layanan Transportasi Kereta Api / Bus tersimpan dengan benar.
     */
    public function test_batch_4f_unified_form_train_service_saves_correctly(): void
    {
        $payload = [
            'project_id' => $this->testProject->id,
            'travel_category' => 'domestic',
            'request_date' => '2026-11-18',
            'passengers' => [
                [
                    'passenger_name' => 'Bambang Sudirman',
                    'id_card_type' => 'ktp',
                    'id_card_number' => '3301018899000001',
                    'gender' => 'male',
                    'travel_purpose' => 'rota_on',
                    'service_type' => 'train',
                    'ground_origin' => 'Stasiun Gambir',
                    'ground_destination' => 'Stasiun Bandung',
                    'ground_plan' => 'pp',
                    'ground_departure_date' => '2026-12-02',
                    'ground_departure_time' => '08:00 WIB',
                    'ground_return_date' => '2026-12-04',
                    'ground_return_time' => '17:00 WIB',
                ],
            ],
        ];

        $response = $this->actingAs($this->siteUser)->post(route('travel.requests.store'), $payload);
        $response->assertRedirect();

        $tr = TravelRequest::latest('id')->firstOrFail();
        $this->assertTrue($tr->need_local_transport);

        $pax = $tr->passengers->first();
        $this->assertEquals('train', $pax->service_type);
        $this->assertEquals('Kereta Api', $pax->service_type_label);
        $this->assertEquals('Stasiun Gambir', $pax->origin);
        $this->assertEquals('Stasiun Bandung', $pax->destination);
        $this->assertEquals('2026-12-02', $pax->departure_date->toDateString());
        $this->assertEquals('2026-12-04', $pax->return_date->toDateString());
    }

    /**
     * Batch 4F: Unified Form — Validasi memastikan field tidak relevan tidak mengganggu validasi.
     */
    public function test_batch_4f_unified_form_validation_validates_only_relevant_service_fields(): void
    {
        // 1. Hotel tidak boleh gagal karena field Flight (origin/destination/departure_time) kosong
        $hotelPayload = [
            'project_id' => $this->testProject->id,
            'travel_category' => 'domestic',
            'request_date' => '2026-11-18',
            'passengers' => [
                [
                    'passenger_name' => 'Tamu Hotel Sah',
                    'id_card_type' => 'ktp',
                    'travel_purpose' => 'rota_on',
                    'service_type' => 'hotel',
                    'hotel_city' => 'Balikpapan',
                    'hotel_check_in' => '2026-11-20',
                    'hotel_check_out' => '2026-11-23',
                    'hotel_rooms' => 1,
                    // origin dan destination flight sengaja tidak ada
                ],
            ],
        ];
        $hRes = $this->actingAs($this->siteUser)->post(route('travel.requests.store'), $hotelPayload);
        $hRes->assertRedirect();

        // 2. Flight PP tanpa return_date harus ditolak
        $invalidFlightPayload = [
            'project_id' => $this->testProject->id,
            'travel_category' => 'domestic',
            'request_date' => '2026-11-18',
            'passengers' => [
                [
                    'passenger_name' => 'Penumpang Flight PP Tanpa Pulang',
                    'id_card_type' => 'ktp',
                    'travel_purpose' => 'rota_on',
                    'service_type' => 'flight',
                    'origin' => 'Jakarta (CGK)',
                    'destination' => 'Medan (KNO)',
                    'ticket_booking_plan' => 'pp',
                    'departure_date' => '2026-11-20',
                    'return_date' => '', // Kosong!
                ],
            ],
        ];
        $ifRes = $this->actingAs($this->siteUser)->post(route('travel.requests.store'), $invalidFlightPayload);
        $ifRes->assertSessionHasErrors(['passengers.0.return_date']);

        // 3. Hotel dengan kamar 0 atau check-out sebelum check-in harus ditolak
        $invalidHotelPayload = [
            'project_id' => $this->testProject->id,
            'travel_category' => 'domestic',
            'request_date' => '2026-11-18',
            'passengers' => [
                [
                    'passenger_name' => 'Tamu Hotel Invalid',
                    'id_card_type' => 'ktp',
                    'travel_purpose' => 'rota_on',
                    'service_type' => 'hotel',
                    'hotel_city' => 'Balikpapan',
                    'hotel_check_in' => '2026-11-25',
                    'hotel_check_out' => '2026-11-22', // Sebelum check-in!
                    'hotel_rooms' => 0, // Kamar 0
                ],
            ],
        ];
        $ihRes = $this->actingAs($this->siteUser)->post(route('travel.requests.store'), $invalidHotelPayload);
        $ihRes->assertSessionHasErrors([
            'passengers.0.hotel_check_out',
            'passengers.0.hotel_rooms',
        ]);
    }
}
