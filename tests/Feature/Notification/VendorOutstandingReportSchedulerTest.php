<?php

namespace Tests\Feature\Notification;

use App\Jobs\Travel\SendVendorOutstandingReportEmailJob;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Notification\NotificationDeliveryLog;
use App\Models\Notification\NotificationSchedule;
use App\Models\Notification\NotificationSetting;
use App\Models\Position;
use App\Models\Travel\TravelBooking;
use App\Models\Travel\TravelBookingService;
use App\Models\Travel\TravelOrder;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\TravelRfp;
use App\Models\Travel\Vendor;
use App\Models\User;
use App\Services\Notification\NotificationSettingService;
use App\Services\Notification\VendorOutstandingReportDeliveryService;
use Illuminate\Console\Scheduling\Schedule as ConsoleSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class VendorOutstandingReportSchedulerTest extends TestCase
{
    use RefreshDatabase;

    protected NotificationSettingService $settingService;
    protected NotificationSetting $setting;
    protected User $financeUser;
    protected User $gaHoUser;
    protected Vendor $vendor;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Mail::fake();

        $this->settingService = app(NotificationSettingService::class);

        $division = Division::create(['name' => 'Finance', 'code' => 'FIN', 'is_active' => true]);
        $position = Position::create(['name' => 'Staff', 'code' => 'FIN-01', 'division_id' => $division->id, 'is_active' => true]);

        $finEmp = Employee::create([
            'nik' => 'FIN-SCH-001',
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
            'username' => 'finance.scheduler',
            'email' => 'dewi.finance@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);

        $this->gaHoUser = User::create([
            'username' => 'gaho.scheduler',
            'email' => 'gaho.scheduler@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);

        $this->vendor = Vendor::create([
            'code' => 'VND-SCH-01',
            'name' => 'PT Antavaya Corporate Travel',
            'email' => 'billing.vendor@antavaya.co.id',
            'contact_person' => 'Rudi Vendor',
            'is_active' => true,
        ]);

        $this->setting = $this->settingService->ensureTravelOutstandingReportSetting($this->financeUser->id);

        $this->settingService->addRecipient($this->setting, [
            'recipient_type' => 'to',
            'name' => 'Finance Manager',
            'email' => 'finance.manager@rapidinfrastruktur.com',
            'is_active' => true,
        ], $this->financeUser->id);

        $this->settingService->addRecipient($this->setting, [
            'recipient_type' => 'cc',
            'name' => 'Finance Director',
            'email' => 'finance.director@rapidinfrastruktur.com',
            'is_active' => true,
        ], $this->financeUser->id);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Mockery::close();
        parent::tearDown();
    }

    protected function seedUnpaidRfp(string $number = 'RFP-SCH-001', string $status = 'unpaid'): TravelRfp
    {
        return TravelRfp::create([
            'rfp_number' => $number,
            'rfp_date' => '2026-11-15',
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-' . $number,
            'total_dpp' => 10000000.00,
            'vat_rate' => 0.0110,
            'vat_amount' => 110000.00,
            'total_expenses' => 10110000.00,
            'status' => $status,
            'created_by' => $this->gaHoUser->id,
        ]);
    }

    public function test_scheduler_registration_exists_in_console_schedule(): void
    {
        $schedule = app(ConsoleSchedule::class);
        $events = collect($schedule->events());

        $event = $events->first(
            fn ($item) => str_contains((string) $item->command, 'travel:dispatch-vendor-outstanding-reports')
        );

        $this->assertNotNull($event);
        $this->assertSame('* * * * *', $event->expression);
        $this->assertTrue($event->withoutOverlapping);
        $this->assertTrue($event->runInBackground);
    }

    public function test_weekly_schedule_due_creates_single_delivery_request_dispatches_job_and_advances_next_run_at(): void
    {
        Queue::fake();
        $this->seedUnpaidRfp('RFP-WK-001');

        // Thursday 2026-11-26 15:00 WIB -> Weekly Monday 08:00 WIB => next_run_at = 2026-11-30 08:00:00 WIB
        $setupNow = Carbon::create(2026, 11, 26, 15, 0, 0, 'Asia/Jakarta');
        $schedule = $this->settingService->upsertSchedule($this->setting, [
            'frequency_type' => 'weekly',
            'day_of_week' => 1,
            'time_of_day' => '08:00',
            'timezone' => 'Asia/Jakarta',
            'is_active' => true,
            'send_when_empty' => false,
        ], $this->financeUser->id, $setupNow);

        // Travel to exact due instant in Asia/Jakarta
        Carbon::setTestNow(Carbon::create(2026, 11, 30, 8, 0, 0, 'Asia/Jakarta'));

        $this->artisan('travel:dispatch-vendor-outstanding-reports')
            ->assertExitCode(0);

        $this->assertDatabaseCount('notification_delivery_logs', 1);
        $log = NotificationDeliveryLog::firstOrFail();

        $this->assertSame('scheduled', $log->trigger_type);
        $this->assertSame(NotificationDeliveryLog::STATUS_QUEUED, $log->status);
        $this->assertSame(1, $log->unpaid_rfp_count);
        $this->assertSame('sched:travel:outstanding_report:email:20261130010000Z', $log->delivery_request_key);

        Queue::assertPushed(SendVendorOutstandingReportEmailJob::class, 1);
        Queue::assertPushed(
            SendVendorOutstandingReportEmailJob::class,
            fn (SendVendorOutstandingReportEmailJob $job) => $job->deliveryLogId === $log->id
        );

        $schedule->refresh();
        $this->assertSame('2026-11-30 08:00:00', $schedule->lastRunAtInScheduleTimezone()?->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-07 08:00:00', $schedule->nextRunAtInScheduleTimezone()?->format('Y-m-d H:i:s'));
    }

    public function test_weekly_schedule_not_due_is_not_processed(): void
    {
        Queue::fake();
        $this->seedUnpaidRfp('RFP-WK-NOTDUE');

        $setupNow = Carbon::create(2026, 11, 26, 15, 0, 0, 'Asia/Jakarta');
        $schedule = $this->settingService->upsertSchedule($this->setting, [
            'frequency_type' => 'weekly',
            'day_of_week' => 1,
            'time_of_day' => '08:00',
            'timezone' => 'Asia/Jakarta',
            'is_active' => true,
            'send_when_empty' => false,
        ], $this->financeUser->id, $setupNow);

        // 1 second before due (07:59:59 WIB)
        Carbon::setTestNow(Carbon::create(2026, 11, 30, 7, 59, 59, 'Asia/Jakarta'));

        $this->artisan('travel:dispatch-vendor-outstanding-reports')
            ->assertExitCode(0);

        $this->assertDatabaseCount('notification_delivery_logs', 0);
        Queue::assertNothingPushed();

        $schedule->refresh();
        $this->assertNull($schedule->last_run_at);
        $this->assertSame('2026-11-30 08:00:00', $schedule->nextRunAtInScheduleTimezone()?->format('Y-m-d H:i:s'));
    }

    public function test_biweekly_schedule_follows_14_day_anchor_and_advances_by_14_days(): void
    {
        Queue::fake();
        $this->seedUnpaidRfp('RFP-BW-001');

        // Anchor 2026-11-02 (Mon) -> cycles: Nov 2, Nov 16, Nov 30, Dec 14
        $setupNow = Carbon::create(2026, 11, 20, 10, 0, 0, 'Asia/Jakarta');
        $schedule = $this->settingService->upsertSchedule($this->setting, [
            'frequency_type' => 'biweekly',
            'anchor_date' => '2026-11-02',
            'time_of_day' => '08:30',
            'timezone' => 'Asia/Jakarta',
            'is_active' => true,
            'send_when_empty' => false,
        ], $this->financeUser->id, $setupNow);

        $this->assertSame('2026-11-30 08:30:00', $schedule->nextRunAtInScheduleTimezone()?->format('Y-m-d H:i:s'));

        // Off-week Monday 2026-11-23 08:30 WIB MUST NOT be due
        Carbon::setTestNow(Carbon::create(2026, 11, 23, 8, 30, 0, 'Asia/Jakarta'));
        $this->artisan('travel:dispatch-vendor-outstanding-reports')->assertExitCode(0);
        $this->assertDatabaseCount('notification_delivery_logs', 0);
        Queue::assertNothingPushed();

        // Anchor-aligned due Monday 2026-11-30 08:30 WIB MUST fire and advance +14 days to 2026-12-14 08:30:00 WIB
        Carbon::setTestNow(Carbon::create(2026, 11, 30, 8, 30, 0, 'Asia/Jakarta'));
        $this->artisan('travel:dispatch-vendor-outstanding-reports')->assertExitCode(0);

        $this->assertDatabaseCount('notification_delivery_logs', 1);
        Queue::assertPushed(SendVendorOutstandingReportEmailJob::class, 1);

        $schedule->refresh();
        $this->assertSame('2026-12-14 08:30:00', $schedule->nextRunAtInScheduleTimezone()?->format('Y-m-d H:i:s'));
    }

    public function test_monthly_day_of_month_schedule_due_and_advances_to_next_month(): void
    {
        Queue::fake();
        $this->seedUnpaidRfp('RFP-M-DOM-001');

        $setupNow = Carbon::create(2026, 11, 10, 9, 0, 0, 'Asia/Jakarta');
        $schedule = $this->settingService->upsertSchedule($this->setting, [
            'frequency_type' => 'monthly',
            'monthly_type' => 'day_of_month',
            'day_of_month' => 25,
            'time_of_day' => '09:00',
            'timezone' => 'Asia/Jakarta',
            'is_active' => true,
            'send_when_empty' => false,
        ], $this->financeUser->id, $setupNow);

        $this->assertSame('2026-11-25 09:00:00', $schedule->nextRunAtInScheduleTimezone()?->format('Y-m-d H:i:s'));

        Carbon::setTestNow(Carbon::create(2026, 11, 25, 9, 0, 0, 'Asia/Jakarta'));
        $this->artisan('travel:dispatch-vendor-outstanding-reports')->assertExitCode(0);

        $this->assertDatabaseCount('notification_delivery_logs', 1);
        Queue::assertPushed(SendVendorOutstandingReportEmailJob::class, 1);

        $schedule->refresh();
        $this->assertSame('2026-12-25 09:00:00', $schedule->nextRunAtInScheduleTimezone()?->format('Y-m-d H:i:s'));
    }

    public function test_monthly_ordinal_day_pattern_schedule_due_and_advances_to_next_month_ordinal(): void
    {
        Queue::fake();
        $this->seedUnpaidRfp('RFP-M-ORD-001');

        // Last Monday of November 2026 is 2026-11-30; last Monday of December 2026 is 2026-12-28
        $setupNow = Carbon::create(2026, 11, 10, 9, 0, 0, 'Asia/Jakarta');
        $schedule = $this->settingService->upsertSchedule($this->setting, [
            'frequency_type' => 'monthly',
            'monthly_type' => 'day_pattern',
            'monthly_week_ordinal' => 'last',
            'monthly_day_of_week' => 1,
            'time_of_day' => '10:00',
            'timezone' => 'Asia/Jakarta',
            'is_active' => true,
            'send_when_empty' => false,
        ], $this->financeUser->id, $setupNow);

        $this->assertSame('2026-11-30 10:00:00', $schedule->nextRunAtInScheduleTimezone()?->format('Y-m-d H:i:s'));

        Carbon::setTestNow(Carbon::create(2026, 11, 30, 10, 0, 0, 'Asia/Jakarta'));
        $this->artisan('travel:dispatch-vendor-outstanding-reports')->assertExitCode(0);

        $this->assertDatabaseCount('notification_delivery_logs', 1);
        Queue::assertPushed(SendVendorOutstandingReportEmailJob::class, 1);

        $schedule->refresh();
        $this->assertSame('2026-12-28 10:00:00', $schedule->nextRunAtInScheduleTimezone()?->format('Y-m-d H:i:s'));
    }

    public function test_inactive_schedule_and_inactive_setting_are_not_processed(): void
    {
        Queue::fake();
        $this->seedUnpaidRfp('RFP-INACTIVE-001');

        $setupNow = Carbon::create(2026, 11, 26, 15, 0, 0, 'Asia/Jakarta');
        $schedule = $this->settingService->upsertSchedule($this->setting, [
            'frequency_type' => 'weekly',
            'day_of_week' => 1,
            'time_of_day' => '08:00',
            'timezone' => 'Asia/Jakarta',
            'is_active' => true,
            'send_when_empty' => false,
        ], $this->financeUser->id, $setupNow);

        // 1. Deactivate schedule
        $this->settingService->toggleScheduleActive($schedule, false, $this->financeUser->id);

        Carbon::setTestNow(Carbon::create(2026, 11, 30, 8, 5, 0, 'Asia/Jakarta'));
        $this->artisan('travel:dispatch-vendor-outstanding-reports')->assertExitCode(0);
        $this->assertDatabaseCount('notification_delivery_logs', 0);
        Queue::assertNothingPushed();

        // 2. Reactivate schedule for Dec 7, then deactivate parent NotificationSetting
        $this->settingService->toggleScheduleActive(
            $schedule->refresh(),
            true,
            $this->financeUser->id,
            Carbon::create(2026, 12, 1, 9, 0, 0, 'Asia/Jakarta')
        );
        $this->setting->update(['is_active' => false]);

        Carbon::setTestNow(Carbon::create(2026, 12, 7, 8, 5, 0, 'Asia/Jakarta'));
        $this->artisan('travel:dispatch-vendor-outstanding-reports')->assertExitCode(0);
        $this->assertDatabaseCount('notification_delivery_logs', 0);
        Queue::assertNothingPushed();
    }

    public function test_repeated_command_execution_does_not_create_duplicate_delivery_request(): void
    {
        Queue::fake();
        $this->seedUnpaidRfp('RFP-IDEMP-001');

        $setupNow = Carbon::create(2026, 11, 26, 15, 0, 0, 'Asia/Jakarta');
        $this->settingService->upsertSchedule($this->setting, [
            'frequency_type' => 'weekly',
            'day_of_week' => 1,
            'time_of_day' => '08:00',
            'timezone' => 'Asia/Jakarta',
            'is_active' => true,
            'send_when_empty' => false,
        ], $this->financeUser->id, $setupNow);

        Carbon::setTestNow(Carbon::create(2026, 11, 30, 8, 0, 0, 'Asia/Jakarta'));

        $this->artisan('travel:dispatch-vendor-outstanding-reports')->assertExitCode(0);
        $this->artisan('travel:dispatch-vendor-outstanding-reports')->assertExitCode(0);
        $this->artisan('travel:dispatch-vendor-outstanding-reports')->assertExitCode(0);

        $this->assertDatabaseCount('notification_delivery_logs', 1);
        Queue::assertPushed(SendVendorOutstandingReportEmailJob::class, 1);
    }

    public function test_concurrent_processing_does_not_create_duplicate_when_slot_already_logged_or_advanced(): void
    {
        Queue::fake();
        $this->seedUnpaidRfp('RFP-CONC-001');

        $setupNow = Carbon::create(2026, 11, 26, 15, 0, 0, 'Asia/Jakarta');
        $schedule = $this->settingService->upsertSchedule($this->setting, [
            'frequency_type' => 'weekly',
            'day_of_week' => 1,
            'time_of_day' => '08:00',
            'timezone' => 'Asia/Jakarta',
            'is_active' => true,
            'send_when_empty' => false,
        ], $this->financeUser->id, $setupNow);

        // Simulate a concurrent worker that already created the delivery log for 2026-11-30 08:00 WIB
        $slotWib = Carbon::create(2026, 11, 30, 8, 0, 0, 'Asia/Jakarta');
        $existingKey = $this->settingService->buildScheduledDeliveryKey(
            NotificationSettingService::MODULE_TRAVEL,
            NotificationSettingService::TYPE_OUTSTANDING_REPORT,
            $slotWib,
            NotificationSettingService::CHANNEL_EMAIL
        );

        app(VendorOutstandingReportDeliveryService::class)->createDeliveryRequest(
            triggerType: 'scheduled',
            deliveryRequestKey: $existingKey,
            scheduledFor: $slotWib,
            dispatchJob: false
        );

        Carbon::setTestNow($slotWib);
        $this->artisan('travel:dispatch-vendor-outstanding-reports')->assertExitCode(0);

        // Must NOT create a second log or push a duplicate job; must safely advance next_run_at
        $this->assertDatabaseCount('notification_delivery_logs', 1);
        Queue::assertNothingPushed();

        $schedule->refresh();
        $this->assertSame('2026-12-07 08:00:00', $schedule->nextRunAtInScheduleTimezone()?->format('Y-m-d H:i:s'));
    }

    public function test_skips_delivery_when_no_unpaid_rfp_exists_and_send_when_empty_is_false(): void
    {
        Queue::fake();
        // Only PAID RFP exists -> 0 unpaid RFPs
        $this->seedUnpaidRfp('RFP-PAID-ONLY', 'paid');

        $setupNow = Carbon::create(2026, 11, 26, 15, 0, 0, 'Asia/Jakarta');
        $schedule = $this->settingService->upsertSchedule($this->setting, [
            'frequency_type' => 'weekly',
            'day_of_week' => 1,
            'time_of_day' => '08:00',
            'timezone' => 'Asia/Jakarta',
            'is_active' => true,
            'send_when_empty' => false,
        ], $this->financeUser->id, $setupNow);

        Carbon::setTestNow(Carbon::create(2026, 11, 30, 8, 0, 0, 'Asia/Jakarta'));
        $this->artisan('travel:dispatch-vendor-outstanding-reports')->assertExitCode(0);

        Queue::assertNothingPushed();
        $this->assertDatabaseCount('notification_delivery_logs', 1);

        $log = NotificationDeliveryLog::firstOrFail();
        $this->assertSame(NotificationDeliveryLog::STATUS_SKIPPED, $log->status);
        $this->assertSame('skipped_no_unpaid_rfp', $log->graph_status);
        $this->assertSame(0, $log->unpaid_rfp_count);

        $schedule->refresh();
        $this->assertSame('2026-12-07 08:00:00', $schedule->nextRunAtInScheduleTimezone()?->format('Y-m-d H:i:s'));
    }

    public function test_skips_delivery_when_travel_orders_exist_without_active_unpaid_rfp(): void
    {
        Queue::fake();

        // Create a TravelOrder whose RFP is cancelled (not unpaid) -> 0 unpaid RFPs per VendorOutstandingReportService
        $cancelledRfp = $this->seedUnpaidRfp('RFP-CANCELLED-001', 'cancelled');
        $travelRequest = TravelRequest::create([
            'request_number' => 'TR-SCH-001',
            'request_date' => '2026-11-18',
            'origin' => 'Jakarta',
            'destination' => 'Surabaya',
            'departure_date' => '2026-11-20',
            'return_date' => '2026-11-22',
            'status' => 'approved',
            'source_type' => 'ho',
            'created_by' => $this->gaHoUser->id,
        ]);
        $booking = TravelBooking::create([
            'booking_number' => 'TB-SCH-001',
            'travel_request_id' => $travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'status' => 'cancelled',
            'confirmed_by' => $this->gaHoUser->id,
            'total_cost' => 1500000,
        ]);
        $bookingService = TravelBookingService::create([
            'travel_booking_id' => $booking->id,
            'service_category' => 'flight',
            'service_type' => 'flight',
            'service_name' => 'CGK-SUB',
            'status' => 'cancelled',
            'actual_cost' => 1500000,
        ]);
        TravelOrder::create([
            'order_number' => 'TO-SCH-001',
            'travel_booking_service_id' => $bookingService->id,
            'travel_booking_id' => $booking->id,
            'travel_request_id' => $travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'travel_rfp_id' => $cancelledRfp->id,
            'service_category' => 'flight',
            'service_type' => 'flight',
            'service_name' => 'CGK-SUB',
            'amount' => 1500000,
            'status' => 'cancelled',
        ]);

        $setupNow = Carbon::create(2026, 11, 26, 15, 0, 0, 'Asia/Jakarta');
        $this->settingService->upsertSchedule($this->setting, [
            'frequency_type' => 'weekly',
            'day_of_week' => 1,
            'time_of_day' => '08:00',
            'timezone' => 'Asia/Jakarta',
            'is_active' => true,
            'send_when_empty' => false,
        ], $this->financeUser->id, $setupNow);

        Carbon::setTestNow(Carbon::create(2026, 11, 30, 8, 0, 0, 'Asia/Jakarta'));
        $this->artisan('travel:dispatch-vendor-outstanding-reports')->assertExitCode(0);

        Queue::assertNothingPushed();
        $log = NotificationDeliveryLog::firstOrFail();
        $this->assertSame(NotificationDeliveryLog::STATUS_SKIPPED, $log->status);
        $this->assertSame('skipped_no_unpaid_rfp', $log->graph_status);
    }

    public function test_failure_in_one_schedule_does_not_advance_its_next_run_at_and_does_not_halt_other_schedules(): void
    {
        Queue::fake();
        $this->seedUnpaidRfp('RFP-ISOLATION-001');

        $dueAt = Carbon::create(2026, 11, 30, 8, 0, 0, 'Asia/Jakarta');

        $schedule1 = $this->settingService->upsertSchedule($this->setting, [
            'frequency_type' => 'weekly',
            'day_of_week' => 1,
            'time_of_day' => '08:00',
            'timezone' => 'Asia/Jakarta',
            'is_active' => true,
            'send_when_empty' => false,
        ], $this->financeUser->id, Carbon::create(2026, 11, 26, 15, 0, 0, 'Asia/Jakarta'));

        // Simulate two due schedule entries returned in the loop:
        // First fails with an exception (must NOT advance next_run_at), second still executes and succeeds.
        $mockSettingService = Mockery::mock(NotificationSettingService::class, [])->makePartial();
        $mockSettingService->shouldReceive('getDueSchedules')
            ->once()
            ->andReturn(new \Illuminate\Database\Eloquent\Collection([$schedule1, $schedule1]));
        $this->app->instance(NotificationSettingService::class, $mockSettingService);

        $realDeliveryService = app(VendorOutstandingReportDeliveryService::class);
        $mockDelivery = Mockery::mock(VendorOutstandingReportDeliveryService::class, [])->makePartial();
        $callCount = 0;
        $mockDelivery->shouldReceive('createDeliveryRequest')
            ->twice()
            ->andReturnUsing(function (...$args) use (&$callCount, $realDeliveryService, $schedule1, $dueAt) {
                $callCount++;
                if ($callCount === 1) {
                    // Assert next_run_at has not been advanced before delivery creation
                    $this->assertSame(
                        $dueAt->format('Y-m-d H:i:s'),
                        $schedule1->fresh()->nextRunAtInScheduleTimezone()?->format('Y-m-d H:i:s')
                    );
                    throw new RuntimeException('Simulated DB/service failure on first schedule entry');
                }

                return $realDeliveryService->createDeliveryRequest(
                    triggerType: 'scheduled',
                    deliveryRequestKey: 'sched:travel:outstanding_report:email:20261130010000Z',
                    scheduledFor: $dueAt,
                    dispatchJob: false
                );
            });
        $this->app->instance(VendorOutstandingReportDeliveryService::class, $mockDelivery);

        Carbon::setTestNow(Carbon::create(2026, 11, 30, 8, 10, 0, 'Asia/Jakarta'));

        // Exit code 1 because first entry failed, yet second entry still executed cleanly
        $this->artisan('travel:dispatch-vendor-outstanding-reports')->assertExitCode(1);

        $schedule1->refresh();
        $this->assertSame('2026-12-07 08:00:00', $schedule1->nextRunAtInScheduleTimezone()?->format('Y-m-d H:i:s'));
        $this->assertDatabaseCount('notification_delivery_logs', 1);
        Queue::assertPushed(SendVendorOutstandingReportEmailJob::class, 1);
    }

    public function test_scheduled_delivery_end_to_end_with_fake_graph_records_accepted_by_graph_202_and_internal_mailbox(): void
    {
        $this->seedUnpaidRfp('RFP-E2E-001');

        Http::fake([
            'https://login.microsoftonline.com/*' => Http::response([
                'token_type' => 'Bearer',
                'expires_in' => 3600,
                'access_token' => 'fake-graph-token',
            ], 200),
            'https://graph.microsoft.com/v1.0/users/eims-notification@rapidinfrastruktur.com/messages' => Http::response([
                'id' => 'draft-sched-001',
                'internetMessageId' => '<sched-001@rapidinfrastruktur.com>',
            ], 201),
            'https://graph.microsoft.com/v1.0/users/eims-notification@rapidinfrastruktur.com/messages/draft-sched-001/send' => Http::response('', 202),
        ]);

        $setupNow = Carbon::create(2026, 11, 26, 15, 0, 0, 'Asia/Jakarta');
        $this->settingService->upsertSchedule($this->setting, [
            'frequency_type' => 'weekly',
            'day_of_week' => 1,
            'time_of_day' => '08:00',
            'timezone' => 'Asia/Jakarta',
            'is_active' => true,
            'send_when_empty' => false,
        ], $this->financeUser->id, $setupNow);

        Carbon::setTestNow(Carbon::create(2026, 11, 30, 8, 0, 0, 'Asia/Jakarta'));

        // Sync queue executes SendVendorOutstandingReportEmailJob immediately with Http::fake()
        $this->artisan('travel:dispatch-vendor-outstanding-reports')->assertExitCode(0);

        $log = NotificationDeliveryLog::firstOrFail();
        $this->assertSame(NotificationDeliveryLog::STATUS_ACCEPTED_BY_GRAPH, $log->status);
        $this->assertSame('accepted_by_graph_202', $log->graph_status);
        $this->assertSame('draft-sched-001', $log->graph_message_id);
        $this->assertSame('eims-notification@rapidinfrastruktur.com', $log->attachment_meta['sender_email'] ?? null);
        $this->assertNotNull($log->sent_at);
    }
}
