<?php

namespace Tests\Feature\Notification;

use App\Jobs\Travel\SendVendorOutstandingReportEmailJob;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Notification\NotificationDeliveryLog;
use App\Models\Notification\NotificationSetting;
use App\Models\Position;
use App\Models\Project;
use App\Models\Travel\TravelBooking;
use App\Models\Travel\TravelBookingService;
use App\Models\Travel\TravelOrder;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\TravelRfp;
use App\Models\Travel\TravelRfpOrder;
use App\Models\Travel\Vendor;
use App\Models\Travel\VendorCategoryContact;
use App\Models\Travel\VendorCreditLimit;
use App\Models\User;
use App\Services\Notification\Exceptions\DuplicateDeliveryRequestException;
use App\Services\Notification\NotificationSettingService;
use App\Services\Notification\VendorOutstandingReportDeliveryService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\TestCase;

class VendorOutstandingReportDeliveryEngineTest extends TestCase
{
    use RefreshDatabase;

    protected NotificationSettingService $settingService;
    protected VendorOutstandingReportDeliveryService $deliveryService;
    protected NotificationSetting $setting;
    protected User $financeUser;
    protected User $gaHoUser;
    protected Vendor $vendor;

    protected function setUp(): void
    {
        parent::setUp();

        // Guarantee zero real outbound HTTP / Microsoft Graph / SMTP traffic during tests
        Http::preventStrayRequests();
        Mail::fake();

        $this->settingService = app(NotificationSettingService::class);
        $this->deliveryService = app(VendorOutstandingReportDeliveryService::class);

        $division = Division::create(['name' => 'Finance', 'code' => 'FIN', 'is_active' => true]);
        $position = Position::create(['name' => 'Staff', 'code' => 'FIN-01', 'division_id' => $division->id, 'is_active' => true]);

        $finEmp = Employee::create([
            'nik' => 'FIN-DEL-001',
            'full_name' => 'Dewi Finance',
            'email' => 'dewi.finance@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'Female',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'employee_status' => 'Permanent',
        ]);

        $this->financeUser = User::create([
            'employee_id' => $finEmp->id,
            'username' => 'finance.delivery',
            'email' => null,
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);

        $this->gaHoUser = User::create([
            'username' => 'gaho.delivery',
            'email' => 'gaho.delivery@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);

        $this->vendor = Vendor::create([
            'code' => 'VND-ANTAVAYA',
            'name' => 'PT Antavaya Corporate Travel',
            'email' => 'billing.vendor@antavaya.co.id',
            'contact_person' => 'Rudi Vendor',
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_holder' => 'PT Antavaya Corporate Travel',
            'is_active' => true,
        ]);

        VendorCategoryContact::create([
            'vendor_id' => $this->vendor->id,
            'service_category' => 'flight',
            'pic_name' => 'Vendor Flight Desk',
            'email_to' => 'flight.desk@antavaya.co.id',
            'email_cc' => 'ops.vendor@antavaya.co.id',
        ]);

        VendorCreditLimit::create([
            'vendor_id' => $this->vendor->id,
            'credit_limit' => 100000000,
            'effective_date' => '2026-11-01',
            'updated_by' => $this->financeUser->id,
        ]);

        $this->setting = $this->settingService->ensureTravelOutstandingReportSetting($this->financeUser->id);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function seedSampleUnpaidAndPaidRfps(): TravelRfp
    {
        $project = Project::create([
            'name' => 'Proyek Smelter',
            'location' => 'Sulawesi',
            'cost_center' => 'CC-SML-01',
        ]);

        $req = TravelRequest::create([
            'request_number' => 'TR-VOR-DEL-001',
            'request_date' => '2026-11-01',
            'project_id' => $project->id,
            'origin' => 'Jakarta',
            'destination' => 'Makassar',
            'departure_date' => '2026-11-05',
            'status' => 'approved',
            'source_type' => 'project',
            'created_by' => $this->gaHoUser->id,
        ]);

        $bkg = TravelBooking::create([
            'booking_number' => 'BKG-VOR-DEL-001',
            'travel_request_id' => $req->id,
            'vendor_id' => $this->vendor->id,
            'status' => 'confirmed',
            'confirmed_by' => $this->gaHoUser->id,
            'total_cost' => 10000000,
        ]);

        $svc1 = TravelBookingService::create([
            'travel_booking_id' => $bkg->id,
            'service_type' => 'flight',
            'service_name' => 'Flight Outbound',
            'actual_cost' => 6000000,
            'status' => 'ticketed',
        ]);

        $svc2 = TravelBookingService::create([
            'travel_booking_id' => $bkg->id,
            'service_type' => 'flight',
            'service_name' => 'Flight Return',
            'actual_cost' => 4000000,
            'status' => 'ticketed',
        ]);

        $ord1 = TravelOrder::create([
            'order_number' => 'TO-DEL-001',
            'travel_booking_id' => $bkg->id,
            'travel_booking_service_id' => $svc1->id,
            'travel_request_id' => $req->id,
            'vendor_id' => $this->vendor->id,
            'service_type' => 'flight',
            'service_category' => 'flight',
            'service_name' => 'Flight Outbound',
            'cost_center' => 'CC-SML-01',
            'amount' => 6000000,
            'status' => 'draft',
        ]);

        $ord2 = TravelOrder::create([
            'order_number' => 'TO-DEL-002',
            'travel_booking_id' => $bkg->id,
            'travel_booking_service_id' => $svc2->id,
            'travel_request_id' => $req->id,
            'vendor_id' => $this->vendor->id,
            'service_type' => 'flight',
            'service_category' => 'flight',
            'service_name' => 'Flight Return',
            'cost_center' => 'CC-SML-01',
            'amount' => 4000000,
            'status' => 'draft',
        ]);

        // 1 UNPAID RFP with 2 linked orders (must NOT double-count header DPP 10,000,000 + VAT 110,000 = 10,110,000)
        $unpaidRfp = TravelRfp::create([
            'rfp_number' => 'RFP-UNPAID-001',
            'rfp_date' => '2026-11-10',
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-UNPAID-001',
            'total_dpp' => 10000000,
            'vat_rate' => 0.011,
            'vat_amount' => 110000,
            'total_expenses' => 10110000,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        TravelRfpOrder::create(['travel_rfp_id' => $unpaidRfp->id, 'travel_order_id' => $ord1->id, 'dpp_amount' => 6000000]);
        TravelRfpOrder::create(['travel_rfp_id' => $unpaidRfp->id, 'travel_order_id' => $ord2->id, 'dpp_amount' => 4000000]);

        // 1 PAID RFP (must NEVER be counted in Outstanding Report)
        TravelRfp::create([
            'rfp_number' => 'RFP-PAID-002',
            'rfp_date' => '2026-11-05',
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-PAID-002',
            'total_dpp' => 5000000,
            'vat_rate' => 0.011,
            'vat_amount' => 55000,
            'total_expenses' => 5055000,
            'status' => 'paid',
            'paid_at' => now(),
            'created_by' => $this->gaHoUser->id,
        ]);

        return $unpaidRfp;
    }

    protected function seedDefaultToAndCcRecipients(): void
    {
        $this->settingService->addRecipient($this->setting, [
            'recipient_type' => 'to',
            'name' => 'Internal Finance Lead',
            'email' => 'dewi.finance@rapidinfrastruktur.com',
        ], $this->financeUser->id);

        $this->settingService->addRecipient($this->setting, [
            'recipient_type' => 'to',
            'name' => 'Finance Shared Mailbox',
            'email' => 'finance.shared@rapidinfrastruktur.com',
        ], $this->financeUser->id);

        $this->settingService->addRecipient($this->setting, [
            'recipient_type' => 'cc',
            'name' => 'GA HO Coordinator',
            'email' => 'mia@rapidinfrastruktur.com',
        ], $this->financeUser->id);

        $this->settingService->addRecipient($this->setting, [
            'recipient_type' => 'cc',
            'name' => 'External Financial Oversight',
            'email' => 'oversight@external-group.co.id',
        ], $this->financeUser->id);
    }

    /**
     * Scenarios 1, 2, 3, 4 & 12:
     * - Generates valid PDF attachment without double-counting (excludes PAID RFPs).
     * - Calls Microsoft Graph Draft + Send endpoints.
     * - TO and CC strictly match snapshot (including GA HO & external/shared mailbox).
     * - Vendor emails are NEVER included in TO, CC, or BCC.
     * - HTTP 202 sets status='accepted_by_graph' and graph_status='accepted_by_graph_202' (NEVER 'delivered').
     */
    public function test_job_generates_pdf_sends_via_graph_matches_snapshot_excludes_vendors_and_records_accepted_by_graph(): void
    {
        $this->seedSampleUnpaidAndPaidRfps();
        $this->seedDefaultToAndCcRecipients();

        $capturedDraftPayload = null;
        $capturedDraftUrl = null;
        $capturedSendUrl = null;
        $sendEndpointCalled = false;

        Http::fake(function (HttpClientRequest $request) use (&$capturedDraftPayload, &$capturedDraftUrl, &$capturedSendUrl, &$sendEndpointCalled) {
            if (str_contains($request->url(), 'login.microsoftonline.com')) {
                return Http::response(['access_token' => 'fake-oauth-token-001'], 200);
            }

            if ($request->method() === 'POST' && str_ends_with($request->url(), '/messages')) {
                $capturedDraftUrl = $request->url();
                $capturedDraftPayload = $request->data();

                return Http::response([
                    'id' => 'graph-draft-vor-001',
                    'internetMessageId' => '<vor-001@rapidinfrastruktur.com>',
                ], 201);
            }

            if ($request->method() === 'POST' && str_ends_with($request->url(), '/messages/graph-draft-vor-001/send')) {
                $capturedSendUrl = $request->url();
                $sendEndpointCalled = true;

                return Http::response('', 202);
            }

            return Http::response(['error' => ['message' => 'Unexpected Graph endpoint']], 500);
        });

        $log = $this->deliveryService->createDeliveryRequest(
            triggerType: 'manual',
            triggeredByUserId: $this->financeUser->id,
            clientRequestToken: 'manual-tok-001',
            dispatchJob: true // sync queue executes SendVendorOutstandingReportEmailJob immediately
        );

        $log->refresh();

        // Scenario 2 & 12: Graph called on Internal Notification Mailbox (eims-notification@rapidinfrastruktur.com), HTTP 202 stored as accepted_by_graph
        $this->assertTrue($sendEndpointCalled);
        $this->assertNotNull($capturedDraftPayload);
        $this->assertSame('https://graph.microsoft.com/v1.0/users/eims-notification@rapidinfrastruktur.com/messages', $capturedDraftUrl);
        $this->assertSame('https://graph.microsoft.com/v1.0/users/eims-notification@rapidinfrastruktur.com/messages/graph-draft-vor-001/send', $capturedSendUrl);
        $this->assertSame('eims-notification@rapidinfrastruktur.com', $capturedDraftPayload['from']['emailAddress']['address'] ?? null);
        $this->assertSame('EIMS Notification', $capturedDraftPayload['from']['emailAddress']['name'] ?? null);
        $this->assertSame('eims-notification@rapidinfrastruktur.com', $capturedDraftPayload['sender']['emailAddress']['address'] ?? null);
        $this->assertSame('EIMS Notification', $capturedDraftPayload['sender']['emailAddress']['name'] ?? null);
        $this->assertSame('eims-notification@rapidinfrastruktur.com', $log->attachment_meta['sender_email'] ?? null);
        $this->assertSame('EIMS Notification', $log->attachment_meta['sender_name'] ?? null);
        $this->assertSame(NotificationDeliveryLog::STATUS_ACCEPTED_BY_GRAPH, $log->status);
        $this->assertNotSame('delivered', $log->status);
        $this->assertSame('accepted_by_graph_202', $log->graph_status);
        $this->assertSame('graph-draft-vor-001', $log->graph_message_id);
        $this->assertSame('<vor-001@rapidinfrastruktur.com>', $log->internet_message_id);
        $this->assertSame(1, $log->attempts);
        $this->assertNotNull($log->sent_at);
        $this->assertNull($log->failed_at);
        $this->assertNull($log->error_message);

        // Scenario 1: Header-level aggregation matches unpaid RFP only (1 unpaid RFP, Rp 10.110.000) & valid PDF attached
        $this->assertSame(1, $log->unpaid_rfp_count);
        $this->assertSame('10110000.00', (string) $log->total_outstanding_amount);
        $this->assertSame('application/pdf', $log->attachment_meta['mime_type'] ?? null);
        $this->assertGreaterThan(500, $log->attachment_meta['size_bytes'] ?? 0);

        $attachments = $capturedDraftPayload['attachments'] ?? [];
        $this->assertCount(1, $attachments, 'Only PDF attachment is allowed.');
        $this->assertSame('#microsoft.graph.fileAttachment', $attachments[0]['@odata.type']);
        $this->assertSame('application/pdf', $attachments[0]['contentType']);
        $this->assertStringEndsWith('.pdf', $attachments[0]['name']);

        $decodedPdf = base64_decode($attachments[0]['contentBytes'], true);
        $this->assertIsString($decodedPdf);
        $this->assertStringStartsWith('%PDF-', $decodedPdf);

        // Scenario 3 & 4: Exact TO & CC from snapshot, ZERO vendor emails and ZERO unconfigured static CC
        $sentTo = array_map(fn ($r) => $r['emailAddress']['address'], $capturedDraftPayload['toRecipients'] ?? []);
        $sentCc = array_map(fn ($r) => $r['emailAddress']['address'], $capturedDraftPayload['ccRecipients'] ?? []);
        $sentBcc = array_map(fn ($r) => $r['emailAddress']['address'], $capturedDraftPayload['bccRecipients'] ?? []);

        $this->assertSame([
            'dewi.finance@rapidinfrastruktur.com',
            'finance.shared@rapidinfrastruktur.com',
        ], $sentTo);

        $this->assertSame([
            'mia@rapidinfrastruktur.com',
            'oversight@external-group.co.id',
        ], $sentCc);

        $this->assertEmpty($sentBcc);

        $allSentAddresses = array_merge($sentTo, $sentCc, $sentBcc);
        $this->assertNotContains('billing.vendor@antavaya.co.id', $allSentAddresses);
        $this->assertNotContains('flight.desk@antavaya.co.id', $allSentAddresses);
        $this->assertNotContains('ops.vendor@antavaya.co.id', $allSentAddresses);
        $this->assertNotContains('iwan.krisnawan@rapidinfrastruktur.com', $allSentAddresses);
    }

    /**
     * Scenario 5: When no active TO recipients exist, delivery is cancelled, logged as failed,
     * and neither Queue Job nor Microsoft Graph is invoked.
     */
    public function test_cancels_and_logs_when_no_active_to_recipients_exist(): void
    {
        Queue::fake();
        Http::fake();

        $this->seedSampleUnpaidAndPaidRfps();

        // Add inactive TO and active CC
        $this->settingService->addRecipient($this->setting, [
            'recipient_type' => 'to',
            'name' => 'Inactive Finance',
            'email' => 'inactive.finance@rapidinfrastruktur.com',
            'is_active' => false,
        ]);
        $this->settingService->addRecipient($this->setting, [
            'recipient_type' => 'cc',
            'name' => 'Active GA HO',
            'email' => 'mia@rapidinfrastruktur.com',
            'is_active' => true,
        ]);

        $log = $this->deliveryService->createDeliveryRequest(
            triggerType: 'scheduled',
            scheduledFor: Carbon::create(2026, 11, 30, 8, 0, 0, 'Asia/Jakarta')
        );

        $this->assertSame(NotificationDeliveryLog::STATUS_FAILED, $log->status);
        $this->assertSame('cancelled_no_active_to_recipients', $log->graph_status);
        $this->assertSame([], $log->recipients_to_snapshot);
        $this->assertNotEmpty($log->error_message);
        $this->assertNotNull($log->failed_at);

        Queue::assertNothingPushed();
        Http::assertNothingSent();
    }

    /**
     * Scenario 6: When there are 0 unpaid RFPs and send_when_empty is false, delivery is skipped and logged cleanly.
     */
    public function test_skips_and_logs_when_no_unpaid_rfps_and_send_when_empty_is_false(): void
    {
        Http::fake();
        $this->seedDefaultToAndCcRecipients();

        // Only a PAID RFP exists -> 0 unpaid RFPs
        TravelRfp::create([
            'rfp_number' => 'RFP-ONLY-PAID-001',
            'rfp_date' => '2026-11-12',
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-ONLY-PAID-001',
            'total_dpp' => 3000000,
            'vat_rate' => 0.011,
            'vat_amount' => 33000,
            'total_expenses' => 3033000,
            'status' => 'paid',
            'paid_at' => now(),
            'created_by' => $this->gaHoUser->id,
        ]);

        $log = $this->deliveryService->createDeliveryRequest(
            triggerType: 'scheduled',
            sendWhenEmpty: false,
            scheduledFor: Carbon::create(2026, 11, 30, 8, 0, 0, 'Asia/Jakarta')
        );

        $log->refresh();
        $this->assertSame(NotificationDeliveryLog::STATUS_SKIPPED, $log->status);
        $this->assertSame('skipped_no_unpaid_rfp', $log->graph_status);
        $this->assertSame(0, $log->unpaid_rfp_count);
        $this->assertSame('0.00', (string) $log->total_outstanding_amount);
        $this->assertNull($log->sent_at);

        Http::assertNothingSent();
    }

    /**
     * Scenario 7: When PDF generation fails, NO email is sent to Microsoft Graph and failure is recorded.
     */
    public function test_pdf_generation_failure_halts_before_graph_and_marks_log_failed(): void
    {
        Http::fake();
        $this->seedSampleUnpaidAndPaidRfps();
        $this->seedDefaultToAndCcRecipients();

        Pdf::shouldReceive('loadView')
            ->once()
            ->andThrow(new RuntimeException('DomPDF rendering engine failed unexpectedly'));

        $log = $this->deliveryService->createDeliveryRequest(
            triggerType: 'manual',
            triggeredByUserId: $this->financeUser->id,
            clientRequestToken: 'pdf-fail-tok-001',
            dispatchJob: false
        );

        $job = new SendVendorOutstandingReportEmailJob($log->id);

        try {
            $job->handle($this->deliveryService);
            $this->fail('Expected RuntimeException from PDF failure was not thrown.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('DomPDF', $e->getMessage());
        }

        $log->refresh();
        $this->assertSame(NotificationDeliveryLog::STATUS_FAILED, $log->status);
        $this->assertSame('pdf_generation_failed', $log->graph_status);
        $this->assertSame(1, $log->attempts);
        $this->assertNotNull($log->failed_at);
        $this->assertStringContainsString('Gagal menghasilkan PDF', (string) $log->error_message);

        // Crucial: NEVER send an empty email when PDF fails
        Http::assertNothingSent();
    }

    /**
     * Scenarios 8 & 13: When Microsoft Graph fails, status is 'failed' and credentials/tokens/secrets are strictly redacted.
     */
    public function test_graph_failure_marks_log_failed_and_redacts_all_credentials_and_tokens(): void
    {
        config(['services.microsoft_graph.client_secret' => 'SUPER-SECRET-GRAPH-VAL-98765']);

        $this->seedSampleUnpaidAndPaidRfps();
        $this->seedDefaultToAndCcRecipients();

        $fakeJwt = 'eyJhbGciOiJSUzI1NiIsInR5cCI6IkpXVCJ9.eyJhdWQiOiJodHRwczovL2dyYXBoLm1pY3Jvc29mdC5jb20ifQ.sig987654321';

        Http::fake([
            'login.microsoftonline.com/*' => Http::response(['access_token' => $fakeJwt], 200),
            'graph.microsoft.com/*' => Http::response([
                'error' => [
                    'message' => "Graph auth failed with Authorization: Bearer {$fakeJwt} client_secret=raw-secret-abc password=\"MyPass123!\" access_token=tok_xyz999 and literal SUPER-SECRET-GRAPH-VAL-98765",
                ],
            ], 500),
        ]);

        // Re-instantiate Graph service so it picks up the configured secret if needed
        $freshGraph = new \App\Services\Travel\MicrosoftGraphMailService();
        $freshDeliveryService = new VendorOutstandingReportDeliveryService(
            $this->settingService,
            app(\App\Services\Travel\VendorOutstandingReportService::class),
            $freshGraph
        );

        $log = $freshDeliveryService->createDeliveryRequest(
            triggerType: 'manual',
            triggeredByUserId: $this->financeUser->id,
            clientRequestToken: 'graph-fail-secret-001',
            dispatchJob: false
        );

        $job = new SendVendorOutstandingReportEmailJob($log->id);

        try {
            $job->handle($freshDeliveryService);
            $this->fail('Expected Graph failure exception was not thrown.');
        } catch (RuntimeException) {
            // Expected
        }

        $log->refresh();
        $this->assertSame(NotificationDeliveryLog::STATUS_FAILED, $log->status);
        $this->assertSame('graph_send_failed', $log->graph_status);
        $this->assertNotNull($log->failed_at);
        $this->assertNotEmpty($log->error_message);

        // Verify zero secret/token leakage in persisted error_message
        $this->assertStringNotContainsString($fakeJwt, (string) $log->error_message);
        $this->assertStringNotContainsString('raw-secret-abc', (string) $log->error_message);
        $this->assertStringNotContainsString('MyPass123!', (string) $log->error_message);
        $this->assertStringNotContainsString('tok_xyz999', (string) $log->error_message);
        $this->assertStringNotContainsString('SUPER-SECRET-GRAPH-VAL-98765', (string) $log->error_message);
        $this->assertStringContainsString('[REDACTED', (string) $log->error_message);
    }

    /**
     * Scenario 9: Retry reuses the same NotificationDeliveryLog (never creates duplicate log rows),
     * reconciles Sent Items if Exchange already sent the draft, and halts auto-retry if Graph state is ambiguous.
     */
    public function test_retry_reuses_single_delivery_log_reconciles_sent_items_and_halts_on_ambiguous_state(): void
    {
        $this->seedSampleUnpaidAndPaidRfps();
        $this->seedDefaultToAndCcRecipients();

        // Case A: Attempt 1 creates draft, /send returns 503; Attempt 2 finds draft already moved to Sent Items -> reconciles without second /send!
        $log = $this->deliveryService->createDeliveryRequest(
            triggerType: 'manual',
            triggeredByUserId: $this->financeUser->id,
            clientRequestToken: 'retry-reconcile-001',
            dispatchJob: false
        );

        $sendCallCount = 0;
        $attemptNumber = 0;

        Http::fake(function (HttpClientRequest $request) use ($log, &$sendCallCount, &$attemptNumber) {
            if (str_contains($request->url(), 'login.microsoftonline.com')) {
                return Http::response(['access_token' => 'fake-oauth-token-777'], 200);
            }

            // Attempt 1: create draft succeeds
            if ($request->method() === 'POST' && str_ends_with($request->url(), '/messages')) {
                return Http::response([
                    'id' => 'draft-reconcile-777',
                    'internetMessageId' => '<vor-reconcile-777@rapidinfrastruktur.com>',
                ], 201);
            }

            // Attempt 1: /send times out / returns 503 even though Exchange accepted it internally
            if ($request->method() === 'POST' && str_ends_with($request->url(), '/messages/draft-reconcile-777/send')) {
                $sendCallCount++;
                $attemptNumber++;

                return Http::response(['error' => ['message' => 'Gateway Timeout after upstream accept']], 504);
            }

            // Attempt 2: GET /messages/draft-reconcile-777 returns 404 because Exchange already moved it to Sent Items
            if ($request->method() === 'GET' && str_contains($request->url(), '/messages/draft-reconcile-777')) {
                return Http::response(['error' => ['code' => 'ErrorItemNotFound']], 404);
            }

            // Attempt 2: Sent Items query finds the exact sent message by internetMessageId / subject / recipients
            if ($request->method() === 'GET' && str_contains($request->url(), '/mailFolders/sentitems/messages')) {
                return Http::response([
                    'value' => [
                        [
                            'id' => 'sent-msg-777',
                            'subject' => $log->subject,
                            'internetMessageId' => '<vor-reconcile-777@rapidinfrastruktur.com>',
                            'hasAttachments' => true,
                            'sentDateTime' => now()->toIso8601String(),
                            'toRecipients' => [
                                ['emailAddress' => ['address' => 'dewi.finance@rapidinfrastruktur.com']],
                                ['emailAddress' => ['address' => 'finance.shared@rapidinfrastruktur.com']],
                            ],
                        ],
                    ],
                ], 200);
            }

            return Http::response([], 500);
        });

        $job = new SendVendorOutstandingReportEmailJob($log->id);

        // Attempt 1 fails on 504
        try {
            $job->handle($this->deliveryService);
            $this->fail('Attempt 1 should throw on 504.');
        } catch (RuntimeException) {
            // Expected
        }

        $log->refresh();
        $this->assertSame(1, NotificationDeliveryLog::count(), 'Must still be exactly 1 delivery log row.');
        $this->assertSame('draft-reconcile-777', $log->graph_message_id);
        $this->assertSame(1, $log->attempts);
        $this->assertSame(NotificationDeliveryLog::STATUS_FAILED, $log->status);

        // Attempt 2 reconciles from Sent Items WITHOUT calling /send a second time!
        $job->handle($this->deliveryService);

        $log->refresh();
        $this->assertSame(1, NotificationDeliveryLog::count(), 'Retry must NEVER create a second delivery log row.');
        $this->assertSame(1, $sendCallCount, 'Graph /send must NOT be called a second time when reconciled from Sent Items.');
        $this->assertSame(2, $log->attempts);
        $this->assertSame(NotificationDeliveryLog::STATUS_ACCEPTED_BY_GRAPH, $log->status);
        $this->assertSame('reconciled_from_sent_items', $log->graph_status);
        $this->assertSame('sent-msg-777', $log->graph_message_id);
        $this->assertNull($log->error_message);
    }

    /**
     * Scenario 9b: Ambiguous Graph state (draft 404 + Sent Items empty) marks delivery failed as
     * 'ambiguous_delivery_state' and halts automatic retries without creating a duplicate draft.
     */
    public function test_ambiguous_graph_state_halts_auto_retry_without_duplicate_send(): void
    {
        $this->seedSampleUnpaidAndPaidRfps();
        $this->seedDefaultToAndCcRecipients();

        $ambigLog = $this->deliveryService->createDeliveryRequest(
            triggerType: 'manual',
            triggeredByUserId: $this->financeUser->id,
            clientRequestToken: 'retry-ambiguous-002',
            dispatchJob: false
        );
        $ambigLog->update(['graph_message_id' => 'draft-missing-999']);

        $newDraftCreated = false;
        Http::fake(function (HttpClientRequest $request) use (&$newDraftCreated) {
            if (str_contains($request->url(), 'login.microsoftonline.com')) {
                return Http::response(['access_token' => 'fake-oauth-token-999'], 200);
            }

            if ($request->method() === 'POST' && str_ends_with($request->url(), '/messages')) {
                $newDraftCreated = true;

                return Http::response(['id' => 'should-never-be-created'], 201);
            }

            if ($request->method() === 'GET' && str_contains($request->url(), '/messages/draft-missing-999')) {
                return Http::response(['error' => ['code' => 'ErrorItemNotFound']], 404);
            }

            if ($request->method() === 'GET' && str_contains($request->url(), '/mailFolders/sentitems/messages')) {
                return Http::response(['value' => []], 200);
            }

            return Http::response([], 500);
        });

        $ambigJob = new SendVendorOutstandingReportEmailJob($ambigLog->id);
        $ambigJob->handle($this->deliveryService);

        $ambigLog->refresh();
        $this->assertFalse($newDraftCreated, 'Must NEVER create a fresh draft when prior draft state is ambiguous.');
        $this->assertSame(NotificationDeliveryLog::STATUS_FAILED, $ambigLog->status);
        $this->assertSame('ambiguous_delivery_state', $ambigLog->graph_status);
        $this->assertSame(1, $ambigLog->attempts);

        // Even if invoked again manually, ambiguous_delivery_state refuses to increment attempts or send
        $ambigJob->handle($this->deliveryService);
        $this->assertSame(1, $ambigLog->fresh()->attempts);
    }

    /**
     * Scenario 10: Duplicate delivery requests with the same idempotency key / scheduled slot are strictly rejected.
     */
    public function test_duplicate_delivery_request_is_rejected(): void
    {
        Queue::fake();
        $this->seedDefaultToAndCcRecipients();

        $slot = Carbon::create(2026, 11, 30, 8, 0, 0, 'Asia/Jakarta');

        $first = $this->deliveryService->createDeliveryRequest(
            triggerType: 'scheduled',
            scheduledFor: $slot
        );

        $this->assertSame(1, NotificationDeliveryLog::count());
        Queue::assertPushed(SendVendorOutstandingReportEmailJob::class, 1);

        try {
            // Same scheduled instant expressed in UTC -> produces identical delivery_request_key -> rejected!
            $this->deliveryService->createDeliveryRequest(
                triggerType: 'scheduled',
                scheduledFor: $slot->copy()->setTimezone('UTC')
            );
            $this->fail('Expected DuplicateDeliveryRequestException was not thrown.');
        } catch (DuplicateDeliveryRequestException $e) {
            $this->assertSame($first->id, $e->existingDeliveryLogId);
        }

        $this->assertSame(1, NotificationDeliveryLog::count());
        Queue::assertPushed(SendVendorOutstandingReportEmailJob::class, 1);
    }

    /**
     * Scenario 11: Modifying, deactivating, or adding recipients in Notification Setting AFTER a delivery
     * request is queued does NOT alter the recipients used when the queued job executes.
     */
    public function test_recipient_changes_after_request_creation_do_not_mutate_queued_delivery_snapshot(): void
    {
        $this->seedSampleUnpaidAndPaidRfps();

        $origTo = $this->settingService->addRecipient($this->setting, [
            'recipient_type' => 'to',
            'name' => 'Original Finance TO',
            'email' => 'orig.to@rapidinfrastruktur.com',
        ]);
        $origCc = $this->settingService->addRecipient($this->setting, [
            'recipient_type' => 'cc',
            'name' => 'Original GA CC',
            'email' => 'orig.cc@rapidinfrastruktur.com',
        ]);

        // 1. Enqueue request (do not run job yet) -> freezes snapshot
        $log = $this->deliveryService->createDeliveryRequest(
            triggerType: 'manual',
            triggeredByUserId: $this->financeUser->id,
            clientRequestToken: 'snapshot-freeze-001',
            dispatchJob: false
        );

        // 2. Mutate Notification Setting recipients before job runs
        $this->settingService->updateRecipient($origTo, [
            'name' => 'Mutated Finance TO',
            'email' => 'mutated.to@rapidinfrastruktur.com',
        ]);
        $this->settingService->toggleRecipientActive($origCc, false);
        $this->settingService->addRecipient($this->setting, [
            'recipient_type' => 'to',
            'name' => 'Newly Added Finance TO',
            'email' => 'new.added@rapidinfrastruktur.com',
        ]);

        // 3. Now execute the queued job and inspect outbound Graph recipients
        $capturedPayload = null;
        Http::fake(function (HttpClientRequest $request) use (&$capturedPayload) {
            if (str_contains($request->url(), 'login.microsoftonline.com')) {
                return Http::response(['access_token' => 'fake-oauth-token-snap'], 200);
            }

            if ($request->method() === 'POST' && str_ends_with($request->url(), '/messages')) {
                $capturedPayload = $request->data();

                return Http::response(['id' => 'draft-snap-001'], 201);
            }

            return Http::response('', 202);
        });

        $job = new SendVendorOutstandingReportEmailJob($log->id);
        $job->handle($this->deliveryService);

        $sentTo = array_map(fn ($r) => $r['emailAddress']['address'], $capturedPayload['toRecipients'] ?? []);
        $sentCc = array_map(fn ($r) => $r['emailAddress']['address'], $capturedPayload['ccRecipients'] ?? []);

        $this->assertSame(['orig.to@rapidinfrastruktur.com'], $sentTo);
        $this->assertSame(['orig.cc@rapidinfrastruktur.com'], $sentCc);
        $this->assertNotContains('mutated.to@rapidinfrastruktur.com', $sentTo);
        $this->assertNotContains('new.added@rapidinfrastruktur.com', $sentTo);

        $log->refresh();
        $this->assertSame([['name' => 'Original Finance TO', 'email' => 'orig.to@rapidinfrastruktur.com']], $log->recipients_to_snapshot);
        $this->assertSame([['name' => 'Original GA CC', 'email' => 'orig.cc@rapidinfrastruktur.com']], $log->recipients_cc_snapshot);
    }

    /**
     * Scenario 6b: When there are 0 unpaid RFPs and send_when_empty is explicitly enabled (true),
     * a valid zero-balance PDF report is generated and accepted by Microsoft Graph.
     */
    public function test_sends_zero_balance_pdf_report_when_no_unpaid_rfps_and_send_when_empty_is_true(): void
    {
        $this->seedDefaultToAndCcRecipients();

        Http::fake(function (HttpClientRequest $request) {
            if (str_contains($request->url(), 'login.microsoftonline.com')) {
                return Http::response(['access_token' => 'fake-oauth-token-empty'], 200);
            }

            if ($request->method() === 'POST' && str_ends_with($request->url(), '/messages')) {
                return Http::response(['id' => 'draft-empty-balance-001'], 201);
            }

            return Http::response('', 202);
        });

        $log = $this->deliveryService->createDeliveryRequest(
            triggerType: 'scheduled',
            sendWhenEmpty: true,
            scheduledFor: Carbon::create(2026, 12, 7, 8, 0, 0, 'Asia/Jakarta')
        );

        $log->refresh();
        $this->assertSame(NotificationDeliveryLog::STATUS_ACCEPTED_BY_GRAPH, $log->status);
        $this->assertSame('accepted_by_graph_202', $log->graph_status);
        $this->assertSame(0, $log->unpaid_rfp_count);
        $this->assertSame('0.00', (string) $log->total_outstanding_amount);
    }

    /**
     * Phase 5.5.5.5.10 Legacy Queue Draft Compatibility:
     * An in-flight NotificationDeliveryLog created BEFORE sender migration that already holds a
     * graph_message_id (draft created in Mia's mailbox) and lacks attachment_meta['sender_email']
     * MUST fall back to Mia's mailbox during retry/reconciliation instead of querying eims-notification.
     */
    public function test_legacy_queued_draft_without_sender_snapshot_safely_falls_back_to_mia_mailbox(): void
    {
        $this->seedSampleUnpaidAndPaidRfps();

        $legacyLog = NotificationDeliveryLog::create([
            'notification_setting_id' => $this->setting->id,
            'module' => NotificationSettingService::MODULE_TRAVEL,
            'notification_type' => NotificationSettingService::TYPE_OUTSTANDING_REPORT,
            'channel' => NotificationSettingService::CHANNEL_EMAIL,
            'trigger_type' => 'manual',
            'triggered_by' => $this->financeUser->id,
            'subject' => '[EIMS] Vendor Outstanding Report — PT Rapid Infrastruktur Indonesia (27/11/2026)',
            'recipients_to_snapshot' => [
                ['name' => 'Internal Finance Lead', 'email' => 'dewi.finance@rapidinfrastruktur.com'],
            ],
            'recipients_cc_snapshot' => [],
            'unpaid_rfp_count' => 1,
            'total_outstanding_amount' => 10110000.00,
            'attachment_meta' => [
                'filters' => [],
                'send_when_empty' => false,
                // Deliberately NO sender_email / sender_name snapshot (pre-migration record)
            ],
            'delivery_request_key' => 'travel:outstanding_report:email:manual:legacy-draft-001',
            'status' => NotificationDeliveryLog::STATUS_FAILED,
            'graph_status' => 'draft_created',
            'graph_message_id' => 'legacy-mia-draft-888',
            'internet_message_id' => '<legacy-888@rapidinfrastruktur.com>',
            'attempts' => 1,
        ]);

        $checkedDraftUrl = null;
        $sentDraftUrl = null;

        Http::fake(function (HttpClientRequest $request) use (&$checkedDraftUrl, &$sentDraftUrl) {
            if (str_contains($request->url(), 'login.microsoftonline.com')) {
                return Http::response(['access_token' => 'fake-oauth-legacy'], 200);
            }

            if ($request->method() === 'GET' && str_contains($request->url(), '/messages/legacy-mia-draft-888')) {
                $checkedDraftUrl = $request->url();

                return Http::response([
                    'id' => 'legacy-mia-draft-888',
                    'isDraft' => true,
                    'internetMessageId' => '<legacy-888@rapidinfrastruktur.com>',
                ], 200);
            }

            if ($request->method() === 'POST' && str_ends_with($request->url(), '/messages/legacy-mia-draft-888/send')) {
                $sentDraftUrl = $request->url();

                return Http::response('', 202);
            }

            return Http::response(['error' => ['message' => 'Unexpected endpoint: ' . $request->url()]], 500);
        });

        $job = new SendVendorOutstandingReportEmailJob($legacyLog->id);
        $job->handle($this->deliveryService);

        $legacyLog->refresh();
        $this->assertNotNull($checkedDraftUrl);
        $this->assertNotNull($sentDraftUrl);
        $this->assertStringContainsString('/users/mia@rapidinfrastruktur.com/messages/legacy-mia-draft-888', $checkedDraftUrl);
        $this->assertSame('https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/messages/legacy-mia-draft-888/send', $sentDraftUrl);
        $this->assertSame(NotificationDeliveryLog::STATUS_ACCEPTED_BY_GRAPH, $legacyLog->status);
        $this->assertSame('mia@rapidinfrastruktur.com', $legacyLog->attachment_meta['sender_email'] ?? null);
    }
}
