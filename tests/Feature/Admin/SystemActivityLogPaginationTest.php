<?php

namespace Tests\Feature\Admin;

use App\Models\SystemActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SystemActivityLogPaginationTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $this->adminUser = User::create([
            'username' => 'sysadmin',
            'email' => 'sysadmin@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->adminUser->assignRole('System Administrator');
    }

    public function test_per_page_supports_10_20_50_100_and_falls_back_to_20_on_invalid(): void
    {
        for ($i = 1; $i <= 65; $i++) {
            SystemActivityLog::create([
                'user_id' => $this->adminUser->id,
                'actor_name' => 'ADMIN',
                'module' => 'Authentication',
                'feature' => 'Session',
                'action' => 'LOGIN',
                'description' => "Log entry #{$i}",
                'status' => 'success',
            ]);
        }

        // Default = 20
        $this->actingAs($this->adminUser)
            ->get(route('admin.system-activity-logs.index'))
            ->assertOk()
            ->assertViewHas('perPage', 20)
            ->assertSee('Showing 1–20 of 65 records');

        // Show 10 on page 4 -> 7 pages -> single frameless ellipsis: [1][2][3][4][5] ... [7]
        $res10 = $this->actingAs($this->adminUser)
            ->get(route('admin.system-activity-logs.index', ['per_page' => 10, 'page' => 4]))
            ->assertOk()
            ->assertViewHas('perPage', 10)
            ->assertSee('Showing 31–40 of 65 records')
            ->assertSee('sal-page-ellipsis')
            ->assertSee('>1<', false)
            ->assertSee('>2<', false)
            ->assertSee('>5<', false)
            ->assertSee('>7<', false)
            ->assertDontSee('>6<', false);

        $this->assertSame(1, substr_count($res10->getContent(), 'sal-page-ellipsis'));

        // Show 50
        $this->actingAs($this->adminUser)
            ->get(route('admin.system-activity-logs.index', ['per_page' => 50, 'tab' => 'system']))
            ->assertOk()
            ->assertViewHas('perPage', 50)
            ->assertSee('Showing 1–50 of 65 records');

        // Invalid per_page (e.g. 999) falls back to 20
        $this->actingAs($this->adminUser)
            ->get(route('admin.system-activity-logs.index', ['per_page' => 999]))
            ->assertOk()
            ->assertViewHas('perPage', 20)
            ->assertSee('Showing 1–20 of 65 records');
    }
}
