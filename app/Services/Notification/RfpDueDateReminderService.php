<?php

namespace App\Services\Notification;

use App\Jobs\Notification\SendInternalNotificationEmailJob;
use App\Models\Notification\NotificationDeliveryLog;
use App\Models\Notification\NotificationSchedule;
use App\Models\Travel\TravelRfp;
use App\Services\Notification\Exceptions\DuplicateDeliveryRequestException;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RfpDueDateReminderService
{
    public const DEFAULT_UPCOMING_DAYS = 7;

    protected NotificationSettingService $settingService;
    protected InternalNotificationDispatcher $dispatcher;

    public function __construct(
        ?NotificationSettingService $settingService = null,
        ?InternalNotificationDispatcher $dispatcher = null
    ) {
        $this->settingService = $settingService ?? app(NotificationSettingService::class);
        $this->dispatcher = $dispatcher ?? app(InternalNotificationDispatcher::class);
    }

    public function getUpcomingDays(): int
    {
        $configured = (int) config('travel.rfp_due_date_reminder.upcoming_days', self::DEFAULT_UPCOMING_DAYS);

        return max(1, $configured);
    }

    /**
     * Collect and classify unpaid RFPs with due_date according to the configured frequency
     * (daily, weekly, or monthly) strictly using Asia/Jakarta calendar dates.
     *
     * @return array<string, mixed>
     */
    public function collectDigestData(
        ?CarbonInterface $referenceWib = null,
        ?int $upcomingDays = null,
        string $frequencyType = NotificationScheduleCalculator::FREQ_DAILY
    ): array {
        $tz = NotificationScheduleCalculator::DEFAULT_TIMEZONE;
        $todayWib = ($referenceWib ? Carbon::instance($referenceWib)->copy() : Carbon::now($tz))
            ->setTimezone($tz)
            ->startOfDay();

        $freq = strtolower(trim($frequencyType));
        if (!in_array($freq, [
            NotificationScheduleCalculator::FREQ_DAILY,
            NotificationScheduleCalculator::FREQ_WEEKLY,
            NotificationScheduleCalculator::FREQ_MONTHLY,
        ], true)) {
            $freq = NotificationScheduleCalculator::FREQ_DAILY;
        }

        $days = max(1, $upcomingDays ?? $this->getUpcomingDays());
        $todayStr = $todayWib->toDateString();

        $weekStart = $todayWib->copy()->startOfWeek(Carbon::MONDAY);
        $weekEnd = $todayWib->copy()->endOfWeek(Carbon::SUNDAY);
        $monthStart = $todayWib->copy()->startOfMonth();
        $monthEnd = $todayWib->copy()->endOfMonth();

        $periodEndStr = match ($freq) {
            NotificationScheduleCalculator::FREQ_WEEKLY => $weekEnd->toDateString(),
            NotificationScheduleCalculator::FREQ_MONTHLY => $monthEnd->toDateString(),
            default => $todayWib->copy()->addDays($days)->toDateString(),
        };

        $candidates = TravelRfp::with('vendor')
            ->where('status', 'unpaid')
            ->whereNotNull('due_date')
            ->get();

        $overdue = collect();
        $dueToday = collect();
        $upcoming = collect();
        $dueThisWeek = collect();
        $dueThisMonth = collect();

        foreach ($candidates as $rfp) {
            if (!$rfp->due_date) {
                continue;
            }

            $dueStr = $rfp->due_date->toDateString();

            if ($freq === NotificationScheduleCalculator::FREQ_WEEKLY) {
                if ($dueStr < $todayStr) {
                    $overdue->push($rfp);
                } elseif ($dueStr <= $periodEndStr) {
                    $dueThisWeek->push($rfp);
                    $upcoming->push($rfp);
                }
            } elseif ($freq === NotificationScheduleCalculator::FREQ_MONTHLY) {
                if ($dueStr < $todayStr) {
                    $overdue->push($rfp);
                } elseif ($dueStr <= $periodEndStr) {
                    $dueThisMonth->push($rfp);
                    $upcoming->push($rfp);
                }
            } else {
                if ($dueStr < $todayStr) {
                    $overdue->push($rfp);
                } elseif ($dueStr === $todayStr) {
                    $dueToday->push($rfp);
                } elseif ($dueStr <= $periodEndStr) {
                    $upcoming->push($rfp);
                }
            }
        }

        $overdue = $overdue->sortBy([
            ['due_date', 'asc'],
            ['rfp_date', 'asc'],
            ['rfp_number', 'asc'],
        ])->values();

        $dueToday = $dueToday->sortBy('rfp_number')->values();

        $upcoming = $upcoming->sortBy([
            ['due_date', 'asc'],
            ['rfp_number', 'asc'],
        ])->values();

        $dueThisWeek = $dueThisWeek->sortBy([
            ['due_date', 'asc'],
            ['rfp_number', 'asc'],
        ])->values();

        $dueThisMonth = $dueThisMonth->sortBy([
            ['due_date', 'asc'],
            ['rfp_number', 'asc'],
        ])->values();

        $overdueAmount = round((float) $overdue->sum('total_expenses'), 2);
        $dueTodayAmount = round((float) $dueToday->sum('total_expenses'), 2);
        $upcomingAmount = round((float) $upcoming->sum('total_expenses'), 2);
        $totalAmount = round($overdueAmount + $dueTodayAmount + $upcomingAmount, 2);

        $reminderTitle = match ($freq) {
            NotificationScheduleCalculator::FREQ_WEEKLY => 'Weekly RFP Payment Reminder',
            NotificationScheduleCalculator::FREQ_MONTHLY => 'Monthly RFP Payment Reminder',
            default => 'Daily RFP Payment Reminder',
        };

        $periodLabel = match ($freq) {
            NotificationScheduleCalculator::FREQ_WEEKLY => 'mingguan (Senin–Minggu: ' . $weekStart->format('d/m/Y') . ' s/d ' . $weekEnd->format('d/m/Y') . ')',
            NotificationScheduleCalculator::FREQ_MONTHLY => 'bulanan (' . $monthStart->format('d/m/Y') . ' s/d ' . $monthEnd->format('d/m/Y') . ')',
            default => 'harian (Upcoming ' . $days . ' hari ke depan)',
        };

        $periodStartWib = match ($freq) {
            NotificationScheduleCalculator::FREQ_WEEKLY => $weekStart->toDateString(),
            NotificationScheduleCalculator::FREQ_MONTHLY => $monthStart->toDateString(),
            default => $todayStr,
        };

        $periodRangeDisplay = match ($freq) {
            NotificationScheduleCalculator::FREQ_WEEKLY => $weekStart->format('d/m/Y') . ' – ' . $weekEnd->format('d/m/Y'),
            NotificationScheduleCalculator::FREQ_MONTHLY => $monthStart->format('d/m/Y') . ' – ' . $monthEnd->format('d/m/Y'),
            default => $todayWib->format('d/m/Y'),
        };

        return [
            'frequency_type' => $freq,
            'reminder_title' => $reminderTitle,
            'period_label' => $periodLabel,
            'period_start_wib' => $periodStartWib,
            'period_end_wib' => $periodEndStr,
            'period_range_display' => $periodRangeDisplay,
            'reference_date_wib' => $todayStr,
            'report_date_display' => $todayWib->format('d/m/Y'),
            'upcoming_days' => $days,
            'overdue' => $overdue,
            'due_today' => $dueToday,
            'upcoming' => $upcoming,
            'due_this_week' => $dueThisWeek,
            'due_this_month' => $dueThisMonth,
            'overdue_count' => $overdue->count(),
            'due_today_count' => $dueToday->count(),
            'upcoming_count' => $upcoming->count(),
            'due_this_week_count' => $dueThisWeek->count(),
            'due_this_month_count' => $dueThisMonth->count(),
            'total_count' => $overdue->count() + $dueToday->count() + $upcoming->count(),
            'overdue_amount' => $overdueAmount,
            'due_today_amount' => $dueTodayAmount,
            'upcoming_amount' => $upcomingAmount,
            'due_this_week_amount' => $freq === NotificationScheduleCalculator::FREQ_WEEKLY ? $upcomingAmount : 0.0,
            'due_this_month_amount' => $freq === NotificationScheduleCalculator::FREQ_MONTHLY ? $upcomingAmount : 0.0,
            'total_amount' => $totalAmount,
        ];
    }

    /**
     * Build template placeholders strictly matching NotificationTypeRegistry allowed_placeholders.
     *
     * @param  array<string, mixed>  $digest
     * @return array<string, string>
     */
    public function buildTemplateData(array $digest): array
    {
        return [
            'reminder_title' => (string) ($digest['reminder_title'] ?? 'Daily RFP Payment Reminder'),
            'period_label' => (string) ($digest['period_label'] ?? 'harian'),
            'report_date' => (string) $digest['report_date_display'],
            'upcoming_days' => (string) $digest['upcoming_days'],
            'total_rfp_count' => (string) $digest['total_count'],
            'total_amount_display' => $this->formatRupiah((float) $digest['total_amount']),
            'overdue_count' => (string) $digest['overdue_count'],
            'overdue_amount_display' => $this->formatRupiah((float) $digest['overdue_amount']),
            'due_today_count' => (string) $digest['due_today_count'],
            'due_today_amount_display' => $this->formatRupiah((float) $digest['due_today_amount']),
            'upcoming_count' => (string) $digest['upcoming_count'],
            'upcoming_amount_display' => $this->formatRupiah((float) $digest['upcoming_amount']),
        ];
    }

    /**
     * Build HTML body containing group summary and detailed RFP tables.
     *
     * @param  array<string, mixed>  $digest
     */
    public function buildCoreBodyHtml(array $digest): string
    {
        $todayWib = Carbon::createFromFormat('Y-m-d', $digest['reference_date_wib'], NotificationScheduleCalculator::DEFAULT_TIMEZONE)
            ->startOfDay();
        $freq = (string) ($digest['frequency_type'] ?? NotificationScheduleCalculator::FREQ_DAILY);
        $rangeDisplay = (string) ($digest['period_range_display'] ?? $digest['report_date_display']);

        $html = '<div style="margin-top: 12px;">';

        // Summary box
        $html .= '<table style="width: 100%; border-collapse: collapse; margin-bottom: 18px; font-size: 13px;">'
            . '<thead><tr style="background: #f1f5f9;">'
            . '<th style="padding: 8px 10px; border: 1px solid #cbd5e1; text-align: left;">Kategori Jatuh Tempo</th>'
            . '<th style="padding: 8px 10px; border: 1px solid #cbd5e1; text-align: center;">Jumlah RFP</th>'
            . '<th style="padding: 8px 10px; border: 1px solid #cbd5e1; text-align: right;">Total Nominal</th>'
            . '</tr></thead><tbody>'
            . '<tr>'
            . '<td style="padding: 7px 10px; border: 1px solid #cbd5e1; color: #b91c1c; font-weight: bold;">Overdue (Melewati Jatuh Tempo)</td>'
            . '<td style="padding: 7px 10px; border: 1px solid #cbd5e1; text-align: center;">' . (int) $digest['overdue_count'] . '</td>'
            . '<td style="padding: 7px 10px; border: 1px solid #cbd5e1; text-align: right;">' . e($this->formatRupiah((float) $digest['overdue_amount'])) . '</td>'
            . '</tr>';

        if ($freq === NotificationScheduleCalculator::FREQ_WEEKLY) {
            $html .= '<tr>'
                . '<td style="padding: 7px 10px; border: 1px solid #cbd5e1; color: #0369a1; font-weight: bold;">Due This Week (' . e($rangeDisplay) . ')</td>'
                . '<td style="padding: 7px 10px; border: 1px solid #cbd5e1; text-align: center;">' . (int) $digest['upcoming_count'] . '</td>'
                . '<td style="padding: 7px 10px; border: 1px solid #cbd5e1; text-align: right;">' . e($this->formatRupiah((float) $digest['upcoming_amount'])) . '</td>'
                . '</tr>';
        } elseif ($freq === NotificationScheduleCalculator::FREQ_MONTHLY) {
            $html .= '<tr>'
                . '<td style="padding: 7px 10px; border: 1px solid #cbd5e1; color: #0369a1; font-weight: bold;">Due This Month (' . e($rangeDisplay) . ')</td>'
                . '<td style="padding: 7px 10px; border: 1px solid #cbd5e1; text-align: center;">' . (int) $digest['upcoming_count'] . '</td>'
                . '<td style="padding: 7px 10px; border: 1px solid #cbd5e1; text-align: right;">' . e($this->formatRupiah((float) $digest['upcoming_amount'])) . '</td>'
                . '</tr>';
        } else {
            $html .= '<tr>'
                . '<td style="padding: 7px 10px; border: 1px solid #cbd5e1; color: #b45309; font-weight: bold;">Due Today (Jatuh Tempo Hari Ini)</td>'
                . '<td style="padding: 7px 10px; border: 1px solid #cbd5e1; text-align: center;">' . (int) $digest['due_today_count'] . '</td>'
                . '<td style="padding: 7px 10px; border: 1px solid #cbd5e1; text-align: right;">' . e($this->formatRupiah((float) $digest['due_today_amount'])) . '</td>'
                . '</tr>'
                . '<tr>'
                . '<td style="padding: 7px 10px; border: 1px solid #cbd5e1; color: #0369a1; font-weight: bold;">Upcoming (H+1 s/d H+' . (int) $digest['upcoming_days'] . ')</td>'
                . '<td style="padding: 7px 10px; border: 1px solid #cbd5e1; text-align: center;">' . (int) $digest['upcoming_count'] . '</td>'
                . '<td style="padding: 7px 10px; border: 1px solid #cbd5e1; text-align: right;">' . e($this->formatRupiah((float) $digest['upcoming_amount'])) . '</td>'
                . '</tr>';
        }

        $html .= '<tr style="background: #f8fafc; font-weight: bold;">'
            . '<td style="padding: 8px 10px; border: 1px solid #cbd5e1;">Total Digest</td>'
            . '<td style="padding: 8px 10px; border: 1px solid #cbd5e1; text-align: center;">' . (int) $digest['total_count'] . '</td>'
            . '<td style="padding: 8px 10px; border: 1px solid #cbd5e1; text-align: right;">' . e($this->formatRupiah((float) $digest['total_amount'])) . '</td>'
            . '</tr>'
            . '</tbody></table>';

        $html .= $this->renderGroupSection('1. Overdue (Melewati Jatuh Tempo)', $digest['overdue'], 'overdue', $todayWib, '#b91c1c');

        if ($freq === NotificationScheduleCalculator::FREQ_WEEKLY) {
            $html .= $this->renderGroupSection('2. Due This Week (' . $rangeDisplay . ')', $digest['upcoming'], 'upcoming', $todayWib, '#0369a1');
        } elseif ($freq === NotificationScheduleCalculator::FREQ_MONTHLY) {
            $html .= $this->renderGroupSection('2. Due This Month (' . $rangeDisplay . ')', $digest['upcoming'], 'upcoming', $todayWib, '#0369a1');
        } else {
            $html .= $this->renderGroupSection('2. Due Today (Jatuh Tempo Hari Ini)', $digest['due_today'], 'due_today', $todayWib, '#b45309');
            $html .= $this->renderGroupSection('3. Upcoming Due Date (H+1 s/d H+' . (int) $digest['upcoming_days'] . ')', $digest['upcoming'], 'upcoming', $todayWib, '#0369a1');
        }

        $html .= '</div>';

        return $html;
    }

    /**
     * Build period-scoped idempotency key for scheduled RFP Due Date Reminder.
     * - Daily:   sched:finance:rfp_due_date_reminder:email:daily:{Y-m-d}
     * - Weekly:  sched:finance:rfp_due_date_reminder:email:weekly:{o-W}
     * - Monthly: sched:finance:rfp_due_date_reminder:email:monthly:{Y-m}
     */
    public function buildPeriodDeliveryKey(string $frequencyType, CarbonInterface $referenceWib): string
    {
        $wib = Carbon::instance($referenceWib)
            ->copy()
            ->setTimezone(NotificationScheduleCalculator::DEFAULT_TIMEZONE);

        $freq = strtolower(trim($frequencyType));
        $periodSegment = match ($freq) {
            NotificationScheduleCalculator::FREQ_WEEKLY => 'weekly:' . $wib->format('o-W'),
            NotificationScheduleCalculator::FREQ_MONTHLY => 'monthly:' . $wib->format('Y-m'),
            default => 'daily:' . $wib->format('Y-m-d'),
        };

        return sprintf(
            'sched:%s:%s:%s:%s',
            NotificationSettingService::MODULE_FINANCE,
            NotificationTypeRegistry::TYPE_RFP_DUE_DATE_REMINDER,
            NotificationSettingService::CHANNEL_EMAIL,
            $periodSegment
        );
    }

    /**
     * Prevent duplicate deliveries when schedule frequency or time is changed mid-period.
     */
    protected function hasActiveDeliveryInPeriod(string $frequencyType, CarbonInterface $referenceWib): bool
    {
        $tz = NotificationScheduleCalculator::DEFAULT_TIMEZONE;
        $refWib = Carbon::instance($referenceWib)->copy()->setTimezone($tz)->startOfDay();
        $refDateStr = $refWib->toDateString();

        $targetStart = match ($frequencyType) {
            NotificationScheduleCalculator::FREQ_WEEKLY => $refWib->copy()->startOfWeek(Carbon::MONDAY)->toDateString(),
            NotificationScheduleCalculator::FREQ_MONTHLY => $refWib->copy()->startOfMonth()->toDateString(),
            default => $refDateStr,
        };

        $targetEnd = match ($frequencyType) {
            NotificationScheduleCalculator::FREQ_WEEKLY => $refWib->copy()->endOfWeek(Carbon::SUNDAY)->toDateString(),
            NotificationScheduleCalculator::FREQ_MONTHLY => $refWib->copy()->endOfMonth()->toDateString(),
            default => $refDateStr,
        };

        $activeStatuses = [
            NotificationDeliveryLog::STATUS_QUEUED,
            NotificationDeliveryLog::STATUS_PROCESSING,
            NotificationDeliveryLog::STATUS_ACCEPTED_BY_GRAPH,
        ];

        $recentLogs = NotificationDeliveryLog::query()
            ->where('module', NotificationSettingService::MODULE_FINANCE)
            ->where('notification_type', NotificationTypeRegistry::TYPE_RFP_DUE_DATE_REMINDER)
            ->where('channel', NotificationSettingService::CHANNEL_EMAIL)
            ->where('trigger_type', NotificationDeliveryLog::TRIGGER_SCHEDULED)
            ->whereIn('status', $activeStatuses)
            ->where('created_at', '>=', $refWib->copy()->subDays(35)->setTimezone(config('app.timezone', 'UTC')))
            ->lockForUpdate()
            ->get();

        foreach ($recentLogs as $log) {
            $meta = is_array($log->context_meta) ? $log->context_meta : [];
            $logRefDate = $meta['reference_date_wib'] ?? $log->created_at?->copy()->setTimezone($tz)->toDateString();
            $logStart = $meta['period_start_wib'] ?? $logRefDate;
            $logEnd = $meta['period_end_wib'] ?? $logRefDate;

            if (!$logRefDate) {
                continue;
            }

            // Overlap check between target period [targetStart..targetEnd] and existing log's period [logStart..logEnd]
            if ($logRefDate >= $targetStart && $logRefDate <= $targetEnd) {
                return true;
            }

            if ($logStart && $logEnd && $refDateStr >= $logStart && $refDateStr <= $logEnd) {
                return true;
            }
        }

        return false;
    }

    /**
     * Evaluate and atomically dispatch one scheduled slot for finance.rfp_due_date_reminder.
     *
     * @return array{status: string, delivery_log_id: ?int}
     */
    public function dispatchScheduledSlot(NotificationSchedule $candidateSchedule, CarbonInterface $nowWib): array
    {
        $dispatchedLogId = null;
        $outcome = 'skipped';

        DB::transaction(function () use ($candidateSchedule, $nowWib, &$dispatchedLogId, &$outcome): void {
            /** @var NotificationSchedule|null $lockedSchedule */
            $lockedSchedule = NotificationSchedule::query()
                ->where('id', $candidateSchedule->id)
                ->with('setting')
                ->lockForUpdate()
                ->first();

            $appTz = config('app.timezone', 'UTC');
            $nowAppTz = Carbon::instance($nowWib)->copy()->setTimezone($appTz);

            if (
                !$lockedSchedule
                || !$lockedSchedule->is_active
                || !$lockedSchedule->setting
                || !$lockedSchedule->setting->is_active
                || $lockedSchedule->next_run_at === null
                || $lockedSchedule->next_run_at->gt($nowAppTz)
            ) {
                $outcome = 'locked_out';
                return;
            }

            $frequencyType = strtolower(trim((string) ($lockedSchedule->frequency_type ?: NotificationScheduleCalculator::FREQ_DAILY)));
            $scheduledFor = $lockedSchedule->nextRunAtInScheduleTimezone() ?? $nowWib;
            $deliveryKey = $this->buildPeriodDeliveryKey($frequencyType, $scheduledFor);

            if ($this->hasActiveDeliveryInPeriod($frequencyType, $nowWib)) {
                $outcome = 'duplicate';
                $this->settingService->advanceScheduleAfterRun($lockedSchedule, $nowWib);
                return;
            }

            $digest = $this->collectDigestData($nowWib, null, $frequencyType);

            if ((int) $digest['total_count'] === 0 && !$lockedSchedule->send_when_empty) {
                $existingLog = NotificationDeliveryLog::query()
                    ->where('delivery_request_key', $deliveryKey)
                    ->lockForUpdate()
                    ->first();

                if ($existingLog) {
                    $outcome = 'duplicate';
                } else {
                    NotificationDeliveryLog::create([
                        'notification_setting_id' => $lockedSchedule->setting->id,
                        'module' => NotificationSettingService::MODULE_FINANCE,
                        'notification_type' => NotificationTypeRegistry::TYPE_RFP_DUE_DATE_REMINDER,
                        'channel' => NotificationSettingService::CHANNEL_EMAIL,
                        'trigger_type' => NotificationDeliveryLog::TRIGGER_SCHEDULED,
                        'triggered_by' => null,
                        'subject' => '[EIMS] ' . $digest['reminder_title'] . ' — ' . $digest['report_date_display'] . ' (0 Tagihan)',
                        'recipients_to_snapshot' => [],
                        'recipients_cc_snapshot' => [],
                        'context_meta' => [
                            'frequency_type' => $frequencyType,
                            'reference_date_wib' => $digest['reference_date_wib'],
                            'period_start_wib' => $digest['period_start_wib'],
                            'period_end_wib' => $digest['period_end_wib'],
                            'total_count' => 0,
                        ],
                        'total_outstanding_amount' => 0.00,
                        'unpaid_rfp_count' => 0,
                        'delivery_request_key' => $deliveryKey,
                        'status' => NotificationDeliveryLog::STATUS_SKIPPED,
                        'graph_status' => 'skipped_empty_digest',
                        'attempts' => 0,
                        'error_message' => 'Pengiriman dilewati: Tidak ada RFP UNPAID dalam kategori periode pengingat.',
                    ]);
                    $outcome = 'skipped';
                }

                $this->settingService->advanceScheduleAfterRun($lockedSchedule, $nowWib);
                return;
            }

            try {
                $log = $this->dispatcher->dispatch([
                    'module' => NotificationSettingService::MODULE_FINANCE,
                    'notification_type' => NotificationTypeRegistry::TYPE_RFP_DUE_DATE_REMINDER,
                    'channel' => NotificationSettingService::CHANNEL_EMAIL,
                    'trigger_type' => NotificationDeliveryLog::TRIGGER_SCHEDULED,
                    'triggered_by' => null,
                    'idempotency_key' => $deliveryKey,
                    'dynamic_to' => [],
                    'dynamic_cc' => [],
                    'template_data' => $this->buildTemplateData($digest),
                    'greeting_html' => '<p>Kepada Yth. <strong>Tim Finance &amp; Accounting</strong>,</p>',
                    'core_body_html' => $this->buildCoreBodyHtml($digest),
                    'context_meta' => [
                        'frequency_type' => $frequencyType,
                        'reminder_title' => $digest['reminder_title'],
                        'reference_date_wib' => $digest['reference_date_wib'],
                        'period_start_wib' => $digest['period_start_wib'],
                        'period_end_wib' => $digest['period_end_wib'],
                        'upcoming_days' => $digest['upcoming_days'],
                        'overdue_count' => $digest['overdue_count'],
                        'due_today_count' => $digest['due_today_count'],
                        'upcoming_count' => $digest['upcoming_count'],
                        'total_count' => $digest['total_count'],
                        'total_amount' => $digest['total_amount'],
                    ],
                ], dispatchJob: false);

                $log->update([
                    'total_outstanding_amount' => $digest['total_amount'],
                    'unpaid_rfp_count' => $digest['total_count'],
                ]);

                if ($log->status === NotificationDeliveryLog::STATUS_QUEUED) {
                    $dispatchedLogId = (int) $log->id;
                    $outcome = 'dispatched';
                } else {
                    $outcome = 'failed';
                }
            } catch (DuplicateDeliveryRequestException $dup) {
                $outcome = 'duplicate';
                Log::warning('Scheduled RFP Due Date Reminder skipped duplicate delivery request key', [
                    'schedule_id' => $lockedSchedule->id,
                    'delivery_request_key' => $dup->deliveryRequestKey,
                    'existing_delivery_log_id' => $dup->existingDeliveryLogId,
                ]);
            }

            $this->settingService->advanceScheduleAfterRun($lockedSchedule, $nowWib);
        });

        if ($dispatchedLogId !== null) {
            SendInternalNotificationEmailJob::dispatch($dispatchedLogId);
        }

        return [
            'status' => $outcome,
            'delivery_log_id' => $dispatchedLogId,
        ];
    }

    /**
     * @param  Collection<int, TravelRfp>  $items
     */
    protected function renderGroupSection(
        string $title,
        Collection $items,
        string $groupType,
        CarbonInterface $todayWib,
        string $accentColor
    ): string {
        if ($items->isEmpty()) {
            return '';
        }

        $rows = '';
        foreach ($items->values() as $idx => $rfp) {
            $dueStart = $rfp->due_date->copy()->startOfDay();
            $diffDays = (int) $todayWib->diffInDays($dueStart, false);

            $timingLabel = match ($groupType) {
                'overdue' => 'Terlambat ' . abs($diffDays) . ' hari',
                'due_today' => 'Jatuh Tempo Hari Ini',
                default => $diffDays === 0 ? 'Jatuh Tempo Hari Ini' : 'H-' . $diffDays,
            };

            $vendorDisplay = $rfp->vendor
                ? trim($rfp->vendor->name . ($rfp->vendor->code ? ' (' . $rfp->vendor->code . ')' : ''))
                : '-';

            $rows .= '<tr>'
                . '<td style="padding: 6px 8px; border: 1px solid #cbd5e1; text-align: center;">' . ($idx + 1) . '</td>'
                . '<td style="padding: 6px 8px; border: 1px solid #cbd5e1; font-family: monospace;">' . e($rfp->rfp_number) . '</td>'
                . '<td style="padding: 6px 8px; border: 1px solid #cbd5e1; font-family: monospace;">' . e($rfp->invoice_number) . '</td>'
                . '<td style="padding: 6px 8px; border: 1px solid #cbd5e1;">' . e($vendorDisplay) . '</td>'
                . '<td style="padding: 6px 8px; border: 1px solid #cbd5e1; text-align: center;">' . e($rfp->rfp_date->format('d/m/Y')) . '</td>'
                . '<td style="padding: 6px 8px; border: 1px solid #cbd5e1; text-align: center;">' . e($rfp->due_date->format('d/m/Y')) . '</td>'
                . '<td style="padding: 6px 8px; border: 1px solid #cbd5e1; color: ' . $accentColor . '; font-weight: bold;">' . e($timingLabel) . '</td>'
                . '<td style="padding: 6px 8px; border: 1px solid #cbd5e1; text-align: right; font-family: monospace;">' . e($this->formatRupiah((float) $rfp->total_expenses)) . '</td>'
                . '<td style="padding: 6px 8px; border: 1px solid #cbd5e1; text-align: center;">' . e(strtoupper((string) $rfp->status)) . '</td>'
                . '</tr>';
        }

        return '<h4 style="margin: 16px 0 8px 0; color: ' . $accentColor . '; font-size: 14px;">' . e($title) . '</h4>'
            . '<table style="width: 100%; border-collapse: collapse; margin-bottom: 14px; font-size: 12px;">'
            . '<thead><tr style="background: #f8fafc;">'
            . '<th style="padding: 7px 8px; border: 1px solid #cbd5e1;">No.</th>'
            . '<th style="padding: 7px 8px; border: 1px solid #cbd5e1; text-align: left;">No. RFP</th>'
            . '<th style="padding: 7px 8px; border: 1px solid #cbd5e1; text-align: left;">No. Invoice</th>'
            . '<th style="padding: 7px 8px; border: 1px solid #cbd5e1; text-align: left;">Vendor</th>'
            . '<th style="padding: 7px 8px; border: 1px solid #cbd5e1;">Tgl RFP</th>'
            . '<th style="padding: 7px 8px; border: 1px solid #cbd5e1;">Due Date</th>'
            . '<th style="padding: 7px 8px; border: 1px solid #cbd5e1; text-align: left;">Keterangan</th>'
            . '<th style="padding: 7px 8px; border: 1px solid #cbd5e1; text-align: right;">Total Tagihan</th>'
            . '<th style="padding: 7px 8px; border: 1px solid #cbd5e1;">Status</th>'
            . '</tr></thead><tbody>' . $rows . '</tbody></table>';
    }

    protected function formatRupiah(float $amount): string
    {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }
}
