<?php

namespace App\Console\Commands\Travel;

use App\Jobs\Travel\SendVendorOutstandingReportEmailJob;
use App\Models\Notification\NotificationDeliveryLog;
use App\Models\Notification\NotificationSchedule;
use App\Services\Notification\Exceptions\DuplicateDeliveryRequestException;
use App\Services\Notification\NotificationScheduleCalculator;
use App\Services\Notification\NotificationSettingService;
use App\Services\Notification\VendorOutstandingReportDeliveryService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class DispatchScheduledVendorOutstandingReportsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'travel:dispatch-vendor-outstanding-reports';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Evaluate due Vendor Outstanding Report schedules and dispatch queued email deliveries';

    /**
     * Execute the console command.
     */
    public function handle(
        NotificationSettingService $settingService,
        VendorOutstandingReportDeliveryService $deliveryService
    ): int {
        $nowWib = Carbon::now(NotificationScheduleCalculator::DEFAULT_TIMEZONE);

        $dueSchedules = $settingService->getDueSchedules(
            $nowWib,
            NotificationSettingService::MODULE_TRAVEL
        )->filter(function (NotificationSchedule $schedule): bool {
            return $schedule->setting !== null
                && $schedule->setting->notification_type === NotificationSettingService::TYPE_OUTSTANDING_REPORT
                && $schedule->setting->channel === NotificationSettingService::CHANNEL_EMAIL;
        })->values();

        if ($dueSchedules->isEmpty()) {
            $this->info('No due Vendor Outstanding Report schedules found.');
            return Command::SUCCESS;
        }

        $processed = 0;
        $dispatched = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($dueSchedules as $candidateSchedule) {
            try {
                $dispatchedLogId = null;
                $logStatus = null;
                $wasLockedOut = false;
                $wasDuplicate = false;

                DB::transaction(function () use (
                    $candidateSchedule,
                    $nowWib,
                    $settingService,
                    $deliveryService,
                    &$dispatchedLogId,
                    &$logStatus,
                    &$wasLockedOut,
                    &$wasDuplicate
                ): void {
                    /** @var NotificationSchedule|null $lockedSchedule */
                    $lockedSchedule = NotificationSchedule::query()
                        ->where('id', $candidateSchedule->id)
                        ->with('setting')
                        ->lockForUpdate()
                        ->first();

                    $appTz = config('app.timezone', 'UTC');
                    $nowAppTz = $nowWib->copy()->setTimezone($appTz);

                    if (
                        !$lockedSchedule
                        || !$lockedSchedule->is_active
                        || !$lockedSchedule->setting
                        || !$lockedSchedule->setting->is_active
                        || $lockedSchedule->next_run_at === null
                        || $lockedSchedule->next_run_at->gt($nowAppTz)
                    ) {
                        $wasLockedOut = true;
                        return;
                    }

                    $scheduledFor = $lockedSchedule->nextRunAtInScheduleTimezone() ?? $nowWib;
                    $deliveryKey = $settingService->buildScheduledDeliveryKey(
                        NotificationSettingService::MODULE_TRAVEL,
                        NotificationSettingService::TYPE_OUTSTANDING_REPORT,
                        $scheduledFor,
                        NotificationSettingService::CHANNEL_EMAIL
                    );

                    try {
                        $log = $deliveryService->createDeliveryRequest(
                            triggerType: 'scheduled',
                            triggeredByUserId: null,
                            rawFilters: [],
                            sendWhenEmpty: (bool) $lockedSchedule->send_when_empty,
                            deliveryRequestKey: $deliveryKey,
                            scheduledFor: $scheduledFor,
                            clientRequestToken: null,
                            dispatchJob: false
                        );

                        $logStatus = $log->status;
                        if (
                            $log->status === NotificationDeliveryLog::STATUS_QUEUED
                            && (int) $log->unpaid_rfp_count === 0
                            && !$lockedSchedule->send_when_empty
                        ) {
                            $log->update([
                                'status' => NotificationDeliveryLog::STATUS_SKIPPED,
                                'graph_status' => 'skipped_no_unpaid_rfp',
                                'total_outstanding_amount' => 0.00,
                                'error_message' => 'Pengiriman dilewati: Tidak ada RFP berstatus UNPAID dan kebijakan send_when_empty tidak mengizinkan pengiriman laporan kosong.',
                            ]);
                            $logStatus = NotificationDeliveryLog::STATUS_SKIPPED;
                        } elseif ($log->status === NotificationDeliveryLog::STATUS_QUEUED) {
                            $dispatchedLogId = (int) $log->id;
                        }
                    } catch (DuplicateDeliveryRequestException $dup) {
                        $wasDuplicate = true;
                        Log::warning('Scheduled Vendor Outstanding Report skipped duplicate delivery request key', [
                            'schedule_id' => $lockedSchedule->id,
                            'delivery_request_key' => $dup->deliveryRequestKey,
                            'existing_delivery_log_id' => $dup->existingDeliveryLogId,
                        ]);
                    }

                    $settingService->advanceScheduleAfterRun($lockedSchedule, $nowWib);
                });

                if ($wasLockedOut) {
                    continue;
                }

                if ($dispatchedLogId !== null) {
                    SendVendorOutstandingReportEmailJob::dispatch($dispatchedLogId);
                    $dispatched++;
                } elseif ($wasDuplicate || $logStatus === NotificationDeliveryLog::STATUS_SKIPPED) {
                    $skipped++;
                } elseif ($logStatus === NotificationDeliveryLog::STATUS_FAILED) {
                    $failed++;
                }

                $processed++;
            } catch (Throwable $e) {
                $failed++;
                Log::error('Scheduled Vendor Outstanding Report execution failed for schedule', [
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
