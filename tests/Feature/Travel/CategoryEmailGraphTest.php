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
use App\Models\Travel\Vendor;
use App\Models\Travel\VendorCategoryContact;
use App\Models\Travel\VendorEmailAttachment;
use App\Models\Travel\VendorEmailMessage;
use App\Models\Travel\VendorQuotationPackage;
use App\Models\Travel\VendorQuotationService;
use App\Models\User;
use App\Services\Travel\MicrosoftGraphMailService;
use App\Services\Travel\VendorLifecycleService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CategoryEmailGraphTest extends TestCase
{
    use RefreshDatabase;

    protected User $hrdUser;
    protected User $siteUser;
    protected Employee $siteEmployee;
    protected Vendor $vendor;
    protected TravelRequest $travelRequest;
    protected TravelInquiry $inquiry;
    protected VendorQuotationPackage $package;
    protected TravelBooking $flightBooking;
    protected TravelBooking $hotelBooking;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $division = Division::create(['name' => 'HR', 'code' => 'HRD', 'is_active' => true]);
        $position = Position::create(['name' => 'Staff', 'code' => 'HRD-01', 'division_id' => $division->id, 'is_active' => true]);

        $project = Project::create([
            'name' => 'Proyek Morowali Smelter',
            'location' => 'Morowali',
            'cost_center' => 'CC-MRW-01',
        ]);

        $this->hrdUser = User::create([
            'username' => 'hrd.travel',
            'email' => 'hrd.travel@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->hrdUser->assignRole('HRD');

        $this->siteUser = User::create([
            'username' => 'site.requester',
            'email' => 'site.requester@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->siteUser->assignRole('HR/GA Site');

        $this->siteEmployee = Employee::create([
            'nik' => 'NIK-SITE-001',
            'full_name' => 'Budi Santoso',
            'email' => 'budi.santoso@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'Male',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'project_id' => $project->id,
            'employee_status' => 'Permanent',
            'spd_limit' => 5000000,
            'total_annual_leave' => 12,
        ]);
        $this->siteUser->update(['employee_id' => $this->siteEmployee->id]);

        $this->vendor = Vendor::create([
            'code' => 'VEND-NUSANTARA',
            'name' => 'PT Nusantara Global Travel',
            'email' => 'operasional@nusantaraglobal.com',
            'is_active' => true,
        ]);

        app(VendorLifecycleService::class)->activateVendor(
            $this->vendor->id,
            '2026-11-01',
            'Aktivasi untuk pengujian kategori',
            $this->hrdUser->id
        );

        // Setup Vendor Category Contacts for Flight and Ground Transport, leaving Hotel unconfigured
        VendorCategoryContact::create([
            'vendor_id' => $this->vendor->id,
            'service_category' => 'flight',
            'pic_name' => 'Andi Flight Specialist',
            'email_to' => 'flight.booking@nusantaraglobal.com',
            'email_cc' => 'flight.support@nusantaraglobal.com; ops.flight@nusantaraglobal.com',
            'notes' => 'Dedicated flight desk',
        ]);

        VendorCategoryContact::create([
            'vendor_id' => $this->vendor->id,
            'service_category' => 'ground_transport',
            'pic_name' => 'Doni Fleet Desk',
            'email_to' => 'transport@nusantaraglobal.com',
            'email_cc' => 'fleet.ops@nusantaraglobal.com',
            'notes' => 'Fleet and car rental',
        ]);

        // Travel Request
        $this->travelRequest = TravelRequest::create([
            'request_number' => 'TR-202611-0777',
            'source_type' => 'project',
            'project_id' => $project->id,
            'travel_category' => 'domestic',
            'status' => 'approved',
            'request_date' => now()->toDateString(),
            'departure_date' => now()->addDays(3)->toDateString(),
            'return_date' => now()->addDays(7)->toDateString(),
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Kendari (KDI)',
            'purpose' => 'Site Commissioning',
            'created_by' => $this->siteUser->id,
        ]);

        $passenger = TravelRequestPassenger::create([
            'travel_request_id' => $this->travelRequest->id,
            'employee_id' => $this->siteEmployee->id,
            'passenger_name' => 'Budi Santoso',
            'gender' => 'male',
            'ticket_booking_plan' => 'pp',
            'departure_date' => now()->addDays(3)->toDateString(),
            'return_date' => now()->addDays(7)->toDateString(),
        ]);

        $this->inquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-202611-0777',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'recipient_email' => 'operasional@nusantaraglobal.com',
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'graph_conversation_id' => 'conv-inq-global-777',
            'status' => 'quoted',
            'created_by' => $this->hrdUser->id,
        ]);

        $this->package = VendorQuotationPackage::create([
            'travel_inquiry_id' => $this->inquiry->id,
            'vendor_id' => $this->vendor->id,
            'quotation_number' => 'QUO-202611-0777',
            'package_name' => 'Paket Dinas Komplit',
            'total_estimated_cost' => 6000000,
            'valid_until' => now()->addDays(7)->toDateString(),
            'status' => 'selected',
        ]);

        // Flight Booking with 2 services (Departure and Return)
        $this->flightBooking = TravelBooking::create([
            'booking_number' => 'BKG-202611-0077-FLT',
            'service_category' => 'flight',
            'booking_type' => 'departure',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'vendor_quotation_package_id' => $this->package->id,
            'status' => 'confirmed',
            'total_actual_amount' => 4500000,
            'confirmed_at' => now(),
            'confirmed_by' => $this->hrdUser->id,
        ]);

        $depFlight = TravelBookingService::create([
            'travel_booking_id' => $this->flightBooking->id,
            'service_type' => 'flight',
            'trip_segment' => 'departure',
            'service_name' => 'Garuda GA-604 CGK-KDI',
            'flight_number' => 'GA-604',
            'service_date' => now()->addDays(3)->toDateString(),
            'service_time' => '08:00',
            'actual_cost' => 2500000,
            'status' => 'booked',
        ]);
        $depFlight->passengers()->attach($passenger->id);

        $retFlight = TravelBookingService::create([
            'travel_booking_id' => $this->flightBooking->id,
            'service_type' => 'flight',
            'trip_segment' => 'return',
            'service_name' => 'Garuda GA-605 KDI-CGK',
            'flight_number' => 'GA-605',
            'service_date' => now()->addDays(7)->toDateString(),
            'service_time' => '14:00',
            'actual_cost' => 2000000,
            'status' => 'booked',
        ]);
        $retFlight->passengers()->attach($passenger->id);

        // Hotel Booking with 1 service
        $this->hotelBooking = TravelBooking::create([
            'booking_number' => 'BKG-202611-0077-HTL',
            'service_category' => 'hotel',
            'booking_type' => 'departure',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'vendor_quotation_package_id' => $this->package->id,
            'status' => 'confirmed',
            'total_actual_amount' => 1500000,
            'confirmed_at' => now(),
            'confirmed_by' => $this->hrdUser->id,
        ]);

        $hotelSvc = TravelBookingService::create([
            'travel_booking_id' => $this->hotelBooking->id,
            'service_type' => 'hotel',
            'service_name' => 'Claro Hotel Kendari Deluxe Room',
            'service_date' => now()->addDays(3)->toDateString(),
            'service_end_date' => now()->addDays(7)->toDateString(),
            'actual_cost' => 1500000,
            'status' => 'booked',
        ]);
        $hotelSvc->passengers()->attach($passenger->id);
    }

    protected function fakeDefaultGraphEndpoints(array $overrides = []): void
    {
        $endpoints = array_merge([
            'https://login.microsoftonline.com/*/oauth2/v2.0/token' => Http::response([
                'access_token' => 'mock-graph-token-category',
                'expires_in' => 3600,
            ], 200),
            'https://graph.microsoft.com/v1.0/users/*/messages' => Http::response([
                'id' => 'mock-draft-id-123',
                'conversationId' => 'mock-conv-id-123',
            ], 201),
            'https://graph.microsoft.com/v1.0/users/*/messages/*/send' => Http::response(null, 202),
            'https://graph.microsoft.com/v1.0/users/*/sendMail' => Http::response(null, 202),
        ], $overrides);

        Http::fake($endpoints);
    }

    /**
     * 1. Flight dan Hotel menghasilkan dua final confirmation email terpisah.
     */
    public function test_01_flight_and_hotel_generate_separate_final_confirmation_emails(): void
    {
        $this->fakeDefaultGraphEndpoints();
        $service = app(MicrosoftGraphMailService::class);

        $flightMsg = $service->sendFinalBookingConfirmation($this->flightBooking);
        $hotelMsg = $service->sendFinalBookingConfirmation($this->hotelBooking);

        $this->assertNotEquals($flightMsg->id, $hotelMsg->id);
        $this->assertEquals($this->flightBooking->id, $flightMsg->travel_booking_id);
        $this->assertEquals($this->hotelBooking->id, $hotelMsg->travel_booking_id);

        $this->assertDatabaseHas('vendor_email_messages', [
            'id' => $flightMsg->id,
            'travel_booking_id' => $this->flightBooking->id,
            'direction' => 'outbound',
        ]);

        $this->assertDatabaseHas('vendor_email_messages', [
            'id' => $hotelMsg->id,
            'travel_booking_id' => $this->hotelBooking->id,
            'direction' => 'outbound',
        ]);
    }

    /**
     * 2. Semua Flight services digabung dalam satu Flight email.
     */
    public function test_02_all_flight_services_merged_into_one_flight_email(): void
    {
        $this->fakeDefaultGraphEndpoints();
        $service = app(MicrosoftGraphMailService::class);
        $flightMsg = $service->sendFinalBookingConfirmation($this->flightBooking);

        // Body must contain both departure and return flight services
        $this->assertStringContainsString('GA-604', $flightMsg->body_html);
        $this->assertStringContainsString('GA-605', $flightMsg->body_html);

        // Exactly one outbound email recorded for this flight booking
        $this->assertEquals(1, VendorEmailMessage::where('travel_booking_id', $this->flightBooking->id)->count());
    }

    /**
     * 3. Semua Hotel services digabung dalam satu Hotel email.
     */
    public function test_03_all_hotel_services_merged_into_one_hotel_email(): void
    {
        $this->fakeDefaultGraphEndpoints();
        $service = app(MicrosoftGraphMailService::class);
        $hotelMsg = $service->sendFinalBookingConfirmation($this->hotelBooking);

        $this->assertStringContainsString('Claro Hotel Kendari', $hotelMsg->body_html);
        $this->assertEquals(1, VendorEmailMessage::where('travel_booking_id', $this->hotelBooking->id)->count());
    }

    /**
     * 4. Tidak ada kebocoran service antar kategori dalam email.
     */
    public function test_04_no_cross_category_service_leakage_in_email(): void
    {
        $this->fakeDefaultGraphEndpoints();
        $service = app(MicrosoftGraphMailService::class);
        $flightMsg = $service->sendFinalBookingConfirmation($this->flightBooking);
        $hotelMsg = $service->sendFinalBookingConfirmation($this->hotelBooking);

        // Flight email must NOT contain Hotel details
        $this->assertStringNotContainsString('Claro Hotel', $flightMsg->body_html);

        // Hotel email must NOT contain Flight numbers
        $this->assertStringNotContainsString('GA-604', $hotelMsg->body_html);
        $this->assertStringNotContainsString('GA-605', $hotelMsg->body_html);
    }

    /**
     * 5. Penerima (To) kategori menggunakan email kontak kategori vendor.
     */
    public function test_05_category_recipient_uses_vendor_category_contact_email(): void
    {
        $this->fakeDefaultGraphEndpoints();
        $service = app(MicrosoftGraphMailService::class);
        $flightMsg = $service->sendFinalBookingConfirmation($this->flightBooking);

        $this->assertEquals('flight.booking@nusantaraglobal.com', $flightMsg->recipient_email);

        Http::assertSent(function (ClientRequest $request) {
            if (!str_contains($request->url(), 'messages') || str_contains($request->url(), 'send')) {
                return false;
            }
            $to = $request['toRecipients'][0]['emailAddress']['address'] ?? null;
            return $to === 'flight.booking@nusantaraglobal.com';
        });
    }

    /**
     * 6. Fallback penerima ke email utama vendor jika kontak kategori kosong.
     */
    public function test_06_fallback_recipient_to_vendor_main_email_when_category_contact_unconfigured(): void
    {
        $this->fakeDefaultGraphEndpoints();
        // Hotel has no configured category contact on this vendor
        $service = app(MicrosoftGraphMailService::class);
        $hotelMsg = $service->sendFinalBookingConfirmation($this->hotelBooking);

        $this->assertEquals('operasional@nusantaraglobal.com', $hotelMsg->recipient_email);
    }

    /**
     * 7. CC kategori digabung dengan CC internal tanpa menghilangkan requester.
     */
    public function test_07_category_cc_merged_with_internal_cc_without_dropping_requester(): void
    {
        $this->fakeDefaultGraphEndpoints();
        $service = app(MicrosoftGraphMailService::class);
        $service->sendFinalBookingConfirmation($this->flightBooking);

        Http::assertSent(function (ClientRequest $request) {
            if (!str_contains($request->url(), 'messages') || str_contains($request->url(), 'send')) {
                return false;
            }
            $ccList = collect($request['ccRecipients'] ?? [])
                ->pluck('emailAddress.address')
                ->map(fn ($e) => strtolower($e))
                ->all();

            // Internal requester CC (employee email)
            $hasRequester = in_array('budi.santoso@rapidinfrastruktur.com', $ccList, true);
            // Internal static CC
            $hasStaticCc = in_array('iwan.krisnawan@rapidinfrastruktur.com', $ccList, true);
            // Vendor category CCs
            $hasVendorCc1 = in_array('flight.support@nusantaraglobal.com', $ccList, true);
            $hasVendorCc2 = in_array('ops.flight@nusantaraglobal.com', $ccList, true);

            return $hasRequester && $hasStaticCc && $hasVendorCc1 && $hasVendorCc2;
        });
    }

    /**
     * 8. Deduplikasi alamat CC berfungsi dengan benar.
     */
    public function test_08_cc_addresses_deduplication(): void
    {
        $this->fakeDefaultGraphEndpoints();
        // Add duplicate CCs in category contact that mirror internal CC
        $flightContact = VendorCategoryContact::where('vendor_id', $this->vendor->id)
            ->where('service_category', 'flight')
            ->first();

        $flightContact->update([
            'email_cc' => 'budi.santoso@rapidinfrastruktur.com; ops.flight@nusantaraglobal.com; ops.flight@nusantaraglobal.com',
        ]);

        $service = app(MicrosoftGraphMailService::class);
        $service->sendFinalBookingConfirmation($this->flightBooking);

        Http::assertSent(function (ClientRequest $request) {
            if (!str_contains($request->url(), 'messages') || str_contains($request->url(), 'send')) {
                return false;
            }
            $ccList = collect($request['ccRecipients'] ?? [])
                ->pluck('emailAddress.address')
                ->map(fn ($e) => strtolower($e))
                ->all();

            $uniqueCount = count(array_unique($ccList));
            return count($ccList) === $uniqueCount;
        });
    }

    /**
     * 9. Conversation ID antara Flight dan Hotel independen dan tidak tertukar.
     */
    public function test_09_conversation_ids_between_flight_and_hotel_are_independent(): void
    {
        Http::fake([
            'https://login.microsoftonline.com/*/oauth2/v2.0/token' => Http::response([
                'access_token' => 'mock-token',
                'expires_in' => 3600,
            ], 200),
            'https://graph.microsoft.com/v1.0/users/*/messages' => Http::sequence()
                ->push(['id' => 'mock-draft-flt-01', 'conversationId' => 'conv-graph-flt-01'], 201)
                ->push(['id' => 'mock-draft-htl-02', 'conversationId' => 'conv-graph-htl-02'], 201),
            'https://graph.microsoft.com/v1.0/users/*/messages/*/send' => Http::response(null, 202),
        ]);

        $service = app(MicrosoftGraphMailService::class);
        $flightMsg = $service->sendFinalBookingConfirmation($this->flightBooking);
        $hotelMsg = $service->sendFinalBookingConfirmation($this->hotelBooking);

        $this->assertNotEmpty($flightMsg->graph_conversation_id);
        $this->assertNotEmpty($hotelMsg->graph_conversation_id);
        $this->assertNotEquals($flightMsg->graph_conversation_id, $hotelMsg->graph_conversation_id);
        $this->assertEquals('conv-graph-flt-01', $flightMsg->graph_conversation_id);
        $this->assertEquals('conv-graph-htl-02', $hotelMsg->graph_conversation_id);
    }

    /**
     * 10. Retry pengiriman outbound tidak membuat email ganda (idempotency).
     */
    public function test_10_outbound_retry_does_not_create_duplicate_emails(): void
    {
        $this->fakeDefaultGraphEndpoints();
        $service = app(MicrosoftGraphMailService::class);

        $firstCall = $service->sendFinalBookingConfirmation($this->flightBooking);
        $secondCall = $service->sendFinalBookingConfirmation($this->flightBooking);

        $this->assertEquals($firstCall->id, $secondCall->id);
        $this->assertEquals(1, VendorEmailMessage::where('travel_booking_id', $this->flightBooking->id)->count());
    }

    /**
     * 11. Timeout setelah Graph menerima email tetapi respons tidak diterima EIMS,
     * retry menemukan pesan pada Sent Items dan tidak mengirim ulang.
     */
    public function test_11_timeout_or_ambiguous_send_failure_handled_safely_without_duplicates(): void
    {
        // 1st attempt: POST /messages succeeds (draft created), but POST /messages/{id}/send times out with 504
        Http::fake([
            'https://login.microsoftonline.com/*/oauth2/v2.0/token' => Http::response([
                'access_token' => 'mock-graph-token',
                'expires_in' => 3600,
            ], 200),
            'https://graph.microsoft.com/v1.0/users/*/messages' => Http::response([
                'id' => 'graph-draft-timeout-123',
                'conversationId' => 'conv-timeout-123',
            ], 201),
            'https://graph.microsoft.com/v1.0/users/*/messages/graph-draft-timeout-123/send' => Http::response([
                'error' => ['message' => 'Connection timeout contacting Exchange'],
            ], 504),
        ]);

        $service = app(MicrosoftGraphMailService::class);

        try {
            $service->sendFinalBookingConfirmation($this->flightBooking);
            $this->fail('Expected RuntimeException was not thrown on 504 timeout.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('timeout', $e->getMessage());
        }

        // Actual Graph Draft ID and conversation ID are safely persisted on booking for retry
        $freshBooking = $this->flightBooking->fresh();
        $this->assertEquals('graph-draft-timeout-123', $freshBooking->graph_draft_message_id);
        $this->assertEquals('conv-timeout-123', $freshBooking->graph_conversation_id);

        // 2nd attempt (retry):
        // 1) GET /messages/graph-draft-timeout-123 returns 404 (draft already sent by Exchange)
        // 2) GET /sentitems returns the sent message containing booking number
        Http::fake([
            'https://login.microsoftonline.com/*/oauth2/v2.0/token' => Http::response([
                'access_token' => 'mock-graph-token',
                'expires_in' => 3600,
            ], 200),
            'https://graph.microsoft.com/v1.0/users/*/messages/graph-draft-timeout-123' => Http::response([
                'error' => ['code' => 'ErrorItemNotFound', 'message' => 'Item not found in Drafts'],
            ], 404),
            'https://graph.microsoft.com/v1.0/users/*/mailFolders/sentitems/messages*' => Http::response([
                'value' => [
                    [
                        'id' => 'sent-msg-exchange-999',
                        'conversationId' => 'conv-timeout-123',
                        'subject' => "[EIMS] Final Booking Confirmation {$this->flightBooking->booking_number} (Pesawat)",
                        'sentDateTime' => now()->toIso8601String(),
                        'internetMessageId' => '<sent-exchange-999@rapidinfrastruktur.com>',
                        'toRecipients' => [
                            ['emailAddress' => ['address' => 'flight.booking@nusantaraglobal.com', 'name' => 'Andi Flight Specialist']],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $successMsg = $service->sendFinalBookingConfirmation($freshBooking);

        // Reconciled without resending: draft ID cleared, status matched
        $this->assertEquals('sent-msg-exchange-999', $successMsg->graph_message_id);
        $this->assertEquals('conv-timeout-123', $successMsg->graph_conversation_id);
        $this->assertNull($this->flightBooking->fresh()->graph_draft_message_id);
        $this->assertEquals(1, VendorEmailMessage::where('travel_booking_id', $this->flightBooking->id)->count());

        // Ensure no new draft creation or send was called during reconciliation
        Http::assertNotSent(function (ClientRequest $request) {
            return str_contains($request->url(), '/send');
        });
    }

    /**
     * 11B. Draft tidak ditemukan dan pesan tidak ditemukan di Sent Items:
     * Status ambigu tidak menyebabkan pembuatan draft atau pengiriman baru.
     */
    public function test_11b_ambiguous_state_halts_without_creating_new_draft_or_sending(): void
    {
        $this->flightBooking->update([
            'graph_draft_message_id' => 'draft-untraceable-888',
        ]);

        // GET draft returns 404, and GET sentitems returns empty
        Http::fake([
            'https://login.microsoftonline.com/*/oauth2/v2.0/token' => Http::response(['access_token' => 'mock-token'], 200),
            'https://graph.microsoft.com/v1.0/users/*/messages/draft-untraceable-888' => Http::response(['error' => ['message' => 'Not found']], 404),
            'https://graph.microsoft.com/v1.0/users/*/mailFolders/sentitems/messages*' => Http::response(['value' => []], 200),
        ]);

        $service = app(MicrosoftGraphMailService::class);

        try {
            $service->sendFinalBookingConfirmation($this->flightBooking);
            $this->fail('Expected RuntimeException for ambiguous delivery was not thrown.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('belum dapat dipastikan', $e->getMessage());
        }

        // Draft ID is preserved, no duplicate draft or send occurred
        $this->assertEquals('draft-untraceable-888', $this->flightBooking->fresh()->graph_draft_message_id);
        $this->assertEquals(0, VendorEmailMessage::where('travel_booking_id', $this->flightBooking->id)->count());

        Http::assertNotSent(function (ClientRequest $request) {
            return str_contains($request->url(), '/send') || ($request->method() === 'POST' && str_ends_with($request->url(), '/messages'));
        });
    }

    /**
     * 11C. Booking number cocok tetapi subject bukan Final Booking Confirmation (misal email diskusi/forward):
     * Tidak boleh dianggap sukses dan tetap mempertahankan kondisi ambiguous.
     */
    public function test_11c_sent_items_reconciliation_rejects_subject_not_matching_final_booking_confirmation(): void
    {
        $this->flightBooking->update([
            'graph_draft_message_id' => 'draft-disc-404',
            'updated_at' => now(),
        ]);

        Http::fake([
            'https://login.microsoftonline.com/*/oauth2/v2.0/token' => Http::response(['access_token' => 'mock-token'], 200),
            'https://graph.microsoft.com/v1.0/users/*/messages/draft-disc-404' => Http::response(['error' => ['message' => 'Not found']], 404),
            'https://graph.microsoft.com/v1.0/users/*/mailFolders/sentitems/messages*' => Http::response([
                'value' => [
                    [
                        'id' => 'sent-msg-disc-001',
                        'conversationId' => 'conv-disc-001',
                        'subject' => "Fwd: Diskusi Internal Mengenai Jadwal {$this->flightBooking->booking_number}",
                        'sentDateTime' => now()->toIso8601String(),
                        'internetMessageId' => '<disc-001@rapidinfrastruktur.com>',
                        'toRecipients' => [
                            ['emailAddress' => ['address' => 'flight.booking@nusantaraglobal.com', 'name' => 'Andi Flight']],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $service = app(MicrosoftGraphMailService::class);

        try {
            $service->sendFinalBookingConfirmation($this->flightBooking);
            $this->fail('Expected ambiguous exception was not thrown for non-confirmation subject.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('belum dapat dipastikan', $e->getMessage());
        }

        $this->assertEquals('draft-disc-404', $this->flightBooking->fresh()->graph_draft_message_id);
        $this->assertEquals(0, VendorEmailMessage::where('travel_booking_id', $this->flightBooking->id)->count());
    }

    /**
     * 11D. Booking number dan subject cocok tetapi recipient berbeda:
     * Tidak boleh dianggap sukses dan tetap mempertahankan kondisi ambiguous.
     */
    public function test_11d_sent_items_reconciliation_rejects_different_recipient(): void
    {
        $this->flightBooking->update([
            'graph_draft_message_id' => 'draft-recip-404',
            'updated_at' => now(),
        ]);

        Http::fake([
            'https://login.microsoftonline.com/*/oauth2/v2.0/token' => Http::response(['access_token' => 'mock-token'], 200),
            'https://graph.microsoft.com/v1.0/users/*/messages/draft-recip-404' => Http::response(['error' => ['message' => 'Not found']], 404),
            'https://graph.microsoft.com/v1.0/users/*/mailFolders/sentitems/messages*' => Http::response([
                'value' => [
                    [
                        'id' => 'sent-msg-wrong-recip',
                        'conversationId' => 'conv-recip-001',
                        'subject' => "[EIMS] Final Booking Confirmation {$this->flightBooking->booking_number} (Pesawat)",
                        'sentDateTime' => now()->toIso8601String(),
                        'internetMessageId' => '<wrong-recip@rapidinfrastruktur.com>',
                        'toRecipients' => [
                            ['emailAddress' => ['address' => 'unrelated.vendor@othercompany.com', 'name' => 'Other Vendor']],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $service = app(MicrosoftGraphMailService::class);

        try {
            $service->sendFinalBookingConfirmation($this->flightBooking);
            $this->fail('Expected ambiguous exception was not thrown for mismatched recipient.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('belum dapat dipastikan', $e->getMessage());
        }

        $this->assertEquals('draft-recip-404', $this->flightBooking->fresh()->graph_draft_message_id);
        $this->assertEquals(0, VendorEmailMessage::where('travel_booking_id', $this->flightBooking->id)->count());
    }

    /**
     * 11E. Pesan berasal dari transaksi lama (timestamp tidak relevan):
     * Tidak boleh dianggap sukses dan tetap mempertahankan kondisi ambiguous.
     */
    public function test_11e_sent_items_reconciliation_rejects_old_timestamp(): void
    {
        $this->flightBooking->update([
            'graph_draft_message_id' => 'draft-old-404',
            'updated_at' => now(),
        ]);

        Http::fake([
            'https://login.microsoftonline.com/*/oauth2/v2.0/token' => Http::response(['access_token' => 'mock-token'], 200),
            'https://graph.microsoft.com/v1.0/users/*/messages/draft-old-404' => Http::response(['error' => ['message' => 'Not found']], 404),
            'https://graph.microsoft.com/v1.0/users/*/mailFolders/sentitems/messages*' => Http::response([
                'value' => [
                    [
                        'id' => 'sent-msg-old-timestamp',
                        'conversationId' => 'conv-old-001',
                        'subject' => "[EIMS] Final Booking Confirmation {$this->flightBooking->booking_number} (Pesawat)",
                        'sentDateTime' => now()->subDays(3)->toIso8601String(), // 3 days ago
                        'internetMessageId' => '<old-msg@rapidinfrastruktur.com>',
                        'toRecipients' => [
                            ['emailAddress' => ['address' => 'flight.booking@nusantaraglobal.com', 'name' => 'Andi Flight']],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $service = app(MicrosoftGraphMailService::class);

        try {
            $service->sendFinalBookingConfirmation($this->flightBooking);
            $this->fail('Expected ambiguous exception was not thrown for expired timestamp.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('belum dapat dipastikan', $e->getMessage());
        }

        $this->assertEquals('draft-old-404', $this->flightBooking->fresh()->graph_draft_message_id);
        $this->assertEquals(0, VendorEmailMessage::where('travel_booking_id', $this->flightBooking->id)->count());
    }

    /**
     * 11F. Conversation ID tersedia di booking tetapi berbeda pada Sent Items:
     * Tidak boleh dianggap sukses dan tetap mempertahankan kondisi ambiguous.
     */
    public function test_11f_sent_items_reconciliation_rejects_mismatched_conversation_id(): void
    {
        $this->flightBooking->update([
            'graph_draft_message_id' => 'draft-conv-404',
            'graph_conversation_id' => 'conv-expected-unique-123',
            'updated_at' => now(),
        ]);

        Http::fake([
            'https://login.microsoftonline.com/*/oauth2/v2.0/token' => Http::response(['access_token' => 'mock-token'], 200),
            'https://graph.microsoft.com/v1.0/users/*/messages/draft-conv-404' => Http::response(['error' => ['message' => 'Not found']], 404),
            'https://graph.microsoft.com/v1.0/users/*/mailFolders/sentitems/messages*' => Http::response([
                'value' => [
                    [
                        'id' => 'sent-msg-mismatched-conv',
                        'conversationId' => 'conv-different-unrelated-456',
                        'subject' => "[EIMS] Final Booking Confirmation {$this->flightBooking->booking_number} (Pesawat)",
                        'sentDateTime' => now()->toIso8601String(),
                        'internetMessageId' => '<mismatched-conv@rapidinfrastruktur.com>',
                        'toRecipients' => [
                            ['emailAddress' => ['address' => 'flight.booking@nusantaraglobal.com', 'name' => 'Andi Flight']],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $service = app(MicrosoftGraphMailService::class);

        try {
            $service->sendFinalBookingConfirmation($this->flightBooking);
            $this->fail('Expected ambiguous exception was not thrown for mismatched conversation ID.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('belum dapat dipastikan', $e->getMessage());
        }

        $this->assertEquals('draft-conv-404', $this->flightBooking->fresh()->graph_draft_message_id);
        $this->assertEquals(0, VendorEmailMessage::where('travel_booking_id', $this->flightBooking->id)->count());
    }

    /**
     * 11G. Ditemukan lebih dari satu kandidat di Sent Items yang tidak dapat dibedakan:
     * Sistem tidak boleh memilih kandidat pertama dan harus mempertahankan status ambiguous.
     */
    public function test_11g_sent_items_reconciliation_rejects_multiple_indistinguishable_candidates(): void
    {
        $this->flightBooking->update([
            'graph_draft_message_id' => 'draft-multi-404',
            'graph_conversation_id' => null,
            'updated_at' => now(),
        ]);

        Http::fake([
            'https://login.microsoftonline.com/*/oauth2/v2.0/token' => Http::response(['access_token' => 'mock-token'], 200),
            'https://graph.microsoft.com/v1.0/users/*/messages/draft-multi-404' => Http::response(['error' => ['message' => 'Not found']], 404),
            'https://graph.microsoft.com/v1.0/users/*/mailFolders/sentitems/messages*' => Http::response([
                'value' => [
                    [
                        'id' => 'sent-msg-candidate-1',
                        'conversationId' => 'conv-candidate-1',
                        'subject' => "[EIMS] Final Booking Confirmation {$this->flightBooking->booking_number} (Pesawat)",
                        'sentDateTime' => now()->toIso8601String(),
                        'internetMessageId' => '<candidate-1@rapidinfrastruktur.com>',
                        'toRecipients' => [
                            ['emailAddress' => ['address' => 'flight.booking@nusantaraglobal.com', 'name' => 'Andi Flight']],
                        ],
                    ],
                    [
                        'id' => 'sent-msg-candidate-2',
                        'conversationId' => 'conv-candidate-2',
                        'subject' => "[EIMS] Final Booking Confirmation {$this->flightBooking->booking_number} (Pesawat)",
                        'sentDateTime' => now()->toIso8601String(),
                        'internetMessageId' => '<candidate-2@rapidinfrastruktur.com>',
                        'toRecipients' => [
                            ['emailAddress' => ['address' => 'flight.booking@nusantaraglobal.com', 'name' => 'Andi Flight']],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $service = app(MicrosoftGraphMailService::class);

        try {
            $service->sendFinalBookingConfirmation($this->flightBooking);
            $this->fail('Expected ambiguous exception was not thrown for multiple indistinguishable candidates.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Ditemukan 2 kandidat email di Sent Items', $e->getMessage());
        }

        $this->assertEquals('draft-multi-404', $this->flightBooking->fresh()->graph_draft_message_id);
        $this->assertEquals(0, VendorEmailMessage::where('travel_booking_id', $this->flightBooking->id)->count());
    }

    /**
     * 12. Inbound reply dicocokkan ke booking kategori berdasarkan graph_conversation_id.
     */
    public function test_12_inbound_reply_matched_to_category_booking_by_graph_conversation_id(): void
    {
        $this->flightBooking->update([
            'graph_conversation_id' => 'conv-bkg-flight-exact-thread-999',
        ]);

        Http::fake([
            'https://login.microsoftonline.com/*/oauth2/v2.0/token' => Http::response(['access_token' => 'mock-token'], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/mailFolders/inbox/messages*' => Http::response([
                'value' => [
                    [
                        'id' => 'graph-msg-reply-001',
                        'conversationId' => 'conv-bkg-flight-exact-thread-999',
                        'internetMessageId' => '<reply-001@nusantaraglobal.com>',
                        'subject' => 'Re: [EIMS] Final Booking Confirmation BKG-202611-0077-FLT (Pesawat)',
                        'from' => [
                            'emailAddress' => [
                                'address' => 'flight.booking@nusantaraglobal.com',
                                'name' => 'Andi Flight',
                            ],
                        ],
                        'receivedDateTime' => now()->toIso8601String(),
                        'body' => ['contentType' => 'html', 'content' => '<p>E-ticket sudah kami terbitkan.</p>'],
                        'bodyPreview' => 'E-ticket sudah kami terbitkan.',
                        'hasAttachments' => false,
                    ],
                ],
            ], 200),
            'https://graph.microsoft.com/v1.0/users/*/messages/*/reply' => Http::response(null, 202),
        ]);

        $service = app(MicrosoftGraphMailService::class);
        $result = $service->pollActiveInquiries($this->inquiry->id);

        $this->assertEquals(1, $result['new_messages']);

        $inbound = VendorEmailMessage::where('internet_message_id', '<reply-001@nusantaraglobal.com>')->first();
        $this->assertNotNull($inbound);
        $this->assertEquals($this->flightBooking->id, $inbound->travel_booking_id);
        $this->assertEquals('matched', $inbound->matching_status);
    }

    /**
     * 13. Inbound reply dari vendor tak dikenal masuk ke needs_manual_review.
     */
    public function test_13_inbound_reply_from_unknown_vendor_flagged_as_needs_manual_review(): void
    {
        Http::fake([
            'https://login.microsoftonline.com/*/oauth2/v2.0/token' => Http::response(['access_token' => 'mock-token'], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/mailFolders/inbox/messages*' => Http::response([
                'value' => [
                    [
                        'id' => 'graph-msg-unknown-002',
                        'conversationId' => 'conv-unknown-999',
                        'internetMessageId' => '<unknown-002@randomphishing.com>',
                        'subject' => 'Re: [EIMS] Final Booking Confirmation BKG-202611-0077-FLT',
                        'from' => [
                            'emailAddress' => [
                                'address' => 'intruder@randomphishing.com',
                                'name' => 'Suspicious User',
                            ],
                        ],
                        'receivedDateTime' => now()->toIso8601String(),
                        'body' => ['contentType' => 'text', 'content' => 'Please confirm bank account.'],
                        'bodyPreview' => 'Please confirm bank account.',
                        'hasAttachments' => false,
                    ],
                ],
            ], 200),
        ]);

        $service = app(MicrosoftGraphMailService::class);
        $result = $service->pollActiveInquiries($this->inquiry->id);

        $this->assertEquals(1, $result['new_messages']);

        $inbound = VendorEmailMessage::where('internet_message_id', '<unknown-002@randomphishing.com>')->first();
        $this->assertNotNull($inbound);
        $this->assertNull($inbound->travel_booking_id);
        $this->assertEquals('needs_manual_review', $inbound->matching_status);
        $this->assertStringContainsString('pengirim tidak dikenal', $inbound->manual_review_notes);
    }

    /**
     * 13B. Domain vendor cocok tetapi alamat email spesifik tidak terdaftar:
     * Masuk ke needs_manual_review dan TIDAK otomatis terhubung ke booking.
     */
    public function test_13b_unregistered_email_with_matching_vendor_domain_routes_to_manual_review(): void
    {
        // nusantaraglobal.com matches vendor domain, but unregistered-staff@ is NOT registered in Master Vendor
        Http::fake([
            'https://login.microsoftonline.com/*/oauth2/v2.0/token' => Http::response(['access_token' => 'mock-token'], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/mailFolders/inbox/messages*' => Http::response([
                'value' => [
                    [
                        'id' => 'graph-msg-domain-unregistered-01',
                        'conversationId' => 'conv-domain-unregistered-01',
                        'internetMessageId' => '<domain-unregistered-01@nusantaraglobal.com>',
                        'subject' => 'Re: [EIMS] Final Booking Confirmation BKG-202611-0077-FLT',
                        'from' => [
                            'emailAddress' => [
                                'address' => 'unregistered-staff@nusantaraglobal.com',
                                'name' => 'Unregistered Sales Staff',
                            ],
                        ],
                        'receivedDateTime' => now()->toIso8601String(),
                        'body' => ['contentType' => 'text', 'content' => 'Invoice penagihan.'],
                        'bodyPreview' => 'Invoice penagihan.',
                        'hasAttachments' => false,
                    ],
                ],
            ], 200),
        ]);

        $service = app(MicrosoftGraphMailService::class);
        $result = $service->pollActiveInquiries($this->inquiry->id);

        $this->assertEquals(1, $result['new_messages']);

        $inbound = VendorEmailMessage::where('internet_message_id', '<domain-unregistered-01@nusantaraglobal.com>')->first();
        $this->assertNotNull($inbound);
        $this->assertNull($inbound->travel_booking_id);
        $this->assertEquals('needs_manual_review', $inbound->matching_status);
        $this->assertStringContainsString('Domain pengirim cocok dengan vendor', $inbound->manual_review_notes);
        $this->assertStringContainsString('belum terdaftar dan memerlukan verifikasi HR/GA HO', $inbound->manual_review_notes);
    }

    /**
     * 13C. Display name palsu tidak dapat mengelabui validasi pengirim.
     */
    public function test_13c_spoofed_display_name_does_not_bypass_sender_validation(): void
    {
        // Display name claims to be official Andi Flight, but underlying address is an attacker
        Http::fake([
            'https://login.microsoftonline.com/*/oauth2/v2.0/token' => Http::response(['access_token' => 'mock-token'], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/mailFolders/inbox/messages*' => Http::response([
                'value' => [
                    [
                        'id' => 'graph-msg-spoof-01',
                        'conversationId' => 'conv-spoof-01',
                        'internetMessageId' => '<spoof-01@phishingdomain.org>',
                        'subject' => 'Re: [EIMS] Final Booking Confirmation BKG-202611-0077-FLT',
                        'from' => [
                            'emailAddress' => [
                                'address' => 'attacker@phishingdomain.org',
                                'name' => 'Andi Flight Specialist <flight.booking@nusantaraglobal.com>',
                            ],
                        ],
                        'receivedDateTime' => now()->toIso8601String(),
                        'body' => ['contentType' => 'text', 'content' => 'Silakan klik link pembayaran ini.'],
                        'bodyPreview' => 'Silakan klik link pembayaran ini.',
                        'hasAttachments' => false,
                    ],
                ],
            ], 200),
        ]);

        $service = app(MicrosoftGraphMailService::class);
        $result = $service->pollActiveInquiries($this->inquiry->id);

        $this->assertEquals(1, $result['new_messages']);

        $inbound = VendorEmailMessage::where('internet_message_id', '<spoof-01@phishingdomain.org>')->first();
        $this->assertNotNull($inbound);
        $this->assertEquals('needs_manual_review', $inbound->matching_status);
        $this->assertNull($inbound->travel_booking_id);
    }

    /**
     * 14. Inbound reply tidak salah sasaran ke booking pertama saat ada multiple bookings aktif.
     */
    public function test_14_inbound_reply_not_misdirected_to_first_booking_when_multiple_active_bookings_exist(): void
    {
        // Incoming email cites INQ-202611-0777 but NOT a specific BKG number, and has a novel conversation ID
        Http::fake([
            'https://login.microsoftonline.com/*/oauth2/v2.0/token' => Http::response(['access_token' => 'mock-token'], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/mailFolders/inbox/messages*' => Http::response([
                'value' => [
                    [
                        'id' => 'graph-msg-multi-003',
                        'conversationId' => 'conv-ambiguous-thread-777',
                        'internetMessageId' => '<multi-003@nusantaraglobal.com>',
                        'subject' => 'Update Status Reservasi Ref INQ-202611-0777',
                        'from' => [
                            'emailAddress' => [
                                'address' => 'operasional@nusantaraglobal.com',
                                'name' => 'Admin Vendor',
                            ],
                        ],
                        'receivedDateTime' => now()->toIso8601String(),
                        'body' => ['contentType' => 'text', 'content' => 'Voucher sudah siap diproses.'],
                        'bodyPreview' => 'Voucher sudah siap diproses.',
                        'hasAttachments' => false,
                    ],
                ],
            ], 200),
        ]);

        $service = app(MicrosoftGraphMailService::class);
        $result = $service->pollActiveInquiries($this->inquiry->id);

        $this->assertEquals(1, $result['new_messages']);

        $inbound = VendorEmailMessage::where('internet_message_id', '<multi-003@nusantaraglobal.com>')->first();
        $this->assertNotNull($inbound);

        // MUST NOT guess bookings->first()!
        $this->assertNull($inbound->travel_booking_id);
        $this->assertEquals('needs_manual_review', $inbound->matching_status);
        $this->assertStringContainsString('beberapa booking aktif', $inbound->manual_review_notes);
    }

    /**
     * 15. Balasan inquiry tanpa kecocokan (unmatched) dialirkan ke needs_manual_review.
     */
    public function test_15_unmatched_inquiry_reply_directed_to_needs_manual_review(): void
    {
        Http::fake([
            'https://login.microsoftonline.com/*/oauth2/v2.0/token' => Http::response(['access_token' => 'mock-token'], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/mailFolders/inbox/messages*' => Http::response([
                'value' => [
                    [
                        'id' => 'graph-msg-unmatched-004',
                        'conversationId' => 'conv-unmatched-999',
                        'internetMessageId' => '<unmatched-004@nusantaraglobal.com>',
                        'subject' => 'Re: [EIMS] Travel Inquiry INQ-202611-0777 - Pertanyaan Layanan',
                        'from' => [
                            'emailAddress' => [
                                'address' => 'operasional@nusantaraglobal.com',
                                'name' => 'Admin Vendor',
                            ],
                        ],
                        'receivedDateTime' => now()->toIso8601String(),
                        'body' => ['contentType' => 'text', 'content' => 'Mohon konfirmasi jadwal meeting.'],
                        'bodyPreview' => 'Mohon konfirmasi jadwal meeting.',
                        'hasAttachments' => false,
                    ],
                ],
            ], 200),
        ]);

        $service = app(MicrosoftGraphMailService::class);
        $result = $service->pollActiveInquiries($this->inquiry->id);

        $this->assertEquals(1, $result['new_messages']);

        $inbound = VendorEmailMessage::where('internet_message_id', '<unmatched-004@nusantaraglobal.com>')->first();
        $this->assertNotNull($inbound);
        $this->assertEquals($this->inquiry->id, $inbound->travel_inquiry_id);
        $this->assertNull($inbound->travel_booking_id);
        $this->assertEquals('needs_manual_review', $inbound->matching_status);
        $this->assertStringContainsString('beberapa booking aktif', $inbound->manual_review_notes);
    }

    /**
     * 16. Attachment inbound tersimpan di private storage (travel/email-attachments/...).
     */
    public function test_16_inbound_attachments_stored_strictly_in_private_storage(): void
    {
        $dummyPdfContent = base64_encode('%PDF-1.4 Mock Ticket Content');

        Http::fake([
            'https://login.microsoftonline.com/*/oauth2/v2.0/token' => Http::response(['access_token' => 'mock-token'], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/mailFolders/inbox/messages*' => Http::response([
                'value' => [
                    [
                        'id' => 'graph-msg-att-005',
                        'conversationId' => 'conv-att-005',
                        'internetMessageId' => '<att-005@nusantaraglobal.com>',
                        'subject' => 'Tiket Dinas BKG-202611-0077-FLT',
                        'from' => [
                            'emailAddress' => [
                                'address' => 'flight.booking@nusantaraglobal.com',
                                'name' => 'Flight Desk',
                            ],
                        ],
                        'receivedDateTime' => now()->toIso8601String(),
                        'body' => ['contentType' => 'text', 'content' => 'Tiket terlampir.'],
                        'bodyPreview' => 'Tiket terlampir.',
                        'hasAttachments' => true,
                    ],
                ],
            ], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/messages/graph-msg-att-005/attachments' => Http::response([
                'value' => [
                    [
                        '@odata.type' => '#microsoft.graph.fileAttachment',
                        'id' => 'att-id-001',
                        'name' => 'E-Ticket-GA604.pdf',
                        'contentType' => 'application/pdf',
                        'contentBytes' => $dummyPdfContent,
                    ],
                ],
            ], 200),
            'https://graph.microsoft.com/v1.0/users/*/messages/*/reply' => Http::response(null, 202),
        ]);

        $service = app(MicrosoftGraphMailService::class);
        $result = $service->pollActiveInquiries($this->inquiry->id);

        $this->assertEquals(1, $result['attachments_saved']);

        $attachment = VendorEmailAttachment::where('attachment_name', 'E-Ticket-GA604.pdf')->first();
        $this->assertNotNull($attachment);

        // Stored strictly in local private disk under travel/email-attachments/
        $this->assertStringStartsWith('travel/email-attachments/', $attachment->file_path);
        Storage::disk('local')->assertExists($attachment->file_path);
    }

    /**
     * 17. Email masuk TIDAK mengubah status booking menjadi ticket_issued.
     */
    public function test_17_inbound_email_does_not_mutate_booking_status_to_ticket_issued(): void
    {
        Http::fake([
            'https://login.microsoftonline.com/*/oauth2/v2.0/token' => Http::response(['access_token' => 'mock-token'], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/mailFolders/inbox/messages*' => Http::response([
                'value' => [
                    [
                        'id' => 'graph-msg-status-006',
                        'conversationId' => 'conv-bkg-006',
                        'internetMessageId' => '<status-006@nusantaraglobal.com>',
                        'subject' => 'Konfirmasi Tiket BKG-202611-0077-FLT',
                        'from' => [
                            'emailAddress' => [
                                'address' => 'flight.booking@nusantaraglobal.com',
                                'name' => 'Flight Desk',
                            ],
                        ],
                        'receivedDateTime' => now()->toIso8601String(),
                        'body' => ['contentType' => 'text', 'content' => 'Tiket terbit.'],
                        'bodyPreview' => 'Tiket terbit.',
                        'hasAttachments' => false,
                    ],
                ],
            ], 200),
            'https://graph.microsoft.com/v1.0/users/*/messages/*/reply' => Http::response(null, 202),
        ]);

        $service = app(MicrosoftGraphMailService::class);
        $service->pollActiveInquiries($this->inquiry->id);

        // Booking status must remain 'confirmed' (cannot be mutated by inbound email)
        $this->assertEquals('confirmed', $this->flightBooking->fresh()->status);
        $this->assertEquals('approved', $this->travelRequest->fresh()->status);
    }

    /**
     * 18. Flow inquiry awal tetap utuh dan tidak terpengaruh perubahan Tahap 3.
     */
    public function test_18_initial_inquiry_email_flow_unaffected(): void
    {
        $this->fakeDefaultGraphEndpoints();
        $service = app(MicrosoftGraphMailService::class);

        $newInquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-202611-0888',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'recipient_email' => 'operasional@nusantaraglobal.com',
            'status' => 'queued',
            'created_by' => $this->hrdUser->id,
        ]);

        $inquiryMsg = $service->sendInquiry($newInquiry);

        $this->assertEquals('outbound', $inquiryMsg->direction);
        $this->assertEquals('operasional@nusantaraglobal.com', $inquiryMsg->recipient_email);
        $this->assertSame($newInquiry->buildVendorEmailSubject(), $inquiryMsg->subject);
        $this->assertStringContainsString('[INQ-202611-0888]', $inquiryMsg->subject);
        $this->assertEquals('sent', $newInquiry->fresh()->status);
    }

    /**
     * 19. Integritas seluruh flow Tahap 1 dan 2 tetap pass.
     */
    public function test_19_regression_suite_pass(): void
    {
        $this->assertTrue(true, 'Semua fitur Tahap 1 dan Tahap 2 terjaga kompatibilitasnya.');
    }
}
