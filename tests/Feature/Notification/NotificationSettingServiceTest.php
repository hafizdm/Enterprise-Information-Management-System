<?php

namespace Tests\Feature\Notification;

use App\Models\Division;
use App\Models\Employee;
use App\Models\Notification\NotificationDeliveryLog;
use App\Models\Notification\NotificationSchedule;
use App\Models\Position;
use App\Models\User;
use App\Services\Notification\NotificationSettingService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class NotificationSettingServiceTest extends TestCase
{
    use RefreshDatabase;

    protected NotificationSettingService $service;
    protected User $financeActor;
    protected Employee $financeEmployee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(NotificationSettingService::class);

        $division = Division::create(['name' => 'Finance', 'code' => 'FIN', 'is_active' => true]);
        $position = Position::create(['name' => 'Finance Staff', 'code' => 'FIN-01', 'division_id' => $division->id, 'is_active' => true]);

        $this->financeEmployee = Employee::create([
            'nik' => 'EMP-FIN-001',
            'full_name' => 'Siti Finance',
            'email' => 'siti.finance@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'Female',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'employee_status' => 'Permanent',
        ]);

        // Mirrors production reality where users.email may be null while employees.email is populated
        $this->financeActor = User::create([
            'employee_id' => $this->financeEmployee->id,
            'username' => 'siti.finance',
            'email' => null,
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
    }

    public function test_ensure_travel_outstanding_setting_and_manage_internal_external_and_shared_recipients(): void
    {
        $setting = $this->service->ensureTravelOutstandingReportSetting($this->financeActor->id);

        $this->assertSame('travel', $setting->module);
        $this->assertSame('outstanding_report', $setting->notification_type);
        $this->assertSame('email', $setting->channel);
        $this->assertTrue($setting->is_active);
        $this->assertSame($this->financeActor->id, $setting->created_by);

        // 1. Linked internal user (hydrates email & full_name from employee when omitted)
        $internalTo = $this->service->addRecipient($setting, [
            'recipient_type' => 'to',
            'user_id' => $this->financeActor->id,
        ], $this->financeActor->id);

        $this->assertSame('siti.finance@rapidinfrastruktur.com', $internalTo->email);
        $this->assertSame('Siti Finance', $internalTo->name);
        $this->assertSame($this->financeEmployee->id, $internalTo->employee_id);

        // 2. Shared mailbox without User or Employee
        $sharedTo = $this->service->addRecipient($setting, [
            'recipient_type' => 'TO',
            'name' => 'Finance Shared Mailbox',
            'email' => '  FINANCE.HO@RapidInfrastruktur.com ',
            'notes' => 'Mailbox departemen finance',
        ], $this->financeActor->id);

        $this->assertSame('finance.ho@rapidinfrastruktur.com', $sharedTo->email);
        $this->assertSame('to', $sharedTo->recipient_type);
        $this->assertNull($sharedTo->user_id);
        $this->assertNull($sharedTo->employee_id);

        // 3. External domain CC recipient (allowed per business rule)
        $externalCc = $this->service->addRecipient($setting, [
            'recipient_type' => 'cc',
            'name' => 'GA HO External Group',
            'email' => 'ga.oversight@external-group.com',
        ], $this->financeActor->id);

        $this->assertSame('cc', $externalCc->recipient_type);
        $this->assertTrue($externalCc->is_active);

        $resolved = $this->service->resolveRecipients('travel', 'outstanding_report');
        $this->assertTrue($resolved['is_deliverable']);
        $this->assertNull($resolved['failure_reason']);
        $this->assertCount(2, $resolved['to']);
        $this->assertCount(1, $resolved['cc']);
        $this->assertSame([
            ['name' => 'Siti Finance', 'email' => 'siti.finance@rapidinfrastruktur.com'],
            ['name' => 'Finance Shared Mailbox', 'email' => 'finance.ho@rapidinfrastruktur.com'],
        ], $resolved['to_snapshots']);
        $this->assertSame([
            ['name' => 'GA HO External Group', 'email' => 'ga.oversight@external-group.com'],
        ], $resolved['cc_snapshots']);
    }

    public function test_prevents_duplicate_email_case_insensitively_and_rejects_invalid_email_format(): void
    {
        $setting = $this->service->ensureTravelOutstandingReportSetting($this->financeActor->id);

        $rec1 = $this->service->addRecipient($setting, [
            'recipient_type' => 'to',
            'name' => 'Finance One',
            'email' => 'team.finance@rapidinfrastruktur.com',
        ]);

        // Case-insensitive duplicate on same recipient_type must fail with ValidationException
        try {
            $this->service->addRecipient($setting, [
                'recipient_type' => 'to',
                'name' => 'Finance Duplicate',
                'email' => 'TEAM.FINANCE@rapidinfrastruktur.com',
            ]);
            $this->fail('Expected duplicate recipient email ValidationException.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('email', $e->errors());
        }

        // Invalid email format must fail
        try {
            $this->service->addRecipient($setting, [
                'recipient_type' => 'cc',
                'name' => 'Invalid Email',
                'email' => 'not-an-email@@domain',
            ]);
            $this->fail('Expected invalid email format ValidationException.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('email', $e->errors());
        }

        // Updating rec1's own name while keeping its own email must succeed
        $updated = $this->service->updateRecipient($rec1, [
            'name' => 'Finance Primary Team',
        ], $this->financeActor->id);

        $this->assertSame('Finance Primary Team', $updated->name);
        $this->assertSame($this->financeActor->id, $updated->updated_by);
    }

    public function test_resolution_deduplicates_cc_against_to_and_halts_when_all_to_recipients_are_inactive(): void
    {
        $setting = $this->service->ensureTravelOutstandingReportSetting();

        $toRec = $this->service->addRecipient($setting, [
            'recipient_type' => 'to',
            'name' => 'Finance Lead',
            'email' => 'lead.finance@rapidinfrastruktur.com',
        ]);

        // Same email also added as CC + another distinct CC
        $this->service->addRecipient($setting, [
            'recipient_type' => 'cc',
            'name' => 'Finance Lead CC',
            'email' => 'lead.finance@rapidinfrastruktur.com',
        ]);
        $this->service->addRecipient($setting, [
            'recipient_type' => 'cc',
            'name' => 'GA HO Coordinator',
            'email' => 'ga.ho@rapidinfrastruktur.com',
        ]);

        $resolved = $this->service->resolveRecipients('travel', 'outstanding_report');
        $this->assertTrue($resolved['is_deliverable']);
        $this->assertCount(1, $resolved['to']);
        $this->assertCount(1, $resolved['cc'], 'Duplicate email already in TO must be omitted from CC.');
        $this->assertSame('ga.ho@rapidinfrastruktur.com', $resolved['cc'][0]['email']);

        // Deactivate the only TO recipient -> delivery must be blocked even though CC is still active
        $this->service->toggleRecipientActive($toRec, false, $this->financeActor->id);

        $blocked = $this->service->resolveRecipients('travel', 'outstanding_report');
        $this->assertFalse($blocked['is_deliverable']);
        $this->assertNotEmpty($blocked['failure_reason']);

        $this->expectException(ValidationException::class);
        $this->service->assertDeliverableRecipients('travel', 'outstanding_report');
    }

    public function test_delivery_log_snapshot_remains_immutable_after_recipient_is_edited_or_deleted(): void
    {
        $setting = $this->service->ensureTravelOutstandingReportSetting($this->financeActor->id);

        $rec = $this->service->addRecipient($setting, [
            'recipient_type' => 'to',
            'name' => 'Original Finance Name',
            'email' => 'original.finance@rapidinfrastruktur.com',
        ]);

        $resolved = $this->service->assertDeliverableRecipients('travel', 'outstanding_report');
        $requestKey = $this->service->buildManualDeliveryKey(
            'travel',
            'outstanding_report',
            $this->financeActor->id,
            ['aging_bucket' => 'all'],
            'preview-token-001'
        );

        $log = NotificationDeliveryLog::create([
            'notification_setting_id' => $setting->id,
            'module' => 'travel',
            'notification_type' => 'outstanding_report',
            'channel' => 'email',
            'trigger_type' => 'manual',
            'triggered_by' => $this->financeActor->id,
            'subject' => 'Vendor Outstanding Report',
            'recipients_to_snapshot' => $resolved['to_snapshots'],
            'recipients_cc_snapshot' => $resolved['cc_snapshots'],
            'delivery_request_key' => $requestKey,
            'status' => NotificationDeliveryLog::STATUS_ACCEPTED_BY_GRAPH,
            'graph_status' => 'accepted_by_graph_202',
            'sent_at' => Carbon::create(2026, 11, 26, 16, 0, 0, 'Asia/Jakarta'),
        ]);

        // Modify and then delete the recipient configuration
        $this->service->updateRecipient($rec, [
            'name' => 'Changed Name',
            'email' => 'changed.finance@rapidinfrastruktur.com',
        ]);
        $this->service->deleteRecipient($rec);

        $log->refresh();
        $this->assertSame(
            [['name' => 'Original Finance Name', 'email' => 'original.finance@rapidinfrastruktur.com']],
            $log->recipients_to_snapshot
        );

        // Duplicate delivery_request_key must be rejected at DB constraint level
        $this->expectException(UniqueConstraintViolationException::class);
        NotificationDeliveryLog::create([
            'notification_setting_id' => $setting->id,
            'module' => 'travel',
            'notification_type' => 'outstanding_report',
            'channel' => 'email',
            'trigger_type' => 'manual',
            'subject' => 'Duplicate Attempt',
            'recipients_to_snapshot' => $resolved['to_snapshots'],
            'delivery_request_key' => $requestKey,
            'status' => NotificationDeliveryLog::STATUS_QUEUED,
        ]);
    }

    public function test_schedule_persistence_timezone_due_check_toggle_and_advancement(): void
    {
        $setting = $this->service->ensureTravelOutstandingReportSetting($this->financeActor->id);
        $nowJakarta = Carbon::create(2026, 11, 26, 15, 0, 0, 'Asia/Jakarta'); // Thursday

        // 1. Upsert weekly schedule: Monday 08:00 WIB -> next run is 2026-11-30 08:00:00 WIB (01:00:00 UTC)
        $schedule = $this->service->upsertSchedule($setting, [
            'frequency_type' => 'weekly',
            'day_of_week' => 1,
            'time_of_day' => '08:00',
            'timezone' => 'Asia/Jakarta',
            'is_active' => true,
            'send_when_empty' => false,
        ], $this->financeActor->id, $nowJakarta);

        $this->assertInstanceOf(NotificationSchedule::class, $schedule);
        $this->assertSame('2026-11-30 08:00:00', $schedule->nextRunAtInScheduleTimezone()?->format('Y-m-d H:i:s'));

        // 1 second before due -> NOT due
        $beforeDue = Carbon::create(2026, 11, 30, 7, 59, 59, 'Asia/Jakarta');
        $this->assertCount(0, $this->service->getDueSchedules($beforeDue, 'travel'));

        // Exact due instant -> DUE
        $atDue = Carbon::create(2026, 11, 30, 8, 0, 0, 'Asia/Jakarta');
        $dueList = $this->service->getDueSchedules($atDue, 'travel');
        $this->assertCount(1, $dueList);
        $this->assertSame($schedule->id, $dueList->first()->id);

        // 2. Advance schedule after run at 08:02:10 WIB -> next_run_at moves to 2026-12-07 08:00:00 WIB
        $executedAt = Carbon::create(2026, 11, 30, 8, 2, 10, 'Asia/Jakarta');
        $advanced = $this->service->advanceScheduleAfterRun($schedule, $executedAt);
        $this->assertSame('2026-11-30 08:02:10', $advanced->lastRunAtInScheduleTimezone()?->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-07 08:00:00', $advanced->nextRunAtInScheduleTimezone()?->format('Y-m-d H:i:s'));

        // 3. Deactivate schedule -> clears next_run_at so it cannot fire
        $deactivated = $this->service->toggleScheduleActive($advanced, false, $this->financeActor->id);
        $this->assertFalse($deactivated->is_active);
        $this->assertNull($deactivated->next_run_at);

        // 4. Reactivate weeks later on 2026-12-20 -> recalculates freshly without firing stale Dec 7 slot
        $reactivatedAt = Carbon::create(2026, 12, 20, 10, 0, 0, 'Asia/Jakarta'); // Sunday
        $reactivated = $this->service->toggleScheduleActive($deactivated, true, $this->financeActor->id, $reactivatedAt);
        $this->assertTrue($reactivated->is_active);
        $this->assertSame('2026-12-21 08:00:00', $reactivated->nextRunAtInScheduleTimezone()?->format('Y-m-d H:i:s'));
    }
}
