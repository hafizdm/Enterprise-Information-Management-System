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
use App\Models\Travel\TravelRfp;
use App\Models\Travel\TravelRfpOrder;
use App\Models\Travel\Vendor;
use App\Models\Travel\VendorCreditLimit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TravelOrderRouteDisplayTest extends TestCase
{
    use RefreshDatabase;

    protected User $gaHoUser;
    protected User $financeUser;
    protected Project $project;
    protected Vendor $vendor;
    protected TravelRequest $travelRequest;
    protected TravelRequestPassenger $passengerJacobus;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $division = Division::create(['name' => 'HR & GA', 'code' => 'HRGA', 'is_active' => true]);
        $position = Position::create(['name' => 'Staff GA HO', 'code' => 'GA-01', 'division_id' => $division->id, 'is_active' => true]);

        $this->gaHoUser = User::create([
            'username' => 'gaho.tester',
            'email' => 'gaho@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->gaHoUser->assignRole('GA HO');

        $this->financeUser = User::create([
            'username' => 'finance.tester',
            'email' => 'finance@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->financeUser->assignRole('Finance');

        $this->project = Project::create([
            'name' => 'Proyek Aceh Toll',
            'location' => 'Banda Aceh',
            'cost_center' => 'CC-ACH-01',
        ]);

        $this->vendor = Vendor::create([
            'name' => 'PT Antavaya Corporate Travel',
            'code' => 'VND-ANTAVAYA',
            'email' => 'booking@antavaya.com',
            'phone_number' => '021-12345678',
            'is_active' => true,
        ]);

        VendorCreditLimit::create([
            'vendor_id' => $this->vendor->id,
            'credit_limit' => 50000000.00,
            'effective_date' => Carbon::today()->subMonths(1)->toDateString(),
            'updated_by' => $this->financeUser->id,
        ]);

        $this->travelRequest = TravelRequest::create([
            'request_number' => 'TR-202611-0008',
            'request_date' => '2026-11-20',
            'source_type' => 'project',
            'project_id' => $this->project->id,
            'origin' => 'Jakarta',
            'destination' => 'Aceh',
            'departure_date' => '2026-11-24',
            'return_date' => '2026-11-26',
            'ticket_booking_plan' => 'pp',
            'status' => 'booked',
            'created_by' => $this->gaHoUser->id,
        ]);

        $this->passengerJacobus = TravelRequestPassenger::create([
            'travel_request_id' => $this->travelRequest->id,
            'passenger_name' => 'Jacobus Krisnawan',
            'id_card_type' => 'ktp',
            'id_card_number' => '324455423533',
            'gender' => 'male',
            'origin' => 'Jakarta',
            'destination' => 'Aceh',
            'departure_date' => '2026-11-24',
            'return_date' => '2026-11-26',
            'ticket_booking_plan' => 'pp',
        ]);
    }

    /**
     * 1. Flight departure produces Jakarta → Aceh.
     */
    public function test_flight_departure_produces_correct_origin_to_destination(): void
    {
        $booking = TravelBooking::create([
            'booking_number' => 'BKG-DEP-001',
            'service_category' => 'flight',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'status' => 'verified',
            'confirmed_by' => $this->gaHoUser->id,
            'total_actual_amount' => 2000000.00,
        ]);

        $service = TravelBookingService::create([
            'travel_booking_id' => $booking->id,
            'service_type' => 'flight',
            'trip_segment' => 'departure',
            'service_name' => 'BATIK',
            'service_date' => '2026-11-24',
            'actual_cost' => 2000000.00,
            'status' => 'ticketed',
        ]);
        $service->passengers()->attach($this->passengerJacobus->id);

        $order = TravelOrder::create([
            'order_number' => 'ORD-202611-0009',
            'travel_booking_service_id' => $service->id,
            'travel_booking_id' => $booking->id,
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'service_category' => 'flight',
            'service_type' => 'flight',
            'service_name' => 'BATIK',
            'trip_segment' => 'departure',
            'amount' => 2000000.00,
            'status' => 'draft',
        ]);

        $this->assertEquals('Jakarta → Aceh', $order->route_display);
    }

    /**
     * 2. Flight return produces Aceh → Jakarta (reversed).
     */
    public function test_flight_return_produces_reversed_destination_to_origin(): void
    {
        $booking = TravelBooking::create([
            'booking_number' => 'BKG-RET-001',
            'service_category' => 'flight',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'status' => 'verified',
            'confirmed_by' => $this->gaHoUser->id,
            'total_actual_amount' => 2100000.00,
        ]);

        $service = TravelBookingService::create([
            'travel_booking_id' => $booking->id,
            'service_type' => 'flight',
            'trip_segment' => 'return',
            'service_name' => 'Garuda',
            'service_date' => '2026-11-26',
            'actual_cost' => 2100000.00,
            'status' => 'ticketed',
        ]);
        $service->passengers()->attach($this->passengerJacobus->id);

        $order = TravelOrder::create([
            'order_number' => 'ORD-202611-0010',
            'travel_booking_service_id' => $service->id,
            'travel_booking_id' => $booking->id,
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'service_category' => 'flight',
            'service_type' => 'flight',
            'service_name' => 'Garuda',
            'trip_segment' => 'return',
            'amount' => 2100000.00,
            'status' => 'draft',
        ]);

        $this->assertEquals('Aceh → Jakarta', $order->route_display);
    }

    /**
     * 3. Flight one-way retains normal direction.
     */
    public function test_flight_one_way_retains_normal_direction(): void
    {
        $oneWayPax = TravelRequestPassenger::create([
            'travel_request_id' => $this->travelRequest->id,
            'passenger_name' => 'One Way Pax',
            'origin' => 'Surabaya',
            'destination' => 'Denpasar',
            'departure_date' => '2026-12-01',
            'ticket_booking_plan' => 'one_way',
        ]);

        $booking = TravelBooking::create([
            'booking_number' => 'BKG-OW-001',
            'service_category' => 'flight',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'status' => 'verified',
            'confirmed_by' => $this->gaHoUser->id,
            'total_actual_amount' => 1200000.00,
        ]);

        $service = TravelBookingService::create([
            'travel_booking_id' => $booking->id,
            'service_type' => 'flight',
            'trip_segment' => 'departure',
            'service_name' => 'Super Air Jet',
            'actual_cost' => 1200000.00,
            'status' => 'ticketed',
        ]);
        $service->passengers()->attach($oneWayPax->id);

        $order = TravelOrder::create([
            'order_number' => 'ORD-OW-001',
            'travel_booking_service_id' => $service->id,
            'travel_booking_id' => $booking->id,
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'service_category' => 'flight',
            'service_type' => 'flight',
            'service_name' => 'Super Air Jet',
            'trip_segment' => 'departure',
            'amount' => 1200000.00,
            'status' => 'draft',
        ]);

        $this->assertEquals('Surabaya → Denpasar', $order->route_display);
    }

    /**
     * 4. Hotel does not display flight route (arrow), but hotel destination / name.
     */
    public function test_hotel_does_not_display_flight_route_but_hotel_location(): void
    {
        $booking = TravelBooking::create([
            'booking_number' => 'BKG-HTL-001',
            'service_category' => 'hotel',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'status' => 'verified',
            'confirmed_by' => $this->gaHoUser->id,
            'total_actual_amount' => 1500000.00,
        ]);

        $service = TravelBookingService::create([
            'travel_booking_id' => $booking->id,
            'service_type' => 'hotel',
            'service_name' => 'Santika Premiere Aceh',
            'actual_cost' => 1500000.00,
            'status' => 'ticketed',
        ]);
        $service->passengers()->attach($this->passengerJacobus->id);

        $order = TravelOrder::create([
            'order_number' => 'ORD-HTL-001',
            'travel_booking_service_id' => $service->id,
            'travel_booking_id' => $booking->id,
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'service_category' => 'hotel',
            'service_type' => 'hotel',
            'service_name' => 'Santika Premiere Aceh',
            'amount' => 1500000.00,
            'status' => 'draft',
        ]);

        // Destination on passenger Jacobus is 'Aceh'
        $this->assertEquals('Aceh', $order->route_display);
        $this->assertStringNotContainsString('→', $order->route_display);
    }

    /**
     * 5. Fallback to Travel Request works (with return reversal when applicable).
     */
    public function test_fallback_to_travel_request_works_with_segment_awareness(): void
    {
        $booking = TravelBooking::create([
            'booking_number' => 'BKG-FB-001',
            'service_category' => 'flight',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'status' => 'verified',
            'confirmed_by' => $this->gaHoUser->id,
            'total_actual_amount' => 2000000.00,
        ]);

        // Services without passenger attachment
        $svcDep = TravelBookingService::create([
            'travel_booking_id' => $booking->id,
            'service_type' => 'flight',
            'trip_segment' => 'departure',
            'service_name' => 'Garuda',
            'actual_cost' => 1000000.00,
            'status' => 'ticketed',
        ]);

        $svcRet = TravelBookingService::create([
            'travel_booking_id' => $booking->id,
            'service_type' => 'flight',
            'trip_segment' => 'return',
            'service_name' => 'Garuda',
            'actual_cost' => 1000000.00,
            'status' => 'ticketed',
        ]);

        $orderDep = TravelOrder::create([
            'order_number' => 'ORD-FB-DEP',
            'travel_booking_service_id' => $svcDep->id,
            'travel_booking_id' => $booking->id,
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'service_category' => 'flight',
            'service_type' => 'flight',
            'service_name' => 'Garuda',
            'trip_segment' => 'departure',
            'amount' => 1000000.00,
            'status' => 'draft',
        ]);

        $orderRet = TravelOrder::create([
            'order_number' => 'ORD-FB-RET',
            'travel_booking_service_id' => $svcRet->id,
            'travel_booking_id' => $booking->id,
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'service_category' => 'flight',
            'service_type' => 'flight',
            'service_name' => 'Garuda',
            'trip_segment' => 'return',
            'amount' => 1000000.00,
            'status' => 'draft',
        ]);

        $this->assertEquals('Jakarta → Aceh', $orderDep->route_display);
        $this->assertEquals('Aceh → Jakarta', $orderRet->route_display);
    }

    /**
     * 6. Empty relation produces '-' fallback.
     */
    public function test_empty_relations_produce_dash_fallback(): void
    {
        $trEmpty = TravelRequest::create([
            'request_number' => 'TR-EMPTY-001',
            'request_date' => '2026-11-20',
            'source_type' => 'project',
            'project_id' => $this->project->id,
            'origin' => null,
            'destination' => null,
            'status' => 'booked',
            'created_by' => $this->gaHoUser->id,
        ]);

        $booking = TravelBooking::create([
            'booking_number' => 'BKG-EMPTY-001',
            'service_category' => 'flight',
            'travel_request_id' => $trEmpty->id,
            'vendor_id' => $this->vendor->id,
            'status' => 'verified',
            'confirmed_by' => $this->gaHoUser->id,
            'total_actual_amount' => 500000.00,
        ]);

        $svcEmpty = TravelBookingService::create([
            'travel_booking_id' => $booking->id,
            'service_type' => 'flight',
            'trip_segment' => 'departure',
            'service_name' => 'Unknown',
            'actual_cost' => 500000.00,
            'status' => 'ticketed',
        ]);

        $orderEmpty = TravelOrder::create([
            'order_number' => 'ORD-EMPTY-001',
            'travel_booking_service_id' => $svcEmpty->id,
            'travel_booking_id' => $booking->id,
            'travel_request_id' => $trEmpty->id,
            'vendor_id' => $this->vendor->id,
            'service_category' => 'flight',
            'service_type' => 'flight',
            'service_name' => 'Unknown',
            'trip_segment' => 'departure',
            'amount' => 500000.00,
            'status' => 'draft',
        ]);

        $this->assertEquals('-', $orderEmpty->route_display);
    }

    /**
     * 7. RFP creation page (/travel/rfps/create) displays departure and return routes correctly.
     */
    public function test_rfp_create_page_displays_departure_and_return_routes_correctly(): void
    {
        $booking = TravelBooking::create([
            'booking_number' => 'BKG-RFP-CR',
            'service_category' => 'flight',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'status' => 'verified',
            'confirmed_by' => $this->gaHoUser->id,
            'total_actual_amount' => 4000000.00,
        ]);

        $svcDep = TravelBookingService::create([
            'travel_booking_id' => $booking->id,
            'service_type' => 'flight',
            'trip_segment' => 'departure',
            'service_name' => 'BATIK',
            'service_date' => '2026-11-24',
            'actual_cost' => 2000000.00,
            'status' => 'ticketed',
        ]);
        $svcDep->passengers()->attach($this->passengerJacobus->id);

        $svcRet = TravelBookingService::create([
            'travel_booking_id' => $booking->id,
            'service_type' => 'flight',
            'trip_segment' => 'return',
            'service_name' => 'Garuda',
            'service_date' => '2026-11-26',
            'actual_cost' => 2000000.00,
            'status' => 'ticketed',
        ]);
        $svcRet->passengers()->attach($this->passengerJacobus->id);

        $orderDep = TravelOrder::create([
            'order_number' => 'ORD-RFP-DEP-01',
            'travel_booking_service_id' => $svcDep->id,
            'travel_booking_id' => $booking->id,
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'service_category' => 'flight',
            'service_type' => 'flight',
            'service_name' => 'BATIK',
            'trip_segment' => 'departure',
            'amount' => 2000000.00,
            'status' => 'draft',
        ]);

        $orderRet = TravelOrder::create([
            'order_number' => 'ORD-RFP-RET-01',
            'travel_booking_service_id' => $svcRet->id,
            'travel_booking_id' => $booking->id,
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'service_category' => 'flight',
            'service_type' => 'flight',
            'service_name' => 'Garuda',
            'trip_segment' => 'return',
            'amount' => 2000000.00,
            'status' => 'draft',
        ]);

        $response = $this->actingAs($this->gaHoUser)->get(route('travel.rfps.create'));
        $response->assertStatus(200);

        // Verify both routes appear on HTML
        $response->assertSee('Jakarta → Aceh');
        $response->assertSee('Aceh → Jakarta');
        $response->assertSee('ORD-RFP-DEP-01');
        $response->assertSee('ORD-RFP-RET-01');
    }

    /**
     * 8. Detail RFP GA HO (/travel/rfps/{rfp}) displays correct routes.
     */
    public function test_rfp_detail_ga_ho_displays_correct_routes(): void
    {
        $rfp = TravelRfp::create([
            'rfp_number' => 'RFP-DETAIL-GAHO-001',
            'rfp_date' => Carbon::today()->toDateString(),
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-GAHO-001',
            'total_dpp' => 4000000.00,
            'vat_rate' => 0.1100,
            'vat_amount' => 440000.00,
            'total_expenses' => 4440000.00,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        $booking = TravelBooking::create([
            'booking_number' => 'BKG-RFP-DET',
            'service_category' => 'flight',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'status' => 'verified',
            'confirmed_by' => $this->gaHoUser->id,
            'total_actual_amount' => 4000000.00,
        ]);

        $svcDep = TravelBookingService::create([
            'travel_booking_id' => $booking->id,
            'service_type' => 'flight',
            'trip_segment' => 'departure',
            'service_name' => 'BATIK',
            'actual_cost' => 2000000.00,
            'status' => 'ticketed',
        ]);
        $svcDep->passengers()->attach($this->passengerJacobus->id);

        $svcRet = TravelBookingService::create([
            'travel_booking_id' => $booking->id,
            'service_type' => 'flight',
            'trip_segment' => 'return',
            'service_name' => 'Garuda',
            'actual_cost' => 2000000.00,
            'status' => 'ticketed',
        ]);
        $svcRet->passengers()->attach($this->passengerJacobus->id);

        $orderDep = TravelOrder::create([
            'order_number' => 'ORD-DET-DEP',
            'travel_booking_service_id' => $svcDep->id,
            'travel_booking_id' => $booking->id,
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'travel_rfp_id' => $rfp->id,
            'service_category' => 'flight',
            'service_type' => 'flight',
            'service_name' => 'BATIK',
            'trip_segment' => 'departure',
            'amount' => 2000000.00,
            'status' => 'submitted_to_finance',
        ]);

        $orderRet = TravelOrder::create([
            'order_number' => 'ORD-DET-RET',
            'travel_booking_service_id' => $svcRet->id,
            'travel_booking_id' => $booking->id,
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'travel_rfp_id' => $rfp->id,
            'service_category' => 'flight',
            'service_type' => 'flight',
            'service_name' => 'Garuda',
            'trip_segment' => 'return',
            'amount' => 2000000.00,
            'status' => 'submitted_to_finance',
        ]);

        TravelRfpOrder::create(['travel_rfp_id' => $rfp->id, 'travel_order_id' => $orderDep->id, 'dpp_amount' => 2000000.00]);
        TravelRfpOrder::create(['travel_rfp_id' => $rfp->id, 'travel_order_id' => $orderRet->id, 'dpp_amount' => 2000000.00]);

        $response = $this->actingAs($this->gaHoUser)->get(route('travel.rfps.show', $rfp));
        $response->assertStatus(200);

        $response->assertSee('Jakarta → Aceh');
        $response->assertSee('Aceh → Jakarta');
    }

    /**
     * 9. Detail RFP Finance (/travel/finance/rfps/{rfp}) displays correct routes.
     */
    public function test_rfp_detail_finance_displays_correct_routes(): void
    {
        $rfp = TravelRfp::create([
            'rfp_number' => 'RFP-DETAIL-FIN-001',
            'rfp_date' => Carbon::today()->toDateString(),
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-FIN-001',
            'total_dpp' => 4000000.00,
            'vat_rate' => 0.1100,
            'vat_amount' => 440000.00,
            'total_expenses' => 4440000.00,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        $booking = TravelBooking::create([
            'booking_number' => 'BKG-RFP-FIN',
            'service_category' => 'flight',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'status' => 'verified',
            'confirmed_by' => $this->gaHoUser->id,
            'total_actual_amount' => 4000000.00,
        ]);

        $svcDep = TravelBookingService::create([
            'travel_booking_id' => $booking->id,
            'service_type' => 'flight',
            'trip_segment' => 'departure',
            'service_name' => 'BATIK',
            'actual_cost' => 2000000.00,
            'status' => 'ticketed',
        ]);
        $svcDep->passengers()->attach($this->passengerJacobus->id);

        $svcRet = TravelBookingService::create([
            'travel_booking_id' => $booking->id,
            'service_type' => 'flight',
            'trip_segment' => 'return',
            'service_name' => 'Garuda',
            'actual_cost' => 2000000.00,
            'status' => 'ticketed',
        ]);
        $svcRet->passengers()->attach($this->passengerJacobus->id);

        $orderDep = TravelOrder::create([
            'order_number' => 'ORD-FIN-DEP',
            'travel_booking_service_id' => $svcDep->id,
            'travel_booking_id' => $booking->id,
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'travel_rfp_id' => $rfp->id,
            'service_category' => 'flight',
            'service_type' => 'flight',
            'service_name' => 'BATIK',
            'trip_segment' => 'departure',
            'amount' => 2000000.00,
            'status' => 'submitted_to_finance',
        ]);

        $orderRet = TravelOrder::create([
            'order_number' => 'ORD-FIN-RET',
            'travel_booking_service_id' => $svcRet->id,
            'travel_booking_id' => $booking->id,
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'travel_rfp_id' => $rfp->id,
            'service_category' => 'flight',
            'service_type' => 'flight',
            'service_name' => 'Garuda',
            'trip_segment' => 'return',
            'amount' => 2000000.00,
            'status' => 'submitted_to_finance',
        ]);

        TravelRfpOrder::create(['travel_rfp_id' => $rfp->id, 'travel_order_id' => $orderDep->id, 'dpp_amount' => 2000000.00]);
        TravelRfpOrder::create(['travel_rfp_id' => $rfp->id, 'travel_order_id' => $orderRet->id, 'dpp_amount' => 2000000.00]);

        $response = $this->actingAs($this->financeUser)->get(route('travel.finance.rfps.show', $rfp));
        $response->assertStatus(200);

        $response->assertSee('Jakarta → Aceh');
        $response->assertSee('Aceh → Jakarta');
    }
}
