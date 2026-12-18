<?php

namespace Tests\Unit\Notification;

use App\Models\Division;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Project;
use App\Models\Travel\TravelBooking;
use App\Models\Travel\TravelInquiry;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\Vendor;
use App\Models\Travel\VendorCategoryContact;
use App\Models\User;
use App\Services\Travel\MicrosoftGraphMailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MailboxSeparationConfigurationTest extends TestCase
{
    use RefreshDatabase;

    protected MicrosoftGraphMailService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();

        $this->service = app(MicrosoftGraphMailService::class);
    }

    /**
     * 1. Notification mailbox resolver produces eims-notification@rapidinfrastruktur.com by default.
     */
    public function test_notification_mailbox_resolver_returns_default_eims_notification_mailbox(): void
    {
        $this->assertSame('eims-notification@rapidinfrastruktur.com', MicrosoftGraphMailService::NOTIFICATION_OPERATIONAL_MAILBOX);
        $this->assertSame('EIMS Notification', MicrosoftGraphMailService::NOTIFICATION_OPERATIONAL_NAME);

        $this->assertSame('eims-notification@rapidinfrastruktur.com', $this->service->getNotificationMailbox());
        $this->assertSame('EIMS Notification', $this->service->getNotificationSenderName());
    }

    /**
     * 2. Vendor mailbox resolver continues to produce mia@rapidinfrastruktur.com by default.
     */
    public function test_vendor_mailbox_resolver_returns_default_mia_mailbox(): void
    {
        $this->assertSame('mia@rapidinfrastruktur.com', MicrosoftGraphMailService::VENDOR_OPERATIONAL_MAILBOX);
        $this->assertSame('HR/GA Head Office - PT Rapid Infrastruktur Indonesia', MicrosoftGraphMailService::VENDOR_OPERATIONAL_NAME);

        $this->assertSame('mia@rapidinfrastruktur.com', $this->service->getVendorMailbox());
        $this->assertSame('HR/GA Head Office - PT Rapid Infrastruktur Indonesia', $this->service->getVendorSenderName());
    }

    /**
     * 3. getHoMailbox() and getHoSenderName() maintain exact backward compatibility.
     */
    public function test_get_ho_mailbox_maintains_exact_backward_compatibility(): void
    {
        $this->assertSame('mia@rapidinfrastruktur.com', MicrosoftGraphMailService::HO_OPERATIONAL_MAILBOX);
        $this->assertSame('HR/GA Head Office - PT Rapid Infrastruktur Indonesia', MicrosoftGraphMailService::HO_OPERATIONAL_NAME);

        $this->assertSame($this->service->getVendorMailbox(), $this->service->getHoMailbox());
        $this->assertSame($this->service->getVendorSenderName(), $this->service->getHoSenderName());
        $this->assertSame('mia@rapidinfrastruktur.com', $this->service->getHoMailbox());
    }

    /**
     * 4. Notification mailbox resolver respects configuration overrides when specified.
     */
    public function test_notification_mailbox_resolver_respects_configuration_override(): void
    {
        config([
            'services.notification.mailbox' => 'custom-notification@rapidinfrastruktur.com',
            'services.notification.sender_name' => 'Custom Notification Desk',
        ]);

        $this->assertSame('custom-notification@rapidinfrastruktur.com', $this->service->getNotificationMailbox());
        $this->assertSame('Custom Notification Desk', $this->service->getNotificationSenderName());
    }

    /**
     * 5. Vendor mailbox resolver respects configuration overrides when specified.
     */
    public function test_vendor_mailbox_resolver_respects_configuration_override(): void
    {
        // 5a. services.travel.vendor_mailbox takes precedence
        config([
            'services.travel.vendor_mailbox' => 'travel-desk@rapidinfrastruktur.com',
            'services.travel.vendor_sender_name' => 'Rapid Travel Desk',
        ]);

        $this->assertSame('travel-desk@rapidinfrastruktur.com', $this->service->getVendorMailbox());
        $this->assertSame('Rapid Travel Desk', $this->service->getVendorSenderName());
        $this->assertSame('travel-desk@rapidinfrastruktur.com', $this->service->getHoMailbox());
        $this->assertSame('Rapid Travel Desk', $this->service->getHoSenderName());

        // 5b. Fallback to services.travel.ho_mailbox if vendor_mailbox is unset
        config([
            'services.travel.vendor_mailbox' => null,
            'services.travel.vendor_sender_name' => null,
            'services.travel.ho_mailbox' => 'legacy-ho@rapidinfrastruktur.com',
            'services.travel.ho_sender_name' => 'Legacy HO Team',
        ]);

        $this->assertSame('legacy-ho@rapidinfrastruktur.com', $this->service->getVendorMailbox());
        $this->assertSame('Legacy HO Team', $this->service->getVendorSenderName());
        $this->assertSame('legacy-ho@rapidinfrastruktur.com', $this->service->getHoMailbox());
    }

    /**
     * 6. Safe fallbacks: when configs are null or empty, resolvers safely return respective constants.
     */
    public function test_safe_fallbacks_when_config_is_null_or_empty(): void
    {
        config([
            'services.notification.mailbox' => null,
            'services.notification.sender_name' => null,
            'services.travel.vendor_mailbox' => null,
            'services.travel.vendor_sender_name' => null,
            'services.travel.ho_mailbox' => null,
            'services.travel.ho_sender_name' => null,
        ]);

        $this->assertSame('eims-notification@rapidinfrastruktur.com', $this->service->getNotificationMailbox());
        $this->assertSame('EIMS Notification', $this->service->getNotificationSenderName());
        $this->assertSame('mia@rapidinfrastruktur.com', $this->service->getVendorMailbox());
        $this->assertSame('HR/GA Head Office - PT Rapid Infrastruktur Indonesia', $this->service->getVendorSenderName());
        $this->assertSame('mia@rapidinfrastruktur.com', $this->service->getHoMailbox());
    }

    /**
     * 7. Travel Inquiry outbound email strictly continues to use sender Mia.
     */
    public function test_travel_inquiry_outbound_strictly_uses_sender_mia(): void
    {
        $setup = $this->seedTravelInquiryFixture();
        $inquiry = $setup['inquiry'];

        $capturedDraftUrl = null;
        $capturedFromAddress = null;

        Http::fake(function (HttpClientRequest $request) use (&$capturedDraftUrl, &$capturedFromAddress) {
            if (str_contains($request->url(), 'login.microsoftonline.com')) {
                return Http::response(['access_token' => 'fake-token'], 200);
            }

            if ($request->method() === 'POST' && str_contains($request->url(), '/messages') && !str_ends_with($request->url(), '/send')) {
                $capturedDraftUrl = $request->url();
                $data = $request->data();
                $capturedFromAddress = $data['from']['emailAddress']['address'] ?? null;

                return Http::response([
                    'id' => 'draft-inquiry-123',
                    'conversationId' => 'conv-inquiry-123',
                    'internetMessageId' => '<inq-123@rapidinfrastruktur.com>',
                ], 201);
            }

            if ($request->method() === 'POST' && str_ends_with($request->url(), '/send')) {
                return Http::response('', 202);
            }

            return Http::response(['value' => []], 200);
        });

        $this->service->sendInquiry($inquiry);

        $this->assertNotNull($capturedDraftUrl);
        $this->assertStringContainsString('/users/mia@rapidinfrastruktur.com/messages', $capturedDraftUrl);
        $this->assertSame('mia@rapidinfrastruktur.com', $capturedFromAddress);
        $this->assertSame('mia@rapidinfrastruktur.com', $inquiry->fresh()->sender_email);
    }

    /**
     * 8. Travel Revision outbound email strictly continues to use sender Mia.
     */
    public function test_travel_revision_outbound_strictly_uses_sender_mia(): void
    {
        $setup = $this->seedTravelInquiryFixture();
        $inquiry = $setup['inquiry'];
        $user = $setup['user'];

        $capturedSendMailUrl = null;
        $capturedFromAddress = null;

        Http::fake(function (HttpClientRequest $request) use (&$capturedSendMailUrl, &$capturedFromAddress) {
            if (str_contains($request->url(), 'login.microsoftonline.com')) {
                return Http::response(['access_token' => 'fake-token'], 200);
            }

            if ($request->method() === 'POST' && str_ends_with($request->url(), '/sendMail')) {
                $capturedSendMailUrl = $request->url();
                $data = $request->data();
                $capturedFromAddress = $data['message']['from']['emailAddress']['address'] ?? ($data['from']['emailAddress']['address'] ?? null);

                return Http::response('', 202);
            }

            return Http::response(['value' => []], 200);
        });

        $this->service->sendRevision($inquiry, 'Mohon revisi harga tiket.', $user->id);

        $this->assertNotNull($capturedSendMailUrl);
        $this->assertStringContainsString('/users/mia@rapidinfrastruktur.com/sendMail', $capturedSendMailUrl);
        $this->assertSame('mia@rapidinfrastruktur.com', $capturedFromAddress);
    }

    /**
     * 9. Inbound Polling strictly continues to monitor Mia's inbox.
     */
    public function test_inbound_polling_strictly_monitors_mia_inbox(): void
    {
        $setup = $this->seedTravelInquiryFixture();
        $inquiry = $setup['inquiry'];
        $inquiry->update([
            'status' => 'sent',
            'sent_at' => now()->subDay(),
            'sender_email' => 'mia@rapidinfrastruktur.com',
        ]);

        $polledInboxUrl = null;

        Http::fake(function (HttpClientRequest $request) use (&$polledInboxUrl) {
            if (str_contains($request->url(), 'login.microsoftonline.com')) {
                return Http::response(['access_token' => 'fake-token'], 200);
            }

            if (str_contains($request->url(), '/mailFolders/inbox/messages')) {
                $polledInboxUrl = $request->url();

                return Http::response(['value' => []], 200);
            }

            return Http::response([], 200);
        });

        $this->service->pollActiveInquiries($inquiry->id);

        $this->assertNotNull($polledInboxUrl);
        $this->assertStringContainsString('/users/mia@rapidinfrastruktur.com/mailFolders/inbox/messages', $polledInboxUrl);
    }

    /**
     * 10. sendNotificationEmailWithAttachment supports optional sender_email and sender_name
     * while safely defaulting to getHoMailbox() when omitted.
     */
    public function test_send_notification_email_with_attachment_supports_sender_override_and_defaults_safely(): void
    {
        $capturedDraftUrl = null;
        $capturedFrom = null;

        Http::fake(function (HttpClientRequest $request) use (&$capturedDraftUrl, &$capturedFrom) {
            if (str_contains($request->url(), 'login.microsoftonline.com')) {
                return Http::response(['access_token' => 'fake-token'], 200);
            }

            if ($request->method() === 'POST' && str_contains($request->url(), '/messages') && !str_ends_with($request->url(), '/send')) {
                $capturedDraftUrl = $request->url();
                $data = $request->data();
                $capturedFrom = $data['from']['emailAddress']['address'] ?? null;

                return Http::response([
                    'id' => 'draft-notif-001',
                    'internetMessageId' => '<notif-001@rapidinfrastruktur.com>',
                ], 201);
            }

            if ($request->method() === 'POST' && str_ends_with($request->url(), '/send')) {
                return Http::response('', 202);
            }

            return Http::response([], 200);
        });

        // 10a. Explicitly passing notification mailbox
        $resultOverride = $this->service->sendNotificationEmailWithAttachment([
            'subject' => 'Test Notification Subject',
            'html_body' => '<p>Test notification content</p>',
            'to_recipients' => [['name' => 'Internal Recipient', 'email' => 'finance@rapidinfrastruktur.com']],
            'sender_email' => $this->service->getNotificationMailbox(),
            'sender_name' => $this->service->getNotificationSenderName(),
        ]);

        $this->assertSame('accepted_by_graph_202', $resultOverride['graph_status']);
        $this->assertSame('eims-notification@rapidinfrastruktur.com', $resultOverride['sender_email']);
        $this->assertStringContainsString('/users/eims-notification@rapidinfrastruktur.com/messages', $capturedDraftUrl);
        $this->assertSame('eims-notification@rapidinfrastruktur.com', $capturedFrom);

        // 10b. When sender_email is omitted, safely defaults to getHoMailbox()
        $capturedDraftUrl = null;
        $capturedFrom = null;

        $resultDefault = $this->service->sendNotificationEmailWithAttachment([
            'subject' => 'Test Default Subject',
            'html_body' => '<p>Test default content</p>',
            'to_recipients' => [['name' => 'Internal Recipient', 'email' => 'finance@rapidinfrastruktur.com']],
        ]);

        $this->assertSame('mia@rapidinfrastruktur.com', $resultDefault['sender_email']);
        $this->assertStringContainsString('/users/mia@rapidinfrastruktur.com/messages', $capturedDraftUrl);
        $this->assertSame('mia@rapidinfrastruktur.com', $capturedFrom);
    }

    /**
     * Helper to set up a minimal Travel Inquiry fixture.
     */
    protected function seedTravelInquiryFixture(): array
    {
        $division = Division::create(['name' => 'General Affairs', 'code' => 'GA', 'is_active' => true]);
        $position = Position::create(['name' => 'Staff', 'code' => 'GA-01', 'division_id' => $division->id, 'is_active' => true]);

        $employee = Employee::create([
            'nik' => 'GA-FIX-001',
            'full_name' => 'Rian GA',
            'email' => 'rian.ga@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'Male',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'employee_status' => 'Permanent',
        ]);

        $user = User::create([
            'employee_id' => $employee->id,
            'username' => 'rian.fixture',
            'email' => 'rian.ga@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);

        $project = Project::create([
            'name' => 'Proyek Morowali',
            'location' => 'Sulawesi',
            'cost_center' => 'CC-MRW-01',
        ]);

        $travelRequest = TravelRequest::create([
            'request_number' => 'TR-FIX-001',
            'request_date' => now()->toDateString(),
            'project_id' => $project->id,
            'origin' => 'Jakarta',
            'destination' => 'Kendari',
            'departure_date' => now()->addDays(3)->toDateString(),
            'status' => 'approved',
            'source_type' => 'project',
            'created_by' => $user->id,
        ]);

        $vendor = Vendor::create([
            'code' => 'VND-FIX-01',
            'name' => 'PT Antavaya Corporate Travel',
            'email' => 'vendor.contact@antavaya.co.id',
            'is_active' => true,
        ]);

        VendorCategoryContact::create([
            'vendor_id' => $vendor->id,
            'service_category' => 'flight',
            'pic_name' => 'Flight Desk',
            'email_to' => 'flight.booking@antavaya.co.id',
            'email_cc' => 'ops.flight@antavaya.co.id',
        ]);

        $inquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-FIX-001-F',
            'travel_request_id' => $travelRequest->id,
            'vendor_id' => $vendor->id,
            'service_category' => 'flight',
            'status' => 'draft',
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'flight.booking@antavaya.co.id',
            'created_by' => $user->id,
        ]);

        return [
            'inquiry' => $inquiry,
            'vendor' => $vendor,
            'travelRequest' => $travelRequest,
            'user' => $user,
        ];
    }
}
