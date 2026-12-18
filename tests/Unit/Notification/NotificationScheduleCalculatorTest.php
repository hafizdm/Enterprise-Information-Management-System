<?php

namespace Tests\Unit\Notification;

use App\Services\Notification\NotificationScheduleCalculator;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class NotificationScheduleCalculatorTest extends TestCase
{
    protected NotificationScheduleCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new NotificationScheduleCalculator();
    }

    public function test_weekly_schedule_calculates_same_day_when_time_has_not_passed(): void
    {
        // Monday 2026-11-30 07:30:00 WIB -> Monday 08:00:00 WIB is later today
        $after = Carbon::create(2026, 11, 30, 7, 30, 0, 'Asia/Jakarta');

        $next = $this->calculator->calculateNextRunAt([
            'frequency_type' => 'weekly',
            'day_of_week' => 1, // Monday
            'time_of_day' => '08:00',
            'timezone' => 'Asia/Jakarta',
        ], $after);

        $this->assertSame('Asia/Jakarta', $next->getTimezone()->getName());
        $this->assertSame('2026-11-30 08:00:00', $next->format('Y-m-d H:i:s'));
    }

    public function test_weekly_schedule_rolls_to_next_week_when_exact_time_or_later(): void
    {
        // Exact target second: Monday 2026-11-30 08:00:00 WIB -> must advance to Monday 2026-12-07 08:00:00 WIB
        $exactTime = Carbon::create(2026, 11, 30, 8, 0, 0, 'Asia/Jakarta');

        $nextFromExact = $this->calculator->calculateNextRunAt([
            'frequency_type' => 'weekly',
            'day_of_week' => 1,
            'time_of_day' => '08:00:00',
            'timezone' => 'Asia/Jakarta',
        ], $exactTime);

        $this->assertSame('2026-12-07 08:00:00', $nextFromExact->format('Y-m-d H:i:s'));

        // Cross-year boundary: Thursday 2026-12-31 10:00 WIB -> target Friday (5) -> 2027-01-01 08:00 WIB
        $yearEnd = Carbon::create(2026, 12, 31, 10, 0, 0, 'Asia/Jakarta');
        $nextFriday = $this->calculator->calculateNextRunAt([
            'frequency_type' => 'weekly',
            'day_of_week' => 5,
            'time_of_day' => '08:00',
        ], $yearEnd);

        $this->assertSame('2027-01-01 08:00:00', $nextFriday->format('Y-m-d H:i:s'));
    }

    public function test_biweekly_schedule_calculates_exact_14_day_intervals_from_past_anchor(): void
    {
        // Anchor: Monday 2026-11-02 (cycles: Nov 2, Nov 16, Nov 30, Dec 14, Dec 28)
        $config = [
            'frequency_type' => 'biweekly',
            'anchor_date' => '2026-11-02',
            'time_of_day' => '08:30',
            'timezone' => 'Asia/Jakarta',
        ];

        // On Thursday 2026-11-26 15:00 WIB -> next 14-day slot is 2026-11-30 08:30:00
        $after1 = Carbon::create(2026, 11, 26, 15, 0, 0, 'Asia/Jakarta');
        $next1 = $this->calculator->calculateNextRunAt($config, $after1);
        $this->assertSame('2026-11-30 08:30:00', $next1->format('Y-m-d H:i:s'));

        // On off-week Monday 2026-11-23 07:00 WIB -> MUST skip Nov 23 and hit Nov 30!
        $offWeekMonday = Carbon::create(2026, 11, 23, 7, 0, 0, 'Asia/Jakarta');
        $nextFromOffWeek = $this->calculator->calculateNextRunAt($config, $offWeekMonday);
        $this->assertSame('2026-11-30 08:30:00', $nextFromOffWeek->format('Y-m-d H:i:s'));

        // Right after 2026-11-30 08:30:00 WIB -> advances +14 days to 2026-12-14 08:30:00
        $afterSlot = Carbon::create(2026, 11, 30, 8, 30, 0, 'Asia/Jakarta');
        $next2 = $this->calculator->calculateNextRunAt($config, $afterSlot);
        $this->assertSame('2026-12-14 08:30:00', $next2->format('Y-m-d H:i:s'));
    }

    public function test_biweekly_schedule_waits_for_future_anchor_date(): void
    {
        // Current date: 2026-11-26, future anchor: Monday 2026-12-14
        $after = Carbon::create(2026, 11, 26, 9, 0, 0, 'Asia/Jakarta');

        $next = $this->calculator->calculateNextRunAt([
            'frequency_type' => 'biweekly',
            'day_of_week' => 1,
            'anchor_date' => '2026-12-14',
            'time_of_day' => '09:00',
            'timezone' => 'Asia/Jakarta',
        ], $after);

        $this->assertSame('2026-12-14 09:00:00', $next->format('Y-m-d H:i:s'));
    }

    public function test_monthly_day_of_month_handles_standard_days_and_short_month_clamping(): void
    {
        $config31 = [
            'frequency_type' => 'monthly',
            'monthly_type' => 'day_of_month',
            'day_of_month' => 31,
            'time_of_day' => '08:00',
            'timezone' => 'Asia/Jakarta',
        ];

        // 1. From Jan 31, 2027 08:05 WIB -> Feb 2027 (non-leap) clamps to 2027-02-28 08:00:00 (no March overflow!)
        $jan31After = Carbon::create(2027, 1, 31, 8, 5, 0, 'Asia/Jakarta');
        $febNonLeap = $this->calculator->calculateNextRunAt($config31, $jan31After);
        $this->assertSame('2027-02-28 08:00:00', $febNonLeap->format('Y-m-d H:i:s'));

        // 2. From Jan 31, 2028 08:00 WIB -> Feb 2028 (leap year!) clamps to 2028-02-29 08:00:00
        $jan31Leap = Carbon::create(2028, 1, 31, 8, 0, 0, 'Asia/Jakarta');
        $febLeap = $this->calculator->calculateNextRunAt($config31, $jan31Leap);
        $this->assertSame('2028-02-29 08:00:00', $febLeap->format('Y-m-d H:i:s'));

        // 3. From Mar 31, 2028 09:00 WIB -> April (30 days) clamps to 2028-04-30 08:00:00
        $mar31After = Carbon::create(2028, 3, 31, 9, 0, 0, 'Asia/Jakarta');
        $apr30 = $this->calculator->calculateNextRunAt($config31, $mar31After);
        $this->assertSame('2028-04-30 08:00:00', $apr30->format('Y-m-d H:i:s'));
    }

    public function test_monthly_day_pattern_calculates_ordinal_weekdays_accurately(): void
    {
        // First Monday (monthly_week_ordinal='first', monthly_day_of_week=1)
        // Dec 2026 starts on Tuesday Dec 1 -> First Monday is Dec 7, 2026
        $after = Carbon::create(2026, 11, 26, 15, 0, 0, 'Asia/Jakarta');
        $firstMon = $this->calculator->calculateNextRunAt([
            'frequency_type' => 'monthly',
            'monthly_type' => 'day_pattern',
            'monthly_week_ordinal' => 'first',
            'monthly_day_of_week' => 1,
            'time_of_day' => '08:00',
            'timezone' => 'Asia/Jakarta',
        ], $after);
        // Nov 2026 first Monday was Nov 2 (already passed on Nov 26) -> advances to Dec 7, 2026
        $this->assertSame('2026-12-07 08:00:00', $firstMon->format('Y-m-d H:i:s'));

        // Last Friday (monthly_week_ordinal='last', monthly_day_of_week=5)
        // On Nov 26, 2026 -> Nov 2026 ends Mon Nov 30 -> Last Friday of Nov 2026 is Nov 27, 2026!
        $lastFriNov = $this->calculator->calculateNextRunAt([
            'frequency_type' => 'monthly',
            'monthly_type' => 'day_pattern',
            'monthly_week_ordinal' => 'last',
            'monthly_day_of_week' => 5,
            'time_of_day' => '16:00',
            'timezone' => 'Asia/Jakarta',
        ], $after);
        $this->assertSame('2026-11-27 16:00:00', $lastFriNov->format('Y-m-d H:i:s'));

        // After Nov 27, 2026 16:00 -> Dec 2026 ends Thu Dec 31 -> Last Friday of Dec 2026 is Dec 25, 2026!
        $lastFriDec = $this->calculator->calculateNextRunAt([
            'frequency_type' => 'monthly',
            'monthly_type' => 'day_pattern',
            'monthly_week_ordinal' => 'last',
            'monthly_day_of_week' => 5,
            'time_of_day' => '16:00',
            'timezone' => 'Asia/Jakarta',
        ], $lastFriNov);
        $this->assertSame('2026-12-25 16:00:00', $lastFriDec->format('Y-m-d H:i:s'));
    }

    public function test_validate_and_normalize_clears_irrelevant_fields_and_describes_schedule(): void
    {
        $normalized = $this->calculator->validateAndNormalize([
            'frequency_type' => 'weekly',
            'day_of_week' => '1',
            'time_of_day' => '08:15',
            'anchor_date' => '2026-11-30', // stale field from previous mode
            'monthly_type' => 'day_of_month',
            'day_of_month' => 15,
        ]);

        $this->assertSame('weekly', $normalized['frequency_type']);
        $this->assertSame(1, $normalized['day_of_week']);
        $this->assertSame('08:15:00', $normalized['time_of_day']);
        $this->assertSame('Asia/Jakarta', $normalized['timezone']);
        $this->assertNull($normalized['anchor_date']);
        $this->assertNull($normalized['monthly_type']);
        $this->assertNull($normalized['day_of_month']);
        $this->assertSame('Mingguan: Setiap Senin pukul 08:15 WIB', $this->calculator->describeSchedule($normalized));
    }

    public function test_invalid_schedule_configurations_throw_validation_exception(): void
    {
        $invalidCases = [
            'invalid_frequency' => [
                'input' => ['frequency_type' => 'hourly', 'time_of_day' => '08:00'],
                'error_key' => 'frequency_type',
            ],
            'invalid_time' => [
                'input' => ['frequency_type' => 'weekly', 'day_of_week' => 1, 'time_of_day' => '25:00'],
                'error_key' => 'time_of_day',
            ],
            'invalid_timezone' => [
                'input' => ['frequency_type' => 'weekly', 'day_of_week' => 1, 'time_of_day' => '08:00', 'timezone' => 'Mars/Olympus'],
                'error_key' => 'timezone',
            ],
            'missing_weekly_day' => [
                'input' => ['frequency_type' => 'weekly', 'time_of_day' => '08:00'],
                'error_key' => 'day_of_week',
            ],
            'non_leap_feb_29_anchor' => [
                'input' => ['frequency_type' => 'biweekly', 'anchor_date' => '2026-02-29', 'time_of_day' => '08:00'],
                'error_key' => 'anchor_date',
            ],
            'mismatched_biweekly_weekday_and_anchor' => [
                // 2026-11-30 is Monday (1), but day_of_week=3 (Wednesday) is passed
                'input' => ['frequency_type' => 'biweekly', 'day_of_week' => 3, 'anchor_date' => '2026-11-30', 'time_of_day' => '08:00'],
                'error_key' => 'anchor_date',
            ],
            'out_of_range_day_of_month' => [
                'input' => ['frequency_type' => 'monthly', 'monthly_type' => 'day_of_month', 'day_of_month' => 32, 'time_of_day' => '08:00'],
                'error_key' => 'day_of_month',
            ],
            'invalid_monthly_ordinal' => [
                'input' => ['frequency_type' => 'monthly', 'monthly_type' => 'day_pattern', 'monthly_week_ordinal' => 'fifth', 'monthly_day_of_week' => 1, 'time_of_day' => '08:00'],
                'error_key' => 'monthly_week_ordinal',
            ],
        ];

        foreach ($invalidCases as $caseName => $case) {
            try {
                $this->calculator->validateAndNormalize($case['input']);
                $this->fail("Expected ValidationException for case '{$caseName}' was not thrown.");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey(
                    $case['error_key'],
                    $e->errors(),
                    "Case '{$caseName}' should report validation error on '{$case['error_key']}'."
                );
            }
        }
    }
}
