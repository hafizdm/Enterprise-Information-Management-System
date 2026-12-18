<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Notification\NotificationRecipient;
use App\Models\Notification\NotificationSetting;
use App\Services\Notification\NotificationScheduleCalculator;
use App\Services\Notification\NotificationSettingService;
use App\Services\Notification\NotificationTypeRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationSettingController extends Controller
{
    public function __construct(
        protected NotificationSettingService $notificationService
    ) {}

    /**
     * Display centralized Notification Settings across supported EIMS modules (System Administrator only).
     */
    public function index(Request $request): View
    {
        $this->authorizeAdmin($request, 'notification-setting.view');

        // Idempotently sync auto-registered notification settings (including Travel Outstanding Report)
        $this->notificationService->registry()->syncRegisteredSettings((int) $request->user()->id);

        $selectedModule = strtolower(trim((string) $request->query('module', '')));
        $supportedModules = NotificationSettingService::SUPPORTED_MODULES;
        if ($selectedModule !== '' && !array_key_exists($selectedModule, $supportedModules)) {
            $selectedModule = '';
        }

        $search = trim((string) $request->query('search', ''));

        $allowedPerPage = [10, 25, 50, 100];
        $perPage = (int) $request->query('per_page', 10);
        if (!in_array($perPage, $allowedPerPage, true)) {
            $perPage = 10;
        }

        $hiddenDynamicRequestorTypes = [
            NotificationTypeRegistry::TYPE_REQUEST_APPROVED,
            NotificationTypeRegistry::TYPE_REQUEST_CANCELLED,
            NotificationTypeRegistry::TYPE_REQUEST_REVISION_REQUESTED,
        ];

        $query = NotificationSetting::query()
            ->whereNotIn('notification_type', $hiddenDynamicRequestorTypes)
            ->with(['schedule', 'updater'])
            ->withCount([
                'toRecipients as active_to_count',
                'ccRecipients as active_cc_count',
            ]);

        if ($selectedModule !== '') {
            $query->where('module', $selectedModule);
        }

        if ($search !== '') {
            $query->where(function ($sub) use ($search) {
                $sub->where('name', 'like', '%' . $search . '%')
                    ->orWhere('description', 'like', '%' . $search . '%')
                    ->orWhere('module', 'like', '%' . $search . '%');
            });
        }

        $settings = $query->orderBy('module', 'asc')
            ->orderBy('name', 'asc')
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.notification_settings.index', [
            'settings' => $settings,
            'supportedModules' => $supportedModules,
            'selectedModule' => $selectedModule,
            'search' => $search,
            'perPage' => $perPage,
            'allowedPerPage' => $allowedPerPage,
            'canManage' => (bool) $request->user()?->can('notification-setting.manage'),
        ]);
    }

    /**
     * Display and manage a specific NotificationSetting (master toggle, TO/CC recipients, schedule, recent audits).
     */
    public function show(Request $request, NotificationSetting $setting): View
    {
        $this->authorizeAdmin($request, 'notification-setting.view');

        $recipients = $this->notificationService->listRecipients($setting)
            ->load(['creator', 'updater', 'employee', 'user']);

        $schedule = $setting->schedule?->load(['creator', 'updater']);

        $resolved = $this->notificationService->resolveRecipients(
            $setting->module,
            $setting->notification_type,
            $setting->channel
        );

        $calculator = $this->notificationService->scheduleCalculator();
        $scheduleSummary = $schedule ? $calculator->describeSchedule($schedule) : null;
        $nextRunLocal = ($schedule && $schedule->is_active) ? $schedule->nextRunAtInScheduleTimezone() : null;
        $lastRunLocal = $schedule ? $schedule->lastRunAtInScheduleTimezone() : null;
        $scheduleTimezone = $schedule?->timezone ?: NotificationScheduleCalculator::DEFAULT_TIMEZONE;

        $internalEmployees = Employee::query()
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->orderBy('full_name')
            ->get(['id', 'nik', 'full_name', 'email']);

        $recentAudits = $setting->auditLogs()
            ->with('actor.employee')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $definition = $this->notificationService->registry()->forSetting($setting);

        return view('admin.notification_settings.show', [
            'setting' => $setting,
            'definition' => $definition,
            'supportedModules' => NotificationSettingService::SUPPORTED_MODULES,
            'recipients' => $recipients,
            'schedule' => $schedule,
            'resolved' => $resolved,
            'scheduleSummary' => $scheduleSummary,
            'nextRunLocal' => $nextRunLocal,
            'lastRunLocal' => $lastRunLocal,
            'scheduleTimezone' => $scheduleTimezone,
            'internalEmployees' => $internalEmployees,
            'dayOfWeekOptions' => NotificationScheduleCalculator::DAY_OF_WEEK_LABELS,
            'ordinalOptions' => NotificationScheduleCalculator::ORDINAL_LABELS,
            'recentAudits' => $recentAudits,
            'canManage' => (bool) $request->user()?->can('notification-setting.manage'),
        ]);
    }

    /**
     * Activate or deactivate master NotificationSetting.is_active.
     */
    public function toggleMaster(Request $request, NotificationSetting $setting): RedirectResponse
    {
        $this->authorizeAdmin($request, 'notification-setting.manage');

        $nextActive = $request->has('is_active')
            ? $request->boolean('is_active')
            : !$setting->is_active;

        $updated = $this->notificationService->setSettingActive(
            $setting,
            $nextActive,
            (int) $request->user()->id
        );

        $statusText = $updated->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->back()
            ->with('success', "Master notifikasi '{$updated->name}' berhasil {$statusText}.");
    }

    /**
     * Add a TO or CC recipient to a NotificationSetting.
     */
    public function storeRecipient(Request $request, NotificationSetting $setting): RedirectResponse
    {
        $this->authorizeAdmin($request, 'notification-setting.manage');

        $recipient = $this->notificationService->addRecipient($setting, [
            'recipient_type' => $request->input('recipient_type'),
            'name' => $request->input('name'),
            'email' => $request->input('email'),
            'user_id' => $request->input('user_id'),
            'employee_id' => $request->input('employee_id'),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
            'notes' => $request->input('notes'),
        ], (int) $request->user()->id);

        $typeBadge = strtoupper($recipient->recipient_type);

        return redirect()
            ->route('admin.notification-settings.show', $setting)
            ->with('success', "Penerima {$typeBadge} ({$recipient->email}) berhasil ditambahkan.");
    }

    /**
     * Update an existing recipient belonging to the NotificationSetting.
     */
    public function updateRecipient(Request $request, NotificationSetting $setting, NotificationRecipient $recipient): RedirectResponse
    {
        $this->authorizeAdmin($request, 'notification-setting.manage');
        abort_if((int) $recipient->notification_setting_id !== (int) $setting->id, 404);

        $payload = [
            'recipient_type' => $request->input('recipient_type', $recipient->recipient_type),
            'name' => $request->input('name', $recipient->name),
            'email' => $request->input('email', $recipient->email),
            'notes' => $request->has('notes') ? $request->input('notes') : $recipient->notes,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $recipient->is_active,
        ];

        if ($request->has('user_id')) {
            $payload['user_id'] = $request->input('user_id');
        }
        if ($request->has('employee_id')) {
            $payload['employee_id'] = $request->input('employee_id');
        }

        $updated = $this->notificationService->updateRecipient($recipient, $payload, (int) $request->user()->id);

        return redirect()
            ->route('admin.notification-settings.show', $setting)
            ->with('success', "Data penerima {$updated->email} berhasil diperbarui.");
    }

    /**
     * Toggle active status of a recipient.
     */
    public function toggleRecipient(Request $request, NotificationSetting $setting, NotificationRecipient $recipient): RedirectResponse
    {
        $this->authorizeAdmin($request, 'notification-setting.manage');
        abort_if((int) $recipient->notification_setting_id !== (int) $setting->id, 404);

        $explicitState = $request->has('is_active') ? $request->boolean('is_active') : null;
        $updated = $this->notificationService->toggleRecipientActive($recipient, $explicitState, (int) $request->user()->id);
        $statusText = $updated->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('admin.notification-settings.show', $setting)
            ->with('success', "Penerima {$updated->email} berhasil {$statusText}.");
    }

    /**
     * Delete a recipient belonging to the NotificationSetting (audited, preserves historical delivery snapshots).
     */
    public function destroyRecipient(Request $request, NotificationSetting $setting, NotificationRecipient $recipient): RedirectResponse
    {
        $this->authorizeAdmin($request, 'notification-setting.manage');
        abort_if((int) $recipient->notification_setting_id !== (int) $setting->id, 404);

        $email = $recipient->email;
        $this->notificationService->deleteRecipient($recipient, (int) $request->user()->id);

        return redirect()
            ->route('admin.notification-settings.show', $setting)
            ->with('success', "Penerima {$email} berhasil dihapus dari konfigurasi.");
    }

    /**
     * Create or update schedule configuration for the NotificationSetting.
     */
    public function updateSchedule(Request $request, NotificationSetting $setting): RedirectResponse
    {
        $this->authorizeAdmin($request, 'notification-setting.manage');

        $frequencyType = strtolower(trim((string) $request->input('frequency_type', '')));
        $schedulePayload = [
            'frequency_type' => $frequencyType,
            'time_of_day' => $request->input('time_of_day'),
            'timezone' => $request->input('timezone', NotificationScheduleCalculator::DEFAULT_TIMEZONE),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
            'send_when_empty' => $request->has('send_when_empty') ? $request->boolean('send_when_empty') : false,
        ];

        if ($frequencyType === NotificationScheduleCalculator::FREQ_WEEKLY) {
            $schedulePayload['day_of_week'] = $request->input('day_of_week');
        } elseif ($frequencyType === NotificationScheduleCalculator::FREQ_BIWEEKLY) {
            $schedulePayload['anchor_date'] = $request->input('anchor_date');
            if (!$request->boolean('_from_schedule_form') && $request->filled('day_of_week')) {
                $schedulePayload['day_of_week'] = $request->input('day_of_week');
            }
        } elseif ($frequencyType === NotificationScheduleCalculator::FREQ_MONTHLY) {
            $schedulePayload['monthly_type'] = $request->input('monthly_type');
            $schedulePayload['day_of_month'] = $request->input('day_of_month');
            $schedulePayload['monthly_week_ordinal'] = $request->input('monthly_week_ordinal');
            $schedulePayload['monthly_day_of_week'] = $request->input('monthly_day_of_week');
        }

        $this->notificationService->upsertSchedule($setting, $schedulePayload, (int) $request->user()->id);

        return redirect()
            ->route('admin.notification-settings.show', $setting)
            ->with('success', 'Konfigurasi jadwal pengiriman otomatis berhasil disimpan.');
    }

    /**
     * Toggle active status of a NotificationSetting's schedule.
     */
    public function toggleSchedule(Request $request, NotificationSetting $setting): RedirectResponse
    {
        $this->authorizeAdmin($request, 'notification-setting.manage');

        $schedule = $setting->schedule;
        if (!$schedule) {
            return redirect()
                ->route('admin.notification-settings.show', $setting)
                ->with('error', 'Konfigurasi jadwal belum diatur. Silakan simpan pengaturan jadwal terlebih dahulu.');
        }

        $explicitState = $request->has('is_active') ? $request->boolean('is_active') : null;
        $updated = $this->notificationService->toggleScheduleActive($schedule, $explicitState, (int) $request->user()->id);
        $statusText = $updated->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('admin.notification-settings.show', $setting)
            ->with('success', "Jadwal pengiriman otomatis berhasil {$statusText}.");
    }

    /**
     * Save configurable email template (Subject, Intro, Outro) for a template-capable NotificationSetting.
     */
    public function updateTemplate(Request $request, NotificationSetting $setting): RedirectResponse
    {
        $this->authorizeAdmin($request, 'notification-setting.manage');

        $this->notificationService->updateTemplateConfig($setting, [
            'subject' => $request->input('subject'),
            'intro' => $request->input('intro'),
            'outro' => $request->input('outro'),
        ], (int) $request->user()->id);

        return redirect()
            ->route('admin.notification-settings.show', $setting)
            ->with('success', 'Konfigurasi template email berhasil disimpan.');
    }

    /**
     * Reset email template back to the registered system default (template_config = null).
     */
    public function resetTemplate(Request $request, NotificationSetting $setting): RedirectResponse
    {
        $this->authorizeAdmin($request, 'notification-setting.manage');

        $this->notificationService->resetTemplateConfig($setting, (int) $request->user()->id);

        return redirect()
            ->route('admin.notification-settings.show', $setting)
            ->with('success', 'Template email berhasil dikembalikan ke bawaan sistem.');
    }

    /**
     * Save threshold configuration (warning & recovery percentages) for a threshold-capable NotificationSetting.
     */
    public function updateThreshold(Request $request, NotificationSetting $setting): RedirectResponse
    {
        $this->authorizeAdmin($request, 'notification-setting.manage');

        $this->notificationService->updateThresholdConfig($setting, [
            'warning_usage_percent' => $request->input('warning_usage_percent'),
            'recovery_usage_percent' => $request->input('recovery_usage_percent'),
        ], (int) $request->user()->id);

        return redirect()
            ->route('admin.notification-settings.show', $setting)
            ->with('success', 'Konfigurasi ambang batas (threshold) berhasil disimpan.');
    }

    protected function authorizeAdmin(Request $request, string $permission): void
    {
        $user = $request->user();
        abort_unless(
            $user !== null && $user->hasRole('System Administrator') && $user->can($permission),
            403
        );
    }
}
