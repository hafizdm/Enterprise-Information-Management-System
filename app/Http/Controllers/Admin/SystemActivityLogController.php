<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification\NotificationDeliveryLog;
use App\Models\Notification\NotificationSettingAuditLog;
use App\Models\SystemActivityLog;
use App\Models\User;
use App\Services\Notification\VendorOutstandingReportDeliveryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SystemActivityLogController extends Controller
{
    public const ALLOWED_PER_PAGE = [10, 20, 50, 100];
    public const DEFAULT_PER_PAGE = 20;

    public const DELIVERY_STATUS_LABELS = [
        NotificationDeliveryLog::STATUS_QUEUED => 'Menunggu Antrean',
        NotificationDeliveryLog::STATUS_PROCESSING => 'Sedang Diproses',
        NotificationDeliveryLog::STATUS_ACCEPTED_BY_GRAPH => 'Diterima Microsoft Graph',
        NotificationDeliveryLog::STATUS_SKIPPED => 'Dilewati',
        NotificationDeliveryLog::STATUS_FAILED => 'Gagal',
    ];

    public const DELIVERY_TRIGGER_LABELS = [
        'manual' => 'Manual',
        'scheduled' => 'Terjadwal',
        'event' => 'Event Transaksi',
        'threshold' => 'Ambang Batas (Threshold)',
    ];

    public function index(Request $request): View
    {
        $this->authorizeSystemAdmin($request);

        $allowedTabs = ['all', 'system', 'delivery_logs', 'config_audit'];
        $tab = trim((string) $request->query('tab', 'all'));
        if (!in_array($tab, $allowedTabs, true)) {
            $tab = 'all';
        }

        $dateFrom = $this->sanitizeDate($request->query('date_from'));
        $dateTo = $this->sanitizeDate($request->query('date_to'));
        $userId = is_numeric($request->query('user_id')) ? (int) $request->query('user_id') : null;
        $module = trim((string) $request->query('module', ''));
        $feature = trim((string) $request->query('feature', ''));
        $action = trim((string) $request->query('action', ''));
        $status = trim((string) $request->query('status', ''));
        $source = trim((string) $request->query('source', ''));

        // Delivery-specific filters
        $notificationType = trim((string) $request->query('notification_type', ''));
        $channel = trim((string) $request->query('channel', ''));
        $triggerType = trim((string) $request->query('trigger_type', ''));
        $recipient = trim((string) $request->query('recipient', ''));

        $perPage = (int) $request->query('per_page', self::DEFAULT_PER_PAGE);
        if (!in_array($perPage, self::ALLOWED_PER_PAGE, true)) {
            $perPage = self::DEFAULT_PER_PAGE;
        }

        $users = User::with('employee')
            ->orderBy('username')
            ->get(['id', 'username', 'employee_id']);

        $records = match ($tab) {
            'system' => $this->querySystemActivities($dateFrom, $dateTo, $userId, $module, $feature, $action, $status, $perPage),
            'delivery_logs' => $this->queryDeliveryLogs($dateFrom, $dateTo, $userId, $module, $notificationType, $channel, $triggerType, $recipient, $status, $perPage),
            'config_audit' => $this->queryConfigAudits($dateFrom, $dateTo, $userId, $action, $perPage),
            default => $this->queryUnifiedActivities($dateFrom, $dateTo, $userId, $module, $feature, $action, $status, $source, $perPage),
        };

        return view('admin.activity_logs.index', [
            'tab' => $tab,
            'records' => $records,
            'users' => $users,
            'perPage' => $perPage,
            'allowedPerPage' => self::ALLOWED_PER_PAGE,
            'deliveryStatusLabels' => self::DELIVERY_STATUS_LABELS,
            'deliveryTriggerLabels' => self::DELIVERY_TRIGGER_LABELS,
            'filters' => [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'user_id' => $userId,
                'module' => $module,
                'feature' => $feature,
                'action' => $action,
                'status' => $status,
                'source' => $source,
                'notification_type' => $notificationType,
                'channel' => $channel,
                'trigger_type' => $triggerType,
                'recipient' => $recipient,
            ],
        ]);
    }

    public function showActivity(Request $request, SystemActivityLog $activityLog): View
    {
        $this->authorizeSystemAdmin($request);
        $activityLog->load('user.employee');

        return view('admin.activity_logs.show_activity', [
            'activity' => $activityLog,
        ]);
    }

    public function showDeliveryLog(Request $request, NotificationDeliveryLog $deliveryLog): View
    {
        $this->authorizeSystemAdmin($request);
        $deliveryLog->load(['triggeredBy.employee', 'setting']);

        $sanitizedErrorMessage = $deliveryLog->error_message !== null && trim($deliveryLog->error_message) !== ''
            ? VendorOutstandingReportDeliveryService::sanitizeErrorMessage($deliveryLog->error_message)
            : null;

        return view('admin.activity_logs.show_delivery', [
            'log' => $deliveryLog,
            'sanitizedErrorMessage' => $sanitizedErrorMessage,
            'statusLabels' => self::DELIVERY_STATUS_LABELS,
            'triggerLabels' => self::DELIVERY_TRIGGER_LABELS,
        ]);
    }

    public function showConfigAudit(Request $request, NotificationSettingAuditLog $auditLog): View
    {
        $this->authorizeSystemAdmin($request);
        $auditLog->load(['actor.employee', 'setting']);

        return view('admin.activity_logs.show_config_audit', [
            'audit' => $auditLog,
        ]);
    }

    protected function queryUnifiedActivities(
        ?string $dateFrom,
        ?string $dateTo,
        ?int $userId,
        string $module,
        string $feature,
        string $action,
        string $status,
        string $source,
        int $perPage = self::DEFAULT_PER_PAGE
    ) {
        $systemQuery = DB::table('system_activity_logs')
            ->leftJoin('users', 'system_activity_logs.user_id', '=', 'users.id')
            ->selectRaw("
                'system' as source,
                system_activity_logs.id as source_id,
                system_activity_logs.user_id as user_id,
                COALESCE(system_activity_logs.actor_name, users.username, 'System') as actor_display,
                system_activity_logs.module as module,
                system_activity_logs.feature as feature,
                system_activity_logs.action as action,
                system_activity_logs.description as description,
                system_activity_logs.status as status,
                system_activity_logs.created_at as created_at
            ");

        if ($dateFrom !== null) {
            $systemQuery->where('system_activity_logs.created_at', '>=', $dateFrom . ' 00:00:00');
        }
        if ($dateTo !== null) {
            $systemQuery->where('system_activity_logs.created_at', '<=', $dateTo . ' 23:59:59');
        }
        if ($userId !== null) {
            $systemQuery->where('system_activity_logs.user_id', $userId);
        }
        if ($status !== '') {
            $systemQuery->where('system_activity_logs.status', $status);
        }

        $deliveryQuery = DB::table('notification_delivery_logs')
            ->leftJoin('users', 'notification_delivery_logs.triggered_by', '=', 'users.id')
            ->selectRaw("
                'delivery' as source,
                notification_delivery_logs.id as source_id,
                notification_delivery_logs.triggered_by as user_id,
                COALESCE(users.username, 'Scheduler/System') as actor_display,
                notification_delivery_logs.module as module,
                notification_delivery_logs.notification_type as feature,
                UPPER(notification_delivery_logs.trigger_type) as action,
                notification_delivery_logs.subject as description,
                notification_delivery_logs.status as status,
                notification_delivery_logs.created_at as created_at
            ");

        if ($dateFrom !== null) {
            $deliveryQuery->where('notification_delivery_logs.created_at', '>=', $dateFrom . ' 00:00:00');
        }
        if ($dateTo !== null) {
            $deliveryQuery->where('notification_delivery_logs.created_at', '<=', $dateTo . ' 23:59:59');
        }
        if ($userId !== null) {
            $deliveryQuery->where('notification_delivery_logs.triggered_by', $userId);
        }
        if ($status !== '') {
            $deliveryQuery->where('notification_delivery_logs.status', $status);
        }

        $configAuditQuery = DB::table('notification_setting_audit_logs')
            ->leftJoin('users', 'notification_setting_audit_logs.actor_id', '=', 'users.id')
            ->leftJoin('notification_settings', 'notification_setting_audit_logs.notification_setting_id', '=', 'notification_settings.id')
            ->selectRaw("
                'config_audit' as source,
                notification_setting_audit_logs.id as source_id,
                notification_setting_audit_logs.actor_id as user_id,
                COALESCE(users.username, 'System') as actor_display,
                COALESCE(notification_settings.module, 'Notification') as module,
                COALESCE(notification_settings.notification_type, 'Notification Settings') as feature,
                notification_setting_audit_logs.action as action,
                notification_setting_audit_logs.description as description,
                'success' as status,
                notification_setting_audit_logs.created_at as created_at
            ");

        if ($dateFrom !== null) {
            $configAuditQuery->where('notification_setting_audit_logs.created_at', '>=', $dateFrom . ' 00:00:00');
        }
        if ($dateTo !== null) {
            $configAuditQuery->where('notification_setting_audit_logs.created_at', '<=', $dateTo . ' 23:59:59');
        }
        if ($userId !== null) {
            $configAuditQuery->where('notification_setting_audit_logs.actor_id', $userId);
        }
        if ($status !== '' && $status !== 'success') {
            $configAuditQuery->whereRaw('1 = 0');
        }

        $union = $systemQuery->unionAll($deliveryQuery)->unionAll($configAuditQuery);

        $outer = DB::query()->fromSub($union, 'unified_activities');

        if ($dateFrom !== null) {
            $outer->where('created_at', '>=', $dateFrom . ' 00:00:00');
        }
        if ($dateTo !== null) {
            $outer->where('created_at', '<=', $dateTo . ' 23:59:59');
        }
        if ($userId !== null) {
            $outer->where('user_id', $userId);
        }
        if ($module !== '') {
            $outer->where('module', 'like', '%' . $module . '%');
        }
        if ($feature !== '') {
            $outer->where('feature', 'like', '%' . $feature . '%');
        }
        if ($action !== '') {
            $outer->where('action', 'like', '%' . $action . '%');
        }
        if ($status !== '') {
            $outer->where('status', $status);
        }
        if (in_array($source, ['system', 'delivery', 'config_audit'], true)) {
            $outer->where('source', $source);
        }

        return $outer->orderByDesc('created_at')
            ->orderByDesc('source_id')
            ->paginate($perPage)
            ->withQueryString();
    }

    protected function querySystemActivities(
        ?string $dateFrom,
        ?string $dateTo,
        ?int $userId,
        string $module,
        string $feature,
        string $action,
        string $status,
        int $perPage = self::DEFAULT_PER_PAGE
    ) {
        $query = SystemActivityLog::query()
            ->with('user.employee')
            ->createdBetween($dateFrom, $dateTo);

        if ($userId !== null) {
            $query->forUser($userId);
        }
        if ($module !== '') {
            $query->module($module);
        }
        if ($feature !== '') {
            $query->feature($feature);
        }
        if ($action !== '') {
            $query->action($action);
        }
        if ($status !== '') {
            $query->status($status);
        }

        return $query->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    protected function queryDeliveryLogs(
        ?string $dateFrom,
        ?string $dateTo,
        ?int $userId,
        string $module,
        string $notificationType,
        string $channel,
        string $triggerType,
        string $recipient,
        string $status,
        int $perPage = self::DEFAULT_PER_PAGE
    ) {
        $query = NotificationDeliveryLog::query()
            ->with(['triggeredBy.employee', 'setting']);

        if ($dateFrom !== null) {
            $query->where('created_at', '>=', $dateFrom . ' 00:00:00');
        }
        if ($dateTo !== null) {
            $query->where('created_at', '<=', $dateTo . ' 23:59:59');
        }
        if ($userId !== null) {
            $query->where('triggered_by', $userId);
        }
        if ($module !== '') {
            $query->where('module', $module);
        }
        if ($notificationType !== '') {
            $query->where('notification_type', $notificationType);
        }
        if ($channel !== '') {
            $query->where('channel', $channel);
        }
        if ($triggerType !== '') {
            $query->where('trigger_type', $triggerType);
        }
        if ($status !== '') {
            $query->where('status', $status);
        }
        if ($recipient !== '') {
            $query->where(function ($sub) use ($recipient) {
                $sub->where('recipients_to_snapshot', 'like', '%' . $recipient . '%')
                    ->orWhere('recipients_cc_snapshot', 'like', '%' . $recipient . '%');
            });
        }

        $paginator = $query->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $paginator->getCollection()->transform(function (NotificationDeliveryLog $log) {
            $log->sanitized_error_message = $log->error_message !== null && trim($log->error_message) !== ''
                ? VendorOutstandingReportDeliveryService::sanitizeErrorMessage($log->error_message)
                : null;

            return $log;
        });

        return $paginator;
    }

    protected function queryConfigAudits(
        ?string $dateFrom,
        ?string $dateTo,
        ?int $userId,
        string $action,
        int $perPage = self::DEFAULT_PER_PAGE
    ) {
        $query = NotificationSettingAuditLog::query()
            ->with(['actor.employee', 'setting'])
            ->createdBetween($dateFrom, $dateTo);

        if ($userId !== null) {
            $query->where('actor_id', $userId);
        }
        if ($action !== '') {
            $query->action($action);
        }

        return $query->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    protected function sanitizeDate(mixed $date): ?string
    {
        if (!is_string($date) || trim($date) === '') {
            return null;
        }

        $trimmed = trim($date);

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed) ? $trimmed : null;
    }

    protected function authorizeSystemAdmin(Request $request): void
    {
        $user = $request->user();
        $hasRole = $user !== null && $user->hasRole('System Administrator');
        $permExists = \Spatie\Permission\Models\Permission::where('name', 'system-activity-log.view')
            ->where('guard_name', 'web')
            ->exists();

        abort_unless(
            $hasRole && (!$permExists || $user->can('system-activity-log.view')),
            403
        );
    }
}
