<?php

namespace Tests\Feature\Travel;

use App\Models\Division;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Project;
use App\Models\Spd;
use App\Models\Travel\TravelBooking;
use App\Models\Travel\TravelInquiry;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\TravelVendorControl;
use App\Models\Travel\Vendor;
use App\Models\Travel\VendorCategoryContact;
use App\Models\User;
use App\Services\Travel\TravelRequestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeleteTravelRequestQueueTest extends TestCase
{
    use RefreshDatabase;

    protected User $hrdHoUser;
    protected User $siteRequestorA;
    protected User $siteRequestorB;
    protected Project $testProject;
    protected Employee $employeeA;
    protected Employee $employeeB;
    protected Vendor $testVendor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $division = Division::create(['name' => 'Human Resources', 'code' => 'HRD', 'is_active' => true]);
        $position = Position::create(['name' => 'Staff', 'code' => 'HR-01', 'division_id' => $division->id, 'is_active' => true]);

        $this->testProject = Project::create([
            'name' => 'Proyek Smelter Sumbawa',
            'location' => 'Sumbawa Barat',
            'cost_center' => 'CC-SBW-01',
        ]);

        $this->employeeA = Employee::create([
            'nik' => 'EMP-001',
            'nik_ktp' => '5207010101900001',
            'full_name' => 'Ahmad Fauzi',
            'email' => 'ahmad.fauzi@rapid-infra.co.id',
            'religion' => 'Islam',
            'gender' => 'male',
            'phone_number' => '081234567890',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'project_id' => $this->testProject->id,
            'employee_status' => 'permanent',
        ]);

        $this->employeeB = Employee::create([
            'nik' => 'EMP-002',
            'nik_ktp' => '5207010202920002',
            'full_name' => 'Bambang Pratama',
            'email' => 'bambang.pratama@rapid-infra.co.id',
            'religion' => 'Islam',
            'gender' => 'male',
            'phone_number' => '081298765432',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'project_id' => $this->testProject->id,
            'employee_status' => 'permanent',
        ]);

        // HR/GA HO User
        $this->hrdHoUser = User::create([
            'username' => 'mia.agustina',
            'email' => 'mia.agustina@rapid-infra.co.id',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->hrdHoUser->assignRole('HRD');

        // Requestor A (Site HR A)
        $this->siteRequestorA = User::create([
            'username' => 'site.requestor.a',
            'email' => 'site.a@rapid-infra.co.id',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->siteRequestorA->assignRole('HR/GA Site');

        // Requestor B (Site HR B)
        $this->siteRequestorB = User::create([
            'username' => 'site.requestor.b',
            'email' => 'site.b@rapid-infra.co.id',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->siteRequestorB->assignRole('HR/GA Site');

        // Vendor Setup
        $this->testVendor = Vendor::create([
            'code' => 'VND-01',
            'name' => 'PT Travel Mandiri',
            'email' => 'contact@travelmandiri.com',
            'is_active' => true,
        ]);

        VendorCategoryContact::create([
            'vendor_id' => $this->testVendor->id,
            'service_category' => 'flight',
            'email_to' => 'flight@travelmandiri.com',
            'is_active' => true,
        ]);

        TravelVendorControl::updateOrCreate(
            ['id' => 1],
            ['active_vendor_id' => $this->testVendor->id]
        );
    }

    /**
     * Skenario 1, 2, 3 & 9:
     * - HR/GA HO menghapus SPD Travel Request.
     * - SPD kembali muncul pada daftar SPD Available (jumlah Available bertambah).
     * - Data SPD asli dan status approval tetap utuh.
     * - SPD yang dikembalikan dapat digunakan untuk membuat Travel Request baru.
     */
    public function test_hr_ho_can_delete_spd_travel_request_and_spd_returns_to_available(): void
    {
        $spd = Spd::create([
            'spd_number' => 'SPD/2026/11/100',
            'document_year' => 2026,
            'document_sequence' => 100,
            'employee_id' => $this->employeeA->id,
            'project_id' => $this->testProject->id,
            'manager_id' => $this->employeeA->id,
            'approval_document_id' => $this->employeeA->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta (CGK)',
            'destination' => 'Sumbawa (SWQ)',
            'date_departure' => '2026-12-01',
            'date_return' => '2026-12-05',
            'total_days' => 5,
            'transportation' => 'plane',
            'preferred_airline' => 'Garuda Indonesia',
            'preferred_hotel' => 'Samawa Seaside Cottage',
            'ticket_booking_plan' => 'pp',
            'purpose' => 'Kunjungan Lapangan',
            'status' => 'approved',
            'created_by' => $this->hrdHoUser->id,
        ]);

        // 1. Sinkronkan SPD menjadi Travel Request (misal melalui merge / sync)
        $service = app(TravelRequestService::class);
        $tr = $service->mergeApprovedSpds([$spd->id], $this->hrdHoUser->id, 'Request awal');

        // Verifikasi bahwa sebelum penghapusan, SPD ini SUDAH TIDAK Available
        $queueRespBefore = $this->actingAs($this->hrdHoUser)->get(route('travel.requests.index'));
        $queueRespBefore->assertOk();
        $this->assertEquals(0, $queueRespBefore->viewData('availableSpdCount'));

        // 2. Tombol Hapus muncul pada halaman antrean untuk HR/GA HO
        $queueRespBefore->assertSee('action="' . route('travel.requests.destroy', $tr) . '"', false);
        $queueRespBefore->assertSee('Apakah Anda yakin ingin menghapus Permintaan Perjalanan ' . $tr->request_number, false);

        // 3. HR/GA HO menghapus Travel Request
        $deleteResp = $this->actingAs($this->hrdHoUser)->delete(route('travel.requests.destroy', $tr));
        $deleteResp->assertRedirect(route('travel.requests.index'));
        $deleteResp->assertSessionHas('success');

        // 4. Verifikasi Travel Request dan penumpangnya terhapus dari database
        $this->assertDatabaseMissing('travel_requests', ['id' => $tr->id]);
        $this->assertDatabaseMissing('travel_request_spds', ['travel_request_id' => $tr->id]);
        $this->assertDatabaseMissing('travel_request_passengers', ['travel_request_id' => $tr->id]);

        // 5. Verifikasi data SPD asli tetap 100% UTUH (Scenario 3)
        $freshSpd = $spd->fresh();
        $this->assertNotNull($freshSpd);
        $this->assertEquals('SPD/2026/11/100', $freshSpd->spd_number);
        $this->assertEquals('approved', $freshSpd->status);
        $this->assertEquals('Jakarta (CGK)', $freshSpd->from);
        $this->assertEquals('Sumbawa (SWQ)', $freshSpd->destination);
        $this->assertEquals('Samawa Seaside Cottage', $freshSpd->preferred_hotel);

        // 6. Verifikasi SPD kembali muncul pada SPD Available (Scenario 2 & 9)
        $queueRespAfter = $this->actingAs($this->hrdHoUser)->get(route('travel.requests.index'));
        $queueRespAfter->assertOk();
        $this->assertEquals(1, $queueRespAfter->viewData('availableSpdCount'));
        $this->assertTrue($queueRespAfter->viewData('mergeableSpds')->contains('id', $spd->id));

        // 7. Verifikasi SPD yang kembali available dapat digunakan untuk membuat Travel Request baru
        $newTr = $service->mergeApprovedSpds([$spd->id], $this->hrdHoUser->id, 'Request kedua setelah penghapusan');
        $this->assertNotNull($newTr);
        $this->assertEquals($spd->id, $newTr->spd_id);

        // Jumlah available kembali menjadi 0
        $queueRespFinal = $this->actingAs($this->hrdHoUser)->get(route('travel.requests.index'));
        $this->assertEquals(0, $queueRespFinal->viewData('availableSpdCount'));
    }

    /**
     * Skenario 4: Requestor menghapus Project Travel miliknya sendiri.
     */
    public function test_requestor_can_delete_their_own_project_travel_request(): void
    {
        $service = app(TravelRequestService::class);
        $tr = $service->createProjectTravelRequest([
            'project_id' => $this->testProject->id,
            'travel_category' => 'domestic',
            'request_date' => now()->toDateString(),
            'passengers' => [
                [
                    'passenger_name' => 'Dimas Anggara',
                    'id_card_type' => 'ktp',
                    'id_card_number' => '3271019988770001',
                    'gender' => 'male',
                    'service_type' => 'flight',
                    'origin' => 'Jakarta (CGK)',
                    'destination' => 'Medan (KNO)',
                    'ticket_booking_plan' => 'one_way',
                    'departure_date' => '2026-12-10',
                ],
            ],
        ], $this->siteRequestorA->id);

        $this->assertEquals($this->siteRequestorA->id, $tr->created_by);

        // Tombol delete muncul untuk Requestor A
        $queueResp = $this->actingAs($this->siteRequestorA)->get(route('travel.requests.index'));
        $queueResp->assertOk();
        $queueResp->assertSee('action="' . route('travel.requests.destroy', $tr) . '"', false);

        // Requestor A menghapus pengajuannya sendiri
        $delResp = $this->actingAs($this->siteRequestorA)->delete(route('travel.requests.destroy', $tr));
        $delResp->assertRedirect(route('travel.requests.index'));
        $delResp->assertSessionHas('success');

        $this->assertDatabaseMissing('travel_requests', ['id' => $tr->id]);
        $this->assertDatabaseMissing('travel_request_passengers', ['travel_request_id' => $tr->id]);
    }

    /**
     * Skenario 5 & 7: Requestor lain TIDAK DAPAT menghapus Project Travel milik user lain (403 Forbidden).
     */
    public function test_requestor_cannot_delete_other_users_project_travel_request(): void
    {
        $service = app(TravelRequestService::class);
        $tr = $service->createProjectTravelRequest([
            'project_id' => $this->testProject->id,
            'travel_category' => 'domestic',
            'request_date' => now()->toDateString(),
            'passengers' => [
                [
                    'passenger_name' => 'Dimas Anggara',
                    'id_card_type' => 'ktp',
                    'id_card_number' => '3271019988770001',
                    'gender' => 'male',
                    'service_type' => 'flight',
                    'origin' => 'Jakarta (CGK)',
                    'destination' => 'Medan (KNO)',
                    'ticket_booking_plan' => 'one_way',
                    'departure_date' => '2026-12-10',
                ],
            ],
        ], $this->siteRequestorA->id);

        // Requestor B tidak melihat tombol hapus
        $queueResp = $this->actingAs($this->siteRequestorB)->get(route('travel.requests.index'));
        $queueResp->assertDontSee('action="' . route('travel.requests.destroy', $tr) . '"', false);

        // Requestor B mencoba manipulasi HTTP DELETE langsung -> Harus 403 Forbidden
        $delResp = $this->actingAs($this->siteRequestorB)->delete(route('travel.requests.destroy', $tr));
        $delResp->assertStatus(403);

        $this->assertDatabaseHas('travel_requests', ['id' => $tr->id]);
    }

    /**
     * Skenario 6: HR/GA HO dapat melihat seluruh Project Travel, tetapi TIDAK DAPAT menghapus milik user lain.
     */
    public function test_hr_ho_can_view_all_project_travel_but_cannot_delete_other_users_project_travel(): void
    {
        $service = app(TravelRequestService::class);
        $tr = $service->createProjectTravelRequest([
            'project_id' => $this->testProject->id,
            'travel_category' => 'domestic',
            'request_date' => now()->toDateString(),
            'passengers' => [
                [
                    'passenger_name' => 'Dimas Anggara',
                    'id_card_type' => 'ktp',
                    'id_card_number' => '3271019988770001',
                    'gender' => 'male',
                    'service_type' => 'flight',
                    'origin' => 'Jakarta (CGK)',
                    'destination' => 'Medan (KNO)',
                    'ticket_booking_plan' => 'one_way',
                    'departure_date' => '2026-12-10',
                ],
            ],
        ], $this->siteRequestorA->id);

        // HR/GA HO dapat melihat pengajuan di halaman antrean
        $queueResp = $this->actingAs($this->hrdHoUser)->get(route('travel.requests.index'));
        $queueResp->assertOk();
        $queueResp->assertSee($tr->request_number);

        // Namun tombol hapus TIDAK MUNCUL untuk HR/GA HO pada baris pengajuan milik Requestor A
        $queueResp->assertDontSee('action="' . route('travel.requests.destroy', $tr) . '"', false);

        // Percobaan langsung HTTP DELETE oleh HR/GA HO ditolak (403 Forbidden)
        $delResp = $this->actingAs($this->hrdHoUser)->delete(route('travel.requests.destroy', $tr));
        $delResp->assertStatus(403);

        $this->assertDatabaseHas('travel_requests', ['id' => $tr->id]);
    }

    /**
     * Skenario 8: Request yang sudah memiliki downstream data (Inquiry / Booking)
     * dilindungi dari penghapusan dan tidak meninggalkan orphan records.
     */
    public function test_scenario_8_request_with_downstream_inquiry_or_booking_is_protected_from_deletion(): void
    {
        $service = app(TravelRequestService::class);
        $tr = $service->createProjectTravelRequest([
            'project_id' => $this->testProject->id,
            'travel_category' => 'domestic',
            'request_date' => now()->toDateString(),
            'passengers' => [
                [
                    'passenger_name' => 'Robert Kurniawan',
                    'id_card_type' => 'ktp',
                    'id_card_number' => '3171012345678901',
                    'gender' => 'male',
                    'service_type' => 'flight',
                    'origin' => 'Jakarta (CGK)',
                    'destination' => 'Surabaya (SUB)',
                    'ticket_booking_plan' => 'pp',
                    'departure_date' => '2026-12-15',
                ],
            ],
        ], $this->siteRequestorA->id);

        // Buat downstream inquiry aktif
        $inquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-202611-0001-FLT',
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->testVendor->id,
            'sender_email' => 'hr@rapid-infra.co.id',
            'recipient_email' => 'flight@travelmandiri.com',
            'status' => 'pending',
            'created_by' => $this->hrdHoUser->id,
        ]);

        // Requestor A mencoba menghapus request yang sudah memiliki inquiry
        $deleteResp = $this->actingAs($this->siteRequestorA)->delete(route('travel.requests.destroy', $tr));
        $deleteResp->assertRedirect(route('travel.requests.index'));
        $deleteResp->assertSessionHas('error');

        // Verifikasi tidak ada data yang terhapus dan tidak ada orphan record
        $this->assertDatabaseHas('travel_requests', ['id' => $tr->id]);
        $this->assertDatabaseHas('travel_inquiries', ['id' => $inquiry->id]);
        $this->assertEquals($tr->id, $inquiry->fresh()->travel_request_id);
    }

    /**
     * Regression Test Bug Fix:
     * Travel Request berstatus APPROVED (baik SPD maupun Project) TIDAK BOLEH menampilkan tombol Hapus,
     * dan manipulasi HTTP DELETE langsung wajib ditolak dengan status 403 Forbidden.
     */
    public function test_approved_spd_travel_request_cannot_be_deleted_and_hides_delete_button(): void
    {
        $spd = Spd::create([
            'spd_number' => 'SPD/2026/11/200',
            'document_year' => 2026,
            'document_sequence' => 200,
            'employee_id' => $this->employeeA->id,
            'project_id' => $this->testProject->id,
            'manager_id' => $this->employeeA->id,
            'approval_document_id' => $this->employeeA->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta (CGK)',
            'destination' => 'Sumbawa (SWQ)',
            'date_departure' => '2026-12-01',
            'date_return' => '2026-12-05',
            'total_days' => 5,
            'transportation' => 'plane',
            'ticket_booking_plan' => 'pp',
            'purpose' => 'Meeting Proyek',
            'status' => 'approved',
            'created_by' => $this->hrdHoUser->id,
        ]);

        $service = app(TravelRequestService::class);
        $tr = $service->mergeApprovedSpds([$spd->id], $this->hrdHoUser->id, 'Request disetujui');

        // Set status Travel Request menjadi 'approved'
        $tr->update(['status' => 'approved']);

        // 1. UI: Tombol hapus TIDAK BOLEH muncul pada antrean untuk request yang berstatus APPROVED
        $queueResp = $this->actingAs($this->hrdHoUser)->get(route('travel.requests.index'));
        $queueResp->assertOk();
        $queueResp->assertSee($tr->request_number);
        $queueResp->assertDontSee('action="' . route('travel.requests.destroy', $tr) . '"', false);

        // 2. HTTP: Percobaan HTTP DELETE langsung wajib ditolak dengan 403 Forbidden
        $delResp = $this->actingAs($this->hrdHoUser)->delete(route('travel.requests.destroy', $tr));
        $delResp->assertStatus(403);

        $this->assertDatabaseHas('travel_requests', ['id' => $tr->id]);
    }

    /**
     * Regression Test Bug Fix:
     * Requestor pembuat Project Travel Request TIDAK DAPAT menghapus request miliknya jika statusnya sudah APPROVED,
     * tombol Hapus disembunyikan dan HTTP DELETE langsung ditolak 403.
     */
    public function test_approved_project_travel_request_cannot_be_deleted_by_creator_and_hides_delete_button(): void
    {
        $service = app(TravelRequestService::class);
        $tr = $service->createProjectTravelRequest([
            'project_id' => $this->testProject->id,
            'travel_category' => 'domestic',
            'request_date' => now()->toDateString(),
            'passengers' => [
                [
                    'passenger_name' => 'Dimas Anggara',
                    'id_card_type' => 'ktp',
                    'id_card_number' => '3271019988770001',
                    'gender' => 'male',
                    'service_type' => 'flight',
                    'origin' => 'Jakarta (CGK)',
                    'destination' => 'Medan (KNO)',
                    'ticket_booking_plan' => 'one_way',
                    'departure_date' => '2026-12-10',
                ],
            ],
        ], $this->siteRequestorA->id);

        // Ubah status menjadi 'approved'
        $tr->update(['status' => 'approved']);

        // 1. UI: Requestor A tidak melihat tombol hapus
        $queueResp = $this->actingAs($this->siteRequestorA)->get(route('travel.requests.index'));
        $queueResp->assertOk();
        $queueResp->assertSee($tr->request_number);
        $queueResp->assertDontSee('action="' . route('travel.requests.destroy', $tr) . '"', false);

        // 2. HTTP: Requestor A mencoba DELETE langsung -> 403 Forbidden
        $delResp = $this->actingAs($this->siteRequestorA)->delete(route('travel.requests.destroy', $tr));
        $delResp->assertStatus(403);

        $this->assertDatabaseHas('travel_requests', ['id' => $tr->id]);
    }

    /**
     * Regression Test: Seluruh status non-pending ditolak dari penghapusan.
     */
    public function test_all_non_pending_statuses_reject_deletion(): void
    {
        $service = app(TravelRequestService::class);
        $tr = $service->createProjectTravelRequest([
            'project_id' => $this->testProject->id,
            'travel_category' => 'domestic',
            'request_date' => now()->toDateString(),
            'passengers' => [
                [
                    'passenger_name' => 'Dimas Anggara',
                    'id_card_type' => 'ktp',
                    'id_card_number' => '3271019988770001',
                    'gender' => 'male',
                    'service_type' => 'flight',
                    'origin' => 'Jakarta (CGK)',
                    'destination' => 'Medan (KNO)',
                    'ticket_booking_plan' => 'one_way',
                    'departure_date' => '2026-12-10',
                ],
            ],
        ], $this->siteRequestorA->id);

        $nonPendingStatuses = ['approved', 'in_inquiry', 'quoted', 'booked', 'ticket_issued', 'completed', 'cancelled'];

        foreach ($nonPendingStatuses as $status) {
            $tr->update(['status' => $status]);

            // Policy must return false
            $this->assertFalse(
                $this->siteRequestorA->can('delete', $tr),
                "Status {$status} should not be deletable."
            );

            // HTTP DELETE must return 403
            $delResp = $this->actingAs($this->siteRequestorA)->delete(route('travel.requests.destroy', $tr));
            $delResp->assertStatus(403);
        }
    }
}
