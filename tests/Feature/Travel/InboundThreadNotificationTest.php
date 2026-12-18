<?php

namespace Tests\Feature\Travel;

use App\Models\Division;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Project;
use App\Models\Travel\TravelInquiry;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\Vendor;
use App\Models\Travel\VendorEmailMessage;
use App\Models\User;
use App\Services\Travel\MicrosoftGraphMailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InboundThreadNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected User $hrdUser;
    protected Employee $hrdEmployee;
    protected User $regularUser;
    protected Employee $regularEmployee;
    protected Vendor $vendor;
    protected TravelRequest $travelRequest;
    protected TravelInquiry $inquiry;
    protected MicrosoftGraphMailService $graphService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $division = Division::create(['name' => 'HR & GA', 'code' => 'HRGA', 'is_active' => true]);
        $position = Position::create(['name' => 'HR Staff', 'code' => 'HR-01', 'division_id' => $division->id, 'is_active' => true]);

        $this->hrdEmployee = Employee::create([
            'nik' => 'NIK-HR-NOTIF-01',
            'full_name' => 'HR Admin Notif',
            'email' => 'mia@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'Female',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'employee_status' => 'Permanent',
            'is_active' => true,
        ]);

        $this->hrdUser = User::create([
            'name' => 'HR Admin Notif',
            'username' => 'mia_notif',
            'email' => 'mia@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'employee_id' => $this->hrdEmployee->id,
        ]);
        $this->hrdUser->assignRole('HRD');

        $this->regularEmployee = Employee::create([
            'nik' => 'NIK-REG-001',
            'full_name' => 'Regular Staff',
            'email' => 'regular@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'Male',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'employee_status' => 'Permanent',
            'is_active' => true,
        ]);

        $this->regularUser = User::create([
            'name' => 'Regular Staff',
            'username' => 'regular_staff',
            'email' => 'regular@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'employee_id' => $this->regularEmployee->id,
        ]);
        // No HRD role

        $project = Project::create([
            'name' => 'Tol Trans Jawa',
            'location' => 'Jawa Timur',
            'cost_center' => 'CC-TTJ-01',
        ]);

        $this->vendor = Vendor::create([
            'code' => 'VEND-NOTIF-01',
            'name' => 'PT Travel Mandiri',
            'email' => 'booking@travelmandiri.co.id',
            'phone' => '021-99887766',
            'is_active' => true,
        ]);

        $this->travelRequest = TravelRequest::create([
            'request_number' => 'TR-202611-0088',
            'request_date' => now()->toDateString(),
            'created_by' => $this->hrdUser->id,
            'employee_id' => $this->hrdEmployee->id,
            'user_id' => $this->hrdUser->id,
            'project_id' => $project->id,
            'service_type' => 'flight',
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Surabaya (SUB)',
            'departure_date' => now()->addDays(3)->toDateString(),
            'status' => 'approved',
        ]);

        $this->inquiry = TravelInquiry::create([
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'created_by' => $this->hrdUser->id,
            'inquiry_number' => 'INQ-202611-0088',
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'booking@travelmandiri.co.id',
            'status' => 'sent',
            'graph_conversation_id' => 'AAQkAG-thread-conv-88',
            'sent_at' => now()->subHours(1),
        ]);

        $this->graphService = app(MicrosoftGraphMailService::class);
    }

    /**
     * 1. Inbound matched memicu notifikasi thread ke Mia.
     */
    public function test_1_inbound_matched_triggers_notification(): void
    {
        Http::fake([
            'https://login.microsoftonline.com/*' => Http::response(['access_token' => 'mock-token'], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/mailFolders/inbox/messages*' => Http::response([
                'value' => [
                    [
                        'id' => 'graph-msg-inbound-1',
                        'conversationId' => 'AAQkAG-thread-conv-88',
                        'internetMessageId' => '<inbound-1@travelmandiri.co.id>',
                        'subject' => "Re: [EIMS] Travel Inquiry {$this->inquiry->inquiry_number} - Ref TR",
                        'from' => ['emailAddress' => ['address' => 'booking@travelmandiri.co.id']],
                        'bodyPreview' => 'Penawaran harga tiket Jakarta Surabaya IDR 1.200.000',
                        'body' => ['contentType' => 'html', 'content' => '<p>Penawaran harga tiket Jakarta Surabaya IDR 1.200.000</p>'],
                        'hasAttachments' => false,
                        'receivedDateTime' => now()->toIso8601String(),
                    ],
                ],
            ], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/messages/graph-msg-inbound-1/reply' => Http::response([], 202),
        ]);

        $result = $this->graphService->pollActiveInquiries($this->inquiry->id);

        $this->assertSame(1, $result['new_messages']);

        // Assert notification record created in vendor_email_messages
        $this->assertDatabaseHas('vendor_email_messages', [
            'travel_inquiry_id' => $this->inquiry->id,
            'direction' => 'outbound',
            'recipient_email' => 'mia@rapidinfrastruktur.com',
            'in_reply_to' => '<inbound-1@travelmandiri.co.id>',
            'graph_conversation_id' => 'AAQkAG-thread-conv-88',
        ]);

        // Assert Graph reply API was called
        Http::assertSent(function (Request $request) {
            return str_contains($request->url(), '/messages/graph-msg-inbound-1/reply')
                && $request->method() === 'POST';
        });
    }

    /**
     * 2. Inbound needs_manual_review tidak memicu notifikasi.
     */
    public function test_2_inbound_needs_manual_review_does_not_trigger_notification(): void
    {
        Http::fake([
            'https://login.microsoftonline.com/*' => Http::response(['access_token' => 'mock-token'], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/mailFolders/inbox/messages*' => Http::response([
                'value' => [
                    [
                        'id' => 'graph-msg-unknown-sender',
                        'conversationId' => 'AAQkAG-thread-conv-88',
                        'internetMessageId' => '<unknown@random.org>',
                        'subject' => "Re: [EIMS] Travel Inquiry {$this->inquiry->inquiry_number}",
                        'from' => ['emailAddress' => ['address' => 'unknown@random.org']],
                        'bodyPreview' => 'Spam or unknown email body',
                        'body' => ['contentType' => 'html', 'content' => '<p>Spam or unknown email body</p>'],
                        'hasAttachments' => false,
                        'receivedDateTime' => now()->toIso8601String(),
                    ],
                ],
            ], 200),
        ]);

        $result = $this->graphService->pollActiveInquiries($this->inquiry->id);

        $this->assertSame(1, $result['new_messages']);

        // Matching status is needs_manual_review
        $this->assertDatabaseHas('vendor_email_messages', [
            'travel_inquiry_id' => $this->inquiry->id,
            'direction' => 'inbound',
            'matching_status' => 'needs_manual_review',
        ]);

        // Must NOT send outbound thread notification
        $this->assertDatabaseMissing('vendor_email_messages', [
            'travel_inquiry_id' => $this->inquiry->id,
            'direction' => 'outbound',
            'in_reply_to' => '<unknown@random.org>',
        ]);

        // Assert Graph reply endpoint was never called
        Http::assertNotSent(function (Request $request) {
            return str_contains($request->url(), '/reply');
        });
    }

    /**
     * 3. Inquiry cancelled tidak memicu notifikasi.
     */
    public function test_3_inquiry_cancelled_does_not_trigger_notification(): void
    {
        $this->inquiry->update(['status' => 'cancelled']);

        Http::fake([
            'https://login.microsoftonline.com/*' => Http::response(['access_token' => 'mock-token'], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/mailFolders/inbox/messages*' => Http::response([
                'value' => [
                    [
                        'id' => 'graph-msg-cancelled-inq',
                        'conversationId' => 'AAQkAG-thread-conv-88',
                        'internetMessageId' => '<cancelled-reply@travelmandiri.co.id>',
                        'subject' => "Re: [EIMS] Travel Inquiry {$this->inquiry->inquiry_number}",
                        'from' => ['emailAddress' => ['address' => 'booking@travelmandiri.co.id']],
                        'bodyPreview' => 'Penawaran untuk inquiry yang sudah dibatalkan',
                        'body' => ['contentType' => 'html', 'content' => '<p>Penawaran untuk inquiry yang sudah dibatalkan</p>'],
                        'hasAttachments' => false,
                        'receivedDateTime' => now()->toIso8601String(),
                    ],
                ],
            ], 200),
        ]);

        $this->graphService->pollActiveInquiries($this->inquiry->id);

        // Status must remain cancelled
        $this->inquiry->refresh();
        $this->assertSame('cancelled', $this->inquiry->status);

        // Outbound notification must NOT be created
        $this->assertDatabaseMissing('vendor_email_messages', [
            'travel_inquiry_id' => $this->inquiry->id,
            'direction' => 'outbound',
            'in_reply_to' => '<cancelled-reply@travelmandiri.co.id>',
        ]);

        // Reply API was not sent
        Http::assertNotSent(function (Request $request) {
            return str_contains($request->url(), '/reply');
        });
    }

    /**
     * 4. Pesan duplikat tidak memicu notifikasi kedua (idempotensi).
     */
    public function test_4_duplicate_message_or_repeated_poll_does_not_send_duplicate_notification(): void
    {
        $inboundMsg = VendorEmailMessage::create([
            'travel_inquiry_id' => $this->inquiry->id,
            'direction' => 'inbound',
            'sender_email' => 'booking@travelmandiri.co.id',
            'recipient_email' => 'mia@rapidinfrastruktur.com',
            'subject' => "Re: {$this->inquiry->inquiry_number}",
            'body_text' => 'Sample body',
            'graph_message_id' => 'graph-msg-dup-01',
            'graph_conversation_id' => 'conv-dup-01',
            'internet_message_id' => '<dup-01@travelmandiri.co.id>',
            'matching_status' => 'matched',
            'sent_or_received_at' => now(),
        ]);

        Http::fake([
            'https://login.microsoftonline.com/*' => Http::response(['access_token' => 'mock-token'], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/messages/graph-msg-dup-01/reply' => Http::response([], 202),
        ]);

        // First attempt: creates notification
        $firstResult = $this->graphService->sendInboundThreadNotification($this->inquiry, $inboundMsg);
        $this->assertNotNull($firstResult);
        $this->assertSame(1, VendorEmailMessage::where('direction', 'outbound')->where('in_reply_to', '<dup-01@travelmandiri.co.id>')->count());

        // Second attempt: must return null due to persistent idempotency
        $secondResult = $this->graphService->sendInboundThreadNotification($this->inquiry, $inboundMsg);
        $this->assertNull($secondResult);
        $this->assertSame(1, VendorEmailMessage::where('direction', 'outbound')->where('in_reply_to', '<dup-01@travelmandiri.co.id>')->count());
    }

    /**
     * 5. Inquiry baru otomatis menggunakan mekanisme notifikasi.
     */
    public function test_5_new_inquiry_automatically_uses_thread_notification(): void
    {
        $newInquiry = TravelInquiry::create([
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'created_by' => $this->hrdUser->id,
            'inquiry_number' => 'INQ-202611-9999',
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'booking@travelmandiri.co.id',
            'status' => 'sent',
            'graph_conversation_id' => 'conv-brand-new-999',
            'sent_at' => now(),
        ]);

        Http::fake([
            'https://login.microsoftonline.com/*' => Http::response(['access_token' => 'mock-token'], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/mailFolders/inbox/messages*' => Http::response([
                'value' => [
                    [
                        'id' => 'graph-msg-brand-new',
                        'conversationId' => 'conv-brand-new-999',
                        'internetMessageId' => '<brandnew@travelmandiri.co.id>',
                        'subject' => "Re: [EIMS] Travel Inquiry {$newInquiry->inquiry_number}",
                        'from' => ['emailAddress' => ['address' => 'booking@travelmandiri.co.id']],
                        'bodyPreview' => 'Penawaran baru masuk',
                        'body' => ['contentType' => 'html', 'content' => '<p>Penawaran baru masuk</p>'],
                        'hasAttachments' => false,
                        'receivedDateTime' => now()->toIso8601String(),
                    ],
                ],
            ], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/messages/graph-msg-brand-new/reply' => Http::response([], 202),
        ]);

        $result = $this->graphService->pollActiveInquiries($newInquiry->id);

        $this->assertSame(1, $result['new_messages']);
        $this->assertDatabaseHas('vendor_email_messages', [
            'travel_inquiry_id' => $newInquiry->id,
            'direction' => 'outbound',
            'recipient_email' => 'mia@rapidinfrastruktur.com',
            'in_reply_to' => '<brandnew@travelmandiri.co.id>',
        ]);
    }

    /**
     * 6. Inquiry existing yang memenuhi kriteria dapat diproses tanpa duplikasi.
     */
    public function test_6_existing_inquiry_without_notification_can_be_notified_safely(): void
    {
        $existingInbound = VendorEmailMessage::create([
            'travel_inquiry_id' => $this->inquiry->id,
            'direction' => 'inbound',
            'sender_email' => 'booking@travelmandiri.co.id',
            'recipient_email' => 'mia@rapidinfrastruktur.com',
            'subject' => "Re: {$this->inquiry->inquiry_number}",
            'body_text' => 'Penawaran lama yang belum dinotifikasi',
            'graph_message_id' => 'graph-msg-existing-unnotified',
            'graph_conversation_id' => 'AAQkAG-thread-conv-88',
            'internet_message_id' => '<existing-unnotified@travelmandiri.co.id>',
            'matching_status' => 'matched',
            'sent_or_received_at' => now()->subDays(1),
        ]);

        Http::fake([
            'https://login.microsoftonline.com/*' => Http::response(['access_token' => 'mock-token'], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/messages/graph-msg-existing-unnotified/reply' => Http::response([], 202),
        ]);

        $notification = $this->graphService->sendInboundThreadNotification($this->inquiry, $existingInbound);

        $this->assertNotNull($notification);
        $this->assertSame($this->inquiry->id, $notification->travel_inquiry_id);
        $this->assertSame('mia@rapidinfrastruktur.com', $notification->recipient_email);
        $this->assertSame('<existing-unnotified@travelmandiri.co.id>', $notification->in_reply_to);

        // Calling again must be rejected cleanly
        $repeat = $this->graphService->sendInboundThreadNotification($this->inquiry, $existingInbound);
        $this->assertNull($repeat);
    }

    /**
     * 7 & 8. Penerima notifikasi hanya Mia, CC dan BCC kosong (Vendor 100% dikecualikan).
     */
    public function test_7_and_8_recipient_is_strictly_mia_and_cc_bcc_are_empty(): void
    {
        $inboundMsg = VendorEmailMessage::create([
            'travel_inquiry_id' => $this->inquiry->id,
            'direction' => 'inbound',
            'sender_email' => 'booking@travelmandiri.co.id',
            'recipient_email' => 'mia@rapidinfrastruktur.com',
            'subject' => "Re: {$this->inquiry->inquiry_number}",
            'body_text' => 'Sample body',
            'graph_message_id' => 'graph-msg-check-recipients',
            'graph_conversation_id' => 'conv-recipients-01',
            'internet_message_id' => '<check-recipients@travelmandiri.co.id>',
            'matching_status' => 'matched',
            'sent_or_received_at' => now(),
        ]);

        $capturedPayload = null;

        Http::fake([
            'https://login.microsoftonline.com/*' => Http::response(['access_token' => 'mock-token'], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/messages/graph-msg-check-recipients/reply' => function (Request $request) use (&$capturedPayload) {
                $capturedPayload = $request->data();
                return Http::response([], 202);
            },
        ]);

        $this->graphService->sendInboundThreadNotification($this->inquiry, $inboundMsg);

        $this->assertNotNull($capturedPayload, 'Reply endpoint must be called');

        $toRecipients = $capturedPayload['message']['toRecipients'] ?? [];
        $ccRecipients = $capturedPayload['message']['ccRecipients'] ?? null;
        $bccRecipients = $capturedPayload['message']['bccRecipients'] ?? null;

        // 1. toRecipients has exactly 1 recipient: Mia
        $this->assertCount(1, $toRecipients);
        $this->assertSame('mia@rapidinfrastruktur.com', $toRecipients[0]['emailAddress']['address']);

        // 2. CC and BCC must be completely empty
        $this->assertSame([], $ccRecipients);
        $this->assertSame([], $bccRecipients);

        // 3. Vendor must NOT be in toRecipients
        $addresses = array_map(fn($r) => $r['emailAddress']['address'], $toRecipients);
        $this->assertNotContains('booking@travelmandiri.co.id', $addresses);
    }

    /**
     * 9. Ketiga tombol mengarah ke Inquiry yang benar.
     */
    public function test_9_three_action_buttons_point_to_correct_inquiry_urls(): void
    {
        $inboundMsg = VendorEmailMessage::create([
            'travel_inquiry_id' => $this->inquiry->id,
            'direction' => 'inbound',
            'sender_email' => 'booking@travelmandiri.co.id',
            'recipient_email' => 'mia@rapidinfrastruktur.com',
            'subject' => "Re: {$this->inquiry->inquiry_number}",
            'body_text' => 'Sample body',
            'graph_message_id' => 'graph-msg-buttons-01',
            'graph_conversation_id' => 'conv-buttons-01',
            'internet_message_id' => '<buttons-01@travelmandiri.co.id>',
            'matching_status' => 'matched',
            'sent_or_received_at' => now(),
        ]);

        Http::fake([
            'https://login.microsoftonline.com/*' => Http::response(['access_token' => 'mock-token'], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/messages/graph-msg-buttons-01/reply' => Http::response([], 202),
        ]);

        $notif = $this->graphService->sendInboundThreadNotification($this->inquiry, $inboundMsg);

        $html = $notif->body_html;

        // Button 1: Review Quotation
        $expectedReviewUrl = route('travel.inquiries.show', $this->inquiry);
        $this->assertStringContainsString('Review Quotation', $html);
        $this->assertStringContainsString($expectedReviewUrl, $html);

        // Button 2: Request Revision with action=revision parameter
        $expectedRevisionUrl = route('travel.inquiries.show', ['inquiry' => $this->inquiry, 'action' => 'revision']);
        $this->assertStringContainsString('Request Revision', $html);
        $this->assertStringContainsString($expectedRevisionUrl, $html);

        // Button 3: Cancel Inquiry with action=cancel parameter
        $expectedCancelUrl = route('travel.inquiries.show', ['inquiry' => $this->inquiry, 'action' => 'cancel']);
        $this->assertStringContainsString('Cancel Inquiry', $html);
        $this->assertStringContainsString($expectedCancelUrl, $html);
    }

    /**
     * 10. Tombol tidak mengeksekusi tindakan tanpa konfirmasi dan authorization.
     */
    public function test_10_action_urls_require_login_and_authorization_and_do_not_execute_actions(): void
    {
        $showUrlWithRevision = route('travel.inquiries.show', ['inquiry' => $this->inquiry, 'action' => 'revision']);
        $showUrlWithCancel = route('travel.inquiries.show', ['inquiry' => $this->inquiry, 'action' => 'cancel']);

        // A. Guest is redirected to login
        $guestResp = $this->get($showUrlWithRevision);
        $guestResp->assertRedirect(route('login'));

        // B. Unauthorized regular user gets 403 Forbidden
        $unauthResp = $this->actingAs($this->regularUser)->get($showUrlWithRevision);
        $unauthResp->assertForbidden();

        // C. Authorized HRD user gets 200 OK
        $authResp = $this->actingAs($this->hrdUser)->get($showUrlWithCancel);
        $authResp->assertOk();

        // D. ZERO ACTION MUTATION: Inquiry status remains 'sent', NOT cancelled or revised!
        $this->inquiry->refresh();
        $this->assertSame('sent', $this->inquiry->status);

        // Confirm script modal trigger is present in the rendered HTML
        $authResp->assertSee("action === 'cancel'", false);
        $authResp->assertSee("action === 'revision'", false);
    }
}
