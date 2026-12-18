<?php

namespace Tests\Feature\Notification;

use App\Jobs\Notification\SendInternalNotificationEmailJob;
use App\Jobs\Travel\SyncApprovedSpdToTravelJob;
use App\Models\CostLevel;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Notification\NotificationDeliveryLog;
use App\Models\Notification\NotificationSetting;
use App\Models\Position;
use App\Models\Project;
use App\Models\Spd;
use App\Models\SpdReport;
use App\Models\Travel\TravelBooking;
use App\Models\Travel\TravelOrder;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\TravelRequestPassenger;
use App\Models\Travel\TravelVendorControl;
use App\Models\Travel\Vendor;
use App\Models\User;
use App\Notifications\SpdApprovalResultNotification;
use App\Notifications\SpdReportNotification;
use App\Services\Notification\InternalNotificationDispatcher;
use App\Services\Notification\NotificationSettingService;
use App\Services\Notification\NotificationTypeRegistry;
use App\Services\Notification\TravelRequestNotificationService;
use App\Services\Travel\TravelRequestService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class Phase62TravelProjectSpdNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected NotificationSettingService $settingService;
    protected InternalNotificationDispatcher $dispatcher;
    protected TravelRequestNotificationService $travelNotificationService;
    protected TravelRequestService $travelRequestService;

    protected User $sysAdmin;
    protected User $hrdUser;
    protected User $siteUser;
    protected User $travelerUserA;
    protected User $travelerUserB;
    protected Employee $hrdEmployee;
    protected Employee $siteEmployee;
    protected Employee $employeeA;
    protected Employee $employeeB;
    protected Project $project;
    protected Vendor $vendor;

    protected const FIVE_NEW_TYPES = [
        NotificationTypeRegistry::TYPE_PROJECT_REQUEST_SUBMITTED,
        NotificationTypeRegistry::TYPE_SPD_SYNCED_TO_TRAVEL,
        NotificationTypeRegistry::TYPE_REQUEST_APPROVED,
        NotificationTypeRegistry::TYPE_REQUEST_REVISION_REQUESTED,
        NotificationTypeRegistry::TYPE_REQUEST_CANCELLED,
    ];

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Mail::fake();

        $this->seed(RolePermissionSeeder::class);

        foreach ([
            'notification-setting.view',
            'notification-setting.manage',
            'system-activity-log.view',
        ] as $permName) {
            Permission::findOrCreate($permName, 'web');
        }

        $sysAdminRole = Role::findOrCreate('System Administrator', 'web');
        $sysAdminRole->givePermissionTo([
            'notification-setting.view',
            'notification-setting.manage',
            'system-activity-log.view',
        ]);

        $division = Division::create(['name' => 'Operations & HR', 'code' => 'OPHR', 'is_active' => true]);
        $position = Position::create(['name' => 'Coordinator', 'code' => 'CRD-01', 'division_id' => $division->id, 'is_active' => true]);
        $costLevel = CostLevel::create([
            'name' => 'Level Staff',
            'meals_per_day' => 150000,
            'allowance_per_day' => 200000,
        ]);

        $this->project = Project::create([
            'name' => 'Proyek Jembatan Kalimantan',
            'location' => 'Balikpapan',
            'cost_center' => 'CC-KLM-62',
        ]);

        $adminEmp = Employee::create([
            'nik' => 'ADM-62-001',
            'full_name' => 'Admin Sistem EIMS',
            'email' => 'sysadmin.p62@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'male',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'project_id' => $this->project->id,
            'cost_level_id' => $costLevel->id,
            'employee_status' => 'permanent',
        ]);

        $this->hrdEmployee = Employee::create([
            'nik' => 'HRD-62-002',
            'full_name' => 'Ratna HR/GA HO',
            'email' => 'ratna.hrga@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'female',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'project_id' => $this->project->id,
            'cost_level_id' => $costLevel->id,
            'employee_status' => 'permanent',
        ]);

        $this->siteEmployee = Employee::create([
            'nik' => 'SITE-62-003',
            'full_name' => 'Hendra Site HR/GA',
            'email' => 'hendra.site@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'male',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'project_id' => $this->project->id,
            'cost_level_id' => $costLevel->id,
            'employee_status' => 'permanent',
        ]);

        $this->employeeA = Employee::create([
            'nik' => 'EMP-62-004',
            'nik_ktp' => '6471010101900004',
            'full_name' => 'Dimas Saputra',
            'email' => 'dimas.saputra@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'male',
            'phone_number' => '081211112222',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'project_id' => $this->project->id,
            'cost_level_id' => $costLevel->id,
            'employee_status' => 'permanent',
        ]);

        $this->employeeB = Employee::create([
            'nik' => 'EMP-62-005',
            'nik_ktp' => '6471010202920005',
            'full_name' => 'Lestari Putri',
            'email' => 'lestari.putri@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'female',
            'phone_number' => '081233334444',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'project_id' => $this->project->id,
            'cost_level_id' => $costLevel->id,
            'employee_status' => 'permanent',
        ]);

        $this->sysAdmin = User::create([
            'user_type' => 'internal',
            'employee_id' => $adminEmp->id,
            'username' => 'sysadmin.p62',
            'email' => 'sysadmin.p62@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->sysAdmin->assignRole($sysAdminRole);

        $this->hrdUser = User::create([
            'user_type' => 'internal',
            'employee_id' => $this->hrdEmployee->id,
            'username' => 'hrga.ho.p62',
            'email' => 'ratna.hrga@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->hrdUser->assignRole('HRD');

        $this->siteUser = User::create([
            'user_type' => 'internal',
            'employee_id' => $this->siteEmployee->id,
            'username' => 'site.hr.p62',
            'email' => 'hendra.site@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->siteUser->assignRole('HR/GA Site');

        $this->travelerUserA = User::create([
            'user_type' => 'internal',
            'employee_id' => $this->employeeA->id,
            'username' => 'dimas.p62',
            'email' => 'dimas.saputra@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);

        $this->travelerUserB = User::create([
            'user_type' => 'internal',
            'employee_id' => $this->employeeB->id,
            'username' => 'lestari.p62',
            'email' => 'lestari.putri@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);

        $this->vendor = Vendor::create([
            'code' => 'VND-P62',
            'name' => 'PT Borneo Aero Travel',
            'email' => 'booking-desk@borneoaero.co.id',
            'phone' => '021-7778899',
            'is_active' => true,
        ]);

        TravelVendorControl::updateOrCreate(
            ['id' => 1],
            ['active_vendor_id' => $this->vendor->id]
        );

        $this->settingService = app(NotificationSettingService::class);
        $this->dispatcher = app(InternalNotificationDispatcher::class);
        $this->travelNotificationService = app(TravelRequestNotificationService::class);
        $this->travelRequestService = app(TravelRequestService::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * Activate a Travel notification type and optionally attach configured TO / CC recipients.
     *
     * @param  array<int, array{name: string, email: string}>  $toRecipients
     * @param  array<int, array{name: string, email: string}>  $ccRecipients
     */
    protected function activateTravelNotification(
        string $notificationType,
        array $toRecipients = [],
        array $ccRecipients = []
    ): NotificationSetting {
        $setting = $this->settingService->registry()->ensureSettingForType(
            'travel',
            $notificationType,
            'email',
            $this->sysAdmin->id
        );
        $this->assertNotNull($setting);

        $this->settingService->setSettingActive($setting, true, $this->sysAdmin->id);

        foreach ($toRecipients as $rec) {
            $this->settingService->addRecipient($setting, [
                'recipient_type' => 'to',
                'name' => $rec['name'],
                'email' => $rec['email'],
            ], $this->sysAdmin->id);
        }

        foreach ($ccRecipients as $rec) {
            $this->settingService->addRecipient($setting, [
                'recipient_type' => 'cc',
                'name' => $rec['name'],
                'email' => $rec['email'],
            ], $this->sysAdmin->id);
        }

        return $setting->fresh();
    }

    /**
     * Stub Microsoft Graph OAuth + create-draft + send endpoints and capture all sent draft payloads & URLs.
     *
     * @param  array<int, array<string, mixed>>  $capturedPayloads
     * @param  array<int, string>  $capturedUrls
     */
    protected function fakeGraphSuccess(array &$capturedPayloads, array &$capturedUrls = []): void
    {
        Http::fake(function (HttpClientRequest $req) use (&$capturedPayloads, &$capturedUrls) {
            if (str_contains($req->url(), 'login.microsoftonline.com')) {
                return Http::response(['access_token' => 'fake-graph-token-p62'], 200);
            }
            if ($req->method() === 'POST' && str_ends_with($req->url(), '/messages')) {
                $capturedUrls[] = $req->url();
                $capturedPayloads[] = $req->data();
                $idx = count($capturedPayloads);

                return Http::response([
                    'id' => 'graph-p62-msg-' . $idx,
                    'internetMessageId' => "<p62-msg-{$idx}@rapidinfrastruktur.com>",
                ], 201);
            }
            if ($req->method() === 'POST' && str_contains($req->url(), '/send')) {
                return Http::response('', 202);
            }

            return Http::response([], 500);
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<int, string>
     */
    protected function extractGraphEmails(array $payload, string $field): array
    {
        return array_values(array_map(
            static fn (array $entry): string => (string) ($entry['emailAddress']['address'] ?? ''),
            $payload[$field] ?? []
        ));
    }

    protected function validProjectStorePayload(): array
    {
        return [
            'project_id' => $this->project->id,
            'travel_category' => 'domestic',
            'request_date' => '2026-12-01',
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Balikpapan (BPN)',
            'departure_date' => '2026-12-10',
            'return_date' => '2026-12-14',
            'ticket_booking_plan' => 'pp',
            'need_flight' => '1',
            'need_hotel' => '0',
            'preferred_airline' => 'Garuda Indonesia',
            'notes' => 'Mobilisasi tim engineering proyek jembatan.',
            'passengers' => [
                [
                    'employee_id' => $this->employeeA->id,
                    'passenger_name' => $this->employeeA->full_name,
                    'id_card_type' => 'ktp',
                    'id_card_number' => '6471010101900004',
                    'gender' => 'male',
                    'phone_number' => '081211112222',
                    'origin' => 'Jakarta (CGK)',
                    'destination' => 'Balikpapan (BPN)',
                    'ticket_booking_plan' => 'pp',
                    'departure_date' => '2026-12-10',
                    'return_date' => '2026-12-14',
                ],
                [
                    // External guest without employee_id (must be skipped safely during dynamic CC resolution)
                    'employee_id' => null,
                    'passenger_name' => 'Tamu Konsultan Eksternal',
                    'id_card_type' => 'ktp',
                    'id_card_number' => '3171090909880099',
                    'gender' => 'male',
                    'phone_number' => '081299998888',
                    'origin' => 'Jakarta (CGK)',
                    'destination' => 'Balikpapan (BPN)',
                    'ticket_booking_plan' => 'pp',
                    'departure_date' => '2026-12-10',
                    'return_date' => '2026-12-14',
                ],
            ],
        ];
    }

    public function test_registry_registers_all_five_new_types_defaults_inactive_and_preserves_admin_config(): void
    {
        $registry = $this->settingService->registry();

        // 1. Verify all 5 new types exist in registry with default_active = false & event/template capabilities
        foreach (self::FIVE_NEW_TYPES as $type) {
            $def = $registry->get('travel', $type, 'email');
            $this->assertNotNull($def, "Type travel.{$type} must be registered.");
            $this->assertTrue($def['auto_sync']);
            $this->assertFalse($def['default_active']);
            $this->assertTrue($def['supports_event']);
            $this->assertTrue($def['supports_template']);
            $this->assertFalse($def['supports_manual']);
            $this->assertFalse($def['supports_schedule']);
            $this->assertFalse($def['supports_threshold']);
            $this->assertNotEmpty($def['default_template']['subject']);
            $this->assertNotEmpty($def['allowed_placeholders']);
        }

        // VOR remains default_active = true
        $vorDef = $registry->get('travel', 'outstanding_report', 'email');
        $this->assertNotNull($vorDef);
        $this->assertTrue($vorDef['default_active']);

        // 2. Opening /admin/notification-settings syncs all 5 new settings as Nonaktif (is_active = false)
        $indexResp = $this->actingAs($this->sysAdmin)->get(route('admin.notification-settings.index'));
        $indexResp->assertOk();

        $vorSetting = $this->settingService->getSetting('travel', 'outstanding_report', 'email');
        $this->assertNotNull($vorSetting);
        $this->assertTrue($vorSetting->is_active);

        foreach (self::FIVE_NEW_TYPES as $type) {
            $setting = $this->settingService->getSetting('travel', $type, 'email');
            $this->assertNotNull($setting, "DB setting row for travel.{$type} must be created.");
            $this->assertFalse($setting->is_active, "travel.{$type} MUST initialize as is_active = false.");
        }

        // 3. Detail page shows Template & Recipients, hides Schedule & Threshold, and forbids non-System Administrator
        $approvedSetting = $this->settingService->getSetting('travel', NotificationTypeRegistry::TYPE_REQUEST_APPROVED, 'email');
        $showResp = $this->actingAs($this->sysAdmin)->get(route('admin.notification-settings.show', $approvedSetting));
        $showResp->assertOk();
        $showResp->assertSee('id="templateConfigCard"', false);
        $showResp->assertDontSee('id="scheduleConfigCard"', false);
        $showResp->assertDontSee('id="thresholdConfigCard"', false);

        $this->actingAs($this->hrdUser)
            ->get(route('admin.notification-settings.index'))
            ->assertForbidden();

        // 4. Admin customization (activating setting, updating template, adding recipient) is NEVER overwritten on re-sync
        $this->settingService->setSettingActive($approvedSetting, true, $this->sysAdmin->id);
        $this->settingService->updateTemplateConfig($approvedSetting, [
            'subject' => '[CUSTOM APPROVED] {{request_number}} — {{project_name}}',
            'intro' => 'Intro kustom persetujuan {{request_number}}.',
            'outro' => 'Outro kustom persetujuan.',
        ], $this->sysAdmin->id);
        $this->settingService->addRecipient($approvedSetting, [
            'recipient_type' => 'cc',
            'name' => 'Ratna HR/GA HO',
            'email' => 'ratna.hrga@rapidinfrastruktur.com',
        ], $this->sysAdmin->id);

        $registry->syncRegisteredSettings($this->sysAdmin->id);
        $registry->ensureSettingForType('travel', NotificationTypeRegistry::TYPE_REQUEST_APPROVED, 'email', $this->sysAdmin->id);

        $approvedSetting->refresh();
        $this->assertTrue($approvedSetting->is_active);
        $this->assertSame('[CUSTOM APPROVED] {{request_number}} — {{project_name}}', $approvedSetting->template_config['subject']);
        $this->assertSame(1, $approvedSetting->recipients()->count());
        $this->assertSame(1, NotificationSetting::where('module', 'travel')->where('notification_type', NotificationTypeRegistry::TYPE_REQUEST_APPROVED)->count());
    }

    public function test_project_request_submitted_triggers_only_configured_hr_ga_ho_with_zero_dynamic_recipients(): void
    {
        $this->activateTravelNotification(
            NotificationTypeRegistry::TYPE_PROJECT_REQUEST_SUBMITTED,
            [['name' => 'Ratna HR/GA HO', 'email' => 'ratna.hrga@rapidinfrastruktur.com']],
            [['name' => 'GA Desk CC', 'email' => 'ga.desk@rapidinfrastruktur.com']]
        );

        $payloads = [];
        $urls = [];
        $this->fakeGraphSuccess($payloads, $urls);

        // 1. Failed validation must NOT send email or create delivery log
        $this->actingAs($this->siteUser)
            ->post(route('travel.requests.store'), [
                'project_id' => $this->project->id,
                'travel_category' => 'domestic',
                // Missing required request_date & services
            ])
            ->assertSessionHasErrors();

        $this->assertCount(0, $payloads);
        $this->assertDatabaseCount('notification_delivery_logs', 0);

        // 2. Valid Project Travel submission triggers exactly 1 email to Configured HR/GA HO only
        $resp = $this->actingAs($this->siteUser)
            ->post(route('travel.requests.store'), $this->validProjectStorePayload());

        $tr = TravelRequest::latest('id')->first();
        $this->assertNotNull($tr);
        $this->assertSame('project', $tr->source_type);
        $resp->assertRedirect(route('travel.requests.show', $tr));

        $this->assertCount(1, $payloads);
        $this->assertSame(
            'https://graph.microsoft.com/v1.0/users/eims-notification@rapidinfrastruktur.com/messages',
            $urls[0]
        );
        $this->assertStringNotContainsString('mia@rapidinfrastruktur.com', $urls[0]);
        $this->assertSame('eims-notification@rapidinfrastruktur.com', $payloads[0]['from']['emailAddress']['address']);

        // Strictly Configured TO & CC — Creator (hendra.site) and Traveler (dimas.saputra) MUST NOT appear!
        $this->assertSame(['ratna.hrga@rapidinfrastruktur.com'], $this->extractGraphEmails($payloads[0], 'toRecipients'));
        $this->assertSame(['ga.desk@rapidinfrastruktur.com'], $this->extractGraphEmails($payloads[0], 'ccRecipients'));
        $this->assertStringContainsString($tr->request_number, $payloads[0]['subject']);
        $this->assertStringContainsString('Proyek Jembatan Kalimantan', $payloads[0]['body']['content']);
        // Sensitive KTP numbers must NEVER appear in internal notification body
        $this->assertStringNotContainsString('6471010101900004', $payloads[0]['body']['content']);
        $this->assertStringNotContainsString('3171090909880099', $payloads[0]['body']['content']);
    }

    public function test_spd_auto_sync_triggers_once_for_newly_created_request_and_never_duplicates_on_retry_reconcile_or_merge(): void
    {
        $this->activateTravelNotification(
            NotificationTypeRegistry::TYPE_SPD_SYNCED_TO_TRAVEL,
            [['name' => 'Ratna HR/GA HO', 'email' => 'ratna.hrga@rapidinfrastruktur.com']],
            [['name' => 'GA Desk CC', 'email' => 'ga.desk@rapidinfrastruktur.com']]
        );

        $payloads = [];
        $this->fakeGraphSuccess($payloads);

        // 1. Create SPD initially as 'submitted' -> does NOT trigger auto-sync
        $spd1 = Spd::create([
            'spd_number' => 'SPD/2026/12/6201',
            'document_year' => 2026,
            'document_sequence' => 6201,
            'employee_id' => $this->employeeA->id,
            'project_id' => $this->project->id,
            'manager_id' => $this->hrdEmployee->id,
            'approval_document_id' => $this->hrdEmployee->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta (CGK)',
            'destination' => 'Balikpapan (BPN)',
            'date_departure' => '2026-12-12',
            'date_return' => '2026-12-15',
            'total_days' => 4,
            'transportation' => 'plane',
            'preferred_airline' => 'Citilink',
            'preferred_hotel' => 'Swiss-Belhotel Balikpapan',
            'ticket_booking_plan' => 'pp',
            'purpose' => 'Inspeksi struktur jembatan',
            'status' => 'submitted',
            'created_by' => $this->siteUser->id,
        ]);
        $this->assertCount(0, $payloads);

        // 2. Transition SPD to 'approved' -> SpdObserver -> SyncApprovedSpdToTravelJob -> syncFromApprovedSpd -> sends 1 email!
        $spd1->update([
            'status' => 'approved',
            'document_approved_at' => now(),
        ]);

        $syncedTr = TravelRequest::where('spd_id', $spd1->id)->first();
        $this->assertNotNull($syncedTr);
        $this->assertSame('spd', $syncedTr->source_type);
        $this->assertTrue($syncedTr->is_auto_synced);
        $this->assertCount(1, $payloads);

        // Recipient check: ONLY HR/GA HO TO/CC; neither creator (hendra.site) nor traveler (dimas.saputra) in TO/CC!
        $this->assertSame(['ratna.hrga@rapidinfrastruktur.com'], $this->extractGraphEmails($payloads[0], 'toRecipients'));
        $this->assertSame(['ga.desk@rapidinfrastruktur.com'], $this->extractGraphEmails($payloads[0], 'ccRecipients'));
        $this->assertStringContainsString('SPD/2026/12/6201', $payloads[0]['subject']);

        $log = NotificationDeliveryLog::where('notification_type', NotificationTypeRegistry::TYPE_SPD_SYNCED_TO_TRAVEL)->first();
        $this->assertNotNull($log);
        $this->assertSame("event:travel:spd_synced_to_travel:email:synced:spd:{$spd1->id}", $log->delivery_request_key);

        // 3. Job retry, direct re-sync, reconciliation command, and direct service replay MUST NOT send duplicates!
        (new SyncApprovedSpdToTravelJob($spd1->id))->handle($this->travelRequestService);
        $this->travelRequestService->syncFromApprovedSpd($spd1->fresh());
        $this->travelNotificationService->notifySpdSyncedToTravel($spd1->fresh(), $syncedTr->fresh());
        $this->artisan('travel:reconcile-spd-requests')->assertExitCode(0);

        $this->assertCount(1, $payloads);

        // 4. Create a 2nd approved SPD (sends 1 email for SPD #2 -> total 2), then merge SPD #1 + SPD #2 -> merge MUST NOT send spd_synced_to_travel!
        $spd2 = Spd::create([
            'spd_number' => 'SPD/2026/12/6202',
            'document_year' => 2026,
            'document_sequence' => 6202,
            'employee_id' => $this->employeeB->id,
            'project_id' => $this->project->id,
            'manager_id' => $this->hrdEmployee->id,
            'approval_document_id' => $this->hrdEmployee->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta (CGK)',
            'destination' => 'Balikpapan (BPN)',
            'date_departure' => '2026-12-12',
            'date_return' => '2026-12-15',
            'total_days' => 4,
            'transportation' => 'plane',
            'ticket_booking_plan' => 'pp',
            'purpose' => 'Audit K3 proyek',
            'status' => 'approved',
            'created_by' => $this->siteUser->id,
        ]);
        $this->assertCount(2, $payloads);

        $this->actingAs($this->hrdUser)
            ->post(route('travel.requests.merge-spds'), [
                'spd_ids' => [$spd1->id, $spd2->id],
                'notes' => 'Digabung dalam satu keberangkatan tim.',
            ])
            ->assertRedirect();

        // Still strictly 2 emails (zero extra email emitted by mergeApprovedSpds)
        $this->assertCount(2, $payloads);
    }

    public function test_approve_triggers_request_approved_with_creator_to_travelers_cc_deduplication_and_to_priority(): void
    {
        $this->activateTravelNotification(
            NotificationTypeRegistry::TYPE_REQUEST_APPROVED,
            [['name' => 'HR Oversight TO', 'email' => 'oversight.to@rapidinfrastruktur.com']],
            [
                // Intentionally overlap Creator email in uppercase to verify case-insensitive TO priority over CC!
                ['name' => 'Duplicate Creator In CC', 'email' => 'HENDRA.SITE@RapidInfrastruktur.com'],
                ['name' => 'GA Archive CC', 'email' => 'ga.archive@rapidinfrastruktur.com'],
            ]
        );

        $payloads = [];
        $this->fakeGraphSuccess($payloads);

        // Create Project Travel Request where Creator (siteEmployee) is ALSO one of the passengers + employeeA + external guest
        $payload = $this->validProjectStorePayload();
        $payload['passengers'][] = [
            'employee_id' => $this->siteEmployee->id, // Creator === Traveler overlap!
            'passenger_name' => $this->siteEmployee->full_name,
            'id_card_type' => 'ktp',
            'id_card_number' => '3171010101850003',
            'gender' => 'male',
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Balikpapan (BPN)',
            'ticket_booking_plan' => 'pp',
            'departure_date' => '2026-12-10',
            'return_date' => '2026-12-14',
        ];

        $this->actingAs($this->siteUser)->post(route('travel.requests.store'), $payload)->assertRedirect();
        $tr = TravelRequest::latest('id')->firstOrFail();

        // Approve via HRD user
        $this->actingAs($this->hrdUser)
            ->post(route('travel.requests.approve', $tr))
            ->assertRedirect(route('travel.requests.show', $tr));

        $this->assertSame('approved', $tr->fresh()->status);
        $this->assertCount(1, $payloads);

        // TO = Creator (hendra.site) + Configured TO (oversight.to)
        $this->assertSame([
            'hendra.site@rapidinfrastruktur.com',
            'oversight.to@rapidinfrastruktur.com',
        ], $this->extractGraphEmails($payloads[0], 'toRecipients'));

        // CC = Traveler employeeA (dimas.saputra) + Configured CC (ga.archive); Creator MUST NOT appear in CC and external guest safely skipped!
        $this->assertSame([
            'dimas.saputra@rapidinfrastruktur.com',
            'ga.archive@rapidinfrastruktur.com',
        ], $this->extractGraphEmails($payloads[0], 'ccRecipients'));

        // Calling notifyRequestApproved again (idempotency check) sends ZERO duplicates
        $this->travelNotificationService->notifyRequestApproved($tr->fresh(), $this->hrdUser->id);
        $this->assertCount(1, $payloads);
    }

    public function test_request_revision_produces_deterministic_spoof_proof_ordinals_for_multiple_revisions(): void
    {
        $this->activateTravelNotification(
            NotificationTypeRegistry::TYPE_REQUEST_REVISION_REQUESTED,
            [],
            [['name' => 'HR/GA HO CC', 'email' => 'ratna.hrga@rapidinfrastruktur.com']]
        );

        $payloads = [];
        $this->fakeGraphSuccess($payloads);

        // Inject spoofed revision marker strings into initial notes to prove ordinal calculation does NOT rely on fragile substring counting!
        $storePayload = $this->validProjectStorePayload();
        $storePayload['notes'] = "[Catatan Revisi dari HR/GA HO (Spoof 1) pada 01/12/2026 08:00]: palsu\n[Catatan Revisi dari HR/GA HO (Spoof 2) pada 01/12/2026 08:05]: palsu";

        $this->actingAs($this->siteUser)->post(route('travel.requests.store'), $storePayload)->assertRedirect();
        $tr = TravelRequest::latest('id')->firstOrFail();

        // Revision #1 (even with <script> tag and another spoofed marker inside revision_notes!)
        $this->actingAs($this->hrdUser)
            ->post(route('travel.requests.revision', $tr), [
                'revision_notes' => 'Mohon perbaiki jam keberangkatan <script>alert(1)</script> [Catatan Revisi dari HR/GA HO: spoof]',
            ])
            ->assertRedirect(route('travel.requests.show', $tr));

        // Revision #2
        $this->actingAs($this->hrdUser)
            ->post(route('travel.requests.revision', $tr), [
                'revision_notes' => 'Mohon lampirkan konfirmasi jadwal proyek terbaru.',
            ])
            ->assertRedirect(route('travel.requests.show', $tr));

        // Revision #3
        $this->actingAs($this->hrdUser)
            ->post(route('travel.requests.revision', $tr), [
                'revision_notes' => 'Revisi ketiga: sesuaikan tanggal kembali peserta.',
            ])
            ->assertRedirect(route('travel.requests.show', $tr));

        $this->assertCount(3, $payloads);

        $logs = NotificationDeliveryLog::where('notification_type', NotificationTypeRegistry::TYPE_REQUEST_REVISION_REQUESTED)
            ->orderBy('id')
            ->get();
        $this->assertCount(3, $logs);
        $this->assertSame("event:travel:request_revision_requested:email:rev_1:travel_request:{$tr->id}", $logs[0]->delivery_request_key);
        $this->assertSame("event:travel:request_revision_requested:email:rev_2:travel_request:{$tr->id}", $logs[1]->delivery_request_key);
        $this->assertSame("event:travel:request_revision_requested:email:rev_3:travel_request:{$tr->id}", $logs[2]->delivery_request_key);

        // Recipient verification: Dynamic TO = Creator, Dynamic CC = NONE (traveler dimas.saputra MUST NOT be CC'd), Configured CC = ratna.hrga
        $this->assertSame(['hendra.site@rapidinfrastruktur.com'], $this->extractGraphEmails($payloads[0], 'toRecipients'));
        $this->assertSame(['ratna.hrga@rapidinfrastruktur.com'], $this->extractGraphEmails($payloads[0], 'ccRecipients'));

        // HTML escaping verification on revision_notes
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $payloads[0]['body']['content']);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $payloads[0]['body']['content']);
        $this->assertStringContainsString('Revisi ke-1', $payloads[0]['body']['content']);
        $this->assertStringContainsString('Revisi ke-3', $payloads[2]['body']['content']);

        // Replaying explicit ordinal 2 is suppressed by idempotency guard
        $this->travelNotificationService->notifyRevisionRequested($tr->fresh(), 'Replay duplikat', $this->hrdUser->id, 2);
        $this->assertCount(3, $payloads);
    }

    public function test_cancel_triggers_strictly_after_commit_and_never_fires_when_blocked_by_verified_ticket(): void
    {
        $this->activateTravelNotification(
            NotificationTypeRegistry::TYPE_REQUEST_CANCELLED,
            [['name' => 'Ratna HR/GA HO', 'email' => 'ratna.hrga@rapidinfrastruktur.com']],
            [['name' => 'GA Desk CC', 'email' => 'ga.desk@rapidinfrastruktur.com']]
        );

        $payloads = [];
        $this->fakeGraphSuccess($payloads);

        // Create merged SPD Travel Request with 2 internal travelers (employeeA & employeeB)
        $spd1 = Spd::create([
            'spd_number' => 'SPD/2026/12/6210',
            'document_year' => 2026,
            'document_sequence' => 6210,
            'employee_id' => $this->employeeA->id,
            'project_id' => $this->project->id,
            'manager_id' => $this->hrdEmployee->id,
            'approval_document_id' => $this->hrdEmployee->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta',
            'destination' => 'Balikpapan',
            'date_departure' => '2026-12-18',
            'date_return' => '2026-12-20',
            'total_days' => 3,
            'transportation' => 'plane',
            'ticket_booking_plan' => 'pp',
            'purpose' => 'Rapat koordinasi',
            'status' => 'approved',
            'created_by' => $this->siteUser->id,
        ]);
        $spd2 = Spd::create([
            'spd_number' => 'SPD/2026/12/6211',
            'document_year' => 2026,
            'document_sequence' => 6211,
            'employee_id' => $this->employeeB->id,
            'project_id' => $this->project->id,
            'manager_id' => $this->hrdEmployee->id,
            'approval_document_id' => $this->hrdEmployee->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta',
            'destination' => 'Balikpapan',
            'date_departure' => '2026-12-18',
            'date_return' => '2026-12-20',
            'total_days' => 3,
            'transportation' => 'plane',
            'ticket_booking_plan' => 'pp',
            'purpose' => 'Rapat koordinasi',
            'status' => 'approved',
            'created_by' => $this->siteUser->id,
        ]);

        $mergedTr = $this->travelRequestService->mergeApprovedSpds([$spd1->id, $spd2->id], $this->hrdUser->id);

        // 1. Attach verified TravelBooking so cancellation throws DomainException inside DB::transaction()
        $booking = TravelBooking::create([
            'booking_number' => 'BKG-202612-0001-FLT',
            'travel_request_id' => $mergedTr->id,
            'vendor_id' => $this->vendor->id,
            'service_category' => TravelBooking::CATEGORY_FLIGHT,
            'total_actual_amount' => 4500000,
            'status' => 'verified',
            'confirmed_at' => now(),
            'confirmed_by' => $this->hrdUser->id,
        ]);

        $this->actingAs($this->hrdUser)
            ->post(route('travel.requests.cancel', $mergedTr), [
                'cancellation_reason' => 'Percobaan batal saat sudah ada tiket terverifikasi.',
            ])
            ->assertRedirect(route('travel.requests.show', $mergedTr))
            ->assertSessionHas('error');

        $this->assertNotSame('cancelled', $mergedTr->fresh()->status);
        $this->assertCount(0, $payloads);
        $this->assertDatabaseMissing('notification_delivery_logs', [
            'notification_type' => NotificationTypeRegistry::TYPE_REQUEST_CANCELLED,
        ]);

        // 2. Downgrade booking status to 'confirmed' (unverified) & cancel cleanly -> commits and dispatches 1 cancellation email!
        $booking->update(['status' => 'confirmed']);

        $this->actingAs($this->hrdUser)
            ->post(route('travel.requests.cancel', $mergedTr), [
                'cancellation_reason' => 'Jadwal kunjungan ditunda ke bulan depan.',
            ])
            ->assertRedirect(route('travel.requests.show', $mergedTr))
            ->assertSessionHas('success');

        $this->assertSame('cancelled', $mergedTr->fresh()->status);
        $this->assertCount(1, $payloads);

        // TO = Creator (hendra.site) + Configured HR/GA HO TO (ratna.hrga)
        $this->assertSame([
            'hendra.site@rapidinfrastruktur.com',
            'ratna.hrga@rapidinfrastruktur.com',
        ], $this->extractGraphEmails($payloads[0], 'toRecipients'));

        // CC = Both merged SPD travelers (dimas.saputra & lestari.putri) + Configured CC (ga.desk)
        $this->assertSame([
            'dimas.saputra@rapidinfrastruktur.com',
            'lestari.putri@rapidinfrastruktur.com',
            'ga.desk@rapidinfrastruktur.com',
        ], $this->extractGraphEmails($payloads[0], 'ccRecipients'));
        $this->assertStringContainsString('Jadwal kunjungan ditunda ke bulan depan.', $payloads[0]['body']['content']);
    }

    public function test_outer_transaction_rollback_discards_after_commit_callbacks_with_zero_emails_and_zero_logs(): void
    {
        $this->activateTravelNotification(
            NotificationTypeRegistry::TYPE_PROJECT_REQUEST_SUBMITTED,
            [['name' => 'Ratna HR/GA HO', 'email' => 'ratna.hrga@rapidinfrastruktur.com']]
        );

        $payloads = [];
        $this->fakeGraphSuccess($payloads);

        try {
            DB::transaction(function (): void {
                $tr = $this->travelRequestService->createProjectTravelRequest(
                    $this->validProjectStorePayload(),
                    $this->siteUser->id
                );
                $this->travelNotificationService->notifyProjectRequestSubmitted($tr, $this->siteUser->id);

                throw new \RuntimeException('Simulated outer transaction rollback before commit');
            });
        } catch (\RuntimeException) {
            // Expected rollback
        }

        $this->assertCount(0, $payloads);
        $this->assertDatabaseCount('notification_delivery_logs', 0);
    }

    public function test_vendor_accounts_are_strictly_rejected_as_internal_notification_recipients(): void
    {
        $vendorLinkedEmp = Employee::create([
            'nik' => 'VND-EMP-99',
            'full_name' => 'Akun Vendor Terhubung',
            'email' => 'leak-attempt@borneoaero.co.id',
            'religion' => 'Islam',
            'gender' => 'male',
            'division_id' => $this->hrdEmployee->division_id,
            'position_id' => $this->hrdEmployee->position_id,
            'employee_status' => 'contract',
        ]);

        $vendorUser = User::create([
            'user_type' => 'vendor',
            'vendor_id' => $this->vendor->id,
            'employee_id' => $vendorLinkedEmp->id,
            'username' => 'vendor.portal.p62',
            'email' => 'vendor-portal@borneoaero.co.id',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);

        $tr = TravelRequest::create([
            'request_number' => 'TR-202612-9999',
            'source_type' => 'project',
            'project_id' => $this->project->id,
            'travel_category' => 'domestic',
            'status' => 'approved',
            'request_date' => '2026-12-01',
            'departure_date' => '2026-12-10',
            'origin' => 'Jakarta',
            'destination' => 'Balikpapan',
            'need_flight' => true,
            'created_by' => $vendorUser->id,
        ]);

        TravelRequestPassenger::create([
            'travel_request_id' => $tr->id,
            'employee_id' => $vendorLinkedEmp->id,
            'passenger_name' => $vendorLinkedEmp->full_name,
            'id_card_type' => 'ktp',
        ]);

        $this->assertSame([], $this->travelNotificationService->resolveCreatorRecipient($tr));
        $this->assertSame([], $this->travelNotificationService->resolveTravelerRecipients($tr));
    }

    public function test_delivery_log_lifecycle_queued_vs_accepted_vs_failed_and_non_blocking_business_guarantees(): void
    {
        $realQueueManager = Queue::getFacadeRoot();

        // 1. Default inactive setting (is_active = false): business succeeds, zero jobs pushed, log = cancelled_setting_inactive
        Queue::fake();
        $this->actingAs($this->siteUser)
            ->post(route('travel.requests.store'), $this->validProjectStorePayload())
            ->assertRedirect();

        Queue::assertNotPushed(SendInternalNotificationEmailJob::class);
        $inactiveLog = NotificationDeliveryLog::where('notification_type', NotificationTypeRegistry::TYPE_PROJECT_REQUEST_SUBMITTED)->first();
        $this->assertNotNull($inactiveLog);
        $this->assertSame(NotificationDeliveryLog::STATUS_FAILED, $inactiveLog->status);
        $this->assertSame('cancelled_setting_inactive', $inactiveLog->graph_status);
        $this->assertNull($inactiveLog->sent_at);

        // 2. Active setting WITHOUT any TO recipient (e.g. spd_synced_to_travel activated before adding HR/GA HO TO):
        // Business sync succeeds, zero jobs pushed, log = cancelled_no_active_to_recipients
        $this->activateTravelNotification(NotificationTypeRegistry::TYPE_SPD_SYNCED_TO_TRAVEL, [], [
            ['name' => 'CC Only', 'email' => 'cc.only@rapidinfrastruktur.com'],
        ]);

        $spd = Spd::create([
            'spd_number' => 'SPD/2026/12/6250',
            'document_year' => 2026,
            'document_sequence' => 6250,
            'employee_id' => $this->employeeA->id,
            'project_id' => $this->project->id,
            'manager_id' => $this->hrdEmployee->id,
            'approval_document_id' => $this->hrdEmployee->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta',
            'destination' => 'Balikpapan',
            'date_departure' => '2026-12-20',
            'date_return' => '2026-12-22',
            'total_days' => 3,
            'transportation' => 'plane',
            'ticket_booking_plan' => 'pp',
            'purpose' => 'Kunjungan teknis',
            'status' => 'submitted',
            'created_by' => $this->siteUser->id,
        ]);
        $trFromSpd = $this->travelRequestService->syncFromApprovedSpd(tap($spd)->update(['status' => 'approved']));
        $this->assertNotNull($trFromSpd);

        $noToLog = NotificationDeliveryLog::where('notification_type', NotificationTypeRegistry::TYPE_SPD_SYNCED_TO_TRAVEL)->first();
        $this->assertNotNull($noToLog);
        $this->assertSame(NotificationDeliveryLog::STATUS_FAILED, $noToLog->status);
        $this->assertSame('cancelled_no_active_to_recipients', $noToLog->graph_status);
        Queue::assertNotPushed(SendInternalNotificationEmailJob::class);

        // 3. Queued vs Accepted by Graph distinction:
        // While held in Queue::fake(), status MUST be 'queued' (NOT 'accepted_by_graph'!) with sent_at === null
        $this->activateTravelNotification(NotificationTypeRegistry::TYPE_REQUEST_APPROVED);
        $tr = TravelRequest::where('source_type', 'project')->latest('id')->firstOrFail();

        $this->actingAs($this->hrdUser)
            ->post(route('travel.requests.approve', $tr))
            ->assertRedirect(route('travel.requests.show', $tr));

        $queuedLog = NotificationDeliveryLog::where('notification_type', NotificationTypeRegistry::TYPE_REQUEST_APPROVED)->firstOrFail();
        $this->assertSame(NotificationDeliveryLog::STATUS_QUEUED, $queuedLog->status);
        $this->assertNull($queuedLog->sent_at);
        Queue::assertPushed(
            SendInternalNotificationEmailJob::class,
            fn ($job) => $job->deliveryLogId === $queuedLog->id && $job->afterCommit === true
        );

        // Now execute the job against a Graph HTTP 202 fake -> transitions to 'accepted_by_graph'
        $payloads = [];
        $this->fakeGraphSuccess($payloads);
        (new SendInternalNotificationEmailJob($queuedLog->id))->handle($this->dispatcher);

        $queuedLog->refresh();
        $this->assertSame(NotificationDeliveryLog::STATUS_ACCEPTED_BY_GRAPH, $queuedLog->status);
        $this->assertNotNull($queuedLog->sent_at);

        // 4. Graph HTTP 500 failure during send does NOT abort or roll back business cancellation
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::preventStrayRequests();
        Http::fake(function (HttpClientRequest $req) {
            if (str_contains($req->url(), 'login.microsoftonline.com')) {
                return Http::response(['access_token' => 'tok-500'], 200);
            }

            return Http::response(['error' => ['message' => 'Graph Mailbox Unavailable']], 500);
        });

        $this->activateTravelNotification(
            NotificationTypeRegistry::TYPE_REQUEST_CANCELLED,
            [['name' => 'Ratna HR/GA HO', 'email' => 'ratna.hrga@rapidinfrastruktur.com']]
        );

        // Restore real sync queue so SendInternalNotificationEmailJob runs inline and encounters HTTP 500
        Queue::swap($realQueueManager);

        $this->actingAs($this->hrdUser)
            ->post(route('travel.requests.cancel', $tr), [
                'cancellation_reason' => 'Dibatalkan saat simulasi gangguan Graph.',
            ])
            ->assertRedirect(route('travel.requests.show', $tr))
            ->assertSessionHas('success');

        $this->assertSame('cancelled', $tr->fresh()->status);
        $failedGraphLog = NotificationDeliveryLog::where('notification_type', NotificationTypeRegistry::TYPE_REQUEST_CANCELLED)->firstOrFail();
        $this->assertSame(NotificationDeliveryLog::STATUS_FAILED, $failedGraphLog->status);
        $this->assertSame('graph_send_failed', $failedGraphLog->graph_status);

        // 5. Simulated Queue Dispatch Exception -> caught cleanly, marks log 'queue_dispatch_failed', never fails business action!
        $this->activateTravelNotification(NotificationTypeRegistry::TYPE_REQUEST_REVISION_REQUESTED);
        $tr2 = $this->travelRequestService->createProjectTravelRequest(
            $this->validProjectStorePayload(),
            $this->siteUser->id
        );

        $brokenSyncDriver = new class extends \Illuminate\Queue\SyncQueue {
            public function push($job, $data = '', $queue = null)
            {
                throw new \RuntimeException('Redis queue broker connection refused');
            }
        };
        $brokenSyncDriver->setContainer($this->app);
        $brokenQueueManager = new class($this->app, $brokenSyncDriver) extends \Illuminate\Queue\QueueManager {
            public function __construct($app, protected $driver)
            {
                parent::__construct($app);
            }

            public function connection($name = null)
            {
                return $this->driver;
            }
        };
        Queue::swap($brokenQueueManager);

        $this->actingAs($this->hrdUser)
            ->post(route('travel.requests.revision', $tr2), [
                'revision_notes' => 'Catatan revisi saat koneksi antrean terputus.',
            ])
            ->assertRedirect(route('travel.requests.show', $tr2))
            ->assertSessionHas('info');

        $this->assertStringContainsString('Catatan revisi saat koneksi antrean terputus.', (string) $tr2->fresh()->notes);
        $queueFailedLog = NotificationDeliveryLog::where('notification_type', NotificationTypeRegistry::TYPE_REQUEST_REVISION_REQUESTED)
            ->where('delivery_request_key', 'like', "%:travel_request:{$tr2->id}")
            ->firstOrFail();
        $this->assertSame(NotificationDeliveryLog::STATUS_FAILED, $queueFailedLog->status);
        $this->assertSame('queue_dispatch_failed', $queueFailedLog->graph_status);
        $this->assertStringContainsString('Redis queue broker connection refused', (string) $queueFailedLog->error_message);
    }

    public function test_existing_spd_and_spd_report_notifications_remain_100_percent_intact_with_pdf_evidence_and_7_day_signed_url(): void
    {
        Storage::fake('public');
        Carbon::setTestNow(Carbon::parse('2026-12-01 10:00:00', 'Asia/Jakarta'));

        $spd = Spd::create([
            'spd_number' => 'SPD/2026/12/6299',
            'document_year' => 2026,
            'document_sequence' => 6299,
            'employee_id' => $this->employeeA->id,
            'project_id' => $this->project->id,
            'manager_id' => $this->hrdEmployee->id,
            'approval_document_id' => $this->hrdEmployee->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta',
            'destination' => 'Balikpapan',
            'date_departure' => '2026-12-05',
            'date_return' => '2026-12-08',
            'total_days' => 4,
            'transportation' => 'plane',
            'ticket_booking_plan' => 'pp',
            'purpose' => 'Supervisi lapangan',
            'status' => 'submitted',
            'created_by' => $this->siteUser->id,
        ]);

        // 1. SpdApprovalResultNotification ('request') -> 7-day signed URL + DomPDF attachment
        $spdReqNotif = new SpdApprovalResultNotification($spd, 'approved', 'manager', 'request');
        $spdMailMsg = $spdReqNotif->toMail($this->hrdUser);

        $this->assertSame('SPD SPD/2026/12/6299 - Approval Required (Manager)', $spdMailMsg->subject);
        $this->assertNotEmpty($spdMailMsg->rawAttachments);
        $this->assertStringStartsWith('%PDF-', $spdMailMsg->rawAttachments[0]['data']);
        $approvalUrl = (string) ($spdMailMsg->viewData['approvalUrl'] ?? '');
        $this->assertStringContainsString('signature=', $approvalUrl);
        $expectedExpTimestamp = Carbon::now()->addDays(7)->timestamp;
        $this->assertStringContainsString('expires=' . $expectedExpTimestamp, $approvalUrl);

        // 2. SpdReportNotification ('request') -> DomPDF attachment + expense_evidence attachment + 7-day signed URL
        Storage::disk('public')->put('spd-evidence/receipt-6299.pdf', '%PDF-1.4 fake receipt evidence');

        $report = SpdReport::create([
            'spd_id' => $spd->id,
            'employee_id' => $this->employeeA->id,
            'date_departure' => '2026-12-05',
            'date_return' => '2026-12-08',
            'total_days' => 4,
            'meals_per_day' => 150000,
            'allowance_per_day' => 200000,
            'local_transport' => 250000,
            'contingencies' => 0,
            'balance_received' => 1400000,
            'expense_balance' => 250000,
            'expense_report_total' => 1650000,
            'status_report' => 'submitted',
            'expense_evidence' => 'spd-evidence/receipt-6299.pdf',
            'submitted_at' => now(),
        ]);

        $reportNotif = new SpdReportNotification($report, 'request');
        $reportMailMsg = $reportNotif->toMail($this->hrdUser);

        $this->assertStringContainsString('SPD/2026/12/6299', $reportMailMsg->subject);
        $this->assertCount(2, $reportMailMsg->rawAttachments);
        $this->assertStringStartsWith('%PDF-', $reportMailMsg->rawAttachments[0]['data']);
        $this->assertSame('receipt-6299.pdf', $reportMailMsg->rawAttachments[1]['name']);
        $this->assertSame('%PDF-1.4 fake receipt evidence', $reportMailMsg->rawAttachments[1]['data']);
        $reportApprovalUrl = (string) ($reportMailMsg->viewData['approvalUrl'] ?? '');
        $this->assertStringContainsString('signature=', $reportApprovalUrl);
        $this->assertStringContainsString('expires=' . $expectedExpTimestamp, $reportApprovalUrl);
    }
}
