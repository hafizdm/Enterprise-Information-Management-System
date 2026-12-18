<?php

namespace Tests\Feature\Notification;

use App\Models\Division;
use App\Models\Employee;
use App\Models\Notification\NotificationRecipient;
use App\Models\Notification\NotificationSetting;
use App\Models\Position;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TravelNotificationSettingWebTest extends TestCase
{
    use RefreshDatabase;

    protected User $financeUser;
    protected User $adminUser;
    protected User $gaHoUser;
    protected User $bodOnlyUser;
    protected User $hrdUser;
    protected User $employeeUser;
    protected Employee $internalEmployee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $division = Division::create(['name' => 'Finance & GA', 'code' => 'FGA', 'is_active' => true]);
        $position = Position::create(['name' => 'Officer', 'code' => 'FGA-01', 'division_id' => $division->id, 'is_active' => true]);

        $this->internalEmployee = Employee::create([
            'nik' => 'FIN-EMP-101',
            'full_name' => 'Rina Finance Internal',
            'email' => 'rina.finance@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'Female',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'employee_status' => 'Permanent',
        ]);

        $this->financeUser = User::create([
            'employee_id' => $this->internalEmployee->id,
            'username' => 'finance.notif',
            'email' => null,
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->financeUser->assignRole('Finance');

        $this->adminUser = User::create([
            'username' => 'sysadmin.notif',
            'email' => 'sysadmin@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->adminUser->assignRole('System Administrator');

        $this->gaHoUser = User::create([
            'username' => 'gaho.notif',
            'email' => 'gaho@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->gaHoUser->assignRole('GA HO');

        $this->bodOnlyUser = User::create([
            'username' => 'bod.notif',
            'email' => 'bod@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->bodOnlyUser->assignRole('Board of Director');

        $this->hrdUser = User::create([
            'username' => 'hrd.notif',
            'email' => 'hrd@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->hrdUser->assignRole('HRD');

        $this->employeeUser = User::create([
            'username' => 'emp.notif',
            'email' => 'emp@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->employeeUser->assignRole('Employee');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_only_system_administrator_can_view_menu_and_access_page(): void
    {
        $legacyUrl = route('notification-settings.travel.recipients.index');
        $centralIndexUrl = route('admin.notification-settings.index');

        // 1. Finance CANNOT access Notification Settings (legacy or centralized), and does NOT see Notification Settings in sidebar
        $finDash = $this->actingAs($this->financeUser)->get(route('dashboard'));
        $finDash->assertStatus(200);
        $finDash->assertDontSee($centralIndexUrl, false);

        $this->actingAs($this->financeUser)->get($legacyUrl)->assertStatus(403);
        $this->actingAs($this->financeUser)->get($centralIndexUrl)->assertStatus(403);

        // 2. System Administrator sees System Administration -> Notification Settings, and legacy URL redirects to centralized UI
        $adminLegacyResp = $this->actingAs($this->adminUser)->get($legacyUrl);
        $adminLegacyResp->assertStatus(302);

        $adminCentralResp = $this->actingAs($this->adminUser)->get($centralIndexUrl);
        $adminCentralResp->assertStatus(200);
        $adminCentralResp->assertSee('Notification Settings');
        $adminCentralResp->assertSee('System Activity Log');
        $adminCentralResp->assertDontSee('id="travelManagementSection"', false);
    }

    public function test_ga_ho_bod_only_other_roles_and_guests_are_denied_sidebar_and_direct_url_access(): void
    {
        $indexUrl = route('notification-settings.travel.recipients.index');
        $centralIndexUrl = route('admin.notification-settings.index');
        $storeUrl = route('notification-settings.travel.recipients.store');
        $scheduleUrl = route('notification-settings.travel.schedule.update');
        $toggleSchedUrl = route('notification-settings.travel.schedule.toggle');

        // Guest redirects to login
        $this->get($indexUrl)->assertRedirect(route('login'));
        $this->get($centralIndexUrl)->assertRedirect(route('login'));

        // Finance, GA HO, BOD-only, HRD, and regular Employee cannot see sidebar section or open URLs directly
        foreach ([$this->financeUser, $this->gaHoUser, $this->bodOnlyUser, $this->hrdUser, $this->employeeUser] as $unauthorizedUser) {
            $dash = $this->actingAs($unauthorizedUser)->get(route('dashboard'));
            $dash->assertStatus(200);
            $dash->assertDontSee($centralIndexUrl, false);

            $this->actingAs($unauthorizedUser)->get($indexUrl)->assertStatus(403);
            $this->actingAs($unauthorizedUser)->get($centralIndexUrl)->assertStatus(403);
            $this->actingAs($unauthorizedUser)->post($storeUrl, [
                'recipient_type' => 'to',
                'name' => 'Blocked',
                'email' => 'blocked@example.com',
            ])->assertStatus(403);
            $this->actingAs($unauthorizedUser)->put($scheduleUrl, [
                'frequency_type' => 'weekly',
                'day_of_week' => 1,
                'time_of_day' => '08:00',
            ])->assertStatus(403);
            $this->actingAs($unauthorizedUser)->patch($toggleSchedUrl)->assertStatus(403);
        }

        // System Administrator with view-only (without manage) can GET centralized UI (200) without manage buttons, gets 403 on write
        $adminRole = \Spatie\Permission\Models\Role::findByName('System Administrator', 'web');
        $adminRole->revokePermissionTo('notification-setting.manage');
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        $viewResp = $this->actingAs($this->adminUser)->get($centralIndexUrl);
        $viewResp->assertStatus(200);

        $this->actingAs($this->adminUser)->post($storeUrl, [
            'recipient_type' => 'to',
            'name' => 'No Manage Perm',
            'email' => 'nomanage@example.com',
        ])->assertStatus(403);

        $adminRole->givePermissionTo('notification-setting.manage');
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_recipient_crud_to_cc_internal_external_shared_mailbox_and_audit_trail(): void
    {
        $indexUrl = route('notification-settings.travel.recipients.index');
        $storeUrl = route('notification-settings.travel.recipients.store');

        // 1. Add Internal TO linked to employee (System Administrator actor)
        $this->actingAs($this->adminUser)->post($storeUrl, [
            'recipient_type' => 'to',
            'employee_id' => $this->internalEmployee->id,
            'name' => 'Rina Finance Internal',
            'email' => 'rina.finance@rapidinfrastruktur.com',
            'notes' => 'PIC Finance Utama',
            'is_active' => '1',
        ])->assertRedirect($indexUrl)->assertSessionHas('success');

        // 2. Add Shared Mailbox TO (System Administrator actor)
        $this->actingAs($this->adminUser)->post($storeUrl, [
            'recipient_type' => 'to',
            'name' => 'Shared Mailbox Finance HO',
            'email' => 'FINANCE-HO@rapidinfrastruktur.com',
        ])->assertRedirect($indexUrl);

        // 3. Add External CC recipient
        $this->actingAs($this->adminUser)->post($storeUrl, [
            'recipient_type' => 'cc',
            'name' => 'GA HO Oversight External',
            'email' => 'ga.oversight@external-partner.co.id',
        ])->assertRedirect($indexUrl);

        $recipients = NotificationRecipient::orderBy('id')->get();
        $this->assertCount(3, $recipients);

        $first = $recipients[0];
        $second = $recipients[1];
        $third = $recipients[2];

        $this->assertSame('to', $first->recipient_type);
        $this->assertSame($this->adminUser->id, $first->created_by);
        $this->assertSame('finance-ho@rapidinfrastruktur.com', $second->email);
        $this->assertSame($this->adminUser->id, $second->created_by);
        $this->assertSame('cc', $third->recipient_type);

        // 4. Edit recipient (change name, email, and type from TO -> CC, updated by Admin)
        $this->actingAs($this->adminUser)
            ->put(route('notification-settings.travel.recipients.update', $second), [
                'recipient_type' => 'cc',
                'name' => 'GA & Finance Archive Mailbox',
                'email' => 'archive.travel@rapidinfrastruktur.com',
                'notes' => 'Diubah menjadi CC arsip',
                'is_active' => '1',
            ])
            ->assertRedirect($indexUrl)
            ->assertSessionHas('success');

        $second->refresh();
        $this->assertSame('cc', $second->recipient_type);
        $this->assertSame('GA & Finance Archive Mailbox', $second->name);
        $this->assertSame('archive.travel@rapidinfrastruktur.com', $second->email);
        $this->assertSame($this->adminUser->id, $second->created_by);
        $this->assertSame($this->adminUser->id, $second->updated_by);

        // Edit first by Admin -> created_by remains financeUser, updated_by becomes adminUser
        $this->actingAs($this->adminUser)
            ->put(route('notification-settings.travel.recipients.update', $first), [
                'recipient_type' => 'to',
                'name' => 'Rina Finance Lead',
                'email' => 'rina.finance@rapidinfrastruktur.com',
                'is_active' => '1',
            ])
            ->assertRedirect($indexUrl);

        $first->refresh();
        $this->assertSame($this->adminUser->id, $first->created_by);
        $this->assertSame($this->adminUser->id, $first->updated_by);

        // 5. Toggle active -> inactive on the only TO recipient -> UI displays readiness warning
        $this->actingAs($this->adminUser)
            ->patch(route('notification-settings.travel.recipients.toggle', $first))
            ->assertRedirect($indexUrl);

        $this->assertFalse($first->fresh()->is_active);

        $pageAfterDeactivate = $this->actingAs($this->adminUser)->followingRedirects()->get($indexUrl);
        $pageAfterDeactivate->assertStatus(200);
        $pageAfterDeactivate->assertSee('Belum Siap');

        // Toggle back to active -> UI displays Siap Dikirim
        $this->actingAs($this->adminUser)
            ->patch(route('notification-settings.travel.recipients.toggle', $first))
            ->assertRedirect($indexUrl);

        $this->assertTrue($first->fresh()->is_active);
        $this->actingAs($this->adminUser)->followingRedirects()->get($indexUrl)->assertSee('Siap Dikirim');
    }

    public function test_email_validation_duplicate_prevention_and_cross_module_isolation(): void
    {
        $storeUrl = route('notification-settings.travel.recipients.store');

        // Invalid email format
        $this->actingAs($this->adminUser)
            ->from(route('notification-settings.travel.recipients.index'))
            ->post($storeUrl, [
                'recipient_type' => 'to',
                'name' => 'Invalid Format',
                'email' => 'bukan-email-valid@@',
            ])
            ->assertRedirect(route('notification-settings.travel.recipients.index'))
            ->assertSessionHasErrors(['email']);

        // Valid insert
        $this->actingAs($this->adminUser)->post($storeUrl, [
            'recipient_type' => 'to',
            'name' => 'Finance Primary',
            'email' => 'primary.finance@rapidinfrastruktur.com',
        ])->assertSessionHasNoErrors();

        // Duplicate email (case-insensitive) for same recipient_type must fail
        $this->actingAs($this->adminUser)
            ->from(route('notification-settings.travel.recipients.index'))
            ->post($storeUrl, [
                'recipient_type' => 'to',
                'name' => 'Duplicate Primary',
                'email' => 'PRIMARY.FINANCE@RapidInfrastruktur.com',
            ])
            ->assertSessionHasErrors(['email']);

        // Cross-module isolation: recipient belonging to 'hr' setting cannot be edited/toggled via travel endpoint
        $hrSetting = NotificationSetting::create([
            'module' => 'hr',
            'notification_type' => 'leave_summary',
            'channel' => 'email',
            'name' => 'HR Leave Summary',
            'is_active' => true,
        ]);
        $hrRecipient = NotificationRecipient::create([
            'notification_setting_id' => $hrSetting->id,
            'recipient_type' => 'to',
            'name' => 'HR Officer',
            'email' => 'hr.officer@rapidinfrastruktur.com',
            'is_active' => true,
        ]);

        $this->actingAs($this->adminUser)
            ->patch(route('notification-settings.travel.recipients.toggle', $hrRecipient))
            ->assertStatus(404);
    }

    public function test_weekly_biweekly_monthly_schedules_and_next_run_timezone_display(): void
    {
        // Freeze time: Thursday, 26 Nov 2026 15:00:00 Asia/Jakarta (08:00:00 UTC)
        Carbon::setTestNow(Carbon::create(2026, 11, 26, 8, 0, 0, 'UTC'));

        $indexUrl = route('notification-settings.travel.recipients.index');
        $scheduleUrl = route('notification-settings.travel.schedule.update');
        $toggleUrl = route('notification-settings.travel.schedule.toggle');

        // 1. Weekly schedule: Monday (1) at 08:30 Asia/Jakarta -> Next Run: 2026-11-30 08:30:00 WIB (NOT 01:30 UTC!)
        $this->actingAs($this->adminUser)
            ->put($scheduleUrl, [
                '_from_schedule_form' => '1',
                'frequency_type' => 'weekly',
                'day_of_week' => 1,
                'time_of_day' => '08:30',
                'timezone' => 'Asia/Jakarta',
                'is_active' => '1',
                'send_when_empty' => '0',
            ])
            ->assertRedirect($indexUrl)
            ->assertSessionHasNoErrors();

        $weeklyPage = $this->actingAs($this->adminUser)->followingRedirects()->get($indexUrl);
        $weeklyPage->assertStatus(200);
        $weeklyPage->assertSee('30/11/2026 08:30');
        $weeklyPage->assertSee('Asia/Jakarta');
        $weeklyPage->assertSee('Mingguan: Setiap Senin pukul 08:30 WIB');
        $weeklyPage->assertDontSee('30/11/2026 01:30'); // Ensure raw UTC time is NOT rendered as local time

        // 2. Biweekly schedule from HTML form (even when hidden weekly day_of_week=5 is submitted alongside anchor_date=2026-12-07 Monday)
        $this->actingAs($this->adminUser)
            ->put($scheduleUrl, [
                '_from_schedule_form' => '1',
                'frequency_type' => 'biweekly',
                'day_of_week' => 5, // Hidden weekly field in DOM must be ignored when _from_schedule_form=1
                'anchor_date' => '2026-12-07', // Monday
                'time_of_day' => '09:15',
                'timezone' => 'Asia/Jakarta',
                'is_active' => '1',
                'send_when_empty' => '1',
            ])
            ->assertRedirect($indexUrl)
            ->assertSessionHasNoErrors();

        $biweeklyPage = $this->actingAs($this->adminUser)->followingRedirects()->get($indexUrl);
        $biweeklyPage->assertSee('07/12/2026 09:15');
        $biweeklyPage->assertSee('Dua Mingguan: Setiap 14 hari (Senin) mulai 2026-12-07 pukul 09:15 WIB');

        // 3. Monthly fixed day_of_month (15th at 08:00 WIB -> Next Run: 2026-12-15 08:00:00 WIB)
        $this->actingAs($this->adminUser)
            ->put($scheduleUrl, [
                '_from_schedule_form' => '1',
                'frequency_type' => 'monthly',
                'monthly_type' => 'day_of_month',
                'day_of_month' => 15,
                'time_of_day' => '08:00',
                'timezone' => 'Asia/Jakarta',
                'is_active' => '1',
            ])
            ->assertRedirect($indexUrl)
            ->assertSessionHasNoErrors();

        $monthlyDomPage = $this->actingAs($this->adminUser)->followingRedirects()->get($indexUrl);
        $monthlyDomPage->assertSee('15/12/2026 08:00');
        $monthlyDomPage->assertSee('Bulanan: Setiap tanggal 15 pukul 08:00 WIB');

        // 4. Monthly ordinal weekday pattern: Last Friday (monthly_week_ordinal='last', monthly_day_of_week=5) at 16:00 WIB
        // On Thu 26 Nov 2026 15:00 WIB -> Last Friday of Nov 2026 is tomorrow, Fri 2026-11-27 16:00:00 WIB!
        $this->actingAs($this->adminUser)
            ->put($scheduleUrl, [
                '_from_schedule_form' => '1',
                'frequency_type' => 'monthly',
                'monthly_type' => 'day_pattern',
                'monthly_week_ordinal' => 'last',
                'monthly_day_of_week' => 5,
                'time_of_day' => '16:00',
                'timezone' => 'Asia/Jakarta',
                'is_active' => '1',
            ])
            ->assertRedirect($indexUrl)
            ->assertSessionHasNoErrors();

        $monthlyPatternPage = $this->actingAs($this->adminUser)->followingRedirects()->get($indexUrl);
        $monthlyPatternPage->assertSee('27/11/2026 16:00');
        $monthlyPatternPage->assertSee('Bulanan: Setiap Jumat Terakhir pukul 16:00 WIB');

        // 5. Disable schedule via toggle -> clears Next Run & displays Aktifkan Jadwal
        $this->actingAs($this->adminUser)
            ->patch($toggleUrl)
            ->assertRedirect($indexUrl)
            ->assertSessionHas('success');

        $disabledPage = $this->actingAs($this->adminUser)->followingRedirects()->get($indexUrl);
        $disabledPage->assertSee('Aktifkan Jadwal');
        $disabledPage->assertDontSee('27/11/2026 16:00');

        // Re-enable schedule via toggle -> recalculates Next Run
        $this->actingAs($this->adminUser)
            ->patch($toggleUrl)
            ->assertRedirect($indexUrl);

        $this->actingAs($this->adminUser)->followingRedirects()->get($indexUrl)->assertSee('27/11/2026 16:00');
    }
}
