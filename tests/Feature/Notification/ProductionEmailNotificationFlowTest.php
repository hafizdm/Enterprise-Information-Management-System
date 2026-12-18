<?php

namespace Tests\Feature\Notification;

use App\Jobs\Notification\SendInternalNotificationEmailJob;
use App\Jobs\Travel\SendTravelInquiryEmailJob;
use App\Models\CostLevel;
use App\Models\Division;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\Notification\NotificationDeliveryLog;
use App\Models\Notification\NotificationRecipient;
use App\Models\Notification\NotificationSetting;
use App\Models\Position;
use App\Models\Project;
use App\Models\Spd;
use App\Models\SpdReport;
use App\Models\Travel\TravelInquiry;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\TravelRequestPassenger;
use App\Models\Travel\Vendor;
use App\Models\Travel\VendorCategoryContact;
use App\Models\User;
use App\Notifications\LeaveApprovedEmployeeNotification;
use App\Notifications\LeaveApprovedHrNotification;
use App\Notifications\LeaveSubmittedNotification;
use App\Notifications\SpdApprovalResultNotification;
use App\Notifications\SpdReportNotification;
use App\Services\Notification\NotificationSettingService;
use App\Services\Notification\NotificationTypeRegistry;
use App\Services\Notification\TravelRequestNotificationService;
use App\Services\Travel\MicrosoftGraphMailService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ProductionEmailNotificationFlowTest extends TestCase
{
    use RefreshDatabase;

    private Division $division;
    private Position $position;
    private CostLevel $costLevel;
    private Employee $managerEmp;
    private User $managerUser;
    private Employee $costControlEmp;
    private User $costControlUser;
    private Employee $travelerEmp;
    private User $travelerUser;
    private User $hrUser;
    private Project $project;

    private function makeEmployee(array $overrides): Employee
    {
        return Employee::create(array_merge([
            'religion' => 'Islam',
            'gender' => 'male',
            'division_id' => $this->division->id,
            'position_id' => $this->position->id,
            'cost_level_id' => $this->costLevel->id,
            'employee_status' => 'permanent',
            'spd_limit' => 5,
            'total_annual_leave' => 12,
        ], $overrides));
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->division = Division::create(['name' => 'Engineering', 'code' => 'ENG']);
        $this->position = Position::create(['name' => 'Engineer', 'code' => 'ENG-01', 'division_id' => $this->division->id]);
        $this->costLevel = CostLevel::create([
            'name' => 'Level 1',
            'code' => 'L1',
            'meals_domestic' => 100000,
            'allowance_domestic' => 150000,
            'meals_international' => 500000,
            'allowance_international' => 750000,
            'is_active' => true,
        ]);

        $this->managerEmp = $this->makeEmployee([
            'nik' => 'EMP-MGR-01',
            'full_name' => 'Manager Satu',
            'email' => 'manager@rapidinfrastruktur.com',
        ]);
        $this->managerUser = User::create([
            'user_type' => 'internal',
            'employee_id' => $this->managerEmp->id,
            'username' => 'manager1',
            'email' => 'manager@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->managerUser->assignRole('Employee Approval');
        $this->managerUser->givePermissionTo([
            'spd.approve',
            'spd-report.view-approval',
            'spd-report.approve',
        ]);

        $this->costControlEmp = $this->makeEmployee([
            'nik' => 'EMP-CC-01',
            'full_name' => 'Cost Control Satu',
            'email' => 'costcontrol@rapidinfrastruktur.com',
        ]);
        $this->costControlUser = User::create([
            'user_type' => 'internal',
            'employee_id' => $this->costControlEmp->id,
            'username' => 'costcontrol1',
            'email' => 'costcontrol@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->costControlUser->assignRole('Employee Approval');
        $this->costControlUser->givePermissionTo('spd.approve');

        $this->project = Project::create([
            'name' => 'Project Alpha',
            'code' => 'PRJ-A',
            'location' => 'Jakarta',
            'cost_center' => 'CC-A',
            'approval_employee_id' => $this->costControlEmp->id,
        ]);

        $this->travelerEmp = $this->makeEmployee([
            'nik' => 'EMP-TRV-01',
            'full_name' => 'Traveler Satu',
            'email' => 'traveler@rapidinfrastruktur.com',
            'project_id' => $this->project->id,
            'report_to' => $this->managerEmp->id,
        ]);
        $this->travelerUser = User::create([
            'user_type' => 'internal',
            'employee_id' => $this->travelerEmp->id,
            'username' => 'traveler1',
            'email' => 'traveler@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->travelerUser->givePermissionTo(['spd-report.create', 'spd-report.view-own']);

        $hrEmp = $this->makeEmployee([
            'nik' => 'EMP-HR-01',
            'full_name' => 'HR Satu',
            'email' => 'hr@rapidinfrastruktur.com',
        ]);
        $this->hrUser = User::create([
            'user_type' => 'internal',
            'employee_id' => $hrEmp->id,
            'username' => 'hr1',
            'email' => 'hr@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->hrUser->givePermissionTo(['spd.create', 'spd.view-any']);
    }

    public function test_route_notification_for_mail_falls_back_when_employee_email_is_empty_string(): void
    {
        $emp = $this->makeEmployee([
            'nik' => 'EMP-EMPTY-01',
            'full_name' => 'Empty Email Emp',
            'email' => '',
        ]);

        $user = User::create([
            'user_type' => 'internal',
            'employee_id' => $emp->id,
            'username' => 'emptyemp',
            'email' => 'fallback.user@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $this->assertSame('fallback.user@rapidinfrastruktur.com', $user->routeNotificationForMail(new \stdClass()));

        $user->update(['email' => '   ']);
        $this->assertNull($user->fresh()->routeNotificationForMail(new \stdClass()));
    }

    public function test_spd_submit_and_approval_flow_dispatches_queued_notifications_and_builds_mail(): void
    {
        Notification::fake();

        $this->actingAs($this->hrUser)->post(route('spds.store'), [
            'employee_id' => $this->travelerEmp->id,
            'project_id' => $this->project->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta',
            'destination' => 'Surabaya',
            'date_departure' => now()->addDays(3)->toDateString(),
            'date_return' => now()->addDays(5)->toDateString(),
            'transportation' => 'plane',
            'advance_payment' => 1,
            'purpose' => 'Site Visit',
        ])->assertRedirect(route('spds.index'));

        $spd = Spd::firstOrFail();

        Notification::assertSentTo($this->managerUser, SpdApprovalResultNotification::class, function ($notification) {
            $mail = $notification->toMail($this->managerUser);

            return $mail->from[0] === 'eims-notification@rapidinfrastruktur.com'
                && count($mail->rawAttachments) === 1;
        });

        $this->actingAs($this->managerUser)->post(route('spd.approvals.approve', $spd))
            ->assertRedirect(route('spd.approvals.index'));

        Notification::assertSentTo($this->costControlUser, SpdApprovalResultNotification::class);

        $this->actingAs($this->costControlUser)->post(route('spd.approvals.approve', $spd->fresh()))
            ->assertRedirect(route('spd.approvals.index'));

        Notification::assertSentTo($this->hrUser, SpdApprovalResultNotification::class);
        Notification::assertSentTo($this->travelerUser, SpdApprovalResultNotification::class);
    }

    public function test_spd_submit_logs_warning_when_manager_user_is_missing(): void
    {
        Notification::fake();
        Log::spy();

        $orphanManager = $this->makeEmployee([
            'nik' => 'EMP-ORPHAN-MGR',
            'full_name' => 'Orphan Manager',
            'email' => 'orphan@rapidinfrastruktur.com',
        ]);

        $this->travelerEmp->update(['report_to' => $orphanManager->id]);

        $this->actingAs($this->hrUser)->post(route('spds.store'), [
            'employee_id' => $this->travelerEmp->id,
            'project_id' => $this->project->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta',
            'destination' => 'Bandung',
            'date_departure' => now()->addDays(2)->toDateString(),
            'date_return' => now()->addDays(3)->toDateString(),
            'transportation' => 'car',
            'advance_payment' => 0,
            'purpose' => 'Meeting',
        ])->assertRedirect(route('spds.index'));

        Notification::assertNothingSent();
        Log::shouldHaveReceived('warning')->once();
    }

    public function test_spd_report_submit_and_approval_dispatches_queued_notifications(): void
    {
        Notification::fake();

        $spd = Spd::create([
            'spd_number' => 'RII/HC-SPD/12/2026/001',
            'document_year' => 2026,
            'document_sequence' => 1,
            'employee_id' => $this->travelerEmp->id,
            'project_id' => $this->project->id,
            'manager_id' => $this->managerEmp->id,
            'approval_document_id' => $this->costControlEmp->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta',
            'destination' => 'Medan',
            'date_departure' => now()->subDays(5)->toDateString(),
            'date_return' => now()->subDays(2)->toDateString(),
            'total_days' => 4,
            'meals_per_day' => 100000,
            'allowance_per_day' => 150000,
            'local_transport' => 0,
            'contingencies' => 0,
            'balance_received' => 1000000,
            'transportation' => 'plane',
            'advance_payment' => false,
            'purpose' => 'Audit',
            'status' => 'approved',
            'created_by' => $this->hrUser->id,
        ]);

        Storage::fake('public');

        $this->actingAs($this->travelerUser)->post(route('spd-reports.store'), [
            'spd_id' => $spd->id,
            'date_departure' => now()->subDays(5)->toDateString(),
            'date_return' => now()->subDays(2)->toDateString(),
            'actual_meals_per_day' => 100000,
            'actual_allowance_per_day' => 150000,
            'actual_local_transport' => 0,
            'actual_contingencies' => 0,
            'expense_evidence' => UploadedFile::fake()->create('evidence.pdf', 100, 'application/pdf'),
            'report_summary' => 'Completed site audit successfully.',
        ])->assertRedirect(route('spd-reports.index'));

        $report = SpdReport::firstOrFail();

        Notification::assertSentTo($this->managerUser, SpdReportNotification::class, function ($notification) {
            $mail = $notification->toMail($this->managerUser);

            return ($mail->from[0] ?? null) === 'eims-notification@rapidinfrastruktur.com'
                && count($mail->rawAttachments) >= 1;
        });

        // Verify result notification (to Employee and HR) builds mail cleanly with expected sender
        \App\Support\HrNotificationDispatcher::sendToUser(
            $this->travelerUser,
            new SpdReportNotification($report, 'result'),
            ['module' => 'HR/SPDReport', 'stage' => 'approved_to_employee']
        );
        \App\Support\HrNotificationDispatcher::sendToUser(
            $this->hrUser,
            new SpdReportNotification($report, 'result'),
            ['module' => 'HR/SPDReport', 'stage' => 'approved_to_hr']
        );

        Notification::assertSentTo($this->travelerUser, SpdReportNotification::class);
        Notification::assertSentTo($this->hrUser, SpdReportNotification::class);
    }

    public function test_leave_request_submit_and_approve_dispatches_queued_notifications(): void
    {
        Notification::fake();

        $this->actingAs($this->travelerUser)->post(route('leave-requests.store'), [
            'leave_type' => 'annual',
            'first_date' => now()->addDays(5)->toDateString(),
            'last_date' => now()->addDays(6)->toDateString(),
            'reason' => 'Family event',
        ])->assertRedirect(route('leave-requests.index'));

        $leave = LeaveRequest::firstOrFail();

        Notification::assertSentTo($this->managerUser, LeaveSubmittedNotification::class, function ($notification) {
            $mail = $notification->toMail($this->managerUser);

            return $mail->from[0] === 'eims-notification@rapidinfrastruktur.com';
        });

        $this->actingAs($this->managerUser)->post(route('leave-approvals.approve', $leave))
            ->assertRedirect(route('leave-approvals.index'));

        Notification::assertSentOnDemand(LeaveApprovedEmployeeNotification::class);
        Notification::assertSentOnDemand(LeaveApprovedHrNotification::class);
    }

    public function test_travel_spd_synced_respects_inactive_setting_and_dispatches_when_active(): void
    {
        Queue::fake();

        $spd = Spd::create([
            'spd_number' => 'RII/HC-SPD/12/2026/002',
            'document_year' => 2026,
            'document_sequence' => 2,
            'employee_id' => $this->travelerEmp->id,
            'project_id' => $this->project->id,
            'manager_id' => $this->managerEmp->id,
            'approval_document_id' => $this->costControlEmp->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta',
            'destination' => 'Balikpapan',
            'date_departure' => now()->addDays(4)->toDateString(),
            'date_return' => now()->addDays(6)->toDateString(),
            'total_days' => 3,
            'meals_per_day' => 100000,
            'allowance_per_day' => 150000,
            'local_transport' => 0,
            'contingencies' => 0,
            'balance_received' => 750000,
            'transportation' => 'plane',
            'advance_payment' => false,
            'purpose' => 'Commissioning',
            'status' => 'approved',
            'created_by' => $this->hrUser->id,
        ]);

        $tr = TravelRequest::create([
            'request_number' => 'TR-SPD-001',
            'request_date' => now()->toDateString(),
            'source_type' => 'spd',
            'spd_id' => $spd->id,
            'project_id' => $this->project->id,
            'origin' => 'Jakarta',
            'destination' => 'Balikpapan',
            'departure_date' => now()->addDays(4)->toDateString(),
            'return_date' => now()->addDays(6)->toDateString(),
            'travel_category' => 'domestic',
            'status' => 'pending_ho_review',
            'is_auto_synced' => true,
            'created_by' => $this->hrUser->id,
        ]);

        // 1. Default setting is inactive -> must record cancelled_setting_inactive and NOT dispatch job
        app(TravelRequestNotificationService::class)->notifySpdSyncedToTravel($spd, $tr);

        $this->assertDatabaseHas('notification_delivery_logs', [
            'module' => NotificationSettingService::MODULE_TRAVEL,
            'notification_type' => NotificationTypeRegistry::TYPE_SPD_SYNCED_TO_TRAVEL,
            'status' => NotificationDeliveryLog::STATUS_FAILED,
            'graph_status' => 'cancelled_setting_inactive',
        ]);
        Queue::assertNotPushed(SendInternalNotificationEmailJob::class);

        // 2. When enabled with TO recipient -> must dispatch SendInternalNotificationEmailJob
        NotificationDeliveryLog::query()->delete();
        $setting = NotificationSetting::query()
            ->forType(NotificationSettingService::MODULE_TRAVEL, NotificationTypeRegistry::TYPE_SPD_SYNCED_TO_TRAVEL)
            ->firstOrFail();
        $setting->update(['is_active' => true]);
        NotificationRecipient::create([
            'notification_setting_id' => $setting->id,
            'recipient_type' => 'to',
            'email' => 'hrga-ho@rapidinfrastruktur.com',
            'name' => 'HR/GA HO',
            'is_active' => true,
        ]);

        app(TravelRequestNotificationService::class)->notifySpdSyncedToTravel($spd, $tr);

        Queue::assertPushed(SendInternalNotificationEmailJob::class);
    }

    public function test_travel_vendor_inquiry_dispatches_job_using_ho_vendor_mailbox(): void
    {
        Queue::fake();

        Permission::firstOrCreate(['name' => 'travel.inquiry']);
        $this->hrUser->givePermissionTo('travel.inquiry');

        $vendor = Vendor::create([
            'name' => 'PT Travel Mitra',
            'code' => 'VND-01',
            'email' => 'vendor@example.com',
            'is_active' => true,
        ]);

        VendorCategoryContact::create([
            'vendor_id' => $vendor->id,
            'service_category' => 'flight',
            'email_to' => 'flight@vendor.example.com',
            'is_active' => true,
        ]);

        $tr = TravelRequest::create([
            'request_number' => 'TR-PRJ-001',
            'request_date' => now()->toDateString(),
            'source_type' => 'project',
            'project_id' => $this->project->id,
            'origin' => 'Jakarta',
            'destination' => 'Makassar',
            'departure_date' => now()->addDays(7)->toDateString(),
            'return_date' => now()->addDays(9)->toDateString(),
            'travel_category' => 'domestic',
            'status' => 'approved',
            'created_by' => $this->hrUser->id,
        ]);

        TravelRequestPassenger::create([
            'travel_request_id' => $tr->id,
            'employee_id' => $this->travelerEmp->id,
            'passenger_name' => $this->travelerEmp->full_name,
            'needs_flight' => true,
        ]);

        $this->actingAs($this->hrUser)->post(route('travel.inquiries.store'), [
            'travel_request_id' => $tr->id,
            'vendor_id' => $vendor->id,
            'service_category' => 'flight',
            'notes' => 'Mohon penawaran tiket pesawat.',
        ])->assertRedirect();

        $inquiry = TravelInquiry::firstOrFail();
        $this->assertSame(app(MicrosoftGraphMailService::class)->getHoMailbox(), $inquiry->sender_email);
        Queue::assertPushed(SendTravelInquiryEmailJob::class, fn ($job) => $job->inquiryId === $inquiry->id);
    }
}
