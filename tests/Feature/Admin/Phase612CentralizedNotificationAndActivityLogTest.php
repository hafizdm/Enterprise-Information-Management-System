<?php

namespace Tests\Feature\Admin;

use App\Models\Division;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\Notification\NotificationDeliveryLog;
use App\Models\Notification\NotificationSetting;
use App\Models\Notification\NotificationSettingAuditLog;
use App\Models\Position;
use App\Models\SystemActivityLog;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\TravelRfp;
use App\Models\Travel\Vendor;
use App\Models\User;
use App\Services\Notification\NotificationSettingService;
use App\Services\SystemActivityLogger;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class Phase612CentralizedNotificationAndActivityLogTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected User $financeUser;
    protected User $hrdUser;
    protected User $gaHoUser;
    protected User $bodUser;
    protected Employee $managerEmployee;
    protected User $managerUser;
    protected Employee $staffEmployee;
    protected User $staffUser;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Mail::fake();

        $this->seed(RolePermissionSeeder::class);

        $division = Division::create(['name' => 'Finance & Admin', 'code' => 'FIN', 'is_active' => true]);
        $position = Position::create(['name' => 'Officer', 'code' => 'OFF-01', 'division_id' => $division->id, 'is_active' => true]);

        $adminEmp = Employee::create([
            'nik' => 'ADM-612-001',
            'full_name' => 'System Admin',
            'email' => 'sysadmin@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'Male',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'employee_status' => 'Permanent',
        ]);

        $this->adminUser = User::create([
            'employee_id' => $adminEmp->id,
            'username' => 'sysadmin.612',
            'email' => 'sysadmin@rapidinfrastruktur.com',
            'password' => bcrypt('SecretPass123!'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->adminUser->assignRole('System Administrator');

        $this->financeUser = User::create([
            'username' => 'finance.612',
            'email' => 'finance.612@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->financeUser->assignRole('Finance');

        $this->hrdUser = User::create([
            'username' => 'hrd.612',
            'email' => 'hrd.612@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->hrdUser->assignRole('HRD');

        $this->gaHoUser = User::create([
            'username' => 'gaho.612',
            'email' => 'gaho.612@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->gaHoUser->assignRole('GA HO');

        $this->bodUser = User::create([
            'username' => 'bod.612',
            'email' => 'bod.612@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->bodUser->assignRole('Board of Director');

        $this->managerEmployee = Employee::create([
            'nik' => 'MGR-612-001',
            'full_name' => 'Budi Manager',
            'email' => 'budi.manager@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'Male',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'employee_status' => 'Permanent',
        ]);
        $this->managerUser = User::create([
            'employee_id' => $this->managerEmployee->id,
            'username' => 'budi.manager',
            'email' => 'budi.manager@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->managerUser->assignRole('Employee Approval');

        $this->staffEmployee = Employee::create([
            'nik' => 'EMP-612-001',
            'full_name' => 'Andi Staff',
            'email' => 'andi.staff@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'Male',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'employee_status' => 'Permanent',
            'report_to' => $this->managerEmployee->id,
        ]);
        $this->staffUser = User::create([
            'employee_id' => $this->staffEmployee->id,
            'username' => 'andi.staff',
            'email' => 'andi.staff@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->staffUser->assignRole('Employee');
    }

    public function test_authorization_matrix_for_notification_settings_activity_log_and_vor_report(): void
    {
        $setting = app(NotificationSettingService::class)->ensureTravelOutstandingReportSetting($this->adminUser->id);

        $adminEndpoints = [
            route('admin.notification-settings.index'),
            route('admin.notification-settings.show', $setting),
            route('admin.system-activity-logs.index'),
            route('admin.system-activity-logs.index', ['tab' => 'delivery_logs']),
            route('admin.system-activity-logs.index', ['tab' => 'config_audit']),
        ];

        $legacyEndpoints = [
            route('notification-settings.travel.recipients.index'),
            route('notification-settings.travel.delivery-logs.index'),
        ];

        // System Administrator -> 200 on centralized endpoints, 302 redirect on legacy endpoints
        foreach ($adminEndpoints as $url) {
            $this->actingAs($this->adminUser)->get($url)->assertStatus(200);
        }
        foreach ($legacyEndpoints as $url) {
            $this->actingAs($this->adminUser)->get($url)->assertStatus(302);
        }

        // Finance, HRD, GA HO, BOD, Employee -> 403 on BOTH centralized and legacy endpoints
        foreach ([$this->financeUser, $this->hrdUser, $this->gaHoUser, $this->bodUser, $this->staffUser] as $deniedUser) {
            foreach (array_merge($adminEndpoints, $legacyEndpoints) as $url) {
                $this->actingAs($deniedUser)->get($url)->assertStatus(403);
            }
        }

        // Finance retains access to Vendor Outstanding Report itself
        $this->actingAs($this->financeUser)
            ->get(route('travel.finance.outstanding-report.index'))
            ->assertStatus(200);
    }

    public function test_master_activation_toggle_recipient_schedule_and_configuration_audit_trail(): void
    {
        $settingService = app(NotificationSettingService::class);
        $travelSetting = $settingService->ensureTravelOutstandingReportSetting($this->adminUser->id);
        $financeSetting = $settingService->getOrCreateSetting(
            NotificationSettingService::MODULE_FINANCE,
            'rfp_payment_alert',
            'Finance RFP Payment Alert',
            'Notifikasi pembayaran RFP modul Finance.',
            NotificationSettingService::CHANNEL_EMAIL,
            true,
            $this->adminUser->id
        );

        // Module scoping on centralized index
        $this->actingAs($this->adminUser)
            ->get(route('admin.notification-settings.index', ['module' => 'finance']))
            ->assertStatus(200)
            ->assertSee('Finance RFP Payment Alert')
            ->assertDontSee('Vendor Outstanding Report Email Notification');

        // Master activation toggle OFF -> blocks delivery and creates audit trail + system activity
        $this->actingAs($this->adminUser)
            ->patch(route('admin.notification-settings.toggle', $travelSetting), ['is_active' => 0])
            ->assertRedirect();

        $this->assertFalse($travelSetting->fresh()->is_active);
        $this->assertDatabaseHas('notification_setting_audit_logs', [
            'notification_setting_id' => $travelSetting->id,
            'actor_id' => $this->adminUser->id,
            'action' => 'SETTING_DEACTIVATED',
        ]);
        $this->assertDatabaseHas('system_activity_logs', [
            'user_id' => $this->adminUser->id,
            'module' => 'Notification',
            'action' => SystemActivityLogger::ACTION_CONFIGURATION_UPDATED,
        ]);

        // Master toggle back ON -> add recipient -> update schedule -> audit entries created
        $this->actingAs($this->adminUser)
            ->patch(route('admin.notification-settings.toggle', $travelSetting), ['is_active' => 1])
            ->assertRedirect();

        $this->actingAs($this->adminUser)
            ->post(route('admin.notification-settings.recipients.store', $travelSetting), [
                'recipient_type' => 'to',
                'name' => 'Finance Lead',
                'email' => 'lead.finance@rapidinfrastruktur.com',
            ])
            ->assertRedirect(route('admin.notification-settings.show', $travelSetting));

        $this->actingAs($this->adminUser)
            ->put(route('admin.notification-settings.schedule.update', $travelSetting), [
                '_from_schedule_form' => '1',
                'frequency_type' => 'weekly',
                'day_of_week' => 1,
                'time_of_day' => '08:00',
                'timezone' => 'Asia/Jakarta',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.notification-settings.show', $travelSetting));

        $this->assertGreaterThanOrEqual(4, NotificationSettingAuditLog::where('notification_setting_id', $travelSetting->id)->count());

        $auditLog = NotificationSettingAuditLog::latest('id')->firstOrFail();
        $this->actingAs($this->adminUser)
            ->get(route('admin.system-activity-logs.config-audits.show', $auditLog))
            ->assertStatus(200)
            ->assertSee('SCHEDULE_CREATED');
    }

    public function test_sensitive_data_redaction_filtering_pagination_and_historical_delivery_logs(): void
    {
        $logger = app(SystemActivityLogger::class);

        $logged = $logger->log([
            'user' => $this->adminUser,
            'module' => 'System Administration',
            'feature' => 'Security Audit',
            'action' => SystemActivityLogger::ACTION_UPDATE,
            'description' => 'Update token Bearer supersecret12345 and eyJhbGciOiJIUzI1NiJ9.payload.sig',
            'status' => SystemActivityLogger::STATUS_SUCCESS,
            'old_values' => [
                'username' => 'sysadmin.612',
                'password' => 'PlainOldPassword',
                'nested' => ['client_secret' => 'top-secret-xyz', 'safe' => 'ok'],
            ],
            'new_values' => [
                'username' => 'sysadmin.612',
                'api_key' => 'key-12345',
                'access_token' => 'tok-abc',
            ],
        ]);

        $this->assertNotNull($logged);
        $this->assertSame('[REDACTED]', $logged->old_values['password']);
        $this->assertSame('[REDACTED]', $logged->old_values['nested']['client_secret']);
        $this->assertSame('ok', $logged->old_values['nested']['safe']);
        $this->assertSame('[REDACTED]', $logged->new_values['api_key']);
        $this->assertSame('[REDACTED]', $logged->new_values['access_token']);
        $this->assertStringNotContainsString('supersecret12345', $logged->description);
        $this->assertStringNotContainsString('eyJhbGciOiJIUzI1NiJ9', $logged->description);

        // Seed additional records to verify pagination (> 20)
        for ($i = 1; $i <= 21; $i++) {
            $logger->log([
                'user' => $this->adminUser,
                'module' => 'Travel',
                'feature' => 'Batch Test',
                'action' => SystemActivityLogger::ACTION_CREATE,
                'description' => "Batch activity #{$i}",
                'status' => SystemActivityLogger::STATUS_SUCCESS,
            ]);
        }

        // Historical delivery log with missing optional fields -> displays Unavailable instead of fabricating
        $historicalDelivery = NotificationDeliveryLog::create([
            'notification_setting_id' => null,
            'module' => 'travel',
            'notification_type' => 'outstanding_report',
            'channel' => 'email',
            'trigger_type' => 'manual',
            'triggered_by' => null,
            'subject' => 'Historical VOR Delivery',
            'recipients_to_snapshot' => [['name' => 'Legacy CFO', 'email' => 'cfo@rapidinfrastruktur.com']],
            'recipients_cc_snapshot' => null,
            'attachment_meta' => null,
            'delivery_request_key' => 'legacy:vor:612:hist-1',
            'status' => NotificationDeliveryLog::STATUS_ACCEPTED_BY_GRAPH,
            'attempts' => 1,
        ]);

        // System tab filtering & pagination
        $this->actingAs($this->adminUser)
            ->get(route('admin.system-activity-logs.index', ['tab' => 'system', 'module' => 'Travel']))
            ->assertStatus(200)
            ->assertSee('Batch activity #21');

        // Activity detail view
        $this->actingAs($this->adminUser)
            ->get(route('admin.system-activity-logs.show', $logged))
            ->assertStatus(200)
            ->assertSee('[REDACTED]')
            ->assertDontSee('PlainOldPassword')
            ->assertDontSee('top-secret-xyz');

        // Historical Delivery Log visible in System Activity Log with Unavailable fallback
        $this->actingAs($this->adminUser)
            ->get(route('admin.system-activity-logs.index', ['tab' => 'delivery_logs', 'recipient' => 'cfo@rapidinfrastruktur.com']))
            ->assertStatus(200)
            ->assertSee('Historical VOR Delivery');

        $this->actingAs($this->adminUser)
            ->get(route('admin.system-activity-logs.delivery-logs.show', $historicalDelivery))
            ->assertStatus(200)
            ->assertSee('Historical VOR Delivery')
            ->assertSee('Unavailable');
    }

    public function test_auth_user_management_rfp_payment_and_leave_instrumentation(): void
    {
        Queue::fake();

        // 1. Authentication: failed login + successful login + logout
        $this->post(route('login.submit'), [
            'username' => 'sysadmin.612',
            'password' => 'WrongPassword!',
        ]);
        $this->assertDatabaseHas('system_activity_logs', [
            'module' => 'Authentication',
            'action' => SystemActivityLogger::ACTION_LOGIN_FAILED,
            'status' => SystemActivityLogger::STATUS_FAILED,
        ]);

        $this->post(route('login.submit'), [
            'username' => 'sysadmin.612',
            'password' => 'SecretPass123!',
        ])->assertRedirect(route('dashboard'));
        $this->assertDatabaseHas('system_activity_logs', [
            'user_id' => $this->adminUser->id,
            'module' => 'Authentication',
            'action' => SystemActivityLogger::ACTION_LOGIN,
            'status' => SystemActivityLogger::STATUS_SUCCESS,
        ]);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertDatabaseHas('system_activity_logs', [
            'user_id' => $this->adminUser->id,
            'module' => 'Authentication',
            'action' => SystemActivityLogger::ACTION_LOGOUT,
            'status' => SystemActivityLogger::STATUS_SUCCESS,
        ]);

        // 2. User Management: create & update user/roles
        $newEmp = Employee::create([
            'nik' => 'NEW-612-001',
            'full_name' => 'New Employee',
            'email' => 'new.emp@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'Male',
            'division_id' => $this->staffEmployee->division_id,
            'position_id' => $this->staffEmployee->position_id,
            'employee_status' => 'Permanent',
        ]);

        $this->actingAs($this->adminUser)->post(route('users.store'), [
            'employee_id' => $newEmp->id,
            'username' => 'new.emp612',
            'password' => 'StrongPass123!',
            'roles' => ['Employee'],
            'is_active' => '1',
        ])->assertRedirect(route('users.index'));

        $createdUser = User::where('username', 'new.emp612')->firstOrFail();
        $this->assertDatabaseHas('system_activity_logs', [
            'module' => 'User Management',
            'action' => SystemActivityLogger::ACTION_CREATE,
            'subject_type' => User::class,
            'subject_id' => $createdUser->id,
        ]);

        $this->actingAs($this->adminUser)->put(route('users.update', $createdUser), [
            'username' => 'new.emp612',
            'roles' => ['Finance'],
            'is_active' => '1',
        ])->assertRedirect(route('users.show', $createdUser));

        $this->assertDatabaseHas('system_activity_logs', [
            'module' => 'User Management',
            'action' => SystemActivityLogger::ACTION_UPDATE,
            'subject_type' => User::class,
            'subject_id' => $createdUser->id,
        ]);

        // 3. Finance RFP Payment: markAsPaid
        $vendor = Vendor::create([
            'code' => 'VND-612',
            'name' => 'PT Travel Test',
            'email' => 'vendor@example.com',
            'is_active' => true,
        ]);
        $rfp = TravelRfp::create([
            'rfp_number' => 'RFP-612-001',
            'rfp_date' => '2026-11-20',
            'vendor_id' => $vendor->id,
            'invoice_number' => 'INV-612-001',
            'total_dpp' => 1000000,
            'vat_rate' => 0.011,
            'vat_amount' => 11000,
            'total_expenses' => 1011000,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        $this->actingAs($this->financeUser)
            ->post(route('travel.finance.rfps.mark-as-paid', $rfp), ['notes' => 'Lunas via transfer'])
            ->assertRedirect();

        $this->assertDatabaseHas('system_activity_logs', [
            'user_id' => $this->financeUser->id,
            'module' => 'Finance',
            'feature' => 'Travel RFP Payment',
            'action' => SystemActivityLogger::ACTION_APPROVE,
            'subject_id' => $rfp->id,
        ]);

        // 4. HR Leave Request: submit & manager approve
        $this->actingAs($this->staffUser)->post(route('leave-requests.store'), [
            'leave_type' => 'annual',
            'first_date' => '2026-12-10',
            'last_date' => '2026-12-11',
            'reason' => 'Keperluan keluarga',
        ])->assertRedirect(route('leave-requests.index'));

        $leave = LeaveRequest::firstOrFail();
        $this->assertDatabaseHas('system_activity_logs', [
            'user_id' => $this->staffUser->id,
            'module' => 'HR',
            'feature' => 'Leave Request',
            'action' => SystemActivityLogger::ACTION_SUBMIT,
            'subject_id' => $leave->id,
        ]);

        $this->actingAs($this->managerUser)
            ->post(route('leave-approvals.approve', $leave))
            ->assertRedirect(route('leave-approvals.index'));

        $this->assertDatabaseHas('system_activity_logs', [
            'user_id' => $this->managerUser->id,
            'module' => 'HR',
            'feature' => 'Leave Request',
            'action' => SystemActivityLogger::ACTION_APPROVE,
            'subject_id' => $leave->id,
        ]);
    }

    public function test_leave_rejection_and_travel_request_approve_revision_activity_instrumentation(): void
    {
        Queue::fake();

        // 1. Leave Request Manager Reject
        $leave = LeaveRequest::create([
            'employee_id' => $this->staffEmployee->id,
            'manager_id' => $this->managerEmployee->id,
            'leave_type' => 'annual',
            'first_date' => '2026-12-15',
            'last_date' => '2026-12-16',
            'total_days' => 2,
            'reason' => 'Acara keluarga',
            'status' => 'pending_manager',
        ]);

        $this->actingAs($this->managerUser)
            ->post(route('leave-approvals.reject', $leave), [
                'manager_rejection_reason' => 'Jadwal bentrok dengan audit proyek.',
            ])
            ->assertRedirect(route('leave-approvals.index'));

        $this->assertSame('rejected', $leave->fresh()->status);
        $this->assertDatabaseHas('system_activity_logs', [
            'user_id' => $this->managerUser->id,
            'module' => 'HR',
            'feature' => 'Leave Request',
            'action' => SystemActivityLogger::ACTION_REJECT,
            'subject_type' => LeaveRequest::class,
            'subject_id' => $leave->id,
            'status' => SystemActivityLogger::STATUS_SUCCESS,
        ]);

        // Rejected/failed duplicate rejection on already-rejected leave must NOT create a second REJECT success record
        $this->actingAs($this->managerUser)
            ->post(route('leave-approvals.reject', $leave), [
                'manager_rejection_reason' => 'Percobaan ulang tidak valid',
            ]);
        $this->assertSame(
            1,
            SystemActivityLog::where('module', 'HR')
                ->where('action', SystemActivityLogger::ACTION_REJECT)
                ->where('subject_id', $leave->id)
                ->count()
        );

        // 2. Travel Request Request Revision & Approve (HRD)
        $travelRequest = TravelRequest::create([
            'request_number' => 'TR-612C-001',
            'request_date' => '2026-12-01',
            'origin' => 'Jakarta',
            'destination' => 'Balikpapan',
            'departure_date' => '2026-12-10',
            'return_date' => '2026-12-12',
            'status' => 'pending',
            'source_type' => 'ho',
            'created_by' => $this->staffUser->id,
        ]);

        $this->actingAs($this->hrdUser)
            ->post(route('travel.requests.revision', $travelRequest), [
                'revision_notes' => 'Mohon lengkapi cost center proyek.',
            ])
            ->assertRedirect(route('travel.requests.show', $travelRequest));

        $this->assertDatabaseHas('system_activity_logs', [
            'user_id' => $this->hrdUser->id,
            'module' => 'Travel',
            'feature' => 'Travel Request',
            'action' => SystemActivityLogger::ACTION_RETURN,
            'subject_type' => TravelRequest::class,
            'subject_id' => $travelRequest->id,
            'status' => SystemActivityLogger::STATUS_SUCCESS,
        ]);

        $this->actingAs($this->hrdUser)
            ->post(route('travel.requests.approve', $travelRequest))
            ->assertRedirect(route('travel.requests.show', $travelRequest));

        $this->assertSame('approved', $travelRequest->fresh()->status);
        $this->assertDatabaseHas('system_activity_logs', [
            'user_id' => $this->hrdUser->id,
            'module' => 'Travel',
            'feature' => 'Travel Request',
            'action' => SystemActivityLogger::ACTION_APPROVE,
            'subject_type' => TravelRequest::class,
            'subject_id' => $travelRequest->id,
            'status' => SystemActivityLogger::STATUS_SUCCESS,
        ]);

        // Unauthorized/already-approved re-approval -> 403 and NO duplicate APPROVE activity
        $this->actingAs($this->hrdUser)
            ->post(route('travel.requests.approve', $travelRequest))
            ->assertStatus(403);

        $this->assertSame(
            1,
            SystemActivityLog::where('module', 'Travel')
                ->where('action', SystemActivityLogger::ACTION_APPROVE)
                ->where('subject_id', $travelRequest->id)
                ->count()
        );
    }

    public function test_free_text_credential_redaction_in_descriptions_and_nested_metadata(): void
    {
        $logger = app(SystemActivityLogger::class);

        $log = $logger->log([
            'user' => $this->adminUser,
            'module' => 'System Administration',
            'feature' => 'Credential Redaction',
            'action' => SystemActivityLogger::ACTION_UPDATE,
            'description' => 'Sync failed: client_secret=PlainSecret123, Password = \'My Quoted Pass!\', API_KEY: "Key-Double-999", access_token=tok_abc_1, Refresh_Token : ref_xyz_2.',
            'status' => SystemActivityLogger::STATUS_FAILED,
            'properties' => [
                'nested' => [
                    'raw_error' => 'Upstream returned client_secret="nestedSecretVal" and api_key=nestedApiKey42',
                    'safe_note' => 'Password reset requested for user andi. Shipping order #123 confirmed.',
                ],
            ],
        ]);

        $this->assertNotNull($log);
        $this->assertStringNotContainsString('PlainSecret123', $log->description);
        $this->assertStringNotContainsString('My Quoted Pass!', $log->description);
        $this->assertStringNotContainsString('Key-Double-999', $log->description);
        $this->assertStringNotContainsString('tok_abc_1', $log->description);
        $this->assertStringNotContainsString('ref_xyz_2', $log->description);
        $this->assertStringContainsString('client_secret=[REDACTED]', $log->description);
        $this->assertStringContainsString('Password = [REDACTED]', $log->description);
        $this->assertStringContainsString('API_KEY: [REDACTED]', $log->description);

        $nested = $log->properties['nested'] ?? [];
        $this->assertStringNotContainsString('nestedSecretVal', $nested['raw_error'] ?? '');
        $this->assertStringNotContainsString('nestedApiKey42', $nested['raw_error'] ?? '');
        $this->assertSame(
            'Password reset requested for user andi. Shipping order #123 confirmed.',
            $nested['safe_note'] ?? ''
        );
    }

    public function test_precise_pin_key_matching_redacts_pin_keys_and_preserves_benign_keys(): void
    {
        $logger = app(SystemActivityLogger::class);

        $log = $logger->log([
            'user' => $this->adminUser,
            'module' => 'System Administration',
            'feature' => 'Key Redaction',
            'action' => SystemActivityLogger::ACTION_UPDATE,
            'description' => 'Verify precise pin matching',
            'status' => SystemActivityLogger::STATUS_SUCCESS,
            'new_values' => [
                'pin' => '1234',
                'PIN' => '9999',
                'pin_code' => '5678',
                'security_pin' => '4321',
                'user-pin-number' => '8765',
                'shipping' => 'JNE Express',
                'mapping' => 'zone-a',
                'shipping_address' => 'Jakarta Selatan',
                'pinpoint_location' => '-6.2088,106.8456',
                'password' => 'SecretPass',
                'api_key' => 'Key123',
                'nested' => [
                    'auth' => [
                        'pin' => '0000',
                        'token' => 'tok-123',
                    ],
                    'logistics' => [
                        'shipping' => 'SiCepat',
                        'mapping' => 'route-7',
                    ],
                ],
            ],
        ]);

        $this->assertNotNull($log);
        $values = $log->new_values;

        // Sensitive keys MUST be redacted
        $this->assertSame('[REDACTED]', $values['pin']);
        $this->assertSame('[REDACTED]', $values['PIN']);
        $this->assertSame('[REDACTED]', $values['pin_code']);
        $this->assertSame('[REDACTED]', $values['security_pin']);
        $this->assertSame('[REDACTED]', $values['user-pin-number']);
        $this->assertSame('[REDACTED]', $values['password']);
        $this->assertSame('[REDACTED]', $values['api_key']);
        $this->assertSame('[REDACTED]', $values['nested']['auth']['pin']);
        $this->assertSame('[REDACTED]', $values['nested']['auth']['token']);

        // Benign keys containing "pin" substring MUST remain visible
        $this->assertSame('JNE Express', $values['shipping']);
        $this->assertSame('zone-a', $values['mapping']);
        $this->assertSame('Jakarta Selatan', $values['shipping_address']);
        $this->assertSame('-6.2088,106.8456', $values['pinpoint_location']);
        $this->assertSame('SiCepat', $values['nested']['logistics']['shipping']);
        $this->assertSame('route-7', $values['nested']['logistics']['mapping']);
    }

    public function test_system_activity_log_menu_and_manage_page_work_with_empty_audit_and_unseeded_sal_permission(): void
    {
        $setting = app(NotificationSettingService::class)->ensureTravelOutstandingReportSetting($this->adminUser->id);

        // Ensure audit history is empty
        $this->assertSame(0, NotificationSettingAuditLog::count());

        // Simulate local dev DB where system-activity-log.view permission has not been seeded yet
        \Spatie\Permission\Models\Permission::where('name', 'system-activity-log.view')->delete();
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        $dash = $this->actingAs($this->adminUser)->get(route('dashboard'));
        $dash->assertStatus(200);
        $dash->assertSee('System Administration');
        $dash->assertSee('Notification Settings');
        $dash->assertSee('System Activity Log');

        // Manage page loads HTTP 200 with empty audit history and shows restored TO/CC UI
        $manage = $this->actingAs($this->adminUser)->get(route('admin.notification-settings.show', $setting));
        $manage->assertStatus(200);
        $manage->assertSee('Daftar Penerima Email (TO &amp; CC)', false);
        $manage->assertSee('Tambah TO');
        $manage->assertSee('Tambah CC');
        $manage->assertSee('Belum ada catatan perubahan konfigurasi.');

        // System Activity Log loads HTTP 200 for System Administrator, still 403 for Finance
        $this->actingAs($this->adminUser)
            ->get(route('admin.system-activity-logs.index'))
            ->assertStatus(200);

        $this->actingAs($this->financeUser)
            ->get(route('admin.system-activity-logs.index'))
            ->assertStatus(403);
    }

    public function test_notification_settings_list_ui_columns_scroll_dynamic_pagination_and_filter_preservation(): void
    {
        $settingService = app(NotificationSettingService::class);
        $vorSetting = $settingService->ensureTravelOutstandingReportSetting($this->adminUser->id);

        // 1. With <= 10 records: pagination nav is NOT displayed, summary shows 1-1 dari 1 data
        $respSingle = $this->actingAs($this->adminUser)
            ->get(route('admin.notification-settings.index'));

        $respSingle->assertStatus(200);
        $respSingle->assertSee('No.');
        $respSingle->assertSee('Nama Notifikasi');
        $respSingle->assertSee('Deskripsi Notifikasi');
        $respSingle->assertSee('overflow-x: auto', false);
        $respSingle->assertSee('text-align: left', false);
        $respSingle->assertSee('padding-left: 1.15rem', false);
        $respSingle->assertDontSee('bi-arrow-down-up', false);
        $respSingle->assertDontSee('bi-arrow-up', false);
        $respSingle->assertDontSee('bi-arrow-down', false);
        $respSingle->assertDontSee('notif-sort-link', false);
        $respSingle->assertSee('Vendor Outstanding Report Email Notification');
        $respSingle->assertSee(route('admin.notification-settings.show', $vorSetting), false);
        $respSingle->assertSee('Kelola');
        $respSingle->assertDontSee('?page=2', false);

        // 2. Seed 12 Finance settings (> 10) to test dynamic pagination, numbering, per_page, and filter preservation
        for ($i = 1; $i <= 12; $i++) {
            $settingService->getOrCreateSetting(
                NotificationSettingService::MODULE_FINANCE,
                sprintf('finance_alert_%02d', $i),
                sprintf('Finance Alert %02d', $i),
                sprintf('Deskripsi notifikasi finance ke-%02d.', $i),
                NotificationSettingService::CHANNEL_EMAIL,
                true,
                $this->adminUser->id
            );
        }

        // Default 10 per page across 13 total records -> shows page 2 link
        $page1 = $this->actingAs($this->adminUser)
            ->get(route('admin.notification-settings.index'));
        $page1->assertStatus(200);
        $page1->assertSee('page=2', false);

        // Page 2 with module=finance&per_page=10 -> preserves module & per_page in pagination links and continues numbering (11, 12)
        $page2Finance = $this->actingAs($this->adminUser)
            ->get(route('admin.notification-settings.index', ['module' => 'finance', 'per_page' => 10, 'page' => 2]));
        $page2Finance->assertStatus(200);
        $page2Finance->assertSee('Finance Alert 11');
        $page2Finance->assertSee('Finance Alert 12');
        $page2Finance->assertDontSee('Finance Alert 01');
        $page2Finance->assertSee('module=finance', false);
        $page2Finance->assertSee('per_page=10', false);

        // Selecting 25 per page shows all 13 records on 1 page and hides pagination nav
        $perPage25 = $this->actingAs($this->adminUser)
            ->get(route('admin.notification-settings.index', ['per_page' => 25]));
        $perPage25->assertStatus(200);
        $perPage25->assertSee('Finance Alert 12');
        $perPage25->assertSee('Vendor Outstanding Report Email Notification');
        $perPage25->assertDontSee('<div class="notif-pagination-wrap">', false);

        // 50 & 100 options accepted cleanly; invalid per_page falls back to 10
        $this->actingAs($this->adminUser)
            ->get(route('admin.notification-settings.index', ['per_page' => 50]))
            ->assertStatus(200);
        $this->actingAs($this->adminUser)
            ->get(route('admin.notification-settings.index', ['per_page' => 100]))
            ->assertStatus(200);
        $invalidPerPage = $this->actingAs($this->adminUser)
            ->get(route('admin.notification-settings.index', ['per_page' => 999]));
        $invalidPerPage->assertStatus(200);
        $invalidPerPage->assertSee('page=2', false);

        // 3. Server-side search across name, description, and module
        $searchByName = $this->actingAs($this->adminUser)
            ->get(route('admin.notification-settings.index', ['search' => 'Finance Alert 07']));
        $searchByName->assertStatus(200);
        $searchByName->assertSee('Finance Alert 07');
        $searchByName->assertDontSee('Finance Alert 08');

        $searchByDesc = $this->actingAs($this->adminUser)
            ->get(route('admin.notification-settings.index', ['search' => 'finance ke-05']));
        $searchByDesc->assertStatus(200);
        $searchByDesc->assertSee('Finance Alert 05');
        $searchByDesc->assertDontSee('Finance Alert 06');
    }
}
