<?php

namespace Tests\Unit\Notification;

use App\Models\Notification\NotificationDeliveryLog;
use App\Models\Notification\NotificationRecipient;
use App\Models\Notification\NotificationSchedule;
use App\Models\Notification\NotificationSetting;
use App\Models\Notification\NotificationThresholdState;
use Tests\TestCase;

class NotificationModelTest extends TestCase
{
    /**
     * Test NotificationSetting fillable, casts, and relationship methods.
     */
    public function test_notification_setting_model_structure(): void
    {
        $setting = new NotificationSetting();

        $this->assertSame('notification_settings', $setting->getTable());

        $expectedFillable = [
            'module',
            'notification_type',
            'channel',
            'name',
            'description',
            'template_config',
            'threshold_config',
            'is_active',
            'created_by',
            'updated_by',
        ];
        $this->assertEquals($expectedFillable, $setting->getFillable());

        $casts = $setting->getCasts();
        $this->assertSame('boolean', $casts['is_active'] ?? null);
        $this->assertSame('array', $casts['template_config'] ?? null);
        $this->assertSame('array', $casts['threshold_config'] ?? null);

        // Verify relationship definitions
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $setting->recipients());
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $setting->toRecipients());
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $setting->ccRecipients());
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasOne::class, $setting->schedule());
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $setting->deliveryLogs());
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $setting->thresholdStates());
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\BelongsTo::class, $setting->creator());
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\BelongsTo::class, $setting->updater());
    }

    /**
     * Test NotificationRecipient fillable, casts, and relationship methods.
     */
    public function test_notification_recipient_model_structure(): void
    {
        $recipient = new NotificationRecipient();

        $this->assertSame('notification_recipients', $recipient->getTable());

        $expectedFillable = [
            'notification_setting_id',
            'recipient_type',
            'name',
            'email',
            'user_id',
            'employee_id',
            'is_active',
            'notes',
            'created_by',
            'updated_by',
        ];
        $this->assertEquals($expectedFillable, $recipient->getFillable());

        $casts = $recipient->getCasts();
        $this->assertSame('boolean', $casts['is_active'] ?? null);

        // Verify relationship definitions
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\BelongsTo::class, $recipient->setting());
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\BelongsTo::class, $recipient->user());
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\BelongsTo::class, $recipient->employee());
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\BelongsTo::class, $recipient->creator());
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\BelongsTo::class, $recipient->updater());
    }

    /**
     * Test NotificationSchedule fillable, casts, and relationship methods.
     */
    public function test_notification_schedule_model_structure(): void
    {
        $schedule = new NotificationSchedule();

        $this->assertSame('notification_schedules', $schedule->getTable());

        $expectedFillable = [
            'notification_setting_id',
            'frequency_type',
            'day_of_week',
            'time_of_day',
            'timezone',
            'anchor_date',
            'monthly_type',
            'day_of_month',
            'monthly_week_ordinal',
            'monthly_day_of_week',
            'is_active',
            'send_when_empty',
            'last_run_at',
            'next_run_at',
            'created_by',
            'updated_by',
        ];
        $this->assertEquals($expectedFillable, $schedule->getFillable());

        $casts = $schedule->getCasts();
        $this->assertSame('integer', $casts['day_of_week'] ?? null);
        $this->assertSame('integer', $casts['day_of_month'] ?? null);
        $this->assertSame('integer', $casts['monthly_day_of_week'] ?? null);
        $this->assertSame('boolean', $casts['is_active'] ?? null);
        $this->assertSame('boolean', $casts['send_when_empty'] ?? null);
        $this->assertSame('date', $casts['anchor_date'] ?? null);
        $this->assertSame('datetime', $casts['last_run_at'] ?? null);
        $this->assertSame('datetime', $casts['next_run_at'] ?? null);

        // Verify relationship definitions
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\BelongsTo::class, $schedule->setting());
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\BelongsTo::class, $schedule->creator());
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\BelongsTo::class, $schedule->updater());
    }

    /**
     * Test NotificationDeliveryLog constants, fillable, casts, and relations.
     */
    public function test_notification_delivery_log_model_structure(): void
    {
        $this->assertSame('queued', NotificationDeliveryLog::STATUS_QUEUED);
        $this->assertSame('processing', NotificationDeliveryLog::STATUS_PROCESSING);
        $this->assertSame('accepted_by_graph', NotificationDeliveryLog::STATUS_ACCEPTED_BY_GRAPH);
        $this->assertSame('skipped', NotificationDeliveryLog::STATUS_SKIPPED);
        $this->assertSame('failed', NotificationDeliveryLog::STATUS_FAILED);

        $log = new NotificationDeliveryLog();

        $this->assertSame('notification_delivery_logs', $log->getTable());

        $expectedFillable = [
            'notification_setting_id',
            'module',
            'notification_type',
            'channel',
            'trigger_type',
            'triggered_by',
            'subject',
            'recipients_to_snapshot',
            'recipients_cc_snapshot',
            'attachment_meta',
            'context_meta',
            'total_outstanding_amount',
            'unpaid_rfp_count',
            'delivery_request_key',
            'status',
            'graph_status',
            'attempts',
            'graph_message_id',
            'internet_message_id',
            'error_message',
            'sent_at',
            'failed_at',
        ];
        $this->assertEquals($expectedFillable, $log->getFillable());

        $casts = $log->getCasts();
        $this->assertSame('array', $casts['recipients_to_snapshot'] ?? null);
        $this->assertSame('array', $casts['recipients_cc_snapshot'] ?? null);
        $this->assertSame('array', $casts['attachment_meta'] ?? null);
        $this->assertSame('array', $casts['context_meta'] ?? null);
        $this->assertSame('decimal:2', $casts['total_outstanding_amount'] ?? null);
        $this->assertSame('integer', $casts['unpaid_rfp_count'] ?? null);
        $this->assertSame('integer', $casts['attempts'] ?? null);
        $this->assertSame('datetime', $casts['sent_at'] ?? null);
        $this->assertSame('datetime', $casts['failed_at'] ?? null);

        // Verify relationship definitions
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\BelongsTo::class, $log->setting());
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\BelongsTo::class, $log->triggeredBy());

        // Verify NotificationThresholdState model structure
        $thresholdState = new NotificationThresholdState();
        $this->assertSame('notification_threshold_states', $thresholdState->getTable());
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\BelongsTo::class, $thresholdState->setting());
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\BelongsTo::class, $thresholdState->lastDeliveryLog());
    }

    /**
     * Test migration file definition and integrity.
     */
    public function test_migration_file_exists_and_defines_all_four_tables(): void
    {
        $migrationPath = database_path('migrations/2026_11_26_000026_create_notification_settings_tables.php');
        $this->assertFileExists($migrationPath);

        $content = file_get_contents($migrationPath);
        $this->assertStringContainsString("Schema::create('notification_settings'", $content);
        $this->assertStringContainsString("Schema::create('notification_recipients'", $content);
        $this->assertStringContainsString("Schema::create('notification_schedules'", $content);
        $this->assertStringContainsString("Schema::create('notification_delivery_logs'", $content);
        $this->assertStringContainsString("'delivery_request_key'", $content);
        $this->assertStringContainsString("'uk_nset_module_type_channel'", $content);
        $this->assertStringContainsString("'uk_nrec_setting_email_type'", $content);
        $this->assertStringContainsString("'uk_nsched_setting_id'", $content);
        $this->assertStringContainsString("'uk_nlog_delivery_request_key'", $content);

        // Check reverse drops in down()
        $this->assertStringContainsString("Schema::dropIfExists('notification_delivery_logs')", $content);
        $this->assertStringContainsString("Schema::dropIfExists('notification_schedules')", $content);
        $this->assertStringContainsString("Schema::dropIfExists('notification_recipients')", $content);
        $this->assertStringContainsString("Schema::dropIfExists('notification_settings')", $content);
    }
}
