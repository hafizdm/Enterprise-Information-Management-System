<?php

namespace Tests\Feature\Travel;

use App\Models\Division;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Project;
use App\Models\Travel\TravelBooking;
use App\Models\Travel\TravelBookingService;
use App\Models\Travel\TravelOrder;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\TravelRequestPassenger;
use App\Models\Travel\TravelRfp;
use App\Models\Travel\TravelRfpOrder;
use App\Models\Travel\Vendor;
use App\Models\Travel\VendorCreditLimit;
use App\Models\Travel\VendorCreditLimitHistory;
use App\Models\User;
use App\Services\Travel\TravelRfpService;
use App\Services\Travel\VendorCreditLimitService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class VendorCreditLimitManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $financeUser;
    protected User $gaHoUser;
    protected User $hrdUser;
    protected User $siteUser;
    protected User $adminUser;
    protected User $employeeUser;

    protected Vendor $vendor;
    protected Project $project;
    protected TravelRequest $travelRequest;
    protected TravelBooking $booking;
    protected TravelBookingService $service1;
    protected TravelBookingService $service2;
    protected TravelOrder $order1;
    protected TravelOrder $order2;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $division = Division::create(['name' => 'Finance & Operations', 'code' => 'FO', 'is_active' => true]);
        $position = Position::create(['name' => 'Staff', 'code' => 'FO-01', 'division_id' => $division->id, 'is_active' => true]);

        // 1. Finance User
        $this->financeUser = User::create([
            'username' => 'finance.officer',
            'email' => 'finance@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->financeUser->assignRole('Finance');

        // 2. GA HO User
        $this->gaHoUser = User::create([
            'username' => 'ga.ho.officer',
            'email' => 'ga.ho@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->gaHoUser->assignRole('GA HO');

        // 3. HRD User
        $this->hrdUser = User::create([
            'username' => 'hrd.manager',
            'email' => 'hrd@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->hrdUser->assignRole('HRD');

        // 4. Site User
        $this->siteUser = User::create([
            'username' => 'site.officer',
            'email' => 'site@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->siteUser->assignRole('HR/GA Site');

        // 5. System Administrator
        $this->adminUser = User::create([
            'username' => 'admin.user',
            'email' => 'admin@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->adminUser->assignRole('System Administrator');

        // 6. Employee User (Unauthorized Role)
        $this->employeeUser = User::create([
            'username' => 'employee.user',
            'email' => 'employee@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->employeeUser->assignRole('Employee');

        // Project
        $this->project = Project::create([
            'name' => 'Proyek IKN Jembatan Balang',
            'location' => 'Penajam Paser Utara',
            'cost_center' => 'CC-IKN-01',
        ]);

        // Vendor
        $this->vendor = Vendor::create([
            'name' => 'PT Antavaya Corporate Travel',
            'code' => 'VND-ANTAVAYA',
            'service_type' => 'flight',
            'contact_person' => 'Budi Antavaya',
            'phone' => '021-5551234',
            'email' => 'corporate@antavaya.co.id',
            'address' => 'Jl. Kebon Sirih No. 10 Jakarta',
            'bank_name' => 'Bank Mandiri',
            'bank_account_number' => '123-00-9876543-1',
            'bank_account_holder' => 'PT Antavaya Corporate Travel',
            'is_active' => true,
        ]);

        // Travel Request & Booking
        $this->travelRequest = TravelRequest::create([
            'request_number' => 'TR-VCL-001',
            'request_date' => now()->toDateString(),
            'project_id' => $this->project->id,
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Balikpapan (BPN)',
            'departure_date' => now()->addDays(5)->toDateString(),
            'trip_type' => 'one_way',
            'status' => 'approved',
            'source_type' => 'project',
            'created_by' => $this->gaHoUser->id,
        ]);

        TravelRequestPassenger::create([
            'travel_request_id' => $this->travelRequest->id,
            'passenger_name' => 'Doni Ramadhan',
            'identity_number' => '3171012345678901',
            'gender' => 'male',
        ]);

        $this->booking = TravelBooking::create([
            'booking_number' => 'BKG-VCL-001',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'status' => 'confirmed',
            'confirmed_by' => $this->gaHoUser->id,
            'total_cost' => 5000000,
        ]);

        $this->service1 = TravelBookingService::create([
            'travel_booking_id' => $this->booking->id,
            'service_type' => 'flight',
            'service_name' => 'Garuda Indonesia GA-512',
            'category' => 'flight',
            'booking_reference' => 'REF-GA-VCL1',
            'service_date' => now()->addDays(5),
            'actual_cost' => 3000000,
            'status' => 'ticketed',
        ]);

        $this->service2 = TravelBookingService::create([
            'travel_booking_id' => $this->booking->id,
            'service_type' => 'flight',
            'service_name' => 'Garuda Indonesia GA-514',
            'category' => 'flight',
            'booking_reference' => 'REF-GA-VCL2',
            'service_date' => now()->addDays(6),
            'actual_cost' => 2000000,
            'status' => 'ticketed',
        ]);

        $this->order1 = TravelOrder::create([
            'order_number' => 'TO-VCL-001',
            'travel_booking_id' => $this->booking->id,
            'travel_booking_service_id' => $this->service1->id,
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'service_type' => 'flight',
            'service_category' => 'flight',
            'service_name' => 'Garuda Indonesia GA-512',
            'cost_center' => 'CC-IKN-01',
            'amount' => 3000000,
            'status' => 'draft',
        ]);

        $this->order2 = TravelOrder::create([
            'order_number' => 'TO-VCL-002',
            'travel_booking_id' => $this->booking->id,
            'travel_booking_service_id' => $this->service2->id,
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'service_type' => 'flight',
            'service_category' => 'flight',
            'service_name' => 'Garuda Indonesia GA-514',
            'cost_center' => 'CC-IKN-01',
            'amount' => 2000000,
            'status' => 'draft',
        ]);
    }

    // =========================================================================
    // SECTION 1: ROLE AUTHORIZATION & PERMISSION MATRIX (Tests 1-17)
    // =========================================================================

    /**
     * 1. Administrator dapat melihat halaman daftar vendor (index).
     */
    public function test_admin_can_view_vendor_index(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('travel.vendors.index'));
        $response->assertStatus(200);
        $response->assertSee('Vendor Travel');
        $response->assertSee($this->vendor->name);
    }

    /**
     * 2. Administrator dapat melihat detail vendor dan seluruh informasi finansial limit.
     */
    public function test_admin_can_view_vendor_detail_and_credit_limit(): void
    {
        VendorCreditLimit::create([
            'vendor_id' => $this->vendor->id,
            'credit_limit' => 50000000.00,
            'effective_date' => now()->toDateString(),
            'notes' => 'Plafon uji Admin',
            'updated_by' => $this->adminUser->id,
        ]);

        $response = $this->actingAs($this->adminUser)->get(route('travel.vendors.show', $this->vendor));
        $response->assertStatus(200);
        $response->assertSee('Vendor Credit Limit');
        $response->assertSee('50.000.000');
        $response->assertSee('Atur Credit Limit');
    }

    /**
     * 3. Administrator dapat mendaftarkan (create) vendor baru.
     */
    public function test_admin_can_create_new_vendor(): void
    {
        $response = $this->actingAs($this->adminUser)->post(route('travel.vendors.store'), [
            'code' => 'VND-NEW-01',
            'name' => 'PT Vendor Baru Admin',
            'contact_person' => 'Joko',
            'phone' => '08123456789',
            'email' => 'vendorbaru@example.com',
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_holder' => 'PT Vendor Baru Admin',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('vendors', ['code' => 'VND-NEW-01']);
    }

    /**
     * 4. Administrator dapat memperbarui (update) data profil & bank vendor.
     */
    public function test_admin_can_update_vendor(): void
    {
        $response = $this->actingAs($this->adminUser)->put(route('travel.vendors.update', $this->vendor), [
            'code' => $this->vendor->code,
            'name' => 'PT Antavaya Corporate Travel Updated',
            'contact_person' => 'Budi Updated',
            'email' => 'budi.updated@antavaya.co.id',
            'bank_name' => 'Bank Mandiri Corporate',
            'bank_account_number' => '999-00-1111111-1',
            'bank_account_holder' => 'PT Antavaya Corporate Travel',
        ]);

        $response->assertRedirect(route('travel.vendors.show', $this->vendor));
        $this->assertDatabaseHas('vendors', [
            'id' => $this->vendor->id,
            'name' => 'PT Antavaya Corporate Travel Updated',
            'bank_name' => 'Bank Mandiri Corporate',
        ]);
    }

    /**
     * 5. Administrator dapat mengaktifkan rekanan utama.
     */
    public function test_admin_can_activate_vendor(): void
    {
        $inactiveVendor = Vendor::create([
            'name' => 'PT Inactive Vendor',
            'code' => 'VND-INACT',
            'is_active' => false,
        ]);

        $response = $this->actingAs($this->adminUser)->post(route('travel.vendors.activate', $inactiveVendor), [
            'effective_date' => now()->toDateString(),
            'reason' => 'Pergantian rekanan utama oleh Admin',
        ]);

        $response->assertRedirect(route('travel.vendors.show', $inactiveVendor));
        $this->assertTrue($inactiveVendor->fresh()->is_active);
    }

    /**
     * 6. Administrator dapat menghapus vendor yang tidak aktif dan tidak memiliki relasi user.
     */
    public function test_admin_can_delete_vendor(): void
    {
        $removableVendor = Vendor::create([
            'name' => 'PT Vendor Hapus',
            'code' => 'VND-DEL',
            'is_active' => false,
        ]);

        $response = $this->actingAs($this->adminUser)->delete(route('travel.vendors.destroy', $removableVendor));
        $response->assertRedirect(route('travel.vendors.index'));
        $this->assertDatabaseMissing('vendors', ['id' => $removableVendor->id]);
    }

    /**
     * 7. Administrator dapat menetapkan Credit Limit awal dan histori tercatat.
     */
    public function test_admin_can_set_initial_credit_limit(): void
    {
        $response = $this->actingAs($this->adminUser)->post(
            route('travel.vendors.credit-limit.update', $this->vendor),
            [
                'credit_limit' => '50000000',
                'effective_date' => now()->toDateString(),
                'reason' => 'Penetapan plafon kredit awal tahun berjalan oleh Admin',
                'notes' => 'Pagu kredit disetujui',
            ]
        );

        $response->assertRedirect(route('travel.vendors.show', $this->vendor));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('vendor_credit_limits', [
            'vendor_id' => $this->vendor->id,
            'credit_limit' => 50000000.00,
            'updated_by' => $this->adminUser->id,
        ]);

        $this->assertDatabaseHas('vendor_credit_limit_histories', [
            'vendor_id' => $this->vendor->id,
            'previous_limit' => 0.00,
            'new_limit' => 50000000.00,
            'reason' => 'Penetapan plafon kredit awal tahun berjalan oleh Admin',
            'changed_by' => $this->adminUser->id,
        ]);
    }

    /**
     * 8. Administrator dapat memperbarui Credit Limit yang sudah ada.
     */
    public function test_admin_can_update_existing_credit_limit_and_history_is_recorded(): void
    {
        VendorCreditLimit::create([
            'vendor_id' => $this->vendor->id,
            'credit_limit' => 50000000.00,
            'effective_date' => now()->subMonth()->toDateString(),
            'notes' => 'Initial',
            'updated_by' => $this->adminUser->id,
        ]);

        $response = $this->actingAs($this->adminUser)->post(
            route('travel.vendors.credit-limit.update', $this->vendor),
            [
                'credit_limit' => '75000000',
                'effective_date' => now()->toDateString(),
                'reason' => 'Kenaikan pagu kredit proyek IKN',
                'notes' => 'Revisi adendum vendor',
            ]
        );

        $response->assertRedirect(route('travel.vendors.show', $this->vendor));

        $this->assertDatabaseHas('vendor_credit_limits', [
            'vendor_id' => $this->vendor->id,
            'credit_limit' => 75000000.00,
        ]);

        $this->assertDatabaseHas('vendor_credit_limit_histories', [
            'vendor_id' => $this->vendor->id,
            'previous_limit' => 50000000.00,
            'new_limit' => 75000000.00,
            'reason' => 'Kenaikan pagu kredit proyek IKN',
            'changed_by' => $this->adminUser->id,
        ]);
    }

    /**
     * 9. HRD dapat melihat index dan detail vendor beserta credit limit (read-only).
     */
    public function test_hrd_can_view_vendor_index_and_detail_with_credit_limit(): void
    {
        VendorCreditLimit::create([
            'vendor_id' => $this->vendor->id,
            'credit_limit' => 50000000.00,
            'effective_date' => now()->toDateString(),
            'notes' => 'Plafon HRD View',
            'updated_by' => $this->adminUser->id,
        ]);

        // 1. Index
        $respIndex = $this->actingAs($this->hrdUser)->get(route('travel.vendors.index'));
        $respIndex->assertStatus(200);
        $respIndex->assertSee($this->vendor->name);
        $respIndex->assertDontSee('Tambah Vendor');

        // 2. Detail
        $respDetail = $this->actingAs($this->hrdUser)->get(route('travel.vendors.show', $this->vendor));
        $respDetail->assertStatus(200);
        $respDetail->assertSee('Vendor Credit Limit');
        $respDetail->assertSee('50.000.000');
        $respDetail->assertSee('Riwayat Perubahan Credit Limit');
        $respDetail->assertDontSee('Atur Credit Limit');
        $respDetail->assertDontSee('Edit Data');
    }

    /**
     * 10. HRD TIDAK DAPAT melakukan mutasi vendor maupun credit limit (403 Forbidden).
     */
    public function test_hrd_cannot_mutate_vendor_or_credit_limit(): void
    {
        // Create vendor -> 403
        $this->actingAs($this->hrdUser)->post(route('travel.vendors.store'), [
            'code' => 'VND-HRD-FAIL',
            'name' => 'PT Fail HRD',
        ])->assertStatus(403);

        // Edit page -> 403
        $this->actingAs($this->hrdUser)->get(route('travel.vendors.edit', $this->vendor))
            ->assertStatus(403);

        // Update vendor -> 403
        $this->actingAs($this->hrdUser)->put(route('travel.vendors.update', $this->vendor), [
            'code' => $this->vendor->code,
            'name' => 'PT Modified HRD',
        ])->assertStatus(403);

        // Activate vendor -> 403
        $this->actingAs($this->hrdUser)->post(route('travel.vendors.activate', $this->vendor), [
            'effective_date' => now()->toDateString(),
            'reason' => 'Unauthorized HRD activation',
        ])->assertStatus(403);

        // Delete vendor -> 403
        $this->actingAs($this->hrdUser)->delete(route('travel.vendors.destroy', $this->vendor))
            ->assertStatus(403);

        // Set / update credit limit -> 403
        $this->actingAs($this->hrdUser)->post(route('travel.vendors.credit-limit.update', $this->vendor), [
            'credit_limit' => '60000000',
            'effective_date' => now()->toDateString(),
            'reason' => 'Unauthorized limit change by HRD',
        ])->assertStatus(403);
    }

    /**
     * 11. GA HO dapat melihat index dan detail vendor beserta credit limit (read-only).
     */
    public function test_ga_ho_can_view_vendor_index_and_detail_with_credit_limit(): void
    {
        VendorCreditLimit::create([
            'vendor_id' => $this->vendor->id,
            'credit_limit' => 50000000.00,
            'effective_date' => now()->toDateString(),
            'notes' => 'Plafon GA HO View',
            'updated_by' => $this->adminUser->id,
        ]);

        $respIndex = $this->actingAs($this->gaHoUser)->get(route('travel.vendors.index'));
        $respIndex->assertStatus(200);
        $respIndex->assertSee($this->vendor->name);
        $respIndex->assertDontSee('Tambah Vendor');

        $respDetail = $this->actingAs($this->gaHoUser)->get(route('travel.vendors.show', $this->vendor));
        $respDetail->assertStatus(200);
        $respDetail->assertSee('Vendor Credit Limit');
        $respDetail->assertSee('50.000.000');
        $respDetail->assertDontSee('Atur Credit Limit');
        $respDetail->assertDontSee('Edit Data');
    }

    /**
     * 12. GA HO TIDAK DAPAT melakukan mutasi vendor maupun credit limit (403 Forbidden).
     */
    public function test_ga_ho_cannot_mutate_vendor_or_credit_limit(): void
    {
        $this->actingAs($this->gaHoUser)->post(route('travel.vendors.store'), [
            'code' => 'VND-GA-FAIL',
            'name' => 'PT Fail GA',
        ])->assertStatus(403);

        $this->actingAs($this->gaHoUser)->get(route('travel.vendors.edit', $this->vendor))
            ->assertStatus(403);

        $this->actingAs($this->gaHoUser)->put(route('travel.vendors.update', $this->vendor), [
            'code' => $this->vendor->code,
            'name' => 'PT Modified GA',
        ])->assertStatus(403);

        $this->actingAs($this->gaHoUser)->post(route('travel.vendors.activate', $this->vendor), [
            'effective_date' => now()->toDateString(),
            'reason' => 'Unauthorized GA activation',
        ])->assertStatus(403);

        $this->actingAs($this->gaHoUser)->delete(route('travel.vendors.destroy', $this->vendor))
            ->assertStatus(403);

        $this->actingAs($this->gaHoUser)->post(route('travel.vendors.credit-limit.update', $this->vendor), [
            'credit_limit' => '100000000',
            'effective_date' => now()->toDateString(),
            'reason' => 'Unauthorized GA limit change',
        ])->assertStatus(403);
    }

    /**
     * 13. Finance dapat melihat index dan detail vendor beserta credit limit (read-only).
     */
    public function test_finance_can_view_vendor_index_and_detail_with_credit_limit(): void
    {
        VendorCreditLimit::create([
            'vendor_id' => $this->vendor->id,
            'credit_limit' => 50000000.00,
            'effective_date' => now()->toDateString(),
            'notes' => 'Plafon Finance View',
            'updated_by' => $this->adminUser->id,
        ]);

        $respIndex = $this->actingAs($this->financeUser)->get(route('travel.vendors.index'));
        $respIndex->assertStatus(200);
        $respIndex->assertSee($this->vendor->name);
        $respIndex->assertDontSee('Tambah Vendor');

        $respDetail = $this->actingAs($this->financeUser)->get(route('travel.vendors.show', $this->vendor));
        $respDetail->assertStatus(200);
        $respDetail->assertSee('Vendor Credit Limit');
        $respDetail->assertSee('50.000.000');
        $respDetail->assertDontSee('Atur Credit Limit');
        $respDetail->assertDontSee('Edit Data');
    }

    /**
     * 14. Finance TIDAK DAPAT melakukan mutasi vendor maupun credit limit (403 Forbidden).
     */
    public function test_finance_cannot_mutate_vendor_or_credit_limit(): void
    {
        $this->actingAs($this->financeUser)->post(route('travel.vendors.store'), [
            'code' => 'VND-FIN-FAIL',
            'name' => 'PT Fail Finance',
        ])->assertStatus(403);

        $this->actingAs($this->financeUser)->get(route('travel.vendors.edit', $this->vendor))
            ->assertStatus(403);

        $this->actingAs($this->financeUser)->put(route('travel.vendors.update', $this->vendor), [
            'code' => $this->vendor->code,
            'name' => 'PT Modified Finance',
        ])->assertStatus(403);

        $this->actingAs($this->financeUser)->post(route('travel.vendors.activate', $this->vendor), [
            'effective_date' => now()->toDateString(),
            'reason' => 'Unauthorized Finance activation',
        ])->assertStatus(403);

        $this->actingAs($this->financeUser)->delete(route('travel.vendors.destroy', $this->vendor))
            ->assertStatus(403);

        $this->actingAs($this->financeUser)->post(route('travel.vendors.credit-limit.update', $this->vendor), [
            'credit_limit' => '80000000',
            'effective_date' => now()->toDateString(),
            'reason' => 'Unauthorized Finance limit change',
        ])->assertStatus(403);
    }

    /**
     * 15. Role tanpa otorisasi (Employee, Site) TIDAK DAPAT mengakses index atau detail vendor (403 Forbidden).
     */
    public function test_unauthorized_roles_cannot_view_vendor_index_or_detail(): void
    {
        // Employee
        $this->actingAs($this->employeeUser)->get(route('travel.vendors.index'))
            ->assertStatus(403);
        $this->actingAs($this->employeeUser)->get(route('travel.vendors.show', $this->vendor))
            ->assertStatus(403);

        // HR/GA Site
        $this->actingAs($this->siteUser)->get(route('travel.vendors.index'))
            ->assertStatus(403);
        $this->actingAs($this->siteUser)->get(route('travel.vendors.show', $this->vendor))
            ->assertStatus(403);
    }

    /**
     * 16. Navigasi Sidebar: Administrator, HRD, GA HO, Finance melihat 'Vendor Travel', Employee tidak melihat.
     */
    public function test_sidebar_navigation_visibility_across_roles(): void
    {
        // 1. Admin melihat menu Vendor Travel
        $respAdmin = $this->actingAs($this->adminUser)->get(route('travel.vendors.index'));
        $respAdmin->assertSee('Vendor Travel');

        // 2. HRD melihat menu Vendor Travel
        $respHrd = $this->actingAs($this->hrdUser)->get(route('travel.vendors.index'));
        $respHrd->assertSee('Vendor Travel');

        // 3. GA HO melihat menu Vendor Travel
        $respGa = $this->actingAs($this->gaHoUser)->get(route('travel.vendors.index'));
        $respGa->assertSee('Vendor Travel');

        // 4. Finance melihat menu Vendor Travel
        $respFin = $this->actingAs($this->financeUser)->get(route('travel.vendors.index'));
        $respFin->assertSee('Vendor Travel');

        // 5. Employee TIDAK melihat menu Vendor Travel pada halamannya
        $respEmp = $this->actingAs($this->employeeUser)->get(route('dashboard'));
        $respEmp->assertDontSee('Vendor Travel');
    }

    /**
     * 17. Validasi reason wajib diisi dan format credit limit harus >= 0 (Admin attempt).
     */
    public function test_reason_is_required_and_credit_limit_cannot_be_negative(): void
    {
        // Reason kosong
        $respReason = $this->actingAs($this->adminUser)->post(
            route('travel.vendors.credit-limit.update', $this->vendor),
            [
                'credit_limit' => '50000000',
                'effective_date' => now()->toDateString(),
                'reason' => '',
            ]
        );
        $respReason->assertSessionHasErrors('reason');

        // Limit negatif
        $respNeg = $this->actingAs($this->adminUser)->post(
            route('travel.vendors.credit-limit.update', $this->vendor),
            [
                'credit_limit' => '-5000',
                'effective_date' => now()->toDateString(),
                'reason' => 'Test negatif',
            ]
        );
        $respNeg->assertSessionHasErrors('credit_limit');
    }

    // =========================================================================
    // SECTION 2: CREDIT CALCULATION LOGIC (Test 9-14)
    // =========================================================================

    /**
     * 9. Travel Order tanpa RFP tidak mengurangi Available Credit.
     */
    public function test_travel_order_without_rfp_does_not_consume_credit(): void
    {
        VendorCreditLimit::create([
            'vendor_id' => $this->vendor->id,
            'credit_limit' => 50000000.00,
            'effective_date' => now()->toDateString(),
            'updated_by' => $this->financeUser->id,
        ]);

        $service = app(VendorCreditLimitService::class);
        $used = $service->calculateUsedCredit($this->vendor);
        $available = $service->calculateAvailableCredit($this->vendor);

        $this->assertEquals(0.00, $used);
        $this->assertEquals(45000000.00, $available);
    }

    /**
     * 10 & 12 & 13. RFP UNPAID mengurangi Available Credit berdasarkan DPP Aktual (bukan Order Price dan bukan VAT).
     */
    public function test_unpaid_rfp_consumes_credit_based_on_actual_dpp_excluding_vat(): void
    {
        VendorCreditLimit::create([
            'vendor_id' => $this->vendor->id,
            'credit_limit' => 50000000.00,
            'effective_date' => now()->toDateString(),
            'updated_by' => $this->financeUser->id,
        ]);

        // Buat RFP berstatus UNPAID: DPP 10.000.000, VAT 1.100.000, Total Expenses 11.100.000
        $rfp = TravelRfp::create([
            'rfp_number' => 'RFP-CALC-001',
            'rfp_date' => now()->toDateString(),
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-001',
            'total_dpp' => 10000000.00,
            'vat_rate' => 0.11,
            'vat_amount' => 1100000.00,
            'total_expenses' => 11100000.00,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        $service = app(VendorCreditLimitService::class);
        $used = $service->calculateUsedCredit($this->vendor);
        $available = $service->calculateAvailableCredit($this->vendor);

        // Kredit terpakai harus persis DPP (10.000.000), BUKAN total expenses (11.100.000)
        $this->assertEquals(10000000.00, $used);
        $this->assertEquals(35000000.00, $available);
    }

    /**
     * 11. RFP PAID melepaskan pemakaian kredit (tidak dihitung sebagai Used Credit).
     */
    public function test_paid_rfp_releases_used_credit(): void
    {
        VendorCreditLimit::create([
            'vendor_id' => $this->vendor->id,
            'credit_limit' => 50000000.00,
            'effective_date' => now()->toDateString(),
            'updated_by' => $this->financeUser->id,
        ]);

        $rfp = TravelRfp::create([
            'rfp_number' => 'RFP-PAID-001',
            'rfp_date' => now()->toDateString(),
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-PAID-001',
            'total_dpp' => 15000000.00,
            'vat_rate' => 0.11,
            'vat_amount' => 1650000.00,
            'total_expenses' => 16650000.00,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        $service = app(VendorCreditLimitService::class);
        $this->assertEquals(15000000.00, $service->calculateUsedCredit($this->vendor));

        // Finance Mark as Paid
        $rfpService = app(TravelRfpService::class);
        $rfpService->markAsPaid($rfp, $this->financeUser, 'Lunas via Mandiri Giro');

        // Status berubah menjadi PAID -> Kredit terlepas!
        $this->assertEquals(0.00, $service->calculateUsedCredit($this->vendor));
        $this->assertEquals(45000000.00, $service->calculateAvailableCredit($this->vendor));
    }

    /**
     * 14. Beberapa RFP UNPAID untuk vendor yang sama dijumlahkan dengan benar.
     */
    public function test_multiple_unpaid_rfps_for_same_vendor_are_summed_correctly(): void
    {
        VendorCreditLimit::create([
            'vendor_id' => $this->vendor->id,
            'credit_limit' => 50000000.00,
            'effective_date' => now()->toDateString(),
            'updated_by' => $this->financeUser->id,
        ]);

        // RFP 1 (UNPAID)
        TravelRfp::create([
            'rfp_number' => 'RFP-SUM-001',
            'rfp_date' => now()->toDateString(),
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-001',
            'total_dpp' => 10000000.00,
            'total_expenses' => 11100000.00,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        // RFP 2 (UNPAID)
        TravelRfp::create([
            'rfp_number' => 'RFP-SUM-002',
            'rfp_date' => now()->toDateString(),
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-002',
            'total_dpp' => 15000000.00,
            'total_expenses' => 16650000.00,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        // RFP 3 (PAID) - Tidak boleh ikut dijumlahkan
        TravelRfp::create([
            'rfp_number' => 'RFP-SUM-003',
            'rfp_date' => now()->toDateString(),
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-003',
            'total_dpp' => 5000000.00,
            'total_expenses' => 5550000.00,
            'status' => 'paid',
            'created_by' => $this->gaHoUser->id,
            'paid_at' => now(),
            'paid_by' => $this->financeUser->id,
        ]);

        $service = app(VendorCreditLimitService::class);
        $used = $service->calculateUsedCredit($this->vendor);
        $available = $service->calculateAvailableCredit($this->vendor);

        $this->assertEquals(25000000.00, $used);
        $this->assertEquals(20000000.00, $available);
    }

    // =========================================================================
    // SECTION 3: RFP CREATION HARD BLOCK VALIDATION (Test 15-21)
    // =========================================================================

    /**
     * 15. Vendor tanpa Credit Limit tidak dapat membuat RFP.
     */
    public function test_vendor_without_credit_limit_cannot_create_rfp(): void
    {
        // Pastikan vendor belum punya limit
        $this->assertNull($this->vendor->creditLimit);

        $response = $this->actingAs($this->gaHoUser)->post(route('travel.rfps.store'), [
            'rfp_number' => 'RFP-NO-LIMIT-001',
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-TEST-01',
            'travel_order_ids' => [$this->order1->id],
        ]);

        $response->assertSessionHasErrors('vendor_id');
        $this->assertDatabaseMissing('travel_rfps', ['rfp_number' => 'RFP-NO-LIMIT-001']);
    }

    /**
     * 16. RFP dapat dibuat jika Requested Credit persis sama dengan Available Credit.
     */
    public function test_rfp_can_be_created_when_requested_credit_equals_available_credit(): void
    {
        // Limit 5.000.000, Order 1 DPP = 3.000.000, Order 2 Reserved = 2.000.000 -> Available for Order 1 RFP = 3.000.000
        VendorCreditLimit::create([
            'vendor_id' => $this->vendor->id,
            'credit_limit' => 5000000.00,
            'effective_date' => now()->toDateString(),
            'updated_by' => $this->financeUser->id,
        ]);

        $response = $this->actingAs($this->gaHoUser)->post(route('travel.rfps.store'), [
            'rfp_number' => 'RFP-EXACT-001',
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-EXACT-01',
            'travel_order_ids' => [$this->order1->id],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('travel_rfps', [
            'rfp_number' => 'RFP-EXACT-001',
            'total_dpp' => 3000000.00,
            'status' => 'unpaid',
        ]);

        // Sisa kredit sekarang menjadi 0
        $service = app(VendorCreditLimitService::class);
        $this->assertEquals(0.00, $service->calculateAvailableCredit($this->vendor));
    }

    /**
     * 17. RFP dapat dibuat jika Requested Credit lebih kecil dari Available Credit.
     */
    public function test_rfp_can_be_created_when_requested_credit_is_less_than_available_credit(): void
    {
        VendorCreditLimit::create([
            'vendor_id' => $this->vendor->id,
            'credit_limit' => 10000000.00,
            'effective_date' => now()->toDateString(),
            'updated_by' => $this->financeUser->id,
        ]);

        $response = $this->actingAs($this->gaHoUser)->post(route('travel.rfps.store'), [
            'rfp_number' => 'RFP-OK-001',
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-OK-01',
            'travel_order_ids' => [$this->order1->id],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('travel_rfps', [
            'rfp_number' => 'RFP-OK-001',
            'total_dpp' => 3000000.00,
        ]);

        $service = app(VendorCreditLimitService::class);
        $this->assertEquals(5000000.00, $service->calculateAvailableCredit($this->vendor));
    }

    /**
     * 18. RFP ditolak (Hard Block) jika Requested Credit melebihi Available Credit.
     */
    public function test_rfp_is_hard_blocked_when_requested_credit_exceeds_available_credit(): void
    {
        // Plafon hanya 2.000.000, sedangkan Order 1 DPP = 3.000.000
        VendorCreditLimit::create([
            'vendor_id' => $this->vendor->id,
            'credit_limit' => 2000000.00,
            'effective_date' => now()->toDateString(),
            'updated_by' => $this->financeUser->id,
        ]);

        $response = $this->actingAs($this->gaHoUser)->post(route('travel.rfps.store'), [
            'rfp_number' => 'RFP-BLOCKED-001',
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-BLOCKED-01',
            'travel_order_ids' => [$this->order1->id],
        ]);

        $response->assertSessionHasErrors('travel_order_ids');
        $this->assertDatabaseMissing('travel_rfps', ['rfp_number' => 'RFP-BLOCKED-001']);
    }

    /**
     * 19. Multi-Travel Order RFP menghitung akumulasi total seluruh DPP Aktual.
     */
    public function test_multi_travel_order_rfp_accumulates_all_actual_dpps(): void
    {
        // Order 1 (3.000.000) + Order 2 (2.000.000) = Total DPP 5.000.000
        // Set limit hanya 4.000.000 -> harus ditolak!
        VendorCreditLimit::create([
            'vendor_id' => $this->vendor->id,
            'credit_limit' => 4000000.00,
            'effective_date' => now()->toDateString(),
            'updated_by' => $this->financeUser->id,
        ]);

        $response = $this->actingAs($this->gaHoUser)->post(route('travel.rfps.store'), [
            'rfp_number' => 'RFP-MULTI-FAIL',
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-MULTI-01',
            'travel_order_ids' => [$this->order1->id, $this->order2->id],
        ]);

        $response->assertSessionHasErrors('travel_order_ids');
        $this->assertDatabaseMissing('travel_rfps', ['rfp_number' => 'RFP-MULTI-FAIL']);
    }

    /**
     * 20. Validation failure tidak meninggalkan data parsial (atomicity rollback).
     */
    public function test_validation_failure_does_not_leave_partial_data(): void
    {
        VendorCreditLimit::create([
            'vendor_id' => $this->vendor->id,
            'credit_limit' => 1000000.00, // Terlalu kecil
            'effective_date' => now()->toDateString(),
            'updated_by' => $this->financeUser->id,
        ]);

        $response = $this->actingAs($this->gaHoUser)->post(route('travel.rfps.store'), [
            'rfp_number' => 'RFP-PARTIAL-CHECK',
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-PARTIAL-01',
            'travel_order_ids' => [$this->order1->id],
        ]);

        $response->assertSessionHasErrors('travel_order_ids');

        // Pastikan tidak ada data yang terbuat
        $this->assertDatabaseMissing('travel_rfps', ['rfp_number' => 'RFP-PARTIAL-CHECK']);
        $this->assertDatabaseMissing('travel_rfp_orders', ['travel_order_id' => $this->order1->id]);
        $this->assertNull($this->order1->fresh()->travel_rfp_id);
    }

    /**
     * 21. Validasi backend tetap bekerja meskipun UI dilewati (direct service/post call).
     */
    public function test_backend_validation_strictly_enforces_limit_even_if_ui_is_bypassed(): void
    {
        $this->expectException(ValidationException::class);

        // Langsung panggil TravelRfpService tanpa limit
        $service = app(TravelRfpService::class);
        $service->createRfp([
            'rfp_number' => 'RFP-DIRECT-SERVICE',
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-DIRECT-01',
            'travel_order_ids' => [$this->order1->id],
        ], null, $this->gaHoUser);
    }

    // =========================================================================
    // SECTION 4: REGRESSION TESTS FOR EXISTING CAPABILITIES (Test 22-30)
    // =========================================================================

    /**
     * 22 & 23 & 24 & 25. GA HO membuat RFP: DPP Aktual disimpan, amount TO asli tidak berubah, VAT tetap sama.
     */
    public function test_ga_ho_creates_rfp_with_proper_limit_preserves_order_amount_and_vat(): void
    {
        VendorCreditLimit::create([
            'vendor_id' => $this->vendor->id,
            'credit_limit' => 50000000.00,
            'effective_date' => now()->toDateString(),
            'updated_by' => $this->financeUser->id,
        ]);

        $response = $this->actingAs($this->gaHoUser)->post(route('travel.rfps.store'), [
            'rfp_number' => 'RFP-REGRESS-001',
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-REGRESS-01',
            'travel_order_ids' => [$this->order1->id],
            'dpp_amounts' => [
                $this->order1->id => '2800000', // Modifikasi DPP
            ],
        ]);

        $response->assertRedirect();

        $rfp = TravelRfp::where('rfp_number', 'RFP-REGRESS-001')->firstOrFail();
        $this->assertEquals(2800000.00, $rfp->total_dpp);

        // travel_rfp_orders memiliki dpp aktual
        $this->assertDatabaseHas('travel_rfp_orders', [
            'travel_rfp_id' => $rfp->id,
            'travel_order_id' => $this->order1->id,
            'dpp_amount' => 2800000.00,
        ]);

        // travel_orders.amount asli TIDAK BERUBAH (tetap 3.000.000)
        $this->assertEquals(3000000.00, (float) $this->order1->fresh()->amount);

        // Effective status menjadi UNPAID
        $this->assertEquals('UNPAID', $this->order1->fresh()->effective_status);
    }

    /**
     * 26 & 27 & 28 & 29. Finance monitoring, Mark as Paid, and effective status consistency.
     */
    public function test_finance_monitoring_mark_as_paid_and_effective_status(): void
    {
        VendorCreditLimit::create([
            'vendor_id' => $this->vendor->id,
            'credit_limit' => 50000000.00,
            'effective_date' => now()->toDateString(),
            'updated_by' => $this->financeUser->id,
        ]);

        $this->actingAs($this->gaHoUser)->post(route('travel.rfps.store'), [
            'rfp_number' => 'RFP-REGRESS-FIN',
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-REG-FIN-01',
            'travel_order_ids' => [$this->order1->id],
        ]);

        $rfp = TravelRfp::where('rfp_number', 'RFP-REGRESS-FIN')->firstOrFail();

        // 1. Finance dapat melihat detail RFP
        $respDetail = $this->actingAs($this->financeUser)->get(route('travel.finance.rfps.show', $rfp));
        $respDetail->assertStatus(200);
        $respDetail->assertSee('RFP-REGRESS-FIN');

        // 2. Finance Mark as Paid
        $respPay = $this->actingAs($this->financeUser)->post(route('travel.finance.rfps.mark-as-paid', $rfp), [
            'notes' => 'Pelunasan selesai via Mandiri Corporate',
        ]);
        $respPay->assertRedirect();

        $this->assertEquals('paid', $rfp->fresh()->status);
        $this->assertNotNull($rfp->fresh()->paid_at);

        // 3. Status efektif Travel Order menjadi PAID
        $this->assertEquals('PAID', $this->order1->fresh()->effective_status);

        // 4. Audit history tercatat
        $this->assertDatabaseHas('travel_rfp_status_histories', [
            'travel_rfp_id' => $rfp->id,
            'from_status' => 'unpaid',
            'to_status' => 'paid',
            'changed_by' => $this->financeUser->id,
        ]);
    }

    /**
     * 30. Administrator cannot lower credit limit below active used credit.
     */
    public function test_admin_cannot_lower_credit_limit_below_active_used_credit(): void
    {
        VendorCreditLimit::create([
            'vendor_id' => $this->vendor->id,
            'credit_limit' => 50000000.00,
            'effective_date' => now()->toDateString(),
            'updated_by' => $this->adminUser->id,
        ]);

        // Buat tagihan UNPAID sebesar 20.000.000
        TravelRfp::create([
            'rfp_number' => 'RFP-UNPAID-20M',
            'rfp_date' => now()->toDateString(),
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-20M',
            'total_dpp' => 20000000.00,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        // Admin mencoba menurunkan limit menjadi 15.000.000 (di bawah 20.000.000 yang sedang berjalan) -> DITOLAK
        $response = $this->actingAs($this->adminUser)->post(
            route('travel.vendors.credit-limit.update', $this->vendor),
            [
                'credit_limit' => '15000000',
                'effective_date' => now()->toDateString(),
                'reason' => 'Mencoba turunkan limit di bawah tagihan berjalan',
            ]
        );

        $response->assertSessionHasErrors('credit_limit');
        $this->assertEquals(50000000.00, (float) $this->vendor->fresh()->creditLimit->credit_limit);
    }
}
