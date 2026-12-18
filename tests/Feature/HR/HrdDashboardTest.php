<?php

namespace Tests\Feature\HR;

use App\Models\Division;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\Position;
use App\Models\Project;
use App\Models\Spd;
use App\Models\Travel\TravelRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class HrdDashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $hrdUser;
    private User $employeeUser;
    private User $adminUser;
    private User $financeUser;

    protected function setUp(): void
    {
        parent::setUp();

        $hrdRole = Role::firstOrCreate(['name' => 'HRD', 'guard_name' => 'web']);
        $employeeRole = Role::firstOrCreate(['name' => 'Employee', 'guard_name' => 'web']);
        $adminRole = Role::firstOrCreate(['name' => 'System Administrator', 'guard_name' => 'web']);
        $financeRole = Role::firstOrCreate(['name' => 'Finance', 'guard_name' => 'web']);

        $finDashPerm = Permission::firstOrCreate(['name' => 'travel.finance-dashboard-view', 'guard_name' => 'web']);
        $financeRole->givePermissionTo($finDashPerm);

        $division = Division::create(['name' => 'Operations', 'code' => 'OPS']);
        $position = Position::create(['name' => 'HR Specialist', 'code' => 'HRS', 'division_id' => $division->id]);
        $project = Project::create(['name' => 'Head Office', 'code' => 'HO', 'location' => 'Jakarta', 'cost_center' => 'CC-HO']);

        $hrdEmp = Employee::create([
            'nik' => 'HRD001',
            'full_name' => 'Siti HRD',
            'email' => 'siti.hrd@example.test',
            'religion' => 'Islam',
            'gender' => 'female',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'project_id' => $project->id,
            'employee_status' => 'Permanent',
        ]);

        $staffEmp = Employee::create([
            'nik' => 'EMP001',
            'full_name' => 'Budi Karyawan',
            'email' => 'budi.emp@example.test',
            'religion' => 'Islam',
            'gender' => 'male',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'project_id' => $project->id,
            'employee_status' => 'Contract',
        ]);

        $this->hrdUser = User::create([
            'username' => 'hrd_user',
            'password' => bcrypt('password'),
            'employee_id' => $hrdEmp->id,
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->hrdUser->assignRole($hrdRole);

        $this->employeeUser = User::create([
            'username' => 'emp_user',
            'password' => bcrypt('password'),
            'employee_id' => $staffEmp->id,
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->employeeUser->assignRole($employeeRole);

        $this->adminUser = User::create([
            'username' => 'admin_user',
            'password' => bcrypt('password'),
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->adminUser->assignRole($adminRole);

        $this->financeUser = User::create([
            'username' => 'fin_user',
            'password' => bcrypt('password'),
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->financeUser->assignRole($financeRole);

        LeaveRequest::create([
            'employee_id' => $staffEmp->id,
            'leave_type' => 'annual',
            'first_date' => now()->addDays(2)->toDateString(),
            'last_date' => now()->addDays(3)->toDateString(),
            'total_days' => 2,
            'reason' => 'Keperluan keluarga',
            'manager_id' => $hrdEmp->id,
            'status' => 'pending_manager',
        ]);

        Spd::create([
            'employee_id' => $staffEmp->id,
            'project_id' => $project->id,
            'manager_id' => $hrdEmp->id,
            'approval_document_id' => $hrdEmp->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta',
            'destination' => 'Surabaya',
            'date_departure' => now()->addDays(5)->toDateString(),
            'date_return' => now()->addDays(7)->toDateString(),
            'total_days' => 3,
            'transportation' => 'flight',
            'purpose' => 'Site visit',
            'status' => 'approved',
            'spd_number' => 'SPD-2026-0001',
            'document_year' => 2026,
            'document_sequence' => 1,
            'created_by' => $this->hrdUser->id,
        ]);

        TravelRequest::create([
            'request_number' => 'TRV-202612-0001',
            'source_type' => 'project',
            'project_id' => $project->id,
            'travel_category' => 'domestic',
            'status' => 'in_inquiry',
            'request_date' => now()->toDateString(),
            'departure_date' => now()->addDays(5)->toDateString(),
            'origin' => 'Jakarta',
            'destination' => 'Balikpapan',
            'created_by' => $this->hrdUser->id,
        ]);
    }

    public function test_hrd_user_sees_dedicated_hrd_dashboard_with_real_data(): void
    {
        $response = $this->actingAs($this->hrdUser)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertViewHas('hrdData', fn ($data) => is_array($data) && ($data['summary']['total_employees'] ?? 0) === 2);
        $response->assertViewHas('financeData', null);
        $response->assertViewHas('adminData', null);

        $response->assertSee('HRD Dashboard');
        $response->assertSee('Total Employees');
        $response->assertSee('Leave Requests');
        $response->assertSee('Antrean Travel');
        $response->assertSee('Distribusi Karyawan per Divisi');
        $response->assertSee('Pending Actions');
        $response->assertSee('Recent HRD Activities');
        $response->assertSee('Informasi Karyawan Terbaru');
        $response->assertSee('TRV-202612-0001');
        $response->assertSee('Siti HRD');
        $response->assertSee('Budi Karyawan');

        // Must NOT leak Finance or Admin dashboards
        $response->assertDontSee('Travel Finance Dashboard');
        $response->assertDontSee('Administrator Dashboard');
    }

    public function test_other_roles_do_not_receive_hrd_dashboard(): void
    {
        $empResp = $this->actingAs($this->employeeUser)->get(route('dashboard'));
        $empResp->assertStatus(200);
        $empResp->assertViewHas('hrdData', null);
        $empResp->assertDontSee('id="hrd-dashboard-section"', false);

        $adminResp = $this->actingAs($this->adminUser)->get(route('dashboard'));
        $adminResp->assertStatus(200);
        $adminResp->assertViewHas('hrdData', null);
        $adminResp->assertSee('Administrator Dashboard');

        $finResp = $this->actingAs($this->financeUser)->get(route('dashboard'));
        $finResp->assertStatus(200);
        $finResp->assertViewHas('hrdData', null);
        $finResp->assertSee('Travel Finance Dashboard');
    }
}
