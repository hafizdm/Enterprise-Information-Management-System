<?php

namespace App\Services\Notification;

use App\Models\Notification\NotificationDeliveryLog;
use App\Models\Notification\NotificationSetting;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class NotificationTypeRegistry
{
    public const TYPE_PROJECT_REQUEST_SUBMITTED = 'project_request_submitted';
    public const TYPE_SPD_SYNCED_TO_TRAVEL = 'spd_synced_to_travel';
    public const TYPE_REQUEST_APPROVED = 'request_approved';
    public const TYPE_REQUEST_REVISION_REQUESTED = 'request_revision_requested';
    public const TYPE_REQUEST_CANCELLED = 'request_cancelled';
    public const TYPE_RFP_DUE_DATE_REMINDER = 'rfp_due_date_reminder';

    /**
     * Custom runtime definitions registered programmatically (e.g. modular onboarding or isolated tests).
     *
     * @var array<string, array<string, mixed>>
     */
    protected array $customDefinitions = [];

    /**
     * Retrieve all registered notification type definitions keyed by "{module}.{notification_type}.{channel}".
     *
     * @return array<string, array<string, mixed>>
     */
    public function all(): array
    {
        return array_replace($this->builtInDefinitions(), $this->customDefinitions);
    }

    /**
     * Register or override a notification type definition at runtime.
     *
     * @param  array<string, mixed>  $definition
     */
    public function register(array $definition): void
    {
        $module = strtolower(trim((string) ($definition['module'] ?? '')));
        $type = strtolower(trim((string) ($definition['notification_type'] ?? '')));
        $channel = strtolower(trim((string) ($definition['channel'] ?? NotificationSettingService::CHANNEL_EMAIL)));

        if ($module === '' || $type === '' || $channel === '') {
            throw new \InvalidArgumentException('Definisi NotificationTypeRegistry wajib memiliki module, notification_type, dan channel.');
        }

        $compositeKey = $this->makeKey($module, $type, $channel);

        $this->customDefinitions[$compositeKey] = array_merge([
            'key' => "{$module}.{$type}",
            'composite_key' => $compositeKey,
            'module' => $module,
            'module_label' => NotificationSettingService::SUPPORTED_MODULES[$module] ?? strtoupper($module),
            'notification_type' => $type,
            'channel' => $channel,
            'name' => "{$module}.{$type}",
            'description' => null,
            'auto_sync' => false,
            'default_active' => true,
            'supports_manual' => false,
            'supports_schedule' => false,
            'supports_event' => false,
            'supports_threshold' => false,
            'supports_template' => false,
            'allowed_frequencies' => NotificationScheduleCalculator::ALLOWED_FREQUENCIES,
            'default_template' => [
                'subject' => '',
                'intro' => '',
                'outro' => '',
            ],
            'allowed_placeholders' => [],
            'threshold_schema' => [],
        ], $definition, [
            'module' => $module,
            'notification_type' => $type,
            'channel' => $channel,
            'key' => "{$module}.{$type}",
            'composite_key' => $compositeKey,
        ]);
    }

    /**
     * Look up a registered notification type definition.
     *
     * @return array<string, mixed>|null
     */
    public function get(
        string $module,
        string $notificationType,
        string $channel = NotificationSettingService::CHANNEL_EMAIL
    ): ?array {
        $key = $this->makeKey($module, $notificationType, $channel);

        return $this->all()[$key] ?? null;
    }

    /**
     * Check whether a notification type is registered in the catalog.
     */
    public function isRegistered(
        string $module,
        string $notificationType,
        string $channel = NotificationSettingService::CHANNEL_EMAIL
    ): bool {
        return $this->get($module, $notificationType, $channel) !== null;
    }

    /**
     * Look up the registered definition for a NotificationSetting model, or return a safe read-only fallback
     * descriptor for legacy/unregistered database rows so the Admin UI never crashes.
     *
     * @return array<string, mixed>
     */
    public function forSetting(NotificationSetting $setting): array
    {
        $registered = $this->get($setting->module, $setting->notification_type, $setting->channel);
        if ($registered !== null) {
            return $registered;
        }

        return [
            'key' => "{$setting->module}.{$setting->notification_type}",
            'composite_key' => $this->makeKey($setting->module, $setting->notification_type, $setting->channel),
            'module' => $setting->module,
            'module_label' => NotificationSettingService::SUPPORTED_MODULES[$setting->module] ?? strtoupper($setting->module),
            'notification_type' => $setting->notification_type,
            'channel' => $setting->channel,
            'name' => $setting->name,
            'description' => $setting->description,
            'auto_sync' => false,
            'default_active' => true,
            'supports_manual' => true,
            'supports_schedule' => true,
            'supports_event' => false,
            'supports_threshold' => false,
            'supports_template' => false,
            'allowed_frequencies' => NotificationScheduleCalculator::ALLOWED_FREQUENCIES,
            'default_template' => [
                'subject' => '',
                'intro' => '',
                'outro' => '',
            ],
            'allowed_placeholders' => [],
            'threshold_schema' => [],
        ];
    }

    /**
     * Check whether a registered notification type supports a given trigger_type.
     */
    public function supportsTrigger(array $definition, string $triggerType): bool
    {
        return match (strtolower(trim($triggerType))) {
            NotificationDeliveryLog::TRIGGER_MANUAL => (bool) ($definition['supports_manual'] ?? false),
            NotificationDeliveryLog::TRIGGER_SCHEDULED => (bool) ($definition['supports_schedule'] ?? false),
            NotificationDeliveryLog::TRIGGER_EVENT => (bool) ($definition['supports_event'] ?? false),
            NotificationDeliveryLog::TRIGGER_THRESHOLD => (bool) ($definition['supports_threshold'] ?? false),
            default => false,
        };
    }

    /**
     * Idempotently ensure a single registered notification type has its NotificationSetting header row
     * WITHOUT overwriting administrator-configured fields (is_active, template_config, threshold_config, name, description).
     */
    public function ensureSettingForType(
        string $module,
        string $notificationType,
        string $channel = NotificationSettingService::CHANNEL_EMAIL,
        ?int $actorUserId = null
    ): ?NotificationSetting {
        $def = $this->get($module, $notificationType, $channel);
        if ($def === null) {
            return null;
        }

        try {
            return DB::transaction(function () use ($def, $actorUserId): NotificationSetting {
                $existing = NotificationSetting::query()
                    ->forType($def['module'], $def['notification_type'], $def['channel'])
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    return $existing;
                }

                return NotificationSetting::create([
                    'module' => $def['module'],
                    'notification_type' => $def['notification_type'],
                    'channel' => $def['channel'],
                    'name' => $def['name'],
                    'description' => $def['description'],
                    'is_active' => (bool) ($def['default_active'] ?? false),
                    'created_by' => $actorUserId,
                    'updated_by' => $actorUserId,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            return NotificationSetting::query()
                ->forType($def['module'], $def['notification_type'], $def['channel'])
                ->first();
        }
    }

    /**
     * Idempotently ensure database header rows exist for all auto-synced definitions
     * WITHOUT overwriting administrator-configured fields (is_active, template_config, threshold_config, name, description).
     */
    public function syncRegisteredSettings(?int $actorUserId = null): void
    {
        foreach ($this->all() as $def) {
            if (!($def['auto_sync'] ?? false)) {
                continue;
            }

            $this->ensureSettingForType(
                $def['module'],
                $def['notification_type'],
                $def['channel'],
                $actorUserId
            );
        }
    }

    public function makeKey(string $module, string $notificationType, string $channel = 'email'): string
    {
        return strtolower(trim($module)) . '.' . strtolower(trim($notificationType)) . '.' . strtolower(trim($channel));
    }

    /**
     * Built-in EIMS internal notification catalog definitions.
     *
     * @return array<string, array<string, mixed>>
     */
    protected function builtInDefinitions(): array
    {
        $vorKey = $this->makeKey(
            NotificationSettingService::MODULE_TRAVEL,
            NotificationSettingService::TYPE_OUTSTANDING_REPORT,
            NotificationSettingService::CHANNEL_EMAIL
        );

        $creditWarningKey = $this->makeKey(
            NotificationSettingService::MODULE_FINANCE,
            'credit_limit_warning',
            NotificationSettingService::CHANNEL_EMAIL
        );
        $rfpDueReminderKey = $this->makeKey(
            NotificationSettingService::MODULE_FINANCE,
            self::TYPE_RFP_DUE_DATE_REMINDER,
            NotificationSettingService::CHANNEL_EMAIL
        );

        $projectSubmittedKey = $this->makeKey(
            NotificationSettingService::MODULE_TRAVEL,
            self::TYPE_PROJECT_REQUEST_SUBMITTED,
            NotificationSettingService::CHANNEL_EMAIL
        );

        $spdSyncedKey = $this->makeKey(
            NotificationSettingService::MODULE_TRAVEL,
            self::TYPE_SPD_SYNCED_TO_TRAVEL,
            NotificationSettingService::CHANNEL_EMAIL
        );

        $requestApprovedKey = $this->makeKey(
            NotificationSettingService::MODULE_TRAVEL,
            self::TYPE_REQUEST_APPROVED,
            NotificationSettingService::CHANNEL_EMAIL
        );

        $requestRevisionKey = $this->makeKey(
            NotificationSettingService::MODULE_TRAVEL,
            self::TYPE_REQUEST_REVISION_REQUESTED,
            NotificationSettingService::CHANNEL_EMAIL
        );

        $requestCancelledKey = $this->makeKey(
            NotificationSettingService::MODULE_TRAVEL,
            self::TYPE_REQUEST_CANCELLED,
            NotificationSettingService::CHANNEL_EMAIL
        );

        return [
            $vorKey => [
                'key' => 'travel.outstanding_report',
                'composite_key' => $vorKey,
                'module' => NotificationSettingService::MODULE_TRAVEL,
                'module_label' => 'Travel Management',
                'notification_type' => NotificationSettingService::TYPE_OUTSTANDING_REPORT,
                'channel' => NotificationSettingService::CHANNEL_EMAIL,
                'name' => 'Vendor Outstanding Report Email Notification',
                'description' => 'Pengiriman laporan Vendor Outstanding (RFP Unpaid) secara manual maupun terjadwal.',
                'auto_sync' => true,
                'default_active' => true,
                'supports_manual' => true,
                'supports_schedule' => true,
                'supports_event' => false,
                'supports_threshold' => false,
                'supports_template' => true,
                'allowed_frequencies' => [
                    NotificationScheduleCalculator::FREQ_DAILY,
                    NotificationScheduleCalculator::FREQ_WEEKLY,
                    NotificationScheduleCalculator::FREQ_BIWEEKLY,
                    NotificationScheduleCalculator::FREQ_MONTHLY,
                ],
                'default_template' => [
                    'subject' => '[EIMS] Vendor Outstanding Report — PT Rapid Infrastruktur Indonesia ({{report_date}})',
                    'intro' => 'Berikut kami sampaikan Vendor Outstanding Report (tagihan RFP berstatus UNPAID) dari sistem EIMS — PT Rapid Infrastruktur Indonesia dalam bentuk lampiran dokumen PDF.',
                    'outro' => 'Rincian lengkap rekapitulasi per vendor serta daftar dokumen RFP berstatus UNPAID terlampir pada file PDF email ini.',
                ],
                'allowed_placeholders' => [
                    'report_date' => 'Tanggal laporan WIB (dd/mm/yyyy)',
                    'exported_at' => 'Timestamp pembuatan PDF WIB',
                    'trigger_label' => 'Label metode pengiriman (Manual / Terjadwal)',
                    'unpaid_rfp_count' => 'Jumlah dokumen RFP berstatus UNPAID',
                    'vendor_count' => 'Jumlah vendor yang memiliki outstanding',
                    'total_dpp' => 'Total Outstanding DPP (Rp)',
                    'total_vat' => 'Total Outstanding VAT (Rp)',
                    'total_outstanding' => 'Total Outstanding Payables (Rp)',
                    'period_display' => 'Rentang periode laporan',
                    'vendor_display' => 'Filter vendor yang dipilih',
                    'aging_bucket_label' => 'Label bucket aging laporan',
                ],
                'threshold_schema' => [],
            ],
            $projectSubmittedKey => [
                'key' => 'travel.' . self::TYPE_PROJECT_REQUEST_SUBMITTED,
                'composite_key' => $projectSubmittedKey,
                'module' => NotificationSettingService::MODULE_TRAVEL,
                'module_label' => 'Travel Management',
                'notification_type' => self::TYPE_PROJECT_REQUEST_SUBMITTED,
                'channel' => NotificationSettingService::CHANNEL_EMAIL,
                'name' => 'Project Travel Request Submitted Notification',
                'description' => 'Notifikasi otomatis ke HR/GA HO saat pengajuan perjalanan proyek (Project Travel Request) baru dikirim.',
                'auto_sync' => true,
                'default_active' => false,
                'supports_manual' => false,
                'supports_schedule' => false,
                'supports_event' => true,
                'supports_threshold' => false,
                'supports_template' => true,
                'allowed_frequencies' => [],
                'default_template' => [
                    'subject' => '[EIMS] Pengajuan Project Travel Baru: {{request_number}} ({{project_name}})',
                    'intro' => 'Pengajuan perjalanan proyek baru dengan nomor {{request_number}} telah dikirim oleh {{creator_name}} untuk proyek {{project_name}} dan menunggu peninjauan HR/GA HO.',
                    'outro' => 'Silakan buka menu Travel Requests pada aplikasi EIMS untuk memeriksa rincian peserta serta memproses persetujuan.',
                ],
                'allowed_placeholders' => [
                    'request_number' => 'Nomor dokumen Travel Request',
                    'project_name' => 'Nama proyek terkait',
                    'cost_center' => 'Kode cost center proyek',
                    'travel_category' => 'Kategori perjalanan (Domestik / Internasional)',
                    'origin' => 'Kota keberangkatan',
                    'destination' => 'Kota tujuan',
                    'departure_date' => 'Tanggal keberangkatan',
                    'return_date' => 'Tanggal kembali (jika PP)',
                    'passenger_count' => 'Jumlah peserta / penumpang',
                    'services_summary' => 'Ringkasan kebutuhan layanan perjalanan',
                    'creator_name' => 'Nama pemohon (Site HR/GA)',
                    'submitted_at' => 'Waktu pengiriman pengajuan (WIB)',
                ],
                'threshold_schema' => [],
            ],
            $spdSyncedKey => [
                'key' => 'travel.' . self::TYPE_SPD_SYNCED_TO_TRAVEL,
                'composite_key' => $spdSyncedKey,
                'module' => NotificationSettingService::MODULE_TRAVEL,
                'module_label' => 'Travel Management',
                'notification_type' => self::TYPE_SPD_SYNCED_TO_TRAVEL,
                'channel' => NotificationSettingService::CHANNEL_EMAIL,
                'name' => 'Approved SPD Synced to Travel Queue Notification',
                'description' => 'Notifikasi otomatis ke HR/GA HO saat dokumen SPD berstatus Approved berhasil disinkronkan menjadi Travel Request baru.',
                'auto_sync' => true,
                'default_active' => false,
                'supports_manual' => false,
                'supports_schedule' => false,
                'supports_event' => true,
                'supports_threshold' => false,
                'supports_template' => true,
                'allowed_frequencies' => [],
                'default_template' => [
                    'subject' => '[EIMS] SPD Approved Masuk Antrean Travel: {{request_number}} ({{spd_number}})',
                    'intro' => 'Dokumen SPD {{spd_number}} atas nama {{traveler_name}} (Proyek {{project_name}}) telah disetujui penuh dan disinkronkan otomatis menjadi Travel Request {{request_number}}.',
                    'outro' => 'Silakan tindak lanjuti proses peninjauan dan pemesanan perjalanan melalui antrean Travel Requests di EIMS.',
                ],
                'allowed_placeholders' => [
                    'request_number' => 'Nomor dokumen Travel Request hasil sinkronisasi',
                    'spd_number' => 'Nomor dokumen SPD asal',
                    'project_name' => 'Nama proyek terkait',
                    'traveler_name' => 'Nama karyawan pelaku perjalanan',
                    'origin' => 'Kota keberangkatan',
                    'destination' => 'Kota tujuan',
                    'departure_date' => 'Tanggal keberangkatan',
                    'return_date' => 'Tanggal kembali (jika PP)',
                    'services_summary' => 'Ringkasan kebutuhan layanan perjalanan',
                    'synced_at' => 'Waktu sinkronisasi otomatis (WIB)',
                ],
                'threshold_schema' => [],
            ],
            $requestApprovedKey => [
                'key' => 'travel.' . self::TYPE_REQUEST_APPROVED,
                'composite_key' => $requestApprovedKey,
                'module' => NotificationSettingService::MODULE_TRAVEL,
                'module_label' => 'Travel Management',
                'notification_type' => self::TYPE_REQUEST_APPROVED,
                'channel' => NotificationSettingService::CHANNEL_EMAIL,
                'name' => 'Travel Request Approved Notification',
                'description' => 'Notifikasi otomatis kepada Requestor (TO ditentukan otomatis oleh sistem dari email Employee Requestor) saat Travel Request disetujui oleh HR/GA HO.',
                'auto_sync' => true,
                'default_active' => false,
                'supports_manual' => false,
                'supports_schedule' => false,
                'supports_event' => true,
                'supports_threshold' => false,
                'supports_template' => true,
                'allowed_frequencies' => [],
                'default_template' => [
                    'subject' => '[EIMS] Travel Request Disetujui: {{request_number}}',
                    'intro' => 'Permintaan perjalanan {{request_number}} ({{source_type_label}} — Proyek {{project_name}}) telah disetujui oleh {{approved_by}} pada {{approved_at}}.',
                    'outro' => 'Tim HR/GA HO akan melanjutkan proses permintaan penawaran dan pemesanan kepada vendor perjalanan.',
                ],
                'allowed_placeholders' => [
                    'request_number' => 'Nomor dokumen Travel Request',
                    'source_type_label' => 'Jalur pengajuan (Project Travel / SPD Travel)',
                    'spd_number' => 'Nomor dokumen SPD (jika jalur SPD)',
                    'project_name' => 'Nama proyek terkait',
                    'origin' => 'Kota keberangkatan',
                    'destination' => 'Kota tujuan',
                    'departure_date' => 'Tanggal keberangkatan',
                    'return_date' => 'Tanggal kembali (jika PP)',
                    'approved_by' => 'Nama penyetuju (HR/GA HO)',
                    'approved_at' => 'Waktu persetujuan (WIB)',
                ],
                'threshold_schema' => [],
            ],
            $requestRevisionKey => [
                'key' => 'travel.' . self::TYPE_REQUEST_REVISION_REQUESTED,
                'composite_key' => $requestRevisionKey,
                'module' => NotificationSettingService::MODULE_TRAVEL,
                'module_label' => 'Travel Management',
                'notification_type' => self::TYPE_REQUEST_REVISION_REQUESTED,
                'channel' => NotificationSettingService::CHANNEL_EMAIL,
                'name' => 'Travel Request Revision Requested Notification',
                'description' => 'Notifikasi otomatis kepada Requestor (TO ditentukan otomatis oleh sistem dari email Employee Requestor) saat HR/GA HO mengirimkan catatan permintaan revisi.',
                'auto_sync' => true,
                'default_active' => false,
                'supports_manual' => false,
                'supports_schedule' => false,
                'supports_event' => true,
                'supports_threshold' => false,
                'supports_template' => true,
                'allowed_frequencies' => [],
                'default_template' => [
                    'subject' => '[EIMS] Permintaan Revisi Travel Request: {{request_number}}',
                    'intro' => 'Permintaan perjalanan {{request_number}} ({{project_name}}) memerlukan perbaikan data sesuai tinjauan {{reviewed_by}} pada {{reviewed_at}}.',
                    'outro' => 'Mohon segera menindaklanjuti catatan revisi yang tertera pada ringkasan di atas melalui sistem EIMS.',
                ],
                'allowed_placeholders' => [
                    'request_number' => 'Nomor dokumen Travel Request',
                    'source_type_label' => 'Jalur pengajuan (Project Travel / SPD Travel)',
                    'project_name' => 'Nama proyek terkait',
                    'revision_notes' => 'Catatan perbaikan dari HR/GA HO',
                    'revision_sequence' => 'Urutan revisi ke-N pada dokumen',
                    'reviewed_by' => 'Nama pemeriksa (HR/GA HO)',
                    'reviewed_at' => 'Waktu pengiriman catatan revisi (WIB)',
                ],
                'threshold_schema' => [],
            ],
            $requestCancelledKey => [
                'key' => 'travel.' . self::TYPE_REQUEST_CANCELLED,
                'composite_key' => $requestCancelledKey,
                'module' => NotificationSettingService::MODULE_TRAVEL,
                'module_label' => 'Travel Management',
                'notification_type' => self::TYPE_REQUEST_CANCELLED,
                'channel' => NotificationSettingService::CHANNEL_EMAIL,
                'name' => 'Travel Request Cancelled Notification',
                'description' => 'Notifikasi otomatis kepada Requestor (TO ditentukan otomatis oleh sistem dari email Employee Requestor) saat Travel Request dibatalkan.',
                'auto_sync' => true,
                'default_active' => false,
                'supports_manual' => false,
                'supports_schedule' => false,
                'supports_event' => true,
                'supports_threshold' => false,
                'supports_template' => true,
                'allowed_frequencies' => [],
                'default_template' => [
                    'subject' => '[EIMS] Travel Request Dibatalkan: {{request_number}}',
                    'intro' => 'Permintaan perjalanan {{request_number}} ({{source_type_label}} — Proyek {{project_name}}) telah dibatalkan oleh {{cancelled_by}} pada {{cancelled_at}}.',
                    'outro' => 'Apabila perjalanan masih diperlukan, silakan berkoordinasi dengan tim HR/GA untuk pengajuan baru.',
                ],
                'allowed_placeholders' => [
                    'request_number' => 'Nomor dokumen Travel Request',
                    'source_type_label' => 'Jalur pengajuan (Project Travel / SPD Travel)',
                    'spd_number' => 'Nomor dokumen SPD (jika jalur SPD)',
                    'project_name' => 'Nama proyek terkait',
                    'origin' => 'Kota keberangkatan',
                    'destination' => 'Kota tujuan',
                    'departure_date' => 'Tanggal keberangkatan',
                    'cancellation_reason' => 'Alasan pembatalan permintaan perjalanan',
                    'cancelled_by' => 'Nama aktor yang membatalkan',
                    'cancelled_at' => 'Waktu pembatalan (WIB)',
                ],
                'threshold_schema' => [],
            ],
            $creditWarningKey => [
                'key' => 'finance.credit_limit_warning',
                'composite_key' => $creditWarningKey,
                'module' => NotificationSettingService::MODULE_FINANCE,
                'module_label' => 'Finance & Accounting',
                'notification_type' => 'credit_limit_warning',
                'channel' => NotificationSettingService::CHANNEL_EMAIL,
                'name' => 'Vendor Credit Limit Threshold Warning',
                'description' => 'Peringatan otomatis berbasis episode ketika pemakaian fasilitas kredit vendor melampaui ambang batas peringatan.',
                'auto_sync' => true,
                'default_active' => false,
                'supports_manual' => false,
                'supports_schedule' => false,
                'supports_event' => false,
                'supports_threshold' => true,
                'supports_template' => true,
                'allowed_frequencies' => [],
                'default_template' => [
                    'subject' => '[EIMS] Peringatan Credit Limit Vendor: {{vendor_name}} ({{usage_percentage}}%)',
                    'intro' => 'Pemakaian fasilitas kredit vendor {{vendor_name}} telah mencapai {{usage_percentage}}% (melampaui batas peringatan {{warning_threshold}}%) pada Episode #{{episode_number}}.',
                    'outro' => 'Mohon tim Finance dan Travel Management menindaklanjuti penyelesaian tagihan RFP terkait atau melakukan evaluasi batas kredit vendor.',
                ],
                'allowed_placeholders' => [
                    'vendor_name' => 'Nama vendor travel',
                    'vendor_code' => 'Kode vendor',
                    'credit_limit' => 'Plafon batas kredit (Rp)',
                    'used_credit' => 'Kredit terpakai / RFP Unpaid (Rp)',
                    'reserved_credit' => 'Kredit tereservasi / Booking aktif (Rp)',
                    'available_credit' => 'Sisa kredit tersedia (Rp)',
                    'usage_percentage' => 'Persentase pemakaian kredit (%)',
                    'warning_threshold' => 'Persentase ambang batas peringatan (%)',
                    'episode_number' => 'Nomor episode pelanggaran',
                    'evaluated_at' => 'Waktu evaluasi dalam WIB',
                ],
                'threshold_schema' => [
                    'warning_usage_percent' => [
                        'label' => 'Ambang Batas Peringatan / Warning (%)',
                        'default' => 80,
                        'min' => 1,
                        'max' => 100,
                    ],
                    'recovery_usage_percent' => [
                        'label' => 'Ambang Batas Pemulihan / Recovery (%)',
                        'default' => 75,
                        'min' => 0,
                        'max' => 99,
                    ],
                ],
            ],
            $rfpDueReminderKey => [
                'key' => 'finance.' . self::TYPE_RFP_DUE_DATE_REMINDER,
                'composite_key' => $rfpDueReminderKey,
                'module' => NotificationSettingService::MODULE_FINANCE,
                'module_label' => 'Finance & Accounting',
                'notification_type' => self::TYPE_RFP_DUE_DATE_REMINDER,
                'channel' => NotificationSettingService::CHANNEL_EMAIL,
                'name' => 'RFP Due Date Reminder',
                'description' => 'Pengingat otomatis tagihan RFP berstatus UNPAID yang sudah melewati atau mendekati tanggal jatuh tempo (Harian, Mingguan, atau Bulanan).',
                'auto_sync' => true,
                'default_active' => false,
                'supports_manual' => false,
                'supports_schedule' => true,
                'supports_event' => false,
                'supports_threshold' => false,
                'supports_template' => true,
                'allowed_frequencies' => [
                    NotificationScheduleCalculator::FREQ_DAILY,
                    NotificationScheduleCalculator::FREQ_WEEKLY,
                    NotificationScheduleCalculator::FREQ_MONTHLY,
                ],
                'default_template' => [
                    'subject' => '[EIMS] {{reminder_title}} — {{report_date}} ({{total_rfp_count}} Tagihan)',
                    'intro' => 'Berikut ringkasan {{period_label}} tagihan RFP berstatus UNPAID yang telah melewati atau mendekati tanggal jatuh tempo (per {{report_date}} WIB).',
                    'outro' => 'Mohon tim Finance meninjau dan memproses pembayaran sesuai prioritas jatuh tempo melalui menu Finance Monitoring RFP.',
                ],
                'allowed_placeholders' => [
                    'reminder_title' => 'Judul pengingat sesuai frekuensi (Daily / Weekly / Monthly RFP Payment Reminder)',
                    'period_label' => 'Label periode rekap sesuai frekuensi',
                    'report_date' => 'Tanggal evaluasi laporan WIB (dd/mm/yyyy)',
                    'upcoming_days' => 'Rentang hari kategori Upcoming untuk jadwal harian (H+1 s/d H+N)',
                    'total_rfp_count' => 'Total seluruh RFP dalam digest',
                    'total_amount_display' => 'Total nominal seluruh tagihan dalam digest (Rp)',
                    'overdue_count' => 'Jumlah RFP Overdue',
                    'overdue_amount_display' => 'Total nominal RFP Overdue (Rp)',
                    'due_today_count' => 'Jumlah RFP Due Today (jadwal harian)',
                    'due_today_amount_display' => 'Total nominal RFP Due Today (Rp)',
                    'upcoming_count' => 'Jumlah RFP Upcoming / Due This Week / Due This Month',
                    'upcoming_amount_display' => 'Total nominal RFP Upcoming / Due This Week / Due This Month (Rp)',
                ],
                'threshold_schema' => [],
            ],
        ];
    }
}
