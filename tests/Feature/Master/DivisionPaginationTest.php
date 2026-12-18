<?php

namespace Tests\Feature\Master;

use App\Models\Division;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DivisionPaginationTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $this->adminUser = User::create([
            'username' => 'sysadmin.div',
            'email' => 'sysadmin.div@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->adminUser->assignRole('System Administrator');
    }

    public function test_divisions_index_supports_dynamic_per_page_and_clamping(): void
    {
        for ($i = 1; $i <= 65; $i++) {
            Division::create([
                'code' => sprintf('DIV-%03d', $i),
                'name' => sprintf('Division Unit %02d', $i),
                'description' => sprintf('Description for division %02d', $i),
                'is_active' => $i % 2 === 1,
            ]);
        }

        // Default = 10 -> 7 pages -> [1][2][3][4][5] ... [7]
        $this->actingAs($this->adminUser)
            ->get(route('divisions.index'))
            ->assertOk()
            ->assertViewHas('perPage', 10)
            ->assertSee('Showing')
            ->assertSee('1–10')
            ->assertSee('65')
            ->assertSee('ed-page-ellipsis')
            ->assertSee('>5<', false)
            ->assertSee('>7<', false)
            ->assertDontSee('>6<', false);

        // per_page = 25
        $this->actingAs($this->adminUser)
            ->get(route('divisions.index', ['per_page' => 25]))
            ->assertOk()
            ->assertViewHas('perPage', 25)
            ->assertSee('1–25');

        // per_page = 50
        $this->actingAs($this->adminUser)
            ->get(route('divisions.index', ['per_page' => 50]))
            ->assertOk()
            ->assertViewHas('perPage', 50)
            ->assertSee('1–50');

        // per_page = 100
        $this->actingAs($this->adminUser)
            ->get(route('divisions.index', ['per_page' => 100]))
            ->assertOk()
            ->assertViewHas('perPage', 100)
            ->assertSee('1–65');

        // Invalid per_page falls back to 10
        $this->actingAs($this->adminUser)
            ->get(route('divisions.index', ['per_page' => 999]))
            ->assertOk()
            ->assertViewHas('perPage', 10)
            ->assertSee('1–10');

        // Out-of-range page clamps to last page
        $this->actingAs($this->adminUser)
            ->get(route('divisions.index', ['per_page' => 25, 'page' => 99]))
            ->assertOk()
            ->assertSee('51–65');
    }

    public function test_divisions_create_show_edit_and_validation_preserve_old_input(): void
    {
        $division = Division::create([
            'code' => 'ENG-OPS',
            'name' => 'Engineering & Operations',
            'description' => 'Handles structural and civil engineering.',
            'is_active' => true,
        ]);

        $this->actingAs($this->adminUser)
            ->get(route('divisions.create'))
            ->assertOk()
            ->assertSee('Add Division')
            ->assertSee('Back to Divisions')
            ->assertSee('Save Division');

        $this->actingAs($this->adminUser)
            ->get(route('divisions.show', $division))
            ->assertOk()
            ->assertSee('Division Detail')
            ->assertSee('ENG-OPS')
            ->assertSee('Engineering &amp; Operations', false);

        $this->actingAs($this->adminUser)
            ->get(route('divisions.edit', $division))
            ->assertOk()
            ->assertSee('Edit Division')
            ->assertSee('ENG-OPS')
            ->assertSee('Update Division');

        // Validation failure preserves old input
        $this->actingAs($this->adminUser)
            ->from(route('divisions.create'))
            ->post(route('divisions.store'), [
                'code' => '',
                'name' => '',
                'description' => 'Preserved division description',
                'is_active' => '1',
            ])
            ->assertRedirect(route('divisions.create'))
            ->assertSessionHasErrors(['code', 'name']);

        $this->actingAs($this->adminUser)
            ->get(route('divisions.create'))
            ->assertOk()
            ->assertSee('Preserved division description');
    }
}
