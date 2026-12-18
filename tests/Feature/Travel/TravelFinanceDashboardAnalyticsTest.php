<?php

namespace Tests\Feature\Travel;

use App\Models\Division;
use App\Models\Position;
use App\Models\Travel\TravelOrder;
use App\Models\Travel\TravelRfp;
use App\Models\Travel\TravelRfpOrder;
use App\Models\Travel\Vendor;
use App\Models\User;
use App\Services\Travel\TravelFinanceDashboardService;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TravelFinanceDashboardAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected TravelFinanceDashboardService $service;
    protected Vendor $vendor;
    protected User $creator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $division = Division::create(['name' => 'Corporate', 'code' => 'CORP', 'is_active' => true]);
        $position = Position::create(['name' => 'Staff', 'code' => 'STF', 'division_id' => $division->id, 'is_active' => true]);

        $this->creator = User::create([
            'username' => 'analytics.test',
            'email' => 'analytics@test.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);

        $this->vendor = Vendor::create([
            'name' => 'PT Travel Vendor Analytics',
            'code' => 'TVA',
            'is_active' => true,
        ]);

        $this->service = app(TravelFinanceDashboardService::class);
    }

    protected function createRfp(array $attributes = []): TravelRfp
    {
        static $seq = 100;
        $dpp = $attributes['total_dpp'] ?? 10000000;
        $vatRate = $attributes['vat_rate'] ?? 0.11;
        $vat = $attributes['vat_amount'] ?? round($dpp * $vatRate, 2);
        $total = $attributes['total_expenses'] ?? ($dpp + $vat);

        return TravelRfp::create(array_merge([
            'rfp_number' => 'RFP-ANALYTICS-' . str_pad($seq++, 4, '0', STR_PAD_LEFT),
            'rfp_date' => Carbon::now()->format('Y-m-d'),
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-' . uniqid(),
            'total_dpp' => $dpp,
            'vat_rate' => $vatRate,
            'vat_amount' => $vat,
            'total_expenses' => $total,
            'status' => 'unpaid',
            'created_by' => $this->creator->id,
        ], $attributes));
    }

    /**
     * Test Expense Trend:
     * - Paid based on paid_at.
     * - Unpaid based on rfp_date.
     * - Cancelled RFPs excluded.
     * - 6 calendar months structure.
     */
    public function test_expense_trend_dual_date_basis_and_cancelled_exclusion(): void
    {
        Carbon::setTestNow('2026-11-20 12:00:00');

        // 1. Paid in November, but RFP date was in October
        $this->createRfp([
            'rfp_date' => '2026-10-15',
            'total_expenses' => 15000000,
            'status' => 'paid',
            'paid_at' => '2026-11-05 10:00:00',
        ]);

        // 2. Unpaid in October
        $this->createRfp([
            'rfp_date' => '2026-10-20',
            'total_expenses' => 20000000,
            'status' => 'unpaid',
        ]);

        // 3. Unpaid in November
        $this->createRfp([
            'rfp_date' => '2026-11-10',
            'total_expenses' => 30000000,
            'status' => 'unpaid',
        ]);

        // 4. Cancelled in November (MUST BE EXCLUDED)
        $this->createRfp([
            'rfp_date' => '2026-11-08',
            'total_expenses' => 50000000,
            'status' => 'cancelled',
        ]);

        // 5. Paid in August
        $this->createRfp([
            'rfp_date' => '2026-08-01',
            'total_expenses' => 8000000,
            'status' => 'paid',
            'paid_at' => '2026-08-10 14:00:00',
        ]);

        $trend = $this->service->getExpenseTrend('2026-11-30', 6);

        // Expect 6 months: Jun 2026, Jul 2026, Aug 2026, Sep 2026, Oct 2026, Nov 2026
        $this->assertCount(6, $trend['labels']);
        $this->assertEquals(['Jun 2026', 'Jul 2026', 'Aug 2026', 'Sep 2026', 'Oct 2026', 'Nov 2026'], $trend['labels']);

        // Check August (index 2): Paid = 8M, Unpaid = 0
        $this->assertEquals(8000000.0, $trend['paid_series'][2]);
        $this->assertEquals(0.0, $trend['unpaid_series'][2]);

        // Check October (index 4): Paid = 0 (paid in Nov), Unpaid = 20M (rfp_date)
        $this->assertEquals(0.0, $trend['paid_series'][4]);
        $this->assertEquals(20000000.0, $trend['unpaid_series'][4]);

        // Check November (index 5): Paid = 15M (paid_at in Nov), Unpaid = 30M (rfp_date in Nov, cancelled 50M excluded)
        $this->assertEquals(15000000.0, $trend['paid_series'][5]);
        $this->assertEquals(30000000.0, $trend['unpaid_series'][5]);
    }

    /**
     * Test Cost Center Breakdown:
     * - Sources nominal from `travel_rfp_orders.dpp_amount`.
     * - Groups by `travel_orders.cost_center`.
     * - Maps null/empty cost center to 'NON-PROJECT / HO UNALLOCATED'.
     * - Includes paid and unpaid RFPs, excludes cancelled.
     * - Excludes VAT (DPP only).
     * - No duplication from joins.
     */
    public function test_cost_center_breakdown_dpp_aggregation_and_reconciliation(): void
    {
        Carbon::setTestNow('2026-11-20 12:00:00');

        // Travel Request & Booking setup for valid FKs
        $travelRequest = \App\Models\Travel\TravelRequest::create([
            'request_number' => 'TR-ANALYTICS-001',
            'request_date' => now()->toDateString(),
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Balikpapan (BPN)',
            'departure_date' => now()->addDays(5)->toDateString(),
            'trip_type' => 'one_way',
            'status' => 'approved',
            'source_type' => 'general',
            'created_by' => $this->creator->id,
        ]);

        $booking = \App\Models\Travel\TravelBooking::create([
            'booking_number' => 'BKG-ANALYTICS-001',
            'travel_request_id' => $travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'status' => 'confirmed',
            'confirmed_by' => $this->creator->id,
            'total_cost' => 45000000,
        ]);

        $svc1 = \App\Models\Travel\TravelBookingService::create([
            'travel_booking_id' => $booking->id,
            'service_type' => 'flight',
            'service_name' => 'Flight Jakarta - Surabaya',
            'category' => 'flight',
            'actual_cost' => 12000000,
            'status' => 'ticketed',
        ]);

        $svc2 = \App\Models\Travel\TravelBookingService::create([
            'travel_booking_id' => $booking->id,
            'service_type' => 'hotel',
            'service_name' => 'Hotel Surabaya 3 Nights',
            'category' => 'hotel',
            'actual_cost' => 25000000,
            'status' => 'ticketed',
        ]);

        $svc3 = \App\Models\Travel\TravelBookingService::create([
            'travel_booking_id' => $booking->id,
            'service_type' => 'other',
            'service_name' => 'Airport Transfer',
            'category' => 'other',
            'actual_cost' => 8000000,
            'status' => 'ticketed',
        ]);

        // Order A (Project Alpha)
        $orderAlpha = TravelOrder::create([
            'order_number' => 'TO-TEST-001',
            'travel_booking_service_id' => $svc1->id,
            'travel_booking_id' => $booking->id,
            'travel_request_id' => $travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'service_category' => 'flight',
            'service_type' => 'flight',
            'service_name' => 'Flight Jakarta - Surabaya',
            'amount' => 12000000, // Header amount should NOT be used
            'cost_center' => 'PRJ-ALPHA',
            'status' => 'confirmed',
        ]);

        // Order B (Project Beta)
        $orderBeta = TravelOrder::create([
            'order_number' => 'TO-TEST-002',
            'travel_booking_service_id' => $svc2->id,
            'travel_booking_id' => $booking->id,
            'travel_request_id' => $travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'service_category' => 'hotel',
            'service_type' => 'hotel',
            'service_name' => 'Hotel Surabaya 3 Nights',
            'amount' => 25000000,
            'cost_center' => 'PRJ-BETA',
            'status' => 'confirmed',
        ]);

        // Order C (No Cost Center)
        $orderUnallocated = TravelOrder::create([
            'order_number' => 'TO-TEST-003',
            'travel_booking_service_id' => $svc3->id,
            'travel_booking_id' => $booking->id,
            'travel_request_id' => $travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'service_category' => 'other',
            'service_type' => 'other',
            'service_name' => 'Airport Transfer',
            'amount' => 8000000,
            'cost_center' => null,
            'status' => 'confirmed',
        ]);

        // RFP 1 (Unpaid in November): Contains Alpha (10M DPP) and Beta (20M DPP) -> Total DPP 30M + 11% VAT
        $rfp1 = $this->createRfp([
            'rfp_date' => '2026-11-05',
            'total_dpp' => 30000000,
            'vat_amount' => 3300000,
            'total_expenses' => 33300000,
            'status' => 'unpaid',
        ]);
        TravelRfpOrder::create([
            'travel_rfp_id' => $rfp1->id,
            'travel_order_id' => $orderAlpha->id,
            'dpp_amount' => 10000000,
        ]);
        TravelRfpOrder::create([
            'travel_rfp_id' => $rfp1->id,
            'travel_order_id' => $orderBeta->id,
            'dpp_amount' => 20000000,
        ]);

        // RFP 2 (Paid in November): Contains Unallocated (5M DPP) -> Total DPP 5M + 11% VAT
        $rfp2 = $this->createRfp([
            'rfp_date' => '2026-11-10',
            'total_dpp' => 5000000,
            'vat_amount' => 550000,
            'total_expenses' => 5550000,
            'status' => 'paid',
            'paid_at' => '2026-11-12 10:00:00',
        ]);
        TravelRfpOrder::create([
            'travel_rfp_id' => $rfp2->id,
            'travel_order_id' => $orderUnallocated->id,
            'dpp_amount' => 5000000,
        ]);

        $svc4 = \App\Models\Travel\TravelBookingService::create([
            'travel_booking_id' => $booking->id,
            'service_type' => 'flight',
            'service_name' => 'Flight Cancelled Segment',
            'category' => 'flight',
            'actual_cost' => 15000000,
            'status' => 'ticketed',
        ]);

        $orderCancelled = TravelOrder::create([
            'order_number' => 'TO-TEST-004',
            'travel_booking_service_id' => $svc4->id,
            'travel_booking_id' => $booking->id,
            'travel_request_id' => $travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'service_category' => 'flight',
            'service_type' => 'flight',
            'service_name' => 'Flight Cancelled Segment',
            'amount' => 15000000,
            'cost_center' => 'PRJ-ALPHA',
            'status' => 'confirmed',
        ]);

        // RFP 3 (Cancelled in November): Contains Alpha (15M DPP) -> MUST BE EXCLUDED
        $rfp3 = $this->createRfp([
            'rfp_date' => '2026-11-15',
            'total_dpp' => 15000000,
            'vat_amount' => 1650000,
            'total_expenses' => 16650000,
            'status' => 'cancelled',
        ]);
        TravelRfpOrder::create([
            'travel_rfp_id' => $rfp3->id,
            'travel_order_id' => $orderCancelled->id,
            'dpp_amount' => 15000000,
        ]);

        $breakdown = $this->service->getCostCenterBreakdown('2026-11-01', '2026-11-30');

        // Total DPP should be 30M (RFP1) + 5M (RFP2) = 35M
        $this->assertEquals(35000000.0, $breakdown['total_dpp']);
        $this->assertEquals(35000000.0, $breakdown['rfp_header_total_dpp']);
        $this->assertEquals(0.0, $breakdown['discrepancy']);

        $this->assertCount(3, $breakdown['items']);

        // First item (ordered desc by DPP): PRJ-BETA (20M = 57.14%)
        $this->assertEquals('PRJ-BETA', $breakdown['items'][0]['cost_center']);
        $this->assertEquals(20000000.0, $breakdown['items'][0]['total_dpp']);
        $this->assertEquals(57.14, $breakdown['items'][0]['percentage']);

        // Second item: PRJ-ALPHA (10M = 28.57%)
        $this->assertEquals('PRJ-ALPHA', $breakdown['items'][1]['cost_center']);
        $this->assertEquals(10000000.0, $breakdown['items'][1]['total_dpp']);
        $this->assertEquals(28.57, $breakdown['items'][1]['percentage']);

        // Third item: NON-PROJECT / HO UNALLOCATED (5M = 14.29%)
        $this->assertEquals('NON-PROJECT / HO UNALLOCATED', $breakdown['items'][2]['cost_center']);
        $this->assertEquals(5000000.0, $breakdown['items'][2]['total_dpp']);
        $this->assertEquals(14.29, $breakdown['items'][2]['percentage']);
    }

    /**
     * Test full getDashboardData response contains trend and cost center data.
     */
    public function test_get_dashboard_data_includes_trend_and_cost_center_breakdown(): void
    {
        Carbon::setTestNow('2026-11-20 12:00:00');

        $data = $this->service->getDashboardData(['period' => 'this_month']);

        $this->assertArrayHasKey('trend', $data);
        $this->assertArrayHasKey('labels', $data['trend']);
        $this->assertArrayHasKey('paid_series', $data['trend']);
        $this->assertArrayHasKey('unpaid_series', $data['trend']);

        $this->assertArrayHasKey('cost_center_breakdown', $data);
        $this->assertArrayHasKey('items', $data['cost_center_breakdown']);
        $this->assertArrayHasKey('total_dpp', $data['cost_center_breakdown']);
        $this->assertArrayHasKey('rfp_header_total_dpp', $data['cost_center_breakdown']);
        $this->assertArrayHasKey('discrepancy', $data['cost_center_breakdown']);
    }
}
