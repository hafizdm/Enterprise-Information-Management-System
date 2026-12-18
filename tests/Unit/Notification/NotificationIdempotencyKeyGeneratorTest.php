<?php

namespace Tests\Unit\Notification;

use App\Services\Notification\NotificationIdempotencyKeyGenerator;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class NotificationIdempotencyKeyGeneratorTest extends TestCase
{
    protected NotificationIdempotencyKeyGenerator $generator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->generator = new NotificationIdempotencyKeyGenerator();
    }

    public function test_scheduled_key_is_identical_across_timezone_representations_of_same_instant(): void
    {
        $jakartaSlot = Carbon::create(2026, 11, 30, 8, 0, 0, 'Asia/Jakarta');
        $utcSlot = Carbon::create(2026, 11, 30, 1, 0, 0, 'UTC');

        $keyFromJakarta = $this->generator->forScheduledRun('travel', 'outstanding_report', $jakartaSlot, 'email');
        $keyFromUtc = $this->generator->forScheduledRun('TRAVEL', 'OUTSTANDING_REPORT', $utcSlot, 'EMAIL');

        $this->assertSame('sched:travel:outstanding_report:email:20261130010000Z', $keyFromJakarta);
        $this->assertSame($keyFromJakarta, $keyFromUtc);

        // Different slot produces distinct key
        $nextWeekSlot = $jakartaSlot->copy()->addWeek();
        $this->assertNotSame(
            $keyFromJakarta,
            $this->generator->forScheduledRun('travel', 'outstanding_report', $nextWeekSlot, 'email')
        );
    }

    public function test_manual_key_with_explicit_client_token_is_deterministic(): void
    {
        $t1 = Carbon::create(2026, 11, 26, 10, 0, 5, 'Asia/Jakarta');
        $t2 = Carbon::create(2026, 11, 26, 10, 3, 40, 'Asia/Jakarta');

        $key1 = $this->generator->forManualRun('travel', 'outstanding_report', 7, ['vendor_id' => 2], 'req-token-abc123', $t1);
        $key2 = $this->generator->forManualRun('travel', 'outstanding_report', 7, ['vendor_id' => 2], 'REQ-TOKEN-ABC123', $t2);

        $this->assertSame($key1, $key2);
        $this->assertLessThanOrEqual(255, strlen($key1));

        // Very long token stays strictly within 255 characters
        $longToken = str_repeat('x', 500);
        $longKey = $this->generator->forManualRun('travel', 'outstanding_report', 7, [], $longToken, $t1);
        $this->assertLessThanOrEqual(255, strlen($longKey));
    }

    public function test_manual_key_without_token_deduplicates_within_bucket_and_canonicalizes_filters(): void
    {
        $click1 = Carbon::create(2026, 11, 26, 15, 10, 12, 'Asia/Jakarta');
        $click2 = Carbon::create(2026, 11, 26, 15, 10, 49, 'Asia/Jakarta'); // same 60s bucket
        $laterClick = Carbon::create(2026, 11, 26, 15, 11, 05, 'Asia/Jakarta'); // next 60s bucket

        $filtersA = ['aging_bucket' => '31_60', 'vendor_id' => 5, 'search' => null];
        $filtersB = ['vendor_id' => 5, 'aging_bucket' => '31_60', 'empty_param' => ''];

        $key1 = $this->generator->forManualRun('travel', 'outstanding_report', 7, $filtersA, null, $click1);
        $key2 = $this->generator->forManualRun('travel', 'outstanding_report', 7, $filtersB, null, $click2);
        $keyLater = $this->generator->forManualRun('travel', 'outstanding_report', 7, $filtersA, null, $laterClick);
        $keyOtherUser = $this->generator->forManualRun('travel', 'outstanding_report', 9, $filtersA, null, $click1);
        $keyOtherFilter = $this->generator->forManualRun('travel', 'outstanding_report', 7, ['vendor_id' => 8], null, $click1);

        $this->assertSame($key1, $key2, 'Rapid double-clicks within same 60s bucket and equivalent filters must share key.');
        $this->assertNotSame($key1, $keyLater, 'Subsequent minute bucket must allow a fresh manual send.');
        $this->assertNotSame($key1, $keyOtherUser, 'Different user IDs must not collide.');
        $this->assertNotSame($key1, $keyOtherFilter, 'Different filter values must produce distinct keys.');
    }
}
