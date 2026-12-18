<?php

namespace App\Services\Notification;

use App\Jobs\Travel\SendVendorOutstandingReportEmailJob;
use App\Models\Notification\NotificationDeliveryLog;
use App\Models\Travel\Vendor;
use App\Services\Notification\Exceptions\AmbiguousGraphDeliveryException;
use App\Services\Notification\Exceptions\DuplicateDeliveryRequestException;
use App\Services\Travel\MicrosoftGraphMailService;
use App\Services\Travel\VendorOutstandingReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class VendorOutstandingReportDeliveryService
{
    public const ALLOWED_TRIGGERS = ['manual', 'scheduled'];

    protected NotificationSettingService $notificationSettingService;
    protected VendorOutstandingReportService $reportService;
    protected MicrosoftGraphMailService $graphMailService;

    public function __construct(
        ?NotificationSettingService $notificationSettingService = null,
        ?VendorOutstandingReportService $reportService = null,
        ?MicrosoftGraphMailService $graphMailService = null
    ) {
        $this->notificationSettingService = $notificationSettingService ?? app(NotificationSettingService::class);
        $this->reportService = $reportService ?? app(VendorOutstandingReportService::class);
        $this->graphMailService = $graphMailService ?? app(MicrosoftGraphMailService::class);
    }

    /**
     * Record a Vendor Outstanding Report delivery request with an immutable recipient snapshot
     * and optionally enqueue SendVendorOutstandingReportEmailJob.
     *
     * Rules enforced:
     * - Duplicate delivery_request_key is strictly rejected (DuplicateDeliveryRequestException).
     * - TO & CC recipients are resolved from NotificationSettingService and frozen as JSON snapshots.
     * - Vendor emails are NEVER included.
     * - If no active TO recipients exist (or setting is inactive/unconfigured), delivery is cancelled,
     *   recorded with status='failed', and NO Queue Job is dispatched.
     *
     * @param  array<string, mixed>  $rawFilters
     * @throws DuplicateDeliveryRequestException
     */
    public function createDeliveryRequest(
        string $triggerType = 'manual',
        ?int $triggeredByUserId = null,
        array $rawFilters = [],
        ?bool $sendWhenEmpty = null,
        ?string $deliveryRequestKey = null,
        ?CarbonInterface $scheduledFor = null,
        ?string $clientRequestToken = null,
        bool $dispatchJob = true
    ): NotificationDeliveryLog {
        $normalizedTrigger = strtolower(trim($triggerType));
        if (!in_array($normalizedTrigger, self::ALLOWED_TRIGGERS, true)) {
            throw new InvalidArgumentException("Tipe pemicu pengiriman '{$triggerType}' tidak valid.");
        }

        $filters = $this->reportService->normalizeFilters($rawFilters);
        $reportTimestampWib = Carbon::now('Asia/Jakarta');
        $initialSummary = $this->reportService->getSummary($filters);
        $initialUnpaidCount = (int) ($initialSummary['total_unpaid_rfp'] ?? 0);
        $initialTotalOutstanding = round((float) ($initialSummary['total_outstanding_amount'] ?? 0.0), 2);

        $effectiveKey = $deliveryRequestKey !== null && trim($deliveryRequestKey) !== ''
            ? trim($deliveryRequestKey)
            : ($normalizedTrigger === 'scheduled'
                ? $this->notificationSettingService->buildScheduledDeliveryKey(
                    NotificationSettingService::MODULE_TRAVEL,
                    NotificationSettingService::TYPE_OUTSTANDING_REPORT,
                    $scheduledFor ?? $reportTimestampWib,
                    NotificationSettingService::CHANNEL_EMAIL
                )
                : $this->notificationSettingService->buildManualDeliveryKey(
                    NotificationSettingService::MODULE_TRAVEL,
                    NotificationSettingService::TYPE_OUTSTANDING_REPORT,
                    $triggeredByUserId,
                    $filters,
                    $clientRequestToken,
                    $reportTimestampWib,
                    NotificationSettingService::CHANNEL_EMAIL
                ));

        try {
            $log = DB::transaction(function () use (
                $normalizedTrigger,
                $triggeredByUserId,
                $filters,
                $sendWhenEmpty,
                $effectiveKey,
                $reportTimestampWib,
                $initialUnpaidCount,
                $initialTotalOutstanding
            ) {
                $existing = NotificationDeliveryLog::query()
                    ->where('delivery_request_key', $effectiveKey)
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    throw new DuplicateDeliveryRequestException(
                        "Permintaan pengiriman duplikat ditolak karena kunci '{$effectiveKey}' sudah tercatat pada log #{$existing->id}.",
                        $effectiveKey,
                        (int) $existing->id
                    );
                }

                $resolved = $this->notificationSettingService->resolveCombinedRecipients(
                    NotificationSettingService::MODULE_TRAVEL,
                    NotificationSettingService::TYPE_OUTSTANDING_REPORT,
                    [],
                    [],
                    NotificationSettingService::CHANNEL_EMAIL
                );

                $setting = $resolved['setting'];
                $effectiveSendWhenEmpty = $sendWhenEmpty !== null
                    ? $sendWhenEmpty
                    : ($normalizedTrigger === 'scheduled'
                        ? (bool) ($setting?->schedule?->send_when_empty ?? false)
                        : false);

                $templateConfigSnapshot = is_array($setting?->template_config) && !empty($setting->template_config)
                    ? $setting->template_config
                    : null;

                $initialPlaceholderContext = [];
                if ($templateConfigSnapshot !== null && trim((string) ($templateConfigSnapshot['subject'] ?? '')) !== '') {
                    $initialSummaryForSubject = $this->reportService->getSummary($filters);
                    $initialRecapForSubject = $this->reportService->getVendorRecap($filters);
                    $selectedVendorForSubject = !empty($filters['vendor_id']) ? Vendor::find($filters['vendor_id']) : null;
                    $initialMetaForSubject = $this->reportService->buildExportMeta($filters, $selectedVendorForSubject);
                    $initialMetaForSubject['exported_at'] = $reportTimestampWib->format('d/m/Y H:i:s') . ' WIB';

                    $initialPlaceholderContext = $this->buildPlaceholderContext(
                        $initialSummaryForSubject,
                        $initialRecapForSubject,
                        $initialMetaForSubject,
                        $normalizedTrigger,
                        $reportTimestampWib
                    );
                }

                $subject = $this->buildEmailSubject($reportTimestampWib, $templateConfigSnapshot, $initialPlaceholderContext);
                $senderEmailSnapshot = $this->graphMailService->getNotificationMailbox();
                $senderNameSnapshot = $this->graphMailService->getNotificationSenderName();

                $attachmentMetaBase = [
                    'filters' => $filters,
                    'send_when_empty' => $effectiveSendWhenEmpty,
                    'sender_email' => $senderEmailSnapshot,
                    'sender_name' => $senderNameSnapshot,
                ];
                if ($templateConfigSnapshot !== null) {
                    $attachmentMetaBase['template_config'] = $templateConfigSnapshot;
                }

                if (!$resolved['is_deliverable']) {
                    $cancelledGraphStatus = !$resolved['setting_exists']
                        ? 'cancelled_setting_not_configured'
                        : (!$resolved['setting_active']
                            ? 'cancelled_setting_inactive'
                            : 'cancelled_no_active_to_recipients');

                    return NotificationDeliveryLog::create([
                        'notification_setting_id' => $setting?->id,
                        'module' => NotificationSettingService::MODULE_TRAVEL,
                        'notification_type' => NotificationSettingService::TYPE_OUTSTANDING_REPORT,
                        'channel' => NotificationSettingService::CHANNEL_EMAIL,
                        'trigger_type' => $normalizedTrigger,
                        'triggered_by' => $triggeredByUserId,
                        'subject' => $subject,
                        'recipients_to_snapshot' => [],
                        'recipients_cc_snapshot' => $resolved['cc_snapshots'],
                        'unpaid_rfp_count' => $initialUnpaidCount,
                        'total_outstanding_amount' => $initialTotalOutstanding,
                        'attachment_meta' => $attachmentMetaBase,
                        'delivery_request_key' => $effectiveKey,
                        'status' => NotificationDeliveryLog::STATUS_FAILED,
                        'graph_status' => $cancelledGraphStatus,
                        'attempts' => 0,
                        'error_message' => $resolved['failure_reason'] ?? 'Tidak ada penerima utama (TO) aktif yang terkonfigurasi.',
                        'failed_at' => now(),
                    ]);
                }

                return NotificationDeliveryLog::create([
                    'notification_setting_id' => $setting?->id,
                    'module' => NotificationSettingService::MODULE_TRAVEL,
                    'notification_type' => NotificationSettingService::TYPE_OUTSTANDING_REPORT,
                    'channel' => NotificationSettingService::CHANNEL_EMAIL,
                    'trigger_type' => $normalizedTrigger,
                    'triggered_by' => $triggeredByUserId,
                    'subject' => $subject,
                    'recipients_to_snapshot' => $resolved['to_snapshots'],
                    'recipients_cc_snapshot' => $resolved['cc_snapshots'],
                    'unpaid_rfp_count' => $initialUnpaidCount,
                    'total_outstanding_amount' => $initialTotalOutstanding,
                    'attachment_meta' => $attachmentMetaBase,
                    'delivery_request_key' => $effectiveKey,
                    'status' => NotificationDeliveryLog::STATUS_QUEUED,
                    'attempts' => 0,
                ]);
            });
        } catch (UniqueConstraintViolationException $e) {
            $existing = $this->notificationSettingService->findDeliveryLogByKey($effectiveKey);
            throw new DuplicateDeliveryRequestException(
                "Permintaan pengiriman duplikat ditolak karena kunci '{$effectiveKey}' sudah terdaftar.",
                $effectiveKey,
                $existing?->id
            );
        }

        if ($dispatchJob && $log->status === NotificationDeliveryLog::STATUS_QUEUED) {
            SendVendorOutstandingReportEmailJob::dispatch($log->id)->afterCommit();
        }

        return $log;
    }

    /**
     * Execute the delivery pipeline for an existing NotificationDeliveryLog record.
     *
     * Strictly uses the frozen recipients_to_snapshot and recipients_cc_snapshot stored on the log
     * so subsequent changes to Notification Setting recipients never mutate in-flight deliveries.
     *
     * @throws Throwable
     */
    public function processDeliveryLog(int $deliveryLogId): ?NotificationDeliveryLog
    {
        /** @var NotificationDeliveryLog|null $log */
        $log = DB::transaction(function () use ($deliveryLogId) {
            $locked = NotificationDeliveryLog::query()
                ->where('id', $deliveryLogId)
                ->lockForUpdate()
                ->first();

            if (!$locked) {
                return null;
            }

            // Terminal states: never re-send already accepted or skipped deliveries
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
                    'error_message' => 'Pengiriman dibatalkan: Tidak ada penerima utama (TO) aktif pada snapshot pengiriman.',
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
        $rawFilters = is_array($metaConfig['filters'] ?? null) ? $metaConfig['filters'] : [];
        $sendWhenEmpty = array_key_exists('send_when_empty', $metaConfig)
            ? (bool) $metaConfig['send_when_empty']
            : (bool) ($log->setting?->schedule?->send_when_empty ?? false);

        $filters = $this->reportService->normalizeFilters($rawFilters);
        $summary = $this->reportService->getSummary($filters);
        $unpaidCount = (int) ($summary['total_unpaid_rfp'] ?? 0);
        $totalOutstanding = round((float) ($summary['total_outstanding_amount'] ?? 0.0), 2);

        // Policy #8: Skip cleanly if there are 0 unpaid RFPs and send_when_empty is false
        if ($unpaidCount === 0 && !$sendWhenEmpty) {
            $log->update([
                'status' => NotificationDeliveryLog::STATUS_SKIPPED,
                'graph_status' => 'skipped_no_unpaid_rfp',
                'unpaid_rfp_count' => 0,
                'total_outstanding_amount' => 0.00,
                'error_message' => 'Pengiriman dilewati: Tidak ada RFP berstatus UNPAID dan kebijakan send_when_empty tidak mengizinkan pengiriman laporan kosong.',
            ]);

            return $log->refresh();
        }

        // Generate PDF attachment (strictly before calling Microsoft Graph so an empty email is never sent)
        try {
            $pdfPackage = $this->generateReportPdf($filters);
        } catch (Throwable $pdfException) {
            $sanitized = self::sanitizeErrorMessage($pdfException->getMessage());

            $log->update([
                'status' => NotificationDeliveryLog::STATUS_FAILED,
                'graph_status' => 'pdf_generation_failed',
                'unpaid_rfp_count' => $unpaidCount,
                'total_outstanding_amount' => $totalOutstanding,
                'failed_at' => now(),
                'error_message' => Str::limit("Gagal menghasilkan PDF Outstanding Report: {$sanitized}", 450, '...'),
            ]);

            Log::error('Vendor Outstanding Report PDF generation failed', [
                'delivery_log_id' => $log->id,
                'delivery_request_key' => $log->delivery_request_key,
                'attempt' => $log->attempts,
                'error' => $sanitized,
            ]);

            throw $pdfException;
        }

        $toSnapshot = $this->extractValidSnapshotRecipients($log->recipients_to_snapshot ?? []);
        $ccSnapshot = $this->extractValidSnapshotRecipients($log->recipients_cc_snapshot ?? [], $toSnapshot);

        $templateConfigSnapshot = is_array($metaConfig['template_config'] ?? null)
            ? $metaConfig['template_config']
            : null;

        $effectiveSubject = $log->subject;
        if ($templateConfigSnapshot !== null && trim((string) ($templateConfigSnapshot['subject'] ?? '')) !== '') {
            $livePlaceholderContext = $this->buildPlaceholderContext(
                $pdfPackage['summary'],
                $pdfPackage['vendor_recap'],
                $pdfPackage['meta'],
                $log->trigger_type,
                $log->created_at
            );
            $effectiveSubject = $this->buildEmailSubject($log->created_at, $templateConfigSnapshot, $livePlaceholderContext);
            if ($effectiveSubject !== $log->subject) {
                $log->update(['subject' => $effectiveSubject]);
            }
        }

        $htmlBody = $this->buildEmailHtmlBody(
            $pdfPackage['summary'],
            $pdfPackage['vendor_recap'],
            $pdfPackage['meta'],
            $log->trigger_type,
            $templateConfigSnapshot
        );

        $hasSenderSnapshot = isset($metaConfig['sender_email']) && trim((string) $metaConfig['sender_email']) !== '';
        if ($hasSenderSnapshot) {
            $senderEmail = trim((string) $metaConfig['sender_email']);
            $senderName = isset($metaConfig['sender_name']) && trim((string) $metaConfig['sender_name']) !== ''
                ? trim((string) $metaConfig['sender_name'])
                : $this->graphMailService->getNotificationSenderName();
        } elseif (trim((string) ($log->graph_message_id ?? '')) !== '') {
            // Legacy pre-migration queued draft compatibility: draft was created in Mia's mailbox before sender snapshot existed
            $senderEmail = $this->graphMailService->getHoMailbox();
            $senderName = $this->graphMailService->getHoSenderName();
        } else {
            $senderEmail = $this->graphMailService->getNotificationMailbox();
            $senderName = $this->graphMailService->getNotificationSenderName();
        }

        try {
            $graphResult = $this->graphMailService->sendNotificationEmailWithAttachment([
                'sender_email' => $senderEmail,
                'sender_name' => $senderName,
                'subject' => $effectiveSubject,
                'html_body' => $htmlBody,
                'to_recipients' => $toSnapshot,
                'cc_recipients' => $ccSnapshot,
                'attachment' => [
                    'name' => $pdfPackage['filename'],
                    'content_type' => 'application/pdf',
                    'content_bytes' => $pdfPackage['binary'],
                ],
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

            $updatedAttachmentMeta = array_merge($metaConfig, [
                'sender_email' => $graphResult['sender_email'],
                'sender_name' => $senderName,
                'filename' => $pdfPackage['filename'],
                'mime_type' => 'application/pdf',
                'size_bytes' => $pdfPackage['size_bytes'],
                'sha256' => $pdfPackage['sha256'],
            ]);

            // IMPORTANT: HTTP 202 means accepted_by_graph, NEVER confirmed inbox delivery
            $log->update([
                'status' => NotificationDeliveryLog::STATUS_ACCEPTED_BY_GRAPH,
                'graph_status' => $graphResult['graph_status'],
                'graph_message_id' => $graphResult['graph_message_id'],
                'internet_message_id' => $graphResult['internet_message_id'] ?: $log->internet_message_id,
                'attachment_meta' => $updatedAttachmentMeta,
                'unpaid_rfp_count' => $pdfPackage['unpaid_rfp_count'],
                'total_outstanding_amount' => $pdfPackage['total_outstanding_amount'],
                'sent_at' => $graphResult['accepted_at'],
                'failed_at' => null,
                'error_message' => null,
            ]);

            return $log->refresh();
        } catch (AmbiguousGraphDeliveryException $ambiguousEx) {
            $sanitized = self::sanitizeErrorMessage($ambiguousEx->getMessage());

            $log->update([
                'status' => NotificationDeliveryLog::STATUS_FAILED,
                'graph_status' => 'ambiguous_delivery_state',
                'unpaid_rfp_count' => $pdfPackage['unpaid_rfp_count'],
                'total_outstanding_amount' => $pdfPackage['total_outstanding_amount'],
                'failed_at' => now(),
                'error_message' => $sanitized,
            ]);

            Log::error('Ambiguous Microsoft Graph delivery state for Vendor Outstanding Report; halting auto-retry', [
                'delivery_log_id' => $log->id,
                'delivery_request_key' => $log->delivery_request_key,
                'attempt' => $log->attempts,
                'error' => $sanitized,
            ]);

            throw $ambiguousEx;
        } catch (Throwable $graphException) {
            $sanitized = self::sanitizeErrorMessage($graphException->getMessage());

            $log->update([
                'status' => NotificationDeliveryLog::STATUS_FAILED,
                'graph_status' => 'graph_send_failed',
                'unpaid_rfp_count' => $pdfPackage['unpaid_rfp_count'],
                'total_outstanding_amount' => $pdfPackage['total_outstanding_amount'],
                'failed_at' => now(),
                'error_message' => $sanitized,
            ]);

            Log::error('Failed to send Vendor Outstanding Report via Microsoft Graph', [
                'delivery_log_id' => $log->id,
                'delivery_request_key' => $log->delivery_request_key,
                'attempt' => $log->attempts,
                'error' => $sanitized,
            ]);

            throw $graphException;
        }
    }

    /**
     * Generate the Vendor Outstanding Report PDF in-memory reusing the existing
     * VendorOutstandingReportService and vendor_outstandings_pdf Blade template.
     *
     * @param  array<string, mixed>  $rawFilters
     * @return array{
     *     binary: string,
     *     filename: string,
     *     size_bytes: int,
     *     sha256: string,
     *     summary: array<string, mixed>,
     *     vendor_recap: Collection<int, array<string, mixed>>,
     *     unpaid_rfp_count: int,
     *     total_outstanding_amount: float,
     *     meta: array<string, mixed>
     * }
     */
    public function generateReportPdf(array $rawFilters = []): array
    {
        $filters = $this->reportService->normalizeFilters($rawFilters);

        $rfps = $this->reportService
            ->buildReportQuery($filters)
            ->with(['vendor', 'creator.employee'])
            ->get();

        $rfps->transform(function ($rfp) {
            $rfp->age_days = $this->reportService->calculateAgeDays($rfp->rfp_date);
            $rfp->aging_bucket = $this->reportService->determineAgingBucket($rfp->age_days);
            $rfp->aging_bucket_label = $this->reportService->getAgingBucketLabel($rfp->aging_bucket);

            return $rfp;
        });

        $summary = $this->reportService->getSummary($filters);
        $vendorRecap = $this->reportService->getVendorRecap($filters);
        $selectedVendor = !empty($filters['vendor_id']) ? Vendor::find($filters['vendor_id']) : null;
        $meta = $this->reportService->buildExportMeta($filters, $selectedVendor);

        $nowWib = Carbon::now('Asia/Jakarta');
        $meta['exported_at'] = $nowWib->format('d/m/Y H:i:s') . ' WIB';

        $pdf = Pdf::loadView('travel.finance.reports.vendor_outstandings_pdf', compact(
            'rfps',
            'summary',
            'vendorRecap',
            'filters',
            'meta'
        ))->setPaper('a4', 'landscape');

        $binary = (string) $pdf->output();

        if ($binary === '' || !str_starts_with($binary, '%PDF-')) {
            throw new RuntimeException('Output DomPDF kosong atau bukan dokumen PDF yang valid.');
        }

        return [
            'binary' => $binary,
            'filename' => 'vendor-outstanding-report-' . $nowWib->format('Ymd-His') . '.pdf',
            'size_bytes' => strlen($binary),
            'sha256' => hash('sha256', $binary),
            'summary' => $summary,
            'vendor_recap' => $vendorRecap,
            'unpaid_rfp_count' => (int) ($summary['total_unpaid_rfp'] ?? 0),
            'total_outstanding_amount' => round((float) ($summary['total_outstanding_amount'] ?? 0.0), 2),
            'meta' => $meta,
        ];
    }

    /**
     * Build standard outbound email subject in Asia/Jakarta time, or render configured template subject safely.
     *
     * @param  array<string, mixed>|null  $templateConfig
     * @param  array<string, scalar|null>  $placeholderContext
     */
    public function buildEmailSubject(
        ?CarbonInterface $asOf = null,
        ?array $templateConfig = null,
        array $placeholderContext = []
    ): string {
        $dateWib = ($asOf ? Carbon::instance($asOf) : Carbon::now('Asia/Jakarta'))
            ->copy()
            ->setTimezone('Asia/Jakarta')
            ->format('d/m/Y');

        $defaultSubject = "[EIMS] Vendor Outstanding Report — PT Rapid Infrastruktur Indonesia ({$dateWib})";

        if ($templateConfig === null || trim((string) ($templateConfig['subject'] ?? '')) === '') {
            return $defaultSubject;
        }

        $definition = $this->notificationSettingService->registry()->get(
            NotificationSettingService::MODULE_TRAVEL,
            NotificationSettingService::TYPE_OUTSTANDING_REPORT,
            NotificationSettingService::CHANNEL_EMAIL
        );
        $allowedKeys = array_keys($definition['allowed_placeholders'] ?? []);

        $context = array_merge(['report_date' => $dateWib], $placeholderContext);
        $rendered = $this->notificationSettingService->templateRenderer()->renderSubject(
            (string) $templateConfig['subject'],
            $context,
            $allowedKeys
        );

        return $rendered !== '' ? $rendered : $defaultSubject;
    }

    /**
     * Build clean, inline-styled Bahasa Indonesia HTML body summarizing the attached PDF report.
     * Guarantees 100% byte-for-byte parity with legacy output when $templateConfig is null/empty.
     *
     * @param  array<string, mixed>  $summary
     * @param  Collection<int, array<string, mixed>>  $vendorRecap
     * @param  array<string, mixed>  $meta
     * @param  array<string, mixed>|null  $templateConfig
     */
    public function buildEmailHtmlBody(
        array $summary,
        Collection $vendorRecap,
        array $meta,
        string $triggerType = 'manual',
        ?array $templateConfig = null
    ): string {
        $totalAmount = 'Rp ' . number_format((float) ($summary['total_outstanding_amount'] ?? 0), 0, ',', '.');
        $totalDpp = 'Rp ' . number_format((float) ($summary['total_outstanding_dpp'] ?? 0), 0, ',', '.');
        $totalVat = 'Rp ' . number_format((float) ($summary['total_outstanding_vat'] ?? 0), 0, ',', '.');
        $unpaidRfpCount = number_format((int) ($summary['total_unpaid_rfp'] ?? 0), 0, ',', '.');
        $vendorCount = number_format($vendorRecap->count(), 0, ',', '.');

        $rawExportedAt = (string) ($meta['exported_at'] ?? Carbon::now('Asia/Jakarta')->format('d/m/Y H:i:s') . ' WIB');
        $exportedAt = e($rawExportedAt);
        $periodDisplay = e((string) ($meta['period_display'] ?? 'Semua Periode'));
        $vendorDisplay = e((string) ($meta['vendor_display'] ?? 'Semua Vendor'));
        $agingLabel = e((string) ($meta['aging_bucket_label'] ?? 'Semua Bucket'));
        $triggerLabel = $triggerType === 'scheduled' ? 'Pengiriman Terjadwal Otomatis' : 'Pengiriman Manual (EIMS Finance)';

        $introParagraph = '<p>Berikut kami sampaikan <strong>Vendor Outstanding Report</strong> (tagihan RFP berstatus <strong>UNPAID</strong>) dari sistem <strong>EIMS — PT Rapid Infrastruktur Indonesia</strong> dalam bentuk lampiran dokumen PDF.</p>';
        $outroParagraph = '<p style="font-size: 13px; color: #4b5563;">Rincian lengkap rekapitulasi per vendor serta daftar dokumen RFP berstatus UNPAID terlampir pada file <strong>PDF</strong> email ini.</p>';

        if ($templateConfig !== null) {
            $customIntro = trim((string) ($templateConfig['intro'] ?? ''));
            $customOutro = trim((string) ($templateConfig['outro'] ?? ''));

            if ($customIntro !== '' || $customOutro !== '') {
                $definition = $this->notificationSettingService->registry()->get(
                    NotificationSettingService::MODULE_TRAVEL,
                    NotificationSettingService::TYPE_OUTSTANDING_REPORT,
                    NotificationSettingService::CHANNEL_EMAIL
                );
                $allowedKeys = array_keys($definition['allowed_placeholders'] ?? []);
                $placeholderContext = $this->buildPlaceholderContext($summary, $vendorRecap, $meta, $triggerType);
                $renderer = $this->notificationSettingService->templateRenderer();

                if ($customIntro !== '') {
                    $renderedIntro = $renderer->renderBodySegment($customIntro, $placeholderContext, $allowedKeys);
                    if ($renderedIntro !== '') {
                        $introParagraph = '<p>' . $renderedIntro . '</p>';
                    }
                }

                if ($customOutro !== '') {
                    $renderedOutro = $renderer->renderBodySegment($customOutro, $placeholderContext, $allowedKeys);
                    if ($renderedOutro !== '') {
                        $outroParagraph = '<p style="font-size: 13px; color: #4b5563;">' . $renderedOutro . '</p>';
                    }
                }
            }
        }

        return '<div style="font-family: Arial, Helvetica, sans-serif; font-size: 14px; color: #1f2937; line-height: 1.6;">'
            . '<p>Kepada Yth. <strong>Tim Finance &amp; Penerima Terkait</strong>,</p>'
            . $introParagraph
            . '<table style="border-collapse: collapse; width: 100%; max-width: 620px; margin: 16px 0; border: 1px solid #cbd5e1; font-size: 13px;">'
            . '<tr style="background-color: #1e3a8a; color: #ffffff;"><th colspan="2" style="padding: 8px 12px; text-align: left;">Ringkasan Laporan Outstanding</th></tr>'
            . '<tr><td style="padding: 7px 12px; border-bottom: 1px solid #e2e8f0; width: 45%; color: #475569;">Waktu Pembuatan Laporan</td><td style="padding: 7px 12px; border-bottom: 1px solid #e2e8f0;"><strong>' . $exportedAt . '</strong></td></tr>'
            . '<tr><td style="padding: 7px 12px; border-bottom: 1px solid #e2e8f0; color: #475569;">Metode Pengiriman</td><td style="padding: 7px 12px; border-bottom: 1px solid #e2e8f0;">' . e($triggerLabel) . '</td></tr>'
            . '<tr><td style="padding: 7px 12px; border-bottom: 1px solid #e2e8f0; color: #475569;">Periode / Filter Vendor / Aging</td><td style="padding: 7px 12px; border-bottom: 1px solid #e2e8f0;">' . $periodDisplay . ' | ' . $vendorDisplay . ' | ' . $agingLabel . '</td></tr>'
            . '<tr><td style="padding: 7px 12px; border-bottom: 1px solid #e2e8f0; color: #475569;">Jumlah Dokumen RFP Unpaid</td><td style="padding: 7px 12px; border-bottom: 1px solid #e2e8f0;"><strong>' . $unpaidRfpCount . ' Dokumen</strong> (' . $vendorCount . ' Vendor)</td></tr>'
            . '<tr><td style="padding: 7px 12px; border-bottom: 1px solid #e2e8f0; color: #475569;">Total Outstanding DPP</td><td style="padding: 7px 12px; border-bottom: 1px solid #e2e8f0;">' . $totalDpp . '</td></tr>'
            . '<tr><td style="padding: 7px 12px; border-bottom: 1px solid #e2e8f0; color: #475569;">Total Outstanding VAT</td><td style="padding: 7px 12px; border-bottom: 1px solid #e2e8f0;">' . $totalVat . '</td></tr>'
            . '<tr style="background-color: #fef2f2;"><td style="padding: 8px 12px; font-weight: bold; color: #991b1b;">Total Outstanding Payables</td><td style="padding: 8px 12px; font-weight: bold; color: #b91c1c;">' . $totalAmount . '</td></tr>'
            . '</table>'
            . $outroParagraph
            . '<hr style="border: none; border-top: 1px solid #e5e7eb; margin: 16px 0;">'
            . '<p style="font-size: 12px; color: #6b7280; margin: 0;">Email ini dikirim secara otomatis oleh sistem EIMS PT Rapid Infrastruktur Indonesia.</p>'
            . '</div>';
    }

    /**
     * Build the 11 whitelisted placeholder values for Vendor Outstanding Report templates.
     *
     * @param  array<string, mixed>  $summary
     * @param  Collection<int, array<string, mixed>>  $vendorRecap
     * @param  array<string, mixed>  $meta
     * @return array<string, string>
     */
    public function buildPlaceholderContext(
        array $summary,
        Collection $vendorRecap,
        array $meta,
        string $triggerType = 'manual',
        ?CarbonInterface $asOf = null
    ): array {
        $dateWib = ($asOf ? Carbon::instance($asOf) : Carbon::now('Asia/Jakarta'))
            ->copy()
            ->setTimezone('Asia/Jakarta')
            ->format('d/m/Y');

        $exportedAt = (string) ($meta['exported_at'] ?? Carbon::now('Asia/Jakarta')->format('d/m/Y H:i:s') . ' WIB');

        return [
            'report_date' => $dateWib,
            'exported_at' => $exportedAt,
            'trigger_label' => $triggerType === 'scheduled' ? 'Pengiriman Terjadwal Otomatis' : 'Pengiriman Manual (EIMS Finance)',
            'unpaid_rfp_count' => number_format((int) ($summary['total_unpaid_rfp'] ?? 0), 0, ',', '.'),
            'vendor_count' => number_format($vendorRecap->count(), 0, ',', '.'),
            'total_dpp' => 'Rp ' . number_format((float) ($summary['total_outstanding_dpp'] ?? 0), 0, ',', '.'),
            'total_vat' => 'Rp ' . number_format((float) ($summary['total_outstanding_vat'] ?? 0), 0, ',', '.'),
            'total_outstanding' => 'Rp ' . number_format((float) ($summary['total_outstanding_amount'] ?? 0), 0, ',', '.'),
            'period_display' => (string) ($meta['period_display'] ?? 'Semua Periode'),
            'vendor_display' => (string) ($meta['vendor_display'] ?? 'Semua Vendor'),
            'aging_bucket_label' => (string) ($meta['aging_bucket_label'] ?? 'Semua Bucket'),
        ];
    }

    /**
     * Redact tokens, client secrets, passwords, JWTs, and configured credentials from exception strings.
     */
    public static function sanitizeErrorMessage(string $message): string
    {
        $cleaned = $message;

        // 1. Redact configured literal secrets if non-empty
        $literalSecrets = array_filter([
            (string) config('services.microsoft_graph.client_secret', ''),
            (string) config('mail.mailers.smtp.password', ''),
        ], static fn (string $val): bool => strlen(trim($val)) >= 4);

        foreach ($literalSecrets as $secret) {
            $cleaned = str_ireplace($secret, '[REDACTED]', $cleaned);
        }

        // 2. Redact Bearer tokens, standalone JWT tokens, and key-value/JSON credential patterns
        $patterns = [
            '/Bearer\s+[A-Za-z0-9\-._~+\/]+=*/i',
            '/\beyJ[A-Za-z0-9_-]{8,}\.[A-Za-z0-9_-]{8,}\.[A-Za-z0-9_-]{8,}\b/',
            '/((?:client_secret|access_token|refresh_token|password|secret|authorization)\s*(?:=|:|=>)\s*["\']?)([^\s"\',;&\}]+)(["\']?)/i',
        ];

        $cleaned = preg_replace($patterns[0], 'Bearer [REDACTED]', $cleaned) ?? $cleaned;
        $cleaned = preg_replace($patterns[1], '[REDACTED_JWT]', $cleaned) ?? $cleaned;
        $cleaned = preg_replace($patterns[2], '$1[REDACTED]$3', $cleaned) ?? $cleaned;

        return Str::limit(trim($cleaned), 450, '...');
    }

    /**
     * Extract validated, deduplicated recipient entries strictly from a frozen JSON snapshot array.
     *
     * @param  array<int, mixed>  $snapshot
     * @param  array<int, array{name: string, email: string}>  $excludeList
     * @return array<int, array{name: string, email: string}>
     */
    protected function extractValidSnapshotRecipients(array $snapshot, array $excludeList = []): array
    {
        $seen = [];
        foreach ($excludeList as $ex) {
            $exEmail = strtolower(trim((string) ($ex['email'] ?? '')));
            if ($exEmail !== '') {
                $seen[$exEmail] = true;
            }
        }

        $valid = [];
        foreach ($snapshot as $entry) {
            if (!is_array($entry)) {
                continue;
            }

            $email = strtolower(trim((string) ($entry['email'] ?? '')));
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || isset($seen[$email])) {
                continue;
            }

            $seen[$email] = true;
            $name = trim((string) ($entry['name'] ?? '')) ?: $email;

            $valid[] = [
                'name' => $name,
                'email' => $email,
            ];
        }

        return $valid;
    }
}
