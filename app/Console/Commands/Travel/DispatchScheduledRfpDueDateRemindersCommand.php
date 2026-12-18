<?php

namespace App\Console\Commands\Travel;

use App\Models\Notification\NotificationSchedule;
use App\Services\Notification\NotificationScheduleCalculator;
use App\Services\Notification\NotificationSettingService;
use App\Services\Notification\NotificationTypeRegistry;
use App\Services\Notification\RfpDueDateReminderService;
use App\Services\Notification\VendorOutstandingReportDeliveryService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Throwable;

class DispatchScheduledRfpDueDateRemindersCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'travel:dispatch-rfp-due-date-reminders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Evaluate due RFP Due Date Reminder schedules and dispatch queued daily digest emails';

    /**
     * Execute the console command.
     */
    public function handle(
        NotificationSettingService $settingService,
        RfpDueDateReminderService $reminderService
    ): int {
        $nowWib = Carbon::now(NotificationScheduleCalculator::DEFAULT_TIMEZONE);

        $dueSchedules = $settingService->getDueSchedules(
            $nowWib,
            NotificationSettingService::MODULE_FINANCE
        )->filter(function (NotificationSchedule $schedule): bool {
            return $schedule->setting !== null
                && $schedule->setting->notification_type === NotificationTypeRegistry::TYPE_RFP_DUE_DATE_REMINDER
                && $schedule->setting->channel === NotificationSettingService::CHANNEL_EMAIL;
        })->values();

        if ($dueSchedules->isEmpty()) {
            $this->info('No due RFP Due Date Reminder schedules found.');
            return Command::SUCCESS;
        }

        $processed = 0;
        $dispatched = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($dueSchedules as $candidateSchedule) {
            try {
                $result = $reminderService->dispatchScheduledSlot($candidateSchedule, $nowWib);
                $status = $result['status'];

                if ($status === 'locked_out') {
                    continue;
                }

                if ($status === 'dispatched') {
                    $dispatched++;
                } elseif (in_array($status, ['skipped', 'duplicate'], true)) {
                    $skipped++;
                } else {
                    $failed++;
                }

                $processed++;
            } catch (Throwable $e) {
                $failed++;
                Log::error('Scheduled RFP Due Date Reminder execution failed for schedule', [
                    'schedule_id' => $candidateSchedule->id,
                    'error' => VendorOutstandingReportDeliveryService::sanitizeErrorMessage($e->getMessage()),
                ]);
                $this->error("Schedule #{$candidateSchedule->id} failed: {$e->getMessage()}");
            }
        }

        $this->info("Processed {$processed} schedule(s): {$dispatched} dispatched, {$skipped} skipped, {$failed} failed.");

        return $failed > 0 ? Command::FAILURE : Command::SUCCESS;
    }
}
