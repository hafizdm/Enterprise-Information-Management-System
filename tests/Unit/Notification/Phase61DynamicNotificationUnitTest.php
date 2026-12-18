<?php

namespace Tests\Unit\Notification;

use App\Models\Notification\NotificationDeliveryLog;
use App\Services\Notification\NotificationIdempotencyKeyGenerator;
use App\Services\Notification\NotificationScheduleCalculator;
use App\Services\Notification\NotificationTemplateRenderer;
use App\Services\Notification\NotificationTypeRegistry;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Tests\TestCase;

class Phase61DynamicNotificationUnitTest extends TestCase
{
    public function test_registry_exposes_vor_definition_and_supports_custom_registration(): void
    {
        $registry = new NotificationTypeRegistry();

        $vor = $registry->get('travel', 'outstanding_report', 'email');
        $this->assertNotNull($vor);
        $this->assertSame('travel.outstanding_report', $vor['key']);
        $this->assertTrue($vor['supports_manual']);
        $this->assertTrue($vor['supports_schedule']);
        $this->assertFalse($vor['supports_event']);
        $this->assertFalse($vor['supports_threshold']);
        $this->assertTrue($vor['supports_template']);
        $this->assertSame(['daily', 'weekly', 'biweekly', 'monthly'], $vor['allowed_frequencies']);
        $this->assertCount(11, $vor['allowed_placeholders']);
        $this->assertTrue($registry->supportsTrigger($vor, NotificationDeliveryLog::TRIGGER_MANUAL));
        $this->assertTrue($registry->supportsTrigger($vor, NotificationDeliveryLog::TRIGGER_SCHEDULED));
        $this->assertFalse($registry->supportsTrigger($vor, NotificationDeliveryLog::TRIGGER_THRESHOLD));

        $creditDef = $registry->get('finance', 'credit_limit_warning', 'email');
        $this->assertNotNull($creditDef);
        $this->assertTrue($creditDef['supports_threshold']);
        $this->assertTrue($creditDef['auto_sync']);
        $this->assertFalse($creditDef['default_active']);

        $this->assertFalse($registry->isRegistered('unknown', 'non_existent', 'email'));
        $this->assertNull($registry->get('unknown', 'non_existent', 'email'));

        $registry->register([
            'module' => 'hr',
            'notification_type' => 'leave_approved',
            'channel' => 'email',
            'name' => 'Leave Approved Notification',
            'supports_event' => true,
            'supports_template' => true,
            'allowed_placeholders' => ['employee_name' => 'Nama Karyawan'],
        ]);

        $hrDef = $registry->get('hr', 'leave_approved', 'email');
        $this->assertNotNull($hrDef);
        $this->assertTrue($registry->supportsTrigger($hrDef, NotificationDeliveryLog::TRIGGER_EVENT));
        $this->assertFalse($registry->supportsTrigger($hrDef, NotificationDeliveryLog::TRIGGER_SCHEDULED));
    }

    public function test_template_renderer_renders_all_11_vor_placeholders_and_escapes_xss_and_crlf(): void
    {
        $registry = new NotificationTypeRegistry();
        $vor = $registry->get('travel', 'outstanding_report', 'email');
        $allowedPlaceholders = $vor['allowed_placeholders'];
        $allowedKeys = array_keys($allowedPlaceholders);

        $renderer = new NotificationTemplateRenderer();

        $normalized = $renderer->validateAndNormalize([
            'subject' => "[VOR] {{report_date}}\r\nBcc: attacker@evil.com | {{unpaid_rfp_count}} RFP ({{total_outstanding}})",
            'intro' => "Waktu: {{exported_at}} | Trigger: {{trigger_label}} | Vendor: {{vendor_count}} ({{vendor_display}})\nPeriode: {{period_display}} | Aging: {{aging_bucket_label}}",
            'outro' => "DPP: {{total_dpp}} | VAT: {{total_vat}} | Total: {{total_outstanding}}",
        ], $allowedPlaceholders);

        $this->assertNotNull($normalized);
        $this->assertStringNotContainsString("\r", $normalized['subject']);
        $this->assertStringNotContainsString("\n", $normalized['subject']);

        $context = [
            'report_date' => '01/12/2026',
            'exported_at' => '01/12/2026 08:00:00 WIB',
            'trigger_label' => 'Pengiriman Terjadwal Otomatis',
            'unpaid_rfp_count' => '5',
            'vendor_count' => '2',
            'total_dpp' => 'Rp 50.000.000',
            'total_vat' => 'Rp 550.000',
            'total_outstanding' => 'Rp 50.550.000',
            'period_display' => '01/11/2026 - 30/11/2026',
            'vendor_display' => "PT Vendor <img src=x onerror=alert(1)>\r\nInjected-Header: yes",
            'aging_bucket_label' => '> 30 Hari',
        ];

        $subject = $renderer->renderSubject($normalized['subject'] . ' - {{vendor_display}}', $context, $allowedKeys);
        $this->assertStringNotContainsString("\r", $subject);
        $this->assertStringNotContainsString("\n", $subject);
        $this->assertStringContainsString('01/12/2026', $subject);
        $this->assertStringContainsString('5 RFP (Rp 50.550.000)', $subject);

        $introHtml = $renderer->renderBodySegment($normalized['intro'], $context, $allowedKeys);
        $this->assertStringContainsString('01/12/2026 08:00:00 WIB', $introHtml);
        $this->assertStringContainsString('Pengiriman Terjadwal Otomatis', $introHtml);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $introHtml);
        $this->assertStringNotContainsString('<img src=x', $introHtml);
        $this->assertStringContainsString('&gt; 30 Hari', $introHtml);
        $this->assertStringContainsString('<br>', $introHtml);

        $outroHtml = $renderer->renderBodySegment($normalized['outro'], $context, $allowedKeys);
        $this->assertStringContainsString('DPP: Rp 50.000.000 | VAT: Rp 550.000 | Total: Rp 50.550.000', $outroHtml);

        // Empty fields normalize to null (Reset / Default fallback)
        $this->assertNull($renderer->validateAndNormalize([
            'subject' => '   ',
            'intro' => '',
            'outro' => "\n",
        ], $allowedPlaceholders));
    }

    public function test_template_renderer_rejects_unknown_placeholders_and_dangerous_blade_or_php_syntax(): void
    {
        $renderer = new NotificationTemplateRenderer();
        $allowed = ['report_date' => 'Tanggal'];

        // 1. Unknown placeholder
        try {
            $renderer->validateAndNormalize(['subject' => 'Halo {{secret_token}}'], $allowed);
            $this->fail('Expected ValidationException for unknown placeholder.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('subject', $e->errors());
        }

        // 2. Dangerous constructs: Blade unescaped, Blade directive, PHP tag, <script>
        $dangerousPayloads = [
            ['intro' => 'Testing {!! $raw !!}'],
            ['intro' => '@php system("whoami"); @endphp'],
            ['intro' => '<?php echo 1; ?>'],
            ['outro' => '<script>alert("xss")</script>'],
            ['subject' => 'Unclosed {{report_date'],
        ];

        foreach ($dangerousPayloads as $payload) {
            try {
                $renderer->validateAndNormalize($payload, $allowed);
                $this->fail('Expected ValidationException for payload: ' . json_encode($payload));
            } catch (ValidationException $e) {
                $this->assertNotEmpty($e->errors());
            }
        }
    }

    public function test_daily_schedule_calculation_and_non_regression_of_weekly_biweekly_monthly(): void
    {
        $calc = new NotificationScheduleCalculator();

        $dailyConfig = [
            'frequency_type' => 'daily',
            'time_of_day' => '08:30',
            'timezone' => 'Asia/Jakarta',
            'is_active' => true,
        ];

        $normalized = $calc->validateAndNormalize($dailyConfig);
        $this->assertSame('daily', $normalized['frequency_type']);
        $this->assertNull($normalized['day_of_week']);
        $this->assertNull($normalized['anchor_date']);
        $this->assertNull($normalized['monthly_type']);
        $this->assertSame('08:30:00', $normalized['time_of_day']);
        $this->assertSame('Harian: Setiap hari pukul 08:30 WIB', $calc->describeSchedule($dailyConfig));

        // Before scheduled time -> today 08:30 WIB
        $before = Carbon::parse('2026-12-01 07:15:00', 'Asia/Jakarta');
        $this->assertSame(
            '2026-12-01 08:30:00',
            $calc->calculateNextRunAt($dailyConfig, $before)->format('Y-m-d H:i:s')
        );

        // Exactly at scheduled time -> next day 08:30 WIB
        $exact = Carbon::parse('2026-12-01 08:30:00', 'Asia/Jakarta');
        $this->assertSame(
            '2026-12-02 08:30:00',
            $calc->calculateNextRunAt($dailyConfig, $exact)->format('Y-m-d H:i:s')
        );

        // After scheduled time -> next day 08:30 WIB
        $after = Carbon::parse('2026-12-01 14:00:00', 'Asia/Jakarta');
        $this->assertSame(
            '2026-12-02 08:30:00',
            $calc->calculateNextRunAt($dailyConfig, $after)->format('Y-m-d H:i:s')
        );

        // Month & Year rollover
        $yearEnd = Carbon::parse('2026-12-31 09:00:00', 'Asia/Jakarta');
        $this->assertSame(
            '2027-01-01 08:30:00',
            $calc->calculateNextRunAt($dailyConfig, $yearEnd)->format('Y-m-d H:i:s')
        );

        // Non-regression: Weekly (Monday=1), Biweekly, Monthly
        $weeklyNext = $calc->calculateNextRunAt([
            'frequency_type' => 'weekly',
            'day_of_week' => 1,
            'time_of_day' => '09:00',
            'timezone' => 'Asia/Jakarta',
        ], Carbon::parse('2026-12-01 10:00:00', 'Asia/Jakarta')); // 2026-12-01 is Tuesday
        $this->assertSame('2026-12-07 09:00:00', $weeklyNext->format('Y-m-d H:i:s'));

        $biweeklyNext = $calc->calculateNextRunAt([
            'frequency_type' => 'biweekly',
            'anchor_date' => '2026-11-30',
            'time_of_day' => '09:00',
            'timezone' => 'Asia/Jakarta',
        ], Carbon::parse('2026-12-01 10:00:00', 'Asia/Jakarta'));
        $this->assertSame('2026-12-14 09:00:00', $biweeklyNext->format('Y-m-d H:i:s'));

        $monthlyNext = $calc->calculateNextRunAt([
            'frequency_type' => 'monthly',
            'monthly_type' => 'day_of_month',
            'day_of_month' => 31,
            'time_of_day' => '09:00',
            'timezone' => 'Asia/Jakarta',
        ], Carbon::parse('2026-02-01 10:00:00', 'Asia/Jakarta'));
        $this->assertSame('2026-02-28 09:00:00', $monthlyNext->format('Y-m-d H:i:s'));
    }

    public function test_idempotency_key_generator_supports_event_and_threshold_episode_keys(): void
    {
        $gen = new NotificationIdempotencyKeyGenerator();

        $eventKey = $gen->forEventRun('Travel', 'spd_approved', 'approved', 'Spd', 42, 'email');
        $this->assertSame('event:travel:spd_approved:email:approved:spd:42', $eventKey);

        $ep1Key = $gen->forThresholdEpisode('Finance', 'credit_limit_warning', 'vendor', 7, 'credit_usage_warning', 1, 'email');
        $ep2Key = $gen->forThresholdEpisode('Finance', 'credit_limit_warning', 'vendor', 7, 'credit_usage_warning', 2, 'email');

        $this->assertSame('thresh:finance:credit_limit_warning:email:vendor:7:credit_usage_warning:ep1', $ep1Key);
        $this->assertSame('thresh:finance:credit_limit_warning:email:vendor:7:credit_usage_warning:ep2', $ep2Key);
        $this->assertNotSame($ep1Key, $ep2Key);

        $this->expectException(InvalidArgumentException::class);
        $gen->forThresholdEpisode('finance', 'credit_limit_warning', 'vendor', 7, 'credit_usage_warning', 0);
    }
}
