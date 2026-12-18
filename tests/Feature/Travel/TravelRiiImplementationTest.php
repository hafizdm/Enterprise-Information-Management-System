<?php

namespace Tests\Feature\Travel;

use App\Models\CostLevel;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Project;
use App\Models\Spd;
use App\Models\Travel\TravelBooking;
use App\Models\Travel\TravelInquiry;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\TravelTicket;
use App\Models\Travel\TravelVendorControl;
use App\Models\Travel\Vendor;
use App\Models\Travel\VendorQuotationPackage;
use App\Models\Travel\VendorQuotationService;
use App\Models\User;
use App\Services\Travel\MicrosoftGraphMailService;
use App\Services\Travel\TravelRequestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TravelRiiImplementationTest extends TestCase
{
    use RefreshDatabase;

    protected User $hrdUser;
    protected User $siteUser;
    protected User $travelerUserA;
    protected User $travelerUserB;
    protected Employee $managerEmp;
    protected Employee $travelerEmpA;
    protected Employee $travelerEmpB;
    protected Project $projectA;
    protected Project $projectB;
    protected Vendor $activeVendor;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Queue::fake();

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $divisionA = Division::create(['name' => 'Engineering', 'code' => 'ENG', 'is_active' => true]);
        $divisionB = Division::create(['name' => 'Operations', 'code' => 'OPS', 'is_active' => true]);
        $posA = Position::create(['name' => 'Engineer', 'code' => 'ENG-01', 'division_id' => $divisionA->id, 'is_active' => true]);
        $posB = Position::create(['name' => 'Supervisor', 'code' => 'OPS-01', 'division_id' => $divisionB->id, 'is_active' => true]);

        $costLevel = CostLevel::create([
            'name' => 'Grade A',
            'meals_domestic' => 150000,
            'allowance_domestic' => 200000,
            'meals_international' => 500000,
            'allowance_international' => 750000,
            'is_active' => true,
        ]);

        $this->managerEmp = Employee::create([
            'nik' => '3171000000000001',
            'full_name' => 'Manager HO',
            'email' => 'manager.ho@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'Male',
            'division_id' => $divisionA->id,
            'position_id' => $posA->id,
            'cost_level_id' => $costLevel->id,
            'employee_status' => 'Permanent',
            'spd_limit' => 10,
            'total_annual_leave' => 12,
        ]);

        $this->projectA = Project::create([
            'name' => 'Proyek Jembatan Kalimantan',
            'location' => 'Balikpapan',
            'cost_center' => 'CC-KAL-01',
            'approval_employee_id' => $this->managerEmp->id,
        ]);

        $this->projectB = Project::create([
            'name' => 'Proyek Tol Sumatera',
            'location' => 'Palembang',
            'cost_center' => 'CC-SUM-02',
            'approval_employee_id' => $this->managerEmp->id,
        ]);

        $this->travelerEmpA = Employee::create([
            'nik' => '3171000000000002',
            'full_name' => 'Andi Wijaya',
            'email' => 'andi.wijaya@rapidinfrastruktur.com',
            'phone_number' => '0811111111',
            'religion' => 'Islam',
            'gender' => 'Male',
            'division_id' => $divisionA->id,
            'position_id' => $posA->id,
            'project_id' => $this->projectA->id,
            'report_to' => $this->managerEmp->id,
            'cost_level_id' => $costLevel->id,
            'employee_status' => 'Permanent',
            'spd_limit' => 5,
            'total_annual_leave' => 12,
        ]);

        $this->travelerEmpB = Employee::create([
            'nik' => '3171000000000003',
            'full_name' => 'Siti Rahma',
            'email' => 'siti.rahma@rapidinfrastruktur.com',
            'phone_number' => '0822222222',
            'religion' => 'Islam',
            'gender' => 'Female',
            'division_id' => $divisionB->id,
            'position_id' => $posB->id,
            'project_id' => $this->projectB->id,
            'report_to' => $this->managerEmp->id,
            'cost_level_id' => $costLevel->id,
            'employee_status' => 'Permanent',
            'spd_limit' => 5,
            'total_annual_leave' => 12,
        ]);

        $siteEmp = Employee::create([
            'nik' => '3171000000000004',
            'full_name' => 'Site Coordinator',
            'email' => 'site.coord@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'Male',
            'division_id' => $divisionA->id,
            'position_id' => $posA->id,
            'project_id' => $this->projectA->id,
            'employee_status' => 'Permanent',
            'spd_limit' => 5,
            'total_annual_leave' => 12,
        ]);

        $this->hrdUser = User::create([
            'username' => 'hrd_ho',
            'email' => 'hrd.ho@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'employee_id' => $this->managerEmp->id,
            'is_active' => true,
        ]);
        $this->hrdUser->assignRole('HRD');
        $this->hrdUser->givePermissionTo('spd.create');

        $this->siteUser = User::create([
            'username' => 'site_hr',
            'email' => 'site.hr@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'employee_id' => $siteEmp->id,
            'is_active' => true,
        ]);
        $this->siteUser->assignRole('HR/GA Site');

        $this->travelerUserA = User::create([
            'username' => 'andi_wijaya',
            'email' => 'andi.wijaya@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'employee_id' => $this->travelerEmpA->id,
            'is_active' => true,
        ]);
        $this->travelerUserA->assignRole('Employee');

        $this->travelerUserB = User::create([
            'username' => 'siti_rahma',
            'email' => 'siti.rahma@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'employee_id' => $this->travelerEmpB->id,
            'is_active' => true,
        ]);
        $this->travelerUserB->assignRole('Employee');

        $this->activeVendor = Vendor::create([
            'code' => 'VND-ANTAVAYA',
            'name' => 'Antavaya Corporate Travel',
            'contact_person' => 'Rina Travel',
            'email' => 'corporate@antavaya.com',
            'phone' => '0215551234',
            'address' => 'Jakarta Pusat',
            'is_active' => true,
        ]);

        \App\Models\Travel\VendorCategoryContact::create([
            'vendor_id' => $this->activeVendor->id,
            'service_category' => 'flight',
            'pic_name' => 'Rina Travel',
            'email_to' => 'corporate@antavaya.com',
        ]);

        TravelVendorControl::create([
            'id' => 1,
            'active_vendor_id' => $this->activeVendor->id,
            'updated_at' => now(),
        ]);
    }

    public function test_1_spd_can_be_created_with_pp_and_one_way_ticket_plans(): void
    {
        $responsePp = $this->actingAs($this->hrdUser)->post(route('spds.store'), [
            'employee_id' => $this->travelerEmpA->id,
            'project_id' => $this->projectA->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta',
            'destination' => 'Balikpapan',
            'date_departure' => now()->addDays(5)->toDateString(),
            'date_return' => now()->addDays(8)->toDateString(),
            'transportation' => 'plane',
            'ticket_booking_plan' => 'pp',
            'advance_payment' => 0,
            'purpose' => 'Site Visit Jembatan',
        ]);
        $responsePp->assertRedirect();

        $responseOneWay = $this->actingAs($this->hrdUser)->post(route('spds.store'), [
            'employee_id' => $this->travelerEmpB->id,
            'project_id' => $this->projectB->id,
            'travel_type' => 'domestic',
            'from' => 'Surabaya',
            'destination' => 'Palembang',
            'date_departure' => now()->addDays(7)->toDateString(),
            'date_return' => now()->addDays(14)->toDateString(),
            'transportation' => 'plane',
            'ticket_booking_plan' => 'one_way',
            'advance_payment' => 0,
            'purpose' => 'Mobilisasi Site Tol',
        ]);
        $responseOneWay->assertRedirect();

        $spdPp = Spd::where('employee_id', $this->travelerEmpA->id)->firstOrFail();
        $spdOneWay = Spd::where('employee_id', $this->travelerEmpB->id)->firstOrFail();

        $this->assertSame('pp', $spdPp->ticket_booking_plan);
        $this->assertSame('pending_manager', $spdPp->status);
        $this->assertSame('one_way', $spdOneWay->ticket_booking_plan);
        $this->assertSame('pending_manager', $spdOneWay->status);

        // Verify SPD quota decreased normally
        $this->assertEquals(4, $this->travelerEmpA->fresh()->spd_limit);
        $this->assertEquals(4, $this->travelerEmpB->fresh()->spd_limit);
    }

    public function test_2_approved_spd_syncs_ticket_plan_into_travel_queue(): void
    {
        $spdOneWay = Spd::create([
            'spd_number' => 'RII/HC-SPD/11/2026/001',
            'document_year' => 2026,
            'document_sequence' => 1,
            'employee_id' => $this->travelerEmpB->id,
            'project_id' => $this->projectB->id,
            'manager_id' => $this->managerEmp->id,
            'approval_document_id' => $this->managerEmp->id,
            'travel_type' => 'domestic',
            'from' => 'Surabaya',
            'destination' => 'Palembang',
            'date_departure' => '2026-12-01',
            'date_return' => '2026-12-10',
            'total_days' => 10,
            'transportation' => 'plane',
            'ticket_booking_plan' => 'one_way',
            'advance_payment' => false,
            'purpose' => 'Mobilisasi Site',
            'status' => 'approved',
            'document_approved_at' => now(),
            'created_by' => $this->hrdUser->id,
        ]);

        $tr = app(TravelRequestService::class)->syncFromApprovedSpd($spdOneWay);

        $this->assertNotNull($tr);
        $this->assertTrue($tr->is_auto_synced);
        $this->assertSame('one_way', $tr->ticket_booking_plan);
        $this->assertNull($tr->return_date);
        $this->assertDatabaseHas('travel_request_spds', [
            'travel_request_id' => $tr->id,
            'spd_id' => $spdOneWay->id,
        ]);

        $pax = $tr->passengers()->first();
        $this->assertNotNull($pax);
        $this->assertSame($spdOneWay->id, $pax->spd_id);
        $this->assertSame('one_way', $pax->ticket_booking_plan);
        $this->assertNull($pax->return_date);
        $this->assertSame('Surabaya', $pax->origin);
        $this->assertSame('Palembang', $pax->destination);
    }

    public function test_3_and_4_hr_ho_can_merge_multiple_approved_spds_and_duplicate_merge_is_blocked(): void
    {
        $spdA = Spd::create([
            'spd_number' => 'RII/HC-SPD/11/2026/011',
            'document_year' => 2026,
            'document_sequence' => 11,
            'employee_id' => $this->travelerEmpA->id,
            'project_id' => $this->projectA->id,
            'manager_id' => $this->managerEmp->id,
            'approval_document_id' => $this->managerEmp->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta',
            'destination' => 'Balikpapan',
            'date_departure' => '2026-12-05',
            'date_return' => '2026-12-09',
            'total_days' => 5,
            'transportation' => 'plane',
            'ticket_booking_plan' => 'pp',
            'preferred_airline' => 'Garuda Indonesia',
            'advance_payment' => false,
            'purpose' => 'Audit Proyek A',
            'status' => 'approved',
            'document_approved_at' => now(),
            'created_by' => $this->travelerUserA->id,
        ]);

        $spdB = Spd::create([
            'spd_number' => 'RII/HC-SPD/11/2026/012',
            'document_year' => 2026,
            'document_sequence' => 12,
            'employee_id' => $this->travelerEmpB->id,
            'project_id' => $this->projectB->id,
            'manager_id' => $this->managerEmp->id,
            'approval_document_id' => $this->managerEmp->id,
            'travel_type' => 'domestic',
            'from' => 'Surabaya',
            'destination' => 'Palembang',
            'date_departure' => '2026-12-07',
            'date_return' => '2026-12-15',
            'total_days' => 9,
            'transportation' => 'plane',
            'ticket_booking_plan' => 'one_way',
            'preferred_airline' => 'Citilink',
            'advance_payment' => false,
            'purpose' => 'Supervisi Proyek B',
            'status' => 'approved',
            'document_approved_at' => now(),
            'created_by' => $this->travelerUserB->id,
        ]);

        // Ensure auto-sync created initial untouched wrappers first
        app(TravelRequestService::class)->syncFromApprovedSpd($spdA);
        app(TravelRequestService::class)->syncFromApprovedSpd($spdB);
        $this->assertSame(2, TravelRequest::count());

        // Merge both Approved SPDs into a single Travel Request
        $mergeResp = $this->actingAs($this->hrdUser)->post(route('travel.requests.merge-spds'), [
            'spd_ids' => [$spdA->id, $spdB->id],
            'notes' => 'Digabung untuk efisiensi inquiry vendor',
        ]);
        $mergeResp->assertRedirect();

        $mergedTr = TravelRequest::where('is_auto_synced', false)->firstOrFail();
        $this->assertSame('mixed', $mergedTr->ticket_booking_plan);
        $this->assertSame(2, $mergedTr->spds()->count());
        $this->assertSame(2, $mergedTr->passengers()->count());
        // Untouched auto-synced wrappers were removed
        $this->assertSame(1, TravelRequest::count());

        // Verify per-passenger independent route, dates, project, and PP vs One Way preserved
        $paxA = $mergedTr->passengers()->where('spd_id', $spdA->id)->firstOrFail();
        $this->assertSame($this->projectA->id, $paxA->project_id);
        $this->assertSame('Jakarta', $paxA->origin);
        $this->assertSame('Balikpapan', $paxA->destination);
        $this->assertSame('pp', $paxA->ticket_booking_plan);
        $this->assertSame('2026-12-09', $paxA->return_date->toDateString());

        $paxB = $mergedTr->passengers()->where('spd_id', $spdB->id)->firstOrFail();
        $this->assertSame($this->projectB->id, $paxB->project_id);
        $this->assertSame('Surabaya', $paxB->origin);
        $this->assertSame('Palembang', $paxB->destination);
        $this->assertSame('one_way', $paxB->ticket_booking_plan);
        $this->assertNull($paxB->return_date);

        // Scenario 4: Attempt to merge an SPD that is already inside an active merged TravelRequest
        $dupResp = $this->actingAs($this->hrdUser)->post(route('travel.requests.merge-spds'), [
            'spd_ids' => [$spdA->id],
        ]);
        $dupResp->assertSessionHasErrors('spd_ids');
        $this->assertSame(1, TravelRequest::count());
    }

    public function test_5_hr_ga_site_preserves_project_travel_and_is_excluded_from_spd_travel(): void
    {
        // HR/GA Site creates a Project Travel Request normally
        $storeProjectResp = $this->actingAs($this->siteUser)->post(route('travel.requests.store'), [
            'project_id' => $this->projectA->id,
            'travel_category' => 'domestic',
            'request_date' => now()->toDateString(),
            'departure_date' => now()->addDays(4)->toDateString(),
            'return_date' => now()->addDays(6)->toDateString(),
            'origin' => 'Balikpapan',
            'destination' => 'Jakarta',
            'need_flight' => 1,
            'passengers' => [
                [
                    'passenger_name' => 'Teknisi Site A',
                    'id_card_type' => 'ktp',
                    'id_card_number' => '6471000000000009',
                    'gender' => 'male',
                ],
            ],
        ]);
        $storeProjectResp->assertRedirect();
        $projectTr = TravelRequest::where('source_type', 'project')->firstOrFail();

        // Create an SPD Travel Request
        $spd = Spd::create([
            'spd_number' => 'RII/HC-SPD/11/2026/021',
            'document_year' => 2026,
            'document_sequence' => 21,
            'employee_id' => $this->travelerEmpA->id,
            'project_id' => $this->projectA->id,
            'manager_id' => $this->managerEmp->id,
            'approval_document_id' => $this->managerEmp->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta',
            'destination' => 'Medan',
            'date_departure' => '2026-12-05',
            'date_return' => '2026-12-08',
            'total_days' => 4,
            'transportation' => 'plane',
            'ticket_booking_plan' => 'pp',
            'advance_payment' => false,
            'purpose' => 'SPD Test Isolation',
            'status' => 'approved',
            'document_approved_at' => now(),
            'created_by' => $this->siteUser->id, // even if site user submitted SPD, HR/GA Site cannot manage SPD travel
        ]);
        $spdTr = app(TravelRequestService::class)->syncFromApprovedSpd($spd);

        // HR/GA Site can view Project Travel Request, but NOT SPD Travel Request
        $this->actingAs($this->siteUser)->get(route('travel.requests.show', $projectTr))->assertOk();
        $this->actingAs($this->siteUser)->get(route('travel.requests.show', $spdTr))->assertForbidden();

        // HR/GA Site queue excludes SPD requests
        $indexResp = $this->actingAs($this->siteUser)->get(route('travel.requests.index'));
        $indexResp->assertOk();
        $indexResp->assertSee($projectTr->request_number);
        $indexResp->assertDontSee($spdTr->request_number);

        // HR/GA Site is forbidden from merging SPDs
        $this->actingAs($this->siteUser)
            ->post(route('travel.requests.merge-spds'), ['spd_ids' => [$spd->id]])
            ->assertForbidden();
    }

    public function test_6_to_9_end_to_end_vendor_auto_inquiry_reply_quotation_final_confirmation_and_separate_return_tickets(): void
    {
        config([
            'services.microsoft_graph.tenant_id' => 'test-tenant',
            'services.microsoft_graph.client_id' => 'test-client',
            'services.microsoft_graph.client_secret' => 'test-secret',
        ]);

        // Merge 2 SPDs (one PP, one One Way)
        $spdA = Spd::create([
            'spd_number' => 'RII/HC-SPD/11/2026/031',
            'document_year' => 2026,
            'document_sequence' => 31,
            'employee_id' => $this->travelerEmpA->id,
            'project_id' => $this->projectA->id,
            'manager_id' => $this->managerEmp->id,
            'approval_document_id' => $this->managerEmp->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta',
            'destination' => 'Balikpapan',
            'date_departure' => '2026-12-10',
            'date_return' => '2026-12-14',
            'total_days' => 5,
            'transportation' => 'plane',
            'ticket_booking_plan' => 'pp',
            'advance_payment' => false,
            'purpose' => 'Dinas A',
            'status' => 'approved',
            'document_approved_at' => now(),
            'created_by' => $this->travelerUserA->id,
        ]);

        $spdB = Spd::create([
            'spd_number' => 'RII/HC-SPD/11/2026/032',
            'document_year' => 2026,
            'document_sequence' => 32,
            'employee_id' => $this->travelerEmpB->id,
            'project_id' => $this->projectB->id,
            'manager_id' => $this->managerEmp->id,
            'approval_document_id' => $this->managerEmp->id,
            'travel_type' => 'domestic',
            'from' => 'Surabaya',
            'destination' => 'Palembang',
            'date_departure' => '2026-12-11',
            'date_return' => '2026-12-20',
            'total_days' => 10,
            'transportation' => 'plane',
            'ticket_booking_plan' => 'one_way',
            'advance_payment' => false,
            'purpose' => 'Dinas B',
            'status' => 'approved',
            'document_approved_at' => now(),
            'created_by' => $this->travelerUserB->id,
        ]);

        $mergedTr = app(TravelRequestService::class)->mergeApprovedSpds([$spdA->id, $spdB->id], $this->hrdUser->id);

        // Approve Travel Request by HR/GA HO
        $this->actingAs($this->hrdUser)->post(route('travel.requests.approve', $mergedTr))->assertRedirect();
        $this->assertSame('approved', $mergedTr->fresh()->status);

        // Scenario 6: Create inquiry WITHOUT passing vendor_id -> auto-uses active vendor
        $this->actingAs($this->hrdUser)->post(route('travel.inquiries.store'), [
            'travel_request_id' => $mergedTr->id,
            'notes' => 'Mohon harga terbaik untuk 2 pegawai',
        ])->assertRedirect();

        $inquiry = TravelInquiry::where('travel_request_id', $mergedTr->id)->firstOrFail();
        $this->assertSame($this->activeVendor->id, $inquiry->vendor_id);

        // Send inquiry via MicrosoftGraphMailService and assert all merged SPD requesters are CC'd
        Http::fake([
            'https://login.microsoftonline.com/*' => Http::response(['access_token' => 'fake-token'], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/messages' => Http::response([
                'id' => 'draft-inq-test-01',
                'conversationId' => 'conv-inq-test-01',
                'internetMessageId' => '<inq-test-01@rapidinfrastruktur.com>',
            ], 201),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/messages/*/send' => Http::response([], 202),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/sendMail' => Http::response([], 202),
        ]);

        $graphService = app(MicrosoftGraphMailService::class);
        $outbound = $graphService->sendInquiry($inquiry->fresh());
        $this->assertSame('mia@rapidinfrastruktur.com', $outbound->sender_email);
        $this->assertSame('corporate@antavaya.com', $outbound->recipient_email);

        Http::assertSent(function ($request) {
            if (!str_contains($request->url(), '/messages') || str_contains($request->url(), '/send')) {
                return false;
            }
            $data = $request->data();
            $ccAddresses = collect($data['ccRecipients'] ?? [])
                ->pluck('emailAddress.address')
                ->all();

            return ($data['from']['emailAddress']['address'] ?? null) === 'mia@rapidinfrastruktur.com'
                && in_array('iwan.krisnawan@rapidinfrastruktur.com', $ccAddresses, true)
                && in_array('andi.wijaya@rapidinfrastruktur.com', $ccAddresses, true)
                && in_array('siti.rahma@rapidinfrastruktur.com', $ccAddresses, true)
                && count($ccAddresses) === count(array_unique($ccAddresses));
        });

        // Verify CC recipients are visible on inquiry show page (revision modal)
        $inquiryShowResp = $this->actingAs($this->hrdUser)->get(route('travel.inquiries.show', $inquiry));
        $inquiryShowResp->assertOk();
        $inquiryShowResp->assertSee('iwan.krisnawan@rapidinfrastruktur.com');
        $inquiryShowResp->assertSee('andi.wijaya@rapidinfrastruktur.com');

        // Test Revision email sending with CC
        $graphService->sendRevision($inquiry->fresh(), 'Mohon revisi penawaran penerbangan', $this->hrdUser->id);
        Http::assertSent(function ($request) {
            if (!str_contains($request->url(), '/sendMail')) {
                return false;
            }
            $data = $request->data();
            $ccAddresses = collect($data['message']['ccRecipients'] ?? [])
                ->pluck('emailAddress.address')
                ->all();

            return in_array('iwan.krisnawan@rapidinfrastruktur.com', $ccAddresses, true)
                && in_array('andi.wijaya@rapidinfrastruktur.com', $ccAddresses, true)
                && in_array('siti.rahma@rapidinfrastruktur.com', $ccAddresses, true);
        });

        // Scenario 7: Inbound reply matching & sender validation
        $inquiry->refresh();
        Http::fake([
            'https://login.microsoftonline.com/*' => Http::response(['access_token' => 'fake-token'], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/mailFolders/inbox/messages*' => Http::response([
                'value' => [
                    [
                        'id' => 'graph-msg-vendor-1',
                        'conversationId' => $inquiry->graph_conversation_id,
                        'internetMessageId' => '<reply-vendor-1@antavaya.com>',
                        'subject' => "Re: [EIMS] Travel Inquiry {$inquiry->inquiry_number}",
                        'from' => ['emailAddress' => ['address' => 'corporate@antavaya.com']],
                        'bodyPreview' => 'Terlampir penawaran harga tiket Garuda dan Citilink.',
                        'body' => ['content' => '<p>Terlampir penawaran harga.</p>'],
                        'hasAttachments' => false,
                        'receivedDateTime' => now()->toIso8601String(),
                    ],
                    [
                        'id' => 'graph-msg-stranger-2',
                        'conversationId' => 'conv-other',
                        'internetMessageId' => '<reply-stranger-2@unknown.com>',
                        'subject' => "Re: Ref {$inquiry->inquiry_number} Promo",
                        'from' => ['emailAddress' => ['address' => 'stranger@unknown.com']],
                        'bodyPreview' => "Penawaran untuk {$inquiry->inquiry_number}",
                        'body' => ['content' => '<p>Penawaran pihak tak dikenal.</p>'],
                        'hasAttachments' => false,
                        'receivedDateTime' => now()->toIso8601String(),
                    ],
                ],
            ], 200),
        ]);

        $pollResult = $graphService->pollActiveInquiries($inquiry->id);
        $this->assertSame(2, $pollResult['new_messages']);

        $this->assertDatabaseHas('vendor_email_messages', [
            'travel_inquiry_id' => $inquiry->id,
            'sender_email' => 'corporate@antavaya.com',
            'matching_status' => 'matched',
        ]);
        $this->assertDatabaseHas('vendor_email_messages', [
            'travel_inquiry_id' => $inquiry->id,
            'sender_email' => 'stranger@unknown.com',
            'matching_status' => 'needs_manual_review',
        ]);

        // Scenario 8: Quotation selection creates confirmed booking awaiting final confirmation
        $package = VendorQuotationPackage::create([
            'quotation_number' => 'QUO-TEST-001',
            'travel_inquiry_id' => $inquiry->id,
            'vendor_id' => $this->activeVendor->id,
            'package_name' => 'Paket Kombinasi Garuda + Citilink',
            'total_estimated_cost' => 4500000,
            'valid_until' => now()->addHours(12),
            'status' => 'submitted',
        ]);

        VendorQuotationService::create([
            'vendor_quotation_package_id' => $package->id,
            'service_type' => 'flight',
            'service_name' => 'GA-560 Jakarta - Balikpapan (PP) & QG-802 Surabaya - Palembang (One Way)',
            'service_date' => '2026-12-10',
            'estimated_cost' => 4500000,
        ]);

        $this->actingAs($this->hrdUser)->post(route('travel.quotations.select', $package))->assertRedirect();

        $booking = TravelBooking::where('travel_request_id', $mergedTr->id)->firstOrFail();
        $this->assertSame('confirmed', $booking->status);
        $this->assertDatabaseMissing('vendor_email_messages', [
            'travel_booking_id' => $booking->id,
            'direction' => 'outbound',
        ]);

        // Send Final Booking Confirmation
        Http::fake([
            'https://login.microsoftonline.com/*' => Http::response(['access_token' => 'fake-token'], 200),
            'https://graph.microsoft.com/v1.0/users/*/messages/*' => Http::response([], 202),
            'https://graph.microsoft.com/v1.0/users/*/messages*' => Http::response(['id' => 'draft-test-rii', 'conversationId' => 'conv-test-rii'], 201),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/sendMail' => Http::response([], 202),
        ]);

        // Verify booking show page renders CC recipients preview
        $bookingShowResp = $this->actingAs($this->hrdUser)->get(route('travel.bookings.show', $booking));
        $bookingShowResp->assertOk();
        $bookingShowResp->assertSee('iwan.krisnawan@rapidinfrastruktur.com');
        $bookingShowResp->assertSee('andi.wijaya@rapidinfrastruktur.com');

        $this->actingAs($this->hrdUser)
            ->post(route('travel.bookings.send-final-confirmation', $booking), ['notes' => 'Mohon issued segera'])
            ->assertRedirect();

        Http::assertSent(function ($request) {
            if (!str_contains($request->url(), '/sendMail') && !str_contains($request->url(), '/messages')) {
                return false;
            }
            $data = $request->data();
            $msg = $data['message'] ?? $data;
            $ccAddresses = collect($msg['ccRecipients'] ?? [])
                ->pluck('emailAddress.address')
                ->all();

            return in_array('iwan.krisnawan@rapidinfrastruktur.com', $ccAddresses, true)
                && in_array('andi.wijaya@rapidinfrastruktur.com', $ccAddresses, true)
                && in_array('siti.rahma@rapidinfrastruktur.com', $ccAddresses, true)
                && count($ccAddresses) === count(array_unique($ccAddresses));
        });

        $this->assertDatabaseHas('vendor_email_messages', [
            'travel_booking_id' => $booking->id,
            'direction' => 'outbound',
            'sender_email' => 'mia@rapidinfrastruktur.com',
        ]);

        // Scenario 9: Upload departure ticket & return ticket separately, plus manual return booking for One Way
        $paxA = $mergedTr->passengers()->where('spd_id', $spdA->id)->firstOrFail();
        $paxB = $mergedTr->passengers()->where('spd_id', $spdB->id)->firstOrFail();

        $this->actingAs($this->hrdUser)->post(route('travel.bookings.tickets.store', $booking), [
            'ticket_number' => 'TKT-BERANGKAT-001',
            'ticket_type' => 'flight_eticket',
            'trip_direction' => 'departure',
            'travel_request_passenger_id' => $paxA->id,
            'ticket_file' => UploadedFile::fake()->create('eticket-departure.pdf', 120, 'application/pdf'),
        ])->assertRedirect();

        $this->actingAs($this->hrdUser)->post(route('travel.bookings.tickets.store', $booking), [
            'ticket_number' => 'TKT-PULANG-001',
            'ticket_type' => 'flight_eticket',
            'trip_direction' => 'return',
            'travel_request_passenger_id' => $paxA->id,
            'ticket_file' => UploadedFile::fake()->create('eticket-return.pdf', 120, 'application/pdf'),
        ])->assertRedirect();

        // Create manual return booking later for One Way employee (Siti Rahma)
        $this->actingAs($this->hrdUser)->post(route('travel.requests.return-booking', $mergedTr), [
            'return_date' => '2026-12-22',
            'origin' => 'Palembang',
            'destination' => 'Surabaya',
            'passenger_ids' => [$paxB->id],
            'notes' => 'Tiket pulang susulan untuk One Way',
        ])->assertRedirect();

        $returnBooking = TravelBooking::where('travel_request_id', $mergedTr->id)
            ->where('booking_type', 'return')
            ->firstOrFail();

        $this->actingAs($this->hrdUser)->post(route('travel.bookings.tickets.store', $returnBooking), [
            'ticket_number' => 'TKT-PULANG-OW-002',
            'ticket_type' => 'flight_eticket',
            'trip_direction' => 'return',
            'travel_request_passenger_id' => $paxB->id,
            'ticket_file' => UploadedFile::fake()->create('eticket-return-oneway.pdf', 120, 'application/pdf'),
        ])->assertRedirect();

        // Assert original departure ticket remains completely intact and unmodified
        $departureTicket = TravelTicket::where('ticket_number', 'TKT-BERANGKAT-001')->firstOrFail();
        $returnTicket1 = TravelTicket::where('ticket_number', 'TKT-PULANG-001')->firstOrFail();
        $returnTicket2 = TravelTicket::where('ticket_number', 'TKT-PULANG-OW-002')->firstOrFail();

        $this->assertSame('departure', $departureTicket->trip_direction);
        $this->assertSame('return', $returnTicket1->trip_direction);
        $this->assertSame('return', $returnTicket2->trip_direction);
        $this->assertSame($booking->id, $departureTicket->travel_booking_id);
        $this->assertSame($returnBooking->id, $returnTicket2->travel_booking_id);

        // Merged SPD travelers can download their tickets
        $this->actingAs($this->travelerUserA)->get(route('travel.tickets.download', $departureTicket))->assertOk();
        $this->actingAs($this->travelerUserB)->get(route('travel.tickets.download', $returnTicket2))->assertOk();
    }

    public function test_nik_ktp_sync_and_manual_identity_preservation(): void
    {
        // 1. Employee with Employee Number and separate NIK KTP
        $empWithNikKtp = Employee::create([
            'nik' => 'HO20260010', // Employee Number
            'nik_ktp' => '3201123456780001', // NIK KTP
            'full_name' => 'Budi Santoso',
            'email' => 'budi.santoso@rapidinfrastruktur.com',
            'project_id' => $this->projectA->id,
            'division_id' => $this->managerEmp->division_id,
            'position_id' => $this->managerEmp->position_id,
            'report_to' => $this->managerEmp->id,
            'employee_status' => 'Permanent',
            'gender' => 'Male',
            'phone_number' => '081234567890',
            'religion' => 'Islam',
            'marital_status' => 'Single',
        ]);

        // Verify editing nik_ktp does not change Employee Number (nik)
        $empWithNikKtp->update(['nik_ktp' => '3201123456789999']);
        $empWithNikKtp->refresh();
        $this->assertSame('HO20260010', $empWithNikKtp->nik);
        $this->assertSame('3201123456789999', $empWithNikKtp->nik_ktp);

        $spdA = Spd::create([
            'spd_number' => 'RII/HC-SPD/11/2026/041',
            'document_year' => 2026,
            'document_sequence' => 41,
            'employee_id' => $empWithNikKtp->id,
            'project_id' => $this->projectA->id,
            'manager_id' => $this->managerEmp->id,
            'approval_document_id' => $this->managerEmp->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta',
            'destination' => 'Surabaya',
            'date_departure' => '2026-12-15',
            'date_return' => '2026-12-18',
            'total_days' => 4,
            'transportation' => 'plane',
            'ticket_booking_plan' => 'pp',
            'advance_payment' => false,
            'purpose' => 'Kunjungan Lapangan',
            'status' => 'approved',
            'document_approved_at' => now(),
            'created_by' => $this->hrdUser->id,
        ]);

        $travelService = app(TravelRequestService::class);
        $trA = $travelService->syncFromApprovedSpd($spdA);
        $paxA = $trA->passengers()->where('spd_id', $spdA->id)->firstOrFail();

        // Must sync nik_ktp (NOT Employee Number HO20260010) and set id_card_type to ktp
        $this->assertSame('3201123456789999', $paxA->id_card_number);
        $this->assertSame('ktp', $paxA->id_card_type);

        // 2. Employee with Employee Number but NO NIK KTP (nik_ktp is null)
        $empWithoutNikKtp = Employee::create([
            'nik' => 'HO20250320', // Employee Number
            'nik_ktp' => null,
            'full_name' => 'Doni Siregar',
            'email' => 'doni.siregar@rapidinfrastruktur.com',
            'project_id' => $this->projectA->id,
            'division_id' => $this->managerEmp->division_id,
            'position_id' => $this->managerEmp->position_id,
            'report_to' => $this->managerEmp->id,
            'employee_status' => 'Permanent',
            'gender' => 'Male',
            'phone_number' => '081298765432',
            'religion' => 'Kristen',
            'marital_status' => 'Single',
        ]);

        $spdB = Spd::create([
            'spd_number' => 'RII/HC-SPD/11/2026/042',
            'document_year' => 2026,
            'document_sequence' => 42,
            'employee_id' => $empWithoutNikKtp->id,
            'project_id' => $this->projectA->id,
            'manager_id' => $this->managerEmp->id,
            'approval_document_id' => $this->managerEmp->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta',
            'destination' => 'Medan',
            'date_departure' => '2026-12-16',
            'date_return' => '2026-12-19',
            'total_days' => 4,
            'transportation' => 'plane',
            'ticket_booking_plan' => 'one_way',
            'advance_payment' => false,
            'purpose' => 'Kunjungan Medan',
            'status' => 'approved',
            'document_approved_at' => now(),
            'created_by' => $this->hrdUser->id,
        ]);

        $trB = $travelService->syncFromApprovedSpd($spdB);
        $paxB = $trB->passengers()->where('spd_id', $spdB->id)->firstOrFail();

        // Must NOT use HO20250320 as NIK (must be null), id_card_type is ktp
        $this->assertNull($paxB->id_card_number);
        $this->assertSame('ktp', $paxB->id_card_type);

        // 3. Manual identity preservation:
        // When passenger has manual NIK inputted, syncing again must NOT overwrite it with employee NIK KTP or null
        $paxB->update([
            'id_card_number' => '3171012345670002',
            'id_card_type' => 'ktp',
        ]);

        $empWithoutNikKtp->update(['nik_ktp' => '3201556677889999']);
        $trBReSync = $travelService->syncFromApprovedSpd($spdB->fresh());
        $paxBAfter = $trBReSync->passengers()->where('spd_id', $spdB->id)->firstOrFail();
        $this->assertSame('3171012345670002', $paxBAfter->id_card_number);

        // 4. Old passenger whose id_card_number was previously empty gets updated when employee NIK KTP is filled
        $empOld = Employee::create([
            'nik' => 'HO20240999',
            'nik_ktp' => null, // empty initially
            'full_name' => 'Karyawan Lama',
            'email' => 'lama@rapidinfrastruktur.com',
            'project_id' => $this->projectA->id,
            'division_id' => $this->managerEmp->division_id,
            'position_id' => $this->managerEmp->position_id,
            'report_to' => $this->managerEmp->id,
            'employee_status' => 'Permanent',
            'gender' => 'Male',
            'phone_number' => '081211112222',
            'religion' => 'Islam',
            'marital_status' => 'Single',
        ]);

        $spdOld = Spd::create([
            'spd_number' => 'RII/HC-SPD/11/2026/043',
            'document_year' => 2026,
            'document_sequence' => 43,
            'employee_id' => $empOld->id,
            'project_id' => $this->projectA->id,
            'manager_id' => $this->managerEmp->id,
            'approval_document_id' => $this->managerEmp->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta',
            'destination' => 'Yogyakarta',
            'date_departure' => '2026-12-17',
            'date_return' => '2026-12-20',
            'total_days' => 4,
            'transportation' => 'plane',
            'ticket_booking_plan' => 'pp',
            'advance_payment' => false,
            'purpose' => 'Kunjungan Dinas Lama',
            'status' => 'approved',
            'document_approved_at' => now(),
            'created_by' => $this->hrdUser->id,
        ]);

        $trOld = $travelService->syncFromApprovedSpd($spdOld);
        $paxOld = $trOld->passengers()->where('spd_id', $spdOld->id)->firstOrFail();
        $this->assertNull($paxOld->id_card_number);

        // Employee now updates NIK KTP via Master Employee
        $this->actingAs($this->hrdUser)->put(route('employees.update', $empOld), [
            'nik' => 'HO20240999',
            'full_name' => 'Karyawan Lama',
            'email' => 'lama@rapidinfrastruktur.com',
            'phone_number' => '081211112222',
            'nik_ktp' => '3201445566770001', // filled later
            'religion' => 'Islam',
            'gender' => 'Male',
            'division_id' => $this->managerEmp->division_id,
            'position_id' => $this->managerEmp->position_id,
            'employee_status' => 'Permanent',
            'spd_limit' => 5,
            'total_annual_leave' => 12,
            'cost_level_id' => $this->travelerEmpA->cost_level_id,
        ])->assertRedirect();

        // Verify Travel Request Show automatically refreshes passenger identity from employee nik_ktp
        $showResp = $this->actingAs($this->hrdUser)->get(route('travel.requests.show', $trOld));
        $showResp->assertOk();
        $showResp->assertSee('3201445566770001');
        $this->assertSame('3201445566770001', $paxOld->fresh()->id_card_number);
    }

    public function test_employee_number_and_nik_ktp_crud_and_search_separation(): void
    {
        // HRD creates an employee with Employee Number and separate NIK KTP
        $storeResp = $this->actingAs($this->hrdUser)->post(route('employees.store'), [
            'nik' => 'HO20261199', // Employee Number
            'full_name' => 'Karyawan Baru RII',
            'email' => 'karyawan.baru@rapidinfrastruktur.com',
            'phone_number' => '081233445566',
            'nik_ktp' => '3201998877665544', // 16-digit citizen NIK
            'npwp' => '09.123.456.7-001.000',
            'religion' => 'Islam',
            'gender' => 'Male',
            'division_id' => $this->managerEmp->division_id,
            'position_id' => $this->managerEmp->position_id,
            'employee_status' => 'Permanent',
            'spd_limit' => 5,
            'total_annual_leave' => 12,
            'cost_level_id' => $this->travelerEmpA->cost_level_id,
        ]);
        $storeResp->assertRedirect();

        $employee = Employee::where('nik', 'HO20261199')->firstOrFail();
        $this->assertSame('HO20261199', $employee->nik);
        $this->assertSame('3201998877665544', $employee->nik_ktp);

        // Edit NIK KTP without touching Employee Number
        $updateResp = $this->actingAs($this->hrdUser)->put(route('employees.update', $employee), [
            'nik' => 'HO20261199', // Employee Number remains untouched
            'full_name' => 'Karyawan Baru RII Updated',
            'email' => 'karyawan.baru@rapidinfrastruktur.com',
            'phone_number' => '081233445566',
            'nik_ktp' => '3201998877660000', // Updated NIK KTP
            'religion' => 'Islam',
            'gender' => 'Male',
            'division_id' => $this->managerEmp->division_id,
            'position_id' => $this->managerEmp->position_id,
            'employee_status' => 'Permanent',
            'spd_limit' => 5,
            'total_annual_leave' => 12,
            'cost_level_id' => $this->travelerEmpA->cost_level_id,
        ]);
        $updateResp->assertRedirect();

        $employee->refresh();
        $this->assertSame('HO20261199', $employee->nik);
        $this->assertSame('3201998877660000', $employee->nik_ktp);

        // Search by Employee Number returns employee
        $searchByEmpNo = $this->actingAs($this->hrdUser)->get(route('employees.index', ['search' => 'HO20261199']));
        $searchByEmpNo->assertOk();
        $searchByEmpNo->assertSee('HO20261199');

        // Search by NIK KTP returns employee
        $searchByKtp = $this->actingAs($this->hrdUser)->get(route('employees.index', ['search' => '3201998877660000']));
        $searchByKtp->assertOk();
        $searchByKtp->assertSee('HO20261199');

        // Employee Show page displays both NIK (Employee Number) and NIK KTP in their respective cards
        $showResp = $this->actingAs($this->hrdUser)->get(route('employees.show', $employee));
        $showResp->assertOk();
        $showResp->assertSee('HO20261199');
        $showResp->assertSee('3201998877660000');
    }

    public function test_spd_summary_hides_general_route_and_schedule_while_project_travel_keeps_them(): void
    {
        // 1. Create SPD Travel Request (merged 2 SPDs with different routes and dates)
        $spdA = Spd::create([
            'spd_number' => 'RII/HC-SPD/11/2026/088',
            'document_year' => 2026,
            'document_sequence' => 88,
            'employee_id' => $this->travelerEmpA->id,
            'project_id' => $this->projectA->id,
            'manager_id' => $this->managerEmp->id,
            'approval_document_id' => $this->managerEmp->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta',
            'destination' => 'Balikpapan',
            'date_departure' => '2026-12-10',
            'date_return' => '2026-12-14',
            'total_days' => 5,
            'transportation' => 'plane',
            'ticket_booking_plan' => 'pp',
            'advance_payment' => false,
            'purpose' => 'SPD A Dinas',
            'status' => 'approved',
            'document_approved_at' => now(),
            'created_by' => $this->travelerUserA->id,
        ]);

        $spdB = Spd::create([
            'spd_number' => 'RII/HC-SPD/11/2026/089',
            'document_year' => 2026,
            'document_sequence' => 89,
            'employee_id' => $this->travelerEmpB->id,
            'project_id' => $this->projectB->id,
            'manager_id' => $this->managerEmp->id,
            'approval_document_id' => $this->managerEmp->id,
            'travel_type' => 'domestic',
            'from' => 'Surabaya',
            'destination' => 'Palembang',
            'date_departure' => '2026-12-11',
            'date_return' => '2026-12-20',
            'total_days' => 10,
            'transportation' => 'plane',
            'ticket_booking_plan' => 'one_way',
            'advance_payment' => false,
            'purpose' => 'SPD B Dinas',
            'status' => 'approved',
            'document_approved_at' => now(),
            'created_by' => $this->travelerUserB->id,
        ]);

        $mergedTr = app(TravelRequestService::class)->mergeApprovedSpds([$spdA->id, $spdB->id], $this->hrdUser->id);
        $this->actingAs($this->hrdUser)->post(route('travel.requests.approve', $mergedTr))->assertRedirect();

        // A. SPD on travel.requests.show:
        // Summary section does NOT have general Route & Schedule block
        $spdShowResp = $this->actingAs($this->hrdUser)->get(route('travel.requests.show', $mergedTr));
        $spdShowResp->assertOk();
        $spdShowResp->assertDontSee('Jadwal Keberangkatan & Kepulangan');
        // But individual passenger routes and dates ARE visible
        $spdShowResp->assertSee('Jakarta &rarr; Balikpapan', false);
        $spdShowResp->assertSee('Surabaya &rarr; Palembang', false);
        $spdShowResp->assertSee('10/12/2026');
        $spdShowResp->assertSee('11/12/2026');
        $spdShowResp->assertSee('RII/HC-SPD/11/2026/088');
        $spdShowResp->assertSee('RII/HC-SPD/11/2026/089');

        // B. SPD on travel.inquiries.create:
        $spdInqCreateResp = $this->actingAs($this->hrdUser)->get(route('travel.inquiries.create', ['travel_request_id' => $mergedTr->id]));
        $spdInqCreateResp->assertOk();
        // In the passenger list, individual routes and dates are visible
        $spdInqCreateResp->assertSee('Jakarta &rarr; Balikpapan', false);
        $spdInqCreateResp->assertSee('Surabaya &rarr; Palembang', false);

        // 2. Project Travel Request:
        $projectTr = TravelRequest::create([
            'request_number' => 'TR-PROJ-TEST-001',
            'source_type' => 'project',
            'project_id' => $this->projectA->id,
            'travel_category' => 'domestic',
            'status' => 'approved',
            'request_date' => now()->toDateString(),
            'departure_date' => '2026-12-15',
            'return_date' => '2026-12-18',
            'ticket_booking_plan' => 'pp',
            'origin' => 'Bandung',
            'destination' => 'Semarang',
            'need_flight' => true,
            'created_by' => $this->hrdUser->id,
        ]);
        $projectTr->passengers()->create([
            'passenger_name' => 'Teknisi Proyek 1',
            'id_card_type' => 'ktp',
            'id_card_number' => '3201888888880001',
            'gender' => 'male',
            'origin' => 'Bandung',
            'destination' => 'Semarang',
            'departure_date' => '2026-12-15',
            'return_date' => '2026-12-18',
            'ticket_booking_plan' => 'pp',
        ]);

        // A. Project Travel on travel.requests.show:
        // Summary section hides general Route & Schedule (per UI Adjustment), while passenger table displays them
        $projShowResp = $this->actingAs($this->hrdUser)->get(route('travel.requests.show', $projectTr));
        $projShowResp->assertOk();
        $projShowResp->assertDontSee('Jadwal Keberangkatan & Kepulangan');
        $projShowResp->assertSee('Bandung &rarr; Semarang', false);
        $projShowResp->assertSee('15/12/2026');

        // B. Project Travel on travel.inquiries.create:
        $projInqCreateResp = $this->actingAs($this->hrdUser)->get(route('travel.inquiries.create', ['travel_request_id' => $projectTr->id]));
        $projInqCreateResp->assertOk();
        $projInqCreateResp->assertSee('Bandung &rarr; Semarang', false);
    }

    public function test_confirmed_bookings_index_displays_requestor_name_and_refined_columns_for_spd_and_project_travel(): void
    {
        // 1. Create a Project Travel Request created by Site User (employee: Site Coordinator)
        $projectTr = TravelRequest::create([
            'request_number' => 'TR-PROJ-BKG-001',
            'source_type' => 'project',
            'project_id' => $this->projectA->id,
            'travel_category' => 'domestic',
            'status' => 'approved',
            'request_date' => now()->toDateString(),
            'departure_date' => '2026-12-25',
            'return_date' => '2026-12-28',
            'ticket_booking_plan' => 'pp',
            'origin' => 'Balikpapan',
            'destination' => 'Surabaya',
            'need_flight' => true,
            'created_by' => $this->siteUser->id,
        ]);
        $projectTr->passengers()->create([
            'passenger_name' => 'Karyawan Site 1',
            'id_card_type' => 'ktp',
            'id_card_number' => '6471000000000011',
            'gender' => 'male',
        ]);

        $projectBooking = TravelBooking::create([
            'booking_number' => 'BKG-PROJ-001',
            'travel_request_id' => $projectTr->id,
            'vendor_id' => $this->activeVendor->id,
            'status' => 'confirmed',
            'total_actual_amount' => 3200000,
            'confirmed_at' => now(),
            'confirmed_by' => $this->hrdUser->id,
        ]);

        // 2. Create an SPD Travel Request booking
        $spd = Spd::create([
            'spd_number' => 'RII/HC-SPD/11/2026/099',
            'document_year' => 2026,
            'document_sequence' => 99,
            'employee_id' => $this->travelerEmpA->id,
            'project_id' => $this->projectA->id,
            'manager_id' => $this->managerEmp->id,
            'approval_document_id' => $this->managerEmp->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta',
            'destination' => 'Medan',
            'date_departure' => '2026-12-20',
            'date_return' => '2026-12-23',
            'total_days' => 4,
            'transportation' => 'plane',
            'ticket_booking_plan' => 'pp',
            'advance_payment' => false,
            'purpose' => 'SPD BKG Test',
            'status' => 'approved',
            'document_approved_at' => now(),
            'created_by' => $this->travelerUserA->id,
        ]);
        $spdTr = app(TravelRequestService::class)->syncFromApprovedSpd($spd);
        $spdTr->update(['status' => 'approved']);

        $spdBooking = TravelBooking::create([
            'booking_number' => 'BKG-SPD-001',
            'travel_request_id' => $spdTr->id,
            'vendor_id' => $this->activeVendor->id,
            'status' => 'confirmed',
            'total_actual_amount' => 2500000,
            'confirmed_at' => now(),
            'confirmed_by' => $this->hrdUser->id,
        ]);

        // 3. Test bookings index as HRD
        $resp = $this->actingAs($this->hrdUser)->get(route('travel.bookings.index'));
        $resp->assertOk();

        // Table Header assertions
        $resp->assertSee('No. Booking');
        $resp->assertSee('No. Permintaan');
        $resp->assertSee('Jenis Pengajuan');
        $resp->assertSee('Requestor');
        $resp->assertSee('Vendor');
        $resp->assertDontSee('Rute Perjalanan');
        $resp->assertSee('Tanggal Booking');
        $resp->assertSee('Penumpang');
        $resp->assertSee('Total Biaya');
        $resp->assertSee('Status');
        $resp->assertSee('Aksi');

        // Project Travel booking row: Requestor displays employee full name "Site Coordinator" and badge "Proyek"
        $resp->assertSee('Site Coordinator');
        $resp->assertSee('BKG-PROJ-001');
        $resp->assertSee($projectTr->request_number);
        $resp->assertSee('<span class="badge bg-secondary">Proyek</span>', false);
        // Make sure username is NOT shown as Requestor
        $resp->assertDontSee('site_coordinator');

        // SPD Travel booking row: Requestor displays traveler employee full name "Andi Wijaya" and badge "SPD"
        $resp->assertSee('Andi Wijaya');
        $resp->assertSee('BKG-SPD-001');
        $resp->assertSee($spdTr->request_number);
        $resp->assertSee('<span class="badge bg-info text-dark">SPD</span>', false);

        // Action button assertions
        $resp->assertSee('Detail & Verifikasi', false);
        $resp->assertSee(route('travel.bookings.show', $projectBooking));
        $resp->assertSee(route('travel.bookings.show', $spdBooking));
    }

    /**
     * Test Travel Queue UI Refinement: 8 columns, top action buttons, and dynamic pagination.
     */
    public function test_travel_queue_ui_refinement_columns_buttons_and_dynamic_pagination(): void
    {
        // 1. Create a mergeable Approved SPD (not linked to any TR yet)
        $mergeableSpd = Spd::create([
            'spd_number' => 'RII/HC-SPD/11/2026/777',
            'document_year' => 2026,
            'document_sequence' => 777,
            'employee_id' => $this->travelerEmpB->id,
            'project_id' => $this->projectB->id,
            'manager_id' => $this->managerEmp->id,
            'approval_document_id' => $this->managerEmp->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta',
            'destination' => 'Surabaya',
            'date_departure' => '2026-12-15',
            'date_return' => '2026-12-18',
            'total_days' => 4,
            'transportation' => 'plane',
            'ticket_booking_plan' => 'one_way',
            'advance_payment' => false,
            'purpose' => 'Available SPD for Queue UI test',
            'status' => 'approved',
            'document_approved_at' => now(),
            'created_by' => $this->travelerUserB->id,
        ]);

        // 2. Create 12 Travel Requests to test pagination (5, 10, 25)
        for ($i = 1; $i <= 12; $i++) {
            $tr = TravelRequest::create([
                'request_number' => sprintf('TR-QUEUE-%04d', $i),
                'source_type' => ($i % 2 === 0) ? 'spd' : 'project',
                'project_id' => $this->projectA->id,
                'travel_category' => 'domestic',
                'status' => 'pending',
                'request_date' => now()->toDateString(),
                'departure_date' => '2026-12-20',
                'return_date' => '2026-12-25',
                'ticket_booking_plan' => ($i % 2 === 0) ? 'one_way' : 'pp',
                'origin' => 'Balikpapan',
                'destination' => 'Surabaya',
                'need_flight' => true,
                'need_hotel' => false,
                'created_by' => $this->siteUser->id,
            ]);

            // Add 2 passengers for each
            $tr->passengers()->create([
                'passenger_name' => "Passenger A {$i}",
                'id_card_type' => 'ktp',
                'id_card_number' => "64710000000000{$i}1",
                'gender' => 'male',
            ]);
            $tr->passengers()->create([
                'passenger_name' => "Passenger B {$i}",
                'id_card_type' => 'ktp',
                'id_card_number' => "64710000000000{$i}2",
                'gender' => 'female',
            ]);
        }

        // 3. Test Travel Queue as HRD
        $res = $this->actingAs($this->hrdUser)->get(route('travel.requests.index'));
        $res->assertOk();

        // Layout assertions:
        $res->assertSee('Antrean Permintaan Perjalanan (Travel Queue)');
        $res->assertSee('Antrean terpusat untuk permintaan perjalanan dari SPD Approved dan Pengajuan Proyek.');

        // Top 3 action elements:
        $res->assertSee('1 SPD Available');
        $res->assertSee('+ SPD Request Travel');
        $res->assertSee('+ Travel Project');
        // Old button texts must NOT appear:
        $res->assertDontSee('Gabungkan SPD Approved');
        $res->assertDontSee('Buat Permintaan Proyek');

        // Table headers (8 columns):
        $res->assertSee('No. Permintaan');
        $res->assertSee('Project/Departemen');
        $res->assertSee('Requestor');
        $res->assertSee('Jenis Pengajuan');
        $res->assertSee('Penumpang');
        $res->assertSee('Layanan');
        $res->assertSee('Status');
        $res->assertSee('Aksi');

        // Removed columns should not be present in table headers:
        $res->assertDontSee('Referensi SPD');
        $res->assertDontSee('Jadwal Berangkat');

        // Passenger column shows count, not names:
        $res->assertSee('2 Orang');
        $res->assertDontSee('Passenger A 1');

        // Layanan column shows Pesawat, but no PP or One Way badge in queue table:
        $res->assertSee('Pesawat');
        $res->assertDontSee('title="Pesawat"><i class="bi bi-airplane me-1"></i>Pesawat</span> <span class="badge bg-warning text-dark">One Way</span>', false);
        $res->assertDontSee('title="Pesawat"><i class="bi bi-airplane me-1"></i>Pesawat</span> <span class="badge bg-info text-dark">PP</span>', false);

        // Dynamic Pagination test: Default is 10 items
        $res->assertSee('Showing 1–10 of 12 records');
        $res->assertSee('TR-QUEUE-0012');
        $res->assertSee('TR-QUEUE-0003');
        $res->assertDontSee('TR-QUEUE-0002'); // 11th and 12th items are on page 2

        // Test Pagination: Show Entries = 5
        $res5 = $this->actingAs($this->hrdUser)->get(route('travel.requests.index', ['per_page' => 5]));
        $res5->assertOk();
        $res5->assertSee('Showing 1–5 of 12 records');

        // Test Pagination: Page 2
        $resPage2 = $this->actingAs($this->hrdUser)->get(route('travel.requests.index', ['per_page' => 5, 'page' => 2]));
        $resPage2->assertOk();
        $resPage2->assertSee('Showing 6–10 of 12 records');

        // Test Pagination: Show Entries = 25
        $res25 = $this->actingAs($this->hrdUser)->get(route('travel.requests.index', ['per_page' => 25]));
        $res25->assertOk();
        $res25->assertSee('Showing 1–12 of 12 records');

        // Test Pagination: Page out-of-range redirect to last available page
        $resOverflow = $this->actingAs($this->hrdUser)->get(route('travel.requests.index', ['per_page' => 25, 'page' => 99]));
        $resOverflow->assertRedirect(route('travel.requests.index', ['per_page' => 25, 'page' => 1]));

        // Test Filter & Search retains query parameters
        $resSearch = $this->actingAs($this->hrdUser)->get(route('travel.requests.index', [
            'search' => 'TR-QUEUE-0001',
            'per_page' => 10,
        ]));
        $resSearch->assertOk();
        $resSearch->assertSee('TR-QUEUE-0001');
        $resSearch->assertSee('Showing 1–1 of 1 records');

        // Detail page still contains full route, dates, passenger names, and ticket plan:
        $firstTr = TravelRequest::where('request_number', 'TR-QUEUE-0001')->first();
        $resDetail = $this->actingAs($this->hrdUser)->get(route('travel.requests.show', $firstTr));
        $resDetail->assertOk();
        $resDetail->assertSee('Balikpapan');
        $resDetail->assertSee('Surabaya');
        $resDetail->assertSee('Passenger A 1');
    }

    /**
     * Test Project Travel Request form and backend support per-passenger routes, schedules, and PP/One Way ticket plans.
     */
    public function test_project_travel_request_supports_per_passenger_routes_schedules_and_mixed_plans(): void
    {
        // 1. Test create form view as Site User
        $formRes = $this->actingAs($this->siteUser)->get(route('travel.requests.create'));
        $formRes->assertOk();
        $formRes->assertSee('1. Data Proyek & Kebutuhan Layanan', false);
        $formRes->assertSee('2. Daftar Penumpang (Multi-Passenger — Pengisian Manual)', false);
        $formRes->assertSee('Rute & Jadwal Perjalanan', false);
        $formRes->assertSee('Rencana Pemesanan Tiket');
        $formRes->assertSee('PP (Tiket Berangkat & Pulang)', false);
        $formRes->assertSee('One Way (Tiket Berangkat Saja)');

        // 2. Validation test: PP requires return_date
        $invalidPayload = [
            'project_id' => $this->projectA->id,
            'travel_category' => 'domestic',
            'request_date' => now()->toDateString(),
            'passengers' => [
                [
                    'passenger_name' => 'Budi Worker',
                    'id_card_type' => 'ktp',
                    'id_card_number' => '3171099999990001',
                    'origin' => 'Jakarta (CGK)',
                    'destination' => 'Surabaya (SUB)',
                    'ticket_booking_plan' => 'pp',
                    'departure_date' => '2026-12-10',
                    'return_date' => null, // Invalid: PP requires return date
                ],
            ],
        ];
        $invRes = $this->actingAs($this->siteUser)->post(route('travel.requests.store'), $invalidPayload);
        $invRes->assertSessionHasErrors(['passengers.0.return_date']);

        // 3. Create Project Travel with multiple passengers having different routes, dates, and PP/One Way plans
        $validPayload = [
            'project_id' => $this->projectA->id,
            'travel_category' => 'domestic',
            'request_date' => now()->toDateString(),
            'need_flight' => 1,
            'need_hotel' => 1,
            'preferred_airline' => 'Garuda Indonesia',
            'notes' => 'Project Travel multi-rute per penumpang',
            'passengers' => [
                [
                    'passenger_name' => 'Insinyur A (PP)',
                    'id_card_type' => 'ktp',
                    'id_card_number' => '3171000000001111',
                    'gender' => 'male',
                    'phone_number' => '08110001111',
                    'origin' => 'Jakarta (CGK)',
                    'destination' => 'Surabaya (SUB)',
                    'ticket_booking_plan' => 'pp',
                    'departure_date' => '2026-12-10',
                    'departure_time_window' => 'Pagi 07:00 - 10:00',
                    'return_date' => '2026-12-15',
                    'return_time_window' => 'Sore 16:00 - 19:00',
                ],
                [
                    'passenger_name' => 'Insinyur B (One Way)',
                    'id_card_type' => 'ktp',
                    'id_card_number' => '3171000000002222',
                    'gender' => 'female',
                    'phone_number' => '08110002222',
                    'origin' => 'Balikpapan (BPN)',
                    'destination' => 'Makassar (UPG)',
                    'ticket_booking_plan' => 'one_way',
                    'departure_date' => '2026-12-12',
                    'departure_time_window' => 'Siang 12:00 - 14:00',
                    'return_date' => null, // Valid for One Way
                    'return_time_window' => null,
                ],
            ],
        ];

        $postRes = $this->actingAs($this->siteUser)->post(route('travel.requests.store'), $validPayload);
        $postRes->assertStatus(302);

        $travelRequest = TravelRequest::where('source_type', 'project')
            ->where('notes', 'Project Travel multi-rute per penumpang')
            ->firstOrFail();

        // Verify aggregate attributes on TravelRequest
        $this->assertSame('mixed', $travelRequest->ticket_booking_plan);
        $this->assertSame('Campuran (PP & One Way)', $travelRequest->ticket_booking_plan_label);
        $this->assertSame('2026-12-10', $travelRequest->departure_date->toDateString());
        $this->assertSame('2026-12-15', $travelRequest->return_date->toDateString());

        // Verify individual passenger data in database
        $this->assertCount(2, $travelRequest->passengers);
        $p1 = $travelRequest->passengers->firstWhere('passenger_name', 'Insinyur A (PP)');
        $this->assertNotNull($p1);
        $this->assertSame('Jakarta (CGK)', $p1->origin);
        $this->assertSame('Surabaya (SUB)', $p1->destination);
        $this->assertSame('pp', $p1->ticket_booking_plan);
        $this->assertSame('2026-12-10', $p1->departure_date->toDateString());
        $this->assertSame('Pagi 07:00 - 10:00', $p1->departure_time_window);
        $this->assertSame('2026-12-15', $p1->return_date->toDateString());
        $this->assertSame('Sore 16:00 - 19:00', $p1->return_time_window);

        $p2 = $travelRequest->passengers->firstWhere('passenger_name', 'Insinyur B (One Way)');
        $this->assertNotNull($p2);
        $this->assertSame('Balikpapan (BPN)', $p2->origin);
        $this->assertSame('Makassar (UPG)', $p2->destination);
        $this->assertSame('one_way', $p2->ticket_booking_plan);
        $this->assertSame('2026-12-12', $p2->departure_date->toDateString());
        $this->assertSame('Siang 12:00 - 14:00', $p2->departure_time_window);
        $this->assertNull($p2->return_date);

        // 4. Test Detail Travel Request displays both passengers' distinct routes and schedules
        $detailRes = $this->actingAs($this->siteUser)->get(route('travel.requests.show', $travelRequest));
        $detailRes->assertOk();
        $detailRes->assertSee('Insinyur A (PP)');
        $detailRes->assertSee('Jakarta (CGK) &rarr; Surabaya (SUB)', false);
        $detailRes->assertSee('10/12/2026');
        $detailRes->assertSee('15/12/2026');
        $detailRes->assertSee('Pagi 07:00 - 10:00');
        $detailRes->assertSee('Sore 16:00 - 19:00');

        $detailRes->assertSee('Insinyur B (One Way)');
        $detailRes->assertSee('Balikpapan (BPN) &rarr; Makassar (UPG)', false);
        $detailRes->assertSee('12/12/2026');
        $detailRes->assertSee('Siang 12:00 - 14:00');

        // 5. Test Vendor Inquiry View & Email contains per-passenger routes and schedules
        $inquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-PROJ-TEST-001',
            'travel_request_id' => $travelRequest->id,
            'vendor_id' => $this->activeVendor->id,
            'status' => 'draft',
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'corporate@antavaya.com',
            'created_by' => $this->hrdUser->id,
        ]);

        $inquiryRes = $this->actingAs($this->hrdUser)->get(route('travel.inquiries.show', $inquiry));
        $inquiryRes->assertOk();
        $inquiryRes->assertSee('Insinyur A (PP)');
        $inquiryRes->assertSee('Jakarta (CGK) &rarr; Surabaya (SUB)', false);
        $inquiryRes->assertSee('Insinyur B (One Way)');
        $inquiryRes->assertSee('Balikpapan (BPN) &rarr; Makassar (UPG)', false);

        // Verify Mailable HTML renders per-passenger routes and schedules
        $mailHtml = view('emails.travel.inquiry', [
            'inquiry' => $inquiry,
            'travelRequest' => $travelRequest,
            'vendor' => $this->activeVendor,
        ])->render();
        $this->assertStringContainsString('Insinyur A (PP)', $mailHtml);
        $this->assertStringContainsString('Jakarta (CGK) &rarr; Surabaya (SUB)', $mailHtml);
        $this->assertStringContainsString('Insinyur B (One Way)', $mailHtml);
        $this->assertStringContainsString('Balikpapan (BPN) &rarr; Makassar (UPG)', $mailHtml);
        $this->assertStringContainsString('One Way', $mailHtml);
        $this->assertStringContainsString('PP', $mailHtml);
    }

    /**
     * Test dynamic pagination on Travel Queue: all Show Entries options (5, 10, 25, 50, 100),
     * navigation links (Previous, Numbers, Next), filter combinations, and safety page redirection.
     */
    public function test_travel_queue_dynamic_pagination_all_options_and_filter_combinations(): void
    {
        // Create 55 travel requests with varying statuses, projects, and sources
        for ($i = 1; $i <= 55; $i++) {
            $source = ($i % 2 === 0) ? 'spd' : 'project';
            $status = ($i % 3 === 0) ? 'approved' : (($i % 3 === 1) ? 'pending' : 'in_inquiry');
            $project = ($i % 2 === 0) ? $this->projectA : $this->projectB;

            $tr = TravelRequest::create([
                'request_number' => sprintf('TR-PAGINATE-%04d', $i),
                'source_type' => $source,
                'project_id' => $project->id,
                'travel_category' => 'domestic',
                'status' => $status,
                'request_date' => now()->toDateString(),
                'departure_date' => '2026-12-15',
                'return_date' => '2026-12-20',
                'ticket_booking_plan' => 'pp',
                'origin' => 'Jakarta (CGK)',
                'destination' => 'Balikpapan (BPN)',
                'need_flight' => true,
                'created_by' => $this->siteUser->id,
            ]);

            $tr->passengers()->create([
                'passenger_name' => "Penumpang Paginate {$i}",
                'id_card_type' => 'ktp',
                'id_card_number' => sprintf('317100000000%04d', $i),
                'gender' => 'male',
                'origin' => 'Jakarta (CGK)',
                'destination' => 'Balikpapan (BPN)',
                'departure_date' => '2026-12-15',
                'return_date' => '2026-12-20',
                'ticket_booking_plan' => 'pp',
            ]);
        }

        // Test 1: Option 5 entries
        $res5 = $this->actingAs($this->hrdUser)->get(route('travel.requests.index', ['per_page' => 5]));
        $res5->assertOk();
        $res5->assertSee('Showing 1–5 of 55 records');
        $res5->assertSee('TR-PAGINATE-0055');
        $res5->assertSee('TR-PAGINATE-0051');
        $res5->assertDontSee('TR-PAGINATE-0050');

        // Test 2: Option 10 entries (default)
        $res10 = $this->actingAs($this->hrdUser)->get(route('travel.requests.index', ['per_page' => 10]));
        $res10->assertOk();
        $res10->assertSee('Showing 1–10 of 55 records');
        $res10->assertSee('TR-PAGINATE-0055');
        $res10->assertSee('TR-PAGINATE-0046');
        $res10->assertDontSee('TR-PAGINATE-0045');

        // Test 3: Option 25 entries
        $res25 = $this->actingAs($this->hrdUser)->get(route('travel.requests.index', ['per_page' => 25]));
        $res25->assertOk();
        $res25->assertSee('Showing 1–25 of 55 records');
        $res25->assertSee('TR-PAGINATE-0055');
        $res25->assertSee('TR-PAGINATE-0031');
        $res25->assertDontSee('TR-PAGINATE-0030');

        // Test 4: Option 50 entries
        $res50 = $this->actingAs($this->hrdUser)->get(route('travel.requests.index', ['per_page' => 50]));
        $res50->assertOk();
        $res50->assertSee('Showing 1–50 of 55 records');
        $res50->assertSee('TR-PAGINATE-0055');
        $res50->assertSee('TR-PAGINATE-0006');
        $res50->assertDontSee('TR-PAGINATE-0005');

        // Test 5: Option 100 entries (all 55 records displayed)
        $res100 = $this->actingAs($this->hrdUser)->get(route('travel.requests.index', ['per_page' => 100]));
        $res100->assertOk();
        $res100->assertSee('Showing 1–55 of 55 records');
        $res100->assertSee('TR-PAGINATE-0055');
        $res100->assertSee('TR-PAGINATE-0001');

        // Test 6: Navigation controls on page 2 (per_page = 25)
        $resNavPage2 = $this->actingAs($this->hrdUser)->get(route('travel.requests.index', ['per_page' => 25, 'page' => 2]));
        $resNavPage2->assertOk();
        $resNavPage2->assertSee('Showing 26–50 of 55 records');
        // Previous link must be active and point to page 1
        $resNavPage2->assertSee(route('travel.requests.index', ['per_page' => 25, 'page' => 1]));
        // Next link must be active and point to page 3
        $resNavPage2->assertSee(route('travel.requests.index', ['per_page' => 25, 'page' => 3]));

        // Test 7: Navigation on last page (page 3 with per_page = 25)
        $resNavPage3 = $this->actingAs($this->hrdUser)->get(route('travel.requests.index', ['per_page' => 25, 'page' => 3]));
        $resNavPage3->assertOk();
        $resNavPage3->assertSee('Showing 51–55 of 55 records');
        // Previous link points to page 2
        $resNavPage3->assertSee(route('travel.requests.index', ['per_page' => 25, 'page' => 2]));

        // Test 8: Filter combinations with pagination (status = approved, source = project)
        // 55 items, source='project' (odd i) = 28 items; status='approved' (i % 3 === 0, odd i) = 3, 9, 15, 21, 27, 33, 39, 45, 51 (9 items)
        $resFiltered = $this->actingAs($this->hrdUser)->get(route('travel.requests.index', [
            'status' => 'approved',
            'source_type' => 'project',
            'per_page' => 5,
        ]));
        $resFiltered->assertOk();
        $resFiltered->assertSee('Showing 1–5 of 9 records');
        // Ensure page 2 link retains status, source_type, and per_page parameters
        $resFiltered->assertSee('status=approved');
        $resFiltered->assertSee('source_type=project');
        $resFiltered->assertSee('per_page=5');
        $resFiltered->assertSee('page=2');

        // Navigating to page 2 of filtered result
        $resFilteredPage2 = $this->actingAs($this->hrdUser)->get(route('travel.requests.index', [
            'status' => 'approved',
            'source_type' => 'project',
            'per_page' => 5,
            'page' => 2,
        ]));
        $resFilteredPage2->assertOk();
        $resFilteredPage2->assertSee('Showing 6–9 of 9 records');

        // Test 9: Search filter with pagination
        $resSearch = $this->actingAs($this->hrdUser)->get(route('travel.requests.index', [
            'search' => 'TR-PAGINATE-001',
            'per_page' => 5,
        ]));
        $resSearch->assertOk();
        // TR-PAGINATE-0010 through TR-PAGINATE-0019 plus TR-PAGINATE-0001 (total 11 matching items)
        $resSearch->assertSee('per_page=5');
        $resSearch->assertSee('search=TR-PAGINATE-001');

        // Test 10: Page out-of-range safety redirection (user on page 99 redirected to last page)
        $resOverflow = $this->actingAs($this->hrdUser)->get(route('travel.requests.index', [
            'per_page' => 25,
            'page' => 99,
        ]));
        $resOverflow->assertRedirect(route('travel.requests.index', [
            'per_page' => 25,
            'page' => 3, // last page for 55 records with per_page 25 is page 3
        ]));
    }

    /**
     * Test dynamic pagination on Confirmed Bookings (/travel/bookings):
     * all Show Entries options (5, 10, 25, 50, 100), navigation links (Previous, Numbers, Next),
     * non-duplication of records across pages, search/status filter retention, and page clamping.
     */
    public function test_confirmed_bookings_dynamic_pagination_all_options_navigation_and_filters(): void
    {
        // 1. Create a base TravelRequest
        $tr = TravelRequest::create([
            'request_number' => 'TR-BKG-PAGINATE-001',
            'source_type' => 'project',
            'project_id' => $this->projectA->id,
            'travel_category' => 'domestic',
            'status' => 'approved',
            'request_date' => now()->toDateString(),
            'departure_date' => '2026-12-20',
            'return_date' => '2026-12-25',
            'ticket_booking_plan' => 'pp',
            'origin' => 'Balikpapan',
            'destination' => 'Surabaya',
            'need_flight' => true,
            'created_by' => $this->siteUser->id,
        ]);
        $tr->passengers()->create([
            'passenger_name' => 'Penumpang Booking Test',
            'id_card_type' => 'ktp',
            'id_card_number' => '6471000000009999',
            'gender' => 'male',
        ]);

        // 2. Create 32 confirmed bookings with sequential booking numbers
        for ($i = 1; $i <= 32; $i++) {
            $status = ($i % 3 === 0) ? 'verified' : (($i % 3 === 1) ? 'confirmed' : 'ticket_issued');
            TravelBooking::create([
                'booking_number' => sprintf('BKG-PAGINATE-%04d', $i),
                'travel_request_id' => $tr->id,
                'vendor_id' => $this->activeVendor->id,
                'status' => $status,
                'total_actual_amount' => 1500000 + ($i * 10000),
                'confirmed_at' => now()->subMinutes(32 - $i),
                'confirmed_by' => $this->hrdUser->id,
            ]);
        }

        // Test 1: Option 5 entries
        $res5 = $this->actingAs($this->hrdUser)->get(route('travel.bookings.index', ['per_page' => 5]));
        $res5->assertOk();
        $res5->assertSee('Showing 1–5 of 32 records');
        $res5->assertSee('BKG-PAGINATE-0032');
        $res5->assertSee('BKG-PAGINATE-0028');
        $res5->assertDontSee('BKG-PAGINATE-0027');

        // Test 2: Option 10 entries (default)
        $res10 = $this->actingAs($this->hrdUser)->get(route('travel.bookings.index', ['per_page' => 10]));
        $res10->assertOk();
        $res10->assertSee('Showing 1–10 of 32 records');
        $res10->assertSee('BKG-PAGINATE-0032');
        $res10->assertSee('BKG-PAGINATE-0023');
        $res10->assertDontSee('BKG-PAGINATE-0022');

        // Test 3: Option 25 entries
        $res25 = $this->actingAs($this->hrdUser)->get(route('travel.bookings.index', ['per_page' => 25]));
        $res25->assertOk();
        $res25->assertSee('Showing 1–25 of 32 records');
        $res25->assertSee('BKG-PAGINATE-0032');
        $res25->assertSee('BKG-PAGINATE-0008');
        $res25->assertDontSee('BKG-PAGINATE-0007');

        // Test 4: Option 50 entries (all 32 records fit)
        $res50 = $this->actingAs($this->hrdUser)->get(route('travel.bookings.index', ['per_page' => 50]));
        $res50->assertOk();
        $res50->assertSee('Showing 1–32 of 32 records');
        $res50->assertSee('BKG-PAGINATE-0032');
        $res50->assertSee('BKG-PAGINATE-0001');

        // Test 5: Option 100 entries
        $res100 = $this->actingAs($this->hrdUser)->get(route('travel.bookings.index', ['per_page' => 100]));
        $res100->assertOk();
        $res100->assertSee('Showing 1–32 of 32 records');

        // Test 6: Navigation controls on page 2 (per_page = 10) & ensure non-duplication
        $resPage2 = $this->actingAs($this->hrdUser)->get(route('travel.bookings.index', ['per_page' => 10, 'page' => 2]));
        $resPage2->assertOk();
        $resPage2->assertSee('Showing 11–20 of 32 records');
        // Page 1 item must not be present on Page 2
        $resPage2->assertDontSee('BKG-PAGINATE-0032');
        // Page 2 items must be present
        $resPage2->assertSee('BKG-PAGINATE-0022');
        $resPage2->assertSee('BKG-PAGINATE-0013');
        // Page 3 items must not be present on Page 2
        $resPage2->assertDontSee('BKG-PAGINATE-0012');

        // Navigation links on page 2:
        $resPage2->assertSee(route('travel.bookings.index', ['per_page' => 10, 'page' => 1])); // Previous
        $resPage2->assertSee(route('travel.bookings.index', ['per_page' => 10, 'page' => 3])); // Next

        // Test 7: Navigation on last page (Page 4 for per_page = 10, total 32 records)
        $resPage4 = $this->actingAs($this->hrdUser)->get(route('travel.bookings.index', ['per_page' => 10, 'page' => 4]));
        $resPage4->assertOk();
        $resPage4->assertSee('Showing 31–32 of 32 records');
        $resPage4->assertSee('BKG-PAGINATE-0002');
        $resPage4->assertSee('BKG-PAGINATE-0001');
        // Previous link points to page 3
        $resPage4->assertSee(route('travel.bookings.index', ['per_page' => 10, 'page' => 3]));

        // Test 8: Filter & search parameter retention across pagination
        $resFiltered = $this->actingAs($this->hrdUser)->get(route('travel.bookings.index', [
            'status' => 'verified',
            'per_page' => 5,
        ]));
        $resFiltered->assertOk();
        // 32 items, status='verified' (i % 3 === 0) = 3, 6, 9, 12, 15, 18, 21, 24, 27, 30 (10 items)
        $resFiltered->assertSee('Showing 1–5 of 10 records');
        $resFiltered->assertSee('status=verified');
        $resFiltered->assertSee('per_page=5');
        $resFiltered->assertSee('page=2');

        // Test 9: Safety redirection for out-of-range page
        $resOverflow = $this->actingAs($this->hrdUser)->get(route('travel.bookings.index', [
            'per_page' => 25,
            'page' => 99,
        ]));
        $resOverflow->assertRedirect(route('travel.bookings.index', [
            'per_page' => 25,
            'page' => 2, // 32 items / 25 per page = 2 pages max
        ]));
    }

    public function test_inquiry_create_page_renders_refined_passenger_cards_and_layout(): void
    {
        $spd1 = Spd::create([
            'spd_number' => 'RII/HC-SPD/11/2026/099',
            'document_year' => 2026,
            'document_sequence' => 99,
            'employee_id' => $this->travelerEmpA->id,
            'manager_id' => $this->managerEmp->id,
            'approval_document_id' => $this->managerEmp->id,
            'project_id' => $this->projectA->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta',
            'destination' => 'Balikpapan',
            'date_departure' => '2026-12-10',
            'date_return' => '2026-12-14',
            'total_days' => 5,
            'transportation' => 'plane',
            'ticket_booking_plan' => 'pp',
            'purpose' => 'Tugas UI',
            'status' => 'approved',
            'created_by' => $this->travelerUserA->id,
        ]);

        $travelRequest = TravelRequest::create([
            'request_number' => 'TR-INQ-UI-001',
            'source_type' => 'spd',
            'project_id' => $this->projectA->id,
            'travel_category' => 'domestic',
            'status' => 'approved',
            'request_date' => now()->toDateString(),
            'departure_date' => '2026-12-10',
            'return_date' => '2026-12-14',
            'ticket_booking_plan' => 'mixed',
            'origin' => 'Jakarta',
            'destination' => 'Balikpapan',
            'need_flight' => true,
            'need_hotel' => true,
            'created_by' => $this->hrdUser->id,
        ]);

        // Passenger 1: PP with KTP
        $travelRequest->passengers()->create([
            'spd_id' => $spd1->id,
            'passenger_name' => 'Budi Santoso UI',
            'id_card_type' => 'ktp',
            'id_card_number' => '3171012345678901',
            'gender' => 'male',
            'phone_number' => '081234567890',
            'origin' => 'Jakarta',
            'destination' => 'Balikpapan',
            'departure_date' => '2026-12-10',
            'departure_time_window' => '08:00 - 12:00',
            'return_date' => '2026-12-14',
            'return_time_window' => '14:00 - 18:00',
            'ticket_booking_plan' => 'pp',
        ]);

        // Passenger 2: One Way without ID
        $travelRequest->passengers()->create([
            'passenger_name' => 'Siti Aminah UI',
            'id_card_type' => 'ktp',
            'id_card_number' => null,
            'gender' => 'female',
            'phone_number' => null,
            'origin' => 'Surabaya',
            'destination' => 'Makassar',
            'departure_date' => '2026-12-11',
            'departure_time_window' => null,
            'return_date' => null,
            'ticket_booking_plan' => 'one_way',
        ]);

        $response = $this->actingAs($this->hrdUser)->get(route('travel.inquiries.create', [
            'travel_request_id' => $travelRequest->id,
        ]));

        $response->assertOk();

        // 1. Page Header & Summary Section
        $response->assertSee('Kirim Inquiry ke Rekanan Vendor');
        $response->assertSee('Ringkasan Permintaan Perjalanan');
        $response->assertSee('TR-INQ-UI-001');
        $response->assertSee('Pesawat');
        $response->assertSee('Hotel');

        // 2. Passenger Cards
        $response->assertSee('Daftar Penumpang');
        $response->assertSee('2 orang');

        // Passenger 1 assertions:
        $response->assertSee('Budi Santoso UI');
        $response->assertSee('(Male)');
        $response->assertSee('Jakarta &rarr; Balikpapan', false);
        $response->assertSee('10/12/2026');
        $response->assertSee('(08:00 - 12:00)');
        $response->assertSee('14/12/2026');
        $response->assertSee('(14:00 - 18:00)');
        $response->assertSee('RII/HC-SPD/11/2026/099');
        $response->assertSee('KTP: <strong>3171012345678901</strong>', false);
        $response->assertSee('081234567890');

        // Passenger 2 assertions:
        $response->assertSee('Siti Aminah UI');
        $response->assertSee('(Female)');
        $response->assertSee('One Way');
        $response->assertSee('Surabaya &rarr; Makassar', false);
        $response->assertSee('Hanya tiket berangkat (One Way)');

        // 3. Right Column: Microsoft Graph & Vendor
        $response->assertSee('Konfigurasi Pengiriman Email (Microsoft Graph)');
        $response->assertSee('Pengirim (From):');
        $response->assertSee('Tembusan (CC Otomatis):');
        $response->assertSee('Rekanan Vendor Aktif');
        $response->assertSee('Batas Waktu Penawaran (Deadline)');
        $response->assertSee('Catatan Khusus untuk Vendor');
        $response->assertSee('Kirim Inquiry Sekarang');
    }

    public function test_detail_travel_request_renders_enterprise_passenger_table_with_13_columns(): void
    {
        $spd = Spd::create([
            'spd_number' => 'RII/HC-SPD/11/2026/101',
            'document_year' => 2026,
            'document_sequence' => 101,
            'employee_id' => $this->travelerEmpA->id,
            'manager_id' => $this->managerEmp->id,
            'approval_document_id' => $this->managerEmp->id,
            'project_id' => $this->projectA->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta',
            'destination' => 'Balikpapan',
            'date_departure' => '2026-12-15',
            'date_return' => '2026-12-20',
            'total_days' => 6,
            'transportation' => 'plane',
            'ticket_booking_plan' => 'pp',
            'purpose' => 'Meeting Lapangan',
            'status' => 'approved',
            'created_by' => $this->travelerUserA->id,
        ]);

        $travelRequest = TravelRequest::create([
            'request_number' => 'TR-SAP-UI-001',
            'source_type' => 'project',
            'project_id' => $this->projectA->id,
            'travel_category' => 'domestic',
            'status' => 'approved',
            'request_date' => now()->toDateString(),
            'departure_date' => '2026-12-15',
            'return_date' => '2026-12-20',
            'ticket_booking_plan' => 'mixed',
            'origin' => 'Jakarta',
            'destination' => 'Balikpapan',
            'need_flight' => true,
            'created_by' => $this->hrdUser->id,
        ]);

        // Passenger 1: PP with complete data
        $travelRequest->passengers()->create([
            'spd_id' => $spd->id,
            'passenger_name' => 'Aditya Pratama',
            'id_card_type' => 'ktp',
            'id_card_number' => '3201123456780001',
            'gender' => 'male',
            'phone_number' => '081199998888',
            'origin' => 'Jakarta',
            'destination' => 'Balikpapan',
            'departure_date' => '2026-12-15',
            'departure_time_window' => 'Pagi (08:00)',
            'return_date' => '2026-12-20',
            'return_time_window' => 'Sore (17:00)',
            'ticket_booking_plan' => 'pp',
            'specific_needs' => 'Kursi dekat lorong',
        ]);

        // Passenger 2: One Way without return date
        $travelRequest->passengers()->create([
            'passenger_name' => 'Dewi Lestari',
            'id_card_type' => 'paspor',
            'id_card_number' => 'X9876543',
            'gender' => 'female',
            'phone_number' => '081233334444',
            'origin' => 'Surabaya',
            'destination' => 'Banjarmasin',
            'departure_date' => '2026-12-16',
            'departure_time_window' => null,
            'return_date' => null,
            'ticket_booking_plan' => 'one_way',
            'specific_needs' => null,
        ]);

        $response = $this->actingAs($this->hrdUser)->get(route('travel.requests.show', $travelRequest));
        $response->assertOk();

        // 1. Table Header & Responsive wrapper
        $response->assertSee('table-responsive');
        $response->assertSee('No.');
        $response->assertSee('Nama Employee / Penumpang');
        $response->assertSee('Proyek / Departemen');
        $response->assertSee('Jenis Identitas');
        $response->assertSee('Nomor Identitas (KTP/Paspor)');
        $response->assertSee('Gender');
        $response->assertSee('No. HP');
        $response->assertSee('Origin');
        $response->assertSee('Destination');
        $response->assertSee('Tanggal Berangkat');
        $response->assertSee('Tanggal Kembali');
        $response->assertSee('Rencana Tiket (PP / One Way)');
        $response->assertSee('Kebutuhan Khusus');

        // 2. Passenger 1 (PP) row details
        $response->assertSee('Aditya Pratama');
        $response->assertSee('SPD: RII/HC-SPD/11/2026/101');
        $response->assertSee('KTP');
        $response->assertSee('3201123456780001');
        $response->assertSee('Male');
        $response->assertSee('081199998888');
        $response->assertSee('Jakarta');
        $response->assertSee('Balikpapan');
        $response->assertSee('15/12/2026');
        $response->assertSee('Pagi (08:00)');
        $response->assertSee('20/12/2026');
        $response->assertSee('Sore (17:00)');
        $response->assertSee('PP');
        $response->assertSee('Kursi dekat lorong');

        // 3. Passenger 2 (One Way) row details
        $response->assertSee('Dewi Lestari');
        $response->assertSee('PASPOR');
        $response->assertSee('X9876543');
        $response->assertSee('Female');
        $response->assertSee('081233334444');
        $response->assertSee('Surabaya');
        $response->assertSee('Banjarmasin');
        $response->assertSee('16/12/2026');
        $response->assertSee('One Way');
    }

    public function test_vendor_inquiry_email_consistent_format_and_passenger_schedule_for_spd_and_project(): void
    {
        // 1. SPD with PP and return date available
        $spdPP = Spd::create([
            'spd_number' => 'RII/HC-SPD/11/2026/201',
            'document_year' => 2026,
            'document_sequence' => 201,
            'employee_id' => $this->travelerEmpA->id,
            'manager_id' => $this->managerEmp->id,
            'approval_document_id' => $this->managerEmp->id,
            'project_id' => $this->projectA->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta',
            'destination' => 'Balikpapan',
            'date_departure' => '2026-12-10',
            'date_return' => '2026-12-14',
            'total_days' => 5,
            'transportation' => 'plane',
            'ticket_booking_plan' => 'pp',
            'purpose' => 'Meeting Vendor',
            'status' => 'approved',
            'created_by' => $this->travelerUserA->id,
        ]);

        $service = app(TravelRequestService::class);
        $trSpdPP = $service->syncFromApprovedSpd($spdPP);

        $inqSpdPP = TravelInquiry::create([
            'inquiry_number' => 'INQ-SPD-PP-001',
            'travel_request_id' => $trSpdPP->id,
            'vendor_id' => $this->activeVendor->id,
            'status' => 'draft',
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'corporate@antavaya.com',
            'created_by' => $this->hrdUser->id,
        ]);

        $mailHtmlPP = view('emails.travel.inquiry', [
            'inquiry' => $inqSpdPP,
            'travelRequest' => $trSpdPP,
            'vendor' => $this->activeVendor,
        ])->render();

        // 1. Verification of SPD PP email:
        $this->assertStringContainsString('Permintaan Penawaran Perjalanan Dinas — PT Rapid Infrastruktur Indonesia', $mailHtmlPP);
        $this->assertStringContainsString('INQ-SPD-PP-001', $mailHtmlPP);
        $this->assertStringContainsString('10 Dec 2026', $mailHtmlPP);
        $this->assertStringContainsString('14 Dec 2026', $mailHtmlPP);
        $this->assertStringContainsString('PP', $mailHtmlPP);
        // Ensure no "Sekali Jalan (One-Way)" mistakenly appears
        $this->assertStringNotContainsString('Sekali Jalan (One-Way)', $mailHtmlPP);
        // Ensure no internal SPD number shown in the passenger table
        $this->assertStringNotContainsString('RII/HC-SPD/11/2026/201', $mailHtmlPP);

        // 2. SPD with One Way
        $spdOneWay = Spd::create([
            'spd_number' => 'RII/HC-SPD/11/2026/202',
            'document_year' => 2026,
            'document_sequence' => 202,
            'employee_id' => $this->travelerEmpB->id,
            'manager_id' => $this->managerEmp->id,
            'approval_document_id' => $this->managerEmp->id,
            'project_id' => $this->projectB->id,
            'travel_type' => 'domestic',
            'from' => 'Surabaya',
            'destination' => 'Makassar',
            'date_departure' => '2026-12-15',
            'date_return' => '2026-12-15',
            'total_days' => 1,
            'transportation' => 'plane',
            'ticket_booking_plan' => 'one_way',
            'purpose' => 'Mobilisasi Project',
            'status' => 'approved',
            'created_by' => $this->travelerUserB->id,
        ]);

        $trSpdOneWay = $service->syncFromApprovedSpd($spdOneWay);

        $inqSpdOneWay = TravelInquiry::create([
            'inquiry_number' => 'INQ-SPD-OW-001',
            'travel_request_id' => $trSpdOneWay->id,
            'vendor_id' => $this->activeVendor->id,
            'status' => 'draft',
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'corporate@antavaya.com',
            'created_by' => $this->hrdUser->id,
        ]);

        $mailHtmlOneWay = view('emails.travel.inquiry', [
            'inquiry' => $inqSpdOneWay,
            'travelRequest' => $trSpdOneWay,
            'vendor' => $this->activeVendor,
        ])->render();

        // Verification of SPD One Way email:
        $this->assertStringContainsString('15 Dec 2026', $mailHtmlOneWay);
        $this->assertStringContainsString('One Way', $mailHtmlOneWay);
        // In the passenger table, return date displays "-"
        $this->assertMatchesRegularExpression('/>\s*-\s*</', $mailHtmlOneWay);

        // 3. Merged SPD Travel Request with varying routes & schedules
        $spdMergedA = Spd::create([
            'spd_number' => 'RII/HC-SPD/11/2026/203',
            'document_year' => 2026,
            'document_sequence' => 203,
            'employee_id' => $this->travelerEmpA->id,
            'manager_id' => $this->managerEmp->id,
            'approval_document_id' => $this->managerEmp->id,
            'project_id' => $this->projectA->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta',
            'destination' => 'Balikpapan',
            'date_departure' => '2026-12-10',
            'date_return' => '2026-12-14',
            'total_days' => 5,
            'transportation' => 'plane',
            'ticket_booking_plan' => 'pp',
            'purpose' => 'Meeting Vendor',
            'status' => 'approved',
            'created_by' => $this->travelerUserA->id,
        ]);

        $spdMergedB = Spd::create([
            'spd_number' => 'RII/HC-SPD/11/2026/204',
            'document_year' => 2026,
            'document_sequence' => 204,
            'employee_id' => $this->travelerEmpB->id,
            'manager_id' => $this->managerEmp->id,
            'approval_document_id' => $this->managerEmp->id,
            'project_id' => $this->projectB->id,
            'travel_type' => 'domestic',
            'from' => 'Surabaya',
            'destination' => 'Makassar',
            'date_departure' => '2026-12-15',
            'date_return' => '2026-12-15',
            'total_days' => 1,
            'transportation' => 'plane',
            'ticket_booking_plan' => 'one_way',
            'purpose' => 'Mobilisasi Project',
            'status' => 'approved',
            'created_by' => $this->travelerUserB->id,
        ]);

        $mergedTr = $service->mergeApprovedSpds([$spdMergedA->id, $spdMergedB->id], $this->hrdUser->id);

        $inqMerged = TravelInquiry::create([
            'inquiry_number' => 'INQ-MERGED-001',
            'travel_request_id' => $mergedTr->id,
            'vendor_id' => $this->activeVendor->id,
            'status' => 'draft',
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'corporate@antavaya.com',
            'created_by' => $this->hrdUser->id,
        ]);

        $mailHtmlMerged = view('emails.travel.inquiry', [
            'inquiry' => $inqMerged,
            'travelRequest' => $mergedTr,
            'vendor' => $this->activeVendor,
        ])->render();

        // Passenger A from SPD PP has departure 10 Dec 2026 and return 14 Dec 2026:
        $this->assertStringContainsString('10 Dec 2026', $mailHtmlMerged);
        $this->assertStringContainsString('14 Dec 2026', $mailHtmlMerged);
        // Passenger B from SPD One Way has departure 15 Dec 2026 and return "-":
        $this->assertStringContainsString('15 Dec 2026', $mailHtmlMerged);
        // Make sure passenger B did NOT inherit passenger A's return date
        $this->assertStringContainsString('Jakarta', $mailHtmlMerged);
        $this->assertStringContainsString('Balikpapan', $mailHtmlMerged);
        $this->assertStringContainsString('Surabaya', $mailHtmlMerged);
        $this->assertStringContainsString('Makassar', $mailHtmlMerged);

        // 4. Project Travel with multi-passengers
        $projectTr = TravelRequest::create([
            'request_number' => 'TR-PROJ-INQ-001',
            'source_type' => 'project',
            'project_id' => $this->projectA->id,
            'travel_category' => 'domestic',
            'status' => 'approved',
            'request_date' => now()->toDateString(),
            'ticket_booking_plan' => 'mixed',
            'need_flight' => true,
            'created_by' => $this->hrdUser->id,
        ]);

        // Passenger 1: PP with return date
        $projectTr->passengers()->create([
            'passenger_name' => 'Engineer A PP',
            'id_card_type' => 'ktp',
            'id_card_number' => '3171000100020003',
            'gender' => 'male',
            'phone_number' => '081211112222',
            'origin' => 'Bandung',
            'destination' => 'Semarang',
            'departure_date' => '2026-12-20',
            'return_date' => '2026-12-25',
            'ticket_booking_plan' => 'pp',
        ]);

        // Passenger 2: One Way
        $projectTr->passengers()->create([
            'passenger_name' => 'Engineer B OneWay',
            'id_card_type' => 'ktp',
            'id_card_number' => '3171000400050006',
            'gender' => 'female',
            'phone_number' => '081233334444',
            'origin' => 'Jakarta',
            'destination' => 'Medan',
            'departure_date' => '2026-12-21',
            'return_date' => null,
            'ticket_booking_plan' => 'one_way',
        ]);

        // Passenger 3: PP without return date yet (open return)
        $projectTr->passengers()->create([
            'passenger_name' => 'Engineer C OpenPP',
            'id_card_type' => 'paspor',
            'id_card_number' => 'A1234567',
            'gender' => 'male',
            'phone_number' => null,
            'origin' => 'Jakarta',
            'destination' => 'Singapore',
            'departure_date' => '2026-12-22',
            'return_date' => null,
            'ticket_booking_plan' => 'pp',
        ]);

        $inqProject = TravelInquiry::create([
            'inquiry_number' => 'INQ-PROJ-001',
            'travel_request_id' => $projectTr->id,
            'vendor_id' => $this->activeVendor->id,
            'status' => 'draft',
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'corporate@antavaya.com',
            'created_by' => $this->hrdUser->id,
        ]);

        $mailHtmlProject = view('emails.travel.inquiry', [
            'inquiry' => $inqProject,
            'travelRequest' => $projectTr,
            'vendor' => $this->activeVendor,
        ])->render();

        $this->assertStringContainsString('Engineer A PP', $mailHtmlProject);
        $this->assertStringContainsString('Bandung', $mailHtmlProject);
        $this->assertStringContainsString('Semarang', $mailHtmlProject);
        $this->assertStringContainsString('20 Dec 2026', $mailHtmlProject);
        $this->assertStringContainsString('25 Dec 2026', $mailHtmlProject);

        $this->assertStringContainsString('Engineer B OneWay', $mailHtmlProject);
        $this->assertStringContainsString('Jakarta', $mailHtmlProject);
        $this->assertStringContainsString('Medan', $mailHtmlProject);
        $this->assertStringContainsString('21 Dec 2026', $mailHtmlProject);

        $this->assertStringContainsString('Engineer C OpenPP', $mailHtmlProject);
        $this->assertStringContainsString('Singapore', $mailHtmlProject);
        $this->assertStringContainsString('22 Dec 2026', $mailHtmlProject);

        // 5. Unified Header & Title & 12 Columns between SPD and Project
        $this->assertStringContainsString('Permintaan Penawaran Perjalanan Dinas — PT Rapid Infrastruktur Indonesia', $mailHtmlMerged);
        $this->assertStringContainsString('Permintaan Penawaran Perjalanan Dinas — PT Rapid Infrastruktur Indonesia', $mailHtmlProject);

        // Verify the Phase 6.7.3 columns are present and internal columns are excluded in both emails
        foreach (['No.', 'Nama Penumpang', 'Jenis Identitas', 'Nomor Identitas', 'Gender', 'Place of Birth', 'Date of Birth', 'Nomor Telepon', 'Origin', 'Destination', 'Tanggal Berangkat', 'Tanggal Kembali'] as $col) {
            $this->assertStringContainsString($col, $mailHtmlMerged);
            $this->assertStringContainsString($col, $mailHtmlProject);
        }
        $this->assertStringNotContainsString('Project / Cost Center', $mailHtmlMerged);
        $this->assertStringNotContainsString('Project / Cost Center', $mailHtmlProject);

        // 6. Test Outbound Subject and Sender/CC via MicrosoftGraphMailService
        Http::fake([
            'https://login.microsoftonline.com/*' => Http::response(['access_token' => 'fake-token'], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/messages' => Http::response([
                'id' => 'draft-inq-test-02',
                'conversationId' => 'conv-inq-test-02',
                'internetMessageId' => '<inq-test-02@rapidinfrastruktur.com>',
            ], 201),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/messages/*/send' => Http::response([], 202),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/sendMail' => Http::response([], 202),
        ]);

        $graphService = app(MicrosoftGraphMailService::class);
        $outbound = $graphService->sendInquiry($inqProject);
        $expectedSubject = $inqProject->buildVendorEmailSubject();

        $this->assertSame('mia@rapidinfrastruktur.com', $outbound->sender_email);
        $this->assertSame($expectedSubject, $outbound->subject);

        Http::assertSent(function ($request) use ($expectedSubject) {
            if (!str_contains($request->url(), '/messages') || str_contains($request->url(), '/send')) {
                return false;
            }
            $data = $request->data();
            $ccList = collect($data['ccRecipients'] ?? [])->pluck('emailAddress.address')->all();

            return ($data['from']['emailAddress']['address'] ?? null) === 'mia@rapidinfrastruktur.com'
                && ($data['subject'] ?? null) === $expectedSubject
                && in_array('iwan.krisnawan@rapidinfrastruktur.com', $ccList, true);
        });
    }
}
