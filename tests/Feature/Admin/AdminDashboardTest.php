<?php

namespace Tests\Feature\Admin;

use App\Models\SystemActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected User $employeeUser;
    protected User $financeUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $this->adminUser = User::create([
            'username' => 'ADMIN',
            'email' => 'admin@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->adminUser->assignRole('System Administrator');

        $this->employeeUser = User::create([
            'username' => 'emp.user',
            'email' => 'emp.user@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->employeeUser->assignRole('Employee');

        $this->financeUser = User::create([
            'username' => 'fin.user',
            'email' => 'fin.user@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => false,
        ]);
        $this->financeUser->assignRole('Finance');

        $pendingUser = User::create([
            'username' => 'pending.user',
            'email' => 'pending.user@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => true,
            'is_active' => true,
        ]);
        $pendingUser->assignRole('Employee');
    }

    public function test_system_administrator_sees_dedicated_dashboard_with_accurate_authorization_metrics(): void
    {
        $olderLog = SystemActivityLog::create([
            'user_id' => $this->adminUser->id,
            'actor_name' => 'ADMIN',
            'actor_role' => 'System Administrator',
            'module' => 'Authentication',
            'feature' => 'Session',
            'action' => 'LOGIN',
            'description' => "User 'ADMIN' berhasil login.",
            'status' => 'SUCCESS',
            'created_at' => now()->subMinutes(10),
        ]);

        $newerLog = SystemActivityLog::create([
            'user_id' => $this->adminUser->id,
            'actor_name' => 'ADMIN',
            'actor_role' => 'System Administrator',
            'module' => 'User Management',
            'feature' => 'Users & Roles',
            'action' => 'CREATE',
            'description' => "Membuat user 'emp.user' dengan role Employee.",
            'status' => 'SUCCESS',
            'created_at' => now(),
        ]);

        $expectedUsers = User::count();
        $expectedRoles = Role::where('guard_name', 'web')->count();
        $expectedPermissions = Permission::where('guard_name', 'web')->count();

        $response = $this->actingAs($this->adminUser)->get(route('dashboard'));

        $response->assertOk()
            ->assertViewHas('adminData', function (array $data) use ($expectedUsers, $expectedRoles, $expectedPermissions, $newerLog, $olderLog) {
                $logs = $data['recent_system_logs'] ?? collect();

                return $data['summary']['total_users'] === $expectedUsers
                    && $data['summary']['active_users'] === 3
                    && $data['summary']['inactive_users'] === 1
                    && $data['summary']['must_change_password_users'] === 1
                    && $data['summary']['total_roles'] === $expectedRoles
                    && $data['summary']['total_permissions'] === $expectedPermissions
                    && $logs->count() === 2
                    && $logs->first()->id === $newerLog->id
                    && $logs->last()->id === $olderLog->id;
            })
            ->assertSee('Administrator Dashboard')
            ->assertSee('Total Users')
            ->assertSee('Total Roles')
            ->assertSee('Total Permissions')
            ->assertSee('Users by Role')
            ->assertSee('Role &amp; Permission Coverage', false)
            ->assertSee('Recent User Accounts')
            ->assertSee('Recent System Activity Log')
            ->assertSee(route('admin.system-activity-logs.index'), false)
            ->assertSeeInOrder([
                "Membuat user &#039;emp.user&#039; dengan role Employee.",
                "User &#039;ADMIN&#039; berhasil login.",
            ], false)
            ->assertDontSee('Total Employees')
            ->assertDontSee('Recent Activities')
            ->assertDontSee('Quick Actions')
            ->assertDontSee('Create New Project')
            ->assertDontSee('Add Division')
            ->assertDontSee('Add Position')
            ->assertDontSee('Create Request');

        // Dedicated /admin/dashboard route also returns 200 OK for System Administrator
        $this->actingAs($this->adminUser)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Administrator Dashboard');
    }

    public function test_non_administrator_cannot_access_administrator_dashboard(): void
    {
        // Employee on '/' does not see Administrator Dashboard
        $this->actingAs($this->employeeUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('adminData', null)
            ->assertDontSee('Administrator Dashboard');

        // Employee on '/admin/dashboard' gets 403 Forbidden
        $this->actingAs($this->employeeUser)
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        // Finance on '/admin/dashboard' gets 403 Forbidden
        $this->actingAs($this->financeUser)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }
}
