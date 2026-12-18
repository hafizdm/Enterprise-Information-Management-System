<?php

namespace Tests\Feature\Notification;

use App\Jobs\Notification\SendInternalNotificationEmailJob;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Notification\NotificationDeliveryLog;
use App\Models\Notification\NotificationSchedule;
use App\Models\Notification\NotificationSetting;
use App\Models\Notification\NotificationSettingAuditLog;
use App\Models\Notification\NotificationThresholdState;
use App\Models\Position;
use App\Models\Project;
use App\Models\SystemActivityLog;
use App\Models\Travel\TravelBooking;
use App\Models\Travel\TravelBookingService;
use App\Models\Travel\TravelOrder;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\TravelRfp;
use App\Models\Travel\TravelRfpOrder;
use App\Models\Travel\Vendor;
use App\Models\Travel\VendorCreditLimit;
use App\Models\User;
use App\Services\Notification\Exceptions\AmbiguousGraphDeliveryException;
use App\Services\Notification\Exceptions\DuplicateDeliveryRequestException;
use App\Services\Notification\InternalNotificationDispatcher;
use App\Services\Notification\NotificationSettingService;
use App\Services\Notification\ThresholdEpisodeService;
use App\Services\Notification\VendorOutstandingReportDeliveryService;
use App\Services\Travel\VendorCreditLimitService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class Phase61DynamicNotificationEngineTest extends TestCase
{
    use RefreshDatabase;

    protected NotificationSettingService $settingService;
    protected InternalNotificationDispatcher $dispatcher;
    protected ThresholdEpisodeService $thresholdService;
    protected VendorOutstandingReportDeliveryService $vorDeliveryService;
    protected User $sysAdmin;
    protected User $financeUser;
    protected Vendor $vendor;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Mail::fake();

        $this->settingService = app(NotificationSettingService::class);
        $this->dispatcher = app(InternalNotificationDispatcher::class);
        $this->thresholdService = app(ThresholdEpisodeService::class);
        $this->vorDeliveryService = app(VendorOutstandingReportDeliveryService::class);

        $division = Division::create(['name' => 'IT & Finance', 'code' => 'ITF', 'is_active' => true]);
        $position = Position::create(['name' => 'Manager', 'code' => 'MGR-01', 'division_id' => $division->id, 'is_active' => true]);

        $adminEmp = Employee::create([
            'nik' => 'ADM-61-001',
            'full_name' => 'Budi SysAdmin',
            'email' => 'sysadmin@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'Male',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'employee_status' => 'Permanent',
        ]);

        $finEmp = Employee::create([
            'nik' => 'FIN-61-002',
            'full_name' => 'Sari Finance',
            'email' => 'sari.finance@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'Female',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'employee_status' => 'Permanent',
        ]);

        $this->sysAdmin = User::create([
            'employee_id' => $adminEmp->id,
            'username' => 'sysadmin.p61',
            'email' => 'sysadmin@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);

        $this->financeUser = User::create([
            'employee_id' => $finEmp->id,
            'username' => 'finance.p61',
            'email' => 'sari.finance@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);

        foreach ([
            'notification-setting.view',
            'notification-setting.manage',
            'system-activity-log.view',
            'travel-finance.view',
            'travel-rfp.view',
        ] as $permName) {
            Permission::findOrCreate($permName, 'web');
        }

        $adminRole = Role::findOrCreate('System Administrator', 'web');
        $adminRole->givePermissionTo(['notification-setting.view', 'notification-setting.manage', 'system-activity-log.view']);
        $this->sysAdmin->assignRole($adminRole);

        $financeRole = Role::findOrCreate('Finance', 'web');
        $financeRole->givePermissionTo(['travel-finance.view', 'travel-rfp.view']);
        $this->financeUser->assignRole($financeRole);

        $this->vendor = Vendor::create([
            'code' => 'VND-P61',
            'name' => 'PT Nusantara Travelindo',
            'email' => 'sales@nusantaratravel.co.id',
            'contact_person' => 'Andi Vendor',
            'bank_name' => 'Mandiri',
            'bank_account_number' => '9876543210',
            'bank_account_holder' => 'PT Nusantara Travelindo',
            'is_active' => true,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_migration_schema_constraints_and_rollback_safety(): void
    {
        $this->assertTrue(Schema::hasColumns('notification_settings', ['template_config', 'threshold_config']));
        $this->assertTrue(Schema::hasColumn('notification_delivery_logs', 'context_meta'));
        $this->assertTrue(Schema::hasTable('notification_threshold_states'));

        $setting = $this->settingService->ensureTravelOutstandingReportSetting($this->sysAdmin->id);

        // Verify 'daily' frequency persists without enum CHECK error
        $schedule = NotificationSchedule::create([
            'notification_setting_id' => $setting->id,
            'frequency_type' => 'daily',
            'time_of_day' => '08:00:00',
            'timezone' => 'Asia/Jakarta',
            'is_active' => true,
            'send_when_empty' => false,
        ]);
        $this->assertSame('daily', $schedule->fresh()->frequency_type);

        // Verify 'event' and 'threshold' trigger types persist cleanly
        $eventLog = NotificationDeliveryLog::create([
            'notification_setting_id' => $setting->id,
            'module' => 'travel',
            'notification_type' => 'outstanding_report',
            'channel' => 'email',
            'trigger_type' => 'event',
            'subject' => 'Event Test',
            'recipients_to_snapshot' => [['name' => 'Fin', 'email' => 'fin@example.com']],
            'context_meta' => ['entity_id' => 99],
            'delivery_request_key' => 'test:event:key:1',
            'status' => 'queued',
        ]);
        $threshLog = NotificationDeliveryLog::create([
            'notification_setting_id' => $setting->id,
            'module' => 'finance',
            'notification_type' => 'credit_limit_warning',
            'channel' => 'email',
            'trigger_type' => 'threshold',
            'subject' => 'Threshold Test',
            'recipients_to_snapshot' => [['name' => 'Fin', 'email' => 'fin@example.com']],
            'context_meta' => ['episode_number' => 1],
            'delivery_request_key' => 'test:thresh:key:1',
            'status' => 'queued',
        ]);
        $this->assertSame('event', $eventLog->fresh()->trigger_type);
        $this->assertSame('threshold', $threshLog->fresh()->trigger_type);

        // Verify unique constraint on notification_threshold_states & nullOnDelete when delivery log is deleted
        $state = NotificationThresholdState::create([
            'notification_setting_id' => $setting->id,
            'subject_type' => 'vendor',
            'subject_id' => $this->vendor->id,
            'threshold_key' => 'credit_usage_warning',
            'is_breached' => true,
            'episode_number' => 1,
            'last_delivery_log_id' => $threshLog->id,
        ]);

        try {
            NotificationThresholdState::create([
                'notification_setting_id' => $setting->id,
                'subject_type' => 'vendor',
                'subject_id' => $this->vendor->id,
                'threshold_key' => 'credit_usage_warning',
                'is_breached' => false,
                'episode_number' => 0,
            ]);
            $this->fail('Expected UniqueConstraintViolationException on duplicate threshold state.');
        } catch (UniqueConstraintViolationException) {
            $this->assertTrue(true);
        }

        $threshLog->delete();
        $this->assertNull($state->fresh()->last_delivery_log_id);

        // Verify migration down() and up() preserve core settings and historical delivery logs
        $migration = require database_path('migrations/2026_12_01_000029_extend_notification_engine_for_dynamic_management.php');
        $migration->down();

        $this->assertFalse(Schema::hasTable('notification_threshold_states'));
        $this->assertFalse(Schema::hasColumn('notification_settings', 'template_config'));
        $this->assertDatabaseHas('notification_settings', ['id' => $setting->id]);
        $this->assertDatabaseHas('notification_delivery_logs', ['id' => $eventLog->id]);

        $migration->up();
        $this->assertTrue(Schema::hasTable('notification_threshold_states'));
        $this->assertTrue(Schema::hasColumns('notification_settings', ['template_config', 'threshold_config']));
    }

    public function test_registry_sync_is_idempotent_and_preserves_administrator_configuration(): void
    {
        $registry = $this->settingService->registry();
        $registry->syncRegisteredSettings($this->sysAdmin->id);

        $vorSetting = $this->settingService->getSetting('travel', 'outstanding_report', 'email');
        $this->assertNotNull($vorSetting);

        // Admin customizes template and deactivates master toggle
        $this->settingService->updateTemplateConfig($vorSetting, [
            'subject' => 'Custom Subject {{report_date}}',
            'intro' => 'Custom Intro',
            'outro' => 'Custom Outro',
        ], $this->sysAdmin->id);
        $this->settingService->setSettingActive($vorSetting, false, $this->sysAdmin->id);

        // Re-running syncRegisteredSettings repeatedly must NOT overwrite admin customizations or duplicate rows
        $registry->syncRegisteredSettings($this->sysAdmin->id);
        $registry->syncRegisteredSettings($this->sysAdmin->id);

        $this->assertSame(1, NotificationSetting::where('module', 'travel')->where('notification_type', 'outstanding_report')->count());
        $vorSetting->refresh();
        $this->assertFalse($vorSetting->is_active);
        $this->assertSame('Custom Subject {{report_date}}', $vorSetting->template_config['subject']);
    }

    public function test_combined_recipient_resolver_merges_deduplicates_prioritizes_to_and_audits_deletion(): void
    {
        $setting = $this->settingService->ensureTravelOutstandingReportSetting($this->sysAdmin->id);

        // 1. Dynamic TO only (no configured recipients yet)
        $dynOnly = $this->settingService->resolveCombinedRecipients(
            'travel',
            'outstanding_report',
            [['name' => 'Approver One', 'email' => '  APPROVER.ONE@RapidInfrastruktur.com '], 'invalid-email-address'],
            [['name' => 'Dynamic CC', 'email' => 'dyn.cc@rapidinfrastruktur.com']]
        );
        $this->assertTrue($dynOnly['is_deliverable']);
        $this->assertSame(['approver.one@rapidinfrastruktur.com'], array_column($dynOnly['to_snapshots'], 'email'));
        $this->assertSame(['dyn.cc@rapidinfrastruktur.com'], array_column($dynOnly['cc_snapshots'], 'email'));

        // 2. Add configured TO and CC, with overlapping emails across TO & CC
        $recTo = $this->settingService->addRecipient($setting, [
            'recipient_type' => 'to',
            'name' => 'Configured Finance TO',
            'email' => 'sari.finance@rapidinfrastruktur.com',
        ], $this->sysAdmin->id);

        $this->settingService->addRecipient($setting, [
            'recipient_type' => 'cc',
            'name' => 'Overlap With Dynamic TO',
            'email' => 'approver.one@rapidinfrastruktur.com',
        ], $this->sysAdmin->id);

        $this->settingService->addRecipient($setting, [
            'recipient_type' => 'cc',
            'name' => 'Configured Oversight CC',
            'email' => 'oversight@rapidinfrastruktur.com',
        ], $this->sysAdmin->id);

        $merged = $this->settingService->resolveCombinedRecipients(
            'travel',
            'outstanding_report',
            [['name' => 'Approver One', 'email' => 'APPROVER.ONE@rapidinfrastruktur.com']],
            [
                ['name' => 'Duplicate Of Configured TO', 'email' => 'SARI.FINANCE@rapidinfrastruktur.com'],
                ['name' => 'Dynamic Manager CC', 'email' => 'manager.cc@rapidinfrastruktur.com'],
            ]
        );

        // TO has strict priority over CC; zero duplicates in TO or CC
        $this->assertTrue($merged['is_deliverable']);
        $this->assertSame([
            'approver.one@rapidinfrastruktur.com',
            'sari.finance@rapidinfrastruktur.com',
        ], array_column($merged['to_snapshots'], 'email'));
        $this->assertSame([
            'manager.cc@rapidinfrastruktur.com',
            'oversight@rapidinfrastruktur.com',
        ], array_column($merged['cc_snapshots'], 'email'));

        // 3. Backward compatibility of resolveRecipients() (ignores dynamic, returns configured only)
        $legacyResolved = $this->settingService->resolveRecipients('travel', 'outstanding_report');
        $this->assertSame(['sari.finance@rapidinfrastruktur.com'], array_column($legacyResolved['to_snapshots'], 'email'));
        $this->assertSame([
            'approver.one@rapidinfrastruktur.com',
            'oversight@rapidinfrastruktur.com',
        ], array_column($legacyResolved['cc_snapshots'], 'email'));

        // 4. Master toggle inactive -> blocks delivery even when dynamic TO + configured TO exist
        $this->settingService->setSettingActive($setting, false, $this->sysAdmin->id);
        $blockedMaster = $this->settingService->resolveCombinedRecipients(
            'travel',
            'outstanding_report',
            [['name' => 'Approver One', 'email' => 'approver.one@rapidinfrastruktur.com']]
        );
        $this->assertFalse($blockedMaster['is_deliverable']);
        $this->settingService->setSettingActive($setting, true, $this->sysAdmin->id);

        // 5. Delete configured TO recipient -> L-01 audit recorded & CC-only without TO is NOT deliverable
        $this->settingService->deleteRecipient($recTo, $this->sysAdmin->id);
        $this->assertDatabaseHas('notification_setting_audit_logs', [
            'notification_setting_id' => $setting->id,
            'actor_id' => $this->sysAdmin->id,
            'action' => 'RECIPIENT_DELETED',
        ]);
        $this->assertDatabaseHas('system_activity_logs', [
            'module' => 'Notification',
            'action' => 'CONFIGURATION_UPDATED',
        ]);

        $ccWithoutTo = $this->settingService->resolveCombinedRecipients('travel', 'outstanding_report', [], ['only.cc@rapidinfrastruktur.com']);
        $this->assertFalse($ccWithoutTo['is_deliverable']);
    }

    public function test_internal_dispatcher_after_commit_mailbox_isolation_redaction_and_retry_safety(): void
    {
        $registry = $this->settingService->registry();
        $registry->register([
            'module' => 'travel',
            'notification_type' => 'spd_approved_notice',
            'channel' => 'email',
            'name' => 'SPD Approved Internal Notification',
            'supports_event' => true,
            'supports_template' => true,
            'default_template' => [
                'subject' => '[EIMS] SPD Disetujui: {{spd_number}}',
                'intro' => 'Dokumen SPD {{spd_number}} atas nama {{employee_name}} telah disetujui.',
                'outro' => 'Silakan lanjutkan proses Travel Request.',
            ],
            'allowed_placeholders' => [
                'spd_number' => 'Nomor SPD',
                'employee_name' => 'Nama Karyawan',
            ],
        ]);

        $setting = $this->settingService->getOrCreateSetting(
            'travel',
            'spd_approved_notice',
            'SPD Approved Internal Notification',
            'Notifikasi persetujuan SPD',
            'email',
            true,
            $this->sysAdmin->id
        );
        $this->settingService->addRecipient($setting, [
            'recipient_type' => 'cc',
            'name' => 'GA HO Coordinator',
            'email' => 'ga.ho@rapidinfrastruktur.com',
        ], $this->sysAdmin->id);

        // 1. Verify afterCommit(): rolling back an outer DB::transaction() discards the level-2 transaction callback (zero Graph HTTP requests & zero DB log rows)
        $capturedUrl = null;
        $capturedPayload = null;
        $httpCallCount = 0;

        Http::fake(function (HttpClientRequest $req) use (&$capturedUrl, &$capturedPayload, &$httpCallCount) {
            $httpCallCount++;
            if (str_contains($req->url(), 'login.microsoftonline.com')) {
                return Http::response(['access_token' => 'fake-token-internal'], 200);
            }
            if ($req->method() === 'POST' && str_ends_with($req->url(), '/messages')) {
                $capturedUrl = $req->url();
                $capturedPayload = $req->data();
                return Http::response([
                    'id' => 'graph-int-msg-502',
                    'internetMessageId' => '<spd-502@rapidinfrastruktur.com>',
                ], 201);
            }
            if ($req->method() === 'POST' && str_ends_with($req->url(), '/messages/graph-int-msg-502/send')) {
                return Http::response('', 202);
            }
            return Http::response([], 500);
        });

        try {
            DB::transaction(function (): void {
                $this->dispatcher->dispatch([
                    'module' => 'travel',
                    'notification_type' => 'spd_approved_notice',
                    'trigger_type' => 'event',
                    'idempotency_key' => $this->settingService->keyGenerator()->forEventRun('travel', 'spd_approved_notice', 'approved', 'spd', 501),
                    'dynamic_to' => [['name' => 'Employee Requester', 'email' => 'emp501@rapidinfrastruktur.com']],
                    'template_data' => ['spd_number' => 'SPD-501', 'employee_name' => 'Rina'],
                ]);

                throw new \RuntimeException('Simulated outer transaction rollback');
            });
        } catch (\RuntimeException) {
            // Expected rollback
        }

        $this->assertSame(0, $httpCallCount);
        $this->assertDatabaseMissing('notification_delivery_logs', [
            'notification_type' => 'spd_approved_notice',
        ]);

        // 2. Committing outer DB::transaction() dispatches SendInternalNotificationEmailJob with afterCommit=true & ShouldQueueAfterCommit
        Queue::fake();
        $committedLog = DB::transaction(function (): NotificationDeliveryLog {
            return $this->dispatcher->dispatch([
                'module' => 'travel',
                'notification_type' => 'spd_approved_notice',
                'trigger_type' => 'event',
                'triggered_by' => $this->sysAdmin->id,
                'idempotency_key' => $this->settingService->keyGenerator()->forEventRun('travel', 'spd_approved_notice', 'approved', 'spd', 502),
                'dynamic_to' => [['name' => 'Employee 502', 'email' => 'emp502@rapidinfrastruktur.com']],
                'template_data' => ['spd_number' => 'SPD-502', 'employee_name' => 'Dedi <script>x</script>'],
                'context_meta' => [
                    'spd_id' => 502,
                    'client_secret' => 'super-secret-value-123',
                    'note' => 'Authorization: Bearer secret-jwt-token-xyz',
                ],
            ]);
        });

        Queue::assertPushed(
            SendInternalNotificationEmailJob::class,
            fn ($job) => $job->deliveryLogId === $committedLog->id
                && $job->afterCommit === true
                && $job instanceof \Illuminate\Contracts\Queue\ShouldQueueAfterCommit
        );

        // Verify sensitive data redaction in context_meta & duplicate idempotency rejection
        $this->assertSame('[REDACTED]', $committedLog->context_meta['client_secret']);
        $this->assertStringNotContainsString('secret-jwt-token-xyz', (string) $committedLog->context_meta['note']);

        try {
            $this->dispatcher->dispatch([
                'module' => 'travel',
                'notification_type' => 'spd_approved_notice',
                'trigger_type' => 'event',
                'idempotency_key' => $committedLog->delivery_request_key,
                'dynamic_to' => ['emp502@rapidinfrastruktur.com'],
            ]);
            $this->fail('Expected DuplicateDeliveryRequestException.');
        } catch (DuplicateDeliveryRequestException) {
            $this->assertTrue(true);
        }

        // 3. Process queued job via Microsoft Graph fake -> strictly uses eims-notification@rapidinfrastruktur.com (NEVER mia@...)
        (new SendInternalNotificationEmailJob($committedLog->id))->handle($this->dispatcher);

        $committedLog->refresh();
        $this->assertSame(NotificationDeliveryLog::STATUS_ACCEPTED_BY_GRAPH, $committedLog->status);
        $this->assertSame('https://graph.microsoft.com/v1.0/users/eims-notification@rapidinfrastruktur.com/messages', $capturedUrl);
        $this->assertSame('eims-notification@rapidinfrastruktur.com', $capturedPayload['from']['emailAddress']['address']);
        $this->assertStringNotContainsString('mia@rapidinfrastruktur.com', $capturedUrl);
        $this->assertStringContainsString('Dedi &lt;script&gt;x&lt;/script&gt;', $capturedPayload['body']['content']);
        $this->assertEmpty($capturedPayload['attachments'] ?? []);
    }

    public function test_credit_limit_threshold_episode_hysteresis_anti_spam_recovery_and_formula_preservation(): void
    {
        $creditSetting = $this->settingService->getOrCreateSetting(
            'finance',
            'credit_limit_warning',
            'Vendor Credit Limit Threshold Warning',
            'Peringatan ambang batas kredit vendor',
            'email',
            true,
            $this->sysAdmin->id
        );

        VendorCreditLimit::create([
            'vendor_id' => $this->vendor->id,
            'credit_limit' => 100_000_000, // Rp 100 juta
            'effective_date' => '2026-11-01',
            'updated_by' => $this->sysAdmin->id,
        ]);

        // Verify blocked_not_deliverable when no TO recipients exist yet: must NOT burn Episode #1!
        $blockedEval = $this->thresholdService->evaluateVendorCreditLimit($this->vendor, [
            'has_limit' => true,
            'credit_limit' => 100_000_000,
            'used_credit' => 82_000_000,
            'reserved_credit' => 0,
            'available_credit' => 18_000_000,
            'usage_percentage' => 82.0,
        ]);
        $this->assertSame('blocked_not_deliverable', $blockedEval['action']);
        $this->assertFalse($blockedEval['state']->is_breached);
        $this->assertSame(0, $blockedEval['state']->episode_number);

        // Configure active Finance TO recipient
        $this->settingService->addRecipient($creditSetting, [
            'recipient_type' => 'to',
            'name' => 'Sari Finance',
            'email' => 'sari.finance@rapidinfrastruktur.com',
        ], $this->sysAdmin->id);

        $sentDraftCount = 0;
        Http::fake(function (HttpClientRequest $req) use (&$sentDraftCount) {
            if (str_contains($req->url(), 'login.microsoftonline.com')) {
                return Http::response(['access_token' => 'fake-token-thresh'], 200);
            }
            if ($req->method() === 'POST' && str_ends_with($req->url(), '/messages')) {
                $sentDraftCount++;
                return Http::response([
                    'id' => 'graph-thresh-' . $sentDraftCount,
                    'internetMessageId' => "<thresh-{$sentDraftCount}@rapidinfrastruktur.com>",
                ], 201);
            }
            if ($req->method() === 'POST' && str_contains($req->url(), '/send')) {
                return Http::response('', 202);
            }
            return Http::response([], 500);
        });

        // Create real RFP & Booking transactions to also verify VendorCreditLimitService::getCreditSummary() formula is untouched
        $creditLimitService = app(VendorCreditLimitService::class);
        $rfp = TravelRfp::create([
            'rfp_number' => 'RFP-CR-001',
            'rfp_date' => '2026-11-20',
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-CR-001',
            'total_dpp' => 80_000_000,
            'vat_rate' => 0,
            'vat_amount' => 0,
            'total_expenses' => 80_000_000,
            'status' => 'unpaid',
            'created_by' => $this->sysAdmin->id,
        ]);

        // 1. Exact 80.00% -> Breached! Starts Episode #1 and sends 1 email
        $summary80 = $creditLimitService->getCreditSummary($this->vendor->id);
        $this->assertSame(80.0, (float) $summary80['usage_percentage']);
        $this->assertSame(20_000_000.0, (float) $summary80['available_credit']);

        $evalEp1 = $this->thresholdService->evaluateVendorCreditLimit($this->vendor, $summary80, $this->sysAdmin->id);
        $this->assertSame('breached_dispatched', $evalEp1['action']);
        $this->assertTrue($evalEp1['state']->is_breached);
        $this->assertSame(1, $evalEp1['state']->episode_number);
        $this->assertSame(1, $sentDraftCount);
        $this->assertSame(NotificationDeliveryLog::STATUS_ACCEPTED_BY_GRAPH, $evalEp1['delivery_log']->fresh()->status);

        // 2. Repeated evaluation at 80% and 85% -> Suppressed (Anti-Spam: still 1 email)
        $evalRepeat80 = $this->thresholdService->evaluateVendorCreditLimit($this->vendor, $summary80);
        $this->assertSame('already_breached_suppressed', $evalRepeat80['action']);
        $this->assertSame(1, $sentDraftCount);

        // 3. Drop to 79% (hysteresis band > 75% and < 80%) -> Remains breached, does NOT recover, does NOT re-send
        $rfp->update(['total_dpp' => 79_000_000, 'total_expenses' => 79_000_000]);
        $eval79 = $this->thresholdService->evaluateVendorCreditLimit($this->vendor);
        $this->assertSame('already_breached_suppressed', $eval79['action']);
        $this->assertTrue($eval79['state']->is_breached);
        $this->assertSame(1, $eval79['state']->episode_number);
        $this->assertSame(1, $sentDraftCount);

        // 4. Drop to exact 75.00% -> Recovers cleanly! (is_breached = false, recovered_at populated)
        $rfp->update(['total_dpp' => 75_000_000, 'total_expenses' => 75_000_000]);
        $eval75 = $this->thresholdService->evaluateVendorCreditLimit($this->vendor);
        $this->assertSame('recovered', $eval75['action']);
        $this->assertFalse($eval75['state']->is_breached);
        $this->assertNotNull($eval75['state']->recovered_at);
        $this->assertSame(1, $eval75['state']->episode_number);
        $this->assertSame(1, $sentDraftCount);

        // 5. Rise to 78% from recovered normal state -> Stays normal (hysteresis preserves normal state!)
        $rfp->update(['total_dpp' => 78_000_000, 'total_expenses' => 78_000_000]);
        $eval78Normal = $this->thresholdService->evaluateVendorCreditLimit($this->vendor);
        $this->assertSame('normal', $eval78Normal['action']);
        $this->assertFalse($eval78Normal['state']->is_breached);
        $this->assertSame(1, $sentDraftCount);

        // 6. Rise back to 80% (or RFP unpaid increases) -> Starts NEW Episode #2 and sends 2nd email!
        $rfp->update(['total_dpp' => 84_000_000, 'total_expenses' => 84_000_000]);
        $evalEp2 = $this->thresholdService->evaluateVendorCreditLimit($this->vendor);
        $this->assertSame('breached_dispatched', $evalEp2['action']);
        $this->assertTrue($evalEp2['state']->is_breached);
        $this->assertSame(2, $evalEp2['state']->episode_number);
        $this->assertSame(2, $sentDraftCount);
        $this->assertSame(2, $evalEp2['delivery_log']->context_meta['episode_number']);

        // 7. Recovery via RFP marked PAID (usage drops to 0%)
        $rfp->update(['status' => 'paid', 'paid_at' => now()]);
        $evalPaid = $this->thresholdService->evaluateVendorCreditLimit($this->vendor);
        $this->assertSame('recovered', $evalPaid['action']);
        $this->assertFalse($evalPaid['state']->is_breached);
    }

    public function test_vor_golden_master_parity_custom_template_rendering_reset_and_daily_scheduler(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-01 08:00:00', 'Asia/Jakarta'));

        $vorSetting = $this->settingService->ensureTravelOutstandingReportSetting($this->sysAdmin->id);
        $this->settingService->addRecipient($vorSetting, [
            'recipient_type' => 'to',
            'name' => 'Sari Finance',
            'email' => 'sari.finance@rapidinfrastruktur.com',
        ], $this->sysAdmin->id);

        TravelRfp::create([
            'rfp_number' => 'RFP-VOR-61-001',
            'rfp_date' => '2026-11-15',
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-VOR-61-001',
            'total_dpp' => 20_000_000,
            'vat_rate' => 0.011,
            'vat_amount' => 220_000,
            'total_expenses' => 20_220_000,
            'status' => 'unpaid',
            'created_by' => $this->sysAdmin->id,
        ]);

        // 1. Golden-master Subject & HTML Body when template_config is NULL
        $this->assertNull($vorSetting->template_config);
        $expectedLegacySubject = '[EIMS] Vendor Outstanding Report — PT Rapid Infrastruktur Indonesia (01/12/2026)';
        $this->assertSame($expectedLegacySubject, $this->vorDeliveryService->buildEmailSubject());

        $pdfPkg = $this->vorDeliveryService->generateReportPdf([]);
        $this->assertStringStartsWith('%PDF-', $pdfPkg['binary']);

        $goldenHtmlNull = $this->vorDeliveryService->buildEmailHtmlBody(
            $pdfPkg['summary'],
            $pdfPkg['vendor_recap'],
            $pdfPkg['meta'],
            'manual',
            null
        );
        $this->assertStringContainsString('Berikut kami sampaikan <strong>Vendor Outstanding Report</strong>', $goldenHtmlNull);
        $this->assertStringContainsString('Ringkasan Laporan Outstanding', $goldenHtmlNull);
        $this->assertStringContainsString('Rp 20.220.000', $goldenHtmlNull);

        // 2. Customize Subject, Intro, Outro -> renders custom segments while preserving financial summary table & PDF
        $this->settingService->updateTemplateConfig($vorSetting, [
            'subject' => '[CUSTOM VOR] {{report_date}} — {{unpaid_rfp_count}} Tagihan ({{total_outstanding}})',
            'intro' => 'Pengantar khusus Finance: terdapat {{unpaid_rfp_count}} dokumen dari {{vendor_count}} vendor.',
            'outro' => 'Harap segera verifikasi pembayaran sebelum jatuh tempo.',
        ], $this->sysAdmin->id);

        $capturedGraphPayloads = [];
        Http::fake(function (HttpClientRequest $req) use (&$capturedGraphPayloads) {
            if (str_contains($req->url(), 'login.microsoftonline.com')) {
                return Http::response(['access_token' => 'fake-vor-tok'], 200);
            }
            if ($req->method() === 'POST' && str_ends_with($req->url(), '/messages')) {
                $capturedGraphPayloads[] = $req->data();
                $idx = count($capturedGraphPayloads);
                return Http::response([
                    'id' => 'vor-draft-' . $idx,
                    'internetMessageId' => "<vor-{$idx}@rapidinfrastruktur.com>",
                ], 201);
            }
            if ($req->method() === 'POST' && str_contains($req->url(), '/send')) {
                return Http::response('', 202);
            }
            return Http::response([], 500);
        });

        $customLog = $this->vorDeliveryService->createDeliveryRequest(
            triggerType: 'manual',
            triggeredByUserId: $this->financeUser->id,
            clientRequestToken: 'vor-custom-tok-1',
            dispatchJob: true
        );

        $this->assertSame(NotificationDeliveryLog::STATUS_ACCEPTED_BY_GRAPH, $customLog->fresh()->status);
        $this->assertSame('[CUSTOM VOR] 01/12/2026 — 1 Tagihan (Rp 20.220.000)', $capturedGraphPayloads[0]['subject']);
        $sentBodyCustom = $capturedGraphPayloads[0]['body']['content'];
        $this->assertStringContainsString('<p>Pengantar khusus Finance: terdapat 1 dokumen dari 1 vendor.</p>', $sentBodyCustom);
        $this->assertStringContainsString('Ringkasan Laporan Outstanding', $sentBodyCustom);
        $this->assertStringContainsString('Rp 20.220.000', $sentBodyCustom);
        $this->assertStringContainsString('Harap segera verifikasi pembayaran sebelum jatuh tempo.', $sentBodyCustom);
        $this->assertCount(1, $capturedGraphPayloads[0]['attachments']);

        // 3. Reset template to default -> byte-for-byte identical to golden-master!
        $this->settingService->resetTemplateConfig($vorSetting, $this->sysAdmin->id);
        $this->assertNull($vorSetting->fresh()->template_config);
        $afterResetHtml = $this->vorDeliveryService->buildEmailHtmlBody(
            $pdfPkg['summary'],
            $pdfPkg['vendor_recap'],
            $pdfPkg['meta'],
            'manual',
            $vorSetting->fresh()->template_config
        );
        $this->assertSame($goldenHtmlNull, $afterResetHtml);

        // 4. Daily schedule via Artisan scheduler command -> dispatches once and advances next_run_at by +1 day
        $schedule = $this->settingService->upsertSchedule($vorSetting, [
            'frequency_type' => 'daily',
            'time_of_day' => '08:00',
            'timezone' => 'Asia/Jakarta',
            'is_active' => true,
            'send_when_empty' => false,
        ], $this->sysAdmin->id, Carbon::parse('2026-12-01 07:00:00', 'Asia/Jakarta'));

        $this->assertSame('2026-12-01 08:00:00', $schedule->nextRunAtInScheduleTimezone()->format('Y-m-d H:i:s'));

        // Clock is 2026-12-01 08:00:00 WIB -> due!
        $this->artisan('travel:dispatch-vendor-outstanding-reports')->assertExitCode(0);
        $this->assertCount(2, $capturedGraphPayloads);
        $this->assertSame($expectedLegacySubject, $capturedGraphPayloads[1]['subject']);
        $this->assertSame('2026-12-02 08:00:00', $schedule->fresh()->nextRunAtInScheduleTimezone()->format('Y-m-d H:i:s'));

        // Re-running command immediately at same minute does NOT dispatch a duplicate
        $this->artisan('travel:dispatch-vendor-outstanding-reports')->assertExitCode(0);
        $this->assertCount(2, $capturedGraphPayloads);
    }

    public function test_capability_based_admin_ui_panels_actions_audit_trail_and_role_authorization(): void
    {
        $vorSetting = $this->settingService->ensureTravelOutstandingReportSetting($this->sysAdmin->id);
        $creditSetting = $this->settingService->getOrCreateSetting(
            'finance',
            'credit_limit_warning',
            'Vendor Credit Limit Threshold Warning',
            'Peringatan ambang batas kredit vendor',
            'email',
            true,
            $this->sysAdmin->id
        );

        // 1. VOR show page displays Schedule (with Daily) + Template, hides Threshold
        $vorResp = $this->actingAs($this->sysAdmin)->get(route('admin.notification-settings.show', $vorSetting));
        $vorResp->assertOk();
        $vorResp->assertSee('id="scheduleConfigCard"', false);
        $vorResp->assertSee('Harian (Daily)');
        $vorResp->assertSee('id="templateConfigCard"', false);
        $vorResp->assertDontSee('id="thresholdConfigCard"', false);

        // 2. Credit Limit Warning show page displays Threshold + Template, hides Schedule
        $creditResp = $this->actingAs($this->sysAdmin)->get(route('admin.notification-settings.show', $creditSetting));
        $creditResp->assertOk();
        $creditResp->assertSee('id="thresholdConfigCard"', false);
        $creditResp->assertSee('id="templateConfigCard"', false);
        $creditResp->assertDontSee('id="scheduleConfigCard"', false);

        // 3. Save Daily schedule, custom Template, and Reset Template via Admin HTTP endpoints
        $this->actingAs($this->sysAdmin)
            ->put(route('admin.notification-settings.schedule.update', $vorSetting), [
                '_from_schedule_form' => '1',
                'frequency_type' => 'daily',
                'time_of_day' => '07:45',
                'timezone' => 'Asia/Jakarta',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.notification-settings.show', $vorSetting));
        $this->assertSame('daily', $vorSetting->fresh()->schedule->frequency_type);

        $this->actingAs($this->sysAdmin)
            ->put(route('admin.notification-settings.template.update', $vorSetting), [
                'subject' => '[VOR] {{report_date}} ({{unpaid_rfp_count}})',
                'intro' => 'Intro kustom admin.',
                'outro' => 'Outro kustom admin.',
            ])
            ->assertRedirect(route('admin.notification-settings.show', $vorSetting));
        $this->assertSame('[VOR] {{report_date}} ({{unpaid_rfp_count}})', $vorSetting->fresh()->template_config['subject']);
        $this->assertDatabaseHas('notification_setting_audit_logs', [
            'notification_setting_id' => $vorSetting->id,
            'action' => 'TEMPLATE_UPDATED',
        ]);

        $this->actingAs($this->sysAdmin)
            ->delete(route('admin.notification-settings.template.reset', $vorSetting))
            ->assertRedirect(route('admin.notification-settings.show', $vorSetting));
        $this->assertNull($vorSetting->fresh()->template_config);
        $this->assertDatabaseHas('notification_setting_audit_logs', [
            'notification_setting_id' => $vorSetting->id,
            'action' => 'TEMPLATE_RESET',
        ]);

        // 4. Save Threshold on Credit Limit Warning (reject invalid recovery >= warning, accept valid 85 / 70)
        $this->actingAs($this->sysAdmin)
            ->from(route('admin.notification-settings.show', $creditSetting))
            ->put(route('admin.notification-settings.threshold.update', $creditSetting), [
                'warning_usage_percent' => 80,
                'recovery_usage_percent' => 80,
            ])
            ->assertSessionHasErrors('recovery_usage_percent');

        $this->actingAs($this->sysAdmin)
            ->put(route('admin.notification-settings.threshold.update', $creditSetting), [
                'warning_usage_percent' => 85,
                'recovery_usage_percent' => 70,
            ])
            ->assertRedirect(route('admin.notification-settings.show', $creditSetting));
        $this->assertSame(85, (int) $creditSetting->fresh()->threshold_config['warning_usage_percent']);
        $this->assertSame(70, (int) $creditSetting->fresh()->threshold_config['recovery_usage_percent']);
        $this->assertDatabaseHas('notification_setting_audit_logs', [
            'notification_setting_id' => $creditSetting->id,
            'action' => 'THRESHOLD_UPDATED',
        ]);

        // 5. Role & Permission boundaries: Finance forbidden on Notification Settings (403) & Activity Logs (403), allowed on VOR Report (200)
        $this->actingAs($this->financeUser)
            ->get(route('admin.notification-settings.index'))
            ->assertForbidden();
        $this->actingAs($this->financeUser)
            ->get(route('admin.system-activity-logs.index'))
            ->assertForbidden();
        $this->actingAs($this->financeUser)
            ->get(route('travel.finance.outstanding-report.index'))
            ->assertOk();
    }
}
