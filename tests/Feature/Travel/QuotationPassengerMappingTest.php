<?php

namespace Tests\Feature\Travel;

use App\Models\Division;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Project;
use App\Models\Travel\TravelBooking;
use App\Models\Travel\TravelBookingService;
use App\Models\Travel\TravelInquiry;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\TravelRequestPassenger;
use App\Models\Travel\TravelTicket;
use App\Models\Travel\Vendor;
use App\Models\Travel\VendorQuotationPackage;
use App\Models\Travel\VendorQuotationService;
use App\Models\User;
use App\Services\Travel\VendorLifecycleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class QuotationPassengerMappingTest extends TestCase
{
    use RefreshDatabase;

    protected User $hrdUser;
    protected User $siteUser;
    protected Vendor $vendor;
    protected Project $project;
    protected TravelRequest $travelRequest;
    protected TravelRequestPassenger $paxA;
    protected TravelRequestPassenger $paxB;
    protected TravelInquiry $inquiry;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $division = Division::create(['name' => 'HR & GA', 'code' => 'HRGA', 'is_active' => true]);
        $position = Position::create(['name' => 'HR Officer', 'code' => 'HR-01', 'division_id' => $division->id, 'is_active' => true]);

        $this->project = Project::create([
            'name' => 'MK Bagendang',
            'location' => 'Sampit',
            'cost_center' => '24-3-3-003',
        ]);

        $siteEmp = Employee::create([
            'nik' => 'HO202206021',
            'full_name' => 'Site Coordinator',
            'email' => 'site.requester@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'Male',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'employee_status' => 'Permanent',
            'is_active' => true,
        ]);

        $this->hrdUser = User::create([
            'username' => 'mia.ho',
            'email' => 'mia@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->hrdUser->assignRole('HRD');

        $this->siteUser = User::create([
            'username' => 'site.hr',
            'email' => 'site.requester@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'employee_id' => $siteEmp->id,
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->siteUser->assignRole('HR/GA Site');

        $this->vendor = Vendor::create([
            'code' => 'VEND-DUTAPELANGI',
            'name' => 'BPW Duta Pelangi',
            'email' => 'sales@dutapelangi.co.id',
            'is_active' => true,
        ]);

        app(VendorLifecycleService::class)->activateVendor($this->vendor->id, '2026-11-01', 'Initial active vendor', $this->hrdUser->id);

        // Intentionally set misleading header origin/destination/dates on TravelRequest
        // to prove passenger views/emails NEVER fallback to header TravelRequest values.
        $this->travelRequest = TravelRequest::create([
            'request_number' => 'TR-202611-0001',
            'source_type' => 'project',
            'project_id' => $this->project->id,
            'travel_category' => 'domestic',
            'status' => 'in_inquiry',
            'request_date' => now()->toDateString(),
            'departure_date' => '2026-12-31',
            'return_date' => '2027-01-05',
            'origin' => 'HEADER_ORIGIN_WRONG',
            'destination' => 'HEADER_DEST_WRONG',
            'ticket_booking_plan' => 'one_way',
            'need_flight' => true,
            'need_hotel' => true,
            'need_local_transport' => true,
            'created_by' => $this->siteUser->id,
        ]);

        $this->paxA = TravelRequestPassenger::create([
            'travel_request_id' => $this->travelRequest->id,
            'project_id' => $this->project->id,
            'passenger_name' => 'M. Hafizd Elison',
            'id_card_type' => 'ktp',
            'id_card_number' => '1471072709960021',
            'phone_number' => '082388455627',
            'gender' => 'male',
            'origin' => 'Jakarta',
            'destination' => 'Aceh',
            'departure_date' => '2026-11-23',
            'return_date' => null,
            'ticket_booking_plan' => 'one_way',
        ]);

        $this->paxB = TravelRequestPassenger::create([
            'travel_request_id' => $this->travelRequest->id,
            'project_id' => $this->project->id,
            'passenger_name' => 'Nur Fitrianto',
            'id_card_type' => 'ktp',
            'id_card_number' => '324455423533',
            'phone_number' => '081234567890',
            'gender' => 'male',
            'origin' => 'Aceh',
            'destination' => 'Jakarta',
            'departure_date' => '2026-11-23',
            'return_date' => null,
            'ticket_booking_plan' => 'one_way',
        ]);

        $this->inquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-202611-0001',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'sales@dutapelangi.co.id',
            'graph_conversation_id' => 'conv-test-map-001',
            'status' => 'vendor_replied',
            'sent_at' => now()->subHour(),
            'created_by' => $this->hrdUser->id,
        ]);
    }

    /**
     * 1. Flight dengan satu passenger (dan ditolak jika memilih lebih dari 1 passenger).
     */
    public function test_01_flight_service_requires_exact_single_passenger(): void
    {
        // Reject when flight assigns multiple passengers
        $invalidResp = $this->actingAs($this->hrdUser)->post(route('travel.quotations.store', $this->inquiry), [
            'package_name' => 'Opsi Invalid Multi Flight',
            'valid_until' => now()->addHours(12)->format('Y-m-d H:i'),
            'services' => [
                [
                    'service_type' => 'flight',
                    'service_name' => 'Garuda GA-582',
                    'passenger_ids' => [$this->paxA->id, $this->paxB->id],
                    'estimated_cost' => 2500000,
                ],
            ],
        ]);
        $invalidResp->assertSessionHasErrors('services.0.passenger_ids');
        $this->assertDatabaseCount('vendor_quotation_packages', 0);

        // Succeeds when each passenger has its own flight row
        $validResp = $this->actingAs($this->hrdUser)->post(route('travel.quotations.store', $this->inquiry), [
            'package_name' => 'Opsi Flight Per Penumpang',
            'valid_until' => now()->addHours(12)->format('Y-m-d H:i'),
            'services' => [
                [
                    'service_type' => 'flight',
                    'service_name' => 'Garuda GA-582',
                    'passenger_ids' => [$this->paxA->id],
                    'service_time' => '08:00 - 11:00 WIB',
                    'estimated_cost' => 2500000,
                ],
                [
                    'service_type' => 'flight',
                    'service_name' => 'Citilink QG-901',
                    'passenger_ids' => [$this->paxB->id],
                    'estimated_cost' => 1998000,
                ],
            ],
        ]);

        $validResp->assertRedirect(route('travel.quotations.review', $this->inquiry));
        $services = VendorQuotationService::with('passengers')->get();
        $this->assertCount(2, $services);
        $this->assertSame([$this->paxA->id], $services[0]->passengers->pluck('id')->all());
        $this->assertSame([$this->paxB->id], $services[1]->passengers->pluck('id')->all());
        // Flight auto-fills service_date from passenger's own departure_date without mutating passenger
        $this->assertSame('2026-11-23', $services[0]->service_date?->toDateString());
    }

    /**
     * 2. Train, bus, dan ferry wajib tepat satu passenger per baris layanan.
     */
    public function test_02_train_bus_and_ferry_require_single_passenger(): void
    {
        foreach (['train', 'bus', 'ferry'] as $type) {
            $respBad = $this->actingAs($this->hrdUser)->post(route('travel.quotations.store', $this->inquiry), [
                'package_name' => "Opsi Invalid {$type}",
                'valid_until' => now()->addHours(12)->format('Y-m-d H:i'),
                'services' => [
                    [
                        'service_type' => $type,
                        'service_name' => "Layanan {$type}",
                        'passenger_ids' => [$this->paxA->id, $this->paxB->id],
                        'estimated_cost' => 350000,
                    ],
                ],
            ]);
            $respBad->assertSessionHasErrors('services.0.passenger_ids');
        }

        $respGood = $this->actingAs($this->hrdUser)->post(route('travel.quotations.store', $this->inquiry), [
            'package_name' => 'Opsi Multimoda Individual',
            'valid_until' => now()->addHours(12)->format('Y-m-d H:i'),
            'services' => [
                [
                    'service_type' => 'train',
                    'service_name' => 'KAI Argo Parahyangan',
                    'passenger_ids' => [$this->paxA->id],
                    'estimated_cost' => 250000,
                ],
                [
                    'service_type' => 'bus',
                    'service_name' => 'Bus Damri Eksekutif',
                    'passenger_ids' => [$this->paxA->id],
                    'estimated_cost' => 150000,
                ],
                [
                    'service_type' => 'ferry',
                    'service_name' => 'ASDP Express',
                    'passenger_ids' => [$this->paxB->id],
                    'estimated_cost' => 120000,
                ],
            ],
        ]);
        $respGood->assertRedirect(route('travel.quotations.review', $this->inquiry));
        $this->assertDatabaseCount('vendor_quotation_services', 3);
    }

    /**
     * 3. Hotel dengan beberapa passenger beserta tanggal check-in dan check-out.
     */
    public function test_03_hotel_with_multiple_passengers_and_checkin_checkout_dates(): void
    {
        // Reject when check-out is earlier than check-in
        $invalidDatesResp = $this->actingAs($this->hrdUser)->post(route('travel.quotations.store', $this->inquiry), [
            'package_name' => 'Opsi Hotel Invalid Dates',
            'valid_until' => now()->addHours(12)->format('Y-m-d H:i'),
            'services' => [
                [
                    'service_type' => 'hotel',
                    'service_name' => 'Hotel Santika',
                    'passenger_ids' => [$this->paxA->id, $this->paxB->id],
                    'service_date' => '2026-11-25',
                    'service_end_date' => '2026-11-23',
                    'estimated_cost' => 1200000,
                ],
            ],
        ]);
        $invalidDatesResp->assertSessionHasErrors('services.0.service_end_date');

        // Succeeds when Check-In <= Check-Out with multiple passengers
        $validResp = $this->actingAs($this->hrdUser)->post(route('travel.quotations.store', $this->inquiry), [
            'package_name' => 'Opsi Hotel Bersama',
            'valid_until' => now()->addHours(12)->format('Y-m-d H:i'),
            'services' => [
                [
                    'service_type' => 'hotel',
                    'service_name' => 'Hotel Santika',
                    'passenger_ids' => [$this->paxA->id, $this->paxB->id],
                    'service_date' => '2026-11-23',
                    'service_end_date' => '2026-11-25',
                    'service_details' => '1 Kamar Twin Bed + Sarapan',
                    'estimated_cost' => 1200000,
                ],
            ],
        ]);

        $validResp->assertRedirect();
        $hotelSvc = VendorQuotationService::with('passengers')->firstOrFail();
        $this->assertSame('2026-11-23', $hotelSvc->service_date->toDateString());
        $this->assertSame('2026-11-25', $hotelSvc->service_end_date->toDateString());
        $this->assertCount(2, $hotelSvc->passengers);
    }

    /**
     * 4. Car rental dengan beberapa passenger, tanggal penggunaan, selesai, dan waktu penggunaan.
     */
    public function test_04_car_rental_with_multiple_passengers_and_usage_schedule(): void
    {
        $resp = $this->actingAs($this->hrdUser)->post(route('travel.quotations.store', $this->inquiry), [
            'package_name' => 'Opsi Transportasi Bersama',
            'valid_until' => now()->addHours(12)->format('Y-m-d H:i'),
            'services' => [
                [
                    'service_type' => 'car_rental',
                    'service_name' => 'Toyota Innova Zenix + Driver',
                    'passenger_ids' => [$this->paxA->id, $this->paxB->id],
                    'service_date' => '2026-11-23',
                    'service_end_date' => '2026-11-24',
                    'service_time' => '08:00 - 17:00 WIB',
                    'service_details' => 'Mobil operasional proyek',
                    'estimated_cost' => 900000,
                ],
            ],
        ]);

        $resp->assertRedirect();
        $carSvc = VendorQuotationService::with('passengers')->firstOrFail();
        $this->assertSame('2026-11-23', $carSvc->service_date->toDateString());
        $this->assertSame('2026-11-24', $carSvc->service_end_date->toDateString());
        $this->assertSame('08:00 - 17:00 WIB', $carSvc->service_time);
        $this->assertCount(2, $carSvc->passengers);
    }

    /**
     * 5. Passenger ID dari Travel Request lain ditolak di backend.
     */
    public function test_05_passenger_from_another_travel_request_is_rejected(): void
    {
        $otherTr = TravelRequest::create([
            'request_number' => 'TR-202611-9999',
            'source_type' => 'project',
            'project_id' => $this->project->id,
            'travel_category' => 'domestic',
            'status' => 'approved',
            'request_date' => now()->toDateString(),
            'created_by' => $this->siteUser->id,
        ]);

        $otherPax = TravelRequestPassenger::create([
            'travel_request_id' => $otherTr->id,
            'passenger_name' => 'Penumpang Asing',
            'id_card_type' => 'ktp',
            'id_card_number' => '9999999999999999',
            'gender' => 'male',
        ]);

        $resp = $this->actingAs($this->hrdUser)->post(route('travel.quotations.store', $this->inquiry), [
            'package_name' => 'Opsi Manipulasi ID',
            'valid_until' => now()->addHours(12)->format('Y-m-d H:i'),
            'services' => [
                [
                    'service_type' => 'flight',
                    'service_name' => 'Garuda GA-582',
                    'passenger_ids' => [$otherPax->id],
                    'estimated_cost' => 2500000,
                ],
            ],
        ]);

        $resp->assertSessionHasErrors('services.0.passenger_ids.0');
        $this->assertDatabaseCount('vendor_quotation_packages', 0);
    }

    /**
     * 6. Total biaya layanan bersama tidak dihitung ganda.
     */
    public function test_06_shared_service_cost_not_double_counted(): void
    {
        $this->actingAs($this->hrdUser)->post(route('travel.quotations.store', $this->inquiry), [
            'package_name' => 'Opsi Lengkap Tanpa Double Counting',
            'valid_until' => now()->addHours(12)->format('Y-m-d H:i'),
            'services' => [
                [
                    'service_type' => 'flight',
                    'service_name' => 'Garuda GA-582',
                    'passenger_ids' => [$this->paxA->id],
                    'estimated_cost' => 2500000,
                ],
                [
                    'service_type' => 'flight',
                    'service_name' => 'Citilink',
                    'passenger_ids' => [$this->paxB->id],
                    'estimated_cost' => 1998000,
                ],
                [
                    'service_type' => 'hotel',
                    'service_name' => 'Hotel Santika',
                    'passenger_ids' => [$this->paxA->id, $this->paxB->id],
                    'service_date' => '2026-11-23',
                    'service_end_date' => '2026-11-25',
                    'estimated_cost' => 1200000, // Shared: must only be counted ONCE
                ],
                [
                    'service_type' => 'car_rental',
                    'service_name' => 'Mobil Operasional',
                    'passenger_ids' => [$this->paxA->id, $this->paxB->id],
                    'service_date' => '2026-11-23',
                    'service_time' => '08:00 WIB',
                    'estimated_cost' => 600000, // Shared: must only be counted ONCE
                ],
            ],
        ])->assertRedirect();

        $package = VendorQuotationPackage::firstOrFail();
        // Exact sum: 2,500,000 + 1,998,000 + 1,200,000 + 600,000 = 6,298,000 (NOT 8,098,000)
        $this->assertSame('6298000.00', $package->total_estimated_cost);

        $this->actingAs($this->hrdUser)->post(route('travel.quotations.select', $package))->assertRedirect();
        $bookings = TravelBooking::where('vendor_quotation_package_id', $package->id)->get();
        $this->assertSame('6298000.00', number_format($bookings->sum('total_actual_amount'), 2, '.', ''));
    }

    /**
     * 7. Relasi quotation service dan jadwal tersalin ke booking service.
     */
    public function test_07_quotation_service_relations_and_schedules_copied_to_booking_service(): void
    {
        $this->actingAs($this->hrdUser)->post(route('travel.quotations.store', $this->inquiry), [
            'package_name' => 'Opsi Copy Ke Booking',
            'valid_until' => now()->addHours(12)->format('Y-m-d H:i'),
            'services' => [
                [
                    'service_type' => 'flight',
                    'service_name' => 'Garuda GA-582',
                    'passenger_ids' => [$this->paxA->id],
                    'service_time' => '07:10 - 10:25 WIB',
                    'service_details' => 'Ekonomi + Bagasi 20kg',
                    'estimated_cost' => 2500000,
                ],
                [
                    'service_type' => 'hotel',
                    'service_name' => 'Hotel Santika',
                    'passenger_ids' => [$this->paxA->id, $this->paxB->id],
                    'service_date' => '2026-11-23',
                    'service_end_date' => '2026-11-25',
                    'service_details' => 'Twin Bed Room',
                    'estimated_cost' => 1200000,
                ],
            ],
        ])->assertRedirect();

        $package = VendorQuotationPackage::firstOrFail();
        $this->actingAs($this->hrdUser)->post(route('travel.quotations.select', $package))->assertRedirect();

        $flightBooking = TravelBooking::where('vendor_quotation_package_id', $package->id)
            ->where('service_category', 'flight')
            ->with('services.passengers')
            ->firstOrFail();
        $hotelBooking = TravelBooking::where('vendor_quotation_package_id', $package->id)
            ->where('service_category', 'hotel')
            ->with('services.passengers')
            ->firstOrFail();

        $this->assertCount(1, $flightBooking->services);
        $this->assertCount(1, $hotelBooking->services);

        $flightBookingSvc = $flightBooking->services->firstWhere('service_type', 'flight');
        $this->assertSame('07:10 - 10:25 WIB', $flightBookingSvc->service_time);
        $this->assertSame('Ekonomi + Bagasi 20kg', $flightBookingSvc->service_details);
        $this->assertSame([$this->paxA->id], $flightBookingSvc->passengers->pluck('id')->all());

        $hotelBookingSvc = $hotelBooking->services->firstWhere('service_type', 'hotel');
        $this->assertSame('2026-11-23', $hotelBookingSvc->service_date->toDateString());
        $this->assertSame('2026-11-25', $hotelBookingSvc->service_end_date->toDateString());
        $this->assertSame([$this->paxA->id, $this->paxB->id], $hotelBookingSvc->passengers->pluck('id')->sort()->values()->all());
    }

    /**
     * 8 & 9. Booking One Way & Booking PP menampilkan rencana & jadwal penumpang yang akurat.
     */
    public function test_08_and_09_booking_one_way_and_pp_flows(): void
    {
        // Make paxB PP with return_date, while paxA stays One Way
        $this->paxB->update([
            'ticket_booking_plan' => 'pp',
            'return_date' => '2026-11-28',
        ]);

        $this->actingAs($this->hrdUser)->post(route('travel.quotations.store', $this->inquiry), [
            'package_name' => 'Opsi Mixed OW & PP',
            'valid_until' => now()->addHours(12)->format('Y-m-d H:i'),
            'services' => [
                [
                    'service_type' => 'flight',
                    'service_name' => 'Garuda GA-582',
                    'passenger_ids' => [$this->paxA->id],
                    'estimated_cost' => 2500000,
                ],
                [
                    'service_type' => 'flight',
                    'service_name' => 'Citilink PP',
                    'passenger_ids' => [$this->paxB->id],
                    'estimated_cost' => 3500000,
                ],
            ],
        ])->assertRedirect();

        $package = VendorQuotationPackage::firstOrFail();
        $this->actingAs($this->hrdUser)->post(route('travel.quotations.select', $package))->assertRedirect();
        $booking = TravelBooking::firstOrFail();

        $bookingView = $this->actingAs($this->hrdUser)->get(route('travel.bookings.show', $booking));
        $bookingView->assertOk();
        $bookingView->assertSee('M. Hafizd Elison');
        $bookingView->assertSee('Nur Fitrianto');
        $bookingView->assertSee('23/11/2026');
        $bookingView->assertSee('28/11/2026');

        Http::fake([
            'https://login.microsoftonline.com/*' => Http::response(['access_token' => 'tok'], 200),
            'https://graph.microsoft.com/v1.0/users/*/messages/*' => Http::response([], 202),
            'https://graph.microsoft.com/v1.0/users/*/messages*' => Http::response(['id' => 'draft-test-1', 'conversationId' => 'conv-test-1'], 201),
            'https://graph.microsoft.com/v1.0/users/*/sendMail' => Http::response([], 202),
        ]);

        $this->actingAs($this->hrdUser)->post(route('travel.bookings.send-final-confirmation', $booking))->assertRedirect();
        Http::assertSent(function (HttpRequest $request) {
            if (!str_contains($request->url(), 'sendMail') && !str_contains($request->url(), '/messages')) {
                return false;
            }
            $data = $request->data();
            $msg = $data['message'] ?? $data;
            $html = $msg['body']['content'] ?? '';
            return str_contains($html, 'One Way')
                && str_contains($html, 'PP')
                && str_contains($html, '28 November 2026');
        });
    }

    /**
     * 10, 11 & 12. Return booking hanya untuk passenger terpilih, tidak mengubah booking/tiket departure,
     * dan Final Confirmation return hanya menampilkan passenger terpilih.
     */
    public function test_10_11_and_12_return_booking_isolates_selected_passenger_and_preserves_departure(): void
    {
        // Setup departure quotation & booking
        $this->actingAs($this->hrdUser)->post(route('travel.quotations.store', $this->inquiry), [
            'package_name' => 'Opsi Departure',
            'valid_until' => now()->addHours(12)->format('Y-m-d H:i'),
            'services' => [
                [
                    'service_type' => 'flight',
                    'service_name' => 'Garuda GA-582',
                    'passenger_ids' => [$this->paxA->id],
                    'estimated_cost' => 2500000,
                ],
                [
                    'service_type' => 'flight',
                    'service_name' => 'Citilink QG-901',
                    'passenger_ids' => [$this->paxB->id],
                    'estimated_cost' => 1998000,
                ],
            ],
        ])->assertRedirect();

        $package = VendorQuotationPackage::firstOrFail();
        $this->actingAs($this->hrdUser)->post(route('travel.quotations.select', $package))->assertRedirect();
        $departureBooking = TravelBooking::where('booking_type', 'departure')->firstOrFail();

        // Issue departure ticket for Pax A
        $depSvcA = $departureBooking->services()->whereHas('passengers', fn ($q) => $q->where('travel_request_passengers.id', $this->paxA->id))->firstOrFail();
        $this->actingAs($this->hrdUser)->post(route('travel.bookings.tickets.store', $departureBooking), [
            'ticket_number' => 'TKT-DEP-001',
            'ticket_type' => 'flight_eticket',
            'trip_direction' => 'departure',
            'travel_request_passenger_id' => $this->paxA->id,
            'travel_booking_service_id' => $depSvcA->id,
            'ticket_file' => UploadedFile::fake()->create('dep.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $departureTicketBefore = TravelTicket::where('ticket_number', 'TKT-DEP-001')->firstOrFail();

        // Create return booking ONLY for Pax B (Nur Fitrianto), leaving Pax A out
        $retResp = $this->actingAs($this->hrdUser)->post(route('travel.requests.return-booking', $this->travelRequest), [
            'return_date' => '2026-12-01',
            'origin' => 'Jakarta',
            'destination' => 'Aceh',
            'passenger_ids' => [$this->paxB->id],
            'service_type' => 'flight',
            'service_name' => 'Batik Air ID-6890',
            'service_time' => '17:00 WIB',
            'actual_cost' => 1850000,
            'notes' => 'Pulang khusus Nur Fitrianto',
        ]);
        $retResp->assertRedirect();

        // Assert travel_requests.return_date was NOT modified to match return booking
        $this->assertSame('2027-01-05', $this->travelRequest->fresh()->return_date?->toDateString());

        // Assert departure booking and departure ticket are completely untouched
        // Note: Sesuai aturan agregasi Tahap 4B, departureBooking memiliki 2 service (Pax A & Pax B). Karena baru diunggah untuk Pax A, statusnya confirmed (menunggu Pax B diunggah/diverifikasi).
        $this->assertContains($departureBooking->fresh()->status, ['confirmed', 'ticket_issued']);
        $this->assertSame('4498000.00', $departureBooking->fresh()->total_actual_amount);
        $this->assertSame('departure', $departureTicketBefore->fresh()->trip_direction);
        $this->assertSame($this->paxA->id, $departureTicketBefore->fresh()->travel_request_passenger_id);

        // Verify Return Booking has its own service and cost, and ONLY Pax B linked
        $returnBooking = TravelBooking::with('services.passengers')->where('booking_type', 'return')->firstOrFail();
        $this->assertSame('1850000.00', $returnBooking->total_actual_amount);
        $this->assertCount(1, $returnBooking->services);
        $this->assertSame([$this->paxB->id], $returnBooking->services->first()->passengers->pluck('id')->all());

        // Send Final Confirmation ONLY for Return Booking and verify email lists ONLY Pax B (NOT Pax A!)
        Http::fake([
            'https://login.microsoftonline.com/*' => Http::response(['access_token' => 'tok'], 200),
            'https://graph.microsoft.com/v1.0/users/*/messages/*' => Http::response([], 202),
            'https://graph.microsoft.com/v1.0/users/*/messages*' => Http::response(['id' => 'draft-test-2', 'conversationId' => 'conv-test-2'], 201),
            'https://graph.microsoft.com/v1.0/users/*/sendMail' => Http::response([], 202),
        ]);

        $this->actingAs($this->hrdUser)->post(route('travel.bookings.send-final-confirmation', $returnBooking))->assertRedirect();

        Http::assertSent(function (HttpRequest $request) {
            if (!str_contains($request->url(), 'sendMail') && !str_contains($request->url(), '/messages')) {
                return false;
            }
            $data = $request->data();
            $msg = $data['message'] ?? $data;
            $html = $msg['body']['content'] ?? '';
            return str_contains($html, 'Nur Fitrianto')
                && str_contains($html, 'Batik Air ID-6890')
                && str_contains($html, 'Rp 1.850.000')
                && !str_contains($html, 'M. Hafizd Elison')
                && !str_contains($html, 'Garuda GA-582');
        });
    }

    /**
     * 13. Jadwal dan rute tidak mengambil fallback dari header Travel Request.
     */
    public function test_13_schedule_and_route_never_fallback_to_travel_request_header(): void
    {
        // Nullify paxA's origin, destination, and departure_date while travelRequest still has HEADER_ORIGIN_WRONG / 2026-12-31
        $this->paxA->update([
            'origin' => null,
            'destination' => null,
            'departure_date' => null,
        ]);

        // Quotation create view must NOT render HEADER_ORIGIN_WRONG or 31/12/2026
        $createResp = $this->actingAs($this->hrdUser)->get(route('travel.quotations.create', $this->inquiry));
        $createResp->assertOk();
        $createResp->assertDontSee('HEADER_ORIGIN_WRONG');
        $createResp->assertDontSee('HEADER_DEST_WRONG');

        $this->actingAs($this->hrdUser)->post(route('travel.quotations.store', $this->inquiry), [
            'package_name' => 'Opsi Tanpa Fallback Header',
            'valid_until' => now()->addHours(12)->format('Y-m-d H:i'),
            'services' => [
                [
                    'service_type' => 'flight',
                    'service_name' => 'Garuda GA-582',
                    'passenger_ids' => [$this->paxA->id],
                    'estimated_cost' => 2500000,
                ],
            ],
        ])->assertRedirect();

        $svc = VendorQuotationService::firstOrFail();
        // service_date must remain null, NOT filled with 2026-12-31 from travelRequest!
        $this->assertNull($svc->service_date);

        $package = VendorQuotationPackage::firstOrFail();
        $this->actingAs($this->hrdUser)->post(route('travel.quotations.select', $package))->assertRedirect();
        $booking = TravelBooking::firstOrFail();

        $bookingShowResp = $this->actingAs($this->hrdUser)->get(route('travel.bookings.show', $booking));
        $bookingShowResp->assertOk();
        $bookingShowResp->assertDontSee('HEADER_ORIGIN_WRONG');
        $bookingShowResp->assertDontSee('HEADER_DEST_WRONG');
        $bookingShowResp->assertSee('Belum tersedia');

        Http::fake([
            'https://login.microsoftonline.com/*' => Http::response(['access_token' => 'tok'], 200),
            'https://graph.microsoft.com/v1.0/users/*/messages/*' => Http::response([], 202),
            'https://graph.microsoft.com/v1.0/users/*/messages*' => Http::response(['id' => 'draft-test-3', 'conversationId' => 'conv-test-3'], 201),
            'https://graph.microsoft.com/v1.0/users/*/sendMail' => Http::response([], 202),
        ]);

        $this->actingAs($this->hrdUser)->post(route('travel.bookings.send-final-confirmation', $booking))->assertRedirect();

        Http::assertSent(function (HttpRequest $request) {
            if (!str_contains($request->url(), 'sendMail') && !str_contains($request->url(), '/messages')) {
                return false;
            }
            $data = $request->data();
            $msg = $data['message'] ?? $data;
            $html = $msg['body']['content'] ?? '';
            return !str_contains($html, 'HEADER_ORIGIN_WRONG')
                && !str_contains($html, 'HEADER_DEST_WRONG')
                && !str_contains($html, '31 Desember 2026')
                && str_contains($html, 'Belum tersedia');
        });
    }

    /**
     * 14. Upload ticket memvalidasi passenger dan service harus milik booking terkait.
     */
    public function test_14_upload_ticket_validates_passenger_ownership(): void
    {
        $booking = TravelBooking::create([
            'booking_number' => 'BKG-202611-0090',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'status' => 'confirmed',
            'total_actual_amount' => 2500000,
            'confirmed_at' => now(),
            'confirmed_by' => $this->hrdUser->id,
        ]);

        $otherTr = TravelRequest::create([
            'request_number' => 'TR-202611-OTHER',
            'source_type' => 'project',
            'project_id' => $this->project->id,
            'travel_category' => 'domestic',
            'status' => 'approved',
            'request_date' => now()->toDateString(),
            'created_by' => $this->siteUser->id,
        ]);
        $foreignPax = TravelRequestPassenger::create([
            'travel_request_id' => $otherTr->id,
            'passenger_name' => 'Foreign Pax',
            'id_card_type' => 'ktp',
            'id_card_number' => '8888888888888888',
            'gender' => 'male',
        ]);

        $badResp = $this->actingAs($this->hrdUser)->post(route('travel.bookings.tickets.store', $booking), [
            'ticket_number' => 'TKT-FORGED',
            'ticket_type' => 'flight_eticket',
            'travel_request_passenger_id' => $foreignPax->id,
            'ticket_file' => UploadedFile::fake()->create('forged.pdf', 100, 'application/pdf'),
        ]);
        $badResp->assertSessionHasErrors('travel_request_passenger_id');
        $this->assertDatabaseCount('travel_tickets', 0);

        $goodResp = $this->actingAs($this->hrdUser)->post(route('travel.bookings.tickets.store', $booking), [
            'ticket_number' => 'TKT-VALID-01',
            'ticket_type' => 'flight_eticket',
            'travel_request_passenger_id' => $this->paxA->id,
            'ticket_file' => UploadedFile::fake()->create('valid.pdf', 100, 'application/pdf'),
        ]);
        $goodResp->assertRedirect();
        $this->assertDatabaseHas('travel_tickets', [
            'ticket_number' => 'TKT-VALID-01',
            'travel_request_passenger_id' => $this->paxA->id,
        ]);
    }

    /**
     * 15. Final Booking Confirmation terkirim dengan struktur Daftar Penumpang & Layanan + Layanan Bersama yang lengkap.
     */
    public function test_15_final_booking_confirmation_email_has_complete_structured_layout(): void
    {
        $this->actingAs($this->hrdUser)->post(route('travel.quotations.store', $this->inquiry), [
            'package_name' => 'Opsi A - Garuda + Citilink + Santika',
            'valid_until' => now()->addHours(12)->format('Y-m-d H:i'),
            'services' => [
                [
                    'service_type' => 'flight',
                    'service_name' => 'Garuda GA-582',
                    'passenger_ids' => [$this->paxA->id],
                    'estimated_cost' => 2500000,
                ],
                [
                    'service_type' => 'flight',
                    'service_name' => 'Citilink',
                    'passenger_ids' => [$this->paxB->id],
                    'estimated_cost' => 1998000,
                ],
                [
                    'service_type' => 'hotel',
                    'service_name' => 'Hotel Santika',
                    'passenger_ids' => [$this->paxA->id, $this->paxB->id],
                    'service_date' => '2026-11-23',
                    'service_end_date' => '2026-11-25',
                    'estimated_cost' => 1200000,
                ],
            ],
        ])->assertRedirect();

        $package = VendorQuotationPackage::firstOrFail();
        $this->actingAs($this->hrdUser)->post(route('travel.quotations.select', $package))->assertRedirect();
        $flightBooking = TravelBooking::where('service_category', 'flight')->firstOrFail();
        $hotelBooking = TravelBooking::where('service_category', 'hotel')->firstOrFail();

        Http::fake([
            'https://login.microsoftonline.com/*' => Http::response(['access_token' => 'tok'], 200),
            'https://graph.microsoft.com/v1.0/users/*/messages/*' => Http::response([], 202),
            'https://graph.microsoft.com/v1.0/users/*/messages*' => Http::response(['id' => 'draft-test-4', 'conversationId' => 'conv-test-4'], 201),
            'https://graph.microsoft.com/v1.0/users/*/sendMail' => Http::response([], 202),
        ]);

        $this->actingAs($this->hrdUser)->post(route('travel.bookings.send-final-confirmation', $flightBooking), [
            'notes' => 'Mohon pastikan nomor KTP sesuai.',
        ])->assertRedirect();

        Http::assertSent(function (HttpRequest $request) use ($flightBooking) {
            if (!str_contains($request->url(), 'sendMail') && !str_contains($request->url(), '/messages')) {
                return false;
            }
            $data = $request->data();
            $msg = $data['message'] ?? $data;
            $subject = $msg['subject'] ?? '';
            $html = $msg['body']['content'] ?? '';

            return str_contains($subject, "[EIMS] Final Booking Confirmation {$flightBooking->booking_number}")
                && str_contains($subject, 'Ref Inquiry INQ-202611-0001')
                && str_contains($html, 'M. Hafizd Elison')
                && str_contains($html, '1471072709960021')
                && str_contains($html, 'Jakarta → Aceh')
                && str_contains($html, 'Garuda GA-582')
                && str_contains($html, 'Rp 2.500.000')
                && str_contains($html, 'Nur Fitrianto')
                && str_contains($html, '324455423533')
                && str_contains($html, 'Aceh → Jakarta')
                && str_contains($html, 'Citilink')
                && str_contains($html, 'Rp 1.998.000')
                && str_contains($html, 'Rp 4.498.000');
        });

        // Also test sending final confirmation for hotel booking
        $this->actingAs($this->hrdUser)->post(route('travel.bookings.send-final-confirmation', $hotelBooking))->assertRedirect();

        Http::assertSent(function (HttpRequest $request) use ($hotelBooking) {
            if (!str_contains($request->url(), 'sendMail') && !str_contains($request->url(), '/messages')) {
                return false;
            }
            $data = $request->data();
            $msg = $data['message'] ?? $data;
            $html = $msg['body']['content'] ?? '';

            return str_contains($html, 'Hotel Santika')
                && str_contains($html, 'Check-In: 23 November 2026 s/d Check-Out: 25 November 2026')
                && str_contains($html, 'M. Hafizd Elison dan Nur Fitrianto')
                && str_contains($html, 'Rp 1.200.000');
        });
    }

    /**
     * 16. Segmentasi PP (1/4): One Way hanya memiliki segmen departure & menolak segmen return.
     */
    public function test_16_one_way_passenger_has_single_departure_segment_and_rejects_return_segment(): void
    {
        // Form create renders simplified single-row dropdown with 1 option for One Way paxA and no dual panels
        $createResp = $this->actingAs($this->hrdUser)->get(route('travel.quotations.create', $this->inquiry));
        $createResp->assertOk();
        $createResp->assertSee("value=\"{$this->paxA->id}:departure\"", false);
        $createResp->assertSee('M. Hafizd Elison — (1471072709960021) — Jakarta → Aceh');
        $createResp->assertDontSee("value=\"{$this->paxA->id}:return\"", false);
        $createResp->assertDontSee('M. Hafizd Elison — (1471072709960021) — Aceh → Jakarta');
        $createResp->assertDontSee('SEGMEN 1: KEBERANGKATAN');
        $createResp->assertDontSee('SEGMEN 2: KEPULANGAN');

        // Reject when trying to submit a return segment via passenger_segment or explicit trip_segment for One Way
        $rejectResp = $this->actingAs($this->hrdUser)->post(route('travel.quotations.store', $this->inquiry), [
            'package_name' => 'Opsi Invalid OW Return',
            'valid_until' => now()->addHours(12)->format('Y-m-d H:i'),
            'services' => [
                [
                    'service_type' => 'flight',
                    'passenger_segment' => "{$this->paxA->id}:return",
                    'service_name' => 'Lion Air',
                    'flight_number' => 'JT-301',
                    'estimated_cost' => 1500000,
                ],
            ],
        ]);
        $rejectResp->assertSessionHasErrors('services.0.trip_segment');
        $this->assertDatabaseCount('vendor_quotation_packages', 0);

        // Valid single departure segment for One Way using simplified dropdown value
        $okResp = $this->actingAs($this->hrdUser)->post(route('travel.quotations.store', $this->inquiry), [
            'package_name' => 'Opsi Valid OW Segmen 1',
            'valid_until' => now()->addHours(12)->format('Y-m-d H:i'),
            'services' => [
                [
                    'service_type' => 'flight',
                    'passenger_segment' => "{$this->paxA->id}:departure",
                    'service_name' => 'Garuda Indonesia',
                    'flight_number' => 'GA-140',
                    'service_time' => '07:15 WIB',
                    'service_details' => 'Bagasi 20kg',
                    'estimated_cost' => 2400000,
                ],
            ],
        ]);
        $okResp->assertRedirect();

        $svc = VendorQuotationService::with('passengers')->firstOrFail();
        $this->assertSame('departure', $svc->trip_segment);
        $this->assertSame('GA-140', $svc->flight_number);
        $this->assertSame('2026-11-23', $svc->service_date?->toDateString());
        $this->assertSame([$this->paxA->id], $svc->passengers->pluck('id')->all());
    }

    /**
     * 17. Segmentasi PP (2/4): Penumpang PP menampilkan 2 opsi rute di dropdown, mendukung maskapai/jadwal/harga independen
     * per baris layanan, serta menolak > 1 penumpang per segmen kepulangan.
     */
    public function test_17_pp_passenger_supports_independent_departure_and_return_segments(): void
    {
        $this->paxB->update([
            'ticket_booking_plan' => 'pp',
            'origin' => 'Jakarta',
            'destination' => 'Surabaya',
            'departure_date' => '2026-11-24',
            'departure_time_window' => 'Pagi',
            'return_date' => '2026-11-28',
            'return_time_window' => 'Sore',
        ]);

        // Form shows simplified dropdown with 2 route options for PP passenger without Departure/Return labels or dual panels
        $createResp = $this->actingAs($this->hrdUser)->get(route('travel.quotations.create', $this->inquiry));
        $createResp->assertOk();
        $createResp->assertSee("value=\"{$this->paxB->id}:departure\"", false);
        $createResp->assertSee('Nur Fitrianto — (324455423533) — Jakarta → Surabaya');
        $createResp->assertSee("value=\"{$this->paxB->id}:return\"", false);
        $createResp->assertSee('Nur Fitrianto — (324455423533) — Surabaya → Jakarta');
        $createResp->assertDontSee('SEGMEN 1: KEBERANGKATAN');
        $createResp->assertDontSee('SEGMEN 2: KEPULANGAN');

        // Multi-passenger assignment on return segment must be rejected
        $multiReturnResp = $this->actingAs($this->hrdUser)->post(route('travel.quotations.store', $this->inquiry), [
            'package_name' => 'Opsi Invalid Multi Pax Return',
            'valid_until' => now()->addHours(12)->format('Y-m-d H:i'),
            'services' => [
                [
                    'service_type' => 'flight',
                    'trip_segment' => 'return',
                    'service_name' => 'Lion Air',
                    'passenger_ids' => [$this->paxA->id, $this->paxB->id],
                    'estimated_cost' => 1650000,
                ],
            ],
        ]);
        $multiReturnResp->assertSessionHasErrors('services.0.passenger_ids');

        // Store PP passenger (paxB) as two separate service rows selected via passenger_segment + OW passenger (paxA) + Shared Hotel
        $validResp = $this->actingAs($this->hrdUser)->post(route('travel.quotations.store', $this->inquiry), [
            'package_name' => 'Opsi PP Terpisah Lengkap',
            'valid_until' => now()->addHours(12)->format('Y-m-d H:i'),
            'services' => [
                [
                    'service_type' => 'flight',
                    'passenger_segment' => "{$this->paxA->id}:departure",
                    'service_name' => 'Garuda Indonesia',
                    'flight_number' => 'GA-142',
                    'service_time' => '06:30 WIB',
                    'estimated_cost' => 2300000,
                ],
                [
                    'service_type' => 'flight',
                    'passenger_segment' => "{$this->paxB->id}:departure",
                    'service_name' => 'Citilink',
                    'flight_number' => 'QG-901',
                    'service_time' => '08:00 WIB',
                    'service_details' => 'Berangkat via CGK T3',
                    'estimated_cost' => 1800000,
                ],
                [
                    'service_type' => 'flight',
                    'passenger_segment' => "{$this->paxB->id}:return",
                    'service_name' => 'Lion Air',
                    'flight_number' => 'JT-610',
                    'service_time' => '17:45 WIB',
                    'service_details' => 'Pulang via SUB T1',
                    'estimated_cost' => 1650000,
                ],
                [
                    'service_type' => 'hotel',
                    'service_name' => 'Hotel Santika Premiere',
                    'service_date' => '2026-11-24',
                    'service_end_date' => '2026-11-28',
                    'passenger_ids' => [$this->paxA->id, $this->paxB->id],
                    'estimated_cost' => 2000000,
                ],
            ],
        ]);
        $validResp->assertRedirect();

        $package = VendorQuotationPackage::firstOrFail();
        $this->assertEquals(7750000.0, (float) $package->total_estimated_cost);
        $this->assertCount(4, $package->services);

        $depB = $package->services()->where('service_name', 'Citilink')->firstOrFail();
        $retB = $package->services()->where('service_name', 'Lion Air')->firstOrFail();

        $this->assertSame('departure', $depB->trip_segment);
        $this->assertSame('QG-901', $depB->flight_number);
        $this->assertSame('2026-11-24', $depB->service_date?->toDateString());

        $this->assertSame('return', $retB->trip_segment);
        $this->assertSame('JT-610', $retB->flight_number);
        $this->assertSame('2026-11-28', $retB->service_date?->toDateString());

        // Review page shows grouped per-passenger segments, totals, and shared services
        $reviewResp = $this->actingAs($this->hrdUser)->get(route('travel.quotations.review', $this->inquiry));
        $reviewResp->assertOk();
        $reviewResp->assertSee('Rincian Tiket Per Penumpang');
        $reviewResp->assertSee('Citilink');
        $reviewResp->assertSee('QG-901');
        $reviewResp->assertSee('Lion Air');
        $reviewResp->assertSee('JT-610');
        $reviewResp->assertSee('Jakarta → Surabaya');
        $reviewResp->assertSee('Surabaya → Jakarta');
        $reviewResp->assertSee('Rp 3.450.000'); // paxB subtotal (1.800.000 + 1.650.000)
        $reviewResp->assertSee('Hotel Santika Premiere');
        $reviewResp->assertDontSee('HEADER_ORIGIN_WRONG');
        $reviewResp->assertDontSee('HEADER_DEST_WRONG');

        // Select package -> verify booking services inherit trip_segment & flight_number
        $this->actingAs($this->hrdUser)->post(route('travel.quotations.select', $package))->assertRedirect();
        $booking = TravelBooking::firstOrFail();
        $this->assertDatabaseHas('travel_booking_services', [
            'travel_booking_id' => $booking->id,
            'service_name' => 'Citilink',
            'trip_segment' => 'departure',
            'flight_number' => 'QG-901',
        ]);
        $this->assertDatabaseHas('travel_booking_services', [
            'travel_booking_id' => $booking->id,
            'service_name' => 'Lion Air',
            'trip_segment' => 'return',
            'flight_number' => 'JT-610',
        ]);

        // Booking detail shows both segments cleanly
        $bookingResp = $this->actingAs($this->hrdUser)->get(route('travel.bookings.show', $booking));
        $bookingResp->assertOk();
        $bookingResp->assertSee('Departure (Keberangkatan)');
        $bookingResp->assertSee('Return (Kepulangan)');
        $bookingResp->assertSee('QG-901');
        $bookingResp->assertSee('JT-610');
        $bookingResp->assertSee('Surabaya -&gt; Jakarta', false);
        $bookingResp->assertSee('24/11/2026');
        $bookingResp->assertSee('28/11/2026');
    }

    /**
     * 18. Segmentasi PP (3/4): Inquiry email & Final Booking Confirmation email menampilkan segmen terpisah & tanpa fallback header.
     */
    public function test_18_inquiry_and_final_confirmation_emails_render_pp_segments_without_header_fallback(): void
    {
        $this->paxB->update([
            'ticket_booking_plan' => 'pp',
            'origin' => 'Jakarta',
            'destination' => 'Surabaya',
            'departure_date' => '2026-11-24',
            'return_date' => '2026-11-28',
        ]);

        // Render inquiry email directly with real Inquiry model
        $this->inquiry->load('travelRequest.passengers.project', 'travelRequest.project', 'vendor');
        $inquiryHtml = view('emails.travel.inquiry', [
            'inquiry' => $this->inquiry,
            'travelRequest' => $this->inquiry->travelRequest,
        ])->render();

        $this->assertStringContainsString('Rincian Segmen Perjalanan Per Penumpang', $inquiryHtml);
        $this->assertStringContainsString('Segmen 1 &mdash; Keberangkatan (Departure)', $inquiryHtml);
        $this->assertStringContainsString('Segmen 2 &mdash; Kepulangan (Return)', $inquiryHtml);
        $this->assertStringContainsString('Surabaya &rarr; Jakarta', $inquiryHtml);
        $this->assertStringContainsString('dapat berbeda', $inquiryHtml);
        $this->assertStringNotContainsString('HEADER_ORIGIN_WRONG', $inquiryHtml);
        $this->assertStringNotContainsString('HEADER_DEST_WRONG', $inquiryHtml);
        $this->assertStringNotContainsString('31 Desember 2026', $inquiryHtml);

        // Submit segmented PP quotation, select, and send Final Booking Confirmation
        $this->actingAs($this->hrdUser)->post(route('travel.quotations.store', $this->inquiry), [
            'package_name' => 'Opsi Email Segmentasi PP',
            'valid_until' => now()->addHours(12)->format('Y-m-d H:i'),
            'services' => [
                [
                    'service_type' => 'flight',
                    'trip_segment' => 'departure',
                    'service_name' => 'Garuda Indonesia',
                    'flight_number' => 'GA-140',
                    'service_time' => '07:15 WIB',
                    'passenger_ids' => [$this->paxA->id],
                    'estimated_cost' => 2500000,
                ],
                [
                    'service_type' => 'flight',
                    'trip_segment' => 'departure',
                    'service_name' => 'Citilink',
                    'flight_number' => 'QG-901',
                    'service_time' => '08:00 WIB',
                    'passenger_ids' => [$this->paxB->id],
                    'estimated_cost' => 1800000,
                ],
                [
                    'service_type' => 'flight',
                    'trip_segment' => 'return',
                    'service_name' => 'Lion Air',
                    'flight_number' => 'JT-610',
                    'service_time' => '17:45 WIB',
                    'passenger_ids' => [$this->paxB->id],
                    'estimated_cost' => 1650000,
                ],
                [
                    'service_type' => 'hotel',
                    'service_name' => 'Hotel Santika',
                    'service_date' => '2026-11-24',
                    'service_end_date' => '2026-11-28',
                    'passenger_ids' => [$this->paxA->id, $this->paxB->id],
                    'estimated_cost' => 1500000,
                ],
            ],
        ])->assertRedirect();

        $package = VendorQuotationPackage::firstOrFail();
        $this->actingAs($this->hrdUser)->post(route('travel.quotations.select', $package))->assertRedirect();
        $booking = TravelBooking::firstOrFail();

        Http::fake([
            'https://login.microsoftonline.com/*' => Http::response(['access_token' => 'tok'], 200),
            'https://graph.microsoft.com/v1.0/users/*/messages/*' => Http::response([], 202),
            'https://graph.microsoft.com/v1.0/users/*/messages*' => Http::response(['id' => 'draft-test-5', 'conversationId' => 'conv-test-5'], 201),
            'https://graph.microsoft.com/v1.0/users/*/sendMail' => Http::response([], 202),
        ]);

        $this->actingAs($this->hrdUser)->post(route('travel.bookings.send-final-confirmation', $booking))->assertRedirect();

        Http::assertSent(function (HttpRequest $request) {
            if (!str_contains($request->url(), 'sendMail') && !str_contains($request->url(), '/messages')) {
                return false;
            }
            $data = $request->data();
            $msg = $data['message'] ?? $data;
            $html = $msg['body']['content'] ?? '';

            return str_contains($html, 'Departure (Keberangkatan)')
                && str_contains($html, 'Return (Kepulangan)')
                && str_contains($html, 'Citilink')
                && str_contains($html, 'QG-901')
                && str_contains($html, 'Lion Air')
                && str_contains($html, 'JT-610')
                && str_contains($html, 'Jakarta → Surabaya')
                && str_contains($html, 'Surabaya → Jakarta')
                && str_contains($html, 'Subtotal Penumpang: Rp 3.450.000')
                && !str_contains($html, 'HEADER_ORIGIN_WRONG')
                && !str_contains($html, '31 Desember 2026');
        });
    }

    /**
     * 19. Segmentasi PP (4/4): Return Booking Modal menyimpan trip_segment='return' & flight_number dan memisahkan dari departure.
     */
    public function test_19_return_booking_stores_return_segment_and_flight_number_without_altering_departure(): void
    {
        $this->actingAs($this->hrdUser)->post(route('travel.quotations.store', $this->inquiry), [
            'package_name' => 'Opsi OW Awal',
            'valid_until' => now()->addHours(12)->format('Y-m-d H:i'),
            'services' => [
                [
                    'service_type' => 'flight',
                    'trip_segment' => 'departure',
                    'service_name' => 'Garuda Indonesia',
                    'flight_number' => 'GA-140',
                    'passenger_ids' => [$this->paxA->id],
                    'estimated_cost' => 2500000,
                ],
            ],
        ])->assertRedirect();

        $package = VendorQuotationPackage::firstOrFail();
        $this->actingAs($this->hrdUser)->post(route('travel.quotations.select', $package))->assertRedirect();
        $depBooking = TravelBooking::where('booking_type', 'departure')->firstOrFail();

        $showResp = $this->actingAs($this->hrdUser)->get(route('travel.requests.show', $this->travelRequest));
        $showResp->assertOk();
        $showResp->assertSee('name="flight_number"', false);

        $resp = $this->actingAs($this->hrdUser)->post(route('travel.requests.return-booking', $this->travelRequest), [
            'origin' => 'Aceh',
            'destination' => 'Jakarta',
            'return_date' => '2026-12-05',
            'service_type' => 'flight',
            'service_name' => 'Batik Air',
            'flight_number' => 'ID-6801',
            'service_time' => '19:20 WIB',
            'actual_cost' => 1950000,
            'passenger_ids' => [$this->paxA->id],
        ]);
        $resp->assertRedirect();

        $retBooking = TravelBooking::where('booking_type', 'return')->firstOrFail();
        $this->assertNotEquals($depBooking->id, $retBooking->id);

        $this->assertDatabaseHas('travel_booking_services', [
            'travel_booking_id' => $retBooking->id,
            'trip_segment' => 'return',
            'service_name' => 'Batik Air',
            'flight_number' => 'ID-6801',
        ]);

        // Departure booking remains intact with original departure flight_number
        $this->assertDatabaseHas('travel_booking_services', [
            'travel_booking_id' => $depBooking->id,
            'trip_segment' => 'departure',
            'service_name' => 'Garuda Indonesia',
            'flight_number' => 'GA-140',
        ]);
    }
}
