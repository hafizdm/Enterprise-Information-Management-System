<?php

namespace App\Jobs\Notification;

use App\Models\Notification\NotificationDeliveryLog;
use App\Services\Notification\Exceptions\AmbiguousGraphDeliveryException;
use App\Services\Notification\InternalNotificationDispatcher;
use App\Services\Notification\VendorOutstandingReportDeliveryService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class SendInternalNotificationEmailJob implements ShouldQueue, ShouldBeUnique, ShouldQueueAfterCommit
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Maximum number of attempts before marking the job as permanently failed.
     */
    public int $tries = 3;

    /**
     * Maximum number of seconds the job may run before timing out.
     */
    public int $timeout = 120;

    /**
     * Backoff intervals (in seconds) between retry attempts.
     *
     * @var array<int, int>
     */
    public array $backoff = [15, 60, 180];

    /**
     * Seconds during which duplicate queued jobs for the same delivery log ID are prevented.
     */
    public int $uniqueFor = 600;

    public function __construct(
        public int $deliveryLogId
    ) {}

    public function uniqueId(): string
    {
        return 'internal_notification_delivery_log_' . $this->deliveryLogId;
    }

    public function handle(?InternalNotificationDispatcher $dispatcher = null): void
    {
        $dispatcher ??= app(InternalNotificationDispatcher::class);

        try {
            $dispatcher->processDeliveryLog($this->deliveryLogId);
        } catch (AmbiguousGraphDeliveryException $e) {
            // Never auto-retry ambiguous Graph states to prevent duplicate outbound emails
            $this->fail($e);
        }
    }

    public function failed(Throwable $exception): void
    {
        $log = NotificationDeliveryLog::find($this->deliveryLogId);

        if (!$log) {
            return;
        }

        if (in_array($log->status, [
            NotificationDeliveryLog::STATUS_ACCEPTED_BY_GRAPH,
            NotificationDeliveryLog::STATUS_SKIPPED,
        ], true)) {
            return;
        }

        $log->update([
            'status' => NotificationDeliveryLog::STATUS_FAILED,
            'failed_at' => $log->failed_at ?? now(),
            'error_message' => VendorOutstandingReportDeliveryService::sanitizeErrorMessage($exception->getMessage()),
        ]);
    }
}
