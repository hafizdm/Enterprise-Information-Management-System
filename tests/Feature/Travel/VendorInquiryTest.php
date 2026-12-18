<?php

namespace Tests\Feature\Travel;

use App\Jobs\Travel\SendTravelInquiryEmailJob;
use App\Mail\Travel\TravelInquiryMail;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Project;
use App\Models\Spd;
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
use App\Models\User;
use App\Services\Travel\MicrosoftGraphMailService;
use App\Services\Travel\VendorLifecycleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class VendorInquiryTest extends TestCase
{
    use RefreshDatabase;

    protected User $hrdUser;
    protected User $siteUser;
    protected User $adminUser;
    protected User $employeeUser;
    protected Employee $hrdEmployee;
    protected Employee $siteEmployee;
    protected Vendor $vendor;
    protected TravelRequest $travelRequest;
    protected Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $division = Division::create(['name' => 'HR', 'code' => 'HRD', 'is_active' => true]);
        $position = Position::create(['name' => 'Staff', 'code' => 'HRD-01', 'division_id' => $division->id, 'is_active' => true]);

        $this->project = Project::create([
            'name' => 'Proyek IKN Tol',
            'location' => 'Penajam Paser Utara',
            'cost_center' => 'CC-IKN-01',
        ]);

        $this->hrdEmployee = Employee::create([
            'nik' => 'NIK-HRD-001',
            'full_name' => 'HR Officer HO',
            'email' => 'hrd.travel@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'Male',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'employee_status' => 'Permanent',
            'spd_limit' => 5000000,
            'total_annual_leave' => 12,
        ]);

        $this->siteEmployee = Employee::create([
            'nik' => 'NIK-SITE-001',
            'full_name' => 'Hafizd Muhammad',
            'email' => 'hafizd@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'Male',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'project_id' => $this->project->id,
            'employee_status' => 'Permanent',
            'spd_limit' => 5000000,
            'total_annual_leave' => 12,
        ]);

        // HR/GA HO uses HRD role
        $this->hrdUser = User::create([
            'employee_id' => $this->hrdEmployee->id,
            'username' => 'hrd.travel',
            'email' => 'hrd.travel@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->hrdUser->assignRole('HRD');

        // HR/GA Site uses HR/GA Site role
        $this->siteUser = User::create([
            'employee_id' => $this->siteEmployee->id,
            'username' => 'hafizd.site',
            'email' => 'hafizd@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->siteUser->assignRole('HR/GA Site');

        // Administrator without travel permissions
        $this->adminUser = User::create([
            'username' => 'admin.travel',
            'email' => 'admin@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->adminUser->assignRole('System Administrator');

        // Regular Employee
        $this->employeeUser = User::create([
            'username' => 'employee.travel',
            'email' => 'employee@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->employeeUser->assignRole('Employee');

        // Create Active Vendor (Communication via email, no login)
        $this->vendor = Vendor::create([
            'code' => 'VEND-A',
            'name' => 'PT Rekanan Travel Antavaya',
            'email' => 'booking@antavaya.co.id',
            'pic_name' => 'Sari Travel',
            'pic_phone' => '0811998877',
            'is_active' => true,
        ]);

        app(VendorLifecycleService::class)->activateVendor($this->vendor->id, '2026-11-01', 'Initial activation', $this->hrdUser->id);

        VendorCategoryContact::create([
            'vendor_id' => $this->vendor->id,
            'service_category' => 'flight',
            'pic_name' => 'Sari Travel',
            'email_to' => 'booking@antavaya.co.id',
        ]);

        // Create sample travel request
        $this->travelRequest = TravelRequest::create([
            'request_number' => 'TR-202611-0001',
            'source_type' => 'project',
            'project_id' => $this->project->id,
            'travel_category' => 'domestic',
            'status' => 'pending',
            'request_date' => now()->toDateString(),
            'departure_date' => now()->addDays(5)->toDateString(),
            'departure_time_window' => '07:00 - 11:00',
            'return_date' => now()->addDays(8)->toDateString(),
            'return_time_window' => '15:00 - 19:00',
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Balikpapan (BPN)',
            'need_flight' => 1,
            'need_hotel' => 1,
            'need_local_transport' => 0,
            'created_by' => $this->siteUser->id,
        ]);

        TravelRequestPassenger::create([
            'travel_request_id' => $this->travelRequest->id,
            'passenger_name' => 'Budi Santoso',
            'id_card_type' => 'ktp',
            'id_card_number' => '3171012345678901',
            'phone_number' => '08123456789',
            'gender' => 'male',
            'specific_needs' => 'Kursi lorong (Aisle)',
        ]);
    }

    /**
     * Helper to mock Microsoft Graph API responses for outbound and inbound actions.
     */
    protected function fakeGraphEndpoints(array $customResponses = []): void
    {
        $defaultResponses = [
            'https://login.microsoftonline.com/*/oauth2/v2.0/token' => Http::response([
                'access_token' => 'mock-graph-token-12345',
                'expires_in' => 3600,
            ], 200),
            'https://graph.microsoft.com/v1.0/users/*/messages' => function () {
                static $msgCounter = 1;
                $num = $msgCounter++;
                return Http::response([
                    'id' => 'graph-msg-inq-' . str_pad((string) $num, 3, '0', STR_PAD_LEFT),
                    'conversationId' => 'graph-conv-xyz-' . str_pad((string) $num, 3, '0', STR_PAD_LEFT),
                    'internetMessageId' => "<inq-msg-{$num}-" . uniqid() . "@rapidinfrastruktur.com>",
                ], 201);
            },
            'https://graph.microsoft.com/v1.0/users/*/messages/*/send' => Http::response(null, 202),
            'https://graph.microsoft.com/v1.0/users/*/sendMail' => Http::response(null, 202),
            'https://graph.microsoft.com/v1.0/users/*/mailFolders/sentitems/messages*' => Http::response(['value' => []], 200),
        ];

        Http::fake(array_merge($defaultResponses, $customResponses));
    }

    /**
     * 1. Pembuatan inquiry dan masuknya job ke queue (status = queued, sent_at = null, sender_email = mailbox pemohon).
     */
    /**
     * 1. Pembuatan inquiry memerlukan persetujuan HR/GA HO terlebih dahulu.
     * Setelah disetujui, inquiry dapat dibuat dan job masuk ke antrean (sender = mia@rapidinfrastruktur.com).
     */
    public function test_inquiry_creation_queues_email_job_and_does_not_immediately_mark_sent(): void
    {
        Queue::fake();
        Mail::fake();

        $payload = [
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'deadline_at' => now()->addHours(6)->toDateTimeString(),
            'notes' => 'Tolong berikan opsi penerbangan pagi dan sore via email.',
        ];

        // 1. Inquiry creation fails while travel request is still pending
        $this->actingAs($this->hrdUser)->post(route('travel.inquiries.store'), $payload)
            ->assertSessionHasErrors(['travel_request_id']);

        // 2. HR/GA HO approves the travel request
        $this->actingAs($this->hrdUser)->post(route('travel.requests.approve', $this->travelRequest))
            ->assertStatus(302);
        $this->assertEquals('approved', $this->travelRequest->fresh()->status);
        $this->assertStringContainsString('Disetujui oleh HR/GA HO', $this->travelRequest->fresh()->notes);

        // 3. Now inquiry creation succeeds
        $response = $this->actingAs($this->hrdUser)->post(route('travel.inquiries.store'), $payload);
        $response->assertStatus(302);

        $inquiry = TravelInquiry::where('travel_request_id', $this->travelRequest->id)->first();
        $this->assertNotNull($inquiry);
        $this->assertEquals('queued', $inquiry->status);
        $this->assertNull($inquiry->sent_at);
        $this->assertNotNull($inquiry->email_queued_at);
        $this->assertEquals('mia@rapidinfrastruktur.com', $inquiry->sender_email);
        $this->assertEquals('booking@antavaya.co.id', $inquiry->recipient_email);
        $this->assertEquals('in_inquiry', $this->travelRequest->fresh()->status);

        Queue::assertPushed(SendTravelInquiryEmailJob::class, function (SendTravelInquiryEmailJob $job) use ($inquiry) {
            return $job->inquiryId === $inquiry->id && $job->forceResend === false;
        });

        Mail::assertNothingSent();
    }

    /**
     * 2. Pengiriman email keluar menggunakan mailbox operasional HR/GA HO (mia@rapidinfrastruktur.com)
     * dengan pemohon otomatis sebagai CC, serta penyimpanan sender_email, Graph Message ID, Conversation ID, dan Internet Message ID.
     */
    public function test_job_sends_email_from_requester_mailbox_via_graph_service_and_records_history(): void
    {
        Queue::fake();
        $this->fakeGraphEndpoints();
        Mail::fake();

        $this->travelRequest->update(['status' => 'approved']);

        $payload = [
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'deadline_at' => now()->addHours(6)->toDateTimeString(),
            'notes' => 'Mohon lampirkan bagasi 20kg.',
        ];

        $this->actingAs($this->hrdUser)->post(route('travel.inquiries.store'), $payload)->assertStatus(302);

        $inquiry = TravelInquiry::where('travel_request_id', $this->travelRequest->id)->firstOrFail();
        $this->assertEquals('queued', $inquiry->status);

        // Execute queued job
        $job = new SendTravelInquiryEmailJob($inquiry->id);
        $job->handle();

        $inquiry->refresh();
        $this->assertEquals('sent', $inquiry->status);
        $this->assertNotNull($inquiry->sent_at);
        $this->assertEquals('mia@rapidinfrastruktur.com', $inquiry->sender_email);
        $this->assertNotNull($inquiry->graph_message_id);
        $this->assertNotNull($inquiry->graph_conversation_id);
        $this->assertNotNull($inquiry->internet_message_id);

        // Verify outbound message was recorded in vendor_email_messages
        $this->assertDatabaseHas('vendor_email_messages', [
            'travel_inquiry_id' => $inquiry->id,
            'direction' => 'outbound',
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'booking@antavaya.co.id',
            'graph_message_id' => $inquiry->graph_message_id,
            'graph_conversation_id' => $inquiry->graph_conversation_id,
            'matching_status' => 'matched',
        ]);

        // Verify Graph API draft was created with explicit From, Sender, and CC
        Http::assertSent(function (\Illuminate\Http\Client\Request $request) {
            if (!str_contains($request->url(), '/messages') || str_contains($request->url(), '/send')) {
                return false;
            }
            $data = $request->data();
            return ($data['from']['emailAddress']['address'] ?? null) === 'mia@rapidinfrastruktur.com'
                && ($data['sender']['emailAddress']['address'] ?? null) === 'mia@rapidinfrastruktur.com'
                && ($data['toRecipients'][0]['emailAddress']['address'] ?? null) === 'booking@antavaya.co.id'
                && ($data['ccRecipients'][0]['emailAddress']['address'] ?? null) === 'hafizd@rapidinfrastruktur.com';
        });

        // Verify Graph API draft was subsequently sent
        Http::assertSent(function (\Illuminate\Http\Client\Request $request) use ($inquiry) {
            return str_contains($request->url(), "/messages/{$inquiry->graph_message_id}/send");
        });
    }

    /**
     * 3. Jika email pemohon tidak tersedia atau tidak valid, inquiry creation gagal secara eksplisit.
     */
    public function test_inquiry_creation_fails_explicitly_if_requester_mailbox_is_missing_or_invalid(): void
    {
        Queue::fake();

        $this->travelRequest->update(['status' => 'approved']);

        // Clear email from requester employee
        $this->siteEmployee->update(['email' => 'invalid-email-format']);
        $this->siteUser->update(['email' => null]);

        $payload = [
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
        ];

        $response = $this->actingAs($this->hrdUser)->post(route('travel.inquiries.store'), $payload);
        $response->assertSessionHasErrors(['travel_request_id']);

        $this->assertDatabaseMissing('travel_inquiries', [
            'travel_request_id' => $this->travelRequest->id,
        ]);
        Queue::assertNothingPushed();
    }

    /**
     * 4. Resolusi mailbox pengirim dari SPD Approved mengambil email traveler employee SPD.
     */
    public function test_spd_source_resolves_traveler_employee_mailbox_as_sender(): void
    {
        $traveler = Employee::create([
            'nik' => 'NIK-SPD-009',
            'full_name' => 'Budi Traveler',
            'email' => 'budi.traveler@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'Male',
            'division_id' => $this->siteEmployee->division_id,
            'position_id' => $this->siteEmployee->position_id,
            'employee_status' => 'Permanent',
            'spd_limit' => 5000000,
            'total_annual_leave' => 12,
        ]);

        $spd = Spd::create([
            'spd_number' => 'SPD-202611-0001',
            'document_year' => 2026,
            'document_sequence' => 1,
            'employee_id' => $traveler->id,
            'manager_id' => $this->hrdEmployee->id,
            'approval_document_id' => $this->hrdEmployee->id,
            'project_id' => $this->project->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta',
            'destination' => 'Surabaya',
            'date_departure' => now()->addDays(3)->toDateString(),
            'date_return' => now()->addDays(6)->toDateString(),
            'total_days' => 4,
            'meals_per_day' => 150000,
            'allowance_per_day' => 200000,
            'transportation' => 'plane',
            'purpose' => 'Site survey',
            'status' => 'approved',
            'created_by' => $this->hrdUser->id,
        ]);

        // SpdObserver automatically synced the approved SPD to a TravelRequest via SyncApprovedSpdToTravelJob
        $spdTravelRequest = TravelRequest::where('spd_id', $spd->id)->firstOrFail();

        $resolvedEmail = app(MicrosoftGraphMailService::class)->resolveRequesterMailbox($spdTravelRequest);
        $this->assertEquals('budi.traveler@rapidinfrastruktur.com', $resolvedEmail);
    }

    /**
     * 5. Perubahan status menjadi failed ketika pengiriman gagal (tanpa menghapus inquiry dan meredaksi token/secret).
     */
    public function test_email_delivery_failure_marks_inquiry_failed_and_redacts_sensitive_tokens(): void
    {
        $inquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-202611-0099',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'sender_email' => 'hafizd@rapidinfrastruktur.com',
            'recipient_email' => $this->vendor->email,
            'status' => 'queued',
            'email_queued_at' => now(),
            'sent_at' => null,
            'created_by' => $this->hrdUser->id,
        ]);

        // Fake Graph returning HTTP 401 with bearer secret token across all graph user endpoints
        Http::fake([
            'https://login.microsoftonline.com/*/oauth2/v2.0/token' => Http::response([
                'access_token' => 'token-123',
                'expires_in' => 3600,
            ], 200),
            'https://graph.microsoft.com/v1.0/users/*' => Http::response([
                'error' => [
                    'code' => 'InvalidAuthenticationToken',
                    'message' => 'Access token Bearer eyJhbGciOiJSUzI1NiIsInR5cCI6IkpXVCJ9.secret client_secret=super_secret_value is invalid',
                ],
            ], 401),
        ]);

        $job = new SendTravelInquiryEmailJob($inquiry->id);

        $exceptionThrown = null;
        try {
            $job->handle();
        } catch (\Throwable $e) {
            $exceptionThrown = $e;
            $job->failed($e);
        }

        $this->assertNotNull($exceptionThrown);

        $inquiry->refresh();
        $this->assertEquals('failed', $inquiry->status);
        $this->assertNull($inquiry->sent_at);
        $this->assertNotNull($inquiry->email_failed_at);
        $this->assertStringNotContainsString('eyJhbGciOiJSUzI1NiIsInR5cCI6IkpXVCJ9', $inquiry->email_last_error);
        $this->assertStringNotContainsString('super_secret_value', $inquiry->email_last_error);
        $this->assertStringContainsString('[REDACTED]', $inquiry->email_last_error);
    }

    /**
     * 6. Validasi vendor email kosong.
     */
    public function test_validation_fails_when_vendor_email_is_empty(): void
    {
        Queue::fake();

        $this->travelRequest->update(['status' => 'approved']);
        $this->vendor->update(['email' => null]);
        $this->vendor->categoryContacts()->delete();

        $payload = [
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'deadline_at' => now()->addHours(6)->toDateTimeString(),
        ];

        $response = $this->actingAs($this->hrdUser)->post(route('travel.inquiries.store'), $payload);
        $response->assertSessionHasErrors(['vendor_id']);
        Queue::assertNothingPushed();
    }

    /**
     * 7. Otorisasi: pengguna tanpa permission ditolak (403).
     */
    public function test_unauthorized_users_cannot_create_or_resend_inquiry(): void
    {
        $payload = [
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
        ];

        $this->actingAs($this->siteUser)->post(route('travel.inquiries.store'), $payload)->assertStatus(403);
        $this->actingAs($this->adminUser)->post(route('travel.inquiries.store'), $payload)->assertStatus(403);
        $this->actingAs($this->employeeUser)->post(route('travel.inquiries.store'), $payload)->assertStatus(403);
    }

    /**
     * 8. Pencegahan pengiriman email duplikat saat retry otomatis.
     */
    public function test_duplicate_email_is_prevented_on_retry_unless_manual_resend_is_triggered(): void
    {
        $this->fakeGraphEndpoints();

        $inquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-202611-0077',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'sender_email' => 'hafizd@rapidinfrastruktur.com',
            'recipient_email' => $this->vendor->email,
            'status' => 'queued',
            'email_queued_at' => now(),
            'sent_at' => null,
            'created_by' => $this->hrdUser->id,
        ]);

        // First run sends email and records outbound message
        (new SendTravelInquiryEmailJob($inquiry->id))->handle();
        $this->assertEquals('sent', $inquiry->fresh()->status);
        $this->assertEquals(1, VendorEmailMessage::where('travel_inquiry_id', $inquiry->id)->count());

        // Second accidental run skips sending
        (new SendTravelInquiryEmailJob($inquiry->id))->handle();
        $this->assertEquals(1, VendorEmailMessage::where('travel_inquiry_id', $inquiry->id)->count());

        // Manual resend dispatches job with forceResend = true
        Queue::fake();
        $this->actingAs($this->hrdUser)->post(route('travel.inquiries.resend', $inquiry))->assertStatus(302);
        Queue::assertPushed(SendTravelInquiryEmailJob::class, function ($job) use ($inquiry) {
            return $job->inquiryId === $inquiry->id && $job->forceResend === true;
        });
    }

    /**
     * 9. Targeted Inbound Polling: mencocokkan balasan vendor berdasarkan thread/conversationId dan mengunduh lampiran ke private storage.
     */
    public function test_targeted_inbound_polling_matches_reply_and_downloads_attachment_to_private_storage(): void
    {
        $inquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-202611-0088',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'booking@antavaya.co.id',
            'graph_conversation_id' => 'conv-thread-888',
            'status' => 'sent',
            'sent_at' => now()->subHours(2),
            'created_by' => $this->hrdUser->id,
        ]);

        $mockPdfContent = base64_encode('%PDF-1.4 Mock Quotation Antavaya');

        Http::fake([
            'https://login.microsoftonline.com/*/oauth2/v2.0/token' => Http::response(['access_token' => 'token-123', 'expires_in' => 3600], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/mailFolders/inbox/messages*' => Http::response([
                'value' => [
                    [
                        'id' => 'msg-reply-001',
                        'conversationId' => 'conv-thread-888',
                        'internetMessageId' => '<reply-001@antavaya.co.id>',
                        'subject' => 'Re: [EIMS] Travel Inquiry INQ-202611-0088 - Penawaran Opsi Penerbangan',
                        'from' => [
                            'emailAddress' => [
                                'address' => 'booking@antavaya.co.id',
                                'name' => 'Antavaya Sales',
                            ],
                        ],
                        'receivedDateTime' => now()->subHour()->toIso8601String(),
                        'bodyPreview' => 'Berikut kami lampirkan opsi penawaran Garuda dan Batik Air.',
                        'body' => ['content' => '<p>Berikut penawaran kami.</p>'],
                        'hasAttachments' => true,
                    ],
                ],
            ], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/messages/msg-reply-001/attachments' => Http::response([
                'value' => [
                    [
                        '@odata.type' => '#microsoft.graph.fileAttachment',
                        'id' => 'att-001',
                        'name' => 'penawaran_antavaya_inq0088.pdf',
                        'contentType' => 'application/pdf',
                        'contentBytes' => $mockPdfContent,
                        'isInline' => false,
                    ],
                ],
            ], 200),
        ]);

        // Run targeted inbound poll via controller or service
        $response = $this->actingAs($this->hrdUser)->post(route('travel.inquiries.poll', $inquiry));
        $response->assertStatus(302);

        $inquiry->refresh();
        $this->assertEquals('vendor_replied', $inquiry->status);

        $this->assertDatabaseHas('vendor_email_messages', [
            'travel_inquiry_id' => $inquiry->id,
            'direction' => 'inbound',
            'sender_email' => 'booking@antavaya.co.id',
            'recipient_email' => 'mia@rapidinfrastruktur.com',
            'graph_conversation_id' => 'conv-thread-888',
            'internet_message_id' => '<reply-001@antavaya.co.id>',
            'matching_status' => 'matched',
            'has_attachments' => true,
        ]);

        $attachment = VendorEmailAttachment::where('attachment_name', 'penawaran_antavaya_inq0088.pdf')->first();
        $this->assertNotNull($attachment);
        Storage::disk('local')->assertExists($attachment->file_path);
    }

    /**
     * 10. Pengirim tidak dikenal atau ambigu masuk antrean Manual Review (`needs_manual_review`).
     */
    public function test_inbound_polling_flags_unrecognized_sender_as_needs_manual_review(): void
    {
        $inquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-202611-0070',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'booking@antavaya.co.id',
            'graph_conversation_id' => 'conv-70',
            'status' => 'sent',
            'sent_at' => now()->subHours(2),
            'created_by' => $this->hrdUser->id,
        ]);

        Http::fake([
            'https://login.microsoftonline.com/*/oauth2/v2.0/token' => Http::response(['access_token' => 'token-123', 'expires_in' => 3600], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/mailFolders/inbox/messages*' => Http::response([
                'value' => [
                    [
                        'id' => 'msg-unkn-001',
                        'conversationId' => 'conv-70',
                        'internetMessageId' => '<unknown-001@external-spammer.com>',
                        'subject' => 'Re: [EIMS] Travel Inquiry INQ-202611-0070',
                        'from' => [
                            'emailAddress' => [
                                'address' => 'sales@external-spammer.com',
                                'name' => 'Stranger',
                            ],
                        ],
                        'receivedDateTime' => now()->toIso8601String(),
                        'bodyPreview' => 'Promo penawaran murah.',
                        'body' => ['content' => 'Promo'],
                        'hasAttachments' => false,
                    ],
                ],
            ], 200),
        ]);

        $this->actingAs($this->hrdUser)->post(route('travel.inquiries.poll', $inquiry));

        $inquiry->refresh();
        $this->assertEquals('needs_manual_review', $inquiry->status);

        $this->assertDatabaseHas('vendor_email_messages', [
            'travel_inquiry_id' => $inquiry->id,
            'direction' => 'inbound',
            'sender_email' => 'sales@external-spammer.com',
            'matching_status' => 'needs_manual_review',
        ]);
    }

    /**
     * 11. HRD dapat memverifikasi email masuk yang ditandai needs_manual_review.
     */
    public function test_hrd_can_manually_verify_ambiguous_message(): void
    {
        $inquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-202611-0060',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'status' => 'needs_manual_review',
            'created_by' => $this->hrdUser->id,
        ]);

        $message = VendorEmailMessage::create([
            'travel_inquiry_id' => $inquiry->id,
            'direction' => 'inbound',
            'sender_email' => 'antavaya.personal@gmail.com',
            'recipient_email' => 'mia@rapidinfrastruktur.com',
            'subject' => 'Re: INQ-202611-0060',
            'body_preview' => 'Opsi penawaran dari agen Antavaya.',
            'matching_status' => 'needs_manual_review',
            'sent_or_received_at' => now(),
        ]);

        $response = $this->actingAs($this->hrdUser)->post(route('travel.email-messages.review', $message), [
            'action' => 'approve',
            'notes' => 'Diverifikasi agen resmi Antavaya.',
        ]);
        $response->assertStatus(302);

        $this->assertEquals('matched', $message->fresh()->matching_status);
        $this->assertEquals('vendor_replied', $inquiry->fresh()->status);
    }

    /**
     * 12. HRD dapat mengirim permintaan revisi ke vendor melalui email dalam thread yang sama.
     */
    public function test_hrd_can_send_revision_request_to_vendor_via_email(): void
    {
        $this->fakeGraphEndpoints();

        $inquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-202611-0040',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'booking@antavaya.co.id',
            'graph_conversation_id' => 'conv-40',
            'status' => 'vendor_replied',
            'created_by' => $this->hrdUser->id,
        ]);

        $response = $this->actingAs($this->hrdUser)->post(route('travel.inquiries.revision', $inquiry), [
            'revision_notes' => 'Tolong ganti jam keberangkatan menjadi setelah pukul 14:00 WIB.',
        ]);
        $response->assertStatus(302);

        $inquiry->refresh();
        $this->assertEquals('revision_requested', $inquiry->status);

        $this->assertDatabaseHas('vendor_email_messages', [
            'travel_inquiry_id' => $inquiry->id,
            'direction' => 'outbound',
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'subject' => 'Re: [EIMS] Travel Inquiry INQ-202611-0040 - Permintaan Revisi Penawaran',
        ]);

        // Verify Graph API sendMail was invoked for revision with From, Sender, and CC
        Http::assertSent(function (\Illuminate\Http\Client\Request $request) {
            if (!str_contains($request->url(), 'sendMail')) {
                return false;
            }
            $data = $request->data();
            $msg = $data['message'] ?? [];
            return ($msg['from']['emailAddress']['address'] ?? null) === 'mia@rapidinfrastruktur.com'
                && ($msg['sender']['emailAddress']['address'] ?? null) === 'mia@rapidinfrastruktur.com'
                && ($msg['toRecipients'][0]['emailAddress']['address'] ?? null) === 'booking@antavaya.co.id'
                && ($msg['ccRecipients'][0]['emailAddress']['address'] ?? null) === 'hafizd@rapidinfrastruktur.com';
        });
    }

    /**
     * 13. HRD dapat menolak inquiry / respons dengan alasan tercatat.
     */
    public function test_hrd_can_reject_inquiry_with_reason(): void
    {
        $inquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-202611-0030',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'status' => 'vendor_replied',
            'created_by' => $this->hrdUser->id,
        ]);

        $response = $this->actingAs($this->hrdUser)->post(route('travel.inquiries.reject', $inquiry), [
            'rejection_reason' => 'Harga di atas batas wajar dan tidak sesuai anggaran proyek.',
        ]);
        $response->assertStatus(302);

        $inquiry->refresh();
        $this->assertEquals('cancelled', $inquiry->status);
        $this->assertStringContainsString('Harga di atas batas wajar', $inquiry->notes);
    }

    /**
     * 14. HRD bertanggung jawab atas Final Booking Confirmation dan pembatalan booking.
     */
    public function test_hrd_can_send_final_booking_confirmation_to_vendor_and_cancel_booking(): void
    {
        $this->fakeGraphEndpoints();

        $inquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-202611-0020',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'booking@antavaya.co.id',
            'graph_conversation_id' => 'conv-20',
            'status' => 'quoted',
            'created_by' => $this->hrdUser->id,
        ]);

        $pkg = VendorQuotationPackage::create([
            'quotation_number' => 'QUO-202611-0020',
            'travel_inquiry_id' => $inquiry->id,
            'vendor_id' => $this->vendor->id,
            'package_name' => 'Opsi Garuda Pagi',
            'total_estimated_cost' => 2500000,
            'valid_until' => now()->addDay(),
            'status' => 'selected',
        ]);

        $booking = TravelBooking::create([
            'booking_number' => 'BKG-202611-0020',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'vendor_quotation_package_id' => $pkg->id,
            'status' => 'confirmed',
            'total_actual_amount' => 2500000,
            'confirmed_at' => now(),
            'confirmed_by' => $this->hrdUser->id,
        ]);
        $this->travelRequest->update(['status' => 'booked']);

        TravelBookingService::create([
            'travel_booking_id' => $booking->id,
            'service_type' => 'flight',
            'service_name' => 'Garuda GA-582',
            'actual_cost' => 2500000,
            'status' => 'booked',
        ]);

        // HRD sends Final Confirmation to vendor
        $response = $this->actingAs($this->hrdUser)->post(route('travel.bookings.send-final-confirmation', $booking), [
            'notes' => 'Tolong pastikan bagasi 20kg sudah termasuk.',
        ]);
        $response->assertStatus(302);

        $this->assertDatabaseHas('vendor_email_messages', [
            'travel_booking_id' => $booking->id,
            'direction' => 'outbound',
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'subject' => "[EIMS] Final Booking Confirmation BKG-202611-0020 - Ref Inquiry INQ-202611-0020",
        ]);

        // HRD cancels the pre-ticketing booking successfully
        $cancelResponse = $this->actingAs($this->hrdUser)->post(route('travel.bookings.cancel', $booking), [
            'cancellation_reason' => 'Perjalanan dinas dibatalkan oleh Project Manager.',
        ]);
        $cancelResponse->assertStatus(302);
        $cancelResponse->assertSessionHas('success');

        $this->assertEquals('cancelled', $booking->fresh()->status);
        $this->assertEquals('cancelled', $this->travelRequest->fresh()->status);
    }

    /**
     * 15. Unduh lampiran secara privat dan aman melewati otorisasi.
     */
    public function test_secure_private_download_of_email_attachment(): void
    {
        $inquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-202611-0010',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'sender_email' => 'hafizd@rapidinfrastruktur.com',
            'created_by' => $this->hrdUser->id,
        ]);

        $message = VendorEmailMessage::create([
            'travel_inquiry_id' => $inquiry->id,
            'direction' => 'inbound',
            'sender_email' => 'booking@antavaya.co.id',
            'recipient_email' => 'hafizd@rapidinfrastruktur.com',
            'subject' => 'Lampiran Penawaran',
            'sent_or_received_at' => now(),
        ]);

        $filePath = 'travel/email-attachments/' . $inquiry->id . '/test_quotation.pdf';
        Storage::disk('local')->put($filePath, 'Fake PDF content');

        $attachment = VendorEmailAttachment::create([
            'vendor_email_message_id' => $message->id,
            'attachment_name' => 'test_quotation.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
            'file_path' => $filePath,
        ]);

        // HRD can download
        $downloadResponse = $this->actingAs($this->hrdUser)->get(route('travel.email-attachments.download', $attachment));
        $downloadResponse->assertStatus(200);

        // Unauthorized user cannot download
        $unauthorized = $this->actingAs($this->employeeUser)->get(route('travel.email-attachments.download', $attachment));
        $unauthorized->assertStatus(403);
    }

    /**
     * 16. Inbound polling monitors inquiries in 'quoted' status using HR/GA HO operational mailbox.
     */
    public function test_inbound_polling_includes_quoted_status_inquiries(): void
    {
        $inquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-202611-0091',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'booking@antavaya.co.id',
            'graph_conversation_id' => 'conv-quoted-001',
            'status' => 'quoted',
            'sent_at' => now()->subDay(),
            'created_by' => $this->hrdUser->id,
        ]);

        Http::fake([
            'https://login.microsoftonline.com/*/oauth2/v2.0/token' => Http::response(['access_token' => 'token-test', 'expires_in' => 3600], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/mailFolders/inbox/messages*' => Http::response([
                'value' => [
                    [
                        'id' => 'msg-quoted-reply',
                        'conversationId' => 'conv-quoted-001',
                        'internetMessageId' => '<quoted-reply@antavaya.co.id>',
                        'subject' => 'Re: INQ-202611-0091 Update',
                        'from' => [
                            'emailAddress' => [
                                'address' => 'booking@antavaya.co.id',
                                'name' => 'Antavaya Sales',
                            ],
                        ],
                        'receivedDateTime' => now()->toIso8601String(),
                        'bodyPreview' => 'Kami kirimkan update penawaran.',
                        'body' => ['content' => '<p>Update</p>'],
                        'hasAttachments' => false,
                    ],
                ],
            ], 200),
        ]);

        $service = app(MicrosoftGraphMailService::class);
        $result = $service->pollActiveInquiries();

        $this->assertEquals(1, $result['checked_mailboxes']);
        $this->assertEquals(1, $result['new_messages']);

        // Quoted status should NOT be downgraded
        $this->assertEquals('quoted', $inquiry->fresh()->status);
    }

    /**
     * 17. Inbound polling resolves empty sender_email to HR/GA HO operational mailbox and persists it.
     */
    public function test_inbound_polling_fallbacks_and_persists_empty_sender_email(): void
    {
        $inquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-202611-0092',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'sender_email' => null, // empty sender_email
            'recipient_email' => 'booking@antavaya.co.id',
            'graph_conversation_id' => 'conv-fallback-002',
            'status' => 'quoted',
            'sent_at' => now()->subDay(),
            'created_by' => $this->hrdUser->id,
        ]);

        $this->assertNull($inquiry->sender_email);

        Http::fake([
            'https://login.microsoftonline.com/*/oauth2/v2.0/token' => Http::response(['access_token' => 'token-test', 'expires_in' => 3600], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/mailFolders/inbox/messages*' => Http::response([
                'value' => [],
            ], 200),
        ]);

        $service = app(MicrosoftGraphMailService::class);
        $result = $service->pollActiveInquiries();

        $this->assertEquals(1, $result['checked_mailboxes']);
        $this->assertEquals('mia@rapidinfrastruktur.com', $inquiry->fresh()->sender_email);
    }

    /**
     * 18. Polling specific inquiry ID works via command and service.
     */
    public function test_inbound_polling_for_specific_inquiry(): void
    {
        $inquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-202611-0093',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'sender_email' => null,
            'recipient_email' => 'booking@antavaya.co.id',
            'status' => 'quoted',
            'created_by' => $this->hrdUser->id,
        ]);

        Http::fake([
            'https://login.microsoftonline.com/*/oauth2/v2.0/token' => Http::response(['access_token' => 'token-test', 'expires_in' => 3600], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/mailFolders/inbox/messages*' => Http::response([
                'value' => [],
            ], 200),
        ]);

        $this->artisan('travel:poll-inbound', ['--inquiry' => $inquiry->id])
            ->expectsOutputToContain('Checked 1 mailbox(es).')
            ->assertExitCode(0);

        $this->assertEquals('mia@rapidinfrastruktur.com', $inquiry->fresh()->sender_email);
    }

    /**
     * 19. HR/GA HO dapat mengembalikan Travel Request untuk revisi dengan catatan.
     */
    public function test_travel_request_can_be_returned_for_revision_by_hr_ho(): void
    {
        $this->assertEquals('pending', $this->travelRequest->status);

        $response = $this->actingAs($this->hrdUser)->post(route('travel.requests.revision', $this->travelRequest), [
            'revision_notes' => 'Mohon ubah waktu keberangkatan menjadi penerbangan siang hari.',
        ]);
        $response->assertStatus(302);

        $this->travelRequest->refresh();
        $this->assertEquals('pending', $this->travelRequest->status);
        $this->assertStringContainsString('Catatan Revisi dari HR/GA HO', $this->travelRequest->notes);
        $this->assertStringContainsString('penerbangan siang hari', $this->travelRequest->notes);
    }

    /**
     * 20. Pemilihan opsi penawaran oleh requestor TIDAK mengirimkan final confirmation ke vendor.
     */
    public function test_requestor_selection_does_not_send_final_booking_confirmation_to_vendor(): void
    {
        Mail::fake();

        $inquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-202611-0094',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'booking@antavaya.co.id',
            'status' => 'quoted',
            'created_by' => $this->hrdUser->id,
        ]);

        $pkg = VendorQuotationPackage::create([
            'quotation_number' => 'QUO-202611-0094',
            'travel_inquiry_id' => $inquiry->id,
            'vendor_id' => $this->vendor->id,
            'package_name' => 'Opsi Batik Air Pagi',
            'total_estimated_cost' => 1800000,
            'valid_until' => now()->addDay(),
            'status' => 'submitted',
        ]);

        // Requestor selects package
        $response = $this->actingAs($this->siteUser)->post(route('travel.quotations.select', $pkg), [
            'notes' => 'Pilih opsi pagi karena ada rapat jam 13:00.',
        ]);
        $response->assertStatus(302);

        $pkg->refresh();
        $this->assertEquals('selected', $pkg->status);

        // Booking is created in DB
        $booking = TravelBooking::where('travel_request_id', $this->travelRequest->id)->first();
        $this->assertNotNull($booking);

        // Verify NO outbound email was sent to vendor automatically
        $this->assertEquals(0, VendorEmailMessage::where('travel_booking_id', $booking->id)->count());
        Mail::assertNothingSent();
    }

    /**
     * 21. Inbound polling pasca final confirmation menangkap e-ticket/voucher dari vendor dan menyimpannya di private storage.
     */
    public function test_inbound_polling_after_final_confirmation_links_booking_and_stores_eticket(): void
    {
        $inquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-202611-0095',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'booking@antavaya.co.id',
            'graph_conversation_id' => 'conv-bkg-0095',
            'status' => 'quoted',
            'created_by' => $this->hrdUser->id,
        ]);

        $pkg = VendorQuotationPackage::create([
            'quotation_number' => 'QUO-202611-0095',
            'travel_inquiry_id' => $inquiry->id,
            'vendor_id' => $this->vendor->id,
            'package_name' => 'Opsi Terpilih',
            'total_estimated_cost' => 2000000,
            'valid_until' => now()->addDay(),
            'status' => 'selected',
        ]);

        $booking = TravelBooking::create([
            'booking_number' => 'BKG-202611-0095',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'vendor_quotation_package_id' => $pkg->id,
            'status' => 'confirmed',
            'total_actual_amount' => 2000000,
            'confirmed_at' => now(),
            'confirmed_by' => $this->hrdUser->id,
        ]);

        $mockTicketPdf = base64_encode('%PDF-1.4 E-Ticket Garuda GA-582 PNR: ABCDEF');

        Http::fake([
            'https://login.microsoftonline.com/*/oauth2/v2.0/token' => Http::response(['access_token' => 'token-123', 'expires_in' => 3600], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/mailFolders/inbox/messages*' => Http::response([
                'value' => [
                    [
                        'id' => 'msg-ticket-001',
                        'conversationId' => 'conv-bkg-0095',
                        'internetMessageId' => '<ticket-001@antavaya.co.id>',
                        'subject' => 'Re: [EIMS] Final Booking Confirmation BKG-202611-0095 - E-Ticket Terlampir',
                        'from' => [
                            'emailAddress' => [
                                'address' => 'booking@antavaya.co.id',
                                'name' => 'Antavaya Ticketing',
                            ],
                        ],
                        'receivedDateTime' => now()->toIso8601String(),
                        'bodyPreview' => 'Berikut terlampir e-ticket penerbangan Garuda untuk penumpang Budi Santoso.',
                        'body' => ['content' => '<p>E-ticket terlampir.</p>'],
                        'hasAttachments' => true,
                    ],
                ],
            ], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/messages/msg-ticket-001/attachments' => Http::response([
                'value' => [
                    [
                        '@odata.type' => '#microsoft.graph.fileAttachment',
                        'id' => 'att-ticket-001',
                        'name' => 'eticket_garuda_BKG0095.pdf',
                        'contentType' => 'application/pdf',
                        'contentBytes' => $mockTicketPdf,
                        'isInline' => false,
                    ],
                ],
            ], 200),
        ]);

        // Run inbound polling
        $service = app(MicrosoftGraphMailService::class);
        $result = $service->pollActiveInquiries();

        $this->assertEquals(1, $result['checked_mailboxes']);
        $this->assertEquals(1, $result['new_messages']);
        $this->assertEquals(1, $result['attachments_saved']);

        // Inbound message is correctly linked to the booking
        $inboundMsg = VendorEmailMessage::where('graph_message_id', 'msg-ticket-001')->firstOrFail();
        $this->assertEquals($booking->id, $inboundMsg->travel_booking_id);
        $this->assertEquals($inquiry->id, $inboundMsg->travel_inquiry_id);
        $this->assertEquals('booking@antavaya.co.id', $inboundMsg->sender_email);
        $this->assertEquals('mia@rapidinfrastruktur.com', $inboundMsg->recipient_email);

        // Attachment is securely stored
        $attachment = VendorEmailAttachment::where('vendor_email_message_id', $inboundMsg->id)->firstOrFail();
        $this->assertEquals('eticket_garuda_BKG0095.pdf', $attachment->attachment_name);
        Storage::disk('local')->assertExists($attachment->file_path);

        // Booking status remains confirmed until verified by HR/GA HO (no auto status mutation on raw email)
        $this->assertEquals('confirmed', $booking->fresh()->status);
    }

    /**
     * 22. HR/GA HO memverifikasi dokumen dan menetapkan status Ticket/Voucher Issued.
     */
    public function test_hr_ho_can_verify_documents_and_issue_tickets(): void
    {
        $this->travelRequest->update(['status' => 'booked']);

        $inquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-202611-0096',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'booking@antavaya.co.id',
            'status' => 'quoted',
            'created_by' => $this->hrdUser->id,
        ]);

        $pkg = VendorQuotationPackage::create([
            'quotation_number' => 'QUO-202611-0096',
            'travel_inquiry_id' => $inquiry->id,
            'vendor_id' => $this->vendor->id,
            'package_name' => 'Opsi Garuda',
            'total_estimated_cost' => 1500000,
            'valid_until' => now()->addDay(),
            'status' => 'selected',
        ]);

        $booking = TravelBooking::create([
            'booking_number' => 'BKG-202611-0096',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'vendor_quotation_package_id' => $pkg->id,
            'status' => 'confirmed',
            'total_actual_amount' => 1500000,
            'confirmed_at' => now(),
            'confirmed_by' => $this->hrdUser->id,
        ]);

        $service = TravelBookingService::create([
            'travel_booking_id' => $booking->id,
            'service_type' => 'flight',
            'service_name' => 'Garuda GA-100',
            'actual_cost' => 1500000,
            'status' => 'booked',
        ]);

        \App\Models\Travel\TravelTicket::create([
            'ticket_number' => 'TCK-0096',
            'travel_booking_id' => $booking->id,
            'travel_booking_service_id' => $service->id,
            'ticket_type' => 'flight_eticket',
            'file_path' => 'travel/tickets/tck96.pdf',
            'file_name' => 'tck96.pdf',
            'uploaded_by' => $this->hrdUser->id,
            'uploaded_at' => now(),
            'is_verified' => false,
        ]);

        $response = $this->actingAs($this->hrdUser)->post(route('travel.bookings.issue-ticket', $booking));
        $response->assertStatus(302);

        $booking->refresh();
        $this->assertEquals('verified', $booking->status);
        $this->assertEquals('ticket_issued', $this->travelRequest->fresh()->status);
        $this->assertStringContainsString('Tiket/Voucher diverifikasi & ditetapkan oleh HR/GA HO', $booking->notes);
    }

    /**
     * 23. Requestor dapat melihat booking dan mengunduh berkas tiket/lampiran sesuai hak akses.
     */
    public function test_requester_can_view_booking_and_download_attachments(): void
    {
        $inquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-202611-0097',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'booking@antavaya.co.id',
            'status' => 'quoted',
            'created_by' => $this->hrdUser->id,
        ]);

        $pkg = VendorQuotationPackage::create([
            'quotation_number' => 'QUO-202611-0097',
            'travel_inquiry_id' => $inquiry->id,
            'vendor_id' => $this->vendor->id,
            'package_name' => 'Opsi Terpilih',
            'total_estimated_cost' => 1500000,
            'valid_until' => now()->addDay(),
            'status' => 'selected',
        ]);

        $booking = TravelBooking::create([
            'booking_number' => 'BKG-202611-0097',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'vendor_quotation_package_id' => $pkg->id,
            'status' => 'ticket_issued',
            'total_actual_amount' => 1500000,
            'confirmed_at' => now(),
            'confirmed_by' => $this->hrdUser->id,
        ]);

        $message = VendorEmailMessage::create([
            'travel_inquiry_id' => $inquiry->id,
            'travel_booking_id' => $booking->id,
            'direction' => 'inbound',
            'sender_email' => 'booking@antavaya.co.id',
            'recipient_email' => 'mia@rapidinfrastruktur.com',
            'subject' => 'Tiket Terbit',
            'sent_or_received_at' => now(),
        ]);

        $filePath = 'travel/email-attachments/' . $inquiry->id . '/eticket_final.pdf';
        Storage::disk('local')->put($filePath, 'Mock Final PDF');

        $attachment = VendorEmailAttachment::create([
            'vendor_email_message_id' => $message->id,
            'attachment_name' => 'eticket_final.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 2048,
            'file_path' => $filePath,
        ]);

        // Requestor can view the booking
        $this->actingAs($this->siteUser)->get(route('travel.bookings.show', $booking))
            ->assertStatus(200);

        // Requestor can download the attachment
        $this->actingAs($this->siteUser)->get(route('travel.email-attachments.download', $attachment))
            ->assertStatus(200);
    }

    /**
     * Helper to create an approved Flight + Hotel Project Travel Request with optional categories.
     */
    protected function createCategoryTravelRequest(bool $withFlight = true, bool $withHotel = true): TravelRequest
    {
        $tr = TravelRequest::create([
            'request_number' => TravelRequest::generateRequestNumber(),
            'source_type' => 'project',
            'project_id' => $this->project->id,
            'travel_category' => 'domestic',
            'status' => 'approved',
            'request_date' => now()->toDateString(),
            'departure_date' => now()->addDays(5)->toDateString(),
            'return_date' => now()->addDays(8)->toDateString(),
            'origin' => $withFlight ? 'Jakarta (CGK)' : null,
            'destination' => 'Balikpapan',
            'preferred_airline' => $withFlight ? 'Garuda Indonesia' : null,
            'preferred_hotel' => $withHotel ? 'Hotel Santika Premiere' : null,
            'need_flight' => $withFlight,
            'need_hotel' => $withHotel,
            'need_local_transport' => false,
            'created_by' => $this->siteUser->id,
        ]);

        if ($withFlight) {
            TravelRequestPassenger::create([
                'travel_request_id' => $tr->id,
                'project_id' => $this->project->id,
                'passenger_name' => 'Hafizd Muhammad (Flight)',
                'id_card_type' => 'ktp',
                'id_card_number' => '1471072709960021',
                'gender' => 'male',
                'phone_number' => '08123456789',
                'origin' => 'Jakarta (CGK)',
                'destination' => 'Balikpapan (BPN)',
                'ticket_booking_plan' => 'pp',
                'departure_date' => now()->addDays(5)->toDateString(),
                'departure_time_window' => 'Pagi 08:00',
                'return_date' => now()->addDays(8)->toDateString(),
                'return_time_window' => 'Sore 17:00',
            ]);
        }

        if ($withHotel) {
            TravelRequestPassenger::create([
                'travel_request_id' => $tr->id,
                'project_id' => $this->project->id,
                'passenger_name' => 'Rudi Hartono (Hotel)',
                'id_card_type' => 'ktp',
                'id_card_number' => '3201012233440009',
                'gender' => 'male',
                'phone_number' => '08199988877',
                'origin' => null,
                'destination' => 'Kota Balikpapan Center',
                'ticket_booking_plan' => 'hotel',
                'departure_date' => now()->addDays(5)->toDateString(),
                'return_date' => now()->addDays(8)->toDateString(),
                'return_time_window' => '2',
                'preferred_hotel' => 'Hotel Santika Premiere',
            ]);
        }

        return $tr;
    }

    protected function seedCategoryContactsForVendor(bool $withHotel = true): array
    {
        $flightContact = VendorCategoryContact::updateOrCreate(
            ['vendor_id' => $this->vendor->id, 'service_category' => 'flight'],
            [
                'pic_name' => 'Andi Flight Specialist',
                'email_to' => 'flight.desk@antavaya.co.id',
                'email_cc' => 'flight.cc1@antavaya.co.id; flight.cc2@antavaya.co.id',
            ]
        );

        $hotelContact = null;
        if ($withHotel) {
            $hotelContact = VendorCategoryContact::updateOrCreate(
                ['vendor_id' => $this->vendor->id, 'service_category' => 'hotel'],
                [
                    'pic_name' => 'Rina Hotel Reservation',
                    'email_to' => 'hotel.desk@antavaya.co.id',
                    'email_cc' => 'hotel.cc1@antavaya.co.id',
                ]
            );
        }

        return ['flight' => $flightContact, 'hotel' => $hotelContact];
    }

    /**
     * Batch 4G-2 (1): Flight only menghasilkan satu inquiry Flight.
     */
    public function test_batch_4g_01_flight_only_creates_single_flight_inquiry(): void
    {
        Queue::fake();
        $this->seedCategoryContactsForVendor(withHotel: false);
        $tr = $this->createCategoryTravelRequest(withFlight: true, withHotel: false);

        $this->actingAs($this->hrdUser)->post(route('travel.inquiries.store'), [
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendor->id,
        ])->assertRedirect();

        $inquiries = TravelInquiry::where('travel_request_id', $tr->id)->get();
        $this->assertCount(1, $inquiries);
        $this->assertStringEndsWith('-FLT', $inquiries->first()->inquiry_number);
        $this->assertSame('flight', $inquiries->first()->service_category);
        $this->assertSame('flight.desk@antavaya.co.id', $inquiries->first()->recipient_email);
    }

    /**
     * Batch 4G-2 (2): Hotel only menghasilkan satu inquiry Hotel.
     */
    public function test_batch_4g_02_hotel_only_creates_single_hotel_inquiry(): void
    {
        Queue::fake();
        $this->seedCategoryContactsForVendor(withHotel: true);
        $tr = $this->createCategoryTravelRequest(withFlight: false, withHotel: true);

        $this->actingAs($this->hrdUser)->post(route('travel.inquiries.store'), [
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendor->id,
        ])->assertRedirect();

        $inquiries = TravelInquiry::where('travel_request_id', $tr->id)->get();
        $this->assertCount(1, $inquiries);
        $this->assertStringEndsWith('-HTL', $inquiries->first()->inquiry_number);
        $this->assertSame('hotel', $inquiries->first()->service_category);
        $this->assertSame('hotel.desk@antavaya.co.id', $inquiries->first()->recipient_email);
    }

    /**
     * Batch 4G-2 (3): Flight dan Hotel menghasilkan dua inquiry independen.
     */
    public function test_batch_4g_03_flight_and_hotel_creates_two_independent_inquiries(): void
    {
        Queue::fake();
        $this->seedCategoryContactsForVendor(withHotel: true);
        $tr = $this->createCategoryTravelRequest(withFlight: true, withHotel: true);

        $this->actingAs($this->hrdUser)->post(route('travel.inquiries.store'), [
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendor->id,
        ])->assertRedirect();

        $inquiries = TravelInquiry::where('travel_request_id', $tr->id)->orderBy('id')->get();
        $this->assertCount(2, $inquiries);

        $flightInq = $inquiries->firstWhere('service_category', 'flight');
        $hotelInq = $inquiries->firstWhere('service_category', 'hotel');

        $this->assertNotNull($flightInq);
        $this->assertNotNull($hotelInq);
        $this->assertMatchesRegularExpression('/^INQ-\d{6}-\d{4}-FLT$/', $flightInq->inquiry_number);
        $this->assertMatchesRegularExpression('/^INQ-\d{6}-\d{4}-HTL$/', $hotelInq->inquiry_number);
        $this->assertSame(substr($flightInq->inquiry_number, 0, -4), substr($hotelInq->inquiry_number, 0, -4));

        Queue::assertPushed(SendTravelInquiryEmailJob::class, 2);
    }

    /**
     * Batch 4G-2 (4 & 5): Email Flight menggunakan kontak kategori Flight; Email Hotel menggunakan kontak kategori Hotel.
     */
    public function test_batch_4g_04_and_05_emails_route_to_respective_category_contacts(): void
    {
        $this->fakeGraphEndpoints();
        $this->seedCategoryContactsForVendor(withHotel: true);
        $tr = $this->createCategoryTravelRequest(withFlight: true, withHotel: true);

        $this->actingAs($this->hrdUser)->post(route('travel.inquiries.store'), [
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendor->id,
        ])->assertRedirect();

        $flightInq = TravelInquiry::where('travel_request_id', $tr->id)->where('inquiry_number', 'LIKE', '%-FLT')->firstOrFail();
        $hotelInq = TravelInquiry::where('travel_request_id', $tr->id)->where('inquiry_number', 'LIKE', '%-HTL')->firstOrFail();

        $graphService = app(MicrosoftGraphMailService::class);
        $flightMsg = $graphService->sendInquiry($flightInq);
        $hotelMsg = $graphService->sendInquiry($hotelInq);

        $this->assertSame('flight.desk@antavaya.co.id', $flightMsg->recipient_email);
        $this->assertSame('hotel.desk@antavaya.co.id', $hotelMsg->recipient_email);

        Http::assertSent(function (\Illuminate\Http\Client\Request $request) {
            if (!str_contains($request->url(), '/messages') || str_contains($request->url(), '/send')) {
                return false;
            }
            $data = $request->data();
            $to = $data['toRecipients'][0]['emailAddress']['address'] ?? null;
            $toName = $data['toRecipients'][0]['emailAddress']['name'] ?? null;
            return $to === 'flight.desk@antavaya.co.id' && $toName === 'Andi Flight Specialist';
        });

        Http::assertSent(function (\Illuminate\Http\Client\Request $request) {
            if (!str_contains($request->url(), '/messages') || str_contains($request->url(), '/send')) {
                return false;
            }
            $data = $request->data();
            $to = $data['toRecipients'][0]['emailAddress']['address'] ?? null;
            $toName = $data['toRecipients'][0]['emailAddress']['name'] ?? null;
            return $to === 'hotel.desk@antavaya.co.id' && $toName === 'Rina Hotel Reservation';
        });
    }

    /**
     * Batch 4G-2 (6): CC kategori tergabung dengan CC internal secara benar tanpa duplikasi.
     */
    public function test_batch_4g_06_category_cc_merges_with_internal_cc_without_duplicates(): void
    {
        $this->fakeGraphEndpoints();
        $this->seedCategoryContactsForVendor(withHotel: true);

        // Include duplicate internal email inside vendor category CC to test deduplication
        VendorCategoryContact::where('vendor_id', $this->vendor->id)
            ->where('service_category', 'flight')
            ->update([
                'email_cc' => 'hafizd@rapidinfrastruktur.com; flight.cc1@antavaya.co.id; flight.cc1@antavaya.co.id; flight.desk@antavaya.co.id',
            ]);

        $tr = $this->createCategoryTravelRequest(withFlight: true, withHotel: false);
        $this->actingAs($this->hrdUser)->post(route('travel.inquiries.store'), [
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendor->id,
        ])->assertRedirect();

        $flightInq = TravelInquiry::where('travel_request_id', $tr->id)->firstOrFail();
        app(MicrosoftGraphMailService::class)->sendInquiry($flightInq);

        Http::assertSent(function (\Illuminate\Http\Client\Request $request) {
            if (!str_contains($request->url(), '/messages') || str_contains($request->url(), '/send')) {
                return false;
            }
            $ccList = collect($request->data()['ccRecipients'] ?? [])
                ->pluck('emailAddress.address')
                ->map(fn ($e) => strtolower($e))
                ->all();

            return in_array('hafizd@rapidinfrastruktur.com', $ccList, true)
                && in_array('iwan.krisnawan@rapidinfrastruktur.com', $ccList, true)
                && in_array('flight.cc1@antavaya.co.id', $ccList, true)
                && !in_array('flight.desk@antavaya.co.id', $ccList, true)
                && count($ccList) === count(array_unique($ccList));
        });
    }

    /**
     * Batch 4G-2 (7): Kontak kategori kosong menyebabkan validasi gagal tanpa fallback ke vendors.email.
     */
    public function test_batch_4g_07_missing_category_contact_fails_validation_without_fallback(): void
    {
        Queue::fake();
        // Only seed Flight contact; Hotel contact is intentionally missing even though $this->vendor->email exists
        $this->seedCategoryContactsForVendor(withHotel: false);
        $this->assertNotEmpty($this->vendor->email);

        $tr = $this->createCategoryTravelRequest(withFlight: true, withHotel: true);

        $res = $this->actingAs($this->hrdUser)->post(route('travel.inquiries.store'), [
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendor->id,
        ]);

        $res->assertSessionHasErrors(['vendor_id']);
        // Atomic rollback: Flight inquiry must also NOT be left half-created
        $this->assertSame(0, TravelInquiry::where('travel_request_id', $tr->id)->count());
        Queue::assertNothingPushed();
    }

    /**
     * Batch 4G-2 (8): Konten email tidak mencampur data Flight dan Hotel.
     */
    public function test_batch_4g_08_email_content_strictly_separates_flight_and_hotel_data(): void
    {
        $this->fakeGraphEndpoints();
        $this->seedCategoryContactsForVendor(withHotel: true);
        $tr = $this->createCategoryTravelRequest(withFlight: true, withHotel: true);

        $this->actingAs($this->hrdUser)->post(route('travel.inquiries.store'), [
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendor->id,
        ])->assertRedirect();

        $flightInq = TravelInquiry::where('travel_request_id', $tr->id)->where('inquiry_number', 'LIKE', '%-FLT')->firstOrFail();
        $hotelInq = TravelInquiry::where('travel_request_id', $tr->id)->where('inquiry_number', 'LIKE', '%-HTL')->firstOrFail();

        $graphService = app(MicrosoftGraphMailService::class);
        $flightMsg = $graphService->sendInquiry($flightInq);
        $hotelMsg = $graphService->sendInquiry($hotelInq);

        // Flight email only has Flight passenger & route, NO Hotel guest or Hotel details
        $this->assertStringContainsString('Hafizd Muhammad (Flight)', $flightMsg->body_html);
        $this->assertStringContainsString('Jakarta (CGK)', $flightMsg->body_html);
        $this->assertStringContainsString('Garuda Indonesia', $flightMsg->body_html);
        $this->assertStringNotContainsString('Rudi Hartono (Hotel)', $flightMsg->body_html);
        $this->assertStringNotContainsString('Kota Balikpapan Center', $flightMsg->body_html);
        $this->assertStringNotContainsString('Hotel Santika Premiere', $flightMsg->body_html);

        // Hotel email only has Hotel guest, location & rooms, NO Flight passenger or Flight details
        $this->assertStringContainsString('Rudi Hartono (Hotel)', $hotelMsg->body_html);
        $this->assertStringContainsString('Kota Balikpapan Center', $hotelMsg->body_html);
        $this->assertStringContainsString('2 Kamar', $hotelMsg->body_html);
        $this->assertStringContainsString('Hotel Santika Premiere', $hotelMsg->body_html);
        $this->assertStringNotContainsString('Hafizd Muhammad (Flight)', $hotelMsg->body_html);
        $this->assertStringNotContainsString('Jakarta (CGK)', $hotelMsg->body_html);
        $this->assertStringNotContainsString('Garuda Indonesia', $hotelMsg->body_html);
    }

    /**
     * Batch 4G-2 (9 & 10): HR/GA Site ditolak ketika membuat inquiry; HR/GA HO dapat membuat inquiry.
     */
    public function test_batch_4g_09_and_10_rbac_for_site_vs_ho_users(): void
    {
        Queue::fake();
        $this->seedCategoryContactsForVendor(withHotel: true);
        $tr = $this->createCategoryTravelRequest(withFlight: true, withHotel: false);

        $this->actingAs($this->siteUser)->get(route('travel.inquiries.create', ['travel_request_id' => $tr->id]))
            ->assertStatus(403);
        $this->actingAs($this->siteUser)->post(route('travel.inquiries.store'), [
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendor->id,
        ])->assertStatus(403);

        $this->actingAs($this->hrdUser)->get(route('travel.inquiries.create', ['travel_request_id' => $tr->id]))
            ->assertOk()
            ->assertSee('flight.desk@antavaya.co.id');
        $this->actingAs($this->hrdUser)->post(route('travel.inquiries.store'), [
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendor->id,
        ])->assertRedirect();

        $this->assertSame(1, TravelInquiry::where('travel_request_id', $tr->id)->count());
    }

    /**
     * Batch 4G-2 (11): Double-click atau request retry tidak membuat inquiry ganda untuk kategori yang sama.
     */
    public function test_batch_4g_11_double_click_or_retry_does_not_create_duplicate_inquiries(): void
    {
        Queue::fake();
        $this->seedCategoryContactsForVendor(withHotel: true);
        $tr = $this->createCategoryTravelRequest(withFlight: true, withHotel: true);

        // First submit succeeds
        $this->actingAs($this->hrdUser)->post(route('travel.inquiries.store'), [
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendor->id,
        ])->assertRedirect();

        $this->assertSame(2, TravelInquiry::where('travel_request_id', $tr->id)->count());

        // Immediate second submit (double-click / retry) fails validation and creates 0 extra records
        $secondRes = $this->actingAs($this->hrdUser)->post(route('travel.inquiries.store'), [
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendor->id,
        ]);
        $secondRes->assertSessionHasErrors(['travel_request_id']);

        $this->assertSame(2, TravelInquiry::where('travel_request_id', $tr->id)->count());
    }

    /**
     * Batch 4G-2 (12): Resend menggunakan inquiry existing dan tidak membuat record atau conversation ID baru.
     */
    public function test_batch_4g_12_resend_uses_existing_inquiry_and_preserves_thread(): void
    {
        Queue::fake();
        $this->fakeGraphEndpoints();
        $this->seedCategoryContactsForVendor(withHotel: false);
        $tr = $this->createCategoryTravelRequest(withFlight: true, withHotel: false);

        $inquiry = TravelInquiry::create([
            'inquiry_number' => TravelInquiry::generateInquiryNumber('flight'),
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendor->id,
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'flight.desk@antavaya.co.id',
            'graph_conversation_id' => 'existing-thread-conv-123',
            'internet_message_id' => '<orig-flight-123@rapidinfrastruktur.com>',
            'status' => 'sent',
            'sent_at' => now()->subHour(),
            'created_by' => $this->hrdUser->id,
        ]);

        $this->actingAs($this->hrdUser)->post(route('travel.inquiries.resend', $inquiry))->assertRedirect();

        // Count stays 1 (no new inquiry created), conversation ID preserved
        $this->assertSame(1, TravelInquiry::where('travel_request_id', $tr->id)->count());
        $this->assertSame('existing-thread-conv-123', $inquiry->fresh()->graph_conversation_id);

        app(MicrosoftGraphMailService::class)->sendInquiry($inquiry->fresh(), forceResend: true);

        Http::assertSent(function (\Illuminate\Http\Client\Request $request) use ($inquiry) {
            if (!str_contains($request->url(), '/messages') || str_contains($request->url(), '/send')) {
                return false;
            }
            $data = $request->data();
            $headers = collect($data['internetMessageHeaders'] ?? []);
            $inReplyTo = $headers->firstWhere('name', 'In-Reply-To')['value'] ?? null;
            $references = $headers->firstWhere('name', 'References')['value'] ?? null;

            // conversationId property must NOT be written (read-only)
            // Threading is achieved via RFC 5322 In-Reply-To and References headers
            return !isset($data['conversationId'])
                && $inReplyTo === '<orig-flight-123@rapidinfrastruktur.com>'
                && $references === '<orig-flight-123@rapidinfrastruktur.com>';
        });
    }

    /**
     * Batch 4G-2 (13 & 14): Quotation Flight tidak mengunci Hotel, Quotation Hotel tidak mengunci Flight,
     * dan TravelRequest tetap booked hingga seluruh kategori aktif terverifikasi.
     */
    public function test_batch_4g_13_and_14_flight_and_hotel_quotations_remain_independent(): void
    {
        Queue::fake();
        $this->seedCategoryContactsForVendor(withHotel: true);
        $tr = $this->createCategoryTravelRequest(withFlight: true, withHotel: true);

        $this->actingAs($this->hrdUser)->post(route('travel.inquiries.store'), [
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendor->id,
        ])->assertRedirect();

        $flightInq = TravelInquiry::where('travel_request_id', $tr->id)->where('inquiry_number', 'LIKE', '%-FLT')->firstOrFail();
        $hotelInq = TravelInquiry::where('travel_request_id', $tr->id)->where('inquiry_number', 'LIKE', '%-HTL')->firstOrFail();
        $flightInq->update(['status' => 'sent', 'sent_at' => now()]);
        $hotelInq->update(['status' => 'sent', 'sent_at' => now()]);

        $flightPax = $tr->flightPassengers()->firstOrFail();
        $hotelGuest = $tr->hotelGuests()->firstOrFail();

        // 1. Input & Select Flight Quotation
        $this->actingAs($this->hrdUser)->post(route('travel.quotations.store', $flightInq), [
            'package_name' => 'Opsi Flight Garuda',
            'valid_until' => now()->addDay()->format('Y-m-d H:i:s'),
            'services' => [
                [
                    'service_type' => 'flight',
                    'trip_segment' => 'departure',
                    'service_name' => 'Garuda GA-512',
                    'estimated_cost' => 2500000,
                    'passenger_ids' => [$flightPax->id],
                ],
            ],
        ])->assertRedirect();

        $flightPkg = $flightInq->fresh()->quotations()->firstOrFail();
        $this->actingAs($this->siteUser)->post(route('travel.quotations.select', $flightPkg))->assertRedirect();

        $this->assertSame('booked', $tr->fresh()->status);

        // Verify Hotel inquiry is NOT locked and can still access quotation create, store, and select
        $this->actingAs($this->hrdUser)->get(route('travel.quotations.create', $hotelInq))->assertOk();
        $this->actingAs($this->hrdUser)->post(route('travel.quotations.store', $hotelInq), [
            'package_name' => 'Opsi Hotel Santika',
            'valid_until' => now()->addDay()->format('Y-m-d H:i:s'),
            'services' => [
                [
                    'service_type' => 'hotel',
                    'service_name' => 'Hotel Santika Deluxe',
                    'service_date' => now()->addDays(5)->toDateString(),
                    'service_end_date' => now()->addDays(8)->toDateString(),
                    'estimated_cost' => 3000000,
                    'passenger_ids' => [$hotelGuest->id],
                ],
            ],
        ])->assertRedirect();

        $hotelPkg = $hotelInq->fresh()->quotations()->firstOrFail();
        $this->actingAs($this->siteUser)->post(route('travel.quotations.select', $hotelPkg))->assertRedirect();

        $bookings = TravelBooking::where('travel_request_id', $tr->id)->get();
        $this->assertCount(2, $bookings);
        $flightBkg = $bookings->firstWhere('service_category', 'flight');
        $hotelBkg = $bookings->firstWhere('service_category', 'hotel');
        $this->assertNotNull($flightBkg);
        $this->assertNotNull($hotelBkg);

        // Verify Flight booking first -> Travel Request MUST stay 'booked' because Hotel booking is not verified yet
        $flightSvc = $flightBkg->services()->firstOrFail();
        $flightSvc->update(['status' => 'ticketed']);
        $flightBkg->evaluateStatusAggregation();
        $this->assertSame('verified', $flightBkg->fresh()->status);
        $this->assertSame('booked', $tr->fresh()->status);

        // Verify Hotel booking next -> now BOTH active categories are verified -> Travel Request transitions to 'ticket_issued'
        $hotelSvc = $hotelBkg->services()->firstOrFail();
        $hotelSvc->update(['status' => 'ticketed']);
        $hotelBkg->evaluateStatusAggregation();
        $this->assertSame('verified', $hotelBkg->fresh()->status);
        $this->assertSame('ticket_issued', $tr->fresh()->status);
    }

    /**
     * Batch 4G-2 (15): Email threading & inbound polling tetap terpisah antar Flight dan Hotel.
     */
    public function test_batch_4g_15_email_threading_and_inbound_polling_remain_separated(): void
    {
        $this->seedCategoryContactsForVendor(withHotel: true);
        $tr = $this->createCategoryTravelRequest(withFlight: true, withHotel: true);

        $flightInq = TravelInquiry::create([
            'inquiry_number' => 'INQ-202611-9001-FLT',
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendor->id,
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'flight.desk@antavaya.co.id',
            'graph_conversation_id' => 'conv-flight-thread-9001',
            'status' => 'sent',
            'sent_at' => now()->subHours(2),
            'created_by' => $this->hrdUser->id,
        ]);

        $hotelInq = TravelInquiry::create([
            'inquiry_number' => 'INQ-202611-9001-HTL',
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendor->id,
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'hotel.desk@antavaya.co.id',
            'graph_conversation_id' => 'conv-hotel-thread-9001',
            'status' => 'sent',
            'sent_at' => now()->subHours(2),
            'created_by' => $this->hrdUser->id,
        ]);

        Http::fake([
            'https://login.microsoftonline.com/*/oauth2/v2.0/token' => Http::response(['access_token' => 'tok', 'expires_in' => 3600], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/mailFolders/inbox/messages*' => Http::response([
                'value' => [
                    [
                        'id' => 'msg-in-flight-9001',
                        'conversationId' => 'conv-flight-thread-9001',
                        'internetMessageId' => '<rep-flt-9001@antavaya.co.id>',
                        'subject' => 'Re: Permintaan Penawaran [INQ-202611-9001-FLT]',
                        'from' => ['emailAddress' => ['address' => 'flight.desk@antavaya.co.id', 'name' => 'Andi Flight']],
                        'receivedDateTime' => now()->subMinutes(10)->toIso8601String(),
                        'bodyPreview' => 'Penawaran Garuda tersedia.',
                        'body' => ['content' => '<p>Penawaran Garuda tersedia.</p>'],
                        'hasAttachments' => false,
                    ],
                    [
                        'id' => 'msg-in-hotel-9001',
                        'conversationId' => 'conv-hotel-thread-9001',
                        'internetMessageId' => '<rep-htl-9001@antavaya.co.id>',
                        'subject' => 'Re: Permintaan Penawaran [INQ-202611-9001-HTL]',
                        'from' => ['emailAddress' => ['address' => 'hotel.desk@antavaya.co.id', 'name' => 'Rina Hotel']],
                        'receivedDateTime' => now()->subMinutes(5)->toIso8601String(),
                        'bodyPreview' => 'Penawaran Santika tersedia.',
                        'body' => ['content' => '<p>Penawaran Santika tersedia.</p>'],
                        'hasAttachments' => false,
                    ],
                ],
            ], 200),
            'https://graph.microsoft.com/v1.0/users/*/messages/*/reply' => Http::response(null, 202),
        ]);

        $res = app(MicrosoftGraphMailService::class)->pollActiveInquiries();
        $this->assertSame(2, $res['new_messages']);

        $this->assertDatabaseHas('vendor_email_messages', [
            'travel_inquiry_id' => $flightInq->id,
            'direction' => 'inbound',
            'sender_email' => 'flight.desk@antavaya.co.id',
            'matching_status' => 'matched',
        ]);
        $this->assertDatabaseHas('vendor_email_messages', [
            'travel_inquiry_id' => $hotelInq->id,
            'direction' => 'inbound',
            'sender_email' => 'hotel.desk@antavaya.co.id',
            'matching_status' => 'matched',
        ]);
        $this->assertSame(1, $flightInq->emailMessages()->where('direction', 'inbound')->count());
        $this->assertSame(1, $hotelInq->emailMessages()->where('direction', 'inbound')->count());
    }

    /**
     * Batch 4G-2 (16): Kegagalan pengiriman satu kategori tidak membatalkan kategori lainnya.
     */
    public function test_batch_4g_16_delivery_failure_of_one_category_does_not_cancel_other_category(): void
    {
        Queue::fake();
        $this->seedCategoryContactsForVendor(withHotel: true);
        $tr = $this->createCategoryTravelRequest(withFlight: true, withHotel: true);

        $this->actingAs($this->hrdUser)->post(route('travel.inquiries.store'), [
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendor->id,
        ])->assertRedirect();

        $flightInq = TravelInquiry::where('travel_request_id', $tr->id)->where('inquiry_number', 'LIKE', '%-FLT')->firstOrFail();
        $hotelInq = TravelInquiry::where('travel_request_id', $tr->id)->where('inquiry_number', 'LIKE', '%-HTL')->firstOrFail();

        // First send fails for Flight, second succeeds for Hotel
        Http::fake([
            'https://login.microsoftonline.com/*/oauth2/v2.0/token' => Http::response(['access_token' => 'tok', 'expires_in' => 3600], 200),
            'https://graph.microsoft.com/v1.0/users/*/messages' => function () {
                static $c = 1;
                $idx = $c++;
                return Http::response([
                    'id' => "draft-msg-{$idx}",
                    'conversationId' => "conv-thread-{$idx}",
                    'internetMessageId' => "<inq-sim-{$idx}@rapidinfrastruktur.com>",
                ], 201);
            },
            'https://graph.microsoft.com/v1.0/users/*/messages/*/send' => Http::sequence()
                ->push(['error' => ['message' => 'Simulated Graph failure for Flight']], 500)
                ->push(null, 202),
        ]);

        $flightJob = new SendTravelInquiryEmailJob($flightInq->id);
        try {
            $flightJob->handle();
            $this->fail('Expected failure exception was not thrown for Flight inquiry.');
        } catch (\Throwable $e) {
            $flightJob->failed($e);
        }

        // Hotel job still runs and succeeds independently
        (new SendTravelInquiryEmailJob($hotelInq->id))->handle();

        $this->assertSame('failed', $flightInq->fresh()->status);
        $this->assertSame('sent', $hotelInq->fresh()->status);
        $this->assertNotNull($hotelInq->fresh()->sent_at);
    }

    /**
     * Batch 4G-2 (17): Inquiry existing (tanpa suffix kategori) tetap dapat dibaca dan diproses.
     */
    public function test_batch_4g_17_legacy_inquiries_without_suffix_remain_readable_and_processable(): void
    {
        $this->fakeGraphEndpoints();
        $this->travelRequest->update(['status' => 'in_inquiry']);

        $legacyInquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-202611-0555',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'booking@antavaya.co.id',
            'status' => 'sent',
            'sent_at' => now()->subHour(),
            'created_by' => $this->hrdUser->id,
        ]);

        $this->assertNull($legacyInquiry->service_category);
        $this->assertSame('Gabungan (Legacy)', $legacyInquiry->category_label);

        $this->actingAs($this->hrdUser)->get(route('travel.inquiries.show', $legacyInquiry))
            ->assertOk()
            ->assertSee('INQ-202611-0555')
            ->assertSee('Gabungan (Legacy)');

        $pax = $this->travelRequest->passengers()->firstOrFail();
        $this->actingAs($this->hrdUser)->post(route('travel.quotations.store', $legacyInquiry), [
            'package_name' => 'Paket Legacy Komplit',
            'valid_until' => now()->addDay()->format('Y-m-d H:i:s'),
            'services' => [
                [
                    'service_type' => 'flight',
                    'trip_segment' => 'departure',
                    'service_name' => 'Garuda Legacy',
                    'estimated_cost' => 1800000,
                    'passenger_ids' => [$pax->id],
                ],
            ],
        ])->assertRedirect();

        $this->assertSame('quoted', $legacyInquiry->fresh()->status);
    }

    /**
     * Batch 4G-4 (1): Tombol resend di UI tampil untuk status failed, email_failed_at, pending, dan queued tanpa sent_at.
     */
    public function test_batch_4g_4_ui_resend_button_visibility(): void
    {
        $this->seedCategoryContactsForVendor(withHotel: false);
        $tr = $this->createCategoryTravelRequest(withFlight: true, withHotel: false);

        // State 1: pending -> Resend must be visible
        $pendingInq = TravelInquiry::create([
            'inquiry_number' => 'INQ-202611-7001-FLT',
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendor->id,
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'flight.desk@antavaya.co.id',
            'status' => 'pending',
            'sent_at' => null,
            'created_by' => $this->hrdUser->id,
        ]);
        $this->actingAs($this->hrdUser)->get(route('travel.inquiries.show', $pendingInq))
            ->assertOk()
            ->assertSee('Kirim Ulang Email');

        // State 2: queued without sent_at -> Resend must be visible
        $queuedInq = TravelInquiry::create([
            'inquiry_number' => 'INQ-202611-7002-FLT',
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendor->id,
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'flight.desk@antavaya.co.id',
            'status' => 'queued',
            'sent_at' => null,
            'created_by' => $this->hrdUser->id,
        ]);
        $this->actingAs($this->hrdUser)->get(route('travel.inquiries.show', $queuedInq))
            ->assertOk()
            ->assertSee('Kirim Ulang Email');

        // State 3: failed -> Resend must be visible
        $failedInq = TravelInquiry::create([
            'inquiry_number' => 'INQ-202611-7003-FLT',
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendor->id,
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'flight.desk@antavaya.co.id',
            'status' => 'failed',
            'email_failed_at' => now(),
            'email_last_error' => 'Connection timeout',
            'sent_at' => null,
            'created_by' => $this->hrdUser->id,
        ]);
        $this->actingAs($this->hrdUser)->get(route('travel.inquiries.show', $failedInq))
            ->assertOk()
            ->assertSee('Kirim Ulang Email');

        // State 4: successfully sent -> Resend must NOT be visible
        $sentInq = TravelInquiry::create([
            'inquiry_number' => 'INQ-202611-7004-FLT',
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendor->id,
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'flight.desk@antavaya.co.id',
            'status' => 'sent',
            'sent_at' => now(),
            'created_by' => $this->hrdUser->id,
        ]);
        $this->actingAs($this->hrdUser)->get(route('travel.inquiries.show', $sentInq))
            ->assertOk()
            ->assertDontSee('Kirim Ulang Email');
    }

    /**
     * Batch 4G-4 (2): Resend menggunakan ID inquiry yang sama dan tidak membuat inquiry baru.
     */
    public function test_batch_4g_4_resend_uses_same_inquiry_id_and_does_not_create_new_record(): void
    {
        Queue::fake();
        $this->seedCategoryContactsForVendor(withHotel: false);
        $tr = $this->createCategoryTravelRequest(withFlight: true, withHotel: false);

        $inquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-202611-7010-FLT',
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendor->id,
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'flight.desk@antavaya.co.id',
            'status' => 'failed',
            'email_failed_at' => now(),
            'created_by' => $this->hrdUser->id,
        ]);

        $inquiryId = $inquiry->id;

        $this->actingAs($this->hrdUser)->post(route('travel.inquiries.resend', $inquiry))->assertRedirect();

        $this->assertSame(1, TravelInquiry::where('travel_request_id', $tr->id)->count());
        $freshInq = $inquiry->fresh();
        $this->assertSame($inquiryId, $freshInq->id);
        $this->assertSame('queued', $freshInq->status);
        $this->assertNull($freshInq->email_failed_at);

        Queue::assertPushed(SendTravelInquiryEmailJob::class, function ($job) use ($inquiryId) {
            return $job->inquiryId === $inquiryId && $job->forceResend === true;
        });
    }

    /**
     * Batch 4G-4 (3): Concurrency protection - TravelInquiry::withSequenceLock & deteksi duplikasi sekuens.
     */
    public function test_batch_4g_4_concurrency_lock_and_sequence_generation(): void
    {
        // 1. withSequenceLock executes callback safely
        $executed = false;
        $result = TravelInquiry::withSequenceLock('202611', function () use (&$executed) {
            $executed = true;
            return 'locked_and_executed';
        });

        $this->assertTrue($executed);
        $this->assertSame('locked_and_executed', $result);

        // 2. isDuplicateInquiryNumberException accurately identifies unique constraint violations on inquiry_number
        $fakePdoEx = new \PDOException("Duplicate entry 'INQ-202611-0001-FLT' for key 'travel_inquiries.travel_inquiries_inquiry_number_unique'", 23000);
        $queryEx = new \Illuminate\Database\QueryException('mysql', 'insert into travel_inquiries...', [], $fakePdoEx);
        $this->assertTrue(TravelInquiry::isDuplicateInquiryNumberException($queryEx));

        // Different 23000 error (e.g. foreign key) is NOT identified as inquiry_number duplicate
        $fkPdoEx = new \PDOException("Cannot add or update a child row: a foreign key constraint fails", 23000);
        $fkQueryEx = new \Illuminate\Database\QueryException('mysql', 'insert into travel_inquiries...', [], $fkPdoEx);
        $this->assertFalse(TravelInquiry::isDuplicateInquiryNumberException($fkQueryEx));
    }

    /**
     * Batch 4G-4 (4): Microsoft Graph - Draft dibuat, ID tersimpan, dan pengiriman draft berhasil.
     */
    public function test_batch_4g_4_graph_draft_created_and_sent_successfully(): void
    {
        $this->fakeGraphEndpoints();
        $this->seedCategoryContactsForVendor(withHotel: false);
        $tr = $this->createCategoryTravelRequest(withFlight: true, withHotel: false);

        $inquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-202611-7020-FLT',
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendor->id,
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'flight.desk@antavaya.co.id',
            'status' => 'queued',
            'email_queued_at' => now(),
            'sent_at' => null,
            'created_by' => $this->hrdUser->id,
        ]);

        $graphService = app(MicrosoftGraphMailService::class);
        $msg = $graphService->sendInquiry($inquiry);

        $inquiry->refresh();
        $this->assertSame('sent', $inquiry->status);
        $this->assertNotNull($inquiry->sent_at);
        $this->assertNotNull($inquiry->graph_message_id);
        $this->assertNotNull($inquiry->graph_conversation_id);
        $this->assertNotNull($inquiry->internet_message_id);

        $this->assertSame($inquiry->graph_message_id, $msg->graph_message_id);
        $this->assertSame($inquiry->graph_conversation_id, $msg->graph_conversation_id);
    }

    /**
     * Batch 4G-4 (5): Microsoft Graph - Jika send gagal setelah draft dibuat, draft ID tersimpan tetapi status menjadi failed.
     */
    public function test_batch_4g_4_graph_send_failure_after_draft_created_records_failure(): void
    {
        Http::fake([
            'https://login.microsoftonline.com/*/oauth2/v2.0/token' => Http::response(['access_token' => 'mock-token', 'expires_in' => 3600], 200),
            'https://graph.microsoft.com/v1.0/users/*/messages' => Http::response([
                'id' => 'draft-fail-001',
                'conversationId' => 'conv-fail-999',
                'internetMessageId' => '<draft-fail@rapidinfrastruktur.com>',
            ], 201),
            // Send draft fails with 500
            'https://graph.microsoft.com/v1.0/users/*/messages/*/send' => Http::response([
                'error' => ['message' => 'Simulated Exchange send failure'],
            ], 500),
        ]);

        $this->seedCategoryContactsForVendor(withHotel: false);
        $tr = $this->createCategoryTravelRequest(withFlight: true, withHotel: false);

        $inquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-202611-7030-FLT',
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendor->id,
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'flight.desk@antavaya.co.id',
            'status' => 'queued',
            'email_queued_at' => now(),
            'sent_at' => null,
            'created_by' => $this->hrdUser->id,
        ]);

        $graphService = app(MicrosoftGraphMailService::class);

        try {
            $graphService->sendInquiry($inquiry);
            $this->fail('Expected send draft failure was not thrown.');
        } catch (\Throwable $e) {
            $this->assertStringContainsString('Gagal mengirim draft inquiry via Graph', $e->getMessage());
        }

        $inquiry->refresh();
        // Draft IDs were successfully recorded before send
        $this->assertSame('draft-fail-001', $inquiry->graph_message_id);
        $this->assertSame('conv-fail-999', $inquiry->graph_conversation_id);
        // But status is failed, NOT sent!
        $this->assertSame('failed', $inquiry->status);
        $this->assertNull($inquiry->sent_at);
        $this->assertNotNull($inquiry->email_failed_at);
        $this->assertStringContainsString('Simulated Exchange send failure', $inquiry->email_last_error);
    }

    /**
     * Batch 4G-6 (1): MySQL Advisory Lock - Fail-closed saat timeout/gagal acquire lock.
     */
    public function test_batch_4g_6_mysql_lock_fail_closed_on_timeout(): void
    {
        // When lockResult is 0 (timeout), withSequenceLock must throw RuntimeException and NOT run callback
        $lockName = "travel_inquiry_seq_202611";

        DB::shouldReceive('getDriverName')->andReturn('mysql');
        DB::shouldReceive('selectOne')
            ->once()
            ->with("SELECT GET_LOCK(?, ?) as lk", [$lockName, 10])
            ->andReturn((object) ['lk' => 0]);

        // RELEASE_LOCK must NOT be called if lock was not acquired
        DB::shouldReceive('selectOne')->with("SELECT RELEASE_LOCK(?) as rk", [$lockName])->never();

        $callbackRan = false;
        try {
            TravelInquiry::withSequenceLock('202611', function () use (&$callbackRan) {
                $callbackRan = true;
            });
            $this->fail('Expected RuntimeException on lock timeout was not thrown.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Gagal memperoleh MySQL sequence advisory lock', $e->getMessage());
        }

        $this->assertFalse($callbackRan, 'Callback must never be executed if lock was not acquired.');
    }

    /**
     * Batch 4G-6 (2): MySQL Advisory Lock - Release lock selalu dipanggil saat exception di dalam callback.
     */
    public function test_batch_4g_6_mysql_lock_releases_on_callback_exception(): void
    {
        $lockName = "travel_inquiry_seq_202611";

        DB::shouldReceive('getDriverName')->andReturn('mysql');
        DB::shouldReceive('selectOne')
            ->once()
            ->with("SELECT GET_LOCK(?, ?) as lk", [$lockName, 10])
            ->andReturn((object) ['lk' => 1]);

        DB::shouldReceive('selectOne')
            ->once()
            ->with("SELECT RELEASE_LOCK(?) as rk", [$lockName])
            ->andReturn((object) ['rk' => 1]);

        try {
            TravelInquiry::withSequenceLock('202611', function () {
                throw new \InvalidArgumentException('Callback business error');
            });
            $this->fail('Exception inside callback was swallowed.');
        } catch (\InvalidArgumentException $e) {
            $this->assertSame('Callback business error', $e->getMessage());
        }
    }

    /**
     * Batch 4G-6 (3): Microsoft Graph - Pengiriman pertama tidak menyertakan properti conversationId (read-only).
     */
    public function test_batch_4g_6_graph_first_send_payload_excludes_conversation_id(): void
    {
        $this->fakeGraphEndpoints();
        $this->seedCategoryContactsForVendor(withHotel: false);
        $tr = $this->createCategoryTravelRequest(withFlight: true, withHotel: false);

        $inquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-202611-8801-FLT',
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendor->id,
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'flight.desk@antavaya.co.id',
            'status' => 'queued',
            'email_queued_at' => now(),
            'sent_at' => null,
            'created_by' => $this->hrdUser->id,
        ]);

        app(MicrosoftGraphMailService::class)->sendInquiry($inquiry);

        Http::assertSent(function (\Illuminate\Http\Client\Request $request) {
            if (!str_contains($request->url(), '/messages') || str_contains($request->url(), '/send')) {
                return false;
            }
            $data = $request->data();
            // conversationId must NOT be present in draft creation payload
            return !array_key_exists('conversationId', $data);
        });
    }

    /**
     * Batch 4G-6 (4): Sent Items Reconciliation - Mengonfirmasi status sent jika email sudah terkirim oleh Exchange.
     */
    public function test_batch_4g_6_sent_items_reconciliation_recovers_without_duplicate_send(): void
    {
        $this->seedCategoryContactsForVendor(withHotel: false);
        $tr = $this->createCategoryTravelRequest(withFlight: true, withHotel: false);

        $inquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-202611-8802-FLT',
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendor->id,
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'flight.desk@antavaya.co.id',
            'graph_message_id' => 'draft-lost-001',
            'graph_conversation_id' => 'conv-thread-8802',
            'status' => 'failed',
            'email_failed_at' => now()->subMinutes(5),
            'email_last_error' => 'cURL error 28: Operation timed out',
            'sent_at' => null,
            'created_by' => $this->hrdUser->id,
        ]);

        // Exchange Sent Items contains the message that was sent before network timeout
        Http::fake([
            'https://login.microsoftonline.com/*/oauth2/v2.0/token' => Http::response(['access_token' => 'mock-token', 'expires_in' => 3600], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/mailFolders/sentitems/messages*' => Http::response([
                'value' => [
                    [
                        'id' => 'sent-msg-8802',
                        'conversationId' => 'conv-thread-8802',
                        'internetMessageId' => '<inq-8802-sent@rapidinfrastruktur.com>',
                        'subject' => 'Permintaan Penawaran Perjalanan Dinas (Tiket Pesawat) — PT Rapid Infrastruktur Indonesia [INQ-202611-8802-FLT]',
                        'sentDateTime' => now()->subMinutes(4)->toIso8601String(),
                        'toRecipients' => [
                            ['emailAddress' => ['address' => 'flight.desk@antavaya.co.id', 'name' => 'Flight Desk']],
                        ],
                    ],
                ],
            ], 200),
            // No draft create or draft send should be invoked!
            'https://graph.microsoft.com/v1.0/users/*/messages' => Http::response(['error' => 'Should not create new draft'], 500),
            'https://graph.microsoft.com/v1.0/users/*/messages/*/send' => Http::response(['error' => 'Should not send draft'], 500),
        ]);

        $graphService = app(MicrosoftGraphMailService::class);
        $result = $graphService->sendInquiry($inquiry, forceResend: true);

        $inquiry->refresh();
        $this->assertSame('sent', $inquiry->status);
        $this->assertNotNull($inquiry->sent_at);
        $this->assertSame('sent-msg-8802', $inquiry->graph_message_id);
        $this->assertSame('conv-thread-8802', $inquiry->graph_conversation_id);
        $this->assertSame('<inq-8802-sent@rapidinfrastruktur.com>', $inquiry->internet_message_id);
        $this->assertStringContainsString('Email terekonsiliasi dari Sent Items', (string) $inquiry->notes);

        // Verify NO draft was created and NO email was sent again
        Http::assertNotSent(function (\Illuminate\Http\Client\Request $request) {
            return str_contains($request->url(), '/messages') && !str_contains($request->url(), 'sentitems');
        });
    }

    /**
     * Batch 4G-6 (5): Sent Items Reconciliation - Kandidat ambigu (>1) menghentikan pengiriman untuk mencegah duplikasi.
     */
    public function test_batch_4g_6_sent_items_reconciliation_ambiguous_candidates_halts_with_exception(): void
    {
        $this->seedCategoryContactsForVendor(withHotel: false);
        $tr = $this->createCategoryTravelRequest(withFlight: true, withHotel: false);

        $inquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-202611-8803-FLT',
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendor->id,
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'flight.desk@antavaya.co.id',
            'status' => 'failed',
            'created_by' => $this->hrdUser->id,
        ]);

        Http::fake([
            'https://login.microsoftonline.com/*/oauth2/v2.0/token' => Http::response(['access_token' => 'mock-token', 'expires_in' => 3600], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/mailFolders/sentitems/messages*' => Http::response([
                'value' => [
                    [
                        'id' => 'msg-1',
                        'subject' => '[INQ-202611-8803-FLT] Candidate 1',
                        'sentDateTime' => now()->toIso8601String(),
                        'toRecipients' => [['emailAddress' => ['address' => 'flight.desk@antavaya.co.id']]],
                    ],
                    [
                        'id' => 'msg-2',
                        'subject' => '[INQ-202611-8803-FLT] Candidate 2',
                        'sentDateTime' => now()->toIso8601String(),
                        'toRecipients' => [['emailAddress' => ['address' => 'flight.desk@antavaya.co.id']]],
                    ],
                ],
            ], 200),
        ]);

        $graphService = app(MicrosoftGraphMailService::class);

        try {
            $graphService->sendInquiry($inquiry, forceResend: true);
            $this->fail('Expected exception for ambiguous Sent Items candidates was not thrown.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('kandidat email di Sent Items', $e->getMessage());
            $this->assertStringContainsString('mencegah duplikasi pengiriman', $e->getMessage());
        }

        $this->assertSame('failed', $inquiry->fresh()->status);
    }
}
