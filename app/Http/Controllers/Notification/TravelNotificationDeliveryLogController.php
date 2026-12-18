<?php

namespace App\Http\Controllers\Notification;

use App\Http\Controllers\Controller;
use App\Models\Notification\NotificationDeliveryLog;
use App\Models\Travel\TravelRfp;
use App\Models\User;
use App\Services\Notification\NotificationSettingService;
use App\Services\Notification\VendorOutstandingReportDeliveryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TravelNotificationDeliveryLogController extends Controller
{
    public const STATUS_LABELS = [
        NotificationDeliveryLog::STATUS_QUEUED => 'Menunggu Antrean',
        NotificationDeliveryLog::STATUS_PROCESSING => 'Sedang Diproses',
        NotificationDeliveryLog::STATUS_ACCEPTED_BY_GRAPH => 'Diterima Microsoft Graph',
        NotificationDeliveryLog::STATUS_SKIPPED => 'Dilewati',
        NotificationDeliveryLog::STATUS_FAILED => 'Gagal',
    ];

    public const TRIGGER_LABELS = [
        'manual' => 'Manual',
        'scheduled' => 'Terjadwal',
    ];

    /**
     * Legacy route: redirect System Administrator to centralized System Activity Log (Delivery Logs tab).
     */
    public function index(Request $request): \Illuminate\Http\RedirectResponse
    {
        $this->authorizeDeliveryLogAccess($request->user());

        return redirect()->route('admin.system-activity-logs.index', array_merge(
            $request->only(['status', 'trigger_type', 'search']),
            ['tab' => 'delivery_logs']
        ));
    }

    /**
     * Legacy route: redirect System Administrator to centralized Delivery Log detail view.
     */
    public function show(Request $request, NotificationDeliveryLog $deliveryLog): \Illuminate\Http\RedirectResponse
    {
        $this->authorizeDeliveryLogAccess($request->user());

        return redirect()->route('admin.system-activity-logs.delivery-logs.show', $deliveryLog);
    }

    /**
     * Authorize System Administrator users only (Phase 6.1.2).
     */
    protected function authorizeDeliveryLogAccess(?User $user): void
    {
        $hasRole = $user !== null && $user->hasRole('System Administrator');
        $permExists = \Spatie\Permission\Models\Permission::where('name', 'system-activity-log.view')
            ->where('guard_name', 'web')
            ->exists();

        abort_unless($hasRole && (!$permExists || $user->can('system-activity-log.view')), 403);
    }
}
