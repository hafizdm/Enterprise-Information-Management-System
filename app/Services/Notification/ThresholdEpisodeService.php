<?php

namespace App\Services\Notification;

use App\Jobs\Notification\SendInternalNotificationEmailJob;
use App\Models\Notification\NotificationDeliveryLog;
use App\Models\Notification\NotificationThresholdState;
use App\Models\Travel\Vendor;
use App\Services\Travel\VendorCreditLimitService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class ThresholdEpisodeService
{
    public const DEFAULT_WARNING_PERCENT = 80.0;
    public const DEFAULT_RECOVERY_PERCENT = 75.0;
    public const DEFAULT_THRESHOLD_KEY = 'credit_usage_warning';
    public const TYPE_CREDIT_LIMIT_WARNING = 'credit_limit_warning';

    protected NotificationSettingService $notificationSettingService;
    protected InternalNotificationDispatcher $dispatcher;
    protected VendorCreditLimitService $creditLimitService;

    public function __construct(
        ?NotificationSettingService $notificationSettingService = null,
        ?InternalNotificationDispatcher $dispatcher = null,
        ?VendorCreditLimitService $creditLimitService = null
    ) {
        $this->notificationSettingService = $notificationSettingService ?? app(NotificationSettingService::class);
        $this->dispatcher = $dispatcher ?? app(InternalNotificationDispatcher::class);
        $this->creditLimitService = $creditLimitService ?? app(VendorCreditLimitService::class);
    }

    /**
     * Evaluate a vendor's credit limit usage episode without modifying VendorCreditLimitService formulas.
     *
     * Hysteresis & Episode Anti-Spam Policy:
     * - Warning Breach:  usage_percentage >= warning_usage_percent (default 80%)
     * - Recovery:        usage_percentage <= recovery_usage_percent (default 75%)
     * - Hysteresis band: > recovery_usage_percent AND < warning_usage_percent preserves prior episode state.
     * - Exactly ONE notification is dispatched per breach episode.
     * - A new episode (N + 1) can start ONLY after a breached state has recovered (<= 75%) and breaches again (>= 80%).
     *
     * @param  array<string, mixed>|null  $creditSummary  Optional pre-computed summary from VendorCreditLimitService::getCreditSummary()
     * @param  iterable<int, mixed>  $dynamicTo
     * @param  iterable<int, mixed>  $dynamicCc
     * @return array{
     *     action: string,
     *     state: NotificationThresholdState|null,
     *     delivery_log: NotificationDeliveryLog|null,
     *     usage_percentage: float,
     *     warning_percent: float,
     *     recovery_percent: float
     * }
     */
    public function evaluateVendorCreditLimit(
        Vendor|int $vendor,
        ?array $creditSummary = null,
        ?int $triggeredBy = null,
        iterable $dynamicTo = [],
        iterable $dynamicCc = [],
        bool $dispatchJob = true,
        string $module = NotificationSettingService::MODULE_FINANCE,
        string $notificationType = self::TYPE_CREDIT_LIMIT_WARNING,
        string $channel = NotificationSettingService::CHANNEL_EMAIL
    ): array {
        $vendorModel = $vendor instanceof Vendor ? $vendor : Vendor::findOrFail($vendor);
        $summary = $creditSummary ?? $this->creditLimitService->getCreditSummary($vendorModel->id);

        $hasLimit = (bool) ($summary['has_limit'] ?? false);
        $usagePct = round((float) ($summary['usage_percentage'] ?? 0.0), 2);

        $setting = $this->notificationSettingService->getSetting($module, $notificationType, $channel);
        if (!$setting) {
            return [
                'action' => 'setting_not_configured',
                'state' => null,
                'delivery_log' => null,
                'usage_percentage' => $usagePct,
                'warning_percent' => self::DEFAULT_WARNING_PERCENT,
                'recovery_percent' => self::DEFAULT_RECOVERY_PERCENT,
            ];
        }

        $thresholdConfig = is_array($setting->threshold_config) ? $setting->threshold_config : [];
        $warningPct = isset($thresholdConfig['warning_usage_percent']) && is_numeric($thresholdConfig['warning_usage_percent'])
            ? round((float) $thresholdConfig['warning_usage_percent'], 2)
            : self::DEFAULT_WARNING_PERCENT;
        $recoveryPct = isset($thresholdConfig['recovery_usage_percent']) && is_numeric($thresholdConfig['recovery_usage_percent'])
            ? round((float) $thresholdConfig['recovery_usage_percent'], 2)
            : self::DEFAULT_RECOVERY_PERCENT;

        // Safety invariant if raw DB JSON ever had inverted values
        if ($recoveryPct >= $warningPct) {
            $recoveryPct = max(0.0, round($warningPct - 5.0, 2));
        }

        if (!$hasLimit) {
            return [
                'action' => 'ignored_no_credit_limit',
                'state' => null,
                'delivery_log' => null,
                'usage_percentage' => $usagePct,
                'warning_percent' => $warningPct,
                'recovery_percent' => $recoveryPct,
            ];
        }

        // Concurrency-safe state row initialization BEFORE locking inside transaction
        $this->ensureThresholdStateExists(
            $setting->id,
            'vendor',
            (int) $vendorModel->id,
            self::DEFAULT_THRESHOLD_KEY
        );

        $evaluatedWib = Carbon::now('Asia/Jakarta');

        $result = DB::transaction(function () use (
            $setting,
            $vendorModel,
            $summary,
            $usagePct,
            $warningPct,
            $recoveryPct,
            $triggeredBy,
            $dynamicTo,
            $dynamicCc,
            $module,
            $notificationType,
            $channel,
            $evaluatedWib
        ): array {
            /** @var NotificationThresholdState $state */
            $state = NotificationThresholdState::query()
                ->where('notification_setting_id', $setting->id)
                ->where('subject_type', 'vendor')
                ->where('subject_id', $vendorModel->id)
                ->where('threshold_key', self::DEFAULT_THRESHOLD_KEY)
                ->lockForUpdate()
                ->firstOrFail();

            // Case 1: Normal -> Breached (usage_percentage >= warning_percent)
            if (!$state->is_breached && $usagePct >= $warningPct) {
                $resolved = $this->notificationSettingService->resolveCombinedRecipients(
                    $module,
                    $notificationType,
                    $dynamicTo,
                    $dynamicCc,
                    $channel
                );

                // Do NOT advance episode or mark breached if setting is inactive or has no deliverable TO recipients,
                // ensuring the breach notification is never permanently lost while waiting for admin configuration.
                if (!$resolved['is_deliverable']) {
                    $state->update([
                        'last_evaluated_value' => $usagePct,
                    ]);

                    return [
                        'action' => 'blocked_not_deliverable',
                        'state' => $state->refresh(),
                        'delivery_log' => null,
                    ];
                }

                $nextEpisode = ((int) $state->episode_number) + 1;
                $idempotencyKey = $this->notificationSettingService->keyGenerator()->forThresholdEpisode(
                    $module,
                    $notificationType,
                    'vendor',
                    (int) $vendorModel->id,
                    self::DEFAULT_THRESHOLD_KEY,
                    $nextEpisode,
                    $channel
                );

                $templateData = $this->buildVendorCreditTemplateData(
                    $vendorModel,
                    $summary,
                    $usagePct,
                    $warningPct,
                    $nextEpisode,
                    $evaluatedWib
                );

                $coreBodyHtml = $this->buildVendorCreditSummaryTableHtml(
                    $vendorModel,
                    $summary,
                    $usagePct,
                    $warningPct,
                    $nextEpisode,
                    $evaluatedWib
                );

                $deliveryLog = $this->dispatcher->dispatch([
                    'module' => $module,
                    'notification_type' => $notificationType,
                    'channel' => $channel,
                    'trigger_type' => NotificationDeliveryLog::TRIGGER_THRESHOLD,
                    'triggered_by' => $triggeredBy,
                    'idempotency_key' => $idempotencyKey,
                    'dynamic_to' => $dynamicTo,
                    'dynamic_cc' => $dynamicCc,
                    'template_data' => $templateData,
                    'core_body_html' => $coreBodyHtml,
                    'greeting_html' => '<p>Kepada Yth. <strong>Tim Finance &amp; Travel Management</strong>,</p>',
                    'context_meta' => [
                        'subject_type' => 'vendor',
                        'subject_id' => (int) $vendorModel->id,
                        'vendor_name' => $vendorModel->name,
                        'threshold_key' => self::DEFAULT_THRESHOLD_KEY,
                        'episode_number' => $nextEpisode,
                        'usage_percentage' => $usagePct,
                        'warning_usage_percent' => $warningPct,
                        'recovery_usage_percent' => $recoveryPct,
                    ],
                ], false);

                $state->update([
                    'is_breached' => true,
                    'episode_number' => $nextEpisode,
                    'breached_at' => now(),
                    'last_evaluated_value' => $usagePct,
                    'last_delivery_log_id' => $deliveryLog->id,
                ]);

                return [
                    'action' => 'breached_dispatched',
                    'state' => $state->refresh(),
                    'delivery_log' => $deliveryLog,
                ];
            }

            // Case 2: Breached -> Recovered (usage_percentage <= recovery_percent)
            if ($state->is_breached && $usagePct <= $recoveryPct) {
                $state->update([
                    'is_breached' => false,
                    'recovered_at' => now(),
                    'last_evaluated_value' => $usagePct,
                ]);

                return [
                    'action' => 'recovered',
                    'state' => $state->refresh(),
                    'delivery_log' => null,
                ];
            }

            // Case 3: Hysteresis (> recovery_percent && < warning_percent) OR still breached (> recovery_percent) OR normal (< warning_percent)
            $state->update([
                'last_evaluated_value' => $usagePct,
            ]);

            return [
                'action' => $state->is_breached ? 'already_breached_suppressed' : 'normal',
                'state' => $state->refresh(),
                'delivery_log' => null,
            ];
        });

        /** @var NotificationDeliveryLog|null $log */
        $log = $result['delivery_log'];
        if ($dispatchJob && $log && $log->status === NotificationDeliveryLog::STATUS_QUEUED) {
            SendInternalNotificationEmailJob::dispatch($log->id)->afterCommit();
        }

        return [
            'action' => $result['action'],
            'state' => $result['state'],
            'delivery_log' => $log,
            'usage_percentage' => $usagePct,
            'warning_percent' => $warningPct,
            'recovery_percent' => $recoveryPct,
        ];
    }

    /**
     * Re-attempt outbound delivery for an active breached episode whose previous Graph send failed
     * (without incrementing episode_number or creating duplicate delivery logs).
     */
    public function retryFailedEpisodeDelivery(
        NotificationThresholdState|int $state,
        bool $dispatchAsync = false
    ): ?NotificationDeliveryLog {
        $stateModel = $state instanceof NotificationThresholdState
            ? $state
            : NotificationThresholdState::findOrFail($state);

        if (!$stateModel->last_delivery_log_id) {
            return null;
        }

        $log = NotificationDeliveryLog::find($stateModel->last_delivery_log_id);
        if (!$log) {
            return null;
        }

        if (in_array($log->status, [
            NotificationDeliveryLog::STATUS_ACCEPTED_BY_GRAPH,
            NotificationDeliveryLog::STATUS_SKIPPED,
        ], true)) {
            return $log;
        }

        if ($dispatchAsync) {
            SendInternalNotificationEmailJob::dispatch($log->id)->afterCommit();

            return $log;
        }

        return $this->dispatcher->processDeliveryLog($log->id);
    }

    protected function ensureThresholdStateExists(
        int $settingId,
        string $subjectType,
        int $subjectId,
        string $thresholdKey
    ): void {
        try {
            NotificationThresholdState::firstOrCreate(
                [
                    'notification_setting_id' => $settingId,
                    'subject_type' => $subjectType,
                    'subject_id' => $subjectId,
                    'threshold_key' => $thresholdKey,
                ],
                [
                    'is_breached' => false,
                    'episode_number' => 0,
                ]
            );
        } catch (UniqueConstraintViolationException) {
            // Concurrent process created the initial row simultaneously — safe to proceed to lockForUpdate()
        }
    }

    /**
     * @param  array<string, mixed>  $summary
     * @return array<string, string>
     */
    protected function buildVendorCreditTemplateData(
        Vendor $vendor,
        array $summary,
        float $usagePct,
        float $warningPct,
        int $episodeNumber,
        Carbon $evaluatedWib
    ): array {
        return [
            'vendor_name' => (string) $vendor->name,
            'vendor_code' => (string) ($vendor->code ?? '-'),
            'credit_limit' => 'Rp ' . number_format((float) ($summary['credit_limit'] ?? 0), 0, ',', '.'),
            'used_credit' => 'Rp ' . number_format((float) ($summary['used_credit'] ?? 0), 0, ',', '.'),
            'reserved_credit' => 'Rp ' . number_format((float) ($summary['reserved_credit'] ?? 0), 0, ',', '.'),
            'available_credit' => 'Rp ' . number_format((float) ($summary['available_credit'] ?? 0), 0, ',', '.'),
            'usage_percentage' => number_format($usagePct, 2, ',', '.'),
            'warning_threshold' => number_format($warningPct, 2, ',', '.'),
            'episode_number' => (string) $episodeNumber,
            'evaluated_at' => $evaluatedWib->format('d/m/Y H:i:s') . ' WIB',
        ];
    }

    /**
     * @param  array<string, mixed>  $summary
     */
    protected function buildVendorCreditSummaryTableHtml(
        Vendor $vendor,
        array $summary,
        float $usagePct,
        float $warningPct,
        int $episodeNumber,
        Carbon $evaluatedWib
    ): string {
        $creditLimit = 'Rp ' . number_format((float) ($summary['credit_limit'] ?? 0), 0, ',', '.');
        $usedCredit = 'Rp ' . number_format((float) ($summary['used_credit'] ?? 0), 0, ',', '.');
        $reservedCredit = 'Rp ' . number_format((float) ($summary['reserved_credit'] ?? 0), 0, ',', '.');
        $totalCommitted = 'Rp ' . number_format((float) (($summary['reserved_credit'] ?? 0) + ($summary['used_credit'] ?? 0)), 0, ',', '.');
        $availableCredit = 'Rp ' . number_format((float) ($summary['available_credit'] ?? 0), 0, ',', '.');
        $usageFormatted = number_format($usagePct, 2, ',', '.') . '%';
        $warningFormatted = number_format($warningPct, 2, ',', '.') . '%';
        $evaluatedAt = e($evaluatedWib->format('d/m/Y H:i:s') . ' WIB');

        return '<table style="border-collapse: collapse; width: 100%; max-width: 620px; margin: 16px 0; border: 1px solid #cbd5e1; font-size: 13px;">'
            . '<tr style="background-color: #991b1b; color: #ffffff;"><th colspan="2" style="padding: 8px 12px; text-align: left;">Ringkasan Peringatan Credit Limit Vendor (Episode #' . $episodeNumber . ')</th></tr>'
            . '<tr><td style="padding: 7px 12px; border-bottom: 1px solid #e2e8f0; width: 45%; color: #475569;">Nama Vendor</td><td style="padding: 7px 12px; border-bottom: 1px solid #e2e8f0;"><strong>' . e((string) $vendor->name) . '</strong></td></tr>'
            . '<tr><td style="padding: 7px 12px; border-bottom: 1px solid #e2e8f0; color: #475569;">Waktu Evaluasi</td><td style="padding: 7px 12px; border-bottom: 1px solid #e2e8f0;">' . $evaluatedAt . '</td></tr>'
            . '<tr><td style="padding: 7px 12px; border-bottom: 1px solid #e2e8f0; color: #475569;">Plafon Credit Limit</td><td style="padding: 7px 12px; border-bottom: 1px solid #e2e8f0;">' . $creditLimit . '</td></tr>'
            . '<tr><td style="padding: 7px 12px; border-bottom: 1px solid #e2e8f0; color: #475569;">Used Credit (RFP Unpaid)</td><td style="padding: 7px 12px; border-bottom: 1px solid #e2e8f0;">' . $usedCredit . '</td></tr>'
            . '<tr><td style="padding: 7px 12px; border-bottom: 1px solid #e2e8f0; color: #475569;">Reserved Credit (Booking Aktif)</td><td style="padding: 7px 12px; border-bottom: 1px solid #e2e8f0;">' . $reservedCredit . '</td></tr>'
            . '<tr><td style="padding: 7px 12px; border-bottom: 1px solid #e2e8f0; color: #475569;">Total Pemakaian Kredit</td><td style="padding: 7px 12px; border-bottom: 1px solid #e2e8f0;"><strong>' . $totalCommitted . '</strong></td></tr>'
            . '<tr><td style="padding: 7px 12px; border-bottom: 1px solid #e2e8f0; color: #475569;">Sisa Available Credit</td><td style="padding: 7px 12px; border-bottom: 1px solid #e2e8f0;">' . $availableCredit . '</td></tr>'
            . '<tr style="background-color: #fef2f2;"><td style="padding: 8px 12px; font-weight: bold; color: #991b1b;">Persentase Pemakaian Kredit</td><td style="padding: 8px 12px; font-weight: bold; color: #b91c1c;">' . $usageFormatted . ' (Batas Warning: ' . $warningFormatted . ')</td></tr>'
            . '</table>';
    }

    /**
     * Schedule non-blocking credit limit threshold evaluation strictly after the enclosing DB transaction commits.
     */
    public function evaluateVendorCreditLimitAfterCommit(int $vendorId, ?int $actorUserId = null): void
    {
        if ($vendorId <= 0) {
            return;
        }

        DB::afterCommit(function () use ($vendorId, $actorUserId): void {
            try {
                $this->evaluateVendorCreditLimit(
                    vendor: $vendorId,
                    triggeredBy: $actorUserId
                );
            } catch (Throwable $e) {
                Log::warning('Evaluasi threshold credit limit vendor gagal secara non-blocking', [
                    'vendor_id' => $vendorId,
                    'error' => VendorOutstandingReportDeliveryService::sanitizeErrorMessage($e->getMessage()),
                ]);
            }
        });
    }
}
