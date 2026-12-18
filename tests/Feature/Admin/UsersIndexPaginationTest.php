<?php

namespace Tests\Feature\Admin;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UsersIndexPaginationTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $this->adminUser = User::create([
            'username' => 'sysadmin.users',
            'email' => 'sysadmin.users@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->adminUser->assignRole('System Administrator');
    }

    public function test_users_index_supports_dynamic_per_page_search_and_clamping(): void
    {
        for ($i = 1; $i <= 65; $i++) {
            $u = User::create([
                'username' => sprintf('user.test.%03d', $i),
                'email' => sprintf('user.test.%03d@rapidinfrastruktur.com', $i),
                'password' => bcrypt('password'),
                'must_change_password' => false,
                'is_active' => $i % 2 === 0,
            ]);
            $u->assignRole('Employee');
        }

        // Total = 66 users (65 created + 1 adminUser), default per_page = 10 -> 7 pages
        $this->actingAs($this->adminUser)
            ->get(route('users.index'))
            ->assertOk()
            ->assertViewHas('perPage', 10)
            ->assertSee('Showing 1–10 of 66 users')
            ->assertSee('ed-page-ellipsis')
            ->assertSee('>5<', false)
            ->assertSee('>7<', false)
            ->assertDontSee('>6<', false);

        // per_page = 25
        $this->actingAs($this->adminUser)
            ->get(route('users.index', ['per_page' => 25]))
            ->assertOk()
            ->assertViewHas('perPage', 25)
            ->assertSee('Showing 1–25 of 66 users');

        // per_page = 50
        $this->actingAs($this->adminUser)
            ->get(route('users.index', ['per_page' => 50]))
            ->assertOk()
            ->assertViewHas('perPage', 50)
            ->assertSee('Showing 1–50 of 66 users');

        // per_page = 100
        $this->actingAs($this->adminUser)
            ->get(route('users.index', ['per_page' => 100]))
            ->assertOk()
            ->assertViewHas('perPage', 100)
            ->assertSee('Showing 1–66 of 66 users');

        // Invalid per_page falls back to 10
        $this->actingAs($this->adminUser)
            ->get(route('users.index', ['per_page' => 999]))
            ->assertOk()
            ->assertViewHas('perPage', 10)
            ->assertSee('Showing 1–10 of 66 users');

        // Search + per_page preserved across pagination
        $this->actingAs($this->adminUser)
            ->get(route('users.index', ['search' => 'user.test.', 'per_page' => 25]))
            ->assertOk()
            ->assertSee('Showing 1–25 of 65 users')
            ->assertSee('per_page=25', false)
            ->assertSee('search=user.test.', false);

        // Out-of-range page clamps to lastPage instead of returning empty list
        $this->actingAs($this->adminUser)
            ->get(route('users.index', ['per_page' => 50, 'page' => 99]))
            ->assertOk()
            ->assertSee('Showing 51–66 of 66 users');
    }
}
