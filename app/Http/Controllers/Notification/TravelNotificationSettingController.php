<?php

namespace App\Http\Controllers\Notification;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Notification\NotificationRecipient;
use App\Services\Notification\NotificationScheduleCalculator;
use App\Services\Notification\NotificationSettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TravelNotificationSettingController extends Controller
{
    public function __construct(
        protected NotificationSettingService $notificationService
    ) {}

    /**
     * Legacy route: redirect System Administrator to centralized Notification Settings.
     */
    public function index(Request $request): RedirectResponse
    {
        abort_unless(
            (bool) $request->user()?->hasRole('System Administrator') && (bool) $request->user()?->can('notification-setting.view'),
            403
        );

        $setting = $this->notificationService->ensureTravelOutstandingReportSetting((int) $request->user()->id);

        return redirect()->route('admin.notification-settings.show', $setting);
    }

    /**
     * Add a new TO or CC email recipient (internal, external, or shared mailbox).
     */
    public function storeRecipient(Request $request): RedirectResponse
    {
        abort_unless((bool) $request->user()?->hasRole('System Administrator') && (bool) $request->user()?->can('notification-setting.manage'), 403);

        $actorId = (int) $request->user()->id;
        $setting = $this->notificationService->ensureTravelOutstandingReportSetting($actorId);

        $recipient = $this->notificationService->addRecipient($setting, [
            'recipient_type' => $request->input('recipient_type'),
            'name' => $request->input('name'),
            'email' => $request->input('email'),
            'user_id' => $request->input('user_id'),
            'employee_id' => $request->input('employee_id'),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
            'notes' => $request->input('notes'),
        ], $actorId);

        $typeBadge = strtoupper($recipient->recipient_type);

        return redirect()
            ->route('notification-settings.travel.recipients.index')
            ->with('success', "Penerima {$typeBadge} ({$recipient->email}) berhasil ditambahkan.");
    }

    /**
     * Update an existing recipient's name, email, recipient_type, notes, or active status.
     */
    public function updateRecipient(Request $request, NotificationRecipient $recipient): RedirectResponse
    {
        abort_unless((bool) $request->user()?->hasRole('System Administrator') && (bool) $request->user()?->can('notification-setting.manage'), 403);

        $this->assertBelongsToTravelSetting($recipient);
        $actorId = (int) $request->user()->id;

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

        $updated = $this->notificationService->updateRecipient($recipient, $payload, $actorId);

        return redirect()
            ->route('notification-settings.travel.recipients.index')
            ->with('success', "Data penerima {$updated->email} berhasil diperbarui.");
    }

    /**
     * Activate or deactivate a recipient.
     */
    public function toggleRecipient(Request $request, NotificationRecipient $recipient): RedirectResponse
    {
        abort_unless((bool) $request->user()?->hasRole('System Administrator') && (bool) $request->user()?->can('notification-setting.manage'), 403);

        $this->assertBelongsToTravelSetting($recipient);
        $actorId = (int) $request->user()->id;

        $explicitState = $request->has('is_active') ? $request->boolean('is_active') : null;
        $updated = $this->notificationService->toggleRecipientActive($recipient, $explicitState, $actorId);
        $statusText = $updated->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('notification-settings.travel.recipients.index')
            ->with('success', "Penerima {$updated->email} berhasil {$statusText}.");
    }

    /**
     * Create or update the dynamic schedule configuration via NotificationSettingService & NotificationScheduleCalculator.
     */
    public function updateSchedule(Request $request): RedirectResponse
    {
        abort_unless((bool) $request->user()?->hasRole('System Administrator') && (bool) $request->user()?->can('notification-setting.manage'), 403);

        $actorId = (int) $request->user()->id;
        $setting = $this->notificationService->ensureTravelOutstandingReportSetting($actorId);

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

        $this->notificationService->upsertSchedule($setting, $schedulePayload, $actorId);

        return redirect()
            ->route('notification-settings.travel.recipients.index')
            ->with('success', 'Konfigurasi jadwal pengiriman otomatis berhasil disimpan.');
    }

    /**
     * Enable or disable an existing notification schedule.
     */
    public function toggleSchedule(Request $request): RedirectResponse
    {
        abort_unless((bool) $request->user()?->hasRole('System Administrator') && (bool) $request->user()?->can('notification-setting.manage'), 403);

        $setting = $this->notificationService->getSetting(
            NotificationSettingService::MODULE_TRAVEL,
            NotificationSettingService::TYPE_OUTSTANDING_REPORT,
            NotificationSettingService::CHANNEL_EMAIL
        );

        $schedule = $setting?->schedule;
        if (!$schedule) {
            return redirect()
                ->route('notification-settings.travel.recipients.index')
                ->with('error', 'Konfigurasi jadwal belum diatur. Silakan simpan pengaturan jadwal terlebih dahulu.');
        }

        $actorId = (int) $request->user()->id;
        $explicitState = $request->has('is_active') ? $request->boolean('is_active') : null;
        $updated = $this->notificationService->toggleScheduleActive($schedule, $explicitState, $actorId);
        $statusText = $updated->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('notification-settings.travel.recipients.index')
            ->with('success', "Jadwal pengiriman otomatis berhasil {$statusText}.");
    }

    /**
     * Guard against cross-setting/cross-module recipient manipulation.
     */
    protected function assertBelongsToTravelSetting(NotificationRecipient $recipient): void
    {
        $setting = $this->notificationService->getSetting(
            NotificationSettingService::MODULE_TRAVEL,
            NotificationSettingService::TYPE_OUTSTANDING_REPORT,
            NotificationSettingService::CHANNEL_EMAIL
        );

        abort_if(!$setting || (int) $recipient->notification_setting_id !== (int) $setting->id, 404);
    }
}
