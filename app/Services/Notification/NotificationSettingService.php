<?php

namespace App\Services\Notification;

use App\Models\Employee;
use App\Models\Notification\NotificationDeliveryLog;
use App\Models\Notification\NotificationRecipient;
use App\Models\Notification\NotificationSchedule;
use App\Models\Notification\NotificationSetting;
use App\Models\Notification\NotificationSettingAuditLog;
use App\Models\User;
use App\Services\SystemActivityLogger;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class NotificationSettingService
{
    public const MODULE_TRAVEL = 'travel';
    public const MODULE_FINANCE = 'finance';
    public const MODULE_HR = 'hr';
    public const TYPE_OUTSTANDING_REPORT = 'outstanding_report';
    public const CHANNEL_EMAIL = 'email';

    public const SUPPORTED_MODULES = [
        self::MODULE_TRAVEL => 'Travel Management',
        self::MODULE_FINANCE => 'Finance & Accounting',
        self::MODULE_HR => 'HR & Leave Management',
    ];

    public const RECIPIENT_TO = 'to';
    public const RECIPIENT_CC = 'cc';

    public const ALLOWED_RECIPIENT_TYPES = [
        self::RECIPIENT_TO,
        self::RECIPIENT_CC,
    ];

    protected NotificationScheduleCalculator $scheduleCalculator;
    protected NotificationIdempotencyKeyGenerator $keyGenerator;
    protected SystemActivityLogger $activityLogger;
    protected NotificationTypeRegistry $registry;
    protected NotificationTemplateRenderer $templateRenderer;

    public function __construct(
        ?NotificationScheduleCalculator $scheduleCalculator = null,
        ?NotificationIdempotencyKeyGenerator $keyGenerator = null,
        ?SystemActivityLogger $activityLogger = null,
        ?NotificationTypeRegistry $registry = null,
        ?NotificationTemplateRenderer $templateRenderer = null
    ) {
        $this->scheduleCalculator = $scheduleCalculator ?? new NotificationScheduleCalculator();
        $this->keyGenerator = $keyGenerator ?? new NotificationIdempotencyKeyGenerator();
        $this->activityLogger = $activityLogger ?? app(SystemActivityLogger::class);
        $this->registry = $registry ?? app(NotificationTypeRegistry::class);
        $this->templateRenderer = $templateRenderer ?? app(NotificationTemplateRenderer::class);
    }

    public function scheduleCalculator(): NotificationScheduleCalculator
    {
        return $this->scheduleCalculator;
    }

    public function keyGenerator(): NotificationIdempotencyKeyGenerator
    {
        return $this->keyGenerator;
    }

    public function registry(): NotificationTypeRegistry
    {
        return $this->registry;
    }

    public function templateRenderer(): NotificationTemplateRenderer
    {
        return $this->templateRenderer;
    }

    /**
     * Retrieve a notification setting by module, type, and channel.
     */
    public function getSetting(
        string $module,
        string $notificationType,
        string $channel = self::CHANNEL_EMAIL
    ): ?NotificationSetting {
        return NotificationSetting::query()
            ->forType(
                strtolower(trim($module)),
                strtolower(trim($notificationType)),
                strtolower(trim($channel))
            )
            ->first();
    }

    /**
     * Retrieve or initialize a notification setting header atomically.
     */
    public function getOrCreateSetting(
        string $module,
        string $notificationType,
        string $name,
        ?string $description = null,
        string $channel = self::CHANNEL_EMAIL,
        bool $isActive = true,
        ?int $actorUserId = null
    ): NotificationSetting {
        $normModule = strtolower(trim($module));
        $normType = strtolower(trim($notificationType));
        $normChannel = strtolower(trim($channel));

        if ($normModule === '' || $normType === '' || $normChannel === '') {
            throw ValidationException::withMessages([
                'module' => ['Identitas modul, tipe notifikasi, dan channel wajib diisi.'],
            ]);
        }

        return DB::transaction(function () use (
            $normModule,
            $normType,
            $normChannel,
            $name,
            $description,
            $isActive,
            $actorUserId
        ) {
            $existing = NotificationSetting::query()
                ->forType($normModule, $normType, $normChannel)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return $existing;
            }

            return NotificationSetting::create([
                'module' => $normModule,
                'notification_type' => $normType,
                'channel' => $normChannel,
                'name' => trim($name),
                'description' => $description !== null ? trim($description) : null,
                'is_active' => $isActive,
                'created_by' => $actorUserId,
                'updated_by' => $actorUserId,
            ]);
        });
    }

    /**
     * Ensure the default Travel Management -> Outstanding Report email notification setting exists.
     */
    public function ensureTravelOutstandingReportSetting(?int $actorUserId = null): NotificationSetting
    {
        return $this->getOrCreateSetting(
            self::MODULE_TRAVEL,
            self::TYPE_OUTSTANDING_REPORT,
            'Vendor Outstanding Report Email Notification',
            'Pengiriman laporan Vendor Outstanding (RFP Unpaid) secara manual maupun terjadwal.',
            self::CHANNEL_EMAIL,
            true,
            $actorUserId
        );
    }

    /**
     * Activate or deactivate a notification setting globally.
     */
    public function setSettingActive(
        NotificationSetting|int $setting,
        bool $isActive,
        ?int $actorUserId = null
    ): NotificationSetting {
        $model = $this->resolveSettingModel($setting);

        return DB::transaction(function () use ($model, $isActive, $actorUserId): NotificationSetting {
            $oldValues = ['is_active' => (bool) $model->is_active];
            $payload = ['is_active' => $isActive];
            if ($actorUserId !== null) {
                $payload['updated_by'] = $actorUserId;
            }

            $model->update($payload);
            $refreshed = $model->refresh();

            $this->recordConfigurationAudit(
                setting: $refreshed,
                actorId: $actorUserId,
                action: $isActive ? 'SETTING_ACTIVATED' : 'SETTING_DEACTIVATED',
                oldValues: $oldValues,
                newValues: ['is_active' => (bool) $refreshed->is_active],
                description: sprintf(
                    '%s notifikasi %s (%s/%s).',
                    $isActive ? 'Mengaktifkan' : 'Menonaktifkan',
                    $refreshed->name,
                    $refreshed->module,
                    $refreshed->notification_type
                )
            );

            return $refreshed;
        });
    }

    /**
     * List recipients for a notification setting ordered deterministically.
     *
     * @return Collection<int, NotificationRecipient>
     */
    public function listRecipients(
        NotificationSetting|int $setting,
        ?string $recipientType = null,
        bool $onlyActive = false
    ): Collection {
        $settingId = $setting instanceof NotificationSetting ? $setting->id : $setting;

        $query = NotificationRecipient::query()
            ->where('notification_setting_id', $settingId)
            ->orderByRaw("CASE WHEN recipient_type = 'to' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->orderBy('id');

        if ($recipientType !== null && $recipientType !== '') {
            $query->where('recipient_type', strtolower(trim($recipientType)));
        }

        if ($onlyActive) {
            $query->where('is_active', true);
        }

        return $query->get();
    }

    /**
     * Add a new email recipient (internal, external, or shared mailbox) to a notification setting.
     *
     * @param  array<string, mixed>  $data
     * @throws ValidationException
     */
    public function addRecipient(
        NotificationSetting|int $setting,
        array $data,
        ?int $actorUserId = null
    ): NotificationRecipient {
        $settingModel = $this->resolveSettingModel($setting);
        $normalized = $this->validateAndNormalizeRecipientData($settingModel->id, $data);

        return DB::transaction(function () use ($settingModel, $normalized, $actorUserId) {
            $this->assertUniqueRecipientEmail(
                $settingModel->id,
                $normalized['email'],
                $normalized['recipient_type']
            );

            $recipient = NotificationRecipient::create([
                'notification_setting_id' => $settingModel->id,
                'recipient_type' => $normalized['recipient_type'],
                'name' => $normalized['name'],
                'email' => $normalized['email'],
                'user_id' => $normalized['user_id'],
                'employee_id' => $normalized['employee_id'],
                'is_active' => $normalized['is_active'],
                'notes' => $normalized['notes'],
                'created_by' => $actorUserId,
                'updated_by' => $actorUserId,
            ]);

            $this->recordConfigurationAudit(
                setting: $settingModel,
                actorId: $actorUserId,
                action: 'RECIPIENT_ADDED',
                oldValues: null,
                newValues: $this->extractRecipientAuditSnapshot($recipient),
                description: "Menambahkan penerima {$recipient->recipient_type} ({$recipient->email})."
            );

            return $recipient;
        });
    }

    /**
     * Update an existing notification recipient while preserving created_by and delivery history snapshots.
     *
     * @param  array<string, mixed>  $data
     * @throws ValidationException
     */
    public function updateRecipient(
        NotificationRecipient|int $recipient,
        array $data,
        ?int $actorUserId = null
    ): NotificationRecipient {
        $recipientModel = $this->resolveRecipientModel($recipient);

        $mergedInput = [
            'recipient_type' => $data['recipient_type'] ?? $recipientModel->recipient_type,
            'name' => $data['name'] ?? $recipientModel->name,
            'email' => $data['email'] ?? $recipientModel->email,
            'user_id' => array_key_exists('user_id', $data) ? $data['user_id'] : $recipientModel->user_id,
            'employee_id' => array_key_exists('employee_id', $data) ? $data['employee_id'] : $recipientModel->employee_id,
            'is_active' => array_key_exists('is_active', $data) ? $data['is_active'] : $recipientModel->is_active,
            'notes' => array_key_exists('notes', $data) ? $data['notes'] : $recipientModel->notes,
        ];

        $normalized = $this->validateAndNormalizeRecipientData(
            $recipientModel->notification_setting_id,
            $mergedInput,
            $recipientModel->id
        );

        return DB::transaction(function () use ($recipientModel, $normalized, $actorUserId) {
            $this->assertUniqueRecipientEmail(
                $recipientModel->notification_setting_id,
                $normalized['email'],
                $normalized['recipient_type'],
                $recipientModel->id
            );

            $oldValues = $this->extractRecipientAuditSnapshot($recipientModel);

            $updatePayload = [
                'recipient_type' => $normalized['recipient_type'],
                'name' => $normalized['name'],
                'email' => $normalized['email'],
                'user_id' => $normalized['user_id'],
                'employee_id' => $normalized['employee_id'],
                'is_active' => $normalized['is_active'],
                'notes' => $normalized['notes'],
            ];

            if ($actorUserId !== null) {
                $updatePayload['updated_by'] = $actorUserId;
            }

            $recipientModel->update($updatePayload);
            $refreshed = $recipientModel->refresh();

            $this->recordConfigurationAudit(
                setting: $refreshed->setting,
                actorId: $actorUserId,
                action: 'RECIPIENT_UPDATED',
                oldValues: $oldValues,
                newValues: $this->extractRecipientAuditSnapshot($refreshed),
                description: "Memperbarui penerima {$refreshed->email}."
            );

            return $refreshed;
        });
    }

    /**
     * Toggle or explicitly set the active status of a recipient.
     */
    public function toggleRecipientActive(
        NotificationRecipient|int $recipient,
        ?bool $isActive = null,
        ?int $actorUserId = null
    ): NotificationRecipient {
        $recipientModel = $this->resolveRecipientModel($recipient);
        $nextActive = $isActive ?? !$recipientModel->is_active;

        return DB::transaction(function () use ($recipientModel, $nextActive, $actorUserId): NotificationRecipient {
            $oldValues = ['email' => $recipientModel->email, 'is_active' => (bool) $recipientModel->is_active];
            $payload = ['is_active' => $nextActive];
            if ($actorUserId !== null) {
                $payload['updated_by'] = $actorUserId;
            }

            $recipientModel->update($payload);
            $refreshed = $recipientModel->refresh();

            $this->recordConfigurationAudit(
                setting: $refreshed->setting,
                actorId: $actorUserId,
                action: $nextActive ? 'RECIPIENT_ACTIVATED' : 'RECIPIENT_DEACTIVATED',
                oldValues: $oldValues,
                newValues: ['email' => $refreshed->email, 'is_active' => (bool) $refreshed->is_active],
                description: sprintf(
                    '%s penerima %s.',
                    $nextActive ? 'Mengaktifkan' : 'Menonaktifkan',
                    $refreshed->email
                )
            );

            return $refreshed;
        });
    }

    /**
     * Delete a recipient configuration record (does NOT affect historical delivery log snapshots).
     */
    public function deleteRecipient(
        NotificationRecipient|int $recipient,
        ?int $actorUserId = null
    ): void {
        $recipientModel = $this->resolveRecipientModel($recipient);

        DB::transaction(function () use ($recipientModel, $actorUserId): void {
            $settingModel = $recipientModel->setting;
            $oldValues = $this->extractRecipientAuditSnapshot($recipientModel);
            $email = $recipientModel->email;
            $type = strtoupper((string) $recipientModel->recipient_type);

            $recipientModel->delete();

            $this->recordConfigurationAudit(
                setting: $settingModel,
                actorId: $actorUserId,
                action: 'RECIPIENT_DELETED',
                oldValues: $oldValues,
                newValues: null,
                description: "Menghapus penerima {$type} ({$email})."
            );
        });
    }

    /**
     * Resolve active TO and CC recipients, build immutable snapshots, and evaluate delivery readiness.
     *
     * Rules:
     * - Only active recipients with valid RFC emails are included.
     * - Emails are deduplicated case-insensitively.
     * - If an address appears in both active TO and active CC, TO takes precedence and it is omitted from CC.
     * - Delivery is valid ONLY when the setting exists, is active, and has at least 1 active TO recipient.
     *
     * @return array{
     *     setting: NotificationSetting|null,
     *     setting_exists: bool,
     *     setting_active: bool,
     *     to: array<int, array{id: int, name: string, email: string, recipient_type: string, user_id: int|null, employee_id: int|null}>,
     *     cc: array<int, array{id: int, name: string, email: string, recipient_type: string, user_id: int|null, employee_id: int|null}>,
     *     to_snapshots: array<int, array{name: string, email: string}>,
     *     cc_snapshots: array<int, array{name: string, email: string}>,
     *     is_deliverable: bool,
     *     failure_reason: string|null
     * }
     */
    public function resolveRecipients(
        string $module,
        string $notificationType,
        string $channel = self::CHANNEL_EMAIL
    ): array {
        $setting = $this->getSetting($module, $notificationType, $channel);

        if (!$setting) {
            return [
                'setting' => null,
                'setting_exists' => false,
                'setting_active' => false,
                'to' => [],
                'cc' => [],
                'to_snapshots' => [],
                'cc_snapshots' => [],
                'is_deliverable' => false,
                'failure_reason' => 'Konfigurasi notifikasi belum terdaftar pada sistem.',
            ];
        }

        $activeRecords = NotificationRecipient::query()
            ->where('notification_setting_id', $setting->id)
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $toList = [];
        $ccList = [];
        $seenEmails = [];

        // First pass: collect and deduplicate active TO recipients
        foreach ($activeRecords as $rec) {
            if ($rec->recipient_type !== self::RECIPIENT_TO) {
                continue;
            }

            $email = strtolower(trim((string) $rec->email));
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || isset($seenEmails[$email])) {
                continue;
            }

            $seenEmails[$email] = true;
            $toList[] = [
                'id' => (int) $rec->id,
                'name' => trim((string) $rec->name),
                'email' => $email,
                'recipient_type' => self::RECIPIENT_TO,
                'user_id' => $rec->user_id !== null ? (int) $rec->user_id : null,
                'employee_id' => $rec->employee_id !== null ? (int) $rec->employee_id : null,
            ];
        }

        // Second pass: collect and deduplicate active CC recipients (excluding any TO email)
        foreach ($activeRecords as $rec) {
            if ($rec->recipient_type !== self::RECIPIENT_CC) {
                continue;
            }

            $email = strtolower(trim((string) $rec->email));
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || isset($seenEmails[$email])) {
                continue;
            }

            $seenEmails[$email] = true;
            $ccList[] = [
                'id' => (int) $rec->id,
                'name' => trim((string) $rec->name),
                'email' => $email,
                'recipient_type' => self::RECIPIENT_CC,
                'user_id' => $rec->user_id !== null ? (int) $rec->user_id : null,
                'employee_id' => $rec->employee_id !== null ? (int) $rec->employee_id : null,
            ];
        }

        $failureReason = null;
        if (!$setting->is_active) {
            $failureReason = 'Konfigurasi notifikasi sedang dinonaktifkan.';
        } elseif (empty($toList)) {
            $failureReason = 'Tidak ada penerima utama (TO) aktif yang terkonfigurasi.';
        }

        return [
            'setting' => $setting,
            'setting_exists' => true,
            'setting_active' => (bool) $setting->is_active,
            'to' => $toList,
            'cc' => $ccList,
            'to_snapshots' => $this->buildRecipientSnapshots($toList),
            'cc_snapshots' => $this->buildRecipientSnapshots($ccList),
            'is_deliverable' => $failureReason === null,
            'failure_reason' => $failureReason,
        ];
    }

    /**
     * Resolve combined recipients merging dynamic transaction recipients with configured NotificationSetting TO/CC.
     *
     * Rules:
     * - Master toggle ($setting->is_active) is strictly enforced: when false, is_deliverable is false.
     * - Dynamic TO + active configured TO are merged and deduplicated case-insensitively.
     * - Dynamic CC + active configured CC are merged and deduplicated case-insensitively.
     * - TO always takes priority over CC: any address already present in TO is omitted from CC.
     * - Invalid RFC emails are filtered out safely.
     * - Delivery is valid ONLY when the setting exists, is active, and has at least 1 valid TO recipient.
     *
     * @param  iterable<int, string|array<string, mixed>|NotificationRecipient>  $dynamicTo
     * @param  iterable<int, string|array<string, mixed>|NotificationRecipient>  $dynamicCc
     * @return array{
     *     setting: NotificationSetting|null,
     *     setting_exists: bool,
     *     setting_active: bool,
     *     to: array<int, array{id: int|null, name: string, email: string, recipient_type: string, source: string, user_id: int|null, employee_id: int|null}>,
     *     cc: array<int, array{id: int|null, name: string, email: string, recipient_type: string, source: string, user_id: int|null, employee_id: int|null}>,
     *     to_snapshots: array<int, array{name: string, email: string}>,
     *     cc_snapshots: array<int, array{name: string, email: string}>,
     *     is_deliverable: bool,
     *     failure_reason: string|null
     * }
     */
    public function resolveCombinedRecipients(
        string $module,
        string $notificationType,
        iterable $dynamicTo = [],
        iterable $dynamicCc = [],
        string $channel = self::CHANNEL_EMAIL
    ): array {
        $setting = $this->getSetting($module, $notificationType, $channel);

        if (!$setting) {
            return [
                'setting' => null,
                'setting_exists' => false,
                'setting_active' => false,
                'to' => [],
                'cc' => [],
                'to_snapshots' => [],
                'cc_snapshots' => [],
                'is_deliverable' => false,
                'failure_reason' => 'Konfigurasi notifikasi belum terdaftar pada sistem.',
            ];
        }

        $activeRecords = NotificationRecipient::query()
            ->where('notification_setting_id', $setting->id)
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $toList = [];
        $ccList = [];
        $seenEmails = [];

        // 1. Dynamic TO recipients
        foreach ($dynamicTo as $item) {
            $candidate = $this->normalizeDynamicRecipientEntry($item, self::RECIPIENT_TO);
            if ($candidate === null || isset($seenEmails[$candidate['email']])) {
                continue;
            }
            $seenEmails[$candidate['email']] = true;
            $toList[] = $candidate;
        }

        // 2. Configured active TO recipients
        foreach ($activeRecords as $rec) {
            if ($rec->recipient_type !== self::RECIPIENT_TO) {
                continue;
            }

            $email = strtolower(trim((string) $rec->email));
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || isset($seenEmails[$email])) {
                continue;
            }

            $seenEmails[$email] = true;
            $toList[] = [
                'id' => (int) $rec->id,
                'name' => trim((string) $rec->name),
                'email' => $email,
                'recipient_type' => self::RECIPIENT_TO,
                'source' => 'configured',
                'user_id' => $rec->user_id !== null ? (int) $rec->user_id : null,
                'employee_id' => $rec->employee_id !== null ? (int) $rec->employee_id : null,
            ];
        }

        // 3. Dynamic CC recipients (excluding any email already in TO or CC)
        foreach ($dynamicCc as $item) {
            $candidate = $this->normalizeDynamicRecipientEntry($item, self::RECIPIENT_CC);
            if ($candidate === null || isset($seenEmails[$candidate['email']])) {
                continue;
            }
            $seenEmails[$candidate['email']] = true;
            $ccList[] = $candidate;
        }

        // 4. Configured active CC recipients (excluding any email already in TO or CC)
        foreach ($activeRecords as $rec) {
            if ($rec->recipient_type !== self::RECIPIENT_CC) {
                continue;
            }

            $email = strtolower(trim((string) $rec->email));
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || isset($seenEmails[$email])) {
                continue;
            }

            $seenEmails[$email] = true;
            $ccList[] = [
                'id' => (int) $rec->id,
                'name' => trim((string) $rec->name),
                'email' => $email,
                'recipient_type' => self::RECIPIENT_CC,
                'source' => 'configured',
                'user_id' => $rec->user_id !== null ? (int) $rec->user_id : null,
                'employee_id' => $rec->employee_id !== null ? (int) $rec->employee_id : null,
            ];
        }

        $failureReason = null;
        if (!$setting->is_active) {
            $failureReason = 'Konfigurasi notifikasi sedang dinonaktifkan.';
        } elseif (empty($toList)) {
            $hasDynamicInput = false;
            foreach ($dynamicTo as $_) {
                $hasDynamicInput = true;
                break;
            }
            $failureReason = $hasDynamicInput
                ? 'Tidak ada penerima utama (TO) aktif baik dari transaksi maupun konfigurasi.'
                : 'Tidak ada penerima utama (TO) aktif yang terkonfigurasi.';
        }

        return [
            'setting' => $setting,
            'setting_exists' => true,
            'setting_active' => (bool) $setting->is_active,
            'to' => $toList,
            'cc' => $ccList,
            'to_snapshots' => $this->buildRecipientSnapshots($toList),
            'cc_snapshots' => $this->buildRecipientSnapshots($ccList),
            'is_deliverable' => $failureReason === null,
            'failure_reason' => $failureReason,
        ];
    }

    /**
     * Resolve recipients and throw ValidationException if configuration is incomplete or inactive.
     *
     * @throws ValidationException
     */
    public function assertDeliverableRecipients(
        string $module,
        string $notificationType,
        string $channel = self::CHANNEL_EMAIL
    ): array {
        $resolved = $this->resolveRecipients($module, $notificationType, $channel);

        if (!$resolved['is_deliverable']) {
            throw ValidationException::withMessages([
                'recipients_to' => [$resolved['failure_reason'] ?? 'Konfigurasi penerima tidak valid.'],
            ]);
        }

        return $resolved;
    }

    /**
     * Build detached, immutable recipient snapshot arrays suitable for notification_delivery_logs JSON columns.
     *
     * @param  iterable<int, NotificationRecipient|array<string, mixed>>  $recipients
     * @return array<int, array{name: string, email: string}>
     */
    public function buildRecipientSnapshots(iterable $recipients): array
    {
        $snapshots = [];
        $seen = [];

        foreach ($recipients as $item) {
            $rawEmail = $item instanceof NotificationRecipient
                ? $item->email
                : ($item['email'] ?? '');
            $rawName = $item instanceof NotificationRecipient
                ? $item->name
                : ($item['name'] ?? '');

            $email = strtolower(trim((string) $rawEmail));
            if ($email === '' || isset($seen[$email])) {
                continue;
            }

            $seen[$email] = true;
            $name = trim((string) $rawName);

            $snapshots[] = [
                'name' => $name !== '' ? $name : $email,
                'email' => $email,
            ];
        }

        return $snapshots;
    }

    /**
     * Create or update the single dynamic schedule configuration for a notification setting,
     * validating parameters and computing next_run_at automatically.
     *
     * @param  array<string, mixed>  $input
     * @throws ValidationException
     */
    public function upsertSchedule(
        NotificationSetting|int $setting,
        array $input,
        ?int $actorUserId = null,
        ?CarbonInterface $referenceTime = null
    ): NotificationSchedule {
        $settingModel = $this->resolveSettingModel($setting);
        $definition = $this->registry->forSetting($settingModel);

        if (!($definition['supports_schedule'] ?? false)) {
            throw ValidationException::withMessages([
                'frequency_type' => ['Tipe notifikasi ini tidak mendukung konfigurasi penjadwalan otomatis.'],
            ]);
        }

        $normalized = $this->scheduleCalculator->validateAndNormalize($input);

        $allowedFreqs = $definition['allowed_frequencies'] ?? NotificationScheduleCalculator::ALLOWED_FREQUENCIES;
        if (!in_array($normalized['frequency_type'], $allowedFreqs, true)) {
            throw ValidationException::withMessages([
                'frequency_type' => ["Frekuensi '{$normalized['frequency_type']}' tidak didukung untuk tipe notifikasi ini."],
            ]);
        }

        $nextRunAt = $normalized['is_active']
            ? $this->scheduleCalculator->calculateNextRunAt($normalized, $referenceTime)
            : null;

        return DB::transaction(function () use ($settingModel, $normalized, $nextRunAt, $actorUserId) {
            $existing = NotificationSchedule::query()
                ->where('notification_setting_id', $settingModel->id)
                ->lockForUpdate()
                ->first();

            $attributes = [
                'frequency_type' => $normalized['frequency_type'],
                'day_of_week' => $normalized['day_of_week'],
                'time_of_day' => $normalized['time_of_day'],
                'timezone' => $normalized['timezone'],
                'anchor_date' => $normalized['anchor_date'],
                'monthly_type' => $normalized['monthly_type'],
                'day_of_month' => $normalized['day_of_month'],
                'monthly_week_ordinal' => $normalized['monthly_week_ordinal'],
                'monthly_day_of_week' => $normalized['monthly_day_of_week'],
                'is_active' => $normalized['is_active'],
                'send_when_empty' => $normalized['send_when_empty'],
                'next_run_at' => $nextRunAt,
            ];

            if ($existing) {
                $oldValues = $this->extractScheduleAuditSnapshot($existing);
                if ($actorUserId !== null) {
                    $attributes['updated_by'] = $actorUserId;
                }
                $existing->update($attributes);
                $refreshed = $existing->refresh();

                $this->recordConfigurationAudit(
                    setting: $settingModel,
                    actorId: $actorUserId,
                    action: 'SCHEDULE_UPDATED',
                    oldValues: $oldValues,
                    newValues: $this->extractScheduleAuditSnapshot($refreshed),
                    description: "Memperbarui jadwal pengiriman {$settingModel->name}."
                );

                return $refreshed;
            }

            $attributes['notification_setting_id'] = $settingModel->id;
            $attributes['created_by'] = $actorUserId;
            $attributes['updated_by'] = $actorUserId;

            $created = NotificationSchedule::create($attributes);

            $this->recordConfigurationAudit(
                setting: $settingModel,
                actorId: $actorUserId,
                action: 'SCHEDULE_CREATED',
                oldValues: null,
                newValues: $this->extractScheduleAuditSnapshot($created),
                description: "Membuat jadwal pengiriman {$settingModel->name}."
            );

            return $created;
        });
    }

    /**
     * Activate or deactivate an existing schedule.
     * Deactivating clears next_run_at; reactivating recalculates next_run_at freshly from $referenceTime.
     */
    public function toggleScheduleActive(
        NotificationSchedule|int $schedule,
        ?bool $isActive = null,
        ?int $actorUserId = null,
        ?CarbonInterface $referenceTime = null
    ): NotificationSchedule {
        $scheduleModel = $this->resolveScheduleModel($schedule);
        $nextActive = $isActive ?? !$scheduleModel->is_active;

        $nextRunAt = $nextActive
            ? $this->scheduleCalculator->calculateNextRunAt($scheduleModel, $referenceTime)
            : null;

        return DB::transaction(function () use ($scheduleModel, $nextActive, $nextRunAt, $actorUserId): NotificationSchedule {
            $oldValues = [
                'is_active' => (bool) $scheduleModel->is_active,
                'next_run_at' => $scheduleModel->next_run_at?->toIso8601String(),
            ];

            $payload = [
                'is_active' => $nextActive,
                'next_run_at' => $nextRunAt,
            ];

            if ($actorUserId !== null) {
                $payload['updated_by'] = $actorUserId;
            }

            $scheduleModel->update($payload);
            $refreshed = $scheduleModel->refresh();

            $this->recordConfigurationAudit(
                setting: $refreshed->setting,
                actorId: $actorUserId,
                action: $nextActive ? 'SCHEDULE_ACTIVATED' : 'SCHEDULE_DEACTIVATED',
                oldValues: $oldValues,
                newValues: [
                    'is_active' => (bool) $refreshed->is_active,
                    'next_run_at' => $refreshed->next_run_at?->toIso8601String(),
                ],
                description: sprintf(
                    '%s jadwal pengiriman %s.',
                    $nextActive ? 'Mengaktifkan' : 'Menonaktifkan',
                    $refreshed->setting?->name ?? ('#' . $refreshed->notification_setting_id)
                )
            );

            return $refreshed;
        });
    }

    /**
     * Advance a schedule after a scheduled run completes or is processed,
     * setting last_run_at and computing the strictly next future next_run_at.
     */
    public function advanceScheduleAfterRun(
        NotificationSchedule|int $schedule,
        ?CarbonInterface $executedAt = null
    ): NotificationSchedule {
        $scheduleModel = $this->resolveScheduleModel($schedule);
        $tz = $scheduleModel->timezone ?: NotificationScheduleCalculator::DEFAULT_TIMEZONE;

        $effectiveExecutedAt = $executedAt !== null
            ? Carbon::instance($executedAt)->copy()->setTimezone($tz)
            : Carbon::now($tz);

        $previousSlot = $scheduleModel->nextRunAtInScheduleTimezone();
        $baselineAfter = ($previousSlot !== null && $previousSlot->gt($effectiveExecutedAt))
            ? $previousSlot
            : $effectiveExecutedAt;

        $nextRunAt = $scheduleModel->is_active
            ? $this->scheduleCalculator->calculateNextRunAt($scheduleModel, $baselineAfter)
            : null;

        $scheduleModel->update([
            'last_run_at' => $effectiveExecutedAt,
            'next_run_at' => $nextRunAt,
        ]);

        return $scheduleModel->refresh();
    }

    /**
     * Retrieve active schedules whose next_run_at is due as of $asOf, restricted to active notification settings.
     *
     * @return Collection<int, NotificationSchedule>
     */
    public function getDueSchedules(
        ?CarbonInterface $asOf = null,
        ?string $module = null
    ): Collection {
        $query = NotificationSchedule::query()
            ->due($asOf)
            ->whereHas('setting', function ($q) use ($module) {
                $q->where('is_active', true);
                if ($module !== null && $module !== '') {
                    $q->where('module', strtolower(trim($module)));
                }
            })
            ->with('setting');

        return $query->orderBy('next_run_at')->orderBy('id')->get();
    }

    /**
     * Build a deterministic idempotency key for a scheduled notification execution.
     */
    public function buildScheduledDeliveryKey(
        string $module,
        string $notificationType,
        CarbonInterface $scheduledFor,
        string $channel = self::CHANNEL_EMAIL
    ): string {
        return $this->keyGenerator->forScheduledRun($module, $notificationType, $scheduledFor, $channel);
    }

    /**
     * Build a deterministic idempotency key for a manual notification dispatch.
     *
     * @param  array<string, mixed>  $context
     */
    public function buildManualDeliveryKey(
        string $module,
        string $notificationType,
        ?int $triggeredByUserId = null,
        array $context = [],
        ?string $clientRequestToken = null,
        ?CarbonInterface $requestedAt = null,
        string $channel = self::CHANNEL_EMAIL,
        int $bucketSeconds = NotificationIdempotencyKeyGenerator::DEFAULT_MANUAL_BUCKET_SECONDS
    ): string {
        return $this->keyGenerator->forManualRun(
            $module,
            $notificationType,
            $triggeredByUserId,
            $context,
            $clientRequestToken,
            $requestedAt,
            $channel,
            $bucketSeconds
        );
    }

    /**
     * Look up an existing delivery log by its unique delivery_request_key.
     */
    public function findDeliveryLogByKey(string $deliveryRequestKey): ?NotificationDeliveryLog
    {
        return NotificationDeliveryLog::query()
            ->where('delivery_request_key', trim($deliveryRequestKey))
            ->first();
    }

    /**
     * Validate and normalize recipient attributes, optionally hydrating missing name/email
     * from a linked Employee or User (prioritizing employee.email over user.email).
     *
     * @param  array<string, mixed>  $data
     * @return array{
     *     recipient_type: string,
     *     name: string,
     *     email: string,
     *     user_id: int|null,
     *     employee_id: int|null,
     *     is_active: bool,
     *     notes: string|null
     * }
     *
     * @throws ValidationException
     */
    protected function validateAndNormalizeRecipientData(
        int $settingId,
        array $data,
        ?int $ignoreRecipientId = null
    ): array {
        $errors = [];

        $userId = isset($data['user_id']) && $data['user_id'] !== '' ? (int) $data['user_id'] : null;
        $employeeId = isset($data['employee_id']) && $data['employee_id'] !== '' ? (int) $data['employee_id'] : null;

        $linkedUser = null;
        $linkedEmployee = null;

        if ($userId !== null) {
            $linkedUser = User::with('employee')->find($userId);
            if (!$linkedUser) {
                $errors['user_id'][] = 'Pengguna EIMS yang dipilih tidak ditemukan.';
            } elseif ($employeeId === null && $linkedUser->employee_id !== null) {
                $employeeId = (int) $linkedUser->employee_id;
                $linkedEmployee = $linkedUser->employee;
            }
        }

        if ($employeeId !== null && !$linkedEmployee) {
            $linkedEmployee = Employee::find($employeeId);
            if (!$linkedEmployee) {
                $errors['employee_id'][] = 'Data karyawan yang dipilih tidak ditemukan.';
            }
        }

        $recipientType = strtolower(trim((string) ($data['recipient_type'] ?? self::RECIPIENT_TO)));
        if (!in_array($recipientType, self::ALLOWED_RECIPIENT_TYPES, true)) {
            $errors['recipient_type'][] = 'Tipe penerima wajib berupa TO atau CC.';
        }

        $rawEmail = trim((string) ($data['email'] ?? ''));
        if ($rawEmail === '') {
            // Hydrate from employee.email first, then user.email
            $rawEmail = trim((string) ($linkedEmployee?->email ?: $linkedUser?->employee?->email ?: $linkedUser?->email ?: ''));
        }
        $normalizedEmail = strtolower($rawEmail);

        if ($normalizedEmail === '') {
            $errors['email'][] = 'Alamat email penerima wajib diisi.';
        } elseif (strlen($normalizedEmail) > 255) {
            $errors['email'][] = 'Alamat email penerima maksimal 255 karakter.';
        } else {
            $emailValidator = Validator::make(
                ['email' => $normalizedEmail],
                ['email' => ['required', 'email:rfc,filter']]
            );
            if ($emailValidator->fails()) {
                $errors['email'][] = 'Format alamat email tidak valid.';
            }
        }

        $rawName = trim((string) ($data['name'] ?? ''));
        if ($rawName === '') {
            $rawName = trim((string) (
                $linkedEmployee?->full_name
                ?: $linkedUser?->employee?->full_name
                ?: $linkedUser?->username
                ?: ''
            ));
        }

        if ($rawName === '') {
            $errors['name'][] = 'Nama penerima wajib diisi.';
        } elseif (mb_strlen($rawName) > 255) {
            $errors['name'][] = 'Nama penerima maksimal 255 karakter.';
        }

        $notes = isset($data['notes']) && trim((string) $data['notes']) !== ''
            ? trim((string) $data['notes'])
            : null;
        if ($notes !== null && mb_strlen($notes) > 255) {
            $errors['notes'][] = 'Catatan penerima maksimal 255 karakter.';
        }

        $isActive = array_key_exists('is_active', $data) && $data['is_active'] !== null
            ? (bool) (filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? true)
            : true;

        if (!empty($errors)) {
            throw ValidationException::withMessages($errors);
        }

        $this->assertUniqueRecipientEmail($settingId, $normalizedEmail, $recipientType, $ignoreRecipientId);

        return [
            'recipient_type' => $recipientType,
            'name' => $rawName,
            'email' => $normalizedEmail,
            'user_id' => $userId,
            'employee_id' => $employeeId,
            'is_active' => $isActive,
            'notes' => $notes,
        ];
    }

    /**
     * Ensure no duplicate (notification_setting_id, email, recipient_type) exists (case-insensitive).
     *
     * @throws ValidationException
     */
    protected function assertUniqueRecipientEmail(
        int $settingId,
        string $normalizedEmail,
        string $recipientType,
        ?int $ignoreRecipientId = null
    ): void {
        $query = NotificationRecipient::query()
            ->where('notification_setting_id', $settingId)
            ->where('recipient_type', $recipientType)
            ->whereRaw('LOWER(email) = ?', [strtolower($normalizedEmail)]);

        if ($ignoreRecipientId !== null) {
            $query->where('id', '!=', $ignoreRecipientId);
        }

        if ($query->exists()) {
            $typeLabel = strtoupper($recipientType);
            throw ValidationException::withMessages([
                'email' => ["Alamat email {$normalizedEmail} sudah terdaftar sebagai penerima {$typeLabel} pada konfigurasi notifikasi ini."],
            ]);
        }
    }

    protected function resolveSettingModel(NotificationSetting|int $setting): NotificationSetting
    {
        if ($setting instanceof NotificationSetting) {
            return $setting;
        }

        return NotificationSetting::findOrFail($setting);
    }

    protected function resolveRecipientModel(NotificationRecipient|int $recipient): NotificationRecipient
    {
        if ($recipient instanceof NotificationRecipient) {
            return $recipient;
        }

        return NotificationRecipient::findOrFail($recipient);
    }

    protected function resolveScheduleModel(NotificationSchedule|int $schedule): NotificationSchedule
    {
        if ($schedule instanceof NotificationSchedule) {
            return $schedule;
        }

        return NotificationSchedule::findOrFail($schedule);
    }

    /**
     * Record a configuration audit trail entry and corresponding system activity entry
     * within the active configuration transaction.
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    protected function recordConfigurationAudit(
        ?NotificationSetting $setting,
        ?int $actorId,
        string $action,
        ?array $oldValues,
        ?array $newValues,
        string $description
    ): void {
        $sanitizedOld = $oldValues !== null ? $this->activityLogger->redactSensitiveData($oldValues) : null;
        $sanitizedNew = $newValues !== null ? $this->activityLogger->redactSensitiveData($newValues) : null;

        NotificationSettingAuditLog::create([
            'notification_setting_id' => $setting?->id,
            'actor_id' => $actorId,
            'action' => $action,
            'old_values' => $sanitizedOld,
            'new_values' => $sanitizedNew,
            'description' => $description,
            'created_at' => now(),
        ]);

        $this->activityLogger->logStrict([
            'user_id' => $actorId,
            'module' => 'Notification',
            'feature' => 'Notification Settings',
            'action' => SystemActivityLogger::ACTION_CONFIGURATION_UPDATED,
            'description' => $description,
            'subject_type' => $setting ? NotificationSetting::class : null,
            'subject_id' => $setting?->id,
            'status' => SystemActivityLogger::STATUS_SUCCESS,
            'old_values' => $sanitizedOld,
            'new_values' => $sanitizedNew,
            'properties' => [
                'audit_action' => $action,
                'setting_module' => $setting?->module,
                'notification_type' => $setting?->notification_type,
                'channel' => $setting?->channel,
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function extractRecipientAuditSnapshot(NotificationRecipient $recipient): array
    {
        return [
            'id' => $recipient->id,
            'recipient_type' => $recipient->recipient_type,
            'name' => $recipient->name,
            'email' => $recipient->email,
            'is_active' => (bool) $recipient->is_active,
            'notes' => $recipient->notes,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function extractScheduleAuditSnapshot(NotificationSchedule $schedule): array
    {
        return [
            'frequency_type' => $schedule->frequency_type,
            'day_of_week' => $schedule->day_of_week,
            'time_of_day' => $schedule->time_of_day,
            'timezone' => $schedule->timezone,
            'anchor_date' => $schedule->anchor_date?->format('Y-m-d'),
            'monthly_type' => $schedule->monthly_type,
            'day_of_month' => $schedule->day_of_month,
            'monthly_week_ordinal' => $schedule->monthly_week_ordinal,
            'monthly_day_of_week' => $schedule->monthly_day_of_week,
            'is_active' => (bool) $schedule->is_active,
            'send_when_empty' => (bool) $schedule->send_when_empty,
            'next_run_at' => $schedule->next_run_at?->toIso8601String(),
        ];
    }

    /**
     * Update custom email template configuration (subject, intro, outro) for a NotificationSetting.
     *
     * @param  array<string, mixed>  $input
     * @throws ValidationException
     */
    public function updateTemplateConfig(
        NotificationSetting|int $setting,
        array $input,
        ?int $actorUserId = null
    ): NotificationSetting {
        $settingModel = $this->resolveSettingModel($setting);
        $definition = $this->registry->forSetting($settingModel);

        if (!($definition['supports_template'] ?? false)) {
            throw ValidationException::withMessages([
                'template' => ['Tipe notifikasi ini tidak mendukung kustomisasi template email.'],
            ]);
        }

        $allowedPlaceholders = $definition['allowed_placeholders'] ?? [];
        $normalized = $this->templateRenderer->validateAndNormalize($input, $allowedPlaceholders);

        return DB::transaction(function () use ($settingModel, $normalized, $actorUserId): NotificationSetting {
            $oldValues = ['template_config' => $settingModel->template_config];
            $payload = ['template_config' => $normalized];
            if ($actorUserId !== null) {
                $payload['updated_by'] = $actorUserId;
            }

            $settingModel->update($payload);
            $refreshed = $settingModel->refresh();

            $this->recordConfigurationAudit(
                setting: $refreshed,
                actorId: $actorUserId,
                action: $normalized === null ? 'TEMPLATE_RESET' : 'TEMPLATE_UPDATED',
                oldValues: $oldValues,
                newValues: ['template_config' => $refreshed->template_config],
                description: $normalized === null
                    ? "Mereset konfigurasi template email {$refreshed->name} ke bawaan sistem."
                    : "Memperbarui konfigurasi template email {$refreshed->name}."
            );

            return $refreshed;
        });
    }

    /**
     * Reset custom email template configuration back to system default (template_config = null).
     *
     * @throws ValidationException
     */
    public function resetTemplateConfig(
        NotificationSetting|int $setting,
        ?int $actorUserId = null
    ): NotificationSetting {
        $settingModel = $this->resolveSettingModel($setting);
        $definition = $this->registry->forSetting($settingModel);

        if (!($definition['supports_template'] ?? false)) {
            throw ValidationException::withMessages([
                'template' => ['Tipe notifikasi ini tidak mendukung kustomisasi template email.'],
            ]);
        }

        return DB::transaction(function () use ($settingModel, $actorUserId): NotificationSetting {
            $oldValues = ['template_config' => $settingModel->template_config];
            $payload = ['template_config' => null];
            if ($actorUserId !== null) {
                $payload['updated_by'] = $actorUserId;
            }

            $settingModel->update($payload);
            $refreshed = $settingModel->refresh();

            $this->recordConfigurationAudit(
                setting: $refreshed,
                actorId: $actorUserId,
                action: 'TEMPLATE_RESET',
                oldValues: $oldValues,
                newValues: ['template_config' => null],
                description: "Mereset konfigurasi template email {$refreshed->name} ke bawaan sistem."
            );

            return $refreshed;
        });
    }

    /**
     * Update threshold configuration for a threshold-capable NotificationSetting.
     *
     * @param  array<string, mixed>  $input
     * @throws ValidationException
     */
    public function updateThresholdConfig(
        NotificationSetting|int $setting,
        array $input,
        ?int $actorUserId = null
    ): NotificationSetting {
        $settingModel = $this->resolveSettingModel($setting);
        $definition = $this->registry->forSetting($settingModel);

        if (!($definition['supports_threshold'] ?? false)) {
            throw ValidationException::withMessages([
                'threshold' => ['Tipe notifikasi ini tidak mendukung konfigurasi ambang batas (threshold).'],
            ]);
        }

        $schema = $definition['threshold_schema'] ?? [];
        $errors = [];
        $normalized = [];

        $rawWarning = $input['warning_usage_percent'] ?? ($schema['warning_usage_percent']['default'] ?? 80);
        $rawRecovery = $input['recovery_usage_percent'] ?? ($schema['recovery_usage_percent']['default'] ?? 75);

        if (!is_numeric($rawWarning)) {
            $errors['warning_usage_percent'][] = 'Ambang batas peringatan (warning) wajib berupa angka.';
        } else {
            $warnVal = round((float) $rawWarning, 2);
            $minWarn = (float) ($schema['warning_usage_percent']['min'] ?? 1);
            $maxWarn = (float) ($schema['warning_usage_percent']['max'] ?? 100);
            if ($warnVal < $minWarn || $warnVal > $maxWarn) {
                $errors['warning_usage_percent'][] = "Ambang batas peringatan harus berada di antara {$minWarn}% hingga {$maxWarn}%.";
            } else {
                $normalized['warning_usage_percent'] = $warnVal;
            }
        }

        if (!is_numeric($rawRecovery)) {
            $errors['recovery_usage_percent'][] = 'Ambang batas pemulihan (recovery) wajib berupa angka.';
        } else {
            $recVal = round((float) $rawRecovery, 2);
            $minRec = (float) ($schema['recovery_usage_percent']['min'] ?? 0);
            $maxRec = (float) ($schema['recovery_usage_percent']['max'] ?? 99);
            if ($recVal < $minRec || $recVal > $maxRec) {
                $errors['recovery_usage_percent'][] = "Ambang batas pemulihan harus berada di antara {$minRec}% hingga {$maxRec}%.";
            } else {
                $normalized['recovery_usage_percent'] = $recVal;
            }
        }

        if (
            isset($normalized['warning_usage_percent'], $normalized['recovery_usage_percent'])
            && $normalized['recovery_usage_percent'] >= $normalized['warning_usage_percent']
        ) {
            $errors['recovery_usage_percent'][] = 'Ambang batas pemulihan (recovery) wajib lebih rendah daripada ambang batas peringatan (warning) untuk menjaga histeresis anti-spam.';
        }

        if (!empty($errors)) {
            throw ValidationException::withMessages($errors);
        }

        return DB::transaction(function () use ($settingModel, $normalized, $actorUserId): NotificationSetting {
            $oldValues = ['threshold_config' => $settingModel->threshold_config];
            $payload = ['threshold_config' => $normalized];
            if ($actorUserId !== null) {
                $payload['updated_by'] = $actorUserId;
            }

            $settingModel->update($payload);
            $refreshed = $settingModel->refresh();

            $this->recordConfigurationAudit(
                setting: $refreshed,
                actorId: $actorUserId,
                action: 'THRESHOLD_UPDATED',
                oldValues: $oldValues,
                newValues: ['threshold_config' => $refreshed->threshold_config],
                description: "Memperbarui konfigurasi ambang batas (threshold) {$refreshed->name}."
            );

            return $refreshed;
        });
    }

    /**
     * Normalize a single dynamic recipient entry (string email, associative array, or NotificationRecipient).
     *
     * @return array{id: int|null, name: string, email: string, recipient_type: string, source: string, user_id: int|null, employee_id: int|null}|null
     */
    protected function normalizeDynamicRecipientEntry(
        mixed $item,
        string $recipientType
    ): ?array {
        if (is_string($item)) {
            $email = strtolower(trim($item));
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return null;
            }

            return [
                'id' => null,
                'name' => $email,
                'email' => $email,
                'recipient_type' => $recipientType,
                'source' => 'dynamic',
                'user_id' => null,
                'employee_id' => null,
            ];
        }

        if ($item instanceof NotificationRecipient) {
            $email = strtolower(trim((string) $item->email));
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return null;
            }
            $name = trim((string) $item->name);

            return [
                'id' => $item->id !== null ? (int) $item->id : null,
                'name' => $name !== '' ? $name : $email,
                'email' => $email,
                'recipient_type' => $recipientType,
                'source' => 'dynamic',
                'user_id' => $item->user_id !== null ? (int) $item->user_id : null,
                'employee_id' => $item->employee_id !== null ? (int) $item->employee_id : null,
            ];
        }

        if (is_array($item)) {
            $email = strtolower(trim((string) ($item['email'] ?? '')));
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return null;
            }
            $name = trim((string) ($item['name'] ?? ''));

            return [
                'id' => isset($item['id']) && $item['id'] !== '' ? (int) $item['id'] : null,
                'name' => $name !== '' ? $name : $email,
                'email' => $email,
                'recipient_type' => $recipientType,
                'source' => 'dynamic',
                'user_id' => isset($item['user_id']) && $item['user_id'] !== '' ? (int) $item['user_id'] : null,
                'employee_id' => isset($item['employee_id']) && $item['employee_id'] !== '' ? (int) $item['employee_id'] : null,
            ];
        }

        return null;
    }
}
