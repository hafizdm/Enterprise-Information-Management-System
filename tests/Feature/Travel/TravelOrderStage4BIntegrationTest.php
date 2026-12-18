<?php

namespace Tests\Feature\Travel;

use App\Models\Division;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Project;
use App\Models\Travel\TravelBooking;
use App\Models\Travel\TravelBookingService;
use App\Models\Travel\TravelInquiry;
use App\Models\Travel\TravelOrder;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\TravelRequestPassenger;
use App\Models\Travel\TravelTicket;
use App\Models\Travel\Vendor;
use App\Models\Travel\VendorQuotationPackage;
use App\Models\Travel\VendorQuotationService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TravelOrderStage4BIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected User $hrdUser;
    protected User $unauthorizedUser;
    protected Employee $employee;
    protected Project $project;
    protected Vendor $vendor;
    protected TravelRequest $travelRequest;
    protected TravelBooking $flightBooking;
    protected TravelBookingService $departureFlight;
    protected TravelBookingService $returnFlight;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        Role::firstOrCreate(['name' => 'HRD']);
        Role::firstOrCreate(['name' => 'Employee']);

        $division = Division::create(['name' => 'HR & GA', 'code' => 'HRGA']);
        $position = Position::create(['name' => 'Staff HR', 'division_id' => $division->id]);

        $this->hrdUser = User::create([
            'username' => 'hrd_tester',
            'email' => 'hrd@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->hrdUser->assignRole('HRD');

        $this->unauthorizedUser = User::create([
            'username' => 'staff_biasa',
            'email' => 'staff@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->unauthorizedUser->assignRole('Employee');

        $this->employee = Employee::create([
            'user_id' => $this->hrdUser->id,
            'full_name' => 'MIA HRD Admin',
            'nik' => 'EMP-HR-001',
            'email' => $this->hrdUser->email,
            'division_id' => $division->id,
            'position_id' => $position->id,
            'employee_status' => 'permanent',
            'gender' => 'female',
            'religion' => 'Islam',
            'birth_place' => 'Jakarta',
            'birth_date' => '1992-05-10',
            'address' => 'Jl. TB Simatupang Jakarta',
        ]);

        $this->project = Project::create([
            'name' => 'Proyek IKN Jembatan Pulau Balang',
            'location' => 'Penajam Paser Utara',
            'cost_center' => 'CC-IKN-BRG-01',
        ]);

        $this->vendor = Vendor::create([
            'code' => 'VEND-ANTAVAYA',
            'name' => 'PT Antavaya Tour & Travel',
            'email' => 'sales@antavaya.co.id',
            'is_active' => true,
        ]);

        $this->travelRequest = TravelRequest::create([
            'request_number' => 'TR-202611-0088',
            'source_type' => 'manual',
            'project_id' => $this->project->id,
            'status' => 'booked',
            'request_date' => now()->toDateString(),
            'departure_date' => now()->addDays(3)->toDateString(),
            'return_date' => now()->addDays(6)->toDateString(),
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Balikpapan (BPN)',
            'created_by' => $this->hrdUser->id,
        ]);

        $this->flightBooking = TravelBooking::create([
            'booking_number' => 'BKG-202611-0088-FLT',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'service_category' => 'flight',
            'status' => 'confirmed',
            'total_actual_amount' => 4500000.00,
            'confirmed_at' => now(),
            'confirmed_by' => $this->hrdUser->id,
        ]);

        $this->departureFlight = TravelBookingService::create([
            'travel_booking_id' => $this->flightBooking->id,
            'service_type' => 'flight',
            'trip_segment' => 'departure',
            'service_name' => 'Garuda GA-580 CGK-BPN',
            'flight_number' => 'GA-580',
            'service_date' => now()->addDays(3)->toDateString(),
            'actual_cost' => 2500000.00,
            'status' => 'booked',
        ]);

        $this->returnFlight = TravelBookingService::create([
            'travel_booking_id' => $this->flightBooking->id,
            'service_type' => 'flight',
            'trip_segment' => 'return',
            'service_name' => 'Garuda GA-581 BPN-CGK',
            'flight_number' => 'GA-581',
            'service_date' => now()->addDays(6)->toDateString(),
            'actual_cost' => 2000000.00,
            'status' => 'booked',
        ]);
    }

    /**
     * 1. Upload dokumen tidak membuat Travel Order dan tidak mengubah service menjadi ticketed.
     */
    public function test_upload_ticket_does_not_create_travel_order_and_leaves_service_as_booked(): void
    {
        $fakeFile = UploadedFile::fake()->create('ticket_departure.pdf', 300, 'application/pdf');

        $response = $this->actingAs($this->hrdUser)->post(
            route('travel.bookings.tickets.store', $this->flightBooking),
            [
                'ticket_number' => '126-GA580-01',
                'ticket_type' => 'flight_eticket',
                'trip_direction' => 'departure',
                'travel_booking_service_id' => $this->departureFlight->id,
                'ticket_file' => $fakeFile,
            ]
        );

        $response->assertStatus(302);
        $this->departureFlight->refresh();

        // Service tetap booked
        $this->assertEquals('booked', $this->departureFlight->status);
        // Travel order belum boleh dibuat
        $this->assertEquals(0, TravelOrder::where('travel_booking_service_id', $this->departureFlight->id)->count());
        // Booking belum verified
        $this->assertEquals('confirmed', $this->flightBooking->fresh()->status);
        // Travel request tetap booked
        $this->assertEquals('booked', $this->travelRequest->fresh()->status);
    }

    /**
     * 2. Pemilihan service wajib jika booking memiliki beberapa service aktif.
     */
    public function test_service_selection_is_required_when_booking_has_multiple_active_services(): void
    {
        $fakeFile = UploadedFile::fake()->create('ticket.pdf', 300, 'application/pdf');

        // Request tanpa travel_booking_service_id padahal ada 2 service aktif
        $response = $this->actingAs($this->hrdUser)->post(
            route('travel.bookings.tickets.store', $this->flightBooking),
            [
                'ticket_number' => '126-GA580-02',
                'ticket_type' => 'flight_eticket',
                'ticket_file' => $fakeFile,
            ]
        );

        $response->assertSessionHasErrors(['travel_booking_service_id']);
    }

    /**
     * 3. Auto-mapping ketika hanya ada satu service aktif.
     */
    public function test_auto_mapping_service_when_only_one_active_service_exists(): void
    {
        // Buat booking hotel yang hanya punya 1 service
        $hotelBooking = TravelBooking::create([
            'booking_number' => 'BKG-202611-0088-HTL',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'service_category' => 'hotel',
            'status' => 'confirmed',
            'total_actual_amount' => 1200000.00,
            'confirmed_at' => now(),
            'confirmed_by' => $this->hrdUser->id,
        ]);

        $hotelService = TravelBookingService::create([
            'travel_booking_id' => $hotelBooking->id,
            'service_type' => 'hotel',
            'service_name' => 'Grand Jatra Hotel Balikpapan',
            'service_date' => now()->addDays(3)->toDateString(),
            'service_end_date' => now()->addDays(6)->toDateString(),
            'actual_cost' => 1200000.00,
            'status' => 'booked',
        ]);

        $fakeFile = UploadedFile::fake()->create('hotel_voucher.pdf', 250, 'application/pdf');

        // Kirim tanpa memilih service_id
        $response = $this->actingAs($this->hrdUser)->post(
            route('travel.bookings.tickets.store', $hotelBooking),
            [
                'ticket_number' => 'VOUCH-JATRA-01',
                'ticket_type' => 'hotel_voucher',
                'ticket_file' => $fakeFile,
            ]
        );

        $response->assertStatus(302);
        $ticket = TravelTicket::where('ticket_number', 'VOUCH-JATRA-01')->first();
        $this->assertNotNull($ticket);
        $this->assertEquals($hotelService->id, $ticket->travel_booking_service_id, 'Otomatis memetakan ke satu-satunya service aktif');
    }

    /**
     * 4. Dokumen tidak boleh dipetakan ke service milik booking lain.
     */
    public function test_ticket_cannot_be_mapped_to_a_service_from_another_booking(): void
    {
        // Buat booking lain
        $otherBooking = TravelBooking::create([
            'booking_number' => 'BKG-202611-0099-OTH',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'service_category' => 'other',
            'status' => 'confirmed',
            'total_actual_amount' => 500000.00,
            'confirmed_at' => now(),
            'confirmed_by' => $this->hrdUser->id,
        ]);

        $otherService = TravelBookingService::create([
            'travel_booking_id' => $otherBooking->id,
            'service_type' => 'other',
            'service_name' => 'Airport Lounge',
            'actual_cost' => 500000.00,
            'status' => 'booked',
        ]);

        $fakeFile = UploadedFile::fake()->create('ticket.pdf', 200, 'application/pdf');

        // Coba upload di flightBooking tetapi menunjuk service milik otherBooking
        $response = $this->actingAs($this->hrdUser)->post(
            route('travel.bookings.tickets.store', $this->flightBooking),
            [
                'ticket_number' => '126-CROSS-01',
                'ticket_type' => 'flight_eticket',
                'travel_booking_service_id' => $otherService->id,
                'ticket_file' => $fakeFile,
            ]
        );

        $response->assertSessionHasErrors(['travel_booking_service_id']);
    }

    /**
     * 5. Dokumen untuk service cancelled ditolak.
     */
    public function test_ticket_for_cancelled_service_is_rejected(): void
    {
        $this->returnFlight->update(['status' => 'cancelled']);

        $fakeFile = UploadedFile::fake()->create('ticket.pdf', 200, 'application/pdf');

        $response = $this->actingAs($this->hrdUser)->post(
            route('travel.bookings.tickets.store', $this->flightBooking),
            [
                'ticket_number' => '126-CANCELLED-01',
                'ticket_type' => 'flight_eticket',
                'travel_booking_service_id' => $this->returnFlight->id,
                'ticket_file' => $fakeFile,
            ]
        );

        $response->assertRedirect(route('travel.bookings.show', $this->flightBooking));
        $response->assertSessionHas('error');
    }

    /**
     * 6. Verifikasi dokumen membuat Travel Order dan mengubah service menjadi ticketed.
     */
    public function test_verify_ticket_triggers_travel_order_and_updates_service_status(): void
    {
        $ticket = TravelTicket::create([
            'ticket_number' => '126-DEP-001',
            'travel_booking_id' => $this->flightBooking->id,
            'travel_booking_service_id' => $this->departureFlight->id,
            'ticket_type' => 'flight_eticket',
            'file_path' => 'travel/tickets/dep.pdf',
            'file_name' => 'dep.pdf',
            'uploaded_by' => $this->hrdUser->id,
            'uploaded_at' => now(),
            'is_verified' => false,
        ]);

        $response = $this->actingAs($this->hrdUser)->post(route('travel.tickets.verify', $ticket));
        $response->assertStatus(302);

        $ticket->refresh();
        $this->assertTrue($ticket->is_verified);
        $this->assertNotNull($ticket->verified_at);
        $this->assertEquals($this->hrdUser->id, $ticket->verified_by);

        $this->departureFlight->refresh();
        $this->assertEquals('ticketed', $this->departureFlight->status);

        // Travel order terbit dengan format ORD-YYYYMM-XXXX
        $order = TravelOrder::where('travel_booking_service_id', $this->departureFlight->id)->first();
        $this->assertNotNull($order);
        $this->assertEquals($ticket->id, $order->travel_ticket_id);
        $this->assertEquals('draft', $order->status);

        // Karena baru 1 dari 2 service yang verified, booking menjadi partially_issued
        $this->assertEquals('partially_issued', $this->flightBooking->fresh()->status);
        // Travel request tetap booked
        $this->assertEquals('booked', $this->travelRequest->fresh()->status);
    }

    /**
     * 7. Verifikasi ulang tidak membuat nomor Travel Order baru dan tidak mengubah verified_at.
     */
    public function test_reverification_does_not_change_order_number_or_verified_at(): void
    {
        $pastTime = now()->subHours(2);
        $ticket = TravelTicket::create([
            'ticket_number' => '126-DEP-SAME',
            'travel_booking_id' => $this->flightBooking->id,
            'travel_booking_service_id' => $this->departureFlight->id,
            'ticket_type' => 'flight_eticket',
            'file_path' => 'travel/tickets/dep.pdf',
            'file_name' => 'dep.pdf',
            'uploaded_by' => $this->hrdUser->id,
            'uploaded_at' => $pastTime,
            'is_verified' => true,
            'verified_by' => $this->hrdUser->id,
            'verified_at' => $pastTime,
        ]);

        // Initial Travel Order
        $order = app(\App\Services\Travel\TravelOrderService::class)->createOrUpdateFromVerifiedTicket($this->departureFlight, $ticket);
        $initialOrderNumber = $order->order_number;

        // Lakukan POST verify ulang
        $this->actingAs($this->hrdUser)->post(route('travel.tickets.verify', $ticket));

        $ticket->refresh();
        $order->refresh();

        // verified_at tidak berubah mundur/maju
        $this->assertEquals($pastTime->toDateTimeString(), $ticket->verified_at->toDateTimeString());
        // nomor order permanen
        $this->assertEquals($initialOrderNumber, $order->order_number);
        // Jumlah order tetap 1
        $this->assertEquals(1, TravelOrder::where('travel_booking_service_id', $this->departureFlight->id)->count());
    }

    /**
     * 8. issueTicket() tidak dapat melewati verifikasi dokumen tanpa berkas.
     */
    public function test_issue_ticket_fails_if_active_service_is_missing_document(): void
    {
        // Hanya departure yang ada tiket, returnFlight belum ada tiket
        TravelTicket::create([
            'ticket_number' => '126-DEP-ONLY',
            'travel_booking_id' => $this->flightBooking->id,
            'travel_booking_service_id' => $this->departureFlight->id,
            'ticket_type' => 'flight_eticket',
            'file_path' => 'travel/tickets/dep.pdf',
            'file_name' => 'dep.pdf',
            'uploaded_by' => $this->hrdUser->id,
            'uploaded_at' => now(),
            'is_verified' => false,
        ]);

        $response = $this->actingAs($this->hrdUser)->post(route('travel.bookings.issue-ticket', $this->flightBooking));

        $response->assertRedirect(route('travel.bookings.show', $this->flightBooking));
        $response->assertSessionHas('error');
        $this->assertStringContainsString('belum memiliki berkas tiket/voucher', session('error'));

        // Booking tidak bertransisi
        $this->assertNotEquals('verified', $this->flightBooking->fresh()->status);
    }

    /**
     * 9. issueTicket() berhasil jika seluruh berkas ada, melakukan bulk verification dan terbitkan seluruh Travel Order.
     */
    public function test_issue_ticket_succeeds_when_all_services_have_documents(): void
    {
        $ticketDep = TravelTicket::create([
            'ticket_number' => '126-DEP-ALL',
            'travel_booking_id' => $this->flightBooking->id,
            'travel_booking_service_id' => $this->departureFlight->id,
            'ticket_type' => 'flight_eticket',
            'file_path' => 'travel/tickets/dep.pdf',
            'file_name' => 'dep.pdf',
            'uploaded_by' => $this->hrdUser->id,
            'uploaded_at' => now(),
            'is_verified' => false,
        ]);

        $ticketRet = TravelTicket::create([
            'ticket_number' => '126-RET-ALL',
            'travel_booking_id' => $this->flightBooking->id,
            'travel_booking_service_id' => $this->returnFlight->id,
            'ticket_type' => 'flight_eticket',
            'file_path' => 'travel/tickets/ret.pdf',
            'file_name' => 'ret.pdf',
            'uploaded_by' => $this->hrdUser->id,
            'uploaded_at' => now(),
            'is_verified' => false,
        ]);

        $response = $this->actingAs($this->hrdUser)->post(route('travel.bookings.issue-ticket', $this->flightBooking));
        $response->assertRedirect(route('travel.bookings.show', $this->flightBooking));
        $response->assertSessionHas('success');

        // Tiket terverifikasi massal
        $this->assertTrue($ticketDep->fresh()->is_verified);
        $this->assertTrue($ticketRet->fresh()->is_verified);

        // Kedua service menjadi ticketed
        $this->assertEquals('ticketed', $this->departureFlight->fresh()->status);
        $this->assertEquals('ticketed', $this->returnFlight->fresh()->status);

        // Kedua service memiliki Travel Order
        $this->assertEquals(1, TravelOrder::where('travel_booking_service_id', $this->departureFlight->id)->count());
        $this->assertEquals(1, TravelOrder::where('travel_booking_service_id', $this->returnFlight->id)->count());

        // Status booking menjadi verified
        $this->assertEquals('verified', $this->flightBooking->fresh()->status);
        // Karena ini satu-satunya booking kategori, Travel Request bertransisi menjadi ticket_issued
        $this->assertEquals('ticket_issued', $this->travelRequest->fresh()->status);
    }

    /**
     * 10. Agregasi multi-kategori: Travel Request tidak menjadi ticket_issued sebelum seluruh kategori verified.
     */
    public function test_travel_request_remains_booked_if_another_category_booking_is_not_verified(): void
    {
        // Buat booking kedua untuk Hotel
        $hotelBooking = TravelBooking::create([
            'booking_number' => 'BKG-202611-0088-HTL',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'service_category' => 'hotel',
            'status' => 'confirmed',
            'total_actual_amount' => 1200000.00,
            'confirmed_at' => now(),
            'confirmed_by' => $this->hrdUser->id,
        ]);

        $hotelService = TravelBookingService::create([
            'travel_booking_id' => $hotelBooking->id,
            'service_type' => 'hotel',
            'service_name' => 'Grand Jatra Hotel Balikpapan',
            'actual_cost' => 1200000.00,
            'status' => 'booked',
        ]);

        // Verifikasi seluruh flightBooking
        $t1 = TravelTicket::create([
            'ticket_number' => 'T1',
            'travel_booking_id' => $this->flightBooking->id,
            'travel_booking_service_id' => $this->departureFlight->id,
            'file_path' => 'p.pdf',
            'file_name' => 'p.pdf',
            'uploaded_by' => $this->hrdUser->id,
            'uploaded_at' => now(),
            'is_verified' => false,
        ]);
        $t2 = TravelTicket::create([
            'ticket_number' => 'T2',
            'travel_booking_id' => $this->flightBooking->id,
            'travel_booking_service_id' => $this->returnFlight->id,
            'file_path' => 'p.pdf',
            'file_name' => 'p.pdf',
            'uploaded_by' => $this->hrdUser->id,
            'uploaded_at' => now(),
            'is_verified' => false,
        ]);

        $this->actingAs($this->hrdUser)->post(route('travel.bookings.issue-ticket', $this->flightBooking));
        $this->assertEquals('verified', $this->flightBooking->fresh()->status);

        // KARENA hotelBooking masih confirmed, Travel Request WAJIB TETAP booked
        $this->assertEquals('booked', $this->travelRequest->fresh()->status);

        // Sekarang unggah dan verifikasi hotelBooking
        $tHotel = TravelTicket::create([
            'ticket_number' => 'TH',
            'travel_booking_id' => $hotelBooking->id,
            'travel_booking_service_id' => $hotelService->id,
            'file_path' => 'h.pdf',
            'file_name' => 'h.pdf',
            'uploaded_by' => $this->hrdUser->id,
            'uploaded_at' => now(),
            'is_verified' => false,
        ]);

        $this->actingAs($this->hrdUser)->post(route('travel.bookings.issue-ticket', $hotelBooking));
        $this->assertEquals('verified', $hotelBooking->fresh()->status);

        // SEKARANG seluruh category booking aktif sudah verified -> Travel Request menjadi ticket_issued
        $this->assertEquals('ticket_issued', $this->travelRequest->fresh()->status);
    }

    /**
     * 11. Service dan Booking yang dibatalkan dikecualikan dari denominator agregasi status.
     */
    public function test_cancelled_services_and_bookings_are_excluded_from_aggregation(): void
    {
        // Buat service ketiga di flightBooking tapi status cancelled
        $cancelledFlight = TravelBookingService::create([
            'travel_booking_id' => $this->flightBooking->id,
            'service_type' => 'flight',
            'service_name' => 'Extra flight',
            'actual_cost' => 1000000.00,
            'status' => 'cancelled',
        ]);

        // Verifikasi 2 service aktif (departure & return)
        $t1 = TravelTicket::create([
            'ticket_number' => 'T1',
            'travel_booking_id' => $this->flightBooking->id,
            'travel_booking_service_id' => $this->departureFlight->id,
            'file_path' => 'p.pdf',
            'file_name' => 'p.pdf',
            'uploaded_by' => $this->hrdUser->id,
            'uploaded_at' => now(),
            'is_verified' => true,
            'verified_by' => $this->hrdUser->id,
            'verified_at' => now(),
        ]);
        $t2 = TravelTicket::create([
            'ticket_number' => 'T2',
            'travel_booking_id' => $this->flightBooking->id,
            'travel_booking_service_id' => $this->returnFlight->id,
            'file_path' => 'p.pdf',
            'file_name' => 'p.pdf',
            'uploaded_by' => $this->hrdUser->id,
            'uploaded_at' => now(),
            'is_verified' => true,
            'verified_by' => $this->hrdUser->id,
            'verified_at' => now(),
        ]);

        $this->departureFlight->update(['status' => 'ticketed']);
        $this->returnFlight->update(['status' => 'ticketed']);

        $orderService = app(\App\Services\Travel\TravelOrderService::class);
        $orderService->createOrUpdateFromVerifiedTicket($this->departureFlight, $t1);
        $orderService->createOrUpdateFromVerifiedTicket($this->returnFlight, $t2);

        $this->flightBooking->evaluateStatusAggregation();

        // Booking menjadi verified meskipun ada 1 service cancelled
        $this->assertEquals('verified', $this->flightBooking->status);
        $this->assertEquals('ticket_issued', $this->travelRequest->fresh()->status);
    }
}
