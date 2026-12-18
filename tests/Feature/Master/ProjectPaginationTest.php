<?php

namespace Tests\Feature\Master;

use App\Models\Division;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectPaginationTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected Employee $approver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $division = Division::create(['name' => 'Engineering', 'code' => 'ENG', 'is_active' => true]);
        $position = Position::create(['name' => 'Manager', 'code' => 'MGR', 'division_id' => $division->id, 'is_active' => true]);

        $this->approver = Employee::create([
            'nik' => 'EMP-PRJ-001',
            'full_name' => 'Ir. Hendra Wijaya',
            'email' => 'hendra@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'Male',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'employee_status' => 'Permanent',
            'total_annual_leave' => 12,
        ]);

        $this->adminUser = User::create([
            'username' => 'sysadmin.proj',
            'email' => 'sysadmin.proj@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->adminUser->assignRole('System Administrator');
    }

    public function test_projects_index_supports_dynamic_per_page_and_clamping(): void
    {
        for ($i = 1; $i <= 65; $i++) {
            Project::create([
                'name' => sprintf('Project Alpha %02d', $i),
                'location' => 'Jakarta',
                'cost_center' => sprintf('CC-PRJ-%03d', $i),
                'approval_employee_id' => $this->approver->id,
            ]);
        }

        // Default = 10 -> 7 pages -> [1][2][3][4][5] ... [7]
        $this->actingAs($this->adminUser)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertViewHas('perPage', 10)
            ->assertSee('Showing 1–10 of 65 projects')
            ->assertSee('ed-page-ellipsis')
            ->assertSee('>5<', false)
            ->assertSee('>7<', false)
            ->assertDontSee('>6<', false);

        // per_page = 25
        $this->actingAs($this->adminUser)
            ->get(route('projects.index', ['per_page' => 25]))
            ->assertOk()
            ->assertViewHas('perPage', 25)
            ->assertSee('Showing 1–25 of 65 projects');

        // per_page = 50
        $this->actingAs($this->adminUser)
            ->get(route('projects.index', ['per_page' => 50]))
            ->assertOk()
            ->assertViewHas('perPage', 50)
            ->assertSee('Showing 1–50 of 65 projects');

        // per_page = 100
        $this->actingAs($this->adminUser)
            ->get(route('projects.index', ['per_page' => 100]))
            ->assertOk()
            ->assertViewHas('perPage', 100)
            ->assertSee('Showing 1–65 of 65 projects');

        // Invalid per_page falls back to 10
        $this->actingAs($this->adminUser)
            ->get(route('projects.index', ['per_page' => 999]))
            ->assertOk()
            ->assertViewHas('perPage', 10)
            ->assertSee('Showing 1–10 of 65 projects');

        // Out-of-range page clamps to lastPage
        $this->actingAs($this->adminUser)
            ->get(route('projects.index', ['per_page' => 50, 'page' => 99]))
            ->assertOk()
            ->assertSee('Showing 51–65 of 65 projects');
    }

    public function test_projects_create_and_edit_pages_render_and_validate(): void
    {
        $this->actingAs($this->adminUser)
            ->get(route('projects.create'))
            ->assertOk()
            ->assertSee('Add Project')
            ->assertSee('Save Project');

        $this->actingAs($this->adminUser)
            ->post(route('projects.store'), [])
            ->assertSessionHasErrors(['name', 'location', 'cost_center', 'approval_employee_id']);

        $project = Project::create([
            'name' => 'Project Beta',
            'location' => 'Surabaya',
            'cost_center' => 'CC-SBY-01',
            'approval_employee_id' => $this->approver->id,
        ]);

        $this->actingAs($this->adminUser)
            ->get(route('projects.edit', $project))
            ->assertOk()
            ->assertSee('Edit Project')
            ->assertSee('Project Beta');
    }
}
