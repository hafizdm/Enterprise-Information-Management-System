<?php

namespace Tests\Feature\Master;

use App\Models\Division;
use App\Models\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PositionPaginationTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected Division $division;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $this->division = Division::create([
            'name' => 'Engineering & Operations',
            'code' => 'ENG-OPS',
            'is_active' => true,
        ]);

        $this->adminUser = User::create([
            'username' => 'sysadmin.pos',
            'email' => 'sysadmin.pos@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->adminUser->assignRole('System Administrator');
    }

    public function test_positions_index_supports_dynamic_per_page_and_clamping(): void
    {
        for ($i = 1; $i <= 65; $i++) {
            Position::create([
                'division_id' => $this->division->id,
                'name' => sprintf('Position Role %02d', $i),
                'description' => sprintf('Job description for role %02d', $i),
            ]);
        }

        // Default = 10 -> 7 pages -> [1][2][3][4][5] ... [7]
        $this->actingAs($this->adminUser)
            ->get(route('positions.index'))
            ->assertOk()
            ->assertViewHas('perPage', 10)
            ->assertSee('Showing 1–10 of 65 positions')
            ->assertSee('ed-page-ellipsis')
            ->assertSee('>5<', false)
            ->assertSee('>7<', false)
            ->assertDontSee('>6<', false);

        // per_page = 25
        $this->actingAs($this->adminUser)
            ->get(route('positions.index', ['per_page' => 25]))
            ->assertOk()
            ->assertViewHas('perPage', 25)
            ->assertSee('Showing 1–25 of 65 positions');

        // per_page = 50
        $this->actingAs($this->adminUser)
            ->get(route('positions.index', ['per_page' => 50]))
            ->assertOk()
            ->assertViewHas('perPage', 50)
            ->assertSee('Showing 1–50 of 65 positions');

        // per_page = 100
        $this->actingAs($this->adminUser)
            ->get(route('positions.index', ['per_page' => 100]))
            ->assertOk()
            ->assertViewHas('perPage', 100)
            ->assertSee('Showing 1–65 of 65 positions');

        // Invalid per_page falls back to 10
        $this->actingAs($this->adminUser)
            ->get(route('positions.index', ['per_page' => 999]))
            ->assertOk()
            ->assertViewHas('perPage', 10)
            ->assertSee('Showing 1–10 of 65 positions');

        // Out-of-range page clamps to last page
        $this->actingAs($this->adminUser)
            ->get(route('positions.index', ['per_page' => 25, 'page' => 99]))
            ->assertOk()
            ->assertSee('Showing 51–65 of 65 positions');
    }

    public function test_positions_create_edit_and_validation_preserve_old_input(): void
    {
        $position = Position::create([
            'division_id' => $this->division->id,
            'name' => 'Senior Structural Engineer',
            'description' => 'Handles structural engineering design.',
        ]);

        $this->actingAs($this->adminUser)
            ->get(route('positions.create'))
            ->assertOk()
            ->assertSee('Add Position')
            ->assertSee('Back to Positions')
            ->assertSee('Save Position');

        $this->actingAs($this->adminUser)
            ->get(route('positions.edit', $position))
            ->assertOk()
            ->assertSee('Edit Position')
            ->assertSee('Senior Structural Engineer')
            ->assertSee('Update Position');

        // Validation failure preserves old input
        $this->actingAs($this->adminUser)
            ->from(route('positions.create'))
            ->post(route('positions.store'), [
                'division_id' => '',
                'name' => '',
                'description' => 'Preserved description text',
            ])
            ->assertRedirect(route('positions.create'))
            ->assertSessionHasErrors(['division_id', 'name']);

        $this->actingAs($this->adminUser)
            ->get(route('positions.create'))
            ->assertOk()
            ->assertSee('Preserved description text');
    }
}
