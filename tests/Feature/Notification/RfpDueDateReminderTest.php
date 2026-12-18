<?php

namespace Tests\Feature\Notification;

use App\Jobs\Notification\SendInternalNotificationEmailJob;
use App\Models\Notification\NotificationDeliveryLog;
use App\Models\Notification\NotificationRecipient;
use App\Models\Notification\NotificationSchedule;
use App\Models\Notification\NotificationSetting;
use App\Models\Project;
use App\Models\Travel\TravelRfp;
use App\Models\Travel\Vendor;
use App\Models\User;
use App\Services\Notification\InternalNotificationDispatcher;
use App\Services\Notification\NotificationScheduleCalculator;
use App\Services\Notification\NotificationSettingService;
use App\Services\Notification\NotificationTypeRegistry;
use App\Services\Notification\RfpDueDateReminderService;
use App\Services\Travel\MicrosoftGraphMailService;
use App\Services\Travel\TravelFinanceDashboardService;
use App\Services\Travel\VendorOutstandingReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Mockery;
use Tests\TestCase;

class RfpDueDateReminderTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected User $financeUser;
    protected User $gaHoUser;
    protected Vendor $vendor;
    protected Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Queue::fake();

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $this->adminUser = User::create([
            'username' => 'admin.notif',
            'email' => 'admin.notif@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->adminUser->assignRole('System Administrator');

        $this->financeUser = User::create([
            'username' => 'finance.notif',
            'email' => 'finance.pic@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->financeUser->assignRole('Finance');

        $this->gaHoUser = User::create([
            'username' => 'gaho.notif',
            'email' => 'gaho.pic@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->gaHoUser->assignRole('GA HO');

        $this->project = Project::create([
            'name' => 'Proyek IKN Phase 6.5',
            'location' => 'Penajam Paser Utara',
            'cost_center' => 'CC-IKN-65',
        ]);

        $this->vendor = Vendor::create([
            'code' => 'VND-65',
            'name' => 'PT Travel Nusantara',
            'email' => 'vendor@nusantara.co.id',
            'is_active' => true,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function createActiveReminderSettingWithSchedule(
        Carbon $nextRunWib,
        bool $withRecipients = true,
        bool $sendWhenEmpty = false
    ): array {
        $registry = app(NotificationTypeRegistry::class);
        $setting = $registry->ensureSettingForType(
            NotificationSettingService::MODULE_FINANCE,
            NotificationTypeRegistry::TYPE_RFP_DUE_DATE_REMINDER,
            NotificationSettingService::CHANNEL_EMAIL,
            $this->adminUser->id
        );

        $setting->update(['is_active' => true, 'updated_by' => $this->adminUser->id]);

        if ($withRecipients) {
            NotificationRecipient::create([
                'notification_setting_id' => $setting->id,
                'recipient_type' => 'to',
                'email' => 'finance.pic@rapidinfrastruktur.com',
                'name' => 'Finance PIC',
                'is_active' => true,
            ]);

            NotificationRecipient::create([
                'notification_setting_id' => $setting->id,
                'recipient_type' => 'cc',
                'email' => 'gaho.pic@rapidinfrastruktur.com',
                'name' => 'GA HO PIC',
                'is_active' => true,
            ]);
        }

        $schedule = NotificationSchedule::create([
            'notification_setting_id' => $setting->id,
            'frequency_type' => NotificationScheduleCalculator::FREQ_DAILY,
            'time_of_day' => '08:00:00',
            'timezone' => NotificationScheduleCalculator::DEFAULT_TIMEZONE,
            'is_active' => true,
            'send_when_empty' => $sendWhenEmpty,
            'next_run_at' => $nextRunWib->copy()->setTimezone(config('app.timezone', 'UTC')),
            'created_by' => $this->adminUser->id,
            'updated_by' => $this->adminUser->id,
        ]);

        return [$setting, $schedule];
    }

    protected function makeRfp(string $number, string $status, ?string $dueDate, float $amount = 1000000.00, ?string $rfpDate = null): TravelRfp
    {
        return TravelRfp::create([
            'rfp_number' => $number,
            'rfp_date' => $rfpDate ?? '2026-11-20',
            'due_date' => $dueDate,
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-' . $number,
            'total_dpp' => $amount,
            'vat_rate' => 0,
            'vat_amount' => 0,
            'total_expenses' => $amount,
            'status' => $status,
            'paid_at' => $status === 'paid' ? now() : null,
            'paid_by' => $status === 'paid' ? $this->financeUser->id : null,
            'created_by' => $this->gaHoUser->id,
        ]);
    }

    public function test_registry_and_upcoming_config_are_registered_properly(): void
    {
        $registry = app(NotificationTypeRegistry::class);
        $def = $registry->get(
            NotificationSettingService::MODULE_FINANCE,
            NotificationTypeRegistry::TYPE_RFP_DUE_DATE_REMINDER,
            NotificationSettingService::CHANNEL_EMAIL
        );

        $this->assertNotNull($def);
        $this->assertTrue($def['auto_sync']);
        $this->assertFalse($def['default_active']);
        $this->assertTrue($def['supports_schedule']);
        $this->assertTrue($def['supports_template']);
        $this->assertEquals([
            NotificationScheduleCalculator::FREQ_DAILY,
            NotificationScheduleCalculator::FREQ_WEEKLY,
            NotificationScheduleCalculator::FREQ_MONTHLY,
        ], $def['allowed_frequencies']);

        $this->assertEquals(7, config('travel.rfp_due_date_reminder.upcoming_days'));
        $this->assertEquals('08:00', config('travel.rfp_due_date_reminder.default_time'));
        $this->assertEquals('Asia/Jakarta', config('travel.rfp_due_date_reminder.timezone'));
    }

    public function test_candidate_classification_amounts_timezone_and_excluded_statuses(): void
    {
        // Set waktu: 2026-12-03 23:30 UTC == 2026-12-04 06:30 Asia/Jakarta (WIB)
        Carbon::setTestNow(Carbon::create(2026, 12, 3, 23, 30, 0, 'UTC'));

        $this->makeRfp('RFP-OVERDUE-1', 'unpaid', '2026-12-02', 1500000);
        $this->makeRfp('RFP-TODAY-1', 'unpaid', '2026-12-04', 2500000);   // Hari ini dalam WIB!
        $this->makeRfp('RFP-UPCOMING-1', 'unpaid', '2026-12-05', 3000000); // H+1
        $this->makeRfp('RFP-UPCOMING-7', 'unpaid', '2026-12-11', 4000000); // H+7 (batas atas)
        $this->makeRfp('RFP-OUT-OF-RANGE', 'unpaid', '2026-12-12', 5000000); // H+8 (keluar)
        $this->makeRfp('RFP-PAID-1', 'paid', '2026-12-01', 6000000);
        $this->makeRfp('RFP-CANCELLED-1', 'cancelled', '2026-12-01', 7000000);
        $this->makeRfp('RFP-NULL-DUE', 'unpaid', null, 8000000);

        $service = app(RfpDueDateReminderService::class);
        $digest = $service->collectDigestData();

        $this->assertEquals('2026-12-04', $digest['reference_date_wib']);
        $this->assertEquals(1, $digest['overdue_count']);
        $this->assertEquals(1, $digest['due_today_count']);
        $this->assertEquals(2, $digest['upcoming_count']);
        $this->assertEquals(4, $digest['total_count']);

        $this->assertEquals(1500000.0, $digest['overdue_amount']);
        $this->assertEquals(2500000.0, $digest['due_today_amount']);
        $this->assertEquals(7000000.0, $digest['upcoming_amount']);
        $this->assertEquals(11000000.0, $digest['total_amount']);

        $html = $service->buildCoreBodyHtml($digest);
        $this->assertStringContainsString('RFP-OVERDUE-1', $html);
        $this->assertStringContainsString('RFP-TODAY-1', $html);
        $this->assertStringContainsString('RFP-UPCOMING-1', $html);
        $this->assertStringContainsString('RFP-UPCOMING-7', $html);
        $this->assertStringNotContainsString('RFP-OUT-OF-RANGE', $html);
        $this->assertStringNotContainsString('RFP-PAID-1', $html);
        $this->assertStringNotContainsString('RFP-CANCELLED-1', $html);
        $this->assertStringNotContainsString('RFP-NULL-DUE', $html);

        // Pastikan Outstanding & Aging tidak berubah
        $dash = app(TravelFinanceDashboardService::class)->getDashboardData(['period' => 'all'], $this->financeUser);
        // Unpaid RFPs = 1.5M + 2.5M + 3M + 4M + 5M + 8M = 24M
        $this->assertEquals(24000000.0, $dash['kpi']['current_outstanding']);

        $vor = app(VendorOutstandingReportService::class)->getSummary([]);
        $this->assertEquals(6, $vor['total_unpaid_rfp']);
        $this->assertEquals(24000000.0, $vor['total_outstanding_amount']);
    }

    public function test_empty_digest_skips_email_when_send_when_empty_is_false(): void
    {
        $nowWib = Carbon::create(2026, 12, 3, 8, 5, 0, 'Asia/Jakarta');
        Carbon::setTestNow($nowWib);

        // Hanya ada paid, cancelled, null due_date, dan H+10
        $this->makeRfp('RFP-PAID', 'paid', '2026-12-03', 1000000);
        $this->makeRfp('RFP-NULL', 'unpaid', null, 1000000);
        $this->makeRfp('RFP-FAR', 'unpaid', '2026-12-20', 1000000);

        $this->createActiveReminderSettingWithSchedule(
            Carbon::create(2026, 12, 3, 8, 0, 0, 'Asia/Jakarta'),
            withRecipients: true,
            sendWhenEmpty: false
        );

        $this->artisan('travel:dispatch-rfp-due-date-reminders')->assertExitCode(0);

        Queue::assertNotPushed(SendInternalNotificationEmailJob::class);

        $log = NotificationDeliveryLog::where('notification_type', NotificationTypeRegistry::TYPE_RFP_DUE_DATE_REMINDER)->first();
        $this->assertNotNull($log);
        $this->assertEquals(NotificationDeliveryLog::STATUS_SKIPPED, $log->status);
        $this->assertEquals('skipped_empty_digest', $log->graph_status);
    }

    public function test_scheduled_command_dispatches_digest_with_to_cc_idempotency_and_safe_retry(): void
    {
        $slotWib = Carbon::create(2026, 12, 3, 8, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($slotWib->copy()->addMinutes(2));

        $this->makeRfp('RFP-DIGEST-1', 'unpaid', '2026-12-03', 2000000);

        [, $schedule] = $this->createActiveReminderSettingWithSchedule($slotWib, withRecipients: true);

        // Run 1: dispatches queued job
        $this->artisan('travel:dispatch-rfp-due-date-reminders')->assertExitCode(0);

        Queue::assertPushed(SendInternalNotificationEmailJob::class, 1);

        $log = NotificationDeliveryLog::where('notification_type', NotificationTypeRegistry::TYPE_RFP_DUE_DATE_REMINDER)->firstOrFail();
        $expectedKey = 'sched:finance:rfp_due_date_reminder:email:daily:' . $slotWib->format('Y-m-d');

        $this->assertEquals($expectedKey, $log->delivery_request_key);
        $this->assertEquals(NotificationDeliveryLog::STATUS_QUEUED, $log->status);
        $this->assertEquals(['finance.pic@rapidinfrastruktur.com'], collect($log->recipients_to_snapshot)->pluck('email')->all());
        $this->assertEquals(['gaho.pic@rapidinfrastruktur.com'], collect($log->recipients_cc_snapshot)->pluck('email')->all());

        // Run 2 (duplicate schedule call / slot already advanced or forced same slot): zero duplicate job
        $schedule->update(['next_run_at' => $slotWib->copy()->setTimezone(config('app.timezone', 'UTC'))]);
        $this->artisan('travel:dispatch-rfp-due-date-reminders')->assertExitCode(0);

        Queue::assertPushed(SendInternalNotificationEmailJob::class, 1);

        // Retry safety test: processDeliveryLog sends once via Graph, second call is a no-op
        $mockGraph = Mockery::mock(MicrosoftGraphMailService::class);
        $mockGraph->shouldReceive('getNotificationMailbox')->andReturn('eims-notification@rapidinfrastruktur.com');
        $mockGraph->shouldReceive('getNotificationSenderName')->andReturn('EIMS Notification');
        $mockGraph->shouldReceive('sendNotificationEmailWithAttachment')
            ->once()
            ->andReturn([
                'sender_email' => 'eims-notification@rapidinfrastruktur.com',
                'graph_message_id' => 'msg-65-001',
                'internet_message_id' => '<msg-65-001@rapidinfrastruktur.com>',
                'graph_status' => 'sent',
                'accepted_at' => now(),
            ]);
        $this->app->instance(MicrosoftGraphMailService::class, $mockGraph);

        $dispatcher = app(InternalNotificationDispatcher::class);
        $processed1 = $dispatcher->processDeliveryLog($log->id);
        $this->assertEquals(NotificationDeliveryLog::STATUS_ACCEPTED_BY_GRAPH, $processed1->status);

        // Simulasikan retry pada job yang sama -> tidak boleh memanggil Graph lagi
        $processed2 = $dispatcher->processDeliveryLog($log->id);
        $this->assertEquals(NotificationDeliveryLog::STATUS_ACCEPTED_BY_GRAPH, $processed2->status);
    }

    public function test_admin_can_configure_daily_weekly_and_monthly_schedules_with_wib_next_run_and_short_month_clamping(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 4, 9, 0, 0, 'Asia/Jakarta')); // Jumat, 4 Des 2026 09:00 WIB

        [$setting] = $this->createActiveReminderSettingWithSchedule(
            Carbon::create(2026, 12, 4, 10, 0, 0, 'Asia/Jakarta'),
            withRecipients: true
        );

        // 1. Daily 10:00 WIB -> Next Run hari ini 10:00 WIB
        $this->actingAs($this->adminUser)
            ->put(route('admin.notification-settings.schedule.update', $setting), [
                'frequency_type' => NotificationScheduleCalculator::FREQ_DAILY,
                'time_of_day' => '10:00',
                'timezone' => 'Asia/Jakarta',
                'is_active' => '1',
            ])
            ->assertRedirect();

        $schedule = $setting->schedule()->firstOrFail();
        $this->assertEquals('daily', $schedule->frequency_type);
        $this->assertEquals('2026-12-04 10:00:00', $schedule->nextRunAtInScheduleTimezone()->format('Y-m-d H:i:s'));

        // 2. Weekly Senin 10:00 WIB -> Next Run Senin 7 Des 2026 10:00 WIB
        $this->actingAs($this->adminUser)
            ->put(route('admin.notification-settings.schedule.update', $setting), [
                'frequency_type' => NotificationScheduleCalculator::FREQ_WEEKLY,
                'day_of_week' => 1,
                'time_of_day' => '10:00',
                'timezone' => 'Asia/Jakarta',
                'is_active' => '1',
            ])
            ->assertRedirect();

        $schedule->refresh();
        $this->assertEquals('weekly', $schedule->frequency_type);
        $this->assertEquals(1, $schedule->day_of_week);
        $this->assertEquals('2026-12-07 10:00:00', $schedule->nextRunAtInScheduleTimezone()->format('Y-m-d H:i:s'));

        // 3. Monthly tanggal 1 pukul 10:00 WIB -> Next Run 1 Jan 2027 10:00 WIB
        $this->actingAs($this->adminUser)
            ->put(route('admin.notification-settings.schedule.update', $setting), [
                'frequency_type' => NotificationScheduleCalculator::FREQ_MONTHLY,
                'monthly_type' => NotificationScheduleCalculator::MONTHLY_DAY_OF_MONTH,
                'day_of_month' => 1,
                'time_of_day' => '10:00',
                'timezone' => 'Asia/Jakarta',
                'is_active' => '1',
            ])
            ->assertRedirect();

        $schedule->refresh();
        $this->assertEquals('monthly', $schedule->frequency_type);
        $this->assertEquals(1, $schedule->day_of_month);
        $this->assertEquals('2027-01-01 10:00:00', $schedule->nextRunAtInScheduleTimezone()->format('Y-m-d H:i:s'));

        // 4. Monthly boundary: tanggal 31 di bulan pendek (Februari 2026 = 28 hari, April 2026 = 30 hari)
        Carbon::setTestNow(Carbon::create(2026, 2, 1, 9, 0, 0, 'Asia/Jakarta'));
        $this->actingAs($this->adminUser)
            ->put(route('admin.notification-settings.schedule.update', $setting), [
                'frequency_type' => NotificationScheduleCalculator::FREQ_MONTHLY,
                'monthly_type' => NotificationScheduleCalculator::MONTHLY_DAY_OF_MONTH,
                'day_of_month' => 31,
                'time_of_day' => '10:00',
                'timezone' => 'Asia/Jakarta',
                'is_active' => '1',
            ])
            ->assertRedirect();

        $schedule->refresh();
        $this->assertEquals('2026-02-28 10:00:00', $schedule->nextRunAtInScheduleTimezone()->format('Y-m-d H:i:s'));

        Carbon::setTestNow(Carbon::create(2026, 4, 1, 9, 0, 0, 'Asia/Jakarta'));
        app(NotificationSettingService::class)->upsertSchedule($setting, [
            'frequency_type' => NotificationScheduleCalculator::FREQ_MONTHLY,
            'monthly_type' => NotificationScheduleCalculator::MONTHLY_DAY_OF_MONTH,
            'day_of_month' => 31,
            'time_of_day' => '10:00',
            'timezone' => 'Asia/Jakarta',
            'is_active' => true,
        ]);
        $schedule->refresh();
        $this->assertEquals('2026-04-30 10:00:00', $schedule->nextRunAtInScheduleTimezone()->format('Y-m-d H:i:s'));
    }

    public function test_weekly_grouping_monday_to_sunday_excludes_paid_cancelled_and_uses_weekly_idempotency(): void
    {
        // Senin, 7 Desember 2026 pukul 10:00 WIB (ISO Week 2026-50: 2026-12-07 s/d 2026-12-13)
        $slotWib = Carbon::create(2026, 12, 7, 10, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($slotWib);

        $this->makeRfp('RFP-WK-OVERDUE', 'unpaid', '2026-12-06', 1000000); // Minggu lalu -> Overdue
        $this->makeRfp('RFP-WK-MON', 'unpaid', '2026-12-07', 2000000);     // Senin ini -> Due This Week
        $this->makeRfp('RFP-WK-SUN', 'unpaid', '2026-12-13', 3000000);     // Minggu ini -> Due This Week
        $this->makeRfp('RFP-WK-NEXT', 'unpaid', '2026-12-14', 4000000);    // Senin depan -> keluar
        $this->makeRfp('RFP-WK-PAID', 'paid', '2026-12-08', 5000000);      // Paid -> keluar
        $this->makeRfp('RFP-WK-CANCEL', 'cancelled', '2026-12-08', 6000000); // Cancelled -> keluar

        [$setting, $schedule] = $this->createActiveReminderSettingWithSchedule($slotWib, withRecipients: true);
        $schedule->update([
            'frequency_type' => NotificationScheduleCalculator::FREQ_WEEKLY,
            'day_of_week' => 1,
            'time_of_day' => '10:00:00',
        ]);

        // Simulasikan scheduler everyMinute() dipanggil berulang kali di menit 10:00, 10:01, 10:02
        $this->artisan('travel:dispatch-rfp-due-date-reminders')->assertExitCode(0);
        Carbon::setTestNow($slotWib->copy()->addMinute());
        $this->artisan('travel:dispatch-rfp-due-date-reminders')->assertExitCode(0);
        Carbon::setTestNow($slotWib->copy()->addMinutes(2));
        $this->artisan('travel:dispatch-rfp-due-date-reminders')->assertExitCode(0);

        Queue::assertPushed(SendInternalNotificationEmailJob::class, 1);

        $log = NotificationDeliveryLog::where('notification_type', NotificationTypeRegistry::TYPE_RFP_DUE_DATE_REMINDER)->firstOrFail();
        $this->assertEquals('sched:finance:rfp_due_date_reminder:email:weekly:2026-50', $log->delivery_request_key);
        $this->assertStringContainsString('Weekly RFP Payment Reminder', $log->subject);
        $this->assertEquals(3, $log->unpaid_rfp_count);
        $this->assertEquals(6000000.0, (float) $log->total_outstanding_amount);
        $this->assertEquals(1, $log->context_meta['overdue_count']);
        $this->assertEquals(2, $log->context_meta['upcoming_count']);

        $service = app(RfpDueDateReminderService::class);
        $html = $service->buildCoreBodyHtml($service->collectDigestData($slotWib, null, NotificationScheduleCalculator::FREQ_WEEKLY));
        $this->assertStringContainsString('Due This Week', $html);
        $this->assertStringContainsString('RFP-WK-OVERDUE', $html);
        $this->assertStringContainsString('RFP-WK-MON', $html);
        $this->assertStringContainsString('RFP-WK-SUN', $html);
        $this->assertStringNotContainsString('RFP-WK-NEXT', $html);
        $this->assertStringNotContainsString('RFP-WK-PAID', $html);
        $this->assertStringNotContainsString('RFP-WK-CANCEL', $html);

        $schedule->refresh();
        $this->assertEquals('2026-12-14 10:00:00', $schedule->nextRunAtInScheduleTimezone()->format('Y-m-d H:i:s'));
    }

    public function test_monthly_grouping_first_to_end_of_month_empty_skip_and_monthly_idempotency(): void
    {
        // Tanggal 1 Desember 2026 pukul 10:00 WIB
        $slotWib = Carbon::create(2026, 12, 1, 10, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($slotWib);

        [$setting, $schedule] = $this->createActiveReminderSettingWithSchedule($slotWib, withRecipients: true, sendWhenEmpty: false);
        $schedule->update([
            'frequency_type' => NotificationScheduleCalculator::FREQ_MONTHLY,
            'monthly_type' => NotificationScheduleCalculator::MONTHLY_DAY_OF_MONTH,
            'day_of_month' => 1,
            'time_of_day' => '10:00:00',
        ]);

        // 1. Jika tidak ada RFP UNPAID dan send_when_empty=false -> skip email
        $this->artisan('travel:dispatch-rfp-due-date-reminders')->assertExitCode(0);
        Queue::assertNotPushed(SendInternalNotificationEmailJob::class);

        $skippedLog = NotificationDeliveryLog::where('notification_type', NotificationTypeRegistry::TYPE_RFP_DUE_DATE_REMINDER)->firstOrFail();
        $this->assertEquals(NotificationDeliveryLog::STATUS_SKIPPED, $skippedLog->status);

        // 2. Uji bulan baru (1 Jan 2027 10:00 WIB) dengan RFP Overdue, 1 Jan, 31 Jan, dan 1 Feb (keluar)
        $janSlotWib = Carbon::create(2027, 1, 1, 10, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($janSlotWib);

        $this->makeRfp('RFP-MO-OVERDUE', 'unpaid', '2026-12-30', 1200000);
        $this->makeRfp('RFP-MO-FIRST', 'unpaid', '2027-01-01', 2300000);
        $this->makeRfp('RFP-MO-LAST', 'unpaid', '2027-01-31', 3500000);
        $this->makeRfp('RFP-MO-NEXT', 'unpaid', '2027-02-01', 4500000);
        $this->makeRfp('RFP-MO-PAID', 'paid', '2027-01-15', 5500000);

        $this->artisan('travel:dispatch-rfp-due-date-reminders')->assertExitCode(0);
        Queue::assertPushed(SendInternalNotificationEmailJob::class, 1);

        $sentLog = NotificationDeliveryLog::where('delivery_request_key', 'sched:finance:rfp_due_date_reminder:email:monthly:2027-01')->firstOrFail();
        $this->assertEquals(NotificationDeliveryLog::STATUS_QUEUED, $sentLog->status);
        $this->assertStringContainsString('Monthly RFP Payment Reminder', $sentLog->subject);
        $this->assertEquals(3, $sentLog->unpaid_rfp_count);
        $this->assertEquals(7000000.0, (float) $sentLog->total_outstanding_amount);

        $service = app(RfpDueDateReminderService::class);
        $html = $service->buildCoreBodyHtml($service->collectDigestData($janSlotWib, null, NotificationScheduleCalculator::FREQ_MONTHLY));
        $this->assertStringContainsString('Due This Month', $html);
        $this->assertStringContainsString('RFP-MO-OVERDUE', $html);
        $this->assertStringContainsString('RFP-MO-FIRST', $html);
        $this->assertStringContainsString('RFP-MO-LAST', $html);
        $this->assertStringNotContainsString('RFP-MO-NEXT', $html);
        $this->assertStringNotContainsString('RFP-MO-PAID', $html);

        $schedule->refresh();
        $this->assertEquals('2027-02-01 10:00:00', $schedule->nextRunAtInScheduleTimezone()->format('Y-m-d H:i:s'));
    }

    public function test_concurrent_execution_and_mid_period_frequency_change_prevent_duplicate_emails(): void
    {
        // Senin 7 Des 2026 08:00 WIB: Daily berjalan dulu
        $dailySlotWib = Carbon::create(2026, 12, 7, 8, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($dailySlotWib);

        $this->makeRfp('RFP-CONC-1', 'unpaid', '2026-12-07', 2500000);

        [$setting, $schedule] = $this->createActiveReminderSettingWithSchedule($dailySlotWib, withRecipients: true);

        // Simulasikan concurrent execution dengan stale $candidateSchedule yang sama
        $service = app(RfpDueDateReminderService::class);
        $staleCandidate = $schedule->fresh();

        $res1 = $service->dispatchScheduledSlot($schedule, $dailySlotWib);
        $res2 = $service->dispatchScheduledSlot($staleCandidate, $dailySlotWib);

        $this->assertEquals('dispatched', $res1['status']);
        $this->assertEquals('locked_out', $res2['status']);
        Queue::assertPushed(SendInternalNotificationEmailJob::class, 1);

        // Pukul 09:00 WIB di hari Senin yang sama, admin ubah frekuensi dari Daily ke Weekly (Senin 10:00 WIB)
        Carbon::setTestNow(Carbon::create(2026, 12, 7, 9, 0, 0, 'Asia/Jakarta'));
        app(NotificationSettingService::class)->upsertSchedule($setting, [
            'frequency_type' => NotificationScheduleCalculator::FREQ_WEEKLY,
            'day_of_week' => 1,
            'time_of_day' => '10:00',
            'timezone' => 'Asia/Jakarta',
            'is_active' => true,
        ]);

        // Saat pukul 10:00 WIB tiba di minggu yang sama (2026-W50), tidak boleh kirim ganda!
        Carbon::setTestNow(Carbon::create(2026, 12, 7, 10, 0, 0, 'Asia/Jakarta'));
        $this->artisan('travel:dispatch-rfp-due-date-reminders')->assertExitCode(0);

        Queue::assertPushed(SendInternalNotificationEmailJob::class, 1);
    }
}
