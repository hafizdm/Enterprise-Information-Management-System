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
use App\Models\Travel\Vendor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TravelOrderRegisterUiTest extends TestCase
{
    use RefreshDatabase;

    protected User $hrdUser;
    protected User $siteUser;
    protected User $siteUserOtherProject;
    protected User $regularEmployeeUser;
    protected Project $projectA;
    protected Project $projectB;
    protected Vendor $vendor1;
    protected Vendor $vendor2;
    protected TravelRequest $travelRequestA;
    protected TravelBooking $bookingA;
    protected TravelBookingService $serviceFlight;
    protected TravelBookingService $serviceHotel;
    protected TravelTicket $ticketA1;
    protected TravelTicket $ticketA2Revision;
    protected TravelOrder $orderFlight;
    protected TravelOrder $orderHotel;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        Role::firstOrCreate(['name' => 'HRD']);
        Role::firstOrCreate(['name' => 'HR/GA Site']);
        Role::firstOrCreate(['name' => 'Employee']);

        $division = Division::create(['name' => 'Engineering', 'code' => 'ENG']);
        $position = Position::create(['name' => 'Site Engineer', 'division_id' => $division->id]);

        $this->projectA = Project::create([
            'name' => 'Proyek IKN Jembatan Pulau Balang',
            'location' => 'Penajam Paser Utara',
            'cost_center' => 'CC-IKN-01',
        ]);

        $this->projectB = Project::create([
            'name' => 'Proyek Bendungan Sepaku Semoi',
            'location' => 'Sepaku',
            'cost_center' => 'CC-IKN-02',
        ]);

        // HRD HO User
        $this->hrdUser = User::create([
            'username' => 'hrd.order',
            'email' => 'hrd.order@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->hrdUser->assignRole('HRD');

        // Site A User
        $siteEmpA = Employee::create([
            'user_id' => null,
            'full_name' => 'Hafizd Site A',
            'nik' => 'NIK-SITE-A',
            'email' => 'site.a@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'Male',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'project_id' => $this->projectA->id,
            'employee_status' => 'Permanent',
        ]);
        $this->siteUser = User::create([
            'employee_id' => $siteEmpA->id,
            'username' => 'hafizd.sitea',
            'email' => 'site.a@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->siteUser->assignRole('HR/GA Site');

        // Site B User (Different project)
        $siteEmpB = Employee::create([
            'user_id' => null,
            'full_name' => 'Rahmat Site B',
            'nik' => 'NIK-SITE-B',
            'email' => 'site.b@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'Male',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'project_id' => $this->projectB->id,
            'employee_status' => 'Permanent',
        ]);
        $this->siteUserOtherProject = User::create([
            'employee_id' => $siteEmpB->id,
            'username' => 'rahmat.siteb',
            'email' => 'site.b@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->siteUserOtherProject->assignRole('HR/GA Site');

        // Regular Employee User without access
        $this->regularEmployeeUser = User::create([
            'username' => 'employee.regular',
            'email' => 'emp@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->regularEmployeeUser->assignRole('Employee');

        // Vendors
        $this->vendor1 = Vendor::create([
            'code' => 'VEND-ANTAVAYA',
            'name' => 'PT Antavaya Tour & Travel',
            'email' => 'booking@antavaya.co.id',
            'is_active' => true,
        ]);
        $this->vendor2 = Vendor::create([
            'code' => 'VEND-PANORAMA',
            'name' => 'PT Panorama JTB Tours',
            'email' => 'corporate@panorama.co.id',
            'is_active' => true,
        ]);

        // Travel Request in Project A created by Site A
        $this->travelRequestA = TravelRequest::create([
            'request_number' => 'TR-202611-0050',
            'source_type' => 'project',
            'project_id' => $this->projectA->id,
            'status' => 'ticket_issued',
            'request_date' => now()->toDateString(),
            'departure_date' => now()->addDays(3)->toDateString(),
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Balikpapan (BPN)',
            'created_by' => $this->siteUser->id,
        ]);

        $pax1 = TravelRequestPassenger::create([
            'travel_request_id' => $this->travelRequestA->id,
            'passenger_name' => 'Budi Santoso',
            'id_card_type' => 'ktp',
            'id_card_number' => '3201010101010001',
        ]);
        $pax2 = TravelRequestPassenger::create([
            'travel_request_id' => $this->travelRequestA->id,
            'passenger_name' => 'Siti Aminah',
            'id_card_type' => 'ktp',
            'id_card_number' => '3201010101010002',
        ]);

        // Booking Flight
        $this->bookingA = TravelBooking::create([
            'booking_number' => 'BKG-202611-0050-FLT',
            'travel_request_id' => $this->travelRequestA->id,
            'vendor_id' => $this->vendor1->id,
            'service_category' => 'flight',
            'status' => 'verified',
            'total_actual_amount' => 4000000.00,
            'confirmed_at' => now(),
            'confirmed_by' => $this->hrdUser->id,
        ]);

        // Flight service for 2 passengers
        $this->serviceFlight = TravelBookingService::create([
            'travel_booking_id' => $this->bookingA->id,
            'service_type' => 'flight',
            'trip_segment' => 'departure',
            'service_name' => 'Garuda GA-580 CGK-BPN',
            'service_date' => now()->addDays(3)->toDateString(),
            'actual_cost' => 4000000.00,
            'status' => 'ticketed',
        ]);
        $this->serviceFlight->passengers()->attach([$pax1->id, $pax2->id]);

        // Hotel service (shared room for 2 pax)
        $this->serviceHotel = TravelBookingService::create([
            'travel_booking_id' => $this->bookingA->id,
            'service_type' => 'hotel',
            'service_name' => 'Grand Jatra Hotel Balikpapan (1 Kamar Deluxe)',
            'service_date' => now()->addDays(3)->toDateString(),
            'service_end_date' => now()->addDays(5)->toDateString(),
            'actual_cost' => 2000000.00,
            'status' => 'ticketed',
        ]);
        $this->serviceHotel->passengers()->attach([$pax1->id, $pax2->id]);

        // Upload and verify physical tickets
        $fakePdf1 = UploadedFile::fake()->create('ticket_v1.pdf', 200, 'application/pdf');
        $storedPath1 = $fakePdf1->store('travel/tickets', 'local');

        $this->ticketA1 = TravelTicket::create([
            'ticket_number' => '126-GA580-V1',
            'travel_booking_id' => $this->bookingA->id,
            'travel_booking_service_id' => $this->serviceFlight->id,
            'ticket_type' => 'flight_eticket',
            'file_path' => $storedPath1,
            'file_name' => 'ticket_v1.pdf',
            'uploaded_by' => $this->hrdUser->id,
            'uploaded_at' => now()->subDay(),
            'is_verified' => true,
            'verified_by' => $this->hrdUser->id,
            'verified_at' => now()->subDay(),
        ]);

        $fakePdf2 = UploadedFile::fake()->create('ticket_v2_rev.pdf', 250, 'application/pdf');
        $storedPath2 = $fakePdf2->store('travel/tickets', 'local');

        $this->ticketA2Revision = TravelTicket::create([
            'ticket_number' => '126-GA580-V2-REV',
            'travel_booking_id' => $this->bookingA->id,
            'travel_booking_service_id' => $this->serviceFlight->id,
            'ticket_type' => 'flight_eticket',
            'file_path' => $storedPath2,
            'file_name' => 'ticket_v2_rev.pdf',
            'uploaded_by' => $this->hrdUser->id,
            'uploaded_at' => now(),
            'is_verified' => true,
            'verified_by' => $this->hrdUser->id,
            'verified_at' => now(),
        ]);

        // Create Travel Orders
        $orderService = app(\App\Services\Travel\TravelOrderService::class);
        $this->orderFlight = $orderService->createOrUpdateFromVerifiedTicket($this->serviceFlight, $this->ticketA2Revision);
        $this->orderHotel = $orderService->createOrUpdateFromVerifiedTicket($this->serviceHotel);
    }

    /**
     * 1. Register dapat diakses pengguna yang berwenang (HRD HO & Site).
     */
    public function test_register_can_be_accessed_by_authorized_user(): void
    {
        $responseHrd = $this->actingAs($this->hrdUser)->get(route('travel.orders.index'));
        $responseHrd->assertStatus(200);
        $responseHrd->assertSee('Travel Order Register');
        $responseHrd->assertSee($this->orderFlight->order_number);
        $responseHrd->assertSee($this->orderHotel->order_number);

        $responseSite = $this->actingAs($this->siteUser)->get(route('travel.orders.index'));
        $responseSite->assertStatus(200);
        $responseSite->assertSee($this->orderFlight->order_number);
    }

    /**
     * 2. Pengguna tanpa otorisasi ditolak (403).
     */
    public function test_unauthorized_user_is_forbidden_from_viewing_register(): void
    {
        $response = $this->actingAs($this->regularEmployeeUser)->get(route('travel.orders.index'));
        $response->assertStatus(403);
    }

    /**
     * 3. Scoping Hybrid HR/GA Site: tidak dapat melihat order proyek lain.
     */
    public function test_site_user_cannot_view_travel_order_from_other_project(): void
    {
        // Site User B dari Project B tidak boleh melihat order milik Project A
        $response = $this->actingAs($this->siteUserOtherProject)->get(route('travel.orders.index'));
        $response->assertStatus(200);
        $response->assertDontSee($this->orderFlight->order_number);

        // Akses langsung detail order (IDOR check)
        $directDetail = $this->actingAs($this->siteUserOtherProject)->get(route('travel.orders.show', $this->orderFlight));
        $directDetail->assertStatus(403);
    }

    /**
     * 4. Search bekerja untuk nomor Travel Order, booking, dan nama layanan.
     */
    public function test_search_travel_orders_by_keyword(): void
    {
        $response = $this->actingAs($this->hrdUser)->get(route('travel.orders.index', [
            'search' => $this->orderFlight->order_number,
        ]));
        $response->assertStatus(200);
        $response->assertSee($this->orderFlight->order_number);
        $response->assertDontSee($this->orderHotel->order_number);
    }

    /**
     * 5. Filter kategori dan vendor bekerja.
     */
    public function test_filter_by_category_and_vendor(): void
    {
        $responseFlight = $this->actingAs($this->hrdUser)->get(route('travel.orders.index', [
            'service_category' => 'flight',
        ]));
        $responseFlight->assertStatus(200);
        $responseFlight->assertSee($this->orderFlight->order_number);
        $responseFlight->assertDontSee($this->orderHotel->order_number);

        $responseHotel = $this->actingAs($this->hrdUser)->get(route('travel.orders.index', [
            'service_category' => 'hotel',
        ]));
        $responseHotel->assertStatus(200);
        $responseHotel->assertSee($this->orderHotel->order_number);
        $responseHotel->assertDontSee($this->orderFlight->order_number);
    }

    /**
     * 6. Detail Travel Order menampilkan seluruh informasi dan manifes penumpang bersama.
     */
    public function test_order_detail_view_displays_complete_information_and_all_passengers(): void
    {
        $response = $this->actingAs($this->hrdUser)->get(route('travel.orders.show', $this->orderFlight));
        $response->assertStatus(200);
        $response->assertSee($this->orderFlight->order_number);
        $response->assertSee('Garuda GA-580 CGK-BPN');
        $response->assertSee('PT Antavaya Tour & Travel');
        $response->assertSee('Budi Santoso');
        $response->assertSee('Siti Aminah');
        $response->assertSee('Rp 4.000.000');
    }

    /**
     * 7. Layanan bersama (hotel) menampilkan informasi utuh tanpa menggandakan biaya.
     */
    public function test_shared_service_hotel_displays_passengers_without_doubling_amount(): void
    {
        $response = $this->actingAs($this->hrdUser)->get(route('travel.orders.show', $this->orderHotel));
        $response->assertStatus(200);
        $response->assertSee('Grand Jatra Hotel Balikpapan');
        $response->assertSee('Budi Santoso');
        $response->assertSee('Siti Aminah');
        $response->assertSee('Rp 2.000.000');
        $response->assertSee('Layanan Bersama');
    }

    /**
     * 8. Seluruh dokumen (revisi v1 dan v2) terhubung pada Travel Order dan dapat dibedakan.
     */
    public function test_multiple_ticket_documents_including_revisions_are_displayed_and_distinguishable(): void
    {
        $response = $this->actingAs($this->hrdUser)->get(route('travel.orders.show', $this->orderFlight));
        $response->assertStatus(200);

        // Kedua tiket ada di tabel dokumen terkait
        $response->assertSee('126-GA580-V1');
        $response->assertSee('126-GA580-V2-REV');
        $response->assertSee('Dokumen Aktif');
        $response->assertSee('Riwayat / Versi Lain');
    }

    /**
     * 9. Download dokumen aman dan dilindungi authorization (mencegah IDOR).
     */
    public function test_ticket_download_is_secured_and_blocks_unauthorized_user(): void
    {
        // 1. HRD HO dapat mengunduh
        $respHrd = $this->actingAs($this->hrdUser)->get(
            route('travel.orders.tickets.download', [$this->orderFlight, $this->ticketA2Revision])
        );
        $respHrd->assertStatus(200);

        // 2. User luar proyek ditolak (403)
        $respBlocked = $this->actingAs($this->siteUserOtherProject)->get(
            route('travel.orders.tickets.download', [$this->orderFlight, $this->ticketA2Revision])
        );
        $respBlocked->assertStatus(403);
    }

    /**
     * 10. Register menampilkan 16 kolom terpisah secara rapi, tanpa bullet pada penumpang,
     * dan tanpa duplikasi nama proyek.
     */
    public function test_register_displays_16_separated_columns_without_bullets_or_duplicate_project(): void
    {
        $response = $this->actingAs($this->hrdUser)->get(route('travel.orders.index'));
        $response->assertStatus(200);

        // Verify all 16 column headers
        $response->assertSee('No.');
        $response->assertSee('No. Travel Order');
        $response->assertSee('Travel Order Date');
        $response->assertSee('No. TR');
        $response->assertSee('Booking Code');
        $response->assertSee('Kategori');
        $response->assertSee('Trip Type');
        $response->assertSee('Provider / Layanan');
        $response->assertSee('Rekanan Vendor');
        $response->assertSee('Kode Vendor');
        $response->assertSee('Passenger / Employee');
        $response->assertSee('Project / Cost Center');
        $response->assertSee('Tanggal Layanan');
        $response->assertSee('Order Amount');
        $response->assertSee('Status Order');
        $response->assertSee('Aksi');
        $response->assertSee('overflow-x: auto', false);

        // Verify separated values & clean passenger names without bullets
        $response->assertSee('TR-202611-0050');
        $response->assertSee('BKG-202611-0050-FLT');
        $response->assertSee('FLIGHT');
        $response->assertSee('DEPARTURE');
        $response->assertSee('Garuda GA-580 CGK-BPN');
        $response->assertSee('PT Antavaya Tour & Travel');
        $response->assertSee('VEND-ANTAVAYA');
        $response->assertSee('Budi Santoso, Siti Aminah');
        $response->assertDontSee('&bull; Budi Santoso', false);
        $response->assertSee('Proyek IKN Jembatan Pulau Balang (CC-IKN-01)');
    }

    /**
     * 11. Dynamic Server-side Pagination (5, 10, 25, 50, 100) dan preservasi filter.
     */
    public function test_register_dynamic_server_side_pagination_and_filter_preservation(): void
    {
        for ($i = 3; $i <= 14; $i++) {
            $svc = TravelBookingService::create([
                'travel_booking_id' => $this->bookingA->id,
                'service_type' => 'flight',
                'trip_segment' => 'departure',
                'service_name' => 'Flight Extra #' . $i,
                'service_date' => now()->addDays(3)->toDateString(),
                'actual_cost' => 1000000.00,
                'status' => 'ticketed',
            ]);

            TravelOrder::create([
                'order_number' => 'ORD-202611-00' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'travel_booking_service_id' => $svc->id,
                'travel_booking_id' => $this->bookingA->id,
                'travel_request_id' => $this->travelRequestA->id,
                'vendor_id' => $this->vendor1->id,
                'service_category' => 'flight',
                'service_type' => 'flight',
                'service_name' => $svc->service_name,
                'trip_segment' => 'departure',
                'amount' => 1000000.00,
                'cost_center' => 'CC-IKN-01',
                'status' => 'draft',
            ]);
        }

        // Total orders = 14. Default per_page = 10
        $defaultResp = $this->actingAs($this->hrdUser)->get(route('travel.orders.index'));
        $defaultResp->assertStatus(200);
        $defaultResp->assertSee('Showing 1–10 of 14 records');
        $defaultResp->assertSee('card-footer', false);
        $defaultResp->assertSee('id="per_page_select"', false);
        $defaultResp->assertSee('value="5"', false);
        $defaultResp->assertSee('value="10"', false);
        $defaultResp->assertSee('value="25"', false);
        $defaultResp->assertSee('value="50"', false);
        $defaultResp->assertSee('value="100"', false);
        $defaultResp->assertSee('Previous');
        $defaultResp->assertSee('Next');

        // per_page selector is located in footer, not in card-header
        $content = $defaultResp->getContent();
        $cardHeaderPos = strpos($content, 'Register Dokumen Travel Order');
        $tablePos = strpos($content, '<table');
        $perPagePos = strpos($content, 'id="per_page_select"');
        $this->assertGreaterThan($tablePos, $perPagePos, 'per_page_select should be below the table in the footer');

        // per_page = 5 with category filter
        $page5Resp = $this->actingAs($this->hrdUser)->get(route('travel.orders.index', [
            'per_page' => 5,
            'service_category' => 'flight',
        ]));
        $page5Resp->assertStatus(200);
        $page5Resp->assertSee('Showing 1–5 of 13 records');
        $page5Resp->assertSee('per_page=5', false);
        $page5Resp->assertSee('service_category=flight', false);

        // per_page = 25 shows all 14 records
        $page25Resp = $this->actingAs($this->hrdUser)->get(route('travel.orders.index', ['per_page' => 25]));
        $page25Resp->assertStatus(200);
        $page25Resp->assertSee('Showing 1–14 of 14 records');

        // Invalid per_page = 777 falls back to 10
        $invalidResp = $this->actingAs($this->hrdUser)->get(route('travel.orders.index', ['per_page' => 777]));
        $invalidResp->assertStatus(200);
        $invalidResp->assertSee('Showing 1–10 of 14 records');

        // Out-of-bounds page redirects to lastPage
        $oobResp = $this->actingAs($this->hrdUser)->get(route('travel.orders.index', ['page' => 99, 'per_page' => 10]));
        $oobResp->assertRedirect(route('travel.orders.index', ['page' => 2, 'per_page' => 10]));
    }

    /**
     * 12. Berkas Tiket & Dokumen Terkait menampilkan 7 kolom terpisah sesuai spesifikasi,
     * nama passenger di kolom tersendiri, tanggal verifikasi, nama lengkap pengunggah (bukan username),
     * dan pembungkus responsive scroll horizontal.
     */
    public function test_detail_order_ticket_table_displays_7_separated_columns_and_uploader_full_name(): void
    {
        // Buat user dengan employee ber-full_name
        $uploaderEmp = Employee::create([
            'user_id' => null,
            'full_name' => 'Rizky Pratama S.T.',
            'nik' => 'NIK-EMP-RZK',
            'email' => 'rizky.pratama@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'Male',
            'division_id' => $this->projectA->id,
            'position_id' => 1,
            'employee_status' => 'Permanent',
        ]);

        $uploaderUser = User::create([
            'employee_id' => $uploaderEmp->id,
            'username' => 'rizky.pratama.username.test',
            'email' => 'rizky.pratama@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);

        // Buat tiket ketiga yang belum diverifikasi diunggah oleh user di atas
        $fakePdf3 = UploadedFile::fake()->create('ticket_v3_pending.pdf', 150, 'application/pdf');
        $storedPath3 = $fakePdf3->store('travel/tickets', 'local');

        $ticketPending = TravelTicket::create([
            'ticket_number' => '126-GA580-V3-PENDING',
            'travel_booking_id' => $this->bookingA->id,
            'travel_booking_service_id' => $this->serviceFlight->id,
            'ticket_type' => 'flight_eticket',
            'trip_direction' => 'departure',
            'file_path' => $storedPath3,
            'file_name' => 'ticket_v3_pending.pdf',
            'uploaded_by' => $uploaderUser->id,
            'uploaded_at' => now(),
            'is_verified' => false,
        ]);

        $response = $this->actingAs($this->hrdUser)->get(route('travel.orders.show', $this->orderFlight));
        $response->assertStatus(200);

        // 1. Verifikasi ketujuh nama kolom dalam urutan wajib
        $content = $response->getContent();
        $col1 = strpos($content, 'No Tiket / Kode Booking');
        $col2 = strpos($content, 'Jenis Layanan');
        $col3 = strpos($content, 'Passenger');
        $col4 = strpos($content, 'Status Dokumen');
        $col5 = strpos($content, 'Tanggal Diverifikasi');
        $col6 = strpos($content, 'Pengunggah');
        $col7 = strpos($content, 'Aksi');

        $this->assertNotFalse($col1, 'Kolom No Tiket / Kode Booking tidak ditemukan');
        $this->assertNotFalse($col2, 'Kolom Jenis Layanan tidak ditemukan');
        $this->assertNotFalse($col3, 'Kolom Passenger tidak ditemukan');
        $this->assertNotFalse($col4, 'Kolom Status Dokumen tidak ditemukan');
        $this->assertNotFalse($col5, 'Kolom Tanggal Diverifikasi tidak ditemukan');
        $this->assertNotFalse($col6, 'Kolom Pengunggah tidak ditemukan');
        $this->assertNotFalse($col7, 'Kolom Aksi tidak ditemukan');

        // Pastikan urutan kolom sejajar dan benar (col1 < col2 < col3 < col4 < col5 < col6 < col7)
        $this->assertTrue($col1 < $col2, 'Urutan kolom 1 dan 2 salah');
        $this->assertTrue($col2 < $col3, 'Urutan kolom 2 dan 3 salah');
        $this->assertTrue($col3 < $col4, 'Urutan kolom 3 dan 4 salah');
        $this->assertTrue($col4 < $col5, 'Urutan kolom 4 dan 5 salah');
        $this->assertTrue($col5 < $col6, 'Urutan kolom 5 dan 6 salah');
        $this->assertTrue($col6 < $col7, 'Urutan kolom 6 dan 7 salah');

        // 2. Verifikasi Nama Lengkap pengunggah tampil, dan username tidak tampil
        $response->assertSee('Rizky Pratama S.T.');
        $response->assertDontSee('rizky.pratama.username.test');

        // 3. Verifikasi Status Dokumen dan Tanggal Diverifikasi (sudah verifikasi vs belum verifikasi)
        $response->assertSee('Diverifikasi');
        $response->assertSee('Menunggu Verifikasi');
        $response->assertSee('-'); // tanda strip untuk tiket yang belum diverifikasi

        // 4. Verifikasi aksi download tersedia
        $response->assertSee(route('travel.orders.tickets.download', [$this->orderFlight, $ticketPending]));

        // 5. Verifikasi wrapper horizontal scrollbar
        $response->assertSee('overflow-x: auto', false);
        $response->assertSee('min-width: 850px', false);
    }

    public function test_travel_order_register_displays_standalone_travel_purpose_column_and_segment_mapping(): void
    {
        // 1. Project Travel dengan Travel Purpose terisi (ROTA ON)
        $projectPax = TravelRequestPassenger::create([
            'travel_request_id' => $this->travelRequestA->id,
            'passenger_name' => 'M Hafizd Elison',
            'id_card_type' => 'ktp',
            'id_card_number' => '3201010101010099',
            'service_type' => 'flight',
            'travel_purpose' => 'rota_on',
            'return_travel_purpose' => null,
        ]);

        $projectSvc = TravelBookingService::create([
            'travel_booking_id' => $this->bookingA->id,
            'service_type' => 'flight',
            'trip_segment' => 'departure',
            'service_name' => 'Citilink QG-410',
            'actual_cost' => 1500000.00,
            'status' => 'booked',
        ]);
        $projectSvc->passengers()->attach($projectPax->id);

        TravelOrder::create([
            'order_number' => 'TO-202612-9001',
            'travel_booking_service_id' => $projectSvc->id,
            'travel_booking_id' => $this->bookingA->id,
            'travel_request_id' => $this->travelRequestA->id,
            'vendor_id' => $this->vendor1->id,
            'service_category' => 'flight',
            'service_type' => 'flight',
            'service_name' => 'Citilink QG-410',
            'trip_segment' => 'departure',
            'amount' => 1500000.00,
            'cost_center' => 'CC-IKN-01',
            'status' => 'draft',
        ]);

        // 2. SPD PP (departure -> VISIT ON, return -> VISIT OFF)
        $trSpdPp = TravelRequest::create([
            'request_number' => 'TR-202612-9002',
            'source_type' => 'spd',
            'project_id' => $this->projectA->id,
            'status' => 'ticket_issued',
            'request_date' => now()->toDateString(),
            'departure_date' => now()->addDays(4)->toDateString(),
            'return_date' => now()->addDays(6)->toDateString(),
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Surabaya (SUB)',
            'created_by' => $this->hrdUser->id,
        ]);

        $spdPpPax = TravelRequestPassenger::create([
            'travel_request_id' => $trSpdPp->id,
            'passenger_name' => 'Andi Wijaya',
            'id_card_type' => 'ktp',
            'id_card_number' => '3201010101010088',
            'service_type' => 'flight',
            'travel_purpose' => 'visit_on',
            'return_travel_purpose' => 'visit_off',
        ]);

        $bookingSpdPpDep = TravelBooking::create([
            'booking_number' => 'BKG-202612-9002-DEP',
            'travel_request_id' => $trSpdPp->id,
            'vendor_id' => $this->vendor1->id,
            'service_category' => 'flight',
            'booking_type' => 'departure',
            'status' => 'verified',
            'total_actual_amount' => 1800000.00,
            'confirmed_at' => now(),
            'confirmed_by' => $this->hrdUser->id,
        ]);

        $svcSpdPpDep = TravelBookingService::create([
            'travel_booking_id' => $bookingSpdPpDep->id,
            'service_type' => 'flight',
            'trip_segment' => 'departure',
            'service_name' => 'Garuda GA-310',
            'actual_cost' => 1800000.00,
            'status' => 'booked',
        ]);
        $svcSpdPpDep->passengers()->attach($spdPpPax->id);

        TravelOrder::create([
            'order_number' => 'TO-202612-9002',
            'travel_booking_service_id' => $svcSpdPpDep->id,
            'travel_booking_id' => $bookingSpdPpDep->id,
            'travel_request_id' => $trSpdPp->id,
            'vendor_id' => $this->vendor1->id,
            'service_category' => 'flight',
            'service_type' => 'flight',
            'service_name' => 'Garuda GA-310',
            'trip_segment' => 'departure',
            'amount' => 1800000.00,
            'cost_center' => 'CC-IKN-01',
            'status' => 'draft',
        ]);

        $bookingSpdPpRet = TravelBooking::create([
            'booking_number' => 'BKG-202612-9003-RET',
            'travel_request_id' => $trSpdPp->id,
            'vendor_id' => $this->vendor1->id,
            'service_category' => 'flight',
            'booking_type' => 'return',
            'status' => 'verified',
            'total_actual_amount' => 1900000.00,
            'confirmed_at' => now(),
            'confirmed_by' => $this->hrdUser->id,
        ]);

        $svcSpdPpRet = TravelBookingService::create([
            'travel_booking_id' => $bookingSpdPpRet->id,
            'service_type' => 'flight',
            'trip_segment' => 'return',
            'service_name' => 'Garuda GA-311',
            'actual_cost' => 1900000.00,
            'status' => 'booked',
        ]);
        $svcSpdPpRet->passengers()->attach($spdPpPax->id);

        TravelOrder::create([
            'order_number' => 'TO-202612-9003',
            'travel_booking_service_id' => $svcSpdPpRet->id,
            'travel_booking_id' => $bookingSpdPpRet->id,
            'travel_request_id' => $trSpdPp->id,
            'vendor_id' => $this->vendor1->id,
            'service_category' => 'flight',
            'service_type' => 'flight',
            'service_name' => 'Garuda GA-311',
            'trip_segment' => 'return',
            'amount' => 1900000.00,
            'cost_center' => 'CC-IKN-01',
            'status' => 'draft',
        ]);

        // 3. SPD One Way -> VISIT ON
        $trSpdOw = TravelRequest::create([
            'request_number' => 'TR-202612-9004',
            'source_type' => 'spd',
            'project_id' => $this->projectB->id,
            'status' => 'ticket_issued',
            'request_date' => now()->toDateString(),
            'departure_date' => now()->addDays(5)->toDateString(),
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Makassar (UPG)',
            'created_by' => $this->hrdUser->id,
        ]);

        $spdOwPax = TravelRequestPassenger::create([
            'travel_request_id' => $trSpdOw->id,
            'passenger_name' => 'Rina Kartika',
            'id_card_type' => 'ktp',
            'id_card_number' => '3201010101010077',
            'service_type' => 'flight',
            'travel_purpose' => 'visit_on',
            'return_travel_purpose' => null,
        ]);

        $bookingSpdOw = TravelBooking::create([
            'booking_number' => 'BKG-202612-9004-OW',
            'travel_request_id' => $trSpdOw->id,
            'vendor_id' => $this->vendor2->id,
            'service_category' => 'flight',
            'booking_type' => 'departure',
            'status' => 'verified',
            'total_actual_amount' => 2100000.00,
            'confirmed_at' => now(),
            'confirmed_by' => $this->hrdUser->id,
        ]);

        $svcSpdOw = TravelBookingService::create([
            'travel_booking_id' => $bookingSpdOw->id,
            'service_type' => 'flight',
            'trip_segment' => 'departure',
            'service_name' => 'Batik Air ID-6180',
            'actual_cost' => 2100000.00,
            'status' => 'booked',
        ]);
        $svcSpdOw->passengers()->attach($spdOwPax->id);

        TravelOrder::create([
            'order_number' => 'TO-202612-9004',
            'travel_booking_service_id' => $svcSpdOw->id,
            'travel_booking_id' => $bookingSpdOw->id,
            'travel_request_id' => $trSpdOw->id,
            'vendor_id' => $this->vendor2->id,
            'service_category' => 'flight',
            'service_type' => 'flight',
            'service_name' => 'Batik Air ID-6180',
            'trip_segment' => 'departure',
            'amount' => 2100000.00,
            'cost_center' => 'CC-IKN-02',
            'status' => 'draft',
        ]);

        // Hit /travel/orders
        $response = $this->actingAs($this->hrdUser)->get(route('travel.orders.index', ['per_page' => 25]));
        $response->assertStatus(200);

        $html = $response->getContent();
        $posPassenger = strpos($html, '<th>Passenger / Employee</th>');
        $posPurpose = strpos($html, '<th>Travel Purpose</th>');
        $posProject = strpos($html, '<th>Project / Cost Center</th>');

        $this->assertNotFalse($posPassenger);
        $this->assertNotFalse($posPurpose);
        $this->assertNotFalse($posProject);
        $this->assertTrue($posPassenger < $posPurpose && $posPurpose < $posProject, 'Kolom Travel Purpose harus berada di antara Passenger / Employee dan Project / Cost Center');

        // Verifikasi nilai label pada halaman
        $response->assertSee('M Hafizd Elison', false);
        $response->assertSee('ROTA ON', false);
        $response->assertSee('Andi Wijaya', false);
        $response->assertSee('VISIT ON', false);
        $response->assertSee('VISIT OFF', false);
        $response->assertSee('Rina Kartika', false);

        // Verifikasi data historis NULL dari setUp() tetap tampil '-' dan tidak berubah
        $this->assertEquals('-', $this->orderFlight->fresh()->travel_purpose_display);
        $this->assertEquals('Budi Santoso, Siti Aminah', $this->orderFlight->fresh()->passenger_names);

        // Verifikasi filter search tetap bekerja dengan kolom baru
        $filtered = $this->actingAs($this->hrdUser)->get(route('travel.orders.index', ['search' => 'TO-202612-9003']));
        $filtered->assertStatus(200);
        $filtered->assertSee('TO-202612-9003', false);
        $filtered->assertSee('VISIT OFF', false);
        $filtered->assertDontSee('TO-202612-9001', false);
    }
}
