<?php

namespace Tests\Feature\Travel;

use App\Models\Division;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Project;
use App\Models\Travel\TravelBooking;
use App\Models\Travel\TravelBookingService;
use App\Models\Travel\TravelOrder;
use App\Models\Travel\TravelOrderSequence;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\TravelRequestPassenger;
use App\Models\Travel\TravelTicket;
use App\Models\Travel\Vendor;
use App\Models\Travel\VendorQuotationPackage;
use App\Models\Travel\VendorQuotationService;
use App\Models\User;
use App\Services\Travel\TravelOrderService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TravelOrderFoundationTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Employee $employee;
    protected Project $project;
    protected Vendor $vendor;
    protected TravelRequest $travelRequest;
    protected TravelBooking $booking;
    protected TravelBookingService $flightService;
    protected TravelBookingService $hotelService;
    protected TravelOrderService $orderService;

    protected function setUp(): void
    {
        parent::setUp();

        $division = Division::create(['name' => 'Engineering', 'code' => 'ENG']);
        $position = Position::create(['name' => 'Engineer', 'division_id' => $division->id]);

        $this->user = User::create([
            'username' => 'travelorder_tester',
            'email' => 'travelorder.test@example.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);

        $this->employee = Employee::create([
            'user_id' => $this->user->id,
            'full_name' => 'Budi Santoso',
            'nik' => 'EMP-001',
            'email' => $this->user->email,
            'division_id' => $division->id,
            'position_id' => $position->id,
            'employee_status' => 'permanent',
            'gender' => 'male',
            'religion' => 'Islam',
            'birth_place' => 'Jakarta',
            'birth_date' => '1990-01-01',
            'address' => 'Jl. Sudirman No. 1',
        ]);

        $this->project = Project::create([
            'name' => 'Project Alpha',
            'location' => 'Penajam Paser Utara',
            'cost_center' => 'CC-ENG-001',
        ]);

        $this->vendor = Vendor::create([
            'name' => 'Vendor Tour & Travel Utama',
            'code' => 'VEND-001',
            'email' => 'vendor@example.com',
            'is_active' => true,
        ]);

        $this->travelRequest = TravelRequest::create([
            'request_number' => 'TR-202611-0001',
            'source_type' => 'manual',
            'project_id' => $this->project->id,
            'status' => 'booked',
            'request_date' => now()->toDateString(),
            'departure_date' => now()->addDays(2)->toDateString(),
            'return_date' => now()->addDays(4)->toDateString(),
            'origin' => 'Jakarta',
            'destination' => 'Surabaya',
            'created_by' => $this->user->id,
        ]);

        $this->booking = TravelBooking::create([
            'booking_number' => 'BKG-202611-0001-FLT',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'service_category' => 'flight',
            'status' => 'confirmed',
            'total_actual_amount' => 3500000.00,
            'confirmed_at' => now(),
            'confirmed_by' => $this->user->id,
        ]);

        $this->flightService = TravelBookingService::create([
            'travel_booking_id' => $this->booking->id,
            'service_type' => 'flight',
            'trip_segment' => 'departure',
            'service_name' => 'Garuda Indonesia GA-100',
            'service_date' => now()->addDays(2)->toDateString(),
            'actual_cost' => 1500000.00,
            'status' => 'booked',
        ]);

        $this->hotelService = TravelBookingService::create([
            'travel_booking_id' => $this->booking->id,
            'service_type' => 'hotel',
            'service_name' => 'Hotel JW Marriott Surabaya',
            'service_date' => now()->addDays(2)->toDateString(),
            'service_end_date' => now()->addDays(4)->toDateString(),
            'actual_cost' => 2000000.00,
            'status' => 'booked',
        ]);

        $this->orderService = app(TravelOrderService::class);
    }

    /**
     * Test 1: Travel Order dapat dibuat untuk satu service.
     */
    public function test_travel_order_can_be_created_for_a_service(): void
    {
        $ticket = TravelTicket::create([
            'ticket_number' => 'TCK-001',
            'travel_booking_id' => $this->booking->id,
            'travel_booking_service_id' => $this->flightService->id,
            'ticket_type' => 'flight_ticket',
            'file_path' => 'travel/tickets/flight1.pdf',
            'file_name' => 'flight1.pdf',
            'uploaded_by' => $this->user->id,
            'uploaded_at' => now(),
            'is_verified' => true,
            'verified_by' => $this->user->id,
            'verified_at' => now(),
        ]);

        $order = $this->orderService->createOrUpdateFromVerifiedTicket($this->flightService, $ticket);

        $this->assertNotNull($order);
        $this->assertEquals($this->flightService->id, $order->travel_booking_service_id);
        $this->assertEquals($this->booking->id, $order->travel_booking_id);
        $this->assertEquals($this->travelRequest->id, $order->travel_request_id);
        $this->assertEquals($this->vendor->id, $order->vendor_id);
        $this->assertEquals($ticket->id, $order->travel_ticket_id);
        $this->assertEquals('flight', $order->service_category);
        $this->assertEquals('Garuda Indonesia GA-100', $order->service_name);
        $this->assertEquals(1500000.00, (float) $order->amount);
        $this->assertEquals('CC-ENG-001', $order->cost_center);
        $this->assertEquals('draft', $order->status);
    }

    /**
     * Test 2: Nomor order mengikuti format ORD-YYYYMM-XXXX.
     */
    public function test_travel_order_number_follows_prescribed_format(): void
    {
        $order = $this->orderService->createOrUpdateFromVerifiedTicket($this->flightService);

        $currentYm = date('Ym');
        $expectedPattern = "/^ORD-{$currentYm}-\\d{4}$/";
        $this->assertMatchesRegularExpression($expectedPattern, $order->order_number);
    }

    /**
     * Test 3: Service yang sama tidak dapat menghasilkan dua Travel Order (Idempotency).
     */
    public function test_same_service_cannot_generate_two_travel_orders(): void
    {
        $order1 = $this->orderService->createOrUpdateFromVerifiedTicket($this->flightService);
        $order2 = $this->orderService->createOrUpdateFromVerifiedTicket($this->flightService);

        $this->assertEquals($order1->id, $order2->id);
        $this->assertEquals($order1->order_number, $order2->order_number);
        $this->assertEquals(1, TravelOrder::where('travel_booking_service_id', $this->flightService->id)->count());
    }

    /**
     * Test 4: Pembuatan ulang tidak mengubah nomor order saat dokumen direvisi.
     */
    public function test_recreation_does_not_change_order_number_on_revised_document(): void
    {
        $ticketA = TravelTicket::create([
            'ticket_number' => 'TCK-REV1',
            'travel_booking_id' => $this->booking->id,
            'travel_booking_service_id' => $this->flightService->id,
            'file_path' => 'travel/tickets/rev1.pdf',
            'file_name' => 'rev1.pdf',
            'uploaded_by' => $this->user->id,
            'uploaded_at' => now()->subHour(),
            'is_verified' => true,
            'verified_by' => $this->user->id,
            'verified_at' => now()->subHour(),
        ]);

        $orderA = $this->orderService->createOrUpdateFromVerifiedTicket($this->flightService, $ticketA);
        $originalNumber = $orderA->order_number;
        $this->assertEquals($ticketA->id, $orderA->travel_ticket_id);

        // Upload tiket revisi baru
        $ticketB = TravelTicket::create([
            'ticket_number' => 'TCK-REV2',
            'travel_booking_id' => $this->booking->id,
            'travel_booking_service_id' => $this->flightService->id,
            'file_path' => 'travel/tickets/rev2.pdf',
            'file_name' => 'rev2.pdf',
            'uploaded_by' => $this->user->id,
            'uploaded_at' => now(),
            'is_verified' => true,
            'verified_by' => $this->user->id,
            'verified_at' => now(),
        ]);

        $orderB = $this->orderService->createOrUpdateFromVerifiedTicket($this->flightService, $ticketB);

        $this->assertEquals($orderA->id, $orderB->id);
        $this->assertEquals($originalNumber, $orderB->order_number, 'Nomor order tidak boleh berubah saat ada revisi dokumen');
        $this->assertEquals($ticketB->id, $orderB->fresh()->travel_ticket_id, 'Pointer aktif harus mengarah ke tiket revisi terbaru');
    }

    /**
     * Test 5: Sequence bertambah dengan benar untuk order berbeda di bulan yang sama.
     */
    public function test_sequence_increments_correctly_within_same_month(): void
    {
        $order1 = $this->orderService->createOrUpdateFromVerifiedTicket($this->flightService);
        $order2 = $this->orderService->createOrUpdateFromVerifiedTicket($this->hotelService);

        $currentYm = date('Ym');
        $this->assertEquals("ORD-{$currentYm}-0001", $order1->order_number);
        $this->assertEquals("ORD-{$currentYm}-0002", $order2->order_number);
    }

    /**
     * Test 6: Sequence bulan berbeda berjalan terpisah.
     */
    public function test_sequence_operates_independently_across_different_months(): void
    {
        // Simulasi sequence bulan lalu (e.g. 202610)
        TravelOrderSequence::create([
            'year_month' => '202610',
            'next_sequence' => 45,
        ]);

        // Sequence bulan ini
        $currentYm = date('Ym');
        $order = $this->orderService->createOrUpdateFromVerifiedTicket($this->flightService);

        $this->assertEquals("ORD-{$currentYm}-0001", $order->order_number);

        // Verifikasi sequence bulan lalu tidak tersentuh
        $pastSeq = TravelOrderSequence::where('year_month', '202610')->first();
        $this->assertEquals(45, $pastSeq->next_sequence);
    }

    /**
     * Test 7: Unique constraint pada database bekerja mencegah duplikasi service_id.
     */
    public function test_unique_constraint_prevents_duplicate_service_travel_order(): void
    {
        $currentYm = date('Ym');
        TravelOrder::create([
            'order_number' => "ORD-{$currentYm}-0099",
            'travel_booking_service_id' => $this->flightService->id,
            'travel_booking_id' => $this->booking->id,
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'service_category' => 'flight',
            'service_type' => 'flight',
            'service_name' => 'Flight 99',
            'amount' => 1000000.00,
            'status' => 'draft',
        ]);

        $this->expectException(QueryException::class);

        // Percobaan create manual kedua dengan service_id yang sama harus di-reject oleh unique constraint MySQL/SQLite
        TravelOrder::create([
            'order_number' => "ORD-{$currentYm}-0100",
            'travel_booking_service_id' => $this->flightService->id,
            'travel_booking_id' => $this->booking->id,
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'service_category' => 'flight',
            'service_type' => 'flight',
            'service_name' => 'Flight 100',
            'amount' => 1200000.00,
            'status' => 'draft',
        ]);
    }

    /**
     * Test 8: Relasi Travel Order dengan booking dan service benar.
     */
    public function test_travel_order_relationships_with_booking_and_service(): void
    {
        $order = $this->orderService->createOrUpdateFromVerifiedTicket($this->flightService);

        $this->assertInstanceOf(TravelBookingService::class, $order->bookingService);
        $this->assertEquals($this->flightService->id, $order->bookingService->id);

        $this->assertInstanceOf(TravelBooking::class, $order->booking);
        $this->assertEquals($this->booking->id, $order->booking->id);

        $this->assertInstanceOf(TravelRequest::class, $order->travelRequest);
        $this->assertEquals($this->travelRequest->id, $order->travelRequest->id);

        $this->assertInstanceOf(Vendor::class, $order->vendor);
        $this->assertEquals($this->vendor->id, $order->vendor->id);

        // Inverse relation from TravelBookingService
        $this->assertInstanceOf(TravelOrder::class, $this->flightService->fresh()->travelOrder);
        $this->assertEquals($order->id, $this->flightService->fresh()->travelOrder->id);

        // Relation from TravelBooking
        $this->assertTrue($this->booking->fresh()->travelOrders->contains($order));

        // Relation from TravelRequest
        $this->assertTrue($this->travelRequest->fresh()->travelOrders->contains($order));
    }

    /**
     * Test 9: Relasi dokumen mendukung beberapa dokumen dalam satu service.
     */
    public function test_order_supports_multiple_ticket_documents_for_same_service(): void
    {
        $passenger1 = TravelRequestPassenger::create([
            'travel_request_id' => $this->travelRequest->id,
            'passenger_name' => 'Budi Santoso',
            'id_card_type' => 'ktp',
            'id_card_number' => '1234567890123456',
        ]);

        $passenger2 = TravelRequestPassenger::create([
            'travel_request_id' => $this->travelRequest->id,
            'passenger_name' => 'Siti Aminah',
            'id_card_type' => 'ktp',
            'id_card_number' => '6543210987654321',
        ]);

        $ticket1 = TravelTicket::create([
            'ticket_number' => 'TCK-PASS-1',
            'travel_booking_id' => $this->booking->id,
            'travel_booking_service_id' => $this->flightService->id,
            'travel_request_passenger_id' => $passenger1->id,
            'file_path' => 'travel/tickets/pass1.pdf',
            'file_name' => 'pass1.pdf',
            'uploaded_by' => $this->user->id,
            'uploaded_at' => now(),
            'is_verified' => true,
            'verified_by' => $this->user->id,
            'verified_at' => now(),
        ]);

        $ticket2 = TravelTicket::create([
            'ticket_number' => 'TCK-PASS-2',
            'travel_booking_id' => $this->booking->id,
            'travel_booking_service_id' => $this->flightService->id,
            'travel_request_passenger_id' => $passenger2->id,
            'file_path' => 'travel/tickets/pass2.pdf',
            'file_name' => 'pass2.pdf',
            'uploaded_by' => $this->user->id,
            'uploaded_at' => now(),
            'is_verified' => true,
            'verified_by' => $this->user->id,
            'verified_at' => now(),
        ]);

        $order = $this->orderService->createOrUpdateFromVerifiedTicket($this->flightService, $ticket2);

        // Verifikasi bahwa order dapat mengakses kedua tiket melalui relasi tickets()
        $this->assertEquals(2, $order->tickets()->count());
        $this->assertTrue($order->tickets->contains($ticket1));
        $this->assertTrue($order->tickets->contains($ticket2));
        $this->assertEquals(2, $order->verifiedTickets()->count());
    }

    /**
     * Test 10: Layanan bersama (shared service / hotel) tidak menggandakan biaya.
     */
    public function test_shared_service_does_not_duplicate_amount_in_travel_order(): void
    {
        $passenger1 = TravelRequestPassenger::create([
            'travel_request_id' => $this->travelRequest->id,
            'passenger_name' => 'Budi Santoso',
            'id_card_type' => 'ktp',
            'id_card_number' => '1234567890123456',
        ]);

        $passenger2 = TravelRequestPassenger::create([
            'travel_request_id' => $this->travelRequest->id,
            'passenger_name' => 'Siti Aminah',
            'id_card_type' => 'ktp',
            'id_card_number' => '6543210987654321',
        ]);

        // Layanan kamar hotel bersama untuk 2 orang penumpang (actual_cost = Rp 2.000.000 untuk 1 kamar)
        $this->hotelService->passengers()->attach([$passenger1->id, $passenger2->id]);

        $voucher = TravelTicket::create([
            'ticket_number' => 'VOUCH-HTL-001',
            'travel_booking_id' => $this->booking->id,
            'travel_booking_service_id' => $this->hotelService->id,
            'ticket_type' => 'hotel_voucher',
            'file_path' => 'travel/tickets/hotel.pdf',
            'file_name' => 'hotel.pdf',
            'uploaded_by' => $this->user->id,
            'uploaded_at' => now(),
            'is_verified' => true,
            'verified_by' => $this->user->id,
            'verified_at' => now(),
        ]);

        $order = $this->orderService->createOrUpdateFromVerifiedTicket($this->hotelService, $voucher);

        // 1 hotel service untuk 2 penumpang menghasilkan tepat 1 Travel Order
        $this->assertEquals(1, TravelOrder::where('travel_booking_service_id', $this->hotelService->id)->count());
        // Biaya Travel Order sama dengan actual_cost kamar hotel (tidak digandakan per orang)
        $this->assertEquals(2000000.00, (float) $order->amount);
        $this->assertEquals(2, $order->bookingService->passengers()->count());
    }
}
