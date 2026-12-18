<?php

namespace App\Services\Notification;

use App\Jobs\Notification\SendInternalNotificationEmailJob;
use App\Models\Notification\NotificationDeliveryLog;
use App\Services\Notification\Exceptions\AmbiguousGraphDeliveryException;
use App\Services\Notification\Exceptions\DuplicateDeliveryRequestException;
use App\Services\SystemActivityLogger;
use App\Services\Travel\MicrosoftGraphMailService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

class InternalNotificationDispatcher
{
    public const ALLOWED_TRIGGERS = [
        NotificationDeliveryLog::TRIGGER_MANUAL,
        NotificationDeliveryLog::TRIGGER_SCHEDULED,
        NotificationDeliveryLog::TRIGGER_EVENT,
        NotificationDeliveryLog::TRIGGER_THRESHOLD,
    ];

    protected NotificationSettingService $notificationSettingService;
    protected MicrosoftGraphMailService $graphMailService;
    protected SystemActivityLogger $activityLogger;

    public function __construct(
        ?NotificationSettingService $notificationSettingService = null,
        ?MicrosoftGraphMailService $graphMailService = null,
        ?SystemActivityLogger $activityLogger = null
    ) {
        $this->notificationSettingService = $notificationSettingService ?? app(NotificationSettingService::class);
        $this->graphMailService = $graphMailService ?? app(MicrosoftGraphMailService::class);
        $this->activityLogger = $activityLogger ?? app(SystemActivityLogger::class);
    }

    /**
     * Dispatch an internal EIMS email notification through the centralized engine.
     *
     * Strictly isolated to the internal notification mailbox (eims-notification@rapidinfrastruktur.com)
     * and never touches vendor inquiry/quotation communication threads.
     *
     * @param  array{
     *     module: string,
     *     notification_type: string,
     *     channel?: string,
     *     trigger_type: string,
     *     triggered_by?: int|null,
     *     idempotency_key: string,
     *     dynamic_to?: iterable<int, mixed>,
     *     dynamic_cc?: iterable<int, mixed>,
     *     template_data?: array<string, scalar|null>,
     *     core_body_html?: string,
     *     greeting_html?: string,
     *     context_meta?: array<string, mixed>
     * }  $request
     *
     * @throws InvalidArgumentException
     * @throws DuplicateDeliveryRequestException
     */
    public function dispatch(array $request, bool $dispatchJob = true): NotificationDeliveryLog
    {
        $module = strtolower(trim((string) ($request['module'] ?? '')));
        $notificationType = strtolower(trim((string) ($request['notification_type'] ?? '')));
        $channel = strtolower(trim((string) ($request['channel'] ?? NotificationSettingService::CHANNEL_EMAIL)));
        $triggerType = strtolower(trim((string) ($request['trigger_type'] ?? '')));
        $triggeredBy = isset($request['triggered_by']) && $request['triggered_by'] !== null
            ? (int) $request['triggered_by']
            : null;
        $idempotencyKey = trim((string) ($request['idempotency_key'] ?? ''));

        if ($module === '' || $notificationType === '' || $channel === '') {
            throw new InvalidArgumentException('Parameter module, notification_type, dan channel wajib diisi.');
        }

        if (!in_array($triggerType, self::ALLOWED_TRIGGERS, true)) {
            throw new InvalidArgumentException("Tipe pemicu (trigger_type) '{$triggerType}' tidak valid.");
        }

        if ($idempotencyKey === '') {
            throw new InvalidArgumentException('Parameter idempotency_key wajib diisi untuk mencegah pengiriman duplikat.');
        }

        $registry = $this->notificationSettingService->registry();
        $definition = $registry->get($module, $notificationType, $channel);

        if ($definition === null) {
            throw new InvalidArgumentException("Tipe notifikasi '{$module}.{$notificationType}' ({$channel}) belum terdaftar pada NotificationTypeRegistry.");
        }

        if (!$registry->supportsTrigger($definition, $triggerType)) {
            throw new InvalidArgumentException("Tipe notifikasi '{$module}.{$notificationType}' tidak mendukung trigger '{$triggerType}'.");
        }

        $dynamicTo = $request['dynamic_to'] ?? [];
        $dynamicCc = $request['dynamic_cc'] ?? [];
        $templateData = is_array($request['template_data'] ?? null) ? $request['template_data'] : [];
        $coreBodyHtml = (string) ($request['core_body_html'] ?? '');
        $greetingHtml = isset($request['greeting_html']) && trim((string) $request['greeting_html']) !== ''
            ? (string) $request['greeting_html']
            : '<p>Kepada Yth. <strong>Penerima Terkait</strong>,</p>';
        $rawContextMeta = is_array($request['context_meta'] ?? null) ? $request['context_meta'] : [];
        $redactedContextMeta = !empty($rawContextMeta)
            ? $this->activityLogger->redactSensitiveData($rawContextMeta)
            : null;

        try {
            $log = DB::transaction(function () use (
                $module,
                $notificationType,
                $channel,
                $triggerType,
                $triggeredBy,
                $idempotencyKey,
                $definition,
                $dynamicTo,
                $dynamicCc,
                $templateData,
                $coreBodyHtml,
                $greetingHtml,
                $redactedContextMeta
            ): NotificationDeliveryLog {
                $existing = NotificationDeliveryLog::query()
                    ->where('delivery_request_key', $idempotencyKey)
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    throw new DuplicateDeliveryRequestException(
                        "Permintaan pengiriman duplikat ditolak karena kunci '{$idempotencyKey}' sudah tercatat pada log #{$existing->id}.",
                        $idempotencyKey,
                        (int) $existing->id
                    );
                }

                if ($definition['auto_sync'] ?? false) {
                    $this->notificationSettingService->registry()->ensureSettingForType(
                        $module,
                        $notificationType,
                        $channel,
                        $triggeredBy
                    );
                }

                $resolved = $this->notificationSettingService->resolveCombinedRecipients(
                    $module,
                    $notificationType,
                    $dynamicTo,
                    $dynamicCc,
                    $channel
                );

                $setting = $resolved['setting'];
                $rendered = $this->renderNotificationContent(
                    $definition,
                    is_array($setting?->template_config) ? $setting->template_config : null,
                    $templateData,
                    $greetingHtml,
                    $coreBodyHtml
                );

                // Strictly bind to the dedicated internal notification mailbox (never Mia's vendor mailbox)
                $senderEmailSnapshot = $this->graphMailService->getNotificationMailbox();
                $senderNameSnapshot = $this->graphMailService->getNotificationSenderName();

                if (!$resolved['is_deliverable']) {
                    $cancelledGraphStatus = !$resolved['setting_exists']
                        ? 'cancelled_setting_not_configured'
                        : (!$resolved['setting_active']
                            ? 'cancelled_setting_inactive'
                            : 'cancelled_no_active_to_recipients');

                    return NotificationDeliveryLog::create([
                        'notification_setting_id' => $setting?->id,
                        'module' => $module,
                        'notification_type' => $notificationType,
                        'channel' => $channel,
                        'trigger_type' => $triggerType,
                        'triggered_by' => $triggeredBy,
                        'subject' => $rendered['subject'],
                        'recipients_to_snapshot' => [],
                        'recipients_cc_snapshot' => $resolved['cc_snapshots'],
                        'attachment_meta' => [
                            'sender_email' => $senderEmailSnapshot,
                            'sender_name' => $senderNameSnapshot,
                        ],
                        'context_meta' => $redactedContextMeta,
                        'delivery_request_key' => $idempotencyKey,
                        'status' => NotificationDeliveryLog::STATUS_FAILED,
                        'graph_status' => $cancelledGraphStatus,
                        'attempts' => 0,
                        'error_message' => $resolved['failure_reason'] ?? 'Tidak ada penerima utama (TO) aktif.',
                        'failed_at' => now(),
                    ]);
                }

                return NotificationDeliveryLog::create([
                    'notification_setting_id' => $setting?->id,
                    'module' => $module,
                    'notification_type' => $notificationType,
                    'channel' => $channel,
                    'trigger_type' => $triggerType,
                    'triggered_by' => $triggeredBy,
                    'subject' => $rendered['subject'],
                    'recipients_to_snapshot' => $resolved['to_snapshots'],
                    'recipients_cc_snapshot' => $resolved['cc_snapshots'],
                    'attachment_meta' => [
                        'sender_email' => $senderEmailSnapshot,
                        'sender_name' => $senderNameSnapshot,
                        'rendered_html_body' => $rendered['html_body'],
                    ],
                    'context_meta' => $redactedContextMeta,
                    'delivery_request_key' => $idempotencyKey,
                    'status' => NotificationDeliveryLog::STATUS_QUEUED,
                    'attempts' => 0,
                ]);
            });
        } catch (UniqueConstraintViolationException $e) {
            $existing = $this->notificationSettingService->findDeliveryLogByKey($idempotencyKey);
            throw new DuplicateDeliveryRequestException(
                "Permintaan pengiriman duplikat ditolak karena kunci '{$idempotencyKey}' sudah terdaftar.",
                $idempotencyKey,
                $existing?->id
            );
        }

        if ($dispatchJob && $log->status === NotificationDeliveryLog::STATUS_QUEUED) {
            try {
                SendInternalNotificationEmailJob::dispatch($log->id)->afterCommit();
            } catch (Throwable $queueEx) {
                $sanitizedQueueError = VendorOutstandingReportDeliveryService::sanitizeErrorMessage($queueEx->getMessage());
                $freshLog = $log->fresh();

                if ($freshLog && $freshLog->status === NotificationDeliveryLog::STATUS_QUEUED) {
                    $freshLog->update([
                        'status' => NotificationDeliveryLog::STATUS_FAILED,
                        'graph_status' => 'queue_dispatch_failed',
                        'failed_at' => now(),
                        'error_message' => $sanitizedQueueError,
                    ]);
                }

                Log::error('Gagal mengirim job notifikasi internal ke antrean (queue)', [
                    'delivery_log_id' => $log->id,
                    'module' => $module,
                    'notification_type' => $notificationType,
                    'error' => $sanitizedQueueError,
                ]);
            }

            $log = $log->fresh() ?? $log;
        }

        return $log;
    }

    /**
     * Execute outbound Microsoft Graph delivery for a queued internal NotificationDeliveryLog.
     *
     * @throws Throwable
     */
    public function processDeliveryLog(int $deliveryLogId): ?NotificationDeliveryLog
    {
        /** @var NotificationDeliveryLog|null $log */
        $log = DB::transaction(function () use ($deliveryLogId): ?NotificationDeliveryLog {
            $locked = NotificationDeliveryLog::query()
                ->where('id', $deliveryLogId)
                ->lockForUpdate()
                ->first();

            if (!$locked) {
                return null;
            }

            if (in_array($locked->status, [
                NotificationDeliveryLog::STATUS_ACCEPTED_BY_GRAPH,
                NotificationDeliveryLog::STATUS_SKIPPED,
            ], true)) {
                return $locked;
            }

            if ($locked->graph_status === 'ambiguous_delivery_state') {
                throw new AmbiguousGraphDeliveryException(
                    $locked->error_message ?: 'Pengiriman sebelumnya berstatus ambigu dan memerlukan pemeriksaan manual.'
                );
            }

            $toSnapshot = $this->extractValidSnapshotRecipients($locked->recipients_to_snapshot ?? []);
            if (empty($toSnapshot)) {
                $locked->update([
                    'status' => NotificationDeliveryLog::STATUS_FAILED,
                    'graph_status' => 'cancelled_no_active_to_recipients',
                    'failed_at' => now(),
                    'error_message' => 'Pengiriman dibatalkan: Tidak ada penerima utama (TO) pada snapshot pengiriman.',
                ]);

                return $locked->refresh();
            }

            $locked->update([
                'status' => NotificationDeliveryLog::STATUS_PROCESSING,
                'attempts' => ((int) $locked->attempts) + 1,
            ]);

            return $locked->refresh();
        });

        if (!$log) {
            return null;
        }

        if (in_array($log->status, [
            NotificationDeliveryLog::STATUS_ACCEPTED_BY_GRAPH,
            NotificationDeliveryLog::STATUS_SKIPPED,
            NotificationDeliveryLog::STATUS_FAILED,
        ], true)) {
            return $log;
        }

        $metaConfig = is_array($log->attachment_meta) ? $log->attachment_meta : [];

        // Strictly use internal notification mailbox (never fallback to getHoMailbox)
        $senderEmail = isset($metaConfig['sender_email']) && trim((string) $metaConfig['sender_email']) !== ''
            ? trim((string) $metaConfig['sender_email'])
            : $this->graphMailService->getNotificationMailbox();
        $senderName = isset($metaConfig['sender_name']) && trim((string) $metaConfig['sender_name']) !== ''
            ? trim((string) $metaConfig['sender_name'])
            : $this->graphMailService->getNotificationSenderName();

        $htmlBody = isset($metaConfig['rendered_html_body']) && trim((string) $metaConfig['rendered_html_body']) !== ''
            ? (string) $metaConfig['rendered_html_body']
            : '<div style="font-family: Arial, Helvetica, sans-serif; font-size: 14px; color: #1f2937;"><p>' . e($log->subject) . '</p></div>';

        $toSnapshot = $this->extractValidSnapshotRecipients($log->recipients_to_snapshot ?? []);
        $ccSnapshot = $this->extractValidSnapshotRecipients($log->recipients_cc_snapshot ?? [], $toSnapshot);

        try {
            $graphResult = $this->graphMailService->sendNotificationEmailWithAttachment([
                'sender_email' => $senderEmail,
                'sender_name' => $senderName,
                'subject' => $log->subject,
                'html_body' => $htmlBody,
                'to_recipients' => $toSnapshot,
                'cc_recipients' => $ccSnapshot,
                'headers' => [
                    ['name' => 'X-EIMS-Module', 'value' => $log->module],
                    ['name' => 'X-EIMS-Notification-Type', 'value' => $log->notification_type],
                    ['name' => 'X-EIMS-Delivery-Log-Id', 'value' => (string) $log->id],
                ],
                'existing_draft_id' => $log->graph_message_id,
                'existing_internet_message_id' => $log->internet_message_id,
                'min_sent_at' => $log->created_at,
                'on_draft_created' => function (string $draftId, ?string $internetMessageId) use ($log, $metaConfig, $senderEmail, $senderName): void {
                    $log->update([
                        'graph_message_id' => $draftId,
                        'internet_message_id' => $internetMessageId ?: $log->internet_message_id,
                        'graph_status' => 'draft_created',
                        'attachment_meta' => array_merge($metaConfig, [
                            'sender_email' => $senderEmail,
                            'sender_name' => $senderName,
                        ]),
                    ]);
                },
            ]);

            $log->update([
                'status' => NotificationDeliveryLog::STATUS_ACCEPTED_BY_GRAPH,
                'graph_status' => $graphResult['graph_status'],
                'graph_message_id' => $graphResult['graph_message_id'],
                'internet_message_id' => $graphResult['internet_message_id'] ?: $log->internet_message_id,
                'attachment_meta' => array_merge($metaConfig, [
                    'sender_email' => $graphResult['sender_email'],
                    'sender_name' => $senderName,
                ]),
                'sent_at' => $graphResult['accepted_at'],
                'failed_at' => null,
                'error_message' => null,
            ]);

            return $log->refresh();
        } catch (AmbiguousGraphDeliveryException $ambiguousEx) {
            $sanitized = VendorOutstandingReportDeliveryService::sanitizeErrorMessage($ambiguousEx->getMessage());

            $log->update([
                'status' => NotificationDeliveryLog::STATUS_FAILED,
                'graph_status' => 'ambiguous_delivery_state',
                'failed_at' => now(),
                'error_message' => $sanitized,
            ]);

            Log::error('Ambiguous Microsoft Graph delivery state for internal notification; halting auto-retry', [
                'delivery_log_id' => $log->id,
                'delivery_request_key' => $log->delivery_request_key,
                'attempt' => $log->attempts,
                'error' => $sanitized,
            ]);

            throw $ambiguousEx;
        } catch (Throwable $graphException) {
            $sanitized = VendorOutstandingReportDeliveryService::sanitizeErrorMessage($graphException->getMessage());

            $log->update([
                'status' => NotificationDeliveryLog::STATUS_FAILED,
                'graph_status' => 'graph_send_failed',
                'failed_at' => now(),
                'error_message' => $sanitized,
            ]);

            Log::error('Failed to send internal notification via Microsoft Graph', [
                'delivery_log_id' => $log->id,
                'delivery_request_key' => $log->delivery_request_key,
                'attempt' => $log->attempts,
                'error' => $sanitized,
            ]);

            throw $graphException;
        }
    }

    /**
     * Render Subject and wrapped HTML Body safely using NotificationTemplateRenderer.
     *
     * @param  array<string, mixed>  $definition
     * @param  array<string, mixed>|null  $templateConfig
     * @param  array<string, scalar|null>  $templateData
     * @return array{subject: string, html_body: string}
     */
    protected function renderNotificationContent(
        array $definition,
        ?array $templateConfig,
        array $templateData,
        string $greetingHtml,
        string $coreBodyHtml
    ): array {
        $renderer = $this->notificationSettingService->templateRenderer();
        $allowedKeys = array_keys($definition['allowed_placeholders'] ?? []);
        $defaults = is_array($definition['default_template'] ?? null) ? $definition['default_template'] : [];

        $subjectTemplate = isset($templateConfig['subject']) && trim((string) $templateConfig['subject']) !== ''
            ? (string) $templateConfig['subject']
            : (string) ($defaults['subject'] ?? '');
        $introTemplate = isset($templateConfig['intro']) && trim((string) $templateConfig['intro']) !== ''
            ? (string) $templateConfig['intro']
            : (string) ($defaults['intro'] ?? '');
        $outroTemplate = isset($templateConfig['outro']) && trim((string) $templateConfig['outro']) !== ''
            ? (string) $templateConfig['outro']
            : (string) ($defaults['outro'] ?? '');

        $subject = $subjectTemplate !== ''
            ? $renderer->renderSubject($subjectTemplate, $templateData, $allowedKeys)
            : '';

        if ($subject === '') {
            $subject = '[EIMS] ' . trim((string) ($definition['name'] ?? 'Internal Notification'));
        }

        $introHtml = $introTemplate !== ''
            ? $renderer->renderBodySegment($introTemplate, $templateData, $allowedKeys)
            : '';
        $outroHtml = $outroTemplate !== ''
            ? $renderer->renderBodySegment($outroTemplate, $templateData, $allowedKeys)
            : '';

        $htmlParts = [
            '<div style="font-family: Arial, Helvetica, sans-serif; font-size: 14px; color: #1f2937; line-height: 1.6;">',
            $greetingHtml,
        ];

        if ($introHtml !== '') {
            $htmlParts[] = '<p>' . $introHtml . '</p>';
        }

        if (trim($coreBodyHtml) !== '') {
            $htmlParts[] = $coreBodyHtml;
        }

        if ($outroHtml !== '') {
            $htmlParts[] = '<p style="font-size: 13px; color: #4b5563;">' . $outroHtml . '</p>';
        }

        $htmlParts[] = '<hr style="border: none; border-top: 1px solid #e5e7eb; margin: 16px 0;">';
        $htmlParts[] = '<p style="font-size: 12px; color: #6b7280; margin: 0;">Email ini dikirim secara otomatis oleh sistem EIMS PT Rapid Infrastruktur Indonesia.</p>';
        $htmlParts[] = '</div>';

        return [
            'subject' => $subject,
            'html_body' => implode('', $htmlParts),
        ];
    }

    /**
     * @param  iterable<int, array<string, mixed>>  $snapshot
     * @param  array<int, array{name: string, email: string}>  $exclude
     * @return array<int, array{name: string, email: string}>
     */
    protected function extractValidSnapshotRecipients(iterable $snapshot, array $exclude = []): array
    {
        $excludedEmails = [];
        foreach ($exclude as $ex) {
            if (!empty($ex['email'])) {
                $excludedEmails[strtolower(trim((string) $ex['email']))] = true;
            }
        }

        $valid = [];
        $seen = [];

        foreach ($snapshot as $item) {
            if (!is_array($item)) {
                continue;
            }
            $email = strtolower(trim((string) ($item['email'] ?? '')));
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }
            if (isset($seen[$email]) || isset($excludedEmails[$email])) {
                continue;
            }
            $seen[$email] = true;
            $name = trim((string) ($item['name'] ?? '')) ?: $email;

            $valid[] = [
                'name' => $name,
                'email' => $email,
            ];
        }

        return $valid;
    }
}
