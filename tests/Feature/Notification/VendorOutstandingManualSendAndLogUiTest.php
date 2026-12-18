<?php

namespace Tests\Feature\Notification;

use App\Jobs\Travel\SendVendorOutstandingReportEmailJob;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Notification\NotificationDeliveryLog;
use App\Models\Notification\NotificationSetting;
use App\Models\Position;
use App\Models\Travel\TravelRfp;
use App\Models\Travel\Vendor;
use App\Models\Travel\VendorCategoryContact;
use App\Models\User;
use App\Services\Notification\NotificationSettingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class VendorOutstandingManualSendAndLogUiTest extends TestCase
{
    use RefreshDatabase;

    protected NotificationSettingService $settingService;
    protected NotificationSetting $setting;
    protected User $financeUser;
    protected User $adminUser;
    protected User $bodUser;
    protected User $gaHoUser;
    protected User $hrdUser;
    protected User $siteUser;
    protected User $employeeUser;
    protected Vendor $vendor;

    protected function setUp(): void
    {
        parent::setUp();

        // Guarantee zero real outbound HTTP / Microsoft Graph / SMTP traffic during all tests
        Http::preventStrayRequests();
        Mail::fake();
        Queue::fake();

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $this->settingService = app(NotificationSettingService::class);

        $division = Division::create(['name' => 'Finance & Accounting', 'code' => 'FA', 'is_active' => true]);
        $position = Position::create(['name' => 'Finance Specialist', 'code' => 'FA-02', 'division_id' => $division->id, 'is_active' => true]);

        $finEmp = Employee::create([
            'nik' => 'FIN-P7-001',
            'full_name' => 'Sari Finance',
            'email' => 'sari.finance@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'Female',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'employee_status' => 'Permanent',
        ]);

        $this->financeUser = User::create([
            'employee_id' => $finEmp->id,
            'username' => 'finance.phase7',
            'email' => 'sari.finance@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->financeUser->assignRole('Finance');

        $this->adminUser = User::create([
            'username' => 'admin.phase7',
            'email' => 'admin.phase7@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->adminUser->assignRole('System Administrator');

        $this->bodUser = User::create([
            'username' => 'bod.phase7',
            'email' => 'bod.phase7@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->bodUser->assignRole('Board of Director');

        $this->gaHoUser = User::create([
            'username' => 'gaho.phase7',
            'email' => 'gaho.phase7@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->gaHoUser->assignRole('GA HO');

        $this->hrdUser = User::create([
            'username' => 'hrd.phase7',
            'email' => 'hrd.phase7@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->hrdUser->assignRole('HRD');

        $this->siteUser = User::create([
            'username' => 'site.phase7',
            'email' => 'site.phase7@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->siteUser->assignRole('HR/GA Site');

        $this->employeeUser = User::create([
            'username' => 'emp.phase7',
            'email' => 'emp.phase7@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->employeeUser->assignRole('Employee');

        $this->vendor = Vendor::create([
            'code' => 'VND-P7-01',
            'name' => 'PT Antavaya Corporate Travel',
            'email' => 'vendor.secret.billing@antavaya.co.id',
            'contact_person' => 'Budi Vendor',
            'bank_name' => 'Bank Mandiri',
            'bank_account_number' => '1122334455',
            'bank_account_holder' => 'PT Antavaya Corporate Travel',
            'is_active' => true,
        ]);

        VendorCategoryContact::create([
            'vendor_id' => $this->vendor->id,
            'service_category' => 'flight',
            'pic_name' => 'Vendor Flight Team',
            'email_to' => 'flight.vendor@antavaya.co.id',
            'email_cc' => 'cc.vendor@antavaya.co.id',
        ]);

        $this->setting = $this->settingService->ensureTravelOutstandingReportSetting($this->financeUser->id);
    }

    protected function seedUnpaidRfp(string $number = 'RFP-P7-001', float $dpp = 10000000.00): TravelRfp
    {
        $vat = round($dpp * 0.11, 2);

        return TravelRfp::create([
            'rfp_number' => $number,
            'rfp_date' => Carbon::today()->subDays(12)->toDateString(),
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-' . $number,
            'total_dpp' => $dpp,
            'vat_rate' => 0.1100,
            'vat_amount' => $vat,
            'total_expenses' => $dpp + $vat,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);
    }

    protected function seedActiveRecipients(): void
    {
        $this->settingService->addRecipient($this->setting, [
            'recipient_type' => 'to',
            'name' => 'CFO Rapid',
            'email' => 'cfo@rapidinfrastruktur.com',
            'is_active' => true,
        ], $this->financeUser->id);

        $this->settingService->addRecipient($this->setting, [
            'recipient_type' => 'cc',
            'name' => 'Auditor Eksternal',
            'email' => 'auditor@external-firm.co.id',
            'is_active' => true,
        ], $this->financeUser->id);

        $this->settingService->addRecipient($this->setting, [
            'recipient_type' => 'to',
            'name' => 'Nonaktif Recipient',
            'email' => 'inactive.recipient@rapidinfrastruktur.com',
            'is_active' => false,
        ], $this->financeUser->id);
    }

    /**
     * 1 & 4. Finance sees Send Email button and modal preview with active TO/CC recipients,
     * vendor count, unpaid RFP count, total outstanding amount, and PDF attachment info
     * (never exposing inactive recipients or vendor emails).
     */
    public function test_finance_sees_send_email_button_and_accurate_recipient_preview(): void
    {
        $this->seedUnpaidRfp('RFP-P7-PREVIEW-01', 10000000.00); // Total = 11.100.000
        $this->seedActiveRecipients();

        $response = $this->actingAs($this->financeUser)
            ->get(route('travel.finance.outstanding-report.index'));

        $response->assertStatus(200);
        $response->assertSee('id="vor-btn-send-email"', false);
        $response->assertSee('id="vorSendEmailModal"', false);
        $response->assertSee('Konfirmasi Pengiriman Email — Vendor Outstanding Report');
        $response->assertSee('CFO Rapid');
        $response->assertSee('cfo@rapidinfrastruktur.com');
        $response->assertSee('Auditor Eksternal');
        $response->assertSee('auditor@external-firm.co.id');
        $response->assertSee('1 Vendor');
        $response->assertSee('1 RFP');
        $response->assertSee('Rp 11.100.000');
        $response->assertSee('PDF (A4 Landscape)');

        // Inactive recipient & vendor email must NEVER appear in recipient preview
        $response->assertDontSee('inactive.recipient@rapidinfrastruktur.com');
        $response->assertDontSee('vendor.secret.billing@antavaya.co.id');
        $response->assertDontSee('flight.vendor@antavaya.co.id');

        Http::assertNothingSent();
        Mail::assertNothingSent();
    }

    /**
     * 2 & 3. System Administrator accesses according to permission, while unauthorized roles are rejected (403).
     */
    public function test_system_administrator_and_unauthorized_roles_enforced_strictly_on_manual_send(): void
    {
        $this->seedUnpaidRfp();
        $this->seedActiveRecipients();

        $sendUrl = route('travel.finance.outstanding-report.send-email');

        // Unauthorized roles -> 403
        foreach ([
            $this->bodUser,
            $this->gaHoUser,
            $this->hrdUser,
            $this->siteUser,
            $this->employeeUser,
            $this->adminUser, // default System Administrator without travel.vendor-outstanding-report-view
        ] as $unauthorizedUser) {
            $this->actingAs($unauthorizedUser)
                ->post($sendUrl, ['client_request_token' => 'tok-unauth'])
                ->assertStatus(403);
        }

        $this->assertDatabaseCount('notification_delivery_logs', 0);
        Queue::assertNothingPushed();

        // System Administrator granted travel.vendor-outstanding-report-view can view & enqueue manual send
        $this->adminUser->givePermissionTo('travel.vendor-outstanding-report-view');

        $this->actingAs($this->adminUser)
            ->get(route('travel.finance.outstanding-report.index'))
            ->assertStatus(200)
            ->assertSee('id="vor-btn-send-email"', false);

        $this->actingAs($this->adminUser)
            ->post($sendUrl, ['client_request_token' => 'tok-admin-permitted'])
            ->assertRedirect(route('travel.finance.outstanding-report.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('notification_delivery_logs', 1);
        Queue::assertPushed(SendVendorOutstandingReportEmailJob::class, 1);
    }

    /**
     * 5. When no active TO recipient exists, UI disables confirm button and POST rejects with clear message.
     */
    public function test_manual_send_rejected_when_no_active_to_recipients(): void
    {
        $this->seedUnpaidRfp();

        // Add only CC recipient (no active TO)
        $this->settingService->addRecipient($this->setting, [
            'recipient_type' => 'cc',
            'name' => 'CC Only',
            'email' => 'cc.only@rapidinfrastruktur.com',
            'is_active' => true,
        ], $this->financeUser->id);

        $indexResp = $this->actingAs($this->financeUser)
            ->get(route('travel.finance.outstanding-report.index'));

        $indexResp->assertStatus(200);
        $indexResp->assertSee('Tidak Terdapat Penerima Utama (TO) Aktif');
        $indexResp->assertSee('Belum ada penerima TO aktif. Pengiriman tidak dapat dilakukan.');

        $postResp = $this->actingAs($this->financeUser)
            ->post(route('travel.finance.outstanding-report.send-email'), [
                'client_request_token' => 'tok-no-to',
            ]);

        $postResp->assertRedirect(route('travel.finance.outstanding-report.index'));
        $postResp->assertSessionHas('error', 'Tidak ada penerima utama (TO) aktif yang terkonfigurasi.');
        $postResp->assertSessionHasErrors('recipients_to');

        $this->assertDatabaseCount('notification_delivery_logs', 0);
        Queue::assertNothingPushed();
    }

    /**
     * 6. When Notification Setting is inactive, UI shows warning and POST rejects without queueing.
     */
    public function test_manual_send_rejected_when_notification_setting_is_inactive(): void
    {
        $this->seedUnpaidRfp();
        $this->seedActiveRecipients();

        $this->setting->update(['is_active' => false]);

        $indexResp = $this->actingAs($this->financeUser)
            ->get(route('travel.finance.outstanding-report.index'));

        $indexResp->assertStatus(200);
        $indexResp->assertSee('Konfigurasi Notification Setting Tidak Aktif');

        $postResp = $this->actingAs($this->financeUser)
            ->post(route('travel.finance.outstanding-report.send-email'), [
                'client_request_token' => 'tok-setting-inactive',
            ]);

        $postResp->assertRedirect(route('travel.finance.outstanding-report.index'));
        $postResp->assertSessionHas('error', 'Konfigurasi notifikasi sedang dinonaktifkan.');
        $postResp->assertSessionHasErrors('recipients_to');

        $this->assertDatabaseCount('notification_delivery_logs', 0);
        Queue::assertNothingPushed();
    }

    /**
     * 7, 8, 9 & 10. Valid manual send creates a queued NotificationDeliveryLog, dispatches Queue Job once,
     * never generates PDF or sends email synchronously in Controller, and blocks double-submit idempotently.
     */
    public function test_manual_send_enqueues_once_without_sync_pdf_or_graph_and_blocks_double_submit(): void
    {
        $this->seedUnpaidRfp('RFP-P7-QUEUE-01', 20000000.00); // Total = 22.200.000
        $this->seedActiveRecipients();

        // Ensure Controller NEVER calls Pdf::loadView synchronously during HTTP request
        Pdf::shouldReceive('loadView')->never();

        $firstResp = $this->actingAs($this->financeUser)
            ->post(route('travel.finance.outstanding-report.send-email'), [
                'client_request_token' => 'modal-token-double-submit-001',
                'vendor_id' => $this->vendor->id,
            ]);

        $firstResp->assertRedirect(route('travel.finance.outstanding-report.index', [
            'vendor_id' => $this->vendor->id,
        ]));
        $firstResp->assertSessionHas('success');

        $this->assertDatabaseCount('notification_delivery_logs', 1);

        /** @var NotificationDeliveryLog $log */
        $log = NotificationDeliveryLog::firstOrFail();
        $this->assertSame('queued', $log->status);
        $this->assertSame('manual', $log->trigger_type);
        $this->assertSame($this->financeUser->id, $log->triggered_by);
        $this->assertSame(1, $log->unpaid_rfp_count);
        $this->assertEquals(22200000.00, (float) $log->total_outstanding_amount);
        $this->assertCount(1, $log->recipients_to_snapshot);
        $this->assertSame('cfo@rapidinfrastruktur.com', $log->recipients_to_snapshot[0]['email']);
        $this->assertCount(1, $log->recipients_cc_snapshot);
        $this->assertSame('auditor@external-firm.co.id', $log->recipients_cc_snapshot[0]['email']);

        Queue::assertPushed(SendVendorOutstandingReportEmailJob::class, 1);
        Queue::assertPushed(SendVendorOutstandingReportEmailJob::class, fn ($job) => $job->deliveryLogId === $log->id);

        // Double-submit with identical client_request_token -> must NOT create a second log or second queue job
        $secondResp = $this->actingAs($this->financeUser)
            ->post(route('travel.finance.outstanding-report.send-email'), [
                'client_request_token' => 'modal-token-double-submit-001',
                'vendor_id' => $this->vendor->id,
            ]);

        $secondResp->assertRedirect(route('travel.finance.outstanding-report.index', [
            'vendor_id' => $this->vendor->id,
        ]));
        $secondResp->assertSessionHas('warning');

        $this->assertDatabaseCount('notification_delivery_logs', 1);
        Queue::assertPushed(SendVendorOutstandingReportEmailJob::class, 1);
        Http::assertNothingSent();
        Mail::assertNothingSent();
    }

    /**
     * 11 & 12. Delivery Log UI RBAC: Finance and System Administrator allowed (200),
     * unauthorized roles rejected (403).
     */
    public function test_delivery_log_ui_authorization_for_finance_admin_and_unauthorized_users(): void
    {
        $log = NotificationDeliveryLog::create([
            'notification_setting_id' => $this->setting->id,
            'module' => 'travel',
            'notification_type' => 'outstanding_report',
            'channel' => 'email',
            'trigger_type' => 'manual',
            'triggered_by' => $this->financeUser->id,
            'subject' => '[EIMS] Vendor Outstanding Report — 27 Nov 2026',
            'recipients_to_snapshot' => [['recipient_name' => 'CFO Rapid', 'email' => 'cfo@rapidinfrastruktur.com']],
            'recipients_cc_snapshot' => [],
            'unpaid_rfp_count' => 2,
            'total_outstanding_amount' => 15000000.00,
            'delivery_request_key' => 'travel:outstanding_report:email:manual:u1:test-rbac',
            'status' => NotificationDeliveryLog::STATUS_QUEUED,
            'attempts' => 0,
        ]);

        // Finance -> 403 on Delivery Log & System Activity Log (Phase 6.1.2: System Administrator only)
        $this->actingAs($this->financeUser)
            ->get(route('notification-settings.travel.delivery-logs.index'))
            ->assertStatus(403);

        $this->actingAs($this->financeUser)
            ->get(route('notification-settings.travel.delivery-logs.show', $log))
            ->assertStatus(403);

        $this->actingAs($this->financeUser)
            ->get(route('admin.system-activity-logs.index', ['tab' => 'delivery_logs']))
            ->assertStatus(403);

        // System Administrator -> 302 redirect on legacy routes, 200 on centralized System Activity Log
        $this->actingAs($this->adminUser)
            ->get(route('notification-settings.travel.delivery-logs.index'))
            ->assertRedirect(route('admin.system-activity-logs.index', ['tab' => 'delivery_logs']));

        $this->actingAs($this->adminUser)
            ->get(route('notification-settings.travel.delivery-logs.show', $log))
            ->assertRedirect(route('admin.system-activity-logs.delivery-logs.show', $log));

        $this->actingAs($this->adminUser)
            ->get(route('admin.system-activity-logs.index', ['tab' => 'delivery_logs']))
            ->assertStatus(200)
            ->assertSee('System Activity Log');

        $this->actingAs($this->adminUser)
            ->get(route('admin.system-activity-logs.delivery-logs.show', $log))
            ->assertStatus(200)
            ->assertSee('travel:outstanding_report:email:manual:u1:test-rbac');

        // Unauthorized roles -> 403 on both legacy and centralized endpoints
        foreach ([$this->bodUser, $this->gaHoUser, $this->hrdUser, $this->siteUser, $this->employeeUser] as $deniedUser) {
            $this->actingAs($deniedUser)
                ->get(route('notification-settings.travel.delivery-logs.index'))
                ->assertStatus(403);

            $this->actingAs($deniedUser)
                ->get(route('notification-settings.travel.delivery-logs.show', $log))
                ->assertStatus(403);

            $this->actingAs($deniedUser)
                ->get(route('admin.system-activity-logs.index'))
                ->assertStatus(403);
        }
    }

    /**
     * 13. All 5 agreed status labels render accurately (Menunggu Antrean, Sedang Diproses,
     * Diterima Microsoft Graph, Dilewati, Gagal) and accepted_by_graph explicitly clarifies HTTP 202 semantics.
     */
    public function test_delivery_log_renders_all_five_agreed_status_labels_honestly(): void
    {
        $statuses = [
            NotificationDeliveryLog::STATUS_QUEUED,
            NotificationDeliveryLog::STATUS_PROCESSING,
            NotificationDeliveryLog::STATUS_ACCEPTED_BY_GRAPH,
            NotificationDeliveryLog::STATUS_SKIPPED,
            NotificationDeliveryLog::STATUS_FAILED,
        ];

        foreach ($statuses as $idx => $status) {
            NotificationDeliveryLog::create([
                'notification_setting_id' => $this->setting->id,
                'module' => 'travel',
                'notification_type' => 'outstanding_report',
                'channel' => 'email',
                'trigger_type' => $idx % 2 === 0 ? 'manual' : 'scheduled',
                'triggered_by' => $idx % 2 === 0 ? $this->financeUser->id : null,
                'subject' => "[EIMS] Status Test {$status}",
                'recipients_to_snapshot' => [['recipient_name' => 'Dir Keuangan', 'email' => 'dir@rapidinfrastruktur.com']],
                'recipients_cc_snapshot' => [],
                'unpaid_rfp_count' => 3,
                'total_outstanding_amount' => 33300000.00,
                'delivery_request_key' => "travel:outstanding_report:email:status-test:{$status}",
                'status' => $status,
                'attempts' => 1,
                'sent_at' => $status === NotificationDeliveryLog::STATUS_ACCEPTED_BY_GRAPH ? now() : null,
                'failed_at' => $status === NotificationDeliveryLog::STATUS_FAILED ? now() : null,
            ]);
        }

        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.system-activity-logs.index', ['tab' => 'delivery_logs']));

        $response->assertStatus(200);
        $response->assertSee('Menunggu Antrean');
        $response->assertSee('Sedang Diproses');
        $response->assertSee('Diterima Microsoft Graph');
        $response->assertSee('Dilewati');
        $response->assertSee('Gagal');
    }

    /**
     * 14. Recipient snapshot displayed in Delivery Log remains immutable even after master recipients are edited/deactivated.
     */
    public function test_delivery_log_displays_frozen_recipient_snapshot_after_master_recipients_change(): void
    {
        $this->seedUnpaidRfp();

        $originalTo = $this->settingService->addRecipient($this->setting, [
            'recipient_type' => 'to',
            'name' => 'Original Snapshot Manager',
            'email' => 'original.manager@rapidinfrastruktur.com',
            'is_active' => true,
        ], $this->financeUser->id);

        // Create manual delivery request -> freezes snapshot
        $this->actingAs($this->financeUser)
            ->post(route('travel.finance.outstanding-report.send-email'), [
                'client_request_token' => 'tok-immutable-snapshot',
            ])
            ->assertSessionHas('success');

        $log = NotificationDeliveryLog::firstOrFail();

        // Mutate master recipient afterward & add a new recipient
        $this->settingService->updateRecipient($originalTo, [
            'recipient_type' => 'to',
            'name' => 'Changed Master Manager',
            'email' => 'changed.master@rapidinfrastruktur.com',
            'is_active' => false,
        ], $this->financeUser->id);

        $this->settingService->addRecipient($this->setting, [
            'recipient_type' => 'to',
            'name' => 'Brand New Recipient',
            'email' => 'brand.new@rapidinfrastruktur.com',
            'is_active' => true,
        ], $this->financeUser->id);

        // Delivery Log index & detail MUST still display the original frozen snapshot
        $indexResp = $this->actingAs($this->adminUser)
            ->get(route('admin.system-activity-logs.index', ['tab' => 'delivery_logs']));

        $indexResp->assertStatus(200);

        $detailResp = $this->actingAs($this->adminUser)
            ->get(route('admin.system-activity-logs.delivery-logs.show', $log));

        $detailResp->assertStatus(200);
        $detailResp->assertSee('Original Snapshot Manager');
        $detailResp->assertSee('original.manager@rapidinfrastruktur.com');
        $detailResp->assertDontSee('changed.master@rapidinfrastruktur.com');
        $detailResp->assertDontSee('brand.new@rapidinfrastruktur.com');
    }

    /**
     * 15, 16 & 17. Detail view displays PDF metadata, Graph IDs, and sanitizes sensitive secrets/tokens in error messages.
     */
    public function test_delivery_log_detail_displays_pdf_metadata_and_redacts_secrets_and_tokens(): void
    {
        $rawLeakedError = 'Graph HTTP 401 failure with Authorization: Bearer eyJhbGciOiJSUzI1NiIsInR5cCI6IkpXVCJ9.supersecretpayload and client_secret=MyTopSecretValue999';

        $log = NotificationDeliveryLog::create([
            'notification_setting_id' => $this->setting->id,
            'module' => 'travel',
            'notification_type' => 'outstanding_report',
            'channel' => 'email',
            'trigger_type' => 'manual',
            'triggered_by' => $this->financeUser->id,
            'subject' => '[EIMS] Vendor Outstanding Report — Sanitasi & Metadata Test',
            'recipients_to_snapshot' => [
                ['name' => 'CFO Rapid', 'email' => 'cfo@rapidinfrastruktur.com'],
            ],
            'recipients_cc_snapshot' => [
                ['name' => 'Finance Lead', 'email' => 'lead.fin@rapidinfrastruktur.com'],
            ],
            'unpaid_rfp_count' => 4,
            'total_outstanding_amount' => 48500000.00,
            'attachment_meta' => [
                'filename' => 'vendor-outstanding-report-20261127-100000.pdf',
                'size_bytes' => 145920,
                'sha256' => 'e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855',
                'send_when_empty' => false,
                'filters' => [],
            ],
            'delivery_request_key' => 'travel:outstanding_report:email:manual:u1:meta-secret-check',
            'status' => NotificationDeliveryLog::STATUS_FAILED,
            'graph_status' => 'http_401',
            'graph_message_id' => 'AAMkAGVmMDEzMTM4LTZmYWUtNDdkNC1hMDZiLTU1OGY5OTZhYmY4OABG',
            'internet_message_id' => '<msg-id-001@rapidinfrastruktur.com>',
            'attempts' => 2,
            'error_message' => $rawLeakedError,
            'failed_at' => Carbon::parse('2026-11-27 03:15:00', 'UTC'),
        ]);

        // Check both Index and Show in System Activity Log (System Administrator)
        $indexResp = $this->actingAs($this->adminUser)
            ->get(route('admin.system-activity-logs.index', ['tab' => 'delivery_logs']));

        $indexResp->assertStatus(200);
        $indexResp->assertDontSee('eyJhbGciOiJSUzI1NiIsInR5cCI6IkpXVCJ9.supersecretpayload');
        $indexResp->assertDontSee('MyTopSecretValue999');

        $detailResp = $this->actingAs($this->adminUser)
            ->get(route('admin.system-activity-logs.delivery-logs.show', $log));

        $detailResp->assertStatus(200);
        $detailResp->assertSee('travel:outstanding_report:email:manual:u1:meta-secret-check');
        $detailResp->assertSee('Sari Finance');
        $detailResp->assertSee('[EIMS] Vendor Outstanding Report — Sanitasi &amp; Metadata Test', false);
        $detailResp->assertSee('cfo@rapidinfrastruktur.com');
        $detailResp->assertSee('lead.fin@rapidinfrastruktur.com');
        $detailResp->assertSee('vendor-outstanding-report-20261127-100000.pdf');
        $detailResp->assertSee('142,5 KB');
        $detailResp->assertSee('e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855');
        $detailResp->assertSee('http_401');
        $detailResp->assertSee('AAMkAGVmMDEzMTM4LTZmYWUtNDdkNC1hMDZiLTU1OGY5OTZhYmY4OABG');
        $detailResp->assertSee('&lt;msg-id-001@rapidinfrastruktur.com&gt;', false);
        $detailResp->assertSee('27/11/2026 10:15:00 WIB');

        // Sensitive tokens/secrets MUST be redacted and NEVER appear in HTML
        $detailResp->assertSee('[REDACTED]');
        $detailResp->assertDontSee('eyJhbGciOiJSUzI1NiIsInR5cCI6IkpXVCJ9.supersecretpayload');
        $detailResp->assertDontSee('MyTopSecretValue999');

        Http::assertNothingSent();
        Mail::assertNothingSent();
    }

    /**
     * 18. Manual send queueing and Delivery Log inspection strictly never mutate TravelRfp transaction records.
     */
    public function test_manual_send_and_delivery_log_do_not_mutate_rfp_transaction_data(): void
    {
        $rfp = $this->seedUnpaidRfp('RFP-P7-IMMUTABLE-01', 15000000.00);
        $this->seedActiveRecipients();

        $beforeSnapshot = $rfp->only([
            'rfp_number',
            'vendor_id',
            'total_dpp',
            'vat_amount',
            'total_expenses',
            'status',
            'paid_at',
            'paid_by',
        ]);

        $this->actingAs($this->financeUser)
            ->post(route('travel.finance.outstanding-report.send-email'), [
                'client_request_token' => 'tok-rfp-immutability',
            ])
            ->assertSessionHas('success');

        $log = NotificationDeliveryLog::firstOrFail();

        $this->actingAs($this->adminUser)
            ->get(route('admin.system-activity-logs.index', ['tab' => 'delivery_logs']))
            ->assertStatus(200);

        $this->actingAs($this->adminUser)
            ->get(route('admin.system-activity-logs.delivery-logs.show', $log))
            ->assertStatus(200);

        $rfp->refresh();
        $this->assertEquals($beforeSnapshot, $rfp->only([
            'rfp_number',
            'vendor_id',
            'total_dpp',
            'vat_amount',
            'total_expenses',
            'status',
            'paid_at',
            'paid_by',
        ]));
    }
}
