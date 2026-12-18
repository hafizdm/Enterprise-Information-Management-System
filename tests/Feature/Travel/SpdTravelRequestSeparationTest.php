<?php

namespace Tests\Feature\Travel;

use App\Jobs\Travel\SendTravelInquiryEmailJob;
use App\Jobs\Travel\SyncApprovedSpdToTravelJob;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Project;
use App\Models\Spd;
use App\Models\Travel\TravelBooking;
use App\Models\Travel\TravelInquiry;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\TravelVendorControl;
use App\Models\Travel\Vendor;
use App\Models\Travel\VendorCategoryContact;
use App\Models\User;
use App\Services\Travel\TravelRequestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SpdTravelRequestSeparationTest extends TestCase
{
    use RefreshDatabase;

    protected User $hrdUser;
    protected User $siteUser;
    protected Project $testProject;
    protected Employee $employeeA;
    protected Employee $employeeB;
    protected Vendor $activeVendor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $division = Division::create(['name' => 'Engineering', 'code' => 'ENG', 'is_active' => true]);
        $position = Position::create(['name' => 'Engineer', 'code' => 'ENG-01', 'division_id' => $division->id, 'is_active' => true]);

        $this->testProject = Project::create([
            'name' => 'Proyek Smelter Sumbawa',
            'location' => 'Sumbawa Barat',
            'cost_center' => 'CC-SBW-01',
        ]);

        $this->employeeA = Employee::create([
            'nik' => 'EMP-001',
            'nik_ktp' => '5207010101900001',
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

        $this->employeeB = Employee::create([
            'nik' => 'EMP-002',
            'nik_ktp' => '5207010202920002',
            'full_name' => 'Bambang Pratama',
            'email' => 'bambang.pratama@rapid-infra.co.id',
            'religion' => 'Islam',
            'gender' => 'male',
            'phone_number' => '081298765432',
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

        // Setup active vendor with both Flight and Hotel category contacts
        $this->activeVendor = Vendor::create([
            'code' => 'VND-RII-01',
            'name' => 'PT Dwidaya Tour & Travel',
            'email' => 'general-sales@dwidaya.com', // Must not be used as fallback
            'phone' => '021-5551234',
            'is_active' => true,
        ]);

        VendorCategoryContact::create([
            'vendor_id' => $this->activeVendor->id,
            'service_category' => 'flight',
            'email_to' => 'flight-desk@dwidaya.com',
            'pic_name' => 'Andi Flight',
            'is_active' => true,
        ]);

        VendorCategoryContact::create([
            'vendor_id' => $this->activeVendor->id,
            'service_category' => 'hotel',
            'email_to' => 'hotel-desk@dwidaya.com',
            'pic_name' => 'Sari Hotel',
            'is_active' => true,
        ]);

        TravelVendorControl::updateOrCreate(
            ['id' => 1],
            ['active_vendor_id' => $this->activeVendor->id]
        );
    }

    /**
     * Skenario 1: SPD dengan Flight dan Hotel.
     * Hasil: Memiliki bagian Flight dan bagian Hotel terpisah.
     */
    public function test_scenario_1_spd_with_flight_and_hotel_separates_details(): void
    {
        $spd = Spd::create([
            'spd_number' => 'SPD/2026/11/001',
            'document_year' => 2026,
            'document_sequence' => 1,
            'employee_id' => $this->employeeA->id,
            'project_id' => $this->testProject->id,
            'manager_id' => $this->employeeA->id,
            'approval_document_id' => $this->employeeA->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta (CGK)',
            'destination' => 'Lombok (LOP)',
            'date_departure' => '2026-12-01',
            'date_return' => '2026-12-05',
            'total_days' => 5,
            'transportation' => 'plane',
            'preferred_airline' => 'Garuda Indonesia',
            'preferred_hotel' => 'Hotel Santika Mataram',
            'ticket_booking_plan' => 'pp',
            'purpose' => 'Site meeting',
            'status' => 'approved',
            'created_by' => $this->hrdUser->id,
        ]);

        $service = app(TravelRequestService::class);
        $tr = $service->syncFromApprovedSpd($spd);

        $this->assertNotNull($tr);
        $this->assertTrue($tr->need_flight);
        $this->assertTrue($tr->need_hotel);

        // Harus memiliki 1 passenger pesawat dan 1 guest hotel
        $this->assertCount(1, $tr->flightPassengers);
        $this->assertCount(1, $tr->hotelGuests);
        $this->assertCount(2, $tr->passengers);

        $flightPax = $tr->flightPassengers->first();
        $hotelGuest = $tr->hotelGuests->first();

        // Verifikasi detail Flight
        $this->assertEquals('Ahmad Fauzi', $flightPax->passenger_name);
        $this->assertEquals('flight', $flightPax->service_type);
        $this->assertEquals('pp', $flightPax->ticket_booking_plan);
        $this->assertEquals('Jakarta (CGK)', $flightPax->origin);
        $this->assertEquals('Lombok (LOP)', $flightPax->destination);
        $this->assertEquals('2026-12-01', $flightPax->departure_date->toDateString());
        $this->assertEquals('2026-12-05', $flightPax->return_date->toDateString());
        $this->assertEquals('Garuda Indonesia', $flightPax->preferred_airline);
        $this->assertNull($flightPax->preferred_hotel);

        // Verifikasi detail Hotel
        $this->assertEquals('Ahmad Fauzi', $hotelGuest->passenger_name);
        $this->assertEquals('hotel', $hotelGuest->service_type);
        $this->assertEquals('hotel', $hotelGuest->ticket_booking_plan);
        $this->assertNull($hotelGuest->origin);
        $this->assertEquals('Lombok (LOP)', $hotelGuest->destination);
        $this->assertEquals('2026-12-01', $hotelGuest->departure_date->toDateString());
        $this->assertEquals('2026-12-05', $hotelGuest->return_date->toDateString());
        $this->assertEquals('1', $hotelGuest->return_time_window);
        $this->assertEquals('Hotel Santika Mataram', $hotelGuest->preferred_hotel);
        $this->assertNull($hotelGuest->preferred_airline);

        // Verifikasi Accessor Travel Request
        $this->assertEquals('Lombok (LOP)', $tr->hotel_city);
        $this->assertEquals('2026-12-01', $tr->hotel_check_in->toDateString());
        $this->assertEquals('2026-12-05', $tr->hotel_check_out->toDateString());
        $this->assertEquals(1, $tr->hotel_rooms);

        // Verifikasi Tampilan Detail
        $response = $this->actingAs($this->hrdUser)->get(route('travel.requests.show', $tr));
        $response->assertOk();
        $response->assertSee('Daftar Penumpang Pesawat');
        $response->assertSee('Rincian Kebutuhan Hotel &amp; Daftar Tamu Hotel', false);
        $response->assertSee('Hotel Santika Mataram');
        $response->assertSee('Garuda Indonesia');
        $response->assertSee('5207010101900001');
    }

    /**
     * Skenario 2: SPD dengan Flight saja.
     * Hasil: Hanya menampilkan Flight, bagian Hotel tidak ditampilkan.
     */
    public function test_scenario_2_spd_with_flight_only_hides_hotel_section(): void
    {
        $spd = Spd::create([
            'spd_number' => 'SPD/2026/11/002',
            'document_year' => 2026,
            'document_sequence' => 2,
            'employee_id' => $this->employeeA->id,
            'project_id' => $this->testProject->id,
            'manager_id' => $this->employeeA->id,
            'approval_document_id' => $this->employeeA->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta (CGK)',
            'destination' => 'Surabaya (SUB)',
            'date_departure' => '2026-12-01',
            'date_return' => '2026-12-02',
            'total_days' => 2,
            'transportation' => 'plane',
            'preferred_airline' => 'Citilink',
            'preferred_hotel' => null, // Tidak butuh hotel
            'ticket_booking_plan' => 'pp',
            'purpose' => 'Day visit',
            'status' => 'approved',
            'created_by' => $this->hrdUser->id,
        ]);

        $service = app(TravelRequestService::class);
        $tr = $service->syncFromApprovedSpd($spd);

        $this->assertTrue($tr->need_flight);
        $this->assertFalse($tr->need_hotel);

        $this->assertCount(1, $tr->flightPassengers);
        $this->assertCount(0, $tr->hotelGuests);
        $this->assertNull($tr->hotel_rooms);

        $response = $this->actingAs($this->hrdUser)->get(route('travel.requests.show', $tr));
        $response->assertOk();
        $response->assertSee('Daftar Penumpang Pesawat');
        $response->assertDontSee('Rincian Kebutuhan Hotel &amp; Daftar Tamu Hotel', false);
    }

    /**
     * Skenario 3: SPD dengan Hotel saja.
     * Hasil: Hanya menampilkan Hotel, bagian Flight tidak ditampilkan.
     */
    public function test_scenario_3_spd_with_hotel_only_hides_flight_section(): void
    {
        $spd = Spd::create([
            'spd_number' => 'SPD/2026/11/003',
            'document_year' => 2026,
            'document_sequence' => 3,
            'employee_id' => $this->employeeA->id,
            'project_id' => $this->testProject->id,
            'manager_id' => $this->employeeA->id,
            'approval_document_id' => $this->employeeA->id,
            'travel_type' => 'domestic',
            'from' => 'Sumbawa',
            'destination' => 'Mataram',
            'date_departure' => '2026-12-01',
            'date_return' => '2026-12-04',
            'total_days' => 4,
            'transportation' => 'car', // Naik mobil darat, bukan pesawat
            'preferred_airline' => null,
            'preferred_hotel' => 'Hotel Golden Palace Mataram',
            'ticket_booking_plan' => 'pp',
            'purpose' => 'Koordinasi Pemprov',
            'status' => 'approved',
            'created_by' => $this->hrdUser->id,
        ]);

        $service = app(TravelRequestService::class);
        $tr = $service->syncFromApprovedSpd($spd);

        $this->assertFalse($tr->need_flight);
        $this->assertTrue($tr->need_hotel);

        $this->assertCount(0, $tr->flightPassengers);
        $this->assertCount(1, $tr->hotelGuests);
        $this->assertEquals(1, $tr->hotel_rooms);

        $response = $this->actingAs($this->hrdUser)->get(route('travel.requests.show', $tr));
        $response->assertOk();
        $response->assertDontSee('Daftar Penumpang Pesawat');
        $response->assertSee('Rincian Kebutuhan Hotel &amp; Daftar Tamu Hotel', false);
        $response->assertSee('Hotel Golden Palace Mataram');
    }

    /**
     * Skenario 4: SPD dengan beberapa peserta (Merged SPDs).
     * Hasil: Seluruh peserta terpetakan secara terpisah untuk Flight dan Hotel.
     */
    public function test_scenario_4_merged_spds_with_multiple_participants_separates_correctly(): void
    {
        $spd1 = Spd::create([
            'spd_number' => 'SPD/2026/11/010',
            'document_year' => 2026,
            'document_sequence' => 10,
            'employee_id' => $this->employeeA->id,
            'project_id' => $this->testProject->id,
            'manager_id' => $this->employeeA->id,
            'approval_document_id' => $this->employeeA->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta (CGK)',
            'destination' => 'Denpasar (DPS)',
            'date_departure' => '2026-12-10',
            'date_return' => '2026-12-14',
            'total_days' => 5,
            'transportation' => 'plane',
            'preferred_airline' => 'Garuda Indonesia',
            'preferred_hotel' => 'The Stones Hotel Legian',
            'ticket_booking_plan' => 'pp',
            'purpose' => 'Workshop Teknis',
            'status' => 'approved',
            'created_by' => $this->hrdUser->id,
        ]);

        $spd2 = Spd::create([
            'spd_number' => 'SPD/2026/11/011',
            'document_year' => 2026,
            'document_sequence' => 11,
            'employee_id' => $this->employeeB->id,
            'project_id' => $this->testProject->id,
            'manager_id' => $this->employeeB->id,
            'approval_document_id' => $this->employeeB->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta (CGK)',
            'destination' => 'Denpasar (DPS)',
            'date_departure' => '2026-12-10',
            'date_return' => '2026-12-14',
            'total_days' => 5,
            'transportation' => 'plane',
            'preferred_airline' => 'Garuda Indonesia',
            'preferred_hotel' => 'The Stones Hotel Legian',
            'ticket_booking_plan' => 'pp',
            'purpose' => 'Workshop Teknis',
            'status' => 'approved',
            'created_by' => $this->hrdUser->id,
        ]);

        $service = app(TravelRequestService::class);
        $mergedTr = $service->mergeApprovedSpds([$spd1->id, $spd2->id], $this->hrdUser->id, 'Gabungan tim workshop');

        $this->assertTrue($mergedTr->need_flight);
        $this->assertTrue($mergedTr->need_hotel);

        // Kedua peserta muncul di Flight dan Hotel
        $this->assertCount(2, $mergedTr->flightPassengers);
        $this->assertCount(2, $mergedTr->hotelGuests);
        $this->assertEquals(2, $mergedTr->hotel_rooms);

        $response = $this->actingAs($this->hrdUser)->get(route('travel.requests.show', $mergedTr));
        $response->assertOk();
        $response->assertSee('Daftar Penumpang Pesawat');
        $response->assertSee('Rincian Kebutuhan Hotel &amp; Daftar Tamu Hotel', false);
        $response->assertSee('Ahmad Fauzi');
        $response->assertSee('Bambang Pratama');
        $response->assertSee('The Stones Hotel Legian');
    }

    /**
     * Skenario 5 & 6: Peserta yang butuh Flight sekaligus Hotel muncul di kedua bagian,
     * dan data SPD asli serta relasinya tetap 100% utuh.
     */
    public function test_scenario_5_and_6_participant_in_both_sections_and_spd_data_preserved(): void
    {
        $spd = Spd::create([
            'spd_number' => 'SPD/2026/11/020',
            'document_year' => 2026,
            'document_sequence' => 20,
            'employee_id' => $this->employeeA->id,
            'project_id' => $this->testProject->id,
            'manager_id' => $this->employeeA->id,
            'approval_document_id' => $this->employeeA->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta (CGK)',
            'destination' => 'Balikpapan (BPN)',
            'date_departure' => '2026-12-05',
            'date_return' => '2026-12-08',
            'total_days' => 4,
            'transportation' => 'plane',
            'preferred_airline' => 'Batik Air',
            'preferred_hotel' => 'Novotel Balikpapan',
            'ticket_booking_plan' => 'pp',
            'note' => 'Kamar bebas asap rokok (non-smoking)',
            'purpose' => 'Site Visit',
            'status' => 'approved',
            'created_by' => $this->hrdUser->id,
        ]);

        $service = app(TravelRequestService::class);
        $tr = $service->syncFromApprovedSpd($spd);

        // Verifikasi kemunculan di kedua bagian
        $flightPax = $tr->flightPassengers->where('passenger_name', 'Ahmad Fauzi')->first();
        $hotelGuest = $tr->hotelGuests->where('passenger_name', 'Ahmad Fauzi')->first();

        $this->assertNotNull($flightPax);
        $this->assertNotNull($hotelGuest);
        $this->assertEquals($flightPax->id_card_number, $hotelGuest->id_card_number);
        $this->assertEquals('Kamar bebas asap rokok (non-smoking)', $hotelGuest->specific_needs);

        // Verifikasi keutuhan data SPD asli (Scenario 6)
        $refreshedSpd = $spd->fresh();
        $this->assertEquals('SPD/2026/11/020', $refreshedSpd->spd_number);
        $this->assertEquals('approved', $refreshedSpd->status);
        $this->assertEquals('Jakarta (CGK)', $refreshedSpd->from);
        $this->assertEquals('Balikpapan (BPN)', $refreshedSpd->destination);
        $this->assertEquals('Novotel Balikpapan', $refreshedSpd->preferred_hotel);
        $this->assertEquals('Batik Air', $refreshedSpd->preferred_airline);
        $this->assertEquals($this->employeeA->id, $refreshedSpd->employee_id);

        // Verifikasi relasi
        $this->assertEquals($tr->id, $refreshedSpd->travelRequests->first()->id);
        $this->assertEquals($spd->id, $flightPax->spd_id);
        $this->assertEquals($spd->id, $hotelGuest->spd_id);
    }

    /**
     * Additional Requirement: Category-Based Vendor Inquiry Separation untuk SPD Travel Request.
     * 1. Buat Vendor Inquiry Flight dengan suffix -FLT.
     * 2. Buat Vendor Inquiry Hotel dengan suffix -HTL.
     * 3. Kirim email terpisah menggunakan Vendor Category Contact masing-masing (tanpa fallback vendors.email).
     * 4. Jika kontak kategori tidak ada, blokir pengiriman dengan pesan error.
     */
    public function test_additional_requirement_category_vendor_inquiry_separation_for_spd(): void
    {
        Queue::fake();

        $spd = Spd::create([
            'spd_number' => 'SPD/2026/11/030',
            'document_year' => 2026,
            'document_sequence' => 30,
            'employee_id' => $this->employeeA->id,
            'project_id' => $this->testProject->id,
            'manager_id' => $this->employeeA->id,
            'approval_document_id' => $this->employeeA->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta (CGK)',
            'destination' => 'Medan (KNO)',
            'date_departure' => '2026-12-15',
            'date_return' => '2026-12-18',
            'total_days' => 4,
            'transportation' => 'plane',
            'preferred_airline' => 'Garuda Indonesia',
            'preferred_hotel' => 'JW Marriott Medan',
            'ticket_booking_plan' => 'pp',
            'purpose' => 'Meeting Klien',
            'status' => 'approved',
            'created_by' => $this->hrdUser->id,
        ]);

        $service = app(TravelRequestService::class);
        $tr = $service->syncFromApprovedSpd($spd);

        // Pastikan travel request berstatus approved untuk inquiry
        $tr->update(['status' => 'approved']);

        // 1. Verifikasi halaman create inquiry mendeteksi 2 kategori pending
        $createResp = $this->actingAs($this->hrdUser)->get(route('travel.inquiries.create', ['travel_request_id' => $tr->id]));
        $createResp->assertOk();
        $createResp->assertSee('flight-desk@dwidaya.com');
        $createResp->assertSee('hotel-desk@dwidaya.com');

        // 2. Submit pembuatan inquiry
        $payload = [
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->activeVendor->id,
            'deadline_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'notes' => 'Harap berikan penawaran resmi segera.',
        ];

        $postResp = $this->actingAs($this->hrdUser)->post(route('travel.inquiries.store'), $payload);
        $postResp->assertRedirect(route('travel.requests.show', $tr));

        // 3. Verifikasi dua inquiry dibuat dengan suffix -FLT dan -HTL
        $inquiries = TravelInquiry::where('travel_request_id', $tr->id)->get();
        $this->assertCount(2, $inquiries);

        $fltInquiry = $inquiries->first(fn ($i) => str_ends_with($i->inquiry_number, '-FLT'));
        $htlInquiry = $inquiries->first(fn ($i) => str_ends_with($i->inquiry_number, '-HTL'));

        $this->assertNotNull($fltInquiry);
        $this->assertNotNull($htlInquiry);

        // Verifikasi email dikirim ke kontak kategori masing-masing (BUKAN vendors.email)
        $this->assertEquals('flight-desk@dwidaya.com', $fltInquiry->recipient_email);
        $this->assertEquals('hotel-desk@dwidaya.com', $htlInquiry->recipient_email);
        $this->assertNotEquals('general-sales@dwidaya.com', $fltInquiry->recipient_email);
        $this->assertNotEquals('general-sales@dwidaya.com', $htlInquiry->recipient_email);

        // Verifikasi Job ter-dispatch untuk kedua inquiry
        Queue::assertPushed(SendTravelInquiryEmailJob::class, 2);

        // 4. Verifikasi validasi ketika kontak kategori tidak tersedia
        // Hapus kontak kategori Hotel
        VendorCategoryContact::where('vendor_id', $this->activeVendor->id)->where('service_category', 'hotel')->delete();

        // Buat SPD baru yang butuh hotel
        $spd2 = Spd::create([
            'spd_number' => 'SPD/2026/11/031',
            'document_year' => 2026,
            'document_sequence' => 31,
            'employee_id' => $this->employeeB->id,
            'project_id' => $this->testProject->id,
            'manager_id' => $this->employeeB->id,
            'approval_document_id' => $this->employeeB->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta (CGK)',
            'destination' => 'Medan (KNO)',
            'date_departure' => '2026-12-20',
            'date_return' => '2026-12-23',
            'total_days' => 4,
            'transportation' => 'plane',
            'preferred_airline' => 'Batik Air',
            'preferred_hotel' => 'Grand Mercure Medan',
            'ticket_booking_plan' => 'pp',
            'purpose' => 'Audit Proyek',
            'status' => 'approved',
            'created_by' => $this->hrdUser->id,
        ]);

        $tr2 = $service->syncFromApprovedSpd($spd2);
        $tr2->update(['status' => 'approved']);

        $blockedResp = $this->actingAs($this->hrdUser)->post(route('travel.inquiries.store'), [
            'travel_request_id' => $tr2->id,
            'vendor_id' => $this->activeVendor->id,
        ]);

        $blockedResp->assertSessionHasErrors('vendor_id');
        $this->assertEquals(0, TravelInquiry::where('travel_request_id', $tr2->id)->count());
    }
}
