<?php

namespace App\Services\Notification;

use App\Models\Notification\NotificationSchedule;
use Carbon\CarbonInterface;
use DateTimeZone;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class NotificationScheduleCalculator
{
    public const FREQ_DAILY = 'daily';
    public const FREQ_WEEKLY = 'weekly';
    public const FREQ_BIWEEKLY = 'biweekly';
    public const FREQ_MONTHLY = 'monthly';

    public const ALLOWED_FREQUENCIES = [
        self::FREQ_DAILY,
        self::FREQ_WEEKLY,
        self::FREQ_BIWEEKLY,
        self::FREQ_MONTHLY,
    ];

    public const MONTHLY_DAY_OF_MONTH = 'day_of_month';
    public const MONTHLY_DAY_PATTERN = 'day_pattern';

    public const ALLOWED_MONTHLY_TYPES = [
        self::MONTHLY_DAY_OF_MONTH,
        self::MONTHLY_DAY_PATTERN,
    ];

    public const ORDINAL_FIRST = 'first';
    public const ORDINAL_SECOND = 'second';
    public const ORDINAL_THIRD = 'third';
    public const ORDINAL_FOURTH = 'fourth';
    public const ORDINAL_LAST = 'last';

    public const ALLOWED_ORDINALS = [
        self::ORDINAL_FIRST,
        self::ORDINAL_SECOND,
        self::ORDINAL_THIRD,
        self::ORDINAL_FOURTH,
        self::ORDINAL_LAST,
    ];

    public const DEFAULT_TIMEZONE = 'Asia/Jakarta';
    public const DEFAULT_TIME_OF_DAY = '08:00:00';

    /**
     * ISO-8601 weekday labels in Bahasa Indonesia (1=Senin .. 7=Minggu).
     *
     * @var array<int, string>
     */
    public const DAY_OF_WEEK_LABELS = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    /**
     * Ordinal labels in Bahasa Indonesia.
     *
     * @var array<string, string>
     */
    public const ORDINAL_LABELS = [
        self::ORDINAL_FIRST => 'Pertama',
        self::ORDINAL_SECOND => 'Kedua',
        self::ORDINAL_THIRD => 'Ketiga',
        self::ORDINAL_FOURTH => 'Keempat',
        self::ORDINAL_LAST => 'Terakhir',
    ];

    /**
     * Validate and normalize a schedule configuration array.
     *
     * @param  array<string, mixed>  $input
     * @return array{
     *     frequency_type: string,
     *     day_of_week: int|null,
     *     time_of_day: string,
     *     timezone: string,
     *     anchor_date: string|null,
     *     monthly_type: string|null,
     *     day_of_month: int|null,
     *     monthly_week_ordinal: string|null,
     *     monthly_day_of_week: int|null,
     *     is_active: bool,
     *     send_when_empty: bool
     * }
     *
     * @throws ValidationException
     */
    public function validateAndNormalize(array $input): array
    {
        $errors = [];

        $frequencyType = strtolower(trim((string) ($input['frequency_type'] ?? '')));
        if (!in_array($frequencyType, self::ALLOWED_FREQUENCIES, true)) {
            $errors['frequency_type'][] = 'Frekuensi jadwal wajib dipilih (daily, weekly, biweekly, atau monthly).';
        }

        $timezone = trim((string) ($input['timezone'] ?? self::DEFAULT_TIMEZONE));
        if ($timezone === '') {
            $timezone = self::DEFAULT_TIMEZONE;
        }
        if (!in_array($timezone, DateTimeZone::listIdentifiers(), true)) {
            $errors['timezone'][] = "Zona waktu '{$timezone}' tidak valid.";
        }

        $rawTime = trim((string) ($input['time_of_day'] ?? ''));
        $normalizedTime = $this->parseAndNormalizeTime($rawTime);
        if ($normalizedTime === null) {
            $errors['time_of_day'][] = 'Format jam pengiriman tidak valid. Gunakan format 24 jam HH:MM atau HH:MM:SS (contoh: 08:00).';
        }

        $isActive = $this->normalizeBoolean($input['is_active'] ?? true, true);
        $sendWhenEmpty = $this->normalizeBoolean($input['send_when_empty'] ?? false, false);

        $dayOfWeek = null;
        $anchorDate = null;
        $monthlyType = null;
        $dayOfMonth = null;
        $monthlyWeekOrdinal = null;
        $monthlyDayOfWeek = null;

        if ($frequencyType === self::FREQ_WEEKLY) {
            $dayOfWeek = $this->parseIsoDayOfWeek($input['day_of_week'] ?? null);
            if ($dayOfWeek === null) {
                $errors['day_of_week'][] = 'Hari pengiriman wajib dipilih (1=Senin s/d 7=Minggu) untuk jadwal mingguan.';
            }
        } elseif ($frequencyType === self::FREQ_BIWEEKLY) {
            $anchorCarbon = $this->parseStrictCalendarDate($input['anchor_date'] ?? null, !isset($errors['timezone']) ? $timezone : self::DEFAULT_TIMEZONE);
            if ($anchorCarbon === null) {
                $errors['anchor_date'][] = 'Tanggal acuan (anchor date) wajib diisi dengan tanggal kalender yang valid (YYYY-MM-DD) untuk jadwal dua mingguan.';
            } else {
                $anchorDate = $anchorCarbon->format('Y-m-d');
            }

            $rawDow = $input['day_of_week'] ?? null;
            if ($rawDow !== null && $rawDow !== '') {
                $parsedDow = $this->parseIsoDayOfWeek($rawDow);
                if ($parsedDow === null) {
                    $errors['day_of_week'][] = 'Hari pengiriman tidak valid (gunakan 1=Senin s/d 7=Minggu).';
                } elseif ($anchorCarbon !== null && $parsedDow !== $anchorCarbon->dayOfWeekIso) {
                    $expectedLabel = self::DAY_OF_WEEK_LABELS[$anchorCarbon->dayOfWeekIso] ?? (string) $anchorCarbon->dayOfWeekIso;
                    $selectedLabel = self::DAY_OF_WEEK_LABELS[$parsedDow] ?? (string) $parsedDow;
                    $errors['anchor_date'][] = "Tanggal acuan ({$anchorDate}, hari {$expectedLabel}) harus jatuh pada hari pengiriman yang dipilih ({$selectedLabel}).";
                } else {
                    $dayOfWeek = $parsedDow;
                }
            } elseif ($anchorCarbon !== null) {
                $dayOfWeek = $anchorCarbon->dayOfWeekIso;
            }
        } elseif ($frequencyType === self::FREQ_MONTHLY) {
            $rawMonthlyType = strtolower(trim((string) ($input['monthly_type'] ?? '')));
            if (!in_array($rawMonthlyType, self::ALLOWED_MONTHLY_TYPES, true)) {
                $errors['monthly_type'][] = 'Tipe pola bulanan wajib dipilih (day_of_month atau day_pattern).';
            } else {
                $monthlyType = $rawMonthlyType;

                if ($monthlyType === self::MONTHLY_DAY_OF_MONTH) {
                    $parsedDom = $this->parseStrictIntInRange($input['day_of_month'] ?? null, 1, 31);
                    if ($parsedDom === null) {
                        $errors['day_of_month'][] = 'Tanggal pengiriman bulanan wajib berupa angka antara 1 sampai 31.';
                    } else {
                        $dayOfMonth = $parsedDom;
                    }
                } elseif ($monthlyType === self::MONTHLY_DAY_PATTERN) {
                    $rawOrdinal = strtolower(trim((string) ($input['monthly_week_ordinal'] ?? '')));
                    if (!in_array($rawOrdinal, self::ALLOWED_ORDINALS, true)) {
                        $errors['monthly_week_ordinal'][] = 'Urutan minggu dalam bulan wajib dipilih (first, second, third, fourth, atau last).';
                    } else {
                        $monthlyWeekOrdinal = $rawOrdinal;
                    }

                    $parsedMdow = $this->parseIsoDayOfWeek($input['monthly_day_of_week'] ?? null);
                    if ($parsedMdow === null) {
                        $errors['monthly_day_of_week'][] = 'Hari dalam minggu untuk pola bulanan wajib dipilih (1=Senin s/d 7=Minggu).';
                    } else {
                        $monthlyDayOfWeek = $parsedMdow;
                    }
                }
            }
        }

        if (!empty($errors)) {
            throw ValidationException::withMessages($errors);
        }

        return [
            'frequency_type' => $frequencyType,
            'day_of_week' => $dayOfWeek,
            'time_of_day' => $normalizedTime,
            'timezone' => $timezone,
            'anchor_date' => $anchorDate,
            'monthly_type' => $monthlyType,
            'day_of_month' => $dayOfMonth,
            'monthly_week_ordinal' => $monthlyWeekOrdinal,
            'monthly_day_of_week' => $monthlyDayOfWeek,
            'is_active' => $isActive,
            'send_when_empty' => $sendWhenEmpty,
        ];
    }

    /**
     * Calculate the strictly next scheduled execution datetime (> $after) in the schedule's configured timezone.
     *
     * @param  NotificationSchedule|array<string, mixed>  $scheduleOrConfig
     * @throws ValidationException
     */
    public function calculateNextRunAt(
        NotificationSchedule|array $scheduleOrConfig,
        ?CarbonInterface $after = null
    ): Carbon {
        $config = $scheduleOrConfig instanceof NotificationSchedule
            ? $this->extractConfigFromModel($scheduleOrConfig)
            : $scheduleOrConfig;

        $normalized = $this->validateAndNormalize($config);
        $timezone = $normalized['timezone'];

        [$hour, $minute, $second] = array_map('intval', explode(':', $normalized['time_of_day']));

        $afterInTz = $after !== null
            ? Carbon::instance($after)->copy()->setTimezone($timezone)
            : Carbon::now($timezone);

        return match ($normalized['frequency_type']) {
            self::FREQ_DAILY => $this->calculateDailyNextRun(
                $afterInTz,
                $hour,
                $minute,
                $second
            ),
            self::FREQ_WEEKLY => $this->calculateWeeklyNextRun(
                $afterInTz,
                (int) $normalized['day_of_week'],
                $hour,
                $minute,
                $second
            ),
            self::FREQ_BIWEEKLY => $this->calculateBiweeklyNextRun(
                $afterInTz,
                (string) $normalized['anchor_date'],
                $hour,
                $minute,
                $second,
                $timezone
            ),
            self::FREQ_MONTHLY => $this->calculateMonthlyNextRun(
                $afterInTz,
                (string) $normalized['monthly_type'],
                $normalized['day_of_month'],
                $normalized['monthly_week_ordinal'],
                $normalized['monthly_day_of_week'],
                $hour,
                $minute,
                $second,
                $timezone
            ),
        };
    }

    /**
     * Build a concise Bahasa Indonesia description of a schedule configuration.
     *
     * @param  NotificationSchedule|array<string, mixed>  $scheduleOrConfig
     */
    public function describeSchedule(NotificationSchedule|array $scheduleOrConfig): string
    {
        $config = $scheduleOrConfig instanceof NotificationSchedule
            ? $this->extractConfigFromModel($scheduleOrConfig)
            : $scheduleOrConfig;

        $normalized = $this->validateAndNormalize($config);
        $shortTime = substr($normalized['time_of_day'], 0, 5);
        $tzLabel = $normalized['timezone'] === 'Asia/Jakarta' ? 'WIB' : $normalized['timezone'];

        if ($normalized['frequency_type'] === self::FREQ_DAILY) {
            return "Harian: Setiap hari pukul {$shortTime} {$tzLabel}";
        }

        if ($normalized['frequency_type'] === self::FREQ_WEEKLY) {
            $dayLabel = self::DAY_OF_WEEK_LABELS[(int) $normalized['day_of_week']] ?? '';

            return "Mingguan: Setiap {$dayLabel} pukul {$shortTime} {$tzLabel}";
        }

        if ($normalized['frequency_type'] === self::FREQ_BIWEEKLY) {
            $dayLabel = self::DAY_OF_WEEK_LABELS[(int) $normalized['day_of_week']] ?? '';

            return "Dua Mingguan: Setiap 14 hari ({$dayLabel}) mulai {$normalized['anchor_date']} pukul {$shortTime} {$tzLabel}";
        }

        if ($normalized['monthly_type'] === self::MONTHLY_DAY_OF_MONTH) {
            return "Bulanan: Setiap tanggal {$normalized['day_of_month']} pukul {$shortTime} {$tzLabel}";
        }

        $ordLabel = self::ORDINAL_LABELS[(string) $normalized['monthly_week_ordinal']] ?? '';
        $dayLabel = self::DAY_OF_WEEK_LABELS[(int) $normalized['monthly_day_of_week']] ?? '';

        return "Bulanan: Setiap {$dayLabel} {$ordLabel} pukul {$shortTime} {$tzLabel}";
    }

    /**
     * Daily calculation: next occurrence at H:i:s strictly after $afterInTz in the schedule's timezone.
     */
    protected function calculateDailyNextRun(
        Carbon $afterInTz,
        int $hour,
        int $minute,
        int $second
    ): Carbon {
        $candidate = $afterInTz->copy()->setTime($hour, $minute, $second);

        if ($candidate->lte($afterInTz)) {
            $candidate->addDay()->setTime($hour, $minute, $second);
        }

        return $candidate;
    }

    /**
     * Weekly calculation: next occurrence of $targetIsoWeekday at H:i:s strictly after $afterInTz.
     */
    protected function calculateWeeklyNextRun(
        Carbon $afterInTz,
        int $targetIsoWeekday,
        int $hour,
        int $minute,
        int $second
    ): Carbon {
        $candidate = $afterInTz->copy()->setTime($hour, $minute, $second);
        $daysDiff = ($targetIsoWeekday - $candidate->dayOfWeekIso + 7) % 7;
        $candidate->addDays($daysDiff);

        if ($candidate->lte($afterInTz)) {
            $candidate->addDays(7)->setTime($hour, $minute, $second);
        }

        return $candidate;
    }

    /**
     * Biweekly calculation: exact 14-day intervals anchored at $anchorDate at H:i:s strictly after $afterInTz.
     */
    protected function calculateBiweeklyNextRun(
        Carbon $afterInTz,
        string $anchorDate,
        int $hour,
        int $minute,
        int $second,
        string $timezone
    ): Carbon {
        [$y, $m, $d] = array_map('intval', explode('-', $anchorDate));
        $anchorDateTime = Carbon::create($y, $m, $d, $hour, $minute, $second, $timezone);

        // If the anchor datetime itself is still in the future, wait until the anchor datetime
        if ($anchorDateTime->gt($afterInTz)) {
            return $anchorDateTime;
        }

        $daysElapsed = (int) $anchorDateTime->copy()->startOfDay()->diffInDays(
            $afterInTz->copy()->startOfDay(),
            false
        );

        $cycles = intdiv(max(0, $daysElapsed), 14);
        $candidate = $anchorDateTime->copy()->addDays($cycles * 14)->setTime($hour, $minute, $second);

        while ($candidate->lte($afterInTz)) {
            $candidate->addDays(14)->setTime($hour, $minute, $second);
        }

        return $candidate;
    }

    /**
     * Monthly calculation supporting both fixed day-of-month (with short-month clamping)
     * and ordinal weekday pattern (first, second, third, fourth, last).
     */
    protected function calculateMonthlyNextRun(
        Carbon $afterInTz,
        string $monthlyType,
        ?int $dayOfMonth,
        ?string $ordinal,
        ?int $monthlyDayOfWeek,
        int $hour,
        int $minute,
        int $second,
        string $timezone
    ): Carbon {
        $year = $afterInTz->year;
        $month = $afterInTz->month;

        $candidate = $this->buildMonthlyCandidate(
            $year,
            $month,
            $monthlyType,
            $dayOfMonth,
            $ordinal,
            $monthlyDayOfWeek,
            $hour,
            $minute,
            $second,
            $timezone
        );

        if ($candidate->lte($afterInTz)) {
            // Advance strictly from day 1 of the month to prevent PHP 31st month-overflow bugs
            $nextMonthStart = Carbon::create($year, $month, 1, 0, 0, 0, $timezone)->addMonthNoOverflow();

            $candidate = $this->buildMonthlyCandidate(
                $nextMonthStart->year,
                $nextMonthStart->month,
                $monthlyType,
                $dayOfMonth,
                $ordinal,
                $monthlyDayOfWeek,
                $hour,
                $minute,
                $second,
                $timezone
            );
        }

        return $candidate;
    }

    /**
     * Build the scheduled datetime within a specific (year, month).
     */
    protected function buildMonthlyCandidate(
        int $year,
        int $month,
        string $monthlyType,
        ?int $dayOfMonth,
        ?string $ordinal,
        ?int $monthlyDayOfWeek,
        int $hour,
        int $minute,
        int $second,
        string $timezone
    ): Carbon {
        $firstOfMonth = Carbon::create($year, $month, 1, $hour, $minute, $second, $timezone);

        if ($monthlyType === self::MONTHLY_DAY_OF_MONTH) {
            $effectiveDay = min((int) $dayOfMonth, $firstOfMonth->daysInMonth);

            return Carbon::create($year, $month, $effectiveDay, $hour, $minute, $second, $timezone);
        }

        // monthly_type === 'day_pattern'
        $targetWeekday = (int) $monthlyDayOfWeek;

        if ($ordinal === self::ORDINAL_LAST) {
            $lastOfMonth = $firstOfMonth->copy()->endOfMonth()->setTime($hour, $minute, $second);
            $daysBack = ($lastOfMonth->dayOfWeekIso - $targetWeekday + 7) % 7;

            return $lastOfMonth->subDays($daysBack)->setTime($hour, $minute, $second);
        }

        $ordinalIndexMap = [
            self::ORDINAL_FIRST => 0,
            self::ORDINAL_SECOND => 1,
            self::ORDINAL_THIRD => 2,
            self::ORDINAL_FOURTH => 3,
        ];

        $weekOffset = $ordinalIndexMap[(string) $ordinal] ?? 0;
        $daysOffset = ($targetWeekday - $firstOfMonth->dayOfWeekIso + 7) % 7;
        $day = 1 + $daysOffset + ($weekOffset * 7);

        return Carbon::create($year, $month, $day, $hour, $minute, $second, $timezone);
    }

    /**
     * Extract raw schedule configuration array from a NotificationSchedule model.
     *
     * @return array<string, mixed>
     */
    protected function extractConfigFromModel(NotificationSchedule $schedule): array
    {
        return [
            'frequency_type' => $schedule->frequency_type,
            'day_of_week' => $schedule->day_of_week,
            'time_of_day' => $schedule->time_of_day,
            'timezone' => $schedule->timezone ?: self::DEFAULT_TIMEZONE,
            'anchor_date' => $schedule->anchor_date instanceof CarbonInterface
                ? $schedule->anchor_date->format('Y-m-d')
                : $schedule->anchor_date,
            'monthly_type' => $schedule->monthly_type,
            'day_of_month' => $schedule->day_of_month,
            'monthly_week_ordinal' => $schedule->monthly_week_ordinal,
            'monthly_day_of_week' => $schedule->monthly_day_of_week,
            'is_active' => $schedule->is_active ?? true,
            'send_when_empty' => $schedule->send_when_empty ?? false,
        ];
    }

    protected function parseAndNormalizeTime(string $rawTime): ?string
    {
        if ($rawTime === '') {
            return null;
        }

        if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/', $rawTime, $matches)) {
            return null;
        }

        $hour = $matches[1];
        $minute = $matches[2];
        $second = $matches[3] ?? '00';

        return "{$hour}:{$minute}:{$second}";
    }

    protected function parseIsoDayOfWeek(mixed $value): ?int
    {
        return $this->parseStrictIntInRange($value, 1, 7);
    }

    protected function parseStrictIntInRange(mixed $value, int $min, int $max): ?int
    {
        if (is_bool($value) || $value === null || $value === '') {
            return null;
        }

        if (is_int($value)) {
            return ($value >= $min && $value <= $max) ? $value : null;
        }

        if (is_string($value) && preg_match('/^\d+$/', trim($value))) {
            $intVal = (int) trim($value);

            return ($intVal >= $min && $intVal <= $max) ? $intVal : null;
        }

        return null;
    }

    protected function parseStrictCalendarDate(mixed $value, string $timezone): ?Carbon
    {
        if ($value instanceof CarbonInterface) {
            return Carbon::create($value->year, $value->month, $value->day, 0, 0, 0, $timezone);
        }

        if (!is_string($value)) {
            return null;
        }

        $trimmed = trim($value);
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $trimmed, $m)) {
            return null;
        }

        $year = (int) $m[1];
        $month = (int) $m[2];
        $day = (int) $m[3];

        if (!checkdate($month, $day, $year)) {
            return null;
        }

        return Carbon::create($year, $month, $day, 0, 0, 0, $timezone);
    }

    protected function normalizeBoolean(mixed $value, bool $default): bool
    {
        if ($value === null) {
            return $default;
        }

        if (is_bool($value)) {
            return $value;
        }

        $filtered = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        return $filtered ?? $default;
    }
}
