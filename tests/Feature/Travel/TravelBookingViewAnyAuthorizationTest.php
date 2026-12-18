<?php

namespace Tests\Feature\Travel;

use App\Models\Division;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Project;
use App\Models\Travel\TravelBooking;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\Vendor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TravelBookingViewAnyAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private User $hrdWithoutQueuePerms;
    private User $employeeOnly;
    private User $financeUser;
    private User $finalBookingUser;
    private TravelBooking $booking;

    protected function setUp(): void
    {
        parent::setUp();

        $hrdRole = Role::firstOrCreate(['name' => 'HRD', 'guard_name' => 'web']);
        $empRole = Role::firstOrCreate(['name' => 'Employee', 'guard_name' => 'web']);
        $empApprovalRole = Role::firstOrCreate(['name' => 'Employee Approval', 'guard_name' => 'web']);
        $financeRole = Role::firstOrCreate(['name' => 'Finance', 'guard_name' => 'web']);
        $bookingOpsRole = Role::firstOrCreate(['name' => 'Booking Ops', 'guard_name' => 'web']);

        Permission::firstOrCreate(['name' => 'travel.view-queue', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'travel.manage', 'guard_name' => 'web']);
        $finalBookingPerm = Permission::firstOrCreate(['name' => 'travel.final-booking', 'guard_name' => 'web']);

        $bookingOpsRole->givePermissionTo($finalBookingPerm);

        $division = Division::create(['name' => 'Operations', 'code' => 'OPS']);
        $position = Position::create(['name' => 'Staff', 'code' => 'STF', 'division_id' => $division->id]);
        $project = Project::create(['name' => 'Head Office', 'code' => 'HO', 'location' => 'Jakarta', 'cost_center' => 'CC-HO']);

        $hrdEmp = Employee::create([
            'nik' => 'HO20220803',
            'full_name' => 'HRD Production Mirror',
            'email' => 'hrd@example.test',
            'religion' => 'Islam',
            'gender' => 'female',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'project_id' => $project->id,
            'employee_status' => 'Permanent',
        ]);

        // Mirror production HO20220803: Employee + Employee Approval + HRD, without travel.view-queue/manage/final-booking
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

        $this->financeUser = User::create([
            'username' => 'finance_user',
            'password' => bcrypt('password'),
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->financeUser->assignRole($financeRole);

        $this->finalBookingUser = User::create([
            'username' => 'booking_ops',
            'password' => bcrypt('password'),
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->finalBookingUser->assignRole($bookingOpsRole);

        $vendor = Vendor::create([
            'code' => 'VND-001',
            'name' => 'PT Nusantara Travel',
            'status' => 'active',
        ]);

        $tr = TravelRequest::create([
            'request_number' => 'TRV-202612-0201',
            'source_type' => 'project',
            'project_id' => $project->id,
            'travel_category' => 'domestic',
            'status' => 'booked',
            'request_date' => now()->toDateString(),
            'departure_date' => now()->addDays(5)->toDateString(),
            'origin' => 'Jakarta',
            'destination' => 'Balikpapan',
            'created_by' => $this->finalBookingUser->id,
        ]);

        $this->booking = TravelBooking::create([
            'booking_number' => 'BKG-202612-0201-FLT',
            'booking_type' => 'flight',
            'service_category' => 'flight',
            'travel_request_id' => $tr->id,
            'vendor_id' => $vendor->id,
            'status' => 'confirmed',
            'total_actual_amount' => 1500000,
            'confirmed_at' => now(),
            'confirmed_by' => $this->finalBookingUser->id,
        ]);
    }

    public function test_hrd_without_travel_booking_permissions_can_view_travel_bookings_index(): void
    {
        $this->assertFalse($this->hrdWithoutQueuePerms->can('travel.view-queue'));
        $this->assertFalse($this->hrdWithoutQueuePerms->can('travel.manage'));
        $this->assertFalse($this->hrdWithoutQueuePerms->can('travel.final-booking'));

        $response = $this->actingAs($this->hrdWithoutQueuePerms)->get(route('travel.bookings.index'));

        $response->assertStatus(200);
        $response->assertSee('BKG-202612-0201-FLT');
    }

    public function test_users_without_allowed_permissions_or_hrd_role_receive_403_on_travel_bookings_index(): void
    {
        $this->actingAs($this->employeeOnly)
            ->get(route('travel.bookings.index'))
            ->assertStatus(403);

        $this->actingAs($this->financeUser)
            ->get(route('travel.bookings.index'))
            ->assertStatus(403);
    }

    public function test_existing_permission_checks_and_operational_booking_gates_remain_intact(): void
    {
        // User with travel.final-booking permission can still view bookings index
        $this->actingAs($this->finalBookingUser)
            ->get(route('travel.bookings.index'))
            ->assertStatus(200)
            ->assertSee('BKG-202612-0201-FLT');

        // Employee without HRD or operational permissions cannot perform booking operations
        $this->assertFalse(Gate::forUser($this->employeeOnly)->allows('update', $this->booking));
        $this->assertFalse(Gate::forUser($this->employeeOnly)->allows('sendFinalConfirmation', $this->booking));
        $this->assertFalse(Gate::forUser($this->employeeOnly)->allows('issueTicket', $this->booking));
        $this->assertFalse(Gate::forUser($this->employeeOnly)->allows('cancel', $this->booking));

        // User with travel.final-booking retains operational booking gates
        $this->assertTrue(Gate::forUser($this->finalBookingUser)->allows('update', $this->booking));
        $this->assertTrue(Gate::forUser($this->finalBookingUser)->allows('sendFinalConfirmation', $this->booking));
        $this->assertTrue(Gate::forUser($this->finalBookingUser)->allows('issueTicket', $this->booking));
        $this->assertTrue(Gate::forUser($this->finalBookingUser)->allows('cancel', $this->booking));
    }
}
