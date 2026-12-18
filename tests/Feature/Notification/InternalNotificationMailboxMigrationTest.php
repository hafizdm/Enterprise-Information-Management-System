<?php

namespace Tests\Feature\Notification;

use App\Models\CostLevel;
use App\Models\Division;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\Position;
use App\Models\Project;
use App\Models\Spd;
use App\Models\SpdReport;
use App\Models\Travel\TravelBooking;
use App\Models\Travel\TravelBookingService;
use App\Models\Travel\TravelInquiry;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\TravelRequestPassenger;
use App\Models\Travel\Vendor;
use App\Models\Travel\VendorCategoryContact;
use App\Models\Travel\VendorEmailMessage;
use App\Models\Travel\VendorQuotationPackage;
use App\Models\User;
use App\Notifications\LeaveApprovedEmployeeNotification;
use App\Notifications\LeaveApprovedHrNotification;
use App\Notifications\LeaveRejectedEmployeeNotification;
use App\Notifications\LeaveSubmittedNotification;
use App\Notifications\SpdApprovalResultNotification;
use App\Notifications\SpdReportNotification;
use App\Services\Travel\MicrosoftGraphMailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Channels\MailChannel;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Mailer\Bridge\MicrosoftGraph\Transport\MicrosoftGraphTransportFactory;
use Symfony\Component\Mailer\Transport\Dsn;
use Tests\TestCase;

class InternalNotificationMailboxMigrationTest extends TestCase
{
    use RefreshDatabase;

    protected Division $division;
    protected Position $position;
    protected CostLevel $costLevel;
    protected Project $project;
    protected Employee $requesterEmployee;
    protected Employee $managerEmployee;
    protected Employee $costControlEmployee;
    protected User $requesterUser;
    protected User $managerUser;
    protected User $costControlUser;
    protected User $hrCreatorUser;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Storage::fake('public');
        Storage::fake('local');

        // Simulate production/local environment where global MAIL_FROM_ADDRESS is still set to another address
        config([
            'mail.from.address' => 'it@rapidinfrastruktur.com',
            'mail.from.name' => 'Legacy IT Sender',
            'services.microsoft_graph.tenant_id' => 'fake-tenant-id',
            'services.microsoft_graph.client_id' => 'fake-client-id',
            'services.microsoft_graph.client_secret' => 'TOP-SECRET-DO-NOT-SERIALIZE-999',
        ]);

        $this->division = Division::create([
            'name' => 'Engineering & Construction',
            'code' => 'ENG',
            'is_active' => true,
        ]);

        $this->position = Position::create([
            'name' => 'Site Engineer',
            'code' => 'ENG-01',
            'division_id' => $this->division->id,
            'is_active' => true,
        ]);

        $this->costLevel = CostLevel::create([
            'code' => 'CL-STAFF',
            'name' => 'Staff Level',
            'meals_per_day' => 150000,
            'allowance_per_day' => 200000,
            'is_active' => true,
        ]);

        $this->managerEmployee = Employee::create([
            'nik' => 'EMP-MGR-001',
            'full_name' => 'Budi Santoso Manager',
            'email' => 'budi.manager@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'Male',
            'division_id' => $this->division->id,
            'position_id' => $this->position->id,
            'cost_level_id' => $this->costLevel->id,
            'employee_status' => 'Permanent',
            'spd_limit' => 3,
            'total_annual_leave' => 12,
        ]);

        $this->costControlEmployee = Employee::create([
            'nik' => 'EMP-CC-001',
            'full_name' => 'Rina Cost Control',
            'email' => 'rina.cc@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'Female',
            'division_id' => $this->division->id,
            'position_id' => $this->position->id,
            'cost_level_id' => $this->costLevel->id,
            'employee_status' => 'Permanent',
            'spd_limit' => 3,
            'total_annual_leave' => 12,
        ]);

        $this->project = Project::create([
            'name' => 'Proyek Jalan Tol Kalimantan',
            'location' => 'Balikpapan',
            'cost_center' => 'CC-KTN-01',
            'approval_employee_id' => $this->costControlEmployee->id,
        ]);

        $this->requesterEmployee = Employee::create([
            'nik' => 'EMP-REQ-001',
            'full_name' => 'Andi Pratama',
            'email' => 'andi.pratama@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'Male',
            'division_id' => $this->division->id,
            'position_id' => $this->position->id,
            'project_id' => $this->project->id,
            'cost_level_id' => $this->costLevel->id,
            'report_to' => $this->managerEmployee->id,
            'employee_status' => 'Permanent',
            'spd_limit' => 3,
            'total_annual_leave' => 12,
        ]);

        $this->managerUser = User::create([
            'employee_id' => $this->managerEmployee->id,
            'username' => 'budi.manager',
            'email' => 'budi.manager@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);

        $this->costControlUser = User::create([
            'employee_id' => $this->costControlEmployee->id,
            'username' => 'rina.cc',
            'email' => 'rina.cc@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);

        $this->requesterUser = User::create([
            'employee_id' => $this->requesterEmployee->id,
            'username' => 'andi.pratama',
            'email' => 'andi.pratama@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);

        $hrEmployee = Employee::create([
            'nik' => 'EMP-HR-001',
            'full_name' => 'Siti HRD',
            'email' => 'siti.hrd@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'Female',
            'division_id' => $this->division->id,
            'position_id' => $this->position->id,
            'cost_level_id' => $this->costLevel->id,
            'employee_status' => 'Permanent',
            'spd_limit' => 3,
            'total_annual_leave' => 12,
        ]);

        $this->hrCreatorUser = User::create([
            'employee_id' => $hrEmployee->id,
            'username' => 'siti.hrd',
            'email' => 'siti.hrd@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
    }

    /**
     * Dispatch a Laravel Notification through the real MailChannel + Symfony MicrosoftGraphApiTransport
     * backed by a MockHttpClient so zero real network traffic occurs while capturing the exact Graph API HTTP call.
     *
     * @return array{url: string, method: string, payload: array<string, mixed>, serialized: string}
     */
    protected function dispatchNotificationThroughMockedGraphTransport(
        object $notifiable,
        Notification $notification
    ): array {
        // Verify queue serialization safety BEFORE execution (must NEVER contain client_secret)
        $serialized = serialize($notification);
        $this->assertStringNotContainsString('TOP-SECRET-DO-NOT-SERIALIZE-999', $serialized);

        $unserializedNotification = unserialize($serialized);

        $capturedGraphCall = null;

        $mockHttpClient = new MockHttpClient(function (string $method, string $url, array $options) use (&$capturedGraphCall) {
            if (str_contains($url, 'login.microsoftonline.com')) {
                return new MockResponse(json_encode([
                    'access_token' => 'mock-symfony-graph-token',
                    'expires_in' => 3600,
                ]), [
                    'http_code' => 200,
                    'response_headers' => ['content-type' => 'application/json'],
                ]);
            }

            $bodyString = $options['body'] ?? '';
            $capturedGraphCall = [
                'method' => $method,
                'url' => $url,
                'payload' => json_decode((string) $bodyString, true) ?? [],
            ];

            return new MockResponse('', ['http_code' => 202]);
        });

        $graphTransport = (new MicrosoftGraphTransportFactory(null, $mockHttpClient, null))->create(
            new Dsn(
                'microsoftgraph+api',
                'default',
                'fake-client-id',
                'TOP-SECRET-DO-NOT-SERIALIZE-999',
                null,
                ['tenantId' => 'fake-tenant-id']
            )
        );

        app('mail.manager')->mailer()->setSymfonyTransport($graphTransport);

        /** @var MailChannel $mailChannel */
        $mailChannel = app(MailChannel::class);
        $mailChannel->send($notifiable, $unserializedNotification);

        $this->assertNotNull($capturedGraphCall, 'MicrosoftGraphApiTransport must execute an HTTP request.');

        return array_merge($capturedGraphCall, ['serialized' => $serialized]);
    }

    protected function createSampleLeaveRequest(string $status = 'pending_manager', ?string $rejectionReason = null): LeaveRequest
    {
        return LeaveRequest::create([
            'employee_id' => $this->requesterEmployee->id,
            'leave_type' => 'annual',
            'first_date' => '2026-12-01',
            'last_date' => '2026-12-03',
            'total_days' => 3,
            'reason' => 'Keperluan keluarga di luar kota',
            'manager_id' => $this->managerEmployee->id,
            'status' => $status,
            'manager_approved_at' => $status === 'approved' ? now() : null,
            'manager_rejection_reason' => $rejectionReason,
        ]);
    }

    protected function createSampleSpd(string $status = 'pending_manager'): Spd
    {
        return Spd::create([
            'spd_number' => '001/RII-SPD/XI/2026',
            'document_year' => 2026,
            'document_sequence' => 1,
            'employee_id' => $this->requesterEmployee->id,
            'project_id' => $this->project->id,
            'manager_id' => $this->managerEmployee->id,
            'approval_document_id' => $this->costControlEmployee->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta',
            'destination' => 'Balikpapan',
            'date_departure' => '2026-12-05',
            'date_return' => '2026-12-08',
            'total_days' => 4,
            'meals_per_day' => 150000,
            'allowance_per_day' => 200000,
            'local_transport' => 250000,
            'contingencies' => 100000,
            'balance_received' => 1750000,
            'transportation' => 'plane',
            'advance_payment' => true,
            'purpose' => 'Inspeksi konstruksi lapangan proyek',
            'status' => $status,
            'manager_rejection_reason' => $status === 'rejected' ? 'Jadwal inspeksi diundur minggu depan' : null,
            'created_by' => $this->hrCreatorUser->id,
        ]);
    }

    /**
     * 1. LeaveSubmittedNotification uses eims-notification@rapidinfrastruktur.com on Graph transport,
     * preserves recipient, subject, signed URLs, and PDF attachment.
     */
    public function test_leave_submitted_notification_uses_eims_notification_mailbox_via_graph_transport(): void
    {
        $leaveRequest = $this->createSampleLeaveRequest('pending_manager');
        $notification = new LeaveSubmittedNotification($leaveRequest);

        $dispatched = $this->dispatchNotificationThroughMockedGraphTransport($this->managerUser, $notification);

        $this->assertSame('POST', $dispatched['method']);
        $this->assertSame(
            'https://graph.microsoft.com/v1.0/users/eims-notification@rapidinfrastruktur.com/sendMail',
            $dispatched['url']
        );

        $msg = $dispatched['payload']['message'] ?? [];
        $this->assertSame('eims-notification@rapidinfrastruktur.com', $msg['sender']['emailAddress']['address'] ?? null);
        $this->assertSame('EIMS Notification', $msg['sender']['emailAddress']['name'] ?? null);
        $this->assertSame('eims-notification@rapidinfrastruktur.com', $msg['from']['emailAddress']['address'] ?? null);
        $this->assertSame('EIMS Notification', $msg['from']['emailAddress']['name'] ?? null);

        $this->assertSame('budi.manager@rapidinfrastruktur.com', $msg['toRecipients'][0]['emailAddress']['address'] ?? null);
        $this->assertSame('[EIMS] Leave Request - Andi Pratama - Waiting Approval Manager', $msg['subject'] ?? null);
        $this->assertStringContainsString('APPROVE', $msg['body']['content'] ?? '');
        $this->assertStringContainsString('REJECT', $msg['body']['content'] ?? '');

        $attachments = $msg['attachments'] ?? [];
        $this->assertCount(1, $attachments);
        $this->assertSame("leave-request-{$leaveRequest->id}.pdf", $attachments[0]['name']);
        $this->assertStringStartsWith('%PDF-', (string) base64_decode($attachments[0]['contentBytes'], true));
    }

    /**
     * 2. LeaveApprovedEmployeeNotification uses eims-notification@rapidinfrastruktur.com.
     */
    public function test_leave_approved_employee_notification_uses_eims_notification_mailbox(): void
    {
        $leaveRequest = $this->createSampleLeaveRequest('approved');
        $notifiable = (new AnonymousNotifiable)->route('mail', $this->requesterEmployee->email);
        $notification = new LeaveApprovedEmployeeNotification($leaveRequest);

        $dispatched = $this->dispatchNotificationThroughMockedGraphTransport($notifiable, $notification);

        $this->assertSame(
            'https://graph.microsoft.com/v1.0/users/eims-notification@rapidinfrastruktur.com/sendMail',
            $dispatched['url']
        );

        $msg = $dispatched['payload']['message'] ?? [];
        $this->assertSame('eims-notification@rapidinfrastruktur.com', $msg['sender']['emailAddress']['address'] ?? null);
        $this->assertSame('eims-notification@rapidinfrastruktur.com', $msg['from']['emailAddress']['address'] ?? null);
        $this->assertSame('andi.pratama@rapidinfrastruktur.com', $msg['toRecipients'][0]['emailAddress']['address'] ?? null);
        $this->assertSame('[EIMS] Leave Request - Andi Pratama - Approved', $msg['subject'] ?? null);
        $this->assertSame("leave-request-{$leaveRequest->id}-approved.pdf", $msg['attachments'][0]['name'] ?? null);
    }

    /**
     * 3. LeaveApprovedHrNotification uses eims-notification@rapidinfrastruktur.com.
     */
    public function test_leave_approved_hr_notification_uses_eims_notification_mailbox(): void
    {
        $leaveRequest = $this->createSampleLeaveRequest('approved');
        $notifiable = (new AnonymousNotifiable)->route('mail', 'iwan.krisnawan@rapidinfrastruktur.com');
        $notification = new LeaveApprovedHrNotification($leaveRequest);

        $dispatched = $this->dispatchNotificationThroughMockedGraphTransport($notifiable, $notification);

        $this->assertSame(
            'https://graph.microsoft.com/v1.0/users/eims-notification@rapidinfrastruktur.com/sendMail',
            $dispatched['url']
        );

        $msg = $dispatched['payload']['message'] ?? [];
        $this->assertSame('eims-notification@rapidinfrastruktur.com', $msg['sender']['emailAddress']['address'] ?? null);
        $this->assertSame('eims-notification@rapidinfrastruktur.com', $msg['from']['emailAddress']['address'] ?? null);
        $this->assertSame('iwan.krisnawan@rapidinfrastruktur.com', $msg['toRecipients'][0]['emailAddress']['address'] ?? null);
        $this->assertSame('[EIMS] Leave Request - Andi Pratama - Approved by Manager', $msg['subject'] ?? null);
        $this->assertSame("leave-request-{$leaveRequest->id}-approved.pdf", $msg['attachments'][0]['name'] ?? null);
    }

    /**
     * 4. LeaveRejectedEmployeeNotification uses eims-notification@rapidinfrastruktur.com.
     */
    public function test_leave_rejected_employee_notification_uses_eims_notification_mailbox(): void
    {
        $leaveRequest = $this->createSampleLeaveRequest('rejected', 'Proyek sedang dalam fase commissioning kritis');
        $notifiable = (new AnonymousNotifiable)->route('mail', $this->requesterEmployee->email);
        $notification = new LeaveRejectedEmployeeNotification($leaveRequest);

        $dispatched = $this->dispatchNotificationThroughMockedGraphTransport($notifiable, $notification);

        $this->assertSame(
            'https://graph.microsoft.com/v1.0/users/eims-notification@rapidinfrastruktur.com/sendMail',
            $dispatched['url']
        );

        $msg = $dispatched['payload']['message'] ?? [];
        $this->assertSame('eims-notification@rapidinfrastruktur.com', $msg['sender']['emailAddress']['address'] ?? null);
        $this->assertSame('eims-notification@rapidinfrastruktur.com', $msg['from']['emailAddress']['address'] ?? null);
        $this->assertSame('andi.pratama@rapidinfrastruktur.com', $msg['toRecipients'][0]['emailAddress']['address'] ?? null);
        $this->assertSame('[EIMS] Leave Request - Andi Pratama - Rejected', $msg['subject'] ?? null);
        $this->assertStringContainsString('Proyek sedang dalam fase commissioning kritis', $msg['body']['content'] ?? '');
        $this->assertSame("leave-request-{$leaveRequest->id}-rejected.pdf", $msg['attachments'][0]['name'] ?? null);
    }

    /**
     * 5. SpdApprovalResultNotification (both approval request and approval/rejection result modes)
     * strictly uses eims-notification@rapidinfrastruktur.com via Graph transport.
     */
    public function test_spd_approval_result_notification_uses_eims_notification_mailbox_in_all_modes(): void
    {
        $spd = $this->createSampleSpd('pending_manager');

        // 5a. Manager Approval Request mode
        $requestNotif = new SpdApprovalResultNotification($spd, 'approved', 'manager', 'request');
        $reqDispatched = $this->dispatchNotificationThroughMockedGraphTransport($this->managerUser, $requestNotif);

        $this->assertSame(
            'https://graph.microsoft.com/v1.0/users/eims-notification@rapidinfrastruktur.com/sendMail',
            $reqDispatched['url']
        );
        $reqMsg = $reqDispatched['payload']['message'] ?? [];
        $this->assertSame('eims-notification@rapidinfrastruktur.com', $reqMsg['sender']['emailAddress']['address'] ?? null);
        $this->assertSame('eims-notification@rapidinfrastruktur.com', $reqMsg['from']['emailAddress']['address'] ?? null);
        $this->assertSame('budi.manager@rapidinfrastruktur.com', $reqMsg['toRecipients'][0]['emailAddress']['address'] ?? null);
        $this->assertSame('SPD 001/RII-SPD/XI/2026 - Approval Required (Manager)', $reqMsg['subject'] ?? null);
        $this->assertSame("spd-{$spd->id}.pdf", $reqMsg['attachments'][0]['name'] ?? null);

        // 5b. Rejected Result mode to HR Creator
        $spd->update([
            'status' => 'rejected',
            'manager_rejection_reason' => 'Revisi tanggal keberangkatan',
        ]);

        $resultNotif = new SpdApprovalResultNotification($spd, 'rejected', 'manager', 'result');
        $resDispatched = $this->dispatchNotificationThroughMockedGraphTransport($this->hrCreatorUser, $resultNotif);

        $this->assertSame(
            'https://graph.microsoft.com/v1.0/users/eims-notification@rapidinfrastruktur.com/sendMail',
            $resDispatched['url']
        );
        $resMsg = $resDispatched['payload']['message'] ?? [];
        $this->assertSame('eims-notification@rapidinfrastruktur.com', $resMsg['sender']['emailAddress']['address'] ?? null);
        $this->assertSame('eims-notification@rapidinfrastruktur.com', $resMsg['from']['emailAddress']['address'] ?? null);
        $this->assertSame('siti.hrd@rapidinfrastruktur.com', $resMsg['toRecipients'][0]['emailAddress']['address'] ?? null);
        $this->assertSame('SPD 001/RII-SPD/XI/2026 - Rejected', $resMsg['subject'] ?? null);
    }

    /**
     * 6. SpdReportNotification (request & result modes, including expense_evidence attachment)
     * strictly uses eims-notification@rapidinfrastruktur.com via Graph transport.
     */
    public function test_spd_report_notification_uses_eims_notification_mailbox_and_preserves_attachments(): void
    {
        $spd = $this->createSampleSpd('pending_document');

        Storage::disk('public')->put('spd-evidence/receipt-001.pdf', '%PDF-1.4 Fake Expense Receipt');

        $spdReport = SpdReport::create([
            'spd_id' => $spd->id,
            'employee_id' => $this->requesterEmployee->id,
            'date_departure' => '2026-12-05',
            'date_return' => '2026-12-08',
            'total_days' => 4,
            'meals_per_day' => 150000,
            'allowance_per_day' => 200000,
            'local_transport' => 250000,
            'contingencies' => 50000,
            'balance_received' => 1750000,
            'expense_balance' => 1700000,
            'expense_report_total' => 50000,
            'status_report' => 'submitted',
            'settlement_status' => 'refund_employee',
            'expense_evidence' => 'spd-evidence/receipt-001.pdf',
            'note' => 'Laporan realisasi perjalanan dinas',
            'submitted_at' => now(),
        ]);

        // 6a. Approval request to Manager
        $reqNotif = new SpdReportNotification($spdReport, 'request');
        $reqDispatched = $this->dispatchNotificationThroughMockedGraphTransport($this->managerUser, $reqNotif);

        $this->assertSame(
            'https://graph.microsoft.com/v1.0/users/eims-notification@rapidinfrastruktur.com/sendMail',
            $reqDispatched['url']
        );
        $reqMsg = $reqDispatched['payload']['message'] ?? [];
        $this->assertSame('eims-notification@rapidinfrastruktur.com', $reqMsg['sender']['emailAddress']['address'] ?? null);
        $this->assertSame('EIMS Notification', $reqMsg['sender']['emailAddress']['name'] ?? null);
        $this->assertSame('eims-notification@rapidinfrastruktur.com', $reqMsg['from']['emailAddress']['address'] ?? null);
        $this->assertSame('[RAPID] SPD Report - Approval Required - 001/RII-SPD/XI/2026', $reqMsg['subject'] ?? null);
        $this->assertCount(2, $reqMsg['attachments'] ?? []);
        $this->assertSame("spd-report-{$spdReport->id}.pdf", $reqMsg['attachments'][0]['name'] ?? null);
        $this->assertSame('receipt-001.pdf', $reqMsg['attachments'][1]['name'] ?? null);
    }

    /**
     * 7. Dynamic configuration override on services.notification.mailbox is respected by internal notifications,
     * while null/empty values safely fall back to eims-notification@rapidinfrastruktur.com.
     */
    public function test_internal_notifications_respect_config_override_and_safe_fallback(): void
    {
        $leaveRequest = $this->createSampleLeaveRequest('approved');
        $notifiable = (new AnonymousNotifiable)->route('mail', $this->requesterEmployee->email);

        config([
            'services.notification.mailbox' => 'alerts-internal@rapidinfrastruktur.com',
            'services.notification.sender_name' => 'Rapid Internal Alerts',
        ]);

        $dispatchedCustom = $this->dispatchNotificationThroughMockedGraphTransport(
            $notifiable,
            new LeaveApprovedEmployeeNotification($leaveRequest)
        );

        $this->assertSame(
            'https://graph.microsoft.com/v1.0/users/alerts-internal@rapidinfrastruktur.com/sendMail',
            $dispatchedCustom['url']
        );
        $this->assertSame(
            'alerts-internal@rapidinfrastruktur.com',
            $dispatchedCustom['payload']['message']['from']['emailAddress']['address'] ?? null
        );
        $this->assertSame(
            'Rapid Internal Alerts',
            $dispatchedCustom['payload']['message']['from']['emailAddress']['name'] ?? null
        );

        // Safe fallback when config is null/whitespace
        config([
            'services.notification.mailbox' => '   ',
            'services.notification.sender_name' => null,
        ]);

        $dispatchedFallback = $this->dispatchNotificationThroughMockedGraphTransport(
            $notifiable,
            new LeaveApprovedEmployeeNotification($leaveRequest)
        );

        $this->assertSame(
            'https://graph.microsoft.com/v1.0/users/eims-notification@rapidinfrastruktur.com/sendMail',
            $dispatchedFallback['url']
        );
        $this->assertSame(
            'eims-notification@rapidinfrastruktur.com',
            $dispatchedFallback['payload']['message']['from']['emailAddress']['address'] ?? null
        );
        $this->assertSame(
            'EIMS Notification',
            $dispatchedFallback['payload']['message']['from']['emailAddress']['name'] ?? null
        );
    }

    /**
     * 8. Non-Regression Guard: Vendor Inquiry, Revision, Final Booking Confirmation, Inbound Polling,
     * and sendInboundThreadNotification strictly remain on mia@rapidinfrastruktur.com.
     */
    public function test_vendor_communications_and_inbound_thread_notification_strictly_remain_on_mia(): void
    {
        $vendor = Vendor::create([
            'code' => 'VND-NONREG-01',
            'name' => 'PT Antavaya Travel',
            'email' => 'corp@antavaya.co.id',
            'is_active' => true,
        ]);

        VendorCategoryContact::create([
            'vendor_id' => $vendor->id,
            'service_category' => 'flight',
            'pic_name' => 'Flight Desk',
            'email_to' => 'flight@antavaya.co.id',
        ]);

        $tr = TravelRequest::create([
            'request_number' => 'TR-NONREG-202611-01',
            'request_date' => now()->toDateString(),
            'project_id' => $this->project->id,
            'origin' => 'Jakarta',
            'destination' => 'Balikpapan',
            'departure_date' => now()->addDays(5)->toDateString(),
            'status' => 'approved',
            'source_type' => 'project',
            'created_by' => $this->requesterUser->id,
        ]);

        TravelRequestPassenger::create([
            'travel_request_id' => $tr->id,
            'employee_id' => $this->requesterEmployee->id,
            'passenger_name' => $this->requesterEmployee->full_name,
            'id_card_type' => 'ktp',
            'id_card_number' => '3171000000000001',
            'origin' => 'Jakarta',
            'destination' => 'Balikpapan',
            'departure_date' => now()->addDays(5)->toDateString(),
            'ticket_booking_plan' => 'one_way',
        ]);

        $inquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-202611-0999-FLT',
            'travel_request_id' => $tr->id,
            'vendor_id' => $vendor->id,
            'service_category' => 'flight',
            'status' => 'pending',
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'flight@antavaya.co.id',
            'created_by' => $this->hrCreatorUser->id,
        ]);

        $pkg = VendorQuotationPackage::create([
            'quotation_number' => 'QUO-202611-0999',
            'travel_inquiry_id' => $inquiry->id,
            'vendor_id' => $vendor->id,
            'package_name' => 'Garuda Economy',
            'total_estimated_cost' => 2200000,
            'valid_until' => now()->addDay(),
            'status' => 'selected',
        ]);

        $booking = TravelBooking::create([
            'booking_number' => 'BKG-202611-0999-FLT',
            'travel_request_id' => $tr->id,
            'vendor_id' => $vendor->id,
            'vendor_quotation_package_id' => $pkg->id,
            'service_category' => 'flight',
            'status' => 'confirmed',
            'total_actual_amount' => 2200000,
            'confirmed_at' => now(),
            'confirmed_by' => $this->hrCreatorUser->id,
        ]);

        TravelBookingService::create([
            'travel_booking_id' => $booking->id,
            'service_type' => 'flight',
            'service_name' => 'GA-560 CGK-BPN',
            'actual_cost' => 2200000,
            'status' => 'booked',
        ]);

        $capturedGraphUrls = [];

        Http::fake(function (HttpClientRequest $request) use (&$capturedGraphUrls) {
            if (str_contains($request->url(), 'login.microsoftonline.com')) {
                return Http::response(['access_token' => 'fake-vendor-token'], 200);
            }

            $capturedGraphUrls[] = $request->url();

            if ($request->method() === 'POST' && str_ends_with($request->url(), '/messages')) {
                return Http::response([
                    'id' => 'vendor-draft-' . count($capturedGraphUrls),
                    'conversationId' => 'conv-vendor-999',
                    'internetMessageId' => '<vendor-' . count($capturedGraphUrls) . '@rapidinfrastruktur.com>',
                ], 201);
            }

            if ($request->method() === 'POST' && (str_ends_with($request->url(), '/send') || str_ends_with($request->url(), '/sendMail') || str_ends_with($request->url(), '/reply'))) {
                return Http::response('', 202);
            }

            return Http::response(['value' => []], 200);
        });

        /** @var MicrosoftGraphMailService $graphService */
        $graphService = app(MicrosoftGraphMailService::class);

        // 8a. Outbound Vendor Inquiry
        $graphService->sendInquiry($inquiry);

        // 8b. Outbound Vendor Revision
        $graphService->sendRevision($inquiry, 'Mohon alternatif penerbangan pagi.', $this->hrCreatorUser->id);

        // 8c. Outbound Final Booking Confirmation
        $graphService->sendFinalBookingConfirmation($booking, 'Segera proses tiket.', $this->hrCreatorUser->id);

        // 8d. Inbound Thread Self-Reply Notification to Mia
        $inboundMsg = VendorEmailMessage::create([
            'travel_inquiry_id' => $inquiry->id,
            'direction' => 'inbound',
            'sender_email' => 'flight@antavaya.co.id',
            'recipient_email' => 'mia@rapidinfrastruktur.com',
            'subject' => 'Re: INQ-202611-0999-FLT',
            'body_text' => 'Berikut penawaran tiket.',
            'graph_message_id' => 'inbound-vendor-msg-999',
            'graph_conversation_id' => 'conv-vendor-999',
            'internet_message_id' => '<reply-999@antavaya.co.id>',
            'matching_status' => 'matched',
            'sent_or_received_at' => now(),
        ]);
        $inquiry->update(['status' => 'vendor_replied']);
        $graphService->sendInboundThreadNotification($inquiry->fresh(), $inboundMsg);

        // 8e. Inbound Polling
        $graphService->pollActiveInquiries($inquiry->id);

        $this->assertNotEmpty($capturedGraphUrls);
        foreach ($capturedGraphUrls as $url) {
            $this->assertStringContainsString('/users/mia@rapidinfrastruktur.com/', $url);
            $this->assertStringNotContainsString('eims-notification@rapidinfrastruktur.com', $url);
        }
    }
}
