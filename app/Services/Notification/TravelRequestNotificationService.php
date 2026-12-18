<?php

namespace App\Services\Notification;

use App\Models\Employee;
use App\Models\Notification\NotificationDeliveryLog;
use App\Models\Spd;
use App\Models\SystemActivityLog;
use App\Models\Travel\TravelBooking;
use App\Models\Travel\TravelRequest;
use App\Models\User;
use App\Services\Notification\Exceptions\DuplicateDeliveryRequestException;
use App\Services\SystemActivityLogger;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class TravelRequestNotificationService
{
    protected NotificationSettingService $notificationSettingService;
    protected InternalNotificationDispatcher $dispatcher;
    protected NotificationIdempotencyKeyGenerator $keyGenerator;

    public function __construct(
        ?NotificationSettingService $notificationSettingService = null,
        ?InternalNotificationDispatcher $dispatcher = null
    ) {
        $this->notificationSettingService = $notificationSettingService ?? app(NotificationSettingService::class);
        $this->dispatcher = $dispatcher ?? app(InternalNotificationDispatcher::class);
        $this->keyGenerator = $this->notificationSettingService->keyGenerator();
    }

    /**
     * Event 1: travel.project_request_submitted
     * Triggered after a new Project Travel Request (source_type = 'project') is committed.
     * Dynamic TO = [], Dynamic CC = [], Configured TO/CC = HR/GA HO.
     */
    public function notifyProjectRequestSubmitted(TravelRequest $travelRequest, ?int $actorUserId = null): void
    {
        if (!$travelRequest->exists || $travelRequest->source_type !== 'project') {
            return;
        }

        $travelRequestId = (int) $travelRequest->id;

        DB::afterCommit(function () use ($travelRequestId, $actorUserId): void {
            $this->runSafely(NotificationTypeRegistry::TYPE_PROJECT_REQUEST_SUBMITTED, $travelRequestId, function () use ($travelRequestId, $actorUserId): void {
                $tr = TravelRequest::with(['project', 'creator.employee', 'passengers.employee'])
                    ->find($travelRequestId);

                if (!$tr || $tr->source_type !== 'project') {
                    return;
                }

                $creatorName = $this->resolveActorDisplayName($tr->creator, $actorUserId);
                $projectName = (string) ($tr->project?->name ?: '-');
                $costCenter = (string) ($tr->project?->cost_center ?: '-');
                $travelCategory = $this->formatTravelCategory($tr->travel_category);
                $origin = (string) ($tr->origin ?: '-');
                $destination = (string) ($tr->destination ?: '-');
                $departureDate = $this->formatDate($tr->departure_date);
                $returnDate = $this->formatDate($tr->return_date);
                $passengerCount = (string) $tr->passengers->count();
                $servicesSummary = $this->formatServicesSummary($tr);
                $submittedAt = $this->nowWibString();

                $coreBodyHtml = $this->buildSummaryTableHtml('Ringkasan Pengajuan Project Travel', [
                    'Nomor Travel Request' => (string) $tr->request_number,
                    'Proyek / Cost Center' => $costCenter !== '-' ? "{$projectName} ({$costCenter})" : $projectName,
                    'Kategori Perjalanan' => $travelCategory,
                    'Rute Perjalanan' => "{$origin} → {$destination}",
                    'Tanggal Berangkat / Kembali' => $returnDate !== '-' ? "{$departureDate} s/d {$returnDate}" : $departureDate,
                    'Jumlah Peserta' => "{$passengerCount} orang",
                    'Kebutuhan Layanan' => $servicesSummary,
                    'Diajukan Oleh' => $creatorName,
                    'Waktu Pengajuan' => $submittedAt,
                ], '#1e3a8a');

                $this->dispatcher->dispatch([
                    'module' => NotificationSettingService::MODULE_TRAVEL,
                    'notification_type' => NotificationTypeRegistry::TYPE_PROJECT_REQUEST_SUBMITTED,
                    'channel' => NotificationSettingService::CHANNEL_EMAIL,
                    'trigger_type' => NotificationDeliveryLog::TRIGGER_EVENT,
                    'triggered_by' => $actorUserId ?? ($tr->created_by ? (int) $tr->created_by : null),
                    'idempotency_key' => $this->keyGenerator->forEventRun(
                        NotificationSettingService::MODULE_TRAVEL,
                        NotificationTypeRegistry::TYPE_PROJECT_REQUEST_SUBMITTED,
                        'submitted',
                        'travel_request',
                        $tr->id
                    ),
                    'dynamic_to' => [],
                    'dynamic_cc' => [],
                    'greeting_html' => '<p>Kepada Yth. <strong>Tim HR/GA HO</strong>,</p>',
                    'template_data' => [
                        'request_number' => (string) $tr->request_number,
                        'project_name' => $projectName,
                        'cost_center' => $costCenter,
                        'travel_category' => $travelCategory,
                        'origin' => $origin,
                        'destination' => $destination,
                        'departure_date' => $departureDate,
                        'return_date' => $returnDate,
                        'passenger_count' => $passengerCount,
                        'services_summary' => $servicesSummary,
                        'creator_name' => $creatorName,
                        'submitted_at' => $submittedAt,
                    ],
                    'core_body_html' => $coreBodyHtml,
                    'context_meta' => [
                        'event_name' => NotificationTypeRegistry::TYPE_PROJECT_REQUEST_SUBMITTED,
                        'travel_request_id' => (int) $tr->id,
                        'request_number' => (string) $tr->request_number,
                        'source_type' => 'project',
                        'spd_id' => null,
                        'project_id' => $tr->project_id ? (int) $tr->project_id : null,
                    ],
                ]);
            });
        });
    }

    /**
     * Event 2: travel.spd_synced_to_travel
     * Triggered ONLY when an approved SPD is newly auto-synced into a TravelRequest.
     * Dynamic TO = [], Dynamic CC = [], Configured TO/CC = HR/GA HO.
     * Idempotency strictly keyed on spd_id.
     */
    public function notifySpdSyncedToTravel(Spd $spd, TravelRequest $travelRequest): void
    {
        if (
            !$spd->exists
            || !$travelRequest->exists
            || $travelRequest->source_type !== 'spd'
            || !(bool) $travelRequest->is_auto_synced
        ) {
            return;
        }

        $spdId = (int) $spd->id;
        $travelRequestId = (int) $travelRequest->id;

        DB::afterCommit(function () use ($spdId, $travelRequestId): void {
            $this->runSafely(NotificationTypeRegistry::TYPE_SPD_SYNCED_TO_TRAVEL, $travelRequestId, function () use ($spdId, $travelRequestId): void {
                $freshSpd = Spd::with(['employee', 'project'])->find($spdId);
                $tr = TravelRequest::with(['project', 'spd.employee', 'passengers'])->find($travelRequestId);

                if (!$freshSpd || !$tr || $tr->source_type !== 'spd' || !(bool) $tr->is_auto_synced) {
                    return;
                }

                $spdNumber = (string) ($freshSpd->spd_number ?: '-');
                $projectName = (string) ($freshSpd->project?->name ?: $tr->project?->name ?: '-');
                $travelerName = (string) ($freshSpd->employee?->full_name ?: '-');
                $origin = (string) ($tr->origin ?: $freshSpd->from ?: '-');
                $destination = (string) ($tr->destination ?: $freshSpd->destination ?: '-');
                $departureDate = $this->formatDate($tr->departure_date ?: $freshSpd->date_departure);
                $returnDate = $this->formatDate($tr->return_date ?: $freshSpd->date_return);
                $servicesSummary = $this->formatServicesSummary($tr);
                $syncedAt = $this->nowWibString();

                $coreBodyHtml = $this->buildSummaryTableHtml('Ringkasan Sinkronisasi SPD ke Antrean Travel', [
                    'Nomor Travel Request' => (string) $tr->request_number,
                    'Nomor Dokumen SPD' => $spdNumber,
                    'Pelaku Perjalanan' => $travelerName,
                    'Proyek' => $projectName,
                    'Rute Perjalanan' => "{$origin} → {$destination}",
                    'Tanggal Berangkat / Kembali' => $returnDate !== '-' ? "{$departureDate} s/d {$returnDate}" : $departureDate,
                    'Kebutuhan Layanan' => $servicesSummary,
                    'Waktu Sinkronisasi' => $syncedAt,
                ], '#1e3a8a');

                $this->dispatcher->dispatch([
                    'module' => NotificationSettingService::MODULE_TRAVEL,
                    'notification_type' => NotificationTypeRegistry::TYPE_SPD_SYNCED_TO_TRAVEL,
                    'channel' => NotificationSettingService::CHANNEL_EMAIL,
                    'trigger_type' => NotificationDeliveryLog::TRIGGER_EVENT,
                    'triggered_by' => $freshSpd->created_by ? (int) $freshSpd->created_by : null,
                    'idempotency_key' => $this->keyGenerator->forEventRun(
                        NotificationSettingService::MODULE_TRAVEL,
                        NotificationTypeRegistry::TYPE_SPD_SYNCED_TO_TRAVEL,
                        'synced',
                        'spd',
                        $freshSpd->id
                    ),
                    'dynamic_to' => [],
                    'dynamic_cc' => [],
                    'greeting_html' => '<p>Kepada Yth. <strong>Tim HR/GA HO</strong>,</p>',
                    'template_data' => [
                        'request_number' => (string) $tr->request_number,
                        'spd_number' => $spdNumber,
                        'project_name' => $projectName,
                        'traveler_name' => $travelerName,
                        'origin' => $origin,
                        'destination' => $destination,
                        'departure_date' => $departureDate,
                        'return_date' => $returnDate,
                        'services_summary' => $servicesSummary,
                        'synced_at' => $syncedAt,
                    ],
                    'core_body_html' => $coreBodyHtml,
                    'context_meta' => [
                        'event_name' => NotificationTypeRegistry::TYPE_SPD_SYNCED_TO_TRAVEL,
                        'travel_request_id' => (int) $tr->id,
                        'request_number' => (string) $tr->request_number,
                        'source_type' => 'spd',
                        'spd_id' => (int) $freshSpd->id,
                        'spd_number' => $spdNumber,
                        'project_id' => $tr->project_id ? (int) $tr->project_id : null,
                    ],
                ]);
            });
        });
    }

    /**
     * Event 3: travel.request_approved
     * Triggered after HR/GA HO approves a Travel Request (status === 'approved').
     * Dynamic TO = [Creator], Dynamic CC = [Traveler(s)], Configured TO/CC = Notification Settings.
     */
    public function notifyRequestApproved(TravelRequest $travelRequest, ?int $actorUserId = null): void
    {
        if (!$travelRequest->exists || $travelRequest->status !== 'approved') {
            return;
        }

        $travelRequestId = (int) $travelRequest->id;

        DB::afterCommit(function () use ($travelRequestId, $actorUserId): void {
            $this->runSafely(NotificationTypeRegistry::TYPE_REQUEST_APPROVED, $travelRequestId, function () use ($travelRequestId, $actorUserId): void {
                $tr = TravelRequest::with([
                    'project',
                    'spd.employee.user',
                    'spds.employee.user',
                    'creator.employee',
                    'passengers.employee.user',
                ])->find($travelRequestId);

                if (!$tr || $tr->status !== 'approved') {
                    return;
                }

                $sourceTypeLabel = $this->formatSourceTypeLabel($tr->source_type);
                $spdNumber = $this->formatSpdNumbers($tr);
                $projectName = (string) ($tr->project?->name ?: '-');
                $origin = (string) ($tr->origin ?: '-');
                $destination = (string) ($tr->destination ?: '-');
                $departureDate = $this->formatDate($tr->departure_date);
                $returnDate = $this->formatDate($tr->return_date);
                $approvedBy = $this->resolveActorDisplayName(null, $actorUserId);
                $approvedAt = $this->nowWibString();

                $rows = [
                    'Nomor Travel Request' => (string) $tr->request_number,
                    'Jalur Pengajuan' => $sourceTypeLabel,
                ];
                if ($spdNumber !== '-') {
                    $rows['Nomor SPD'] = $spdNumber;
                }
                $rows += [
                    'Proyek' => $projectName,
                    'Rute Perjalanan' => "{$origin} → {$destination}",
                    'Tanggal Berangkat / Kembali' => $returnDate !== '-' ? "{$departureDate} s/d {$returnDate}" : $departureDate,
                    'Disetujui Oleh' => $approvedBy,
                    'Waktu Persetujuan' => $approvedAt,
                ];

                $coreBodyHtml = $this->buildSummaryTableHtml('Ringkasan Persetujuan Travel Request', $rows, '#1e3a8a');

                $this->dispatcher->dispatch([
                    'module' => NotificationSettingService::MODULE_TRAVEL,
                    'notification_type' => NotificationTypeRegistry::TYPE_REQUEST_APPROVED,
                    'channel' => NotificationSettingService::CHANNEL_EMAIL,
                    'trigger_type' => NotificationDeliveryLog::TRIGGER_EVENT,
                    'triggered_by' => $actorUserId,
                    'idempotency_key' => $this->keyGenerator->forEventRun(
                        NotificationSettingService::MODULE_TRAVEL,
                        NotificationTypeRegistry::TYPE_REQUEST_APPROVED,
                        'approved',
                        'travel_request',
                        $tr->id
                    ),
                    'dynamic_to' => $this->resolveCreatorRecipient($tr),
                    'dynamic_cc' => $this->resolveTravelerRecipients($tr),
                    'greeting_html' => '<p>Kepada Yth. <strong>Pemohon &amp; Pelaku Perjalanan</strong>,</p>',
                    'template_data' => [
                        'request_number' => (string) $tr->request_number,
                        'source_type_label' => $sourceTypeLabel,
                        'spd_number' => $spdNumber,
                        'project_name' => $projectName,
                        'origin' => $origin,
                        'destination' => $destination,
                        'departure_date' => $departureDate,
                        'return_date' => $returnDate,
                        'approved_by' => $approvedBy,
                        'approved_at' => $approvedAt,
                    ],
                    'core_body_html' => $coreBodyHtml,
                    'context_meta' => [
                        'event_name' => NotificationTypeRegistry::TYPE_REQUEST_APPROVED,
                        'travel_request_id' => (int) $tr->id,
                        'request_number' => (string) $tr->request_number,
                        'source_type' => (string) $tr->source_type,
                        'spd_id' => $tr->spd_id ? (int) $tr->spd_id : null,
                        'project_id' => $tr->project_id ? (int) $tr->project_id : null,
                    ],
                ]);
            });
        });
    }

    /**
     * Event 4: travel.request_revision_requested
     * Triggered after HR/GA HO submits revision notes on a Travel Request.
     * Dynamic TO = [Creator], Dynamic CC = [], Configured TO/CC = Notification Settings.
     * Uses deterministic revision ordinal (rev_{ordinal}) so multiple revisions each send cleanly.
     */
    public function notifyRevisionRequested(
        TravelRequest $travelRequest,
        string $revisionNotes,
        ?int $actorUserId = null,
        ?int $explicitOrdinal = null
    ): void {
        if (!$travelRequest->exists) {
            return;
        }

        $travelRequestId = (int) $travelRequest->id;
        $cleanNotes = trim($revisionNotes);

        DB::afterCommit(function () use ($travelRequestId, $cleanNotes, $actorUserId, $explicitOrdinal): void {
            $this->runSafely(NotificationTypeRegistry::TYPE_REQUEST_REVISION_REQUESTED, $travelRequestId, function () use (
                $travelRequestId,
                $cleanNotes,
                $actorUserId,
                $explicitOrdinal
            ): void {
                $tr = TravelRequest::with(['project', 'spd', 'spds', 'creator.employee'])
                    ->find($travelRequestId);

                if (!$tr) {
                    return;
                }

                $ordinal = ($explicitOrdinal !== null && $explicitOrdinal >= 1)
                    ? $explicitOrdinal
                    : $this->resolveFallbackRevisionOrdinal($tr);

                $sourceTypeLabel = $this->formatSourceTypeLabel($tr->source_type);
                $projectName = (string) ($tr->project?->name ?: '-');
                $reviewedBy = $this->resolveActorDisplayName(null, $actorUserId);
                $reviewedAt = $this->nowWibString();
                $notesDisplay = $cleanNotes !== '' ? $cleanNotes : '-';

                $coreBodyHtml = $this->buildSummaryTableHtml('Ringkasan Permintaan Revisi Travel Request', [
                    'Nomor Travel Request' => (string) $tr->request_number,
                    'Jalur Pengajuan' => $sourceTypeLabel,
                    'Proyek' => $projectName,
                    'Urutan Revisi' => "Revisi ke-{$ordinal}",
                    'Catatan Revisi HR/GA HO' => $notesDisplay,
                    'Ditinjau Oleh' => $reviewedBy,
                    'Waktu Tinjauan' => $reviewedAt,
                ], '#b45309');

                $this->dispatcher->dispatch([
                    'module' => NotificationSettingService::MODULE_TRAVEL,
                    'notification_type' => NotificationTypeRegistry::TYPE_REQUEST_REVISION_REQUESTED,
                    'channel' => NotificationSettingService::CHANNEL_EMAIL,
                    'trigger_type' => NotificationDeliveryLog::TRIGGER_EVENT,
                    'triggered_by' => $actorUserId,
                    'idempotency_key' => $this->keyGenerator->forEventRun(
                        NotificationSettingService::MODULE_TRAVEL,
                        NotificationTypeRegistry::TYPE_REQUEST_REVISION_REQUESTED,
                        'rev_' . $ordinal,
                        'travel_request',
                        $tr->id
                    ),
                    'dynamic_to' => $this->resolveCreatorRecipient($tr),
                    'dynamic_cc' => [],
                    'greeting_html' => '<p>Kepada Yth. <strong>Pemohon Travel Request</strong>,</p>',
                    'template_data' => [
                        'request_number' => (string) $tr->request_number,
                        'source_type_label' => $sourceTypeLabel,
                        'project_name' => $projectName,
                        'revision_notes' => $notesDisplay,
                        'revision_sequence' => (string) $ordinal,
                        'reviewed_by' => $reviewedBy,
                        'reviewed_at' => $reviewedAt,
                    ],
                    'core_body_html' => $coreBodyHtml,
                    'context_meta' => [
                        'event_name' => NotificationTypeRegistry::TYPE_REQUEST_REVISION_REQUESTED,
                        'travel_request_id' => (int) $tr->id,
                        'request_number' => (string) $tr->request_number,
                        'source_type' => (string) $tr->source_type,
                        'spd_id' => $tr->spd_id ? (int) $tr->spd_id : null,
                        'project_id' => $tr->project_id ? (int) $tr->project_id : null,
                        'revision_sequence' => $ordinal,
                    ],
                ]);
            });
        });
    }

    /**
     * Event 5: travel.request_cancelled
     * Triggered strictly after TravelRequest cancellation transaction commits (status === 'cancelled').
     * Dynamic TO = [Creator], Dynamic CC = [Traveler(s)], Configured TO/CC = HR/GA HO.
     */
    public function notifyRequestCancelled(
        TravelRequest $travelRequest,
        string $cancellationReason,
        ?int $actorUserId = null
    ): void {
        if (!$travelRequest->exists || $travelRequest->status !== 'cancelled') {
            return;
        }

        $travelRequestId = (int) $travelRequest->id;
        $cleanReason = trim($cancellationReason);

        DB::afterCommit(function () use ($travelRequestId, $cleanReason, $actorUserId): void {
            $this->runSafely(NotificationTypeRegistry::TYPE_REQUEST_CANCELLED, $travelRequestId, function () use (
                $travelRequestId,
                $cleanReason,
                $actorUserId
            ): void {
                $tr = TravelRequest::with([
                    'project',
                    'spd.employee.user',
                    'spds.employee.user',
                    'creator.employee',
                    'passengers.employee.user',
                ])->find($travelRequestId);

                if (!$tr || $tr->status !== 'cancelled') {
                    return;
                }

                $sourceTypeLabel = $this->formatSourceTypeLabel($tr->source_type);
                $spdNumber = $this->formatSpdNumbers($tr);
                $projectName = (string) ($tr->project?->name ?: '-');
                $origin = (string) ($tr->origin ?: '-');
                $destination = (string) ($tr->destination ?: '-');
                $departureDate = $this->formatDate($tr->departure_date);
                $cancelledBy = $this->resolveActorDisplayName(null, $actorUserId);
                $cancelledAt = $this->nowWibString();
                $reasonDisplay = $cleanReason !== '' ? $cleanReason : '-';

                $rows = [
                    'Nomor Travel Request' => (string) $tr->request_number,
                    'Jalur Pengajuan' => $sourceTypeLabel,
                ];
                if ($spdNumber !== '-') {
                    $rows['Nomor SPD'] = $spdNumber;
                }
                $rows += [
                    'Proyek' => $projectName,
                    'Rute Perjalanan' => "{$origin} → {$destination}",
                    'Tanggal Keberangkatan' => $departureDate,
                    'Alasan Pembatalan' => $reasonDisplay,
                    'Dibatalkan Oleh' => $cancelledBy,
                    'Waktu Pembatalan' => $cancelledAt,
                ];

                $coreBodyHtml = $this->buildSummaryTableHtml('Ringkasan Pembatalan Travel Request', $rows, '#991b1b');

                $this->dispatcher->dispatch([
                    'module' => NotificationSettingService::MODULE_TRAVEL,
                    'notification_type' => NotificationTypeRegistry::TYPE_REQUEST_CANCELLED,
                    'channel' => NotificationSettingService::CHANNEL_EMAIL,
                    'trigger_type' => NotificationDeliveryLog::TRIGGER_EVENT,
                    'triggered_by' => $actorUserId,
                    'idempotency_key' => $this->keyGenerator->forEventRun(
                        NotificationSettingService::MODULE_TRAVEL,
                        NotificationTypeRegistry::TYPE_REQUEST_CANCELLED,
                        'cancelled',
                        'travel_request',
                        $tr->id
                    ),
                    'dynamic_to' => $this->resolveCreatorRecipient($tr),
                    'dynamic_cc' => $this->resolveTravelerRecipients($tr),
                    'greeting_html' => '<p>Kepada Yth. <strong>Pemohon, Pelaku Perjalanan &amp; Tim HR/GA HO</strong>,</p>',
                    'template_data' => [
                        'request_number' => (string) $tr->request_number,
                        'source_type_label' => $sourceTypeLabel,
                        'spd_number' => $spdNumber,
                        'project_name' => $projectName,
                        'origin' => $origin,
                        'destination' => $destination,
                        'departure_date' => $departureDate,
                        'cancellation_reason' => $reasonDisplay,
                        'cancelled_by' => $cancelledBy,
                        'cancelled_at' => $cancelledAt,
                    ],
                    'core_body_html' => $coreBodyHtml,
                    'context_meta' => [
                        'event_name' => NotificationTypeRegistry::TYPE_REQUEST_CANCELLED,
                        'travel_request_id' => (int) $tr->id,
                        'request_number' => (string) $tr->request_number,
                        'source_type' => (string) $tr->source_type,
                        'spd_id' => $tr->spd_id ? (int) $tr->spd_id : null,
                        'project_id' => $tr->project_id ? (int) $tr->project_id : null,
                    ],
                ]);
            });
        });
    }

    /**
     * Compute the next deterministic, spoof-proof revision ordinal while holding a row lock on $lockedTravelRequest.
     * Uses structured SystemActivityLog (ACTION_RETURN) and NotificationDeliveryLog counts instead of parsing free-text notes.
     */
    public function nextRevisionOrdinalForLockedRequest(TravelRequest $lockedTravelRequest): int
    {
        $priorReturnActivities = SystemActivityLog::query()
            ->where('subject_type', TravelRequest::class)
            ->where('subject_id', $lockedTravelRequest->id)
            ->where('module', 'Travel')
            ->where('feature', 'Travel Request')
            ->where('action', SystemActivityLogger::ACTION_RETURN)
            ->count();

        $priorRevisionDeliveries = NotificationDeliveryLog::query()
            ->where('module', NotificationSettingService::MODULE_TRAVEL)
            ->where('notification_type', NotificationTypeRegistry::TYPE_REQUEST_REVISION_REQUESTED)
            ->where('delivery_request_key', 'like', "event:travel:request_revision_requested:%:rev_%:travel_request:{$lockedTravelRequest->id}")
            ->count();

        return max($priorReturnActivities, $priorRevisionDeliveries) + 1;
    }

    /**
     * Resolve Dynamic TO recipient for the Travel Request creator (strictly rejecting vendor accounts).
     *
     * @return array<int, array{name: string, email: string, user_id: int|null, employee_id: int|null}>
     */
    public function resolveCreatorRecipient(TravelRequest $tr): array
    {
        $tr->loadMissing('creator.employee');
        $creator = $tr->creator;

        if (!$creator || $creator->isVendor()) {
            return [];
        }

        $rawEmail = $creator->employee
            ? trim((string) ($creator->employee->email ?? ''))
            : trim((string) ($creator->email ?? ''));
        if ($rawEmail === '' || filter_var($rawEmail, FILTER_VALIDATE_EMAIL) === false) {
            return [];
        }

        $name = trim((string) ($creator->employee?->full_name ?: $creator->username ?: $rawEmail));

        return [[
            'name' => $name,
            'email' => strtolower($rawEmail),
            'user_id' => (int) $creator->id,
            'employee_id' => $creator->employee_id ? (int) $creator->employee_id : null,
        ]];
    }

    /**
     * Resolve Dynamic CC recipients for all unique internal Employee travelers linked to the Travel Request
     * across single SPD, merged SPDs, and passenger rows (safely skipping external guests and vendor accounts).
     *
     * @return array<int, array{name: string, email: string, user_id: int|null, employee_id: int|null}>
     */
    public function resolveTravelerRecipients(TravelRequest $tr): array
    {
        $tr->loadMissing(['spd.employee.user', 'spds.employee.user', 'passengers.employee.user']);

        /** @var array<int, Employee> $uniqueEmployees */
        $uniqueEmployees = [];

        if ($tr->spd?->employee instanceof Employee) {
            $uniqueEmployees[(int) $tr->spd->employee->id] = $tr->spd->employee;
        }

        foreach ($tr->spds as $spdItem) {
            if ($spdItem->employee instanceof Employee) {
                $uniqueEmployees[(int) $spdItem->employee->id] = $spdItem->employee;
            }
        }

        foreach ($tr->passengers as $passenger) {
            if ($passenger->employee instanceof Employee) {
                $uniqueEmployees[(int) $passenger->employee->id] = $passenger->employee;
            }
        }

        $recipients = [];
        foreach ($uniqueEmployees as $employee) {
            $linkedUser = $employee->user;
            if ($linkedUser instanceof User && $linkedUser->isVendor()) {
                continue;
            }

            $rawEmail = trim((string) ($employee->email ?: ($linkedUser?->email ?? '')));
            if ($rawEmail === '' || filter_var($rawEmail, FILTER_VALIDATE_EMAIL) === false) {
                continue;
            }

            $name = trim((string) ($employee->full_name ?: $rawEmail));
            $recipients[] = [
                'name' => $name,
                'email' => strtolower($rawEmail),
                'user_id' => $linkedUser?->id ? (int) $linkedUser->id : null,
                'employee_id' => (int) $employee->id,
            ];
        }

        return $recipients;
    }

    protected function resolveFallbackRevisionOrdinal(TravelRequest $tr): int
    {
        return DB::transaction(function () use ($tr): int {
            $locked = TravelRequest::where('id', $tr->id)->lockForUpdate()->first();
            $targetId = $locked ? (int) $locked->id : (int) $tr->id;

            $priorRevisionDeliveries = NotificationDeliveryLog::query()
                ->where('module', NotificationSettingService::MODULE_TRAVEL)
                ->where('notification_type', NotificationTypeRegistry::TYPE_REQUEST_REVISION_REQUESTED)
                ->where('delivery_request_key', 'like', "event:travel:request_revision_requested:%:rev_%:travel_request:{$targetId}")
                ->count();

            return $priorRevisionDeliveries + 1;
        });
    }

    protected function runSafely(string $notificationType, int $entityId, callable $callback): void
    {
        try {
            $callback();
        } catch (DuplicateDeliveryRequestException $e) {
            Log::info("Notifikasi internal Travel '{$notificationType}' dilewati karena idempotency key sudah tercatat.", [
                'notification_type' => $notificationType,
                'entity_id' => $entityId,
                'delivery_request_key' => $e->deliveryRequestKey,
                'existing_log_id' => $e->existingDeliveryLogId,
            ]);
        } catch (Throwable $e) {
            Log::error("Gagal memproses notifikasi internal Travel '{$notificationType}' (non-blocking).", [
                'notification_type' => $notificationType,
                'entity_id' => $entityId,
                'error' => VendorOutstandingReportDeliveryService::sanitizeErrorMessage($e->getMessage()),
            ]);
        }
    }

    /**
     * @param  array<string, string>  $rows
     */
    protected function buildSummaryTableHtml(string $heading, array $rows, string $headerColor = '#1e3a8a'): string
    {
        $trHtml = '';
        foreach ($rows as $label => $value) {
            $trHtml .= '<tr>'
                . '<td style="padding: 8px 12px; border: 1px solid #e5e7eb; background-color: #f9fafb; font-weight: 600; width: 36%; color: #374151; vertical-align: top;">'
                . e($label)
                . '</td>'
                . '<td style="padding: 8px 12px; border: 1px solid #e5e7eb; color: #111827; vertical-align: top;">'
                . nl2br(e($value))
                . '</td>'
                . '</tr>';
        }

        return '<div style="margin: 16px 0;">'
            . '<div style="background-color: ' . e($headerColor) . '; color: #ffffff; padding: 9px 12px; font-weight: 700; font-size: 13px; border-radius: 4px 4px 0 0;">'
            . e($heading)
            . '</div>'
            . '<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="border-collapse: collapse; font-size: 13px; border: 1px solid #e5e7eb;">'
            . $trHtml
            . '</table>'
            . '</div>';
    }

    protected function resolveActorDisplayName(?User $loadedUser, ?int $actorUserId): string
    {
        $user = $loadedUser;
        if (!$user && $actorUserId !== null) {
            $user = User::with('employee')->find($actorUserId);
        }

        if (!$user) {
            return 'Sistem EIMS';
        }

        return trim((string) ($user->employee?->full_name ?: $user->username ?: 'Pengguna EIMS'));
    }

    protected function formatSourceTypeLabel(?string $sourceType): string
    {
        return $sourceType === 'project' ? 'Project Travel' : 'SPD Travel';
    }

    protected function formatTravelCategory(?string $category): string
    {
        return strtolower((string) $category) === 'international' ? 'Internasional' : 'Domestik';
    }

    protected function formatSpdNumbers(TravelRequest $tr): string
    {
        $numbers = [];
        if ($tr->spd?->spd_number) {
            $numbers[] = (string) $tr->spd->spd_number;
        }
        if ($tr->relationLoaded('spds')) {
            foreach ($tr->spds as $s) {
                if ($s->spd_number) {
                    $numbers[] = (string) $s->spd_number;
                }
            }
        }

        $numbers = array_values(array_unique($numbers));

        return !empty($numbers) ? implode(', ', $numbers) : '-';
    }

    protected function formatServicesSummary(TravelRequest $tr): string
    {
        $labels = [];
        foreach ($tr->getRequiredServiceCategories() as $cat) {
            $labels[] = match ($cat) {
                TravelBooking::CATEGORY_FLIGHT => 'Tiket Pesawat',
                TravelBooking::CATEGORY_HOTEL => 'Akomodasi Hotel',
                TravelBooking::CATEGORY_GROUND_TRANSPORT => 'Transportasi Lokal',
                default => 'Layanan Lainnya',
            };
        }

        return !empty($labels) ? implode(', ', $labels) : '-';
    }

    protected function formatDate(mixed $date): string
    {
        if ($date instanceof CarbonInterface) {
            return $date->format('d/m/Y');
        }
        if (is_string($date) && trim($date) !== '') {
            try {
                return Carbon::parse($date)->format('d/m/Y');
            } catch (Throwable) {
                return $date;
            }
        }

        return '-';
    }

    protected function nowWibString(): string
    {
        return Carbon::now('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB';
    }
}
