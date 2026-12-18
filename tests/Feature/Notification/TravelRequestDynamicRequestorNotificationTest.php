<?php

namespace Tests\Feature\Notification;

use App\Models\Division;
use App\Models\Employee;
use App\Models\Notification\NotificationDeliveryLog;
use App\Models\Notification\NotificationRecipient;
use App\Models\Position;
use App\Models\Project;
use App\Models\Spd;
use App\Models\Travel\TravelRequest;
use App\Models\User;
use App\Services\Notification\NotificationSettingService;
use App\Services\Notification\NotificationTypeRegistry;
use App\Services\Travel\TravelRequestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TravelRequestDynamicRequestorNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected Project $projectAmman;
    protected Project $projectBagendang;

    protected Employee $empBudi;
    protected User $userBudi;

    protected Employee $empYunita;
    protected User $userYunita;

    protected Employee $empHrdHo;
    protected User $userHrdHo;

    protected Employee $empEmptyEmail;
    protected User $userEmptyEmail;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        config([
            'services.microsoft_graph.tenant_id' => 'test-tenant-id',
            'services.microsoft_graph.client_id' => 'test-client-id',
            'services.microsoft_graph.client_secret' => 'test-client-secret',
            'services.microsoft_graph.notification_mailbox' => 'eims-notification@rapidinfrastruktur.com',
            'services.microsoft_graph.notification_sender_name' => 'EIMS Notification',
        ]);

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $division = Division::create(['name' => 'Operations', 'code' => 'OPS', 'is_active' => true]);
        $position = Position::create(['name' => 'Site HR/GA', 'code' => 'SITE-01', 'division_id' => $division->id, 'is_active' => true]);

        $this->projectAmman = Project::create([
            'name' => 'Project AMMAN',
            'location' => 'Sumbawa Barat',
            'cost_center' => 'CC-AMMAN',
        ]);

        $this->projectBagendang = Project::create([
            'name' => 'Project Bagendang',
            'location' => 'Sampit',
            'cost_center' => 'CC-BGD',
        ]);

        $this->empBudi = Employee::create([
            'nik' => 'EMP-BUDI',
            'full_name' => 'Budi',
            'email' => 'budi@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'male',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'project_id' => $this->projectAmman->id,
            'employee_status' => 'permanent',
        ]);

        $this->userBudi = User::create([
            'username' => 'budi.site',
            'email' => 'budi.user.fallback@rapidinfrastruktur.com',
            'employee_id' => $this->empBudi->id,
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->userBudi->assignRole('HR/GA Site');

        $this->empYunita = Employee::create([
            'nik' => 'EMP-YUNITA',
            'full_name' => 'Yunita',
            'email' => 'yunita@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'female',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'project_id' => $this->projectBagendang->id,
            'employee_status' => 'permanent',
        ]);

        $this->userYunita = User::create([
            'username' => 'yunita.site',
            'email' => 'yunita.user.fallback@rapidinfrastruktur.com',
            'employee_id' => $this->empYunita->id,
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->userYunita->assignRole('HR/GA Site');

        $this->empHrdHo = Employee::create([
            'nik' => 'EMP-HRDHO',
            'full_name' => 'Ratna HRD HO',
            'email' => 'ratna.hrdho@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'female',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'project_id' => $this->projectAmman->id,
            'employee_status' => 'permanent',
        ]);

        $this->userHrdHo = User::create([
            'username' => 'ratna.hrdho',
            'email' => 'ratna.hrdho@rapidinfrastruktur.com',
            'employee_id' => $this->empHrdHo->id,
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->userHrdHo->assignRole('HRD');

        $this->empEmptyEmail = Employee::create([
            'nik' => 'EMP-NOEMAIL',
            'full_name' => 'No Email Employee',
            'email' => '',
            'religion' => 'Islam',
            'gender' => 'male',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'project_id' => $this->projectAmman->id,
            'employee_status' => 'permanent',
        ]);

        $this->userEmptyEmail = User::create([
            'username' => 'noemail.site',
            'email' => 'should-not-bypass@rapidinfrastruktur.com',
            'employee_id' => $this->empEmptyEmail->id,
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->userEmptyEmail->assignRole('HR/GA Site');

        $this->adminUser = User::create([
            'username' => 'sys.admin',
            'email' => 'admin@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->adminUser->assignRole('System Administrator');
    }

    protected function activateType(string $type, array $staticTo = []): void
    {
        $registry = app(NotificationTypeRegistry::class);
        $setting = $registry->ensureSettingForType(
            NotificationSettingService::MODULE_TRAVEL,
            $type,
            NotificationSettingService::CHANNEL_EMAIL,
            $this->adminUser->id
        );
        $setting->update(['is_active' => true]);

        foreach ($staticTo as $rec) {
            NotificationRecipient::create([
                'notification_setting_id' => $setting->id,
                'recipient_type' => 'to',
                'name' => $rec['name'],
                'email' => $rec['email'],
                'is_active' => true,
            ]);
        }
    }

    protected function fakeGraphPayloads(array &$sentPayloads): void
    {
        Http::fake([
            'https://login.microsoftonline.com/*' => Http::response([
                'access_token' => 'fake-token',
                'expires_in' => 3600,
            ], 200),
            'https://graph.microsoft.com/v1.0/users/*/messages/*/send' => Http::response([], 202),
            'https://graph.microsoft.com/v1.0/users/*/messages' => function ($request) use (&$sentPayloads) {
                $sentPayloads[] = json_decode($request->body(), true);

                return Http::response([
                    'id' => 'draft-' . count($sentPayloads),
                    'internetMessageId' => '<msg-' . count($sentPayloads) . '@rapidinfrastruktur.com>',
                ], 201);
            },
        ]);
    }

    protected function makeProjectTr(User $creator, Project $project, string $number): TravelRequest
    {
        return TravelRequest::create([
            'request_number' => $number,
            'source_type' => 'project',
            'project_id' => $project->id,
            'status' => 'pending',
            'request_date' => '2026-12-03',
            'departure_date' => '2026-12-10',
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Balikpapan (BPN)',
            'need_flight' => true,
            'created_by' => $creator->id,
        ]);
    }

    public function test_decision_notifications_send_dynamically_to_requestor_employee_email_without_static_to_and_exclude_non_requestor_hrd_ho(): void
    {
        $this->activateType(NotificationTypeRegistry::TYPE_REQUEST_APPROVED);
        $this->activateType(NotificationTypeRegistry::TYPE_REQUEST_REVISION_REQUESTED);
        $this->activateType(NotificationTypeRegistry::TYPE_REQUEST_CANCELLED);

        $payloads = [];
        $this->fakeGraphPayloads($payloads);

        // 1. Budi (Project AMMAN) -> Approved
        $trBudi = $this->makeProjectTr($this->userBudi, $this->projectAmman, 'TRV-AMMAN-001');
        $this->actingAs($this->userHrdHo)->post(route('travel.requests.approve', $trBudi))->assertRedirect();

        // 2. Yunita (Project Bagendang) -> Approved
        $trYunita = $this->makeProjectTr($this->userYunita, $this->projectBagendang, 'TRV-BGD-001');
        $this->actingAs($this->userHrdHo)->post(route('travel.requests.approve', $trYunita))->assertRedirect();

        // 3. Revision Requested -> Budi
        $trBudiRev = $this->makeProjectTr($this->userBudi, $this->projectAmman, 'TRV-AMMAN-002');
        $this->actingAs($this->userHrdHo)->post(route('travel.requests.revision', $trBudiRev), [
            'revision_notes' => 'Perbaiki jadwal.',
        ])->assertRedirect();

        // 4. Cancelled -> Yunita
        $trYunitaCancel = $this->makeProjectTr($this->userYunita, $this->projectBagendang, 'TRV-BGD-002');
        $this->actingAs($this->userHrdHo)->post(route('travel.requests.cancel', $trYunitaCancel), [
            'cancellation_reason' => 'Reschedule proyek.',
        ])->assertRedirect();

        // 5. HRD HO sebagai Requestor -> tetap menerima notifikasi keputusan
        $trHrdOwn = $this->makeProjectTr($this->userHrdHo, $this->projectAmman, 'TRV-HRD-001');
        $this->actingAs($this->userHrdHo)->post(route('travel.requests.approve', $trHrdOwn))->assertRedirect();

        $this->assertCount(5, $payloads);

        $getTo = fn (int $idx) => array_map(fn ($r) => $r['emailAddress']['address'], $payloads[$idx]['toRecipients'] ?? []);

        $this->assertSame(['budi@rapidinfrastruktur.com'], $getTo(0));
        $this->assertSame(['yunita@rapidinfrastruktur.com'], $getTo(1));
        $this->assertSame(['budi@rapidinfrastruktur.com'], $getTo(2));
        $this->assertSame(['yunita@rapidinfrastruktur.com'], $getTo(3));
        $this->assertSame(['ratna.hrdho@rapidinfrastruktur.com'], $getTo(4));

        // Pastikan HRD HO yang bukan Requestor tidak masuk TO/CC pada email Budi & Yunita
        $this->assertNotContains('ratna.hrdho@rapidinfrastruktur.com', $getTo(0));
        $this->assertNotContains('ratna.hrdho@rapidinfrastruktur.com', $getTo(1));
    }

    public function test_empty_requestor_employee_email_fails_cleanly_without_fallback_to_hrd_or_finance(): void
    {
        $this->activateType(NotificationTypeRegistry::TYPE_REQUEST_APPROVED);

        $payloads = [];
        $this->fakeGraphPayloads($payloads);

        $trEmpty = $this->makeProjectTr($this->userEmptyEmail, $this->projectAmman, 'TRV-NOEMAIL-001');
        $this->actingAs($this->userHrdHo)->post(route('travel.requests.approve', $trEmpty))->assertRedirect();

        // Tidak ada email yang dikirim dan tidak fallback ke user->email / HRD HO / Finance
        $this->assertCount(0, $payloads);

        $log = NotificationDeliveryLog::where('notification_type', NotificationTypeRegistry::TYPE_REQUEST_APPROVED)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame(NotificationDeliveryLog::STATUS_FAILED, $log->status);
        $this->assertSame('cancelled_no_active_to_recipients', $log->graph_status);
        $this->assertSame([], $log->recipients_to_snapshot);
    }

    public function test_spd_synced_and_project_submitted_still_use_configured_hr_ga_ho_and_settings_ui_explains_dynamic_requestor(): void
    {
        $this->activateType(NotificationTypeRegistry::TYPE_PROJECT_REQUEST_SUBMITTED, [
            ['name' => 'Ratna HR/GA HO', 'email' => 'ratna.hrdho@rapidinfrastruktur.com'],
        ]);
        $this->activateType(NotificationTypeRegistry::TYPE_SPD_SYNCED_TO_TRAVEL, [
            ['name' => 'Ratna HR/GA HO', 'email' => 'ratna.hrdho@rapidinfrastruktur.com'],
        ]);

        $payloads = [];
        $this->fakeGraphPayloads($payloads);

        // Project Request Submitted -> ke HR/GA HO statis
        $this->actingAs($this->userBudi)->post(route('travel.requests.store'), [
            'project_id' => $this->projectAmman->id,
            'travel_category' => 'domestic',
            'request_date' => '2026-12-03',
            'passengers' => [[
                'passenger_name' => 'Budi',
                'id_card_type' => 'ktp',
                'id_card_number' => '3171010101900001',
                'gender' => 'male',
                'travel_purpose' => 'rota_on',
                'service_type' => 'flight',
                'origin' => 'Jakarta (CGK)',
                'destination' => 'Balikpapan (BPN)',
                'ticket_booking_plan' => 'one_way',
                'departure_date' => '2026-12-10',
            ]],
        ])->assertRedirect();

        // SPD Synced -> ke HR/GA HO statis
        $spd = Spd::create([
            'spd_number' => 'SPD/2026/12/6560',
            'document_year' => 2026,
            'document_sequence' => 6560,
            'employee_id' => $this->empYunita->id,
            'project_id' => $this->projectBagendang->id,
            'manager_id' => $this->empHrdHo->id,
            'approval_document_id' => $this->empHrdHo->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta',
            'destination' => 'Sampit',
            'date_departure' => '2026-12-15',
            'date_return' => '2026-12-15',
            'total_days' => 1,
            'transportation' => 'plane',
            'ticket_booking_plan' => 'one_way',
            'purpose' => 'Site visit',
            'status' => 'approved',
            'created_by' => $this->userYunita->id,
        ]);

        app(TravelRequestService::class)->syncFromApprovedSpd($spd);

        $this->assertCount(2, $payloads);
        $this->assertSame(['ratna.hrdho@rapidinfrastruktur.com'], array_map(fn ($r) => $r['emailAddress']['address'], $payloads[0]['toRecipients']));
        $this->assertSame(['ratna.hrdho@rapidinfrastruktur.com'], array_map(fn ($r) => $r['emailAddress']['address'], $payloads[1]['toRecipients']));

        // Verifikasi halaman Notification Settings menampilkan penjelasan Dynamic Requestor
        $approvedSetting = app(NotificationTypeRegistry::class)->ensureSettingForType(
            NotificationSettingService::MODULE_TRAVEL,
            NotificationTypeRegistry::TYPE_REQUEST_APPROVED,
            NotificationSettingService::CHANNEL_EMAIL,
            $this->adminUser->id
        );

        $uiResponse = $this->actingAs($this->adminUser)->get(route('admin.notification-settings.show', $approvedSetting));
        $uiResponse->assertStatus(200);
        $uiResponse->assertSee('Penerima Otomatis per Transaksi (Dynamic Requestor)', false);

        // Verifikasi ketiga tipe keputusan tidak muncul pada daftar /admin/notification-settings,
        // sementara tipe notifikasi lain tetap muncul.
        $indexResponse = $this->actingAs($this->adminUser)->get(route('admin.notification-settings.index', ['per_page' => 50]));
        $indexResponse->assertStatus(200);
        $indexResponse->assertDontSee('Travel Request Approved Notification', false);
        $indexResponse->assertDontSee('Travel Request Cancelled Notification', false);
        $indexResponse->assertDontSee('Travel Request Revision Requested Notification', false);
        $indexResponse->assertSee('Vendor Outstanding Report Email Notification', false);
        $indexResponse->assertSee('RFP Due Date Reminder', false);
        $indexResponse->assertSee('Project Travel Request Submitted Notification', false);
        $indexResponse->assertSee('SPD Synced to Travel Queue Notification', false);
    }
}
