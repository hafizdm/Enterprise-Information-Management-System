<?php

namespace Tests\Feature\Travel;

use App\Models\Division;
use App\Models\Employee;
use App\Models\Notification\NotificationDeliveryLog;
use App\Models\Notification\NotificationRecipient;
use App\Models\Notification\NotificationSetting;
use App\Models\Notification\NotificationThresholdState;
use App\Models\Position;
use App\Models\Project;
use App\Models\Travel\TravelBooking;
use App\Models\Travel\TravelBookingService;
use App\Models\Travel\TravelOrder;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\TravelRfp;
use App\Models\Travel\TravelRfpOrder;
use App\Models\Travel\Vendor;
use App\Models\User;
use App\Services\Notification\NotificationSettingService;
use App\Services\Notification\NotificationTypeRegistry;
use App\Services\Travel\TravelRfpService;
use App\Services\Travel\VendorCreditLimitService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RfpReservedCreditConversionTest extends TestCase
{
    use RefreshDatabase;

    protected User $gaHoUser;
    protected User $financeUser;
    protected User $adminUser;
    protected Project $project;
    protected Vendor $vendorA;
    protected Vendor $vendorB;
    protected TravelRequest $travelRequest;
    protected VendorCreditLimitService $creditLimitService;
    protected TravelRfpService $rfpService;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $division = Division::create(['name' => 'HR & GA', 'code' => 'HRGA', 'is_active' => true]);
        $position = Position::create(['name' => 'Staff GA HO', 'code' => 'GA-01', 'division_id' => $division->id, 'is_active' => true]);

        $this->gaHoUser = User::create([
            'username' => 'ga.ho.rfp',
            'email' => 'ga.ho.rfp@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
        ]);
        $this->gaHoUser->assignRole('GA HO');

        $this->financeUser = User::create([
            'username' => 'finance.rfp',
            'email' => 'finance.rfp@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
        ]);
        $this->financeUser->assignRole('Finance');

        $this->adminUser = User::create([
            'username' => 'admin.rfp',
            'email' => 'admin.rfp@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
        ]);
        $this->adminUser->assignRole('System Administrator');

        $this->project = Project::create([
            'name' => 'Proyek Trans Kalimantan',
            'cost_center' => 'CC-TK-01',
            'location' => 'Kalimantan',
            'is_active' => true,
        ]);

        $this->vendorA = Vendor::create([
            'code' => 'BPW-001',
            'name' => 'BPW Duta Pelangi',
            'email' => 'bpw@vendor.test',
            'is_active' => true,
        ]);

        $this->vendorB = Vendor::create([
            'code' => 'VND-002',
            'name' => 'Mitra Travel B',
            'email' => 'mitrab@vendor.test',
            'is_active' => false,
        ]);

        $this->travelRequest = TravelRequest::create([
            'request_number' => 'TR-CONV-001',
            'source_type' => 'project',
            'project_id' => $this->project->id,
            'travel_category' => 'domestic',
            'request_date' => now()->toDateString(),
            'status' => 'booked',
            'created_by' => $this->gaHoUser->id,
        ]);

        $this->creditLimitService = app(VendorCreditLimitService::class);
        $this->rfpService = app(TravelRfpService::class);
    }

    protected function createConfirmedOrder(Vendor $vendor, string $bookingNumber, string $orderNumber, float $amount): TravelOrder
    {
        $booking = TravelBooking::create([
            'booking_number' => $bookingNumber,
            'booking_type' => 'departure',
            'service_category' => 'flight',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $vendor->id,
            'status' => 'confirmed',
            'confirmed_by' => $this->gaHoUser->id,
            'total_actual_amount' => $amount,
        ]);

        $service = TravelBookingService::create([
            'travel_booking_id' => $booking->id,
            'service_type' => 'flight',
            'service_name' => 'Garuda Indonesia',
            'service_date' => now()->addDays(3)->toDateString(),
            'actual_cost' => $amount,
            'status' => 'booked',
        ]);

        return TravelOrder::create([
            'order_number' => $orderNumber,
            'travel_booking_id' => $booking->id,
            'travel_booking_service_id' => $service->id,
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $vendor->id,
            'service_category' => 'flight',
            'service_type' => 'flight',
            'service_name' => 'Garuda Indonesia',
            'amount' => $amount,
            'status' => 'ready_for_finance',
        ]);
    }

    protected function createUnpaidRfp(Vendor $vendor, string $rfpNumber, float $totalDpp): TravelRfp
    {
        return TravelRfp::create([
            'rfp_number' => $rfpNumber,
            'rfp_date' => now()->toDateString(),
            'vendor_id' => $vendor->id,
            'invoice_number' => 'INV-' . $rfpNumber,
            'total_dpp' => $totalDpp,
            'vat_rate' => 0,
            'vat_amount' => 0,
            'total_expenses' => $totalDpp,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);
    }

    public function test_scenario_1_and_5_and_8_bpw_duta_pelangi_reserved_credit_converts_without_double_counting(): void
    {
        // Limit: 200.000.000, Used: 13.810.000, Reserved: 154.050.000 (150.000.000 selected + 4.050.000 other)
        $this->creditLimitService->setCreditLimit($this->vendorA, 200000000, now()->toDateString(), 'Limit awal', null, $this->adminUser);
        $this->createUnpaidRfp($this->vendorA, 'RFP-UNPAID-EXISTING', 13810000);
        $orderSelected = $this->createConfirmedOrder($this->vendorA, 'BK-BPW-1', 'ORD-BPW-1', 150000000);
        $this->createConfirmedOrder($this->vendorA, 'BK-BPW-2', 'ORD-BPW-2', 4050000);

        $beforeSummary = $this->creditLimitService->getCreditSummary($this->vendorA);
        $this->assertEquals(200000000.00, $beforeSummary['credit_limit']);
        $this->assertEquals(13810000.00, $beforeSummary['used_credit']);
        $this->assertEquals(154050000.00, $beforeSummary['reserved_credit']);
        $this->assertEquals(32140000.00, $beforeSummary['available_credit']);

        // Create RFP page renders reserved amount attribute for dynamic frontend calculation
        $this->actingAs($this->gaHoUser)
            ->get(route('travel.rfps.create'))
            ->assertOk()
            ->assertSee('data-reserved-amount="150000000.00"', false);

        // Scenario 1: Create RFP with DPP 150.000.000 must succeed (Available for RFP = 182.140.000)
        $response = $this->actingAs($this->gaHoUser)->post(route('travel.rfps.store'), [
            'rfp_number' => 'RFP-BPW-150M',
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-BPW-150M',
            'travel_order_ids' => [$orderSelected->id],
            'dpp_amounts' => [$orderSelected->id => 150000000],
        ]);

        $rfp = TravelRfp::where('rfp_number', 'RFP-BPW-150M')->first();
        $this->assertNotNull($rfp);
        $response->assertRedirect(route('travel.rfps.show', $rfp));

        // Scenario 5 & 8: Selected order is no longer in Reserved Credit; moved to Used Credit without double counting
        $afterSummary = $this->creditLimitService->getCreditSummary($this->vendorA);
        $this->assertEquals(4050000.00, $afterSummary['reserved_credit']);
        $this->assertEquals(163810000.00, $afterSummary['used_credit']);
        $this->assertEquals(32140000.00, $afterSummary['available_credit']);
    }

    public function test_scenario_2_unselected_active_bookings_still_reduce_available_credit_for_rfp(): void
    {
        // Limit 200M, Used 13.81M, Selected Reserved 120M, Other Unselected Reserved 60M -> Available for RFP = 126.19M
        $this->creditLimitService->setCreditLimit($this->vendorA, 200000000, now()->toDateString(), 'Limit awal', null, $this->adminUser);
        $this->createUnpaidRfp($this->vendorA, 'RFP-UNPAID-1', 13810000);
        $orderSelected = $this->createConfirmedOrder($this->vendorA, 'BK-SEL-1', 'ORD-SEL-1', 120000000);
        $this->createConfirmedOrder($this->vendorA, 'BK-OTHER-1', 'ORD-OTHER-1', 60000000);

        // Request DPP 150M > Available for RFP (126.19M) -> must be rejected!
        $response = $this->actingAs($this->gaHoUser)->post(route('travel.rfps.store'), [
            'rfp_number' => 'RFP-OVER-OTHER-RES',
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-OVER-OTHER',
            'travel_order_ids' => [$orderSelected->id],
            'dpp_amounts' => [$orderSelected->id => 150000000],
        ]);

        $response->assertSessionHasErrors('travel_order_ids');
        $this->assertDatabaseMissing('travel_rfps', ['rfp_number' => 'RFP-OVER-OTHER-RES']);
    }

    public function test_scenario_3_dpp_exceeding_available_credit_after_conversion_is_rejected(): void
    {
        // Limit 200M, Used 13.81M, Other Reserved 4.05M -> Available for RFP = 182.14M
        $this->creditLimitService->setCreditLimit($this->vendorA, 200000000, now()->toDateString(), 'Limit awal', null, $this->adminUser);
        $this->createUnpaidRfp($this->vendorA, 'RFP-UNPAID-2', 13810000);
        $orderSelected = $this->createConfirmedOrder($this->vendorA, 'BK-EXCEED-1', 'ORD-EXCEED-1', 150000000);
        $this->createConfirmedOrder($this->vendorA, 'BK-EXCEED-2', 'ORD-EXCEED-2', 4050000);

        // Request DPP 185M > Available for RFP (182.14M) -> must be rejected!
        $response = $this->actingAs($this->gaHoUser)->post(route('travel.rfps.store'), [
            'rfp_number' => 'RFP-EXCEED-185M',
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-EXCEED-185M',
            'travel_order_ids' => [$orderSelected->id],
            'dpp_amounts' => [$orderSelected->id => 185000000],
        ]);

        $response->assertSessionHasErrors('travel_order_ids');
        $this->assertDatabaseMissing('travel_rfps', ['rfp_number' => 'RFP-EXCEED-185M']);
    }

    public function test_scenario_4_travel_orders_from_different_vendors_are_rejected(): void
    {
        $this->creditLimitService->setCreditLimit($this->vendorA, 200000000, now()->toDateString(), 'Limit A', null, $this->adminUser);
        $this->creditLimitService->setCreditLimit($this->vendorB, 200000000, now()->toDateString(), 'Limit B', null, $this->adminUser);

        $orderA = $this->createConfirmedOrder($this->vendorA, 'BK-VA-1', 'ORD-VA-1', 10000000);
        $orderB = $this->createConfirmedOrder($this->vendorB, 'BK-VB-1', 'ORD-VB-1', 20000000);

        $response = $this->actingAs($this->gaHoUser)->post(route('travel.rfps.store'), [
            'rfp_number' => 'RFP-MIXED-VND',
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-MIXED',
            'travel_order_ids' => [$orderA->id, $orderB->id],
        ]);

        $response->assertSessionHasErrors('travel_order_ids');
        $this->assertDatabaseMissing('travel_rfps', ['rfp_number' => 'RFP-MIXED-VND']);
    }

    public function test_scenario_6_and_7_paid_rfp_releases_used_credit_and_cancelled_rfp_restores_active_reservation_consistently(): void
    {
        $this->creditLimitService->setCreditLimit($this->vendorA, 100000000, now()->toDateString(), 'Limit 100M', null, $this->adminUser);
        $order1 = $this->createConfirmedOrder($this->vendorA, 'BK-P6-1', 'ORD-P6-1', 40000000);
        $order2 = $this->createConfirmedOrder($this->vendorA, 'BK-P6-2', 'ORD-P6-2', 20000000);

        // Create RFP 1 for order1 (40M)
        $rfp1 = $this->rfpService->createRfp([
            'rfp_number' => 'RFP-PAID-1',
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-PAID-1',
            'travel_order_ids' => [$order1->id],
            'dpp_amounts' => [$order1->id => 40000000],
        ], null, $this->gaHoUser);

        $summaryAfterCreate = $this->creditLimitService->getCreditSummary($this->vendorA);
        $this->assertEquals(40000000.00, $summaryAfterCreate['used_credit']);
        $this->assertEquals(20000000.00, $summaryAfterCreate['reserved_credit']);
        $this->assertEquals(40000000.00, $summaryAfterCreate['available_credit']);

        // Scenario 6: Mark RFP 1 as PAID -> Used Credit released (0), order1 does NOT re-enter Reserved Credit
        $this->rfpService->markAsPaid($rfp1, $this->financeUser, 'Lunas');

        $summaryAfterPaid = $this->creditLimitService->getCreditSummary($this->vendorA);
        $this->assertEquals(0.00, $summaryAfterPaid['used_credit']);
        $this->assertEquals(20000000.00, $summaryAfterPaid['reserved_credit']);
        $this->assertEquals(80000000.00, $summaryAfterPaid['available_credit']);

        // Scenario 7: Create RFP 2 for order2 (20M) then cancel RFP 2 -> Used Credit released, active booking reservation restored once
        $rfp2 = $this->rfpService->createRfp([
            'rfp_number' => 'RFP-CANCEL-2',
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-CANCEL-2',
            'travel_order_ids' => [$order2->id],
            'dpp_amounts' => [$order2->id => 20000000],
        ], null, $this->gaHoUser);

        $rfp2->update(['status' => 'cancelled']);

        $summaryAfterCancel = $this->creditLimitService->getCreditSummary($this->vendorA);
        $this->assertEquals(0.00, $summaryAfterCancel['used_credit']);
        $this->assertEquals(20000000.00, $summaryAfterCancel['reserved_credit']);
        $this->assertEquals(80000000.00, $summaryAfterCancel['available_credit']);
    }

    public function test_phase_6_6_credit_limit_warning_episode_triggers_after_create_rfp_commit(): void
    {
        app(NotificationTypeRegistry::class)->syncRegisteredSettings();
        $setting = NotificationSetting::query()
            ->forType(NotificationSettingService::MODULE_FINANCE, 'credit_limit_warning', NotificationSettingService::CHANNEL_EMAIL)
            ->firstOrFail();
        $setting->update([
            'is_active' => true,
            'threshold_config' => ['warning_usage_percent' => 80, 'recovery_usage_percent' => 75],
        ]);
        NotificationRecipient::create([
            'notification_setting_id' => $setting->id,
            'recipient_type' => 'to',
            'name' => 'Finance Lead',
            'email' => 'finance@rapidinfrastruktur.com',
            'is_active' => true,
        ]);
        NotificationRecipient::create([
            'notification_setting_id' => $setting->id,
            'recipient_type' => 'cc',
            'name' => 'GA HO Lead',
            'email' => 'gaho@rapidinfrastruktur.com',
            'is_active' => true,
        ]);

        config([
            'services.microsoft_graph.tenant_id' => 'test-tenant',
            'services.microsoft_graph.client_id' => 'test-client',
            'services.microsoft_graph.client_secret' => 'test-secret',
            'services.microsoft_graph.notification_mailbox' => 'noreply@rapidinfrastruktur.com',
            'services.microsoft_graph.notification_sender_name' => 'EIMS',
        ]);

        $captured = [];
        Http::fake([
            'https://login.microsoftonline.com/*' => Http::response(['access_token' => 'fake-token', 'expires_in' => 3600], 200),
            'https://graph.microsoft.com/v1.0/users/*/messages/*/send' => Http::response([], 202),
            'https://graph.microsoft.com/v1.0/users/*/messages' => function ($request) use (&$captured) {
                $captured[] = json_decode($request->body(), true);
                return Http::response([
                    'id' => 'draft-cl-' . count($captured),
                    'internetMessageId' => '<cl-' . count($captured) . '@rapidinfrastruktur.com>',
                ], 201);
            },
        ]);

        // Limit 200M, Used 13.81M, Reserved 150M -> Create RFP with DPP 150M -> total exposure 163.81M (81.91% >= 80%)
        $this->creditLimitService->setCreditLimit($this->vendorA, 200000000, now()->toDateString(), 'Limit 200M', null, $this->adminUser);
        $this->createUnpaidRfp($this->vendorA, 'RFP-UNPAID-WARN', 13810000);
        $order = $this->createConfirmedOrder($this->vendorA, 'BK-WARN-1', 'ORD-WARN-1', 150000000);

        $this->actingAs($this->gaHoUser)->post(route('travel.rfps.store'), [
            'rfp_number' => 'RFP-WARN-150M',
            'vendor_id' => $this->vendorA->id,
            'invoice_number' => 'INV-WARN-150M',
            'travel_order_ids' => [$order->id],
            'dpp_amounts' => [$order->id => 150000000],
        ])->assertRedirect();

        $this->assertCount(1, $captured);
        $state = NotificationThresholdState::firstOrFail();
        $this->assertTrue($state->is_breached);
        $this->assertEquals(1, $state->episode_number);
        $this->assertEquals(1, NotificationDeliveryLog::where('notification_type', 'credit_limit_warning')->count());
    }
}
