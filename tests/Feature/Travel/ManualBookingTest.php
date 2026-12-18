<?php

namespace Tests\Feature\Travel;

use App\Models\Division;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Project;
use App\Models\Travel\TravelBooking;
use App\Models\Travel\TravelBookingService;
use App\Models\Travel\TravelOrder;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\TravelRequestPassenger;
use App\Models\Travel\TravelTicket;
use App\Models\Travel\TravelVendorControl;
use App\Models\Travel\Vendor;
use App\Models\Travel\VendorCategoryContact;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ManualBookingTest extends TestCase
{
    use RefreshDatabase;

    protected User $hrdUser;
    protected User $siteUser;
    protected User $employeeUser;
    protected Vendor $activeVendor;
    protected Vendor $inactiveVendor;
    protected TravelRequest $travelRequest;
    protected TravelRequestPassenger $passengerA;
    protected TravelRequestPassenger $passengerB;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $division = Division::create(['name' => 'HR & GA', 'code' => 'HRGA', 'is_active' => true]);
        $position = Position::create(['name' => 'Staff HR', 'code' => 'HR-01', 'division_id' => $division->id, 'is_active' => true]);

        $this->hrdUser = User::create([
            'username' => 'hrd_tester',
            'email' => 'hrd@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->hrdUser->assignRole('HRD');

        $this->siteUser = User::create([
            'username' => 'site_user',
            'email' => 'site@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->siteUser->assignRole('HR/GA Site');

        $this->employeeUser = User::create([
            'username' => 'employee_regular',
            'email' => 'emp@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->employeeUser->assignRole('Employee');

        Employee::create([
            'user_id' => $this->hrdUser->id,
            'full_name' => 'HR Operator',
            'nik' => 'EMP-HR-001',
            'email' => $this->hrdUser->email,
            'division_id' => $division->id,
            'position_id' => $position->id,
            'employee_status' => 'permanent',
            'gender' => 'female',
            'religion' => 'Islam',
            'birth_place' => 'Jakarta',
            'birth_date' => '1992-05-10',
            'address' => 'Jakarta',
        ]);

        $project = Project::create([
            'name' => 'Proyek Sumbawa Smelter',
            'location' => 'Sumbawa Barat',
            'cost_center' => 'CC-SBW-01',
        ]);

        // Vendor aktif yang mendukung flight, hotel, ground_transport, and other
        $this->activeVendor = Vendor::create([
            'code' => 'VEND-ANTAVAYA',
            'name' => 'PT Antavaya Tour & Travel',
            'email' => 'sales@antavaya.co.id',
            'phone' => '021-1234567',
            'is_active' => true,
        ]);

        VendorCategoryContact::create([
            'vendor_id' => $this->activeVendor->id,
            'service_category' => 'flight',
            'pic_name' => 'Bpk Ahmad',
            'email_to' => 'flight@antavaya.co.id',
        ]);

        VendorCategoryContact::create([
            'vendor_id' => $this->activeVendor->id,
            'service_category' => 'hotel',
            'pic_name' => 'Ibu Siti',
            'email_to' => 'hotel@antavaya.co.id',
        ]);

        VendorCategoryContact::create([
            'vendor_id' => $this->activeVendor->id,
            'service_category' => 'ground_transport',
            'pic_name' => 'Bpk Joko Transport',
            'email_to' => 'transport@antavaya.co.id',
        ]);

        VendorCategoryContact::create([
            'vendor_id' => $this->activeVendor->id,
            'service_category' => 'other',
            'pic_name' => 'Admin Layanan',
            'email_to' => 'other@antavaya.co.id',
        ]);

        // Tetapkan vendor aktif pada TravelVendorControl
        TravelVendorControl::updateOrCreate(
            ['id' => 1],
            ['active_vendor_id' => $this->activeVendor->id]
        );

        // Vendor tidak aktif
        $this->inactiveVendor = Vendor::create([
            'code' => 'VEND-INACTIVE',
            'name' => 'PT Vendor Nonaktif',
            'email' => 'inactive@vendor.com',
            'is_active' => false,
        ]);

        // Travel Request Approved
        $this->travelRequest = TravelRequest::create([
            'request_number' => 'TR-202611-0099',
            'source_type' => 'manual',
            'project_id' => $project->id,
            'status' => 'approved',
            'request_date' => now()->toDateString(),
            'departure_date' => now()->addDays(3)->toDateString(),
            'return_date' => now()->addDays(6)->toDateString(),
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Sumbawa (SWQ)',
            'created_by' => $this->hrdUser->id,
        ]);

        $this->passengerA = TravelRequestPassenger::create([
            'travel_request_id' => $this->travelRequest->id,
            'passenger_name' => 'M Hafizd Elison',
            'id_card_number' => '1471072709960021',
            'ticket_booking_plan' => 'pp',
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Sumbawa (SWQ)',
            'departure_date' => now()->addDays(3)->toDateString(),
            'return_date' => now()->addDays(6)->toDateString(),
        ]);

        $this->passengerB = TravelRequestPassenger::create([
            'travel_request_id' => $this->travelRequest->id,
            'passenger_name' => 'Budi Santoso',
            'id_card_number' => '3201011234560001',
            'ticket_booking_plan' => 'pp',
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Sumbawa (SWQ)',
            'departure_date' => now()->addDays(3)->toDateString(),
            'return_date' => now()->addDays(6)->toDateString(),
        ]);
    }

    /**
     * 1. Flight tetap mendukung Departure dan Return.
     */
    public function test_flight_supports_departure_and_return(): void
    {
        $payload = [
            'services' => [
                [
                    'service_type' => 'flight',
                    'trip_segment' => 'departure',
                    'service_name' => 'Garuda GA-142',
                    'service_date' => now()->addDays(3)->toDateString(),
                    'actual_cost' => 1500000,
                    'passenger_ids' => [$this->passengerA->id],
                ],
                [
                    'service_type' => 'flight',
                    'trip_segment' => 'return',
                    'service_name' => 'Garuda GA-143',
                    'service_date' => now()->addDays(6)->toDateString(),
                    'actual_cost' => 1600000,
                    'passenger_ids' => [$this->passengerA->id],
                ],
            ],
        ];

        $response = $this->actingAs($this->hrdUser)
            ->post(route('travel.requests.manual-booking', $this->travelRequest), $payload);

        $response->assertStatus(302);
        $booking = TravelBooking::first();
        $this->assertEquals('flight', $booking->service_category);
        $this->assertEquals('mixed', $booking->booking_type);
        $this->assertEquals(2, $booking->services()->count());
        $this->assertNotNull($booking->services()->where('trip_segment', 'departure')->first());
        $this->assertNotNull($booking->services()->where('trip_segment', 'return')->first());
    }

    /**
     * 2. Train tetap mendukung segment existing.
     */
    public function test_train_supports_trip_segments(): void
    {
        $payload = [
            'services' => [
                [
                    'service_type' => 'train',
                    'trip_segment' => 'departure',
                    'service_name' => 'Argo Bromo Anggrek',
                    'service_date' => now()->addDays(3)->toDateString(),
                    'actual_cost' => 600000,
                    'passenger_ids' => [$this->passengerA->id],
                ],
            ],
        ];

        $response = $this->actingAs($this->hrdUser)
            ->post(route('travel.requests.manual-booking', $this->travelRequest), $payload);

        $response->assertStatus(302);
        $booking = TravelBooking::first();
        $this->assertEquals('ground_transport', $booking->service_category);
        $this->assertEquals('departure', $booking->services()->first()->trip_segment);
    }

    /**
     * 3. Bus tetap mendukung segment existing.
     */
    public function test_bus_supports_trip_segments(): void
    {
        $payload = [
            'services' => [
                [
                    'service_type' => 'bus',
                    'trip_segment' => 'departure',
                    'service_name' => 'Sinar Jaya Executive',
                    'service_date' => now()->addDays(3)->toDateString(),
                    'actual_cost' => 250000,
                    'passenger_ids' => [$this->passengerA->id],
                ],
            ],
        ];

        $response = $this->actingAs($this->hrdUser)
            ->post(route('travel.requests.manual-booking', $this->travelRequest), $payload);

        $response->assertStatus(302);
        $booking = TravelBooking::first();
        $this->assertEquals('ground_transport', $booking->service_category);
        $this->assertEquals('departure', $booking->services()->first()->trip_segment);
    }

    /**
     * 4. Ferry tetap mendukung segment existing.
     */
    public function test_ferry_supports_trip_segments(): void
    {
        $payload = [
            'services' => [
                [
                    'service_type' => 'ferry',
                    'trip_segment' => 'departure',
                    'service_name' => 'Kapal Penyeberangan ASDP',
                    'service_date' => now()->addDays(3)->toDateString(),
                    'actual_cost' => 150000,
                    'passenger_ids' => [$this->passengerA->id],
                ],
            ],
        ];

        $response = $this->actingAs($this->hrdUser)
            ->post(route('travel.requests.manual-booking', $this->travelRequest), $payload);

        $response->assertStatus(302);
        $booking = TravelBooking::first();
        $this->assertEquals('ground_transport', $booking->service_category);
        $this->assertEquals('departure', $booking->services()->first()->trip_segment);
    }

    /**
     * 5 & 6. Hotel menampilkan Tanggal Check-in & Check-out tanpa Segmen Departure/Return.
     */
    public function test_hotel_saves_checkin_and_checkout_without_trip_segment(): void
    {
        $payload = [
            'services' => [
                [
                    'service_type' => 'hotel',
                    'service_name' => 'Hotel Santika Premiere',
                    'service_date' => '2026-11-20', // Check-in
                    'service_end_date' => '2026-11-23', // Check-out
                    'actual_cost' => 2400000,
                    'passenger_ids' => [$this->passengerA->id, $this->passengerB->id],
                ],
            ],
        ];

        $response = $this->actingAs($this->hrdUser)
            ->post(route('travel.requests.manual-booking', $this->travelRequest), $payload);

        $response->assertStatus(302);
        $booking = TravelBooking::first();
        $this->assertEquals('hotel', $booking->service_category);
        $this->assertStringEndsWith('-HTL', $booking->booking_number);

        $service = $booking->services()->first();
        $this->assertNull($service->trip_segment, 'Hotel tidak boleh memiliki trip_segment');
        $this->assertEquals('2026-11-20', $service->service_date->toDateString());
        $this->assertEquals('2026-11-23', $service->service_end_date->toDateString());
    }

    /**
     * 7. Check-out wajib setelah Check-in pada Hotel.
     */
    public function test_hotel_checkout_must_be_after_checkin(): void
    {
        // Check-out sebelum atau sama dengan Check-in
        $payload = [
            'services' => [
                [
                    'service_type' => 'hotel',
                    'service_name' => 'Hotel Santika',
                    'service_date' => '2026-11-25',
                    'service_end_date' => '2026-11-24', // Salah: checkout lebih awal
                    'actual_cost' => 1000000,
                    'passenger_ids' => [$this->passengerA->id],
                ],
            ],
        ];

        $response = $this->actingAs($this->hrdUser)
            ->post(route('travel.requests.manual-booking', $this->travelRequest), $payload);

        $response->assertStatus(302);
        $response->assertSessionHas('error');
        $this->assertStringContainsString('Tanggal Check-out harus setelah Tanggal Check-in', session('error'));
        $this->assertEquals(0, TravelBooking::count());
    }

    /**
     * 8. Car Rental menampilkan Tanggal Mulai dan Tanggal Selesai Penggunaan.
     */
    public function test_car_rental_saves_start_and_end_date_without_segment(): void
    {
        $payload = [
            'services' => [
                [
                    'service_type' => 'car_rental',
                    'service_name' => 'Rental Avanza + Driver',
                    'service_date' => '2026-11-20',
                    'service_end_date' => '2026-11-22',
                    'actual_cost' => 1500000,
                    'passenger_ids' => [$this->passengerA->id, $this->passengerB->id],
                ],
            ],
        ];

        $response = $this->actingAs($this->hrdUser)
            ->post(route('travel.requests.manual-booking', $this->travelRequest), $payload);

        $response->assertStatus(302);
        $booking = TravelBooking::first();
        $this->assertEquals('ground_transport', $booking->service_category);

        $service = $booking->services()->first();
        $this->assertNull($service->trip_segment);
        $this->assertEquals('2026-11-20', $service->service_date->toDateString());
        $this->assertEquals('2026-11-22', $service->service_end_date->toDateString());
    }

    /**
     * 9. Other menampilkan tanggal layanan tanpa segment yang tidak relevan.
     */
    public function test_other_service_saves_service_date_without_segment(): void
    {
        $payload = [
            'services' => [
                [
                    'service_type' => 'other',
                    'service_name' => 'Pengurusan Port Pass Bandara',
                    'service_date' => '2026-11-20',
                    'actual_cost' => 350000,
                    'passenger_ids' => [$this->passengerA->id],
                ],
            ],
        ];

        $response = $this->actingAs($this->hrdUser)
            ->post(route('travel.requests.manual-booking', $this->travelRequest), $payload);

        $response->assertStatus(302);
        $booking = TravelBooking::first();
        $this->assertEquals('other', $booking->service_category);

        $service = $booking->services()->first();
        $this->assertNull($service->trip_segment);
        $this->assertEquals('2026-11-20', $service->service_date->toDateString());
    }

    /**
     * 10. Pergantian jenis layanan tidak meninggalkan nilai segment lama yang salah.
     */
    public function test_switching_to_hotel_clears_old_segment_value(): void
    {
        // Kirim payload hotel yang menyertakan trip_segment='return' secara tidak sengaja
        $payload = [
            'services' => [
                [
                    'service_type' => 'hotel',
                    'trip_segment' => 'return', // Nilai sisa lama
                    'service_name' => 'Samawa Hotel',
                    'service_date' => '2026-11-20',
                    'service_end_date' => '2026-11-23',
                    'actual_cost' => 1800000,
                    'passenger_ids' => [$this->passengerA->id],
                ],
            ],
        ];

        $this->actingAs($this->hrdUser)
            ->post(route('travel.requests.manual-booking', $this->travelRequest), $payload);

        $booking = TravelBooking::first();
        $service = $booking->services()->first();

        // Sistem wajib membersihkan trip_segment menjadi null untuk hotel
        $this->assertNull($service->trip_segment);
        $this->assertEquals('departure', $booking->booking_type);
    }

    /**
     * 11. Individual dan Shared Service tetap berjalan sesuai aturan.
     */
    public function test_individual_and_shared_services_follow_correct_rules(): void
    {
        // Hotel (Shared) dengan 2 penumpang -> 1 record service bersama
        $hotelPayload = [
            'services' => [
                [
                    'service_type' => 'hotel',
                    'service_name' => 'Samawa Hotel',
                    'service_date' => '2026-11-20',
                    'service_end_date' => '2026-11-22',
                    'actual_cost' => 1200000,
                    'passenger_ids' => [$this->passengerA->id, $this->passengerB->id],
                ],
            ],
        ];

        $this->actingAs($this->hrdUser)
            ->post(route('travel.requests.manual-booking', $this->travelRequest), $hotelPayload);

        $hotelBooking = TravelBooking::first();
        $this->assertEquals(1, $hotelBooking->services()->count());
        $this->assertEquals(2, $hotelBooking->services()->first()->passengers()->count());
        $this->assertEquals(1200000, (float) $hotelBooking->total_actual_amount);
    }

    /**
     * 12. Kolom Rute Perjalanan sudah tidak ditampilkan pada Booking Register (/travel/bookings).
     */
    public function test_booking_register_does_not_display_rute_perjalanan(): void
    {
        $this->test_flight_supports_departure_and_return();

        $response = $this->actingAs($this->hrdUser)
            ->get(route('travel.bookings.index'));

        $response->assertStatus(200);

        // Header Rute Perjalanan sudah dihapus
        $response->assertDontSee('Rute Perjalanan');
    }

    /**
     * 13. Kolom Tanggal Booking tampil berdasarkan created_at pada Booking Register.
     */
    public function test_booking_register_displays_tanggal_booking_based_on_created_at(): void
    {
        $booking = TravelBooking::create([
            'booking_number' => 'BKG-202611-0001-FLT',
            'booking_type' => 'departure',
            'service_category' => 'flight',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->activeVendor->id,
            'status' => 'confirmed',
            'total_actual_amount' => 1500000,
            'confirmed_at' => now(),
            'confirmed_by' => $this->hrdUser->id,
            'created_at' => now()->setYear(2026)->setMonth(11)->setDay(17)->setHour(10)->setMinute(30),
        ]);

        $response = $this->actingAs($this->hrdUser)
            ->get(route('travel.bookings.index'));

        $response->assertStatus(200);

        // Menampilkan kolom Tanggal Booking
        $response->assertSee('Tanggal Booking');
        $response->assertSee($booking->created_at->format('d/m/Y H:i'));
    }

    /**
     * 14. Nomor Booking tampil tanpa badge kategori dan urutan kolom Tanggal Booking tepat setelah No. Booking.
     */
    public function test_booking_number_displays_without_category_badge_and_tanggal_booking_is_second_column(): void
    {
        $booking = TravelBooking::create([
            'booking_number' => 'BKG-202611-0099-FLT',
            'booking_type' => 'departure',
            'service_category' => 'flight',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->activeVendor->id,
            'status' => 'confirmed',
            'total_actual_amount' => 2000000,
            'confirmed_at' => now(),
            'confirmed_by' => $this->hrdUser->id,
        ]);

        $response = $this->actingAs($this->hrdUser)
            ->get(route('travel.bookings.index'));

        $response->assertStatus(200);
        $response->assertSee('BKG-202611-0099-FLT');
        // Badge kategori dihilangkan pada halaman register
        $response->assertDontSee('Pesawat (Flight)');
        $response->assertDontSee('Gabungan (Legacy)');

        // Memastikan Tanggal Booking berada tepat setelah No. Booking pada thead
        $content = $response->getContent();
        preg_match('/<thead.*?>(.*?)<\/thead>/s', $content, $matches);
        $theadContent = $matches[1] ?? '';

        $posNoBooking = strpos($theadContent, 'No. Booking');
        $posTanggalBooking = strpos($theadContent, 'Tanggal Booking');
        $posNoPermintaan = strpos($theadContent, 'No. Permintaan');

        $this->assertTrue($posNoBooking !== false && $posTanggalBooking !== false && $posNoPermintaan !== false);
        $this->assertTrue($posNoBooking < $posTanggalBooking);
        $this->assertTrue($posTanggalBooking < $posNoPermintaan);
    }

    /**
     * 15. Filter, pencarian, pagination, dan akses detail tetap berjalan normal.
     */
    public function test_filter_search_pagination_and_detail_link_work_properly(): void
    {
        $booking = TravelBooking::create([
            'booking_number' => 'BKG-202611-0088-HTL',
            'booking_type' => 'departure',
            'service_category' => 'hotel',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->activeVendor->id,
            'status' => 'confirmed',
            'total_actual_amount' => 3000000,
            'confirmed_at' => now(),
            'confirmed_by' => $this->hrdUser->id,
        ]);

        // Filter status confirmed
        $responseFilter = $this->actingAs($this->hrdUser)
            ->get(route('travel.bookings.index', ['status' => 'confirmed']));
        $responseFilter->assertStatus(200);
        $responseFilter->assertSee('BKG-202611-0088-HTL');

        // Search by booking number
        $responseSearch = $this->actingAs($this->hrdUser)
            ->get(route('travel.bookings.index', ['search' => '0088']));
        $responseSearch->assertStatus(200);
        $responseSearch->assertSee('BKG-202611-0088-HTL');

        // Link detail
        $responseSearch->assertSee(route('travel.bookings.show', $booking));
    }

    /**
     * 16. Batch 4E: Flight tanpa pengisian dropdown segmen otomatis memetakan departure & return.
     */
    public function test_batch_4e_flight_without_trip_segment_auto_maps_departure_and_return(): void
    {
        $payload = [
            'services' => [
                [
                    'service_type' => 'flight',
                    // trip_segment sengaja tidak dikirimkan sesuai penyederhanaan Batch 4E
                    'service_name' => 'Garuda Indonesia GA-142',
                    'flight_number' => 'GA-142',
                    'service_date' => now()->addDays(3)->toDateString(),
                    'service_time' => '08:00 WIB',
                    'booking_reference' => 'PNR-DEP123',
                    'actual_cost' => 1500000,
                    'passenger_ids' => [$this->passengerA->id],
                ],
                [
                    'service_type' => 'flight',
                    // trip_segment sengaja tidak dikirimkan
                    'service_name' => 'Garuda Indonesia GA-143',
                    'flight_number' => 'GA-143',
                    'service_date' => now()->addDays(6)->toDateString(),
                    'service_time' => '17:00 WIB',
                    'booking_reference' => 'PNR-RET456',
                    'actual_cost' => 1600000,
                    'passenger_ids' => [$this->passengerA->id],
                ],
            ],
        ];

        $response = $this->actingAs($this->hrdUser)
            ->post(route('travel.requests.manual-booking', $this->travelRequest), $payload);

        $response->assertStatus(302);
        $booking = TravelBooking::first();
        $this->assertEquals('flight', $booking->service_category);
        $this->assertEquals('mixed', $booking->booking_type);
        $this->assertEquals(2, $booking->services()->count());

        $departureSvc = $booking->services()->where('trip_segment', 'departure')->first();
        $returnSvc = $booking->services()->where('trip_segment', 'return')->first();

        $this->assertNotNull($departureSvc);
        $this->assertEquals('departure', $departureSvc->trip_segment);
        $this->assertEquals(now()->addDays(3)->toDateString(), $departureSvc->service_date->toDateString());
        $this->assertNull($departureSvc->service_end_date);
        $this->assertEquals('GA-142', $departureSvc->flight_number);
        $this->assertEquals('PNR-DEP123', $departureSvc->booking_reference);

        $this->assertNotNull($returnSvc);
        $this->assertEquals('return', $returnSvc->trip_segment);
        $this->assertEquals(now()->addDays(6)->toDateString(), $returnSvc->service_date->toDateString());
        $this->assertNull($returnSvc->service_end_date);
        $this->assertEquals('GA-143', $returnSvc->flight_number);
        $this->assertEquals('PNR-RET456', $returnSvc->booking_reference);
    }

    /**
     * 17. Batch 4E: Layanan individual menolak pemilihan lebih dari 1 penumpang per baris.
     */
    public function test_batch_4e_individual_service_rejects_multiple_passengers_in_single_row(): void
    {
        $payload = [
            'services' => [
                [
                    'service_type' => 'flight',
                    'service_name' => 'Garuda Indonesia GA-142',
                    'service_date' => now()->addDays(3)->toDateString(),
                    'actual_cost' => 1500000,
                    'passenger_ids' => [$this->passengerA->id, $this->passengerB->id], // 2 penumpang pada 1 baris
                ],
            ],
        ];

        $response = $this->actingAs($this->hrdUser)
            ->post(route('travel.requests.manual-booking', $this->travelRequest), $payload);

        $response->assertStatus(302);
        $response->assertSessionHas('error');
        $this->assertStringContainsString('Layanan individual hanya dapat memilih 1 penumpang', session('error'));
        $this->assertEquals(0, TravelBooking::count());
    }

    /**
     * 18. Batch 4E: Dropdown hanya menampilkan penumpang dari Travel Request terkait & label Flight disederhanakan.
     */
    public function test_batch_4e_passenger_dropdown_shows_only_relevant_travel_request_passengers(): void
    {
        // Buat travel request lain dengan penumpang lain
        $otherTr = TravelRequest::create([
            'request_number' => 'TR-202611-0999',
            'source_type' => 'manual',
            'status' => 'approved',
            'request_date' => now()->toDateString(),
            'created_by' => $this->hrdUser->id,
        ]);

        $otherPassenger = TravelRequestPassenger::create([
            'travel_request_id' => $otherTr->id,
            'passenger_name' => 'Zulhas Penumpang Luar',
            'id_card_number' => '9999999999999999',
            'origin' => 'Surabaya (SUB)',
            'destination' => 'Denpasar (DPS)',
        ]);

        $response = $this->actingAs($this->hrdUser)
            ->get(route('travel.requests.show', $this->travelRequest));

        $response->assertStatus(200);

        // Penumpang TR ini harus ada di dropdown
        $response->assertSee($this->passengerA->passenger_name);
        $response->assertSee($this->passengerB->passenger_name);

        // Penumpang TR lain TIDAK BOLEH muncul
        $response->assertDontSee('Zulhas Penumpang Luar');

        // Memastikan elemen dropdown single dan multi tersedia
        $response->assertSee('pax-single-select');
        $response->assertSee('pax-multi-select');

        // Memastikan label jadwal flight disederhanakan
        $response->assertSee('Tanggal Keberangkatan');
        $response->assertSee('Jam Keberangkatan');
    }

    /**
     * 19. Batch 4E: Pembuatan Travel Order tetap berjalan normal pasca verifikasi tiket pada Manual Booking.
     */
    public function test_batch_4e_flight_creates_travel_order_after_verification(): void
    {
        // 1. Buat manual booking flight
        $payload = [
            'services' => [
                [
                    'service_type' => 'flight',
                    'service_name' => 'Garuda Indonesia GA-142',
                    'flight_number' => 'GA-142',
                    'service_date' => now()->addDays(3)->toDateString(),
                    'actual_cost' => 1750000,
                    'passenger_ids' => [$this->passengerA->id],
                ],
            ],
        ];

        $this->actingAs($this->hrdUser)
            ->post(route('travel.requests.manual-booking', $this->travelRequest), $payload);

        $booking = TravelBooking::first();
        $service = $booking->services()->first();

        // 2. Upload tiket
        $file = UploadedFile::fake()->create('ticket.pdf', 500, 'application/pdf');
        $this->actingAs($this->hrdUser)->post(route('travel.bookings.tickets.store', $booking), [
            'travel_booking_service_id' => $service->id,
            'ticket_type' => 'flight_eticket',
            'trip_direction' => 'departure',
            'ticket_number' => 'TKT-GA-142-001',
            'ticket_file' => $file,
        ]);

        $ticket = TravelTicket::first();
        $this->assertNotNull($ticket);
        $this->assertFalse((bool) $ticket->is_verified);
        $this->assertEquals(0, TravelOrder::count());

        // 3. Verifikasi tiket
        $verifyRes = $this->actingAs($this->hrdUser)->post(route('travel.tickets.verify', $ticket));
        $verifyRes->assertStatus(302);

        // 4. Pastikan Travel Order terbit otomatis berstatus draft
        $order = TravelOrder::first();
        $this->assertNotNull($order);
        $this->assertStringStartsWith('ORD-', $order->order_number);
        $this->assertEquals('draft', $order->status);
        $this->assertEquals(1750000, (float) $order->amount);
        $this->assertEquals($service->id, $order->travel_booking_service_id);
    }

    /**
     * 20. Batch 4E-2: Dropdown penumpang menampilkan 2 opsi untuk PP (Departure & Return) dan 1 opsi untuk One Way.
     */
    public function test_batch_4e2_passenger_dropdown_renders_pp_two_options_and_one_way_single_option(): void
    {
        // Passenger A adalah PP (Jakarta (CGK) -> Sumbawa (SWQ))
        // Ubah Passenger B menjadi One Way (Jakarta (CGK) -> Surabaya (SUB))
        $this->passengerB->update([
            'passenger_name' => 'Alif Nugraha',
            'id_card_number' => '3201011234560001',
            'ticket_booking_plan' => 'one_way',
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Surabaya (SUB)',
        ]);

        $response = $this->actingAs($this->hrdUser)
            ->get(route('travel.requests.show', $this->travelRequest));

        $response->assertStatus(200);

        // Passenger A (PP) muncul 2 opsi dengan rute terbalik
        $response->assertSee('M Hafizd Elison — 1471072709960021 — Departure — Jakarta (CGK) → Sumbawa (SWQ)');
        $response->assertSee('M Hafizd Elison — 1471072709960021 — Return — Sumbawa (SWQ) → Jakarta (CGK)');
        $response->assertSee('value="' . $this->passengerA->id . ':departure"', false);
        $response->assertSee('value="' . $this->passengerA->id . ':return"', false);

        // Passenger B (One Way) muncul 1 opsi One Way dan TIDAK muncul opsi Return
        $response->assertSee('Alif Nugraha — 3201011234560001 — One Way — Jakarta (CGK) → Surabaya (SUB)');
        $response->assertSee('value="' . $this->passengerB->id . ':one_way"', false);
        $response->assertDontSee('Alif Nugraha — 3201011234560001 — Return');
        $response->assertDontSee('value="' . $this->passengerB->id . ':return"', false);
    }

    /**
     * 21. Batch 4E-2: Pemilihan opsi dropdown "id:departure" dan "id:return" memetakan passenger dan segmen secara akurat tanpa tertukar.
     */
    public function test_batch_4e2_selecting_journey_dropdown_options_maps_passenger_and_segment_accurately(): void
    {
        // Walaupun tanggal kedua flight dibuat SAMA, pemilihan opsi :departure dan :return tidak boleh tertukar
        $sameDate = now()->addDays(4)->toDateString();

        $payload = [
            'services' => [
                [
                    'service_type' => 'flight',
                    'service_name' => 'Citilink QG-801',
                    'flight_number' => 'QG-801',
                    'service_date' => $sameDate,
                    'service_time' => '07:00 WIB',
                    'booking_reference' => 'PNR-GO-111',
                    'actual_cost' => 1400000,
                    'passenger_ids' => ["{$this->passengerA->id}:departure"],
                ],
                [
                    'service_type' => 'flight',
                    'service_name' => 'Lion Air JT-902',
                    'flight_number' => 'JT-902',
                    'service_date' => $sameDate,
                    'service_time' => '19:30 WIB',
                    'booking_reference' => 'PNR-BACK-222',
                    'actual_cost' => 1550000,
                    'passenger_ids' => ["{$this->passengerA->id}:return"],
                ],
            ],
        ];

        $response = $this->actingAs($this->hrdUser)
            ->post(route('travel.requests.manual-booking', $this->travelRequest), $payload);

        $response->assertStatus(302);
        $booking = TravelBooking::first();
        $this->assertNotNull($booking);
        $this->assertEquals('mixed', $booking->booking_type);
        $this->assertEquals(2, $booking->services()->count());

        $depService = $booking->services()->where('flight_number', 'QG-801')->first();
        $retService = $booking->services()->where('flight_number', 'JT-902')->first();

        $this->assertNotNull($depService);
        $this->assertEquals('departure', $depService->trip_segment);
        $this->assertEquals([$this->passengerA->id], $depService->passengers()->pluck('travel_request_passengers.id')->all());
        $this->assertStringContainsString('Jakarta (CGK) -> Sumbawa (SWQ)', (string) $depService->service_details);

        $this->assertNotNull($retService);
        $this->assertEquals('return', $retService->trip_segment);
        $this->assertEquals([$this->passengerA->id], $retService->passengers()->pluck('travel_request_passengers.id')->all());
        $this->assertStringContainsString('Sumbawa (SWQ) -> Jakarta (CGK)', (string) $retService->service_details);
    }

    /**
     * 22. Batch 4E-2: Halaman Detail Booking menampilkan tabel profesional dengan kolom terpisah & scrollable container.
     */
    public function test_batch_4e2_booking_detail_displays_separated_columns_and_scrollable_table_for_flight_and_hotel(): void
    {
        // 1. Buat Flight Booking
        $flightPayload = [
            'services' => [
                [
                    'service_type' => 'flight',
                    'service_name' => 'Garuda Indonesia',
                    'flight_number' => 'GA-404',
                    'service_date' => '2026-11-22',
                    'service_time' => '09:15 WIB',
                    'booking_reference' => 'PNR-FLT-777',
                    'actual_cost' => 1850000,
                    'passenger_ids' => ["{$this->passengerA->id}:departure"],
                ],
            ],
        ];

        $this->actingAs($this->hrdUser)
            ->post(route('travel.requests.manual-booking', $this->travelRequest), $flightPayload);

        $flightBooking = TravelBooking::where('service_category', 'flight')->firstOrFail();

        $flightShow = $this->actingAs($this->hrdUser)
            ->get(route('travel.bookings.show', $flightBooking));

        $flightShow->assertStatus(200);
        // Memastikan 11 kolom Flight tampil terpisah pada header tabel
        $flightShow->assertSee('No.');
        $flightShow->assertSee('Jenis Layanan');
        $flightShow->assertSee('Maskapai');
        $flightShow->assertSee('No. Penerbangan');
        $flightShow->assertSee('Penumpang');
        $flightShow->assertSee('NIK');
        $flightShow->assertSee('Rute');
        $flightShow->assertSee('Jadwal Keberangkatan');
        $flightShow->assertSee('Booking Reference / PNR');
        $flightShow->assertSee('Biaya');
        $flightShow->assertSee('Status');

        // Memastikan isi data tampil dan container scroll + sticky header ada
        $flightShow->assertSee('Garuda Indonesia');
        $flightShow->assertSee('GA-404');
        $flightShow->assertSee('M Hafizd Elison');
        $flightShow->assertSee('1471072709960021');
        $flightShow->assertSee('Jakarta (CGK) -&gt; Sumbawa (SWQ)', false);
        $flightShow->assertSee('PNR-FLT-777');
        $flightShow->assertSee('booking-services-scroll-wrapper', false);
        $flightShow->assertSee('position: sticky; top: 0;', false);

        // 2. Buat Hotel Booking
        $hotelPayload = [
            'services' => [
                [
                    'service_type' => 'hotel',
                    'service_name' => 'Hotel Santika Premiere',
                    'flight_number' => 'Deluxe Twin',
                    'service_date' => '2026-11-22',
                    'service_end_date' => '2026-11-25',
                    'booking_reference' => 'VCH-HTL-888',
                    'actual_cost' => 2400000,
                    'passenger_ids' => [$this->passengerA->id, $this->passengerB->id],
                ],
            ],
        ];

        $this->actingAs($this->hrdUser)
            ->post(route('travel.requests.manual-booking', $this->travelRequest), $hotelPayload);

        $hotelBooking = TravelBooking::where('service_category', 'hotel')->firstOrFail();

        $hotelShow = $this->actingAs($this->hrdUser)
            ->get(route('travel.bookings.show', $hotelBooking));

        $hotelShow->assertStatus(200);
        // Memastikan kolom spesifik Hotel tampil
        $hotelShow->assertSee('Nama Hotel');
        $hotelShow->assertSee('Tipe Kamar');
        $hotelShow->assertSee('Tanggal Check-in');
        $hotelShow->assertSee('Tanggal Check-out');
        $hotelShow->assertSee('Booking Reference');
        $hotelShow->assertSee('Hotel Santika Premiere');
        $hotelShow->assertSee('Deluxe Twin');
        $hotelShow->assertSee('22/11/2026');
        $hotelShow->assertSee('25/11/2026');
        $hotelShow->assertSee('VCH-HTL-888');
    }

    /**
     * 23. Batch 4E-3: Booking number generator selalu unik & self-healing walau sequence table tertinggal dari booking existing.
     */
    public function test_batch_4e3_booking_number_generator_is_unique_and_self_heals_when_sequence_lags(): void
    {
        $ym = date('Ym');

        // Simulasikan ada booking existing BKG-YYYYMM-0004-FLT di database sementara sequence masih 1
        TravelBooking::create([
            'booking_number' => "BKG-{$ym}-0004-FLT",
            'booking_type' => 'departure',
            'service_category' => 'flight',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->activeVendor->id,
            'status' => 'confirmed',
            'total_actual_amount' => 1000000,
            'confirmed_at' => now(),
            'confirmed_by' => $this->hrdUser->id,
        ]);

        \App\Models\Travel\TravelBookingSequence::updateOrCreate(
            ['period_ym' => $ym],
            ['current_sequence' => 1]
        );

        // Buat 2 manual booking flight berturut-turut dan 1 manual booking hotel
        $payloadFlight1 = [
            'services' => [[
                'service_type' => 'flight',
                'service_name' => 'Garuda GA-101',
                'service_date' => '2026-11-22',
                'actual_cost' => 1500000,
                'passenger_ids' => ["{$this->passengerA->id}:departure"],
            ]],
        ];
        $payloadFlight2 = [
            'services' => [[
                'service_type' => 'flight',
                'service_name' => 'Garuda GA-102',
                'service_date' => '2026-11-25',
                'actual_cost' => 1600000,
                'passenger_ids' => ["{$this->passengerA->id}:return"],
            ]],
        ];
        $payloadHotel = [
            'services' => [[
                'service_type' => 'hotel',
                'service_name' => 'Hotel Santika',
                'service_date' => '2026-11-22',
                'service_end_date' => '2026-11-25',
                'actual_cost' => 2100000,
                'passenger_ids' => [$this->passengerA->id],
            ]],
        ];

        $this->actingAs($this->hrdUser)->post(route('travel.requests.manual-booking', $this->travelRequest), $payloadFlight1)->assertRedirect();
        $this->actingAs($this->hrdUser)->post(route('travel.requests.manual-booking', $this->travelRequest), $payloadFlight2)->assertRedirect();
        $this->actingAs($this->hrdUser)->post(route('travel.requests.manual-booking', $this->travelRequest), $payloadHotel)->assertRedirect();

        $numbers = TravelBooking::orderBy('id')->pluck('booking_number')->all();
        $this->assertCount(4, $numbers);
        $this->assertCount(4, array_unique($numbers));
        $this->assertEquals("BKG-{$ym}-0004-FLT", $numbers[0]);
        $this->assertEquals("BKG-{$ym}-0005-FLT", $numbers[1]);
        $this->assertEquals("BKG-{$ym}-0006-FLT", $numbers[2]);
        $this->assertEquals("BKG-{$ym}-0007-HTL", $numbers[3]);
    }

    /**
     * 24. Batch 4E-3: Tambah Penumpang pada Individual Service (PP & One Way) membuat service baru & menolak duplikasi.
     */
    public function test_batch_4e3_add_passenger_to_individual_booking_creates_new_service_and_prevents_duplicates(): void
    {
        // Ubah Passenger B menjadi One Way
        $this->passengerB->update([
            'ticket_booking_plan' => 'one_way',
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Surabaya (SUB)',
        ]);

        // 1. Buat manual booking flight awal hanya untuk Passenger A Departure
        $initialPayload = [
            'services' => [[
                'service_type' => 'flight',
                'service_name' => 'Garuda Indonesia',
                'flight_number' => 'GA-142',
                'service_date' => '2026-11-22',
                'service_time' => '08:00 WIB',
                'booking_reference' => 'PNR-PAX-A-DEP',
                'actual_cost' => 1500000,
                'passenger_ids' => ["{$this->passengerA->id}:departure"],
            ]],
        ];

        $this->actingAs($this->hrdUser)
            ->post(route('travel.requests.manual-booking', $this->travelRequest), $initialPayload);

        $booking = TravelBooking::firstOrFail();
        $this->assertEquals(1, $booking->services()->count());
        $this->assertEquals(1500000, (float) $booking->total_actual_amount);

        // 2. Coba duplikasi Passenger A Departure yang sudah terdaftar -> harus ditolak
        $dupResp = $this->actingAs($this->hrdUser)
            ->post(route('travel.bookings.passengers.store', $booking), [
                'passenger_journey' => "{$this->passengerA->id}:departure",
                'service_name' => 'Garuda Indonesia',
                'service_date' => '2026-11-22',
                'actual_cost' => 1500000,
            ]);
        $dupResp->assertSessionHas('error');
        $this->assertEquals(1, $booking->services()->count());

        // 3. Tambahkan Passenger A Return (PP)
        $retResp = $this->actingAs($this->hrdUser)
            ->post(route('travel.bookings.passengers.store', $booking), [
                'passenger_journey' => "{$this->passengerA->id}:return",
                'service_name' => 'Garuda Indonesia',
                'flight_number' => 'GA-143',
                'service_date' => '2026-11-25',
                'service_time' => '16:30 WIB',
                'booking_reference' => 'PNR-PAX-A-RET',
                'actual_cost' => 1600000,
            ]);
        $retResp->assertSessionHas('success');

        // 4. Tambahkan Passenger B One Way
        $owResp = $this->actingAs($this->hrdUser)
            ->post(route('travel.bookings.passengers.store', $booking), [
                'passenger_journey' => "{$this->passengerB->id}:one_way",
                'service_name' => 'Citilink',
                'flight_number' => 'QG-701',
                'service_date' => '2026-11-22',
                'service_time' => '10:00 WIB',
                'booking_reference' => 'PNR-PAX-B-OW',
                'actual_cost' => 1200000,
            ]);
        $owResp->assertSessionHas('success');

        $booking->refresh();
        $this->assertEquals(3, $booking->services()->count());
        $this->assertEquals('mixed', $booking->booking_type);
        $this->assertEquals(1500000 + 1600000 + 1200000, (float) $booking->total_actual_amount);

        $owSvc = $booking->services()->where('booking_reference', 'PNR-PAX-B-OW')->first();
        $this->assertNotNull($owSvc);
        $this->assertEquals('departure', $owSvc->trip_segment);
        $this->assertStringContainsString('Jakarta (CGK) -> Surabaya (SUB)', (string) $owSvc->service_details);
    }

    /**
     * 25. Batch 4E-3: Tambah Penumpang pada Shared Service menghubungkan pivot tanpa menggandakan biaya.
     */
    public function test_batch_4e3_add_passenger_to_shared_service_attaches_pivot_without_multiplying_cost(): void
    {
        // Buat booking hotel hanya dengan Passenger A
        $hotelPayload = [
            'services' => [[
                'service_type' => 'hotel',
                'service_name' => 'Hotel Santika Premiere',
                'flight_number' => 'Deluxe Twin',
                'service_date' => '2026-11-22',
                'service_end_date' => '2026-11-25',
                'actual_cost' => 2400000,
                'passenger_ids' => [$this->passengerA->id],
            ]],
        ];

        $this->actingAs($this->hrdUser)
            ->post(route('travel.requests.manual-booking', $this->travelRequest), $hotelPayload);

        $booking = TravelBooking::firstOrFail();
        $service = $booking->services()->first();
        $this->assertCount(1, $service->passengers);
        $this->assertEquals(2400000, (float) $booking->total_actual_amount);

        // Tambahkan Passenger B ke shared service
        $addResp = $this->actingAs($this->hrdUser)
            ->post(route('travel.bookings.passengers.store', $booking), [
                'travel_booking_service_id' => $service->id,
                'passenger_ids' => [$this->passengerB->id],
            ]);
        $addResp->assertSessionHas('success');

        $booking->refresh();
        $service->refresh();
        $this->assertEquals(1, $booking->services()->count());
        $this->assertCount(2, $service->passengers);
        // Biaya shared service tetap 2.400.000 (tidak digandakan)
        $this->assertEquals(2400000, (float) $booking->total_actual_amount);
    }

    /**
     * 26. Batch 4E-3: Edit Booking berhasil sebelum verifikasi, menjaga nomor booking, menolak setelah verifikasi, & blokir HR/GA Site.
     */
    public function test_batch_4e3_edit_booking_works_before_verification_preserves_booking_number_and_locks_after_verification(): void
    {
        $payload = [
            'services' => [[
                'service_type' => 'flight',
                'service_name' => 'Lion Air',
                'flight_number' => 'JT-610',
                'service_date' => '2026-11-22',
                'service_time' => '07:00 WIB',
                'booking_reference' => 'PNR-OLD',
                'actual_cost' => 1300000,
                'passenger_ids' => ["{$this->passengerA->id}:departure"],
            ]],
        ];

        $this->actingAs($this->hrdUser)
            ->post(route('travel.requests.manual-booking', $this->travelRequest), $payload);

        $booking = TravelBooking::firstOrFail();
        $originalBookingNumber = $booking->booking_number;
        $service = $booking->services()->first();

        // 1. HR/GA Site ditolak (403) saat mencoba tambah penumpang atau edit booking
        $this->actingAs($this->siteUser)
            ->post(route('travel.bookings.passengers.store', $booking), [
                'passenger_journey' => "{$this->passengerB->id}:departure",
                'service_name' => 'Lion Air',
                'service_date' => '2026-11-22',
                'actual_cost' => 1300000,
            ])
            ->assertStatus(403);

        $this->actingAs($this->siteUser)
            ->put(route('travel.bookings.update', $booking), [
                'services' => [[
                    'id' => $service->id,
                    'service_type' => 'flight',
                    'service_name' => 'Hacked Airline',
                    'service_date' => '2026-11-22',
                    'actual_cost' => 500000,
                    'passenger_ids' => ["{$this->passengerA->id}:departure"],
                ]],
            ])
            ->assertStatus(403);

        // 2. HR/GA HO mengedit booking sebelum tiket diverifikasi
        $editResp = $this->actingAs($this->hrdUser)
            ->put(route('travel.bookings.update', $booking), [
                'notes' => 'Catatan komunikasi diperbarui via WA',
                'services' => [[
                    'id' => $service->id,
                    'service_type' => 'flight',
                    'service_name' => 'Garuda Indonesia',
                    'flight_number' => 'GA-142',
                    'service_date' => '2026-11-23',
                    'service_time' => '09:30 WIB',
                    'booking_reference' => 'PNR-NEW-999',
                    'service_details' => 'Rute: Jakarta (CGK) -> Sumbawa (SWQ)',
                    'actual_cost' => 1850000,
                    'passenger_ids' => ["{$this->passengerA->id}:departure"],
                ]],
            ]);
        $editResp->assertSessionHas('success');

        $booking->refresh();
        $service->refresh();
        $this->assertEquals($originalBookingNumber, $booking->booking_number);
        $this->assertEquals(1850000, (float) $booking->total_actual_amount);
        $this->assertEquals('Garuda Indonesia', $service->service_name);
        $this->assertEquals('GA-142', $service->flight_number);
        $this->assertEquals('PNR-NEW-999', $service->booking_reference);

        // 3. Upload dan verifikasi tiket sehingga Travel Order diterbitkan
        $file = UploadedFile::fake()->create('eticket.pdf', 300, 'application/pdf');
        $this->actingAs($this->hrdUser)->post(route('travel.bookings.tickets.store', $booking), [
            'travel_booking_service_id' => $service->id,
            'ticket_type' => 'flight_eticket',
            'trip_direction' => 'departure',
            'ticket_number' => '126-999888777',
            'ticket_file' => $file,
        ]);

        $ticket = TravelTicket::firstOrFail();
        $this->actingAs($this->hrdUser)->post(route('travel.tickets.verify', $ticket));

        $order = TravelOrder::firstOrFail();
        $originalOrderNumber = $order->order_number;

        // 4. Setelah tiket terverifikasi & Travel Order terbit, edit langsung DITOLAK
        $lockedEditResp = $this->actingAs($this->hrdUser)
            ->put(route('travel.bookings.update', $booking->fresh()), [
                'services' => [[
                    'id' => $service->id,
                    'service_type' => 'flight',
                    'service_name' => 'Perubahan Terlarang',
                    'service_date' => '2026-11-24',
                    'actual_cost' => 9999999,
                    'passenger_ids' => ["{$this->passengerA->id}:departure"],
                ]],
            ]);
        $lockedEditResp->assertSessionHas('error');
        $this->assertStringContainsString('proses koreksi khusus', session('error'));

        // Pastikan service dan Travel Order existing sama sekali tidak berubah
        $service->refresh();
        $order->refresh();
        $this->assertEquals('Garuda Indonesia', $service->service_name);
        $this->assertEquals(1850000, (float) $service->actual_cost);
        $this->assertEquals($originalOrderNumber, $order->order_number);
        $this->assertEquals(1850000, (float) $order->amount);
    }

    /**
     * 27. Batch 4E-4: Dropdown upload tiket memetakan kombinasi service-passenger, menyaring yang sudah diunggah, & menolak double submit.
     */
    public function test_batch_4e4_ticket_upload_dropdown_filters_uploaded_combinations_and_prevents_duplicates(): void
    {
        // Buat manual booking Flight dengan 3 layanan:
        // 1. Passenger A Departure (Jakarta (CGK) -> Sumbawa (SWQ))
        // 2. Passenger A Return (Sumbawa (SWQ) -> Jakarta (CGK))
        // 3. Passenger B Departure (Jakarta (CGK) -> Sumbawa (SWQ))
        $payload = [
            'services' => [
                [
                    'service_type' => 'flight',
                    'service_name' => 'Garuda Indonesia',
                    'flight_number' => 'GA-101',
                    'service_date' => '2026-11-22',
                    'actual_cost' => 1500000,
                    'passenger_ids' => ["{$this->passengerA->id}:departure"],
                ],
                [
                    'service_type' => 'flight',
                    'service_name' => 'Garuda Indonesia',
                    'flight_number' => 'GA-102',
                    'service_date' => '2026-11-26',
                    'actual_cost' => 1600000,
                    'passenger_ids' => ["{$this->passengerA->id}:return"],
                ],
                [
                    'service_type' => 'flight',
                    'service_name' => 'Garuda Indonesia',
                    'flight_number' => 'GA-101',
                    'service_date' => '2026-11-22',
                    'actual_cost' => 1500000,
                    'passenger_ids' => ["{$this->passengerB->id}:departure"],
                ],
            ],
        ];

        $this->actingAs($this->hrdUser)
            ->post(route('travel.requests.manual-booking', $this->travelRequest), $payload);

        $booking = TravelBooking::firstOrFail();
        $svcADep = $booking->services()->where('trip_segment', 'departure')
            ->whereHas('passengers', fn ($q) => $q->where('travel_request_passengers.id', $this->passengerA->id))
            ->firstOrFail();
        $svcARet = $booking->services()->where('trip_segment', 'return')
            ->whereHas('passengers', fn ($q) => $q->where('travel_request_passengers.id', $this->passengerA->id))
            ->firstOrFail();
        $svcBDep = $booking->services()->where('trip_segment', 'departure')
            ->whereHas('passengers', fn ($q) => $q->where('travel_request_passengers.id', $this->passengerB->id))
            ->firstOrFail();

        $optLabelADep = 'M Hafizd Elison — 1471072709960021 — Flight Departure — Jakarta (CGK) → Sumbawa (SWQ)';
        $optLabelARet = 'M Hafizd Elison — 1471072709960021 — Flight Return — Sumbawa (SWQ) → Jakarta (CGK)';
        $optLabelBDep = 'Budi Santoso — 3201011234560001 — Flight Departure — Jakarta (CGK) → Sumbawa (SWQ)';

        // 1. Sebelum upload, ketiga pilihan muncul di dropdown
        $showInitial = $this->actingAs($this->hrdUser)->get(route('travel.bookings.show', $booking));
        $showInitial->assertOk();
        $showInitial->assertSee($optLabelADep);
        $showInitial->assertSee($optLabelARet);
        $showInitial->assertSee($optLabelBDep);

        // 2. Upload gagal (tanpa file) TIDAK menghilangkan pilihan
        $failResp = $this->actingAs($this->hrdUser)->post(route('travel.bookings.tickets.store', $booking), [
            'service_passenger_selection' => "{$svcADep->id}:{$this->passengerA->id}",
            'ticket_number' => 'TKT-FAIL',
            'ticket_type' => 'flight_eticket',
        ]);
        $failResp->assertSessionHasErrors('ticket_file');

        $showAfterFail = $this->actingAs($this->hrdUser)->get(route('travel.bookings.show', $booking->fresh()));
        $showAfterFail->assertSee($optLabelADep);

        // 3. Upload berhasil untuk Passenger A Departure
        $fileADep = UploadedFile::fake()->create('hafizd_dep.pdf', 250, 'application/pdf');
        $uploadResp = $this->actingAs($this->hrdUser)->post(route('travel.bookings.tickets.store', $booking), [
            'service_passenger_selection' => "{$svcADep->id}:{$this->passengerA->id}",
            'ticket_number' => '126-HAFIZD-DEP',
            'ticket_type' => 'flight_eticket',
            'ticket_file' => $fileADep,
        ]);
        $uploadResp->assertSessionHas('success');

        // 4. Refresh halaman: pilihan Passenger A Departure HILANG, tetapi Passenger A Return & Passenger B Departure TETAP ADA
        $showAfterADep = $this->actingAs($this->hrdUser)->get(route('travel.bookings.show', $booking->fresh()));
        $showAfterADep->assertDontSee($optLabelADep);
        $showAfterADep->assertSee($optLabelARet);
        $showAfterADep->assertSee($optLabelBDep);

        // 5. Upload berulang / double submit untuk kombinasi yang sudah ada DITOLAK
        $dupFile = UploadedFile::fake()->create('dup.pdf', 250, 'application/pdf');
        $dupResp = $this->actingAs($this->hrdUser)->post(route('travel.bookings.tickets.store', $booking), [
            'service_passenger_selection' => "{$svcADep->id}:{$this->passengerA->id}",
            'ticket_number' => '126-HAFIZD-DUP',
            'ticket_type' => 'flight_eticket',
            'ticket_file' => $dupFile,
        ]);
        $dupResp->assertSessionHas('error');
        $this->assertEquals(1, TravelTicket::where('travel_booking_service_id', $svcADep->id)->count());

        // 6. Revisi dokumen via replace_ticket_id memperbarui berkas tanpa membuat duplikasi tiket
        $ticketADep = TravelTicket::where('travel_booking_service_id', $svcADep->id)->firstOrFail();
        $revFile = UploadedFile::fake()->create('hafizd_dep_rev.pdf', 280, 'application/pdf');
        $revResp = $this->actingAs($this->hrdUser)->post(route('travel.bookings.tickets.store', $booking), [
            'replace_ticket_id' => $ticketADep->id,
            'ticket_number' => '126-HAFIZD-DEP-REV2',
            'ticket_file' => $revFile,
            'notes' => 'Revisi jam keberangkatan',
        ]);
        $revResp->assertSessionHas('success');
        $this->assertEquals(1, TravelTicket::where('travel_booking_service_id', $svcADep->id)->count());
        $this->assertEquals('126-HAFIZD-DEP-REV2', $ticketADep->fresh()->ticket_number);

        // 7. Verifikasi tiket menghasilkan Travel Order dengan benar
        $this->actingAs($this->hrdUser)->post(route('travel.tickets.verify', $ticketADep->fresh()))->assertRedirect();
        $this->assertEquals(1, TravelOrder::where('travel_booking_service_id', $svcADep->id)->count());
    }

    /**
     * 28. Batch 4E-4: Shared Service (Hotel) mencakup beberapa penumpang dalam satu dokumen dan menghilangkan opsi setelah terunggah.
     */
    public function test_batch_4e4_shared_service_ticket_upload_covers_all_passengers_and_prevents_reupload(): void
    {
        $hotelPayload = [
            'services' => [[
                'service_type' => 'hotel',
                'service_name' => 'Hotel Santika Premiere',
                'flight_number' => 'Deluxe Twin',
                'service_date' => '2026-11-22',
                'service_end_date' => '2026-11-25',
                'actual_cost' => 2400000,
                'passenger_ids' => [$this->passengerA->id, $this->passengerB->id],
            ]],
        ];

        $this->actingAs($this->hrdUser)
            ->post(route('travel.requests.manual-booking', $this->travelRequest), $hotelPayload);

        $hotelBooking = TravelBooking::firstOrFail();
        $hotelService = $hotelBooking->services()->firstOrFail();

        $expectedSharedLabel = 'M Hafizd Elison — 1471072709960021, Budi Santoso — 3201011234560001 — Hotel — Hotel Santika Premiere';

        // 1. Sebelum upload, opsi shared service tampil mencakup kedua penumpang
        $showBefore = $this->actingAs($this->hrdUser)->get(route('travel.bookings.show', $hotelBooking));
        $showBefore->assertOk();
        $showBefore->assertSee($expectedSharedLabel);

        // 2. Upload 1 dokumen voucher untuk shared service
        $voucherFile = UploadedFile::fake()->create('hotel_voucher.pdf', 300, 'application/pdf');
        $upResp = $this->actingAs($this->hrdUser)->post(route('travel.bookings.tickets.store', $hotelBooking), [
            'service_passenger_selection' => "{$hotelService->id}:",
            'ticket_number' => 'VCH-SANTIKA-001',
            'ticket_type' => 'hotel_voucher',
            'ticket_file' => $voucherFile,
        ]);
        $upResp->assertSessionHas('success');

        // 3. Setelah tersimpan, opsi shared service hilang dan tidak meminta upload ulang untuk penumpang kedua
        $showAfter = $this->actingAs($this->hrdUser)->get(route('travel.bookings.show', $hotelBooking->fresh()));
        $showAfter->assertDontSee($expectedSharedLabel);
        $showAfter->assertSee('Seluruh layanan dan penumpang pada booking ini telah memiliki berkas tiket/voucher terunggah.');

        // 4. Percobaan upload ulang ditolak
        $dupVoucher = UploadedFile::fake()->create('dup_voucher.pdf', 300, 'application/pdf');
        $dupResp = $this->actingAs($this->hrdUser)->post(route('travel.bookings.tickets.store', $hotelBooking), [
            'service_passenger_selection' => "{$hotelService->id}:",
            'ticket_number' => 'VCH-SANTIKA-DUP',
            'ticket_type' => 'hotel_voucher',
            'ticket_file' => $dupVoucher,
        ]);
        $dupResp->assertSessionHas('error');
        $this->assertEquals(1, TravelTicket::where('travel_booking_service_id', $hotelService->id)->count());
    }
}
