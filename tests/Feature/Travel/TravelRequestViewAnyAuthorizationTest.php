<?php

namespace Tests\Feature\Travel;

use App\Models\Division;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Project;
use App\Models\Travel\TravelRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TravelRequestViewAnyAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private Project $project;
    private User $hrdWithoutQueuePerms;
    private User $employeeOnly;
    private User $siteUser;
    private User $financeUser;
    private TravelRequest $projectRequestBySite;

    protected function setUp(): void
    {
        parent::setUp();

        $hrdRole = Role::firstOrCreate(['name' => 'HRD', 'guard_name' => 'web']);
        $empRole = Role::firstOrCreate(['name' => 'Employee', 'guard_name' => 'web']);
        $empApprovalRole = Role::firstOrCreate(['name' => 'Employee Approval', 'guard_name' => 'web']);
        $siteRole = Role::firstOrCreate(['name' => 'HR/GA Site', 'guard_name' => 'web']);
        $financeRole = Role::firstOrCreate(['name' => 'Finance', 'guard_name' => 'web']);

        Permission::firstOrCreate(['name' => 'travel.view-queue', 'guard_name' => 'web']);
        $sitePerm = Permission::firstOrCreate(['name' => 'travel.site-request', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'travel.manage', 'guard_name' => 'web']);

        $siteRole->givePermissionTo($sitePerm);

        $division = Division::create(['name' => 'Operations', 'code' => 'OPS']);
        $position = Position::create(['name' => 'Staff', 'code' => 'STF', 'division_id' => $division->id]);
        $this->project = Project::create(['name' => 'Head Office', 'code' => 'HO', 'location' => 'Jakarta', 'cost_center' => 'CC-HO']);

        $hrdEmp = Employee::create([
            'nik' => 'HO20220803',
            'full_name' => 'HRD Production Mirror',
            'email' => 'hrd@example.test',
            'religion' => 'Islam',
            'gender' => 'female',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'project_id' => $this->project->id,
            'employee_status' => 'Permanent',
        ]);

        // Mirror production HO20220803: Employee + Employee Approval + HRD, without travel.view-queue/site-request/manage
        $this->hrdWithoutQueuePerms = User::create([
            'username' => 'HO20220803',
            'password' => bcrypt('password'),
            'employee_id' => $hrdEmp->id,
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->hrdWithoutQueuePerms->assignRole([$empRole, $empApprovalRole, $hrdRole]);

        $this->employeeOnly = User::create([
            'username' => 'emp_only',
            'password' => bcrypt('password'),
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->employeeOnly->assignRole([$empRole, $empApprovalRole]);

        $this->siteUser = User::create([
            'username' => 'site_user',
            'password' => bcrypt('password'),
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->siteUser->assignRole($siteRole);

        $this->financeUser = User::create([
            'username' => 'finance_user',
            'password' => bcrypt('password'),
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->financeUser->assignRole($financeRole);

        $this->projectRequestBySite = TravelRequest::create([
            'request_number' => 'TRV-202612-0101',
            'source_type' => 'project',
            'project_id' => $this->project->id,
            'travel_category' => 'domestic',
            'status' => 'pending',
            'request_date' => now()->toDateString(),
            'departure_date' => now()->addDays(5)->toDateString(),
            'origin' => 'Jakarta',
            'destination' => 'Balikpapan',
            'created_by' => $this->siteUser->id,
        ]);
    }

    public function test_hrd_without_travel_queue_permissions_can_view_travel_requests_index(): void
    {
        $this->assertFalse($this->hrdWithoutQueuePerms->can('travel.view-queue'));
        $this->assertFalse($this->hrdWithoutQueuePerms->can('travel.site-request'));
        $this->assertFalse($this->hrdWithoutQueuePerms->can('travel.manage'));

        $response = $this->actingAs($this->hrdWithoutQueuePerms)->get(route('travel.requests.index'));

        $response->assertStatus(200);
        $response->assertSee('TRV-202612-0101');
    }

    public function test_hrd_without_create_or_manage_permissions_does_not_gain_create_or_update_rights(): void
    {
        $this->assertFalse(Gate::forUser($this->hrdWithoutQueuePerms)->allows('create', TravelRequest::class));
        $this->assertFalse(Gate::forUser($this->hrdWithoutQueuePerms)->allows('update', $this->projectRequestBySite));

        $this->actingAs($this->hrdWithoutQueuePerms)
            ->get(route('travel.requests.create'))
            ->assertStatus(403);

        $this->actingAs($this->hrdWithoutQueuePerms)
            ->post(route('travel.requests.store'), [])
            ->assertStatus(403);
    }

    public function test_users_without_allowed_permissions_or_hrd_role_are_denied_travel_requests_index(): void
    {
        $this->actingAs($this->employeeOnly)
            ->get(route('travel.requests.index'))
            ->assertStatus(403);

        $this->actingAs($this->financeUser)
            ->get(route('travel.requests.index'))
            ->assertStatus(403);
    }

    public function test_site_user_with_site_request_permission_still_accesses_index_with_project_scoping(): void
    {
        $spdRequest = TravelRequest::create([
            'request_number' => 'TRV-202612-0102',
            'source_type' => 'spd',
            'project_id' => $this->project->id,
            'travel_category' => 'domestic',
            'status' => 'pending',
            'request_date' => now()->toDateString(),
            'departure_date' => now()->addDays(6)->toDateString(),
            'origin' => 'Jakarta',
            'destination' => 'Surabaya',
            'created_by' => $this->hrdWithoutQueuePerms->id,
        ]);

        $response = $this->actingAs($this->siteUser)->get(route('travel.requests.index'));

        $response->assertStatus(200);
        $response->assertSee('TRV-202612-0101');
        $response->assertDontSee($spdRequest->request_number);
    }
}
