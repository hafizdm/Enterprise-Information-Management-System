<?php

namespace Tests\Feature\Master;

use App\Models\CostLevel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CostLevelPaginationTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $this->adminUser = User::create([
            'username' => 'sysadmin.cl',
            'email' => 'sysadmin.cl@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->adminUser->assignRole('System Administrator');
    }

    public function test_cost_levels_index_supports_dynamic_per_page_and_clamping(): void
    {
        for ($i = 1; $i <= 65; $i++) {
            CostLevel::create([
                'name' => sprintf('Grade %02d', $i),
                'meals_domestic' => 150000 + ($i * 1000),
                'allowance_domestic' => 200000 + ($i * 1000),
                'meals_international' => 45 + $i,
                'allowance_international' => 60 + $i,
                'is_active' => $i % 2 === 0,
            ]);
        }

        // Default = 10 -> 7 pages -> [1][2][3][4][5] ... [7]
        $this->actingAs($this->adminUser)
            ->get(route('cost-levels.index'))
            ->assertOk()
            ->assertViewHas('perPage', 10)
            ->assertSee('Showing 1–10 of 65 cost levels')
            ->assertSee('ed-page-ellipsis')
            ->assertSee('>5<', false)
            ->assertSee('>7<', false)
            ->assertDontSee('>6<', false);

        // per_page = 25
        $this->actingAs($this->adminUser)
            ->get(route('cost-levels.index', ['per_page' => 25]))
            ->assertOk()
            ->assertViewHas('perPage', 25)
            ->assertSee('Showing 1–25 of 65 cost levels');

        // per_page = 50
        $this->actingAs($this->adminUser)
            ->get(route('cost-levels.index', ['per_page' => 50]))
            ->assertOk()
            ->assertViewHas('perPage', 50)
            ->assertSee('Showing 1–50 of 65 cost levels');

        // per_page = 100
        $this->actingAs($this->adminUser)
            ->get(route('cost-levels.index', ['per_page' => 100]))
            ->assertOk()
            ->assertViewHas('perPage', 100)
            ->assertSee('Showing 1–65 of 65 cost levels');

        // Invalid per_page falls back to 10
        $this->actingAs($this->adminUser)
            ->get(route('cost-levels.index', ['per_page' => 999]))
            ->assertOk()
            ->assertViewHas('perPage', 10)
            ->assertSee('Showing 1–10 of 65 cost levels');

        // Out-of-range page clamps to lastPage
        $this->actingAs($this->adminUser)
            ->get(route('cost-levels.index', ['per_page' => 50, 'page' => 99]))
            ->assertOk()
            ->assertSee('Showing 51–65 of 65 cost levels');
    }
}
