<?php

namespace Tests\Feature\Travel;

use App\Models\Project;
use App\Models\SystemActivityLog;
use App\Models\Travel\TravelBooking;
use App\Models\Travel\TravelBookingService;
use App\Models\Travel\TravelOrder;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\TravelRfp;
use App\Models\Travel\Vendor;
use App\Models\Travel\VendorCreditLimit;
use App\Models\User;
use App\Services\Travel\TravelFinanceDashboardService;
use App\Services\Travel\VendorOutstandingReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RfpDueDateManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $gaHoUser;
    protected User $financeUser;
    protected User $hrdUser;
    protected User $adminUser;
    protected Vendor $vendor;
    protected Project $project;
    protected TravelRequest $travelRequest;
    protected TravelBooking $booking;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Queue::fake();
        Storage::fake('local');

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $this->gaHoUser = User::create([
            'username' => 'ga.ho.due',
            'email' => 'ga.ho.due@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->gaHoUser->assignRole('GA HO');

        $this->financeUser = User::create([
            'username' => 'finance.due',
            'email' => 'finance.due@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->financeUser->assignRole('Finance');

        $this->hrdUser = User::create([
            'username' => 'hrd.due',
            'email' => 'hrd.due@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->hrdUser->assignRole('HRD');

        $this->adminUser = User::create([
            'username' => 'admin.due',
            'email' => 'admin.due@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->adminUser->assignRole('System Administrator');

        $this->project = Project::create([
            'name' => 'Proyek IKN Phase 6.4',
            'location' => 'Penajam Paser Utara',
            'cost_center' => 'CC-IKN-64',
        ]);

        $this->vendor = Vendor::create([
            'code' => 'VND-64',
            'name' => 'PT Travel Mitra Mandiri',
            'email' => 'billing@mitramandiri.co.id',
            'is_active' => true,
        ]);

        VendorCreditLimit::create([
            'vendor_id' => $this->vendor->id,
            'credit_limit' => 500000000.00,
            'effective_date' => now()->subMonth()->toDateString(),
            'created_by' => $this->financeUser->id,
            'updated_by' => $this->financeUser->id,
        ]);

        $this->travelRequest = TravelRequest::create([
            'request_number' => 'TR-202612-6401',
            'source_type' => 'project',
            'project_id' => $this->project->id,
            'status' => 'booked',
            'request_date' => now()->toDateString(),
            'departure_date' => now()->addDays(2)->toDateString(),
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Balikpapan (BPN)',
            'created_by' => $this->gaHoUser->id,
        ]);

        $this->booking = TravelBooking::create([
            'booking_number' => 'BKG-202612-6401',
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'service_category' => 'flight',
            'status' => 'verified',
            'total_actual_amount' => 3000000.00,
            'confirmed_at' => now(),
            'confirmed_by' => $this->gaHoUser->id,
        ]);
    }

    protected function createAvailableOrder(string $orderNumber, float $amount = 1500000.00): TravelOrder
    {
        $svc = TravelBookingService::create([
            'travel_booking_id' => $this->booking->id,
            'service_type' => 'flight',
            'service_name' => 'Garuda Indonesia',
            'actual_cost' => $amount,
            'status' => 'ticketed',
        ]);

        return TravelOrder::create([
            'order_number' => $orderNumber,
            'travel_booking_service_id' => $svc->id,
            'travel_booking_id' => $this->booking->id,
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'service_category' => 'flight',
            'service_type' => 'flight',
            'service_name' => 'Garuda Indonesia',
            'amount' => $amount,
            'cost_center' => 'CC-IKN-64',
            'status' => 'draft',
        ]);
    }

    public function test_ga_ho_can_create_rfp_with_and_without_due_date_and_upload_invoice_with_due_date(): void
    {
        $order1 = $this->createAvailableOrder('TO-202612-6401');
        $dueDate = now()->addDays(14)->toDateString();

        // 1. Create RFP dengan Due Date
        $resWithDue = $this->actingAs($this->gaHoUser)->post(route('travel.rfps.store'), [
            'rfp_number' => 'RFP-202612-6401',
            'due_date' => $dueDate,
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-6401',
            'travel_order_ids' => [$order1->id],
        ]);
        $resWithDue->assertRedirect();

        $rfp1 = TravelRfp::where('rfp_number', 'RFP-202612-6401')->firstOrFail();
        $this->assertEquals($dueDate, $rfp1->due_date?->toDateString());
        $this->assertEquals(TravelRfp::DUE_STATUS_UPCOMING, $rfp1->due_status);

        // 2. Create RFP tanpa Due Date
        $order2 = $this->createAvailableOrder('TO-202612-6402');
        $resNoDue = $this->actingAs($this->gaHoUser)->post(route('travel.rfps.store'), [
            'rfp_number' => 'RFP-202612-6402',
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-6402',
            'travel_order_ids' => [$order2->id],
        ]);
        $resNoDue->assertRedirect();

        $rfp2 = TravelRfp::where('rfp_number', 'RFP-202612-6402')->firstOrFail();
        $this->assertNull($rfp2->due_date);
        $this->assertEquals(TravelRfp::DUE_STATUS_NO_DUE_DATE, $rfp2->due_status);

        // 3. GA HO mengisi Due Date saat upload invoice
        $newDueDate = now()->addDays(21)->toDateString();
        $uploadRes = $this->actingAs($this->gaHoUser)->post(route('travel.rfps.invoice.upload', $rfp2), [
            'invoice_file' => UploadedFile::fake()->create('inv6402.pdf', 120, 'application/pdf'),
            'due_date' => $newDueDate,
        ]);
        $uploadRes->assertRedirect(route('travel.rfps.show', $rfp2));

        $rfp2->refresh();
        $this->assertEquals($newDueDate, $rfp2->due_date?->toDateString());
    }

    public function test_finance_can_set_update_and_clear_due_date_with_audit_log_and_authorization(): void
    {
        $order = $this->createAvailableOrder('TO-202612-6403');
        $rfp = TravelRfp::create([
            'rfp_number' => 'RFP-202612-6403',
            'rfp_date' => now()->toDateString(),
            'due_date' => null,
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-6403',
            'total_dpp' => $order->amount,
            'vat_rate' => 0.0110,
            'vat_amount' => 16500,
            'total_expenses' => 1516500,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        $firstDue = now()->addDays(10)->toDateString();

        // Non-Finance ditolak (403)
        $this->actingAs($this->gaHoUser)
            ->patch(route('travel.finance.rfps.due-date.update', $rfp), ['due_date' => $firstDue])
            ->assertStatus(403);
        $this->actingAs($this->hrdUser)
            ->patch(route('travel.finance.rfps.due-date.update', $rfp), ['due_date' => $firstDue])
            ->assertStatus(403);
        $this->actingAs($this->adminUser)
            ->patch(route('travel.finance.rfps.due-date.update', $rfp), ['due_date' => $firstDue])
            ->assertStatus(403);

        // 4. Finance menetapkan Due Date
        $this->actingAs($this->financeUser)
            ->patch(route('travel.finance.rfps.due-date.update', $rfp), [
                'due_date' => $firstDue,
                'notes' => 'TOP 10 hari',
            ])
            ->assertRedirect();

        $this->assertEquals($firstDue, $rfp->fresh()->due_date?->toDateString());

        // 5. Finance mengubah Due Date
        $secondDue = now()->addDays(20)->toDateString();
        $this->actingAs($this->financeUser)
            ->patch(route('travel.finance.rfps.due-date.update', $rfp), [
                'due_date' => $secondDue,
                'notes' => 'Revisi TOP 20 hari',
            ])
            ->assertRedirect();

        $this->assertEquals($secondDue, $rfp->fresh()->due_date?->toDateString());

        // 9. Audit log tercatat (old_values & new_values)
        $latestLog = SystemActivityLog::where('subject_type', TravelRfp::class)
            ->where('subject_id', $rfp->id)
            ->where('feature', 'Travel RFP Due Date')
            ->latest('id')
            ->first();

        $this->assertNotNull($latestLog);
        $this->assertEquals($firstDue, $latestLog->old_values['due_date'] ?? null);
        $this->assertEquals($secondDue, $latestLog->new_values['due_date'] ?? null);

        // 6. Finance mengosongkan Due Date
        $this->actingAs($this->financeUser)
            ->patch(route('travel.finance.rfps.due-date.update', $rfp), [
                'due_date' => null,
            ])
            ->assertRedirect();

        $this->assertNull($rfp->fresh()->due_date);

        // 7. Ditolak untuk status PAID
        $paidRfp = TravelRfp::create([
            'rfp_number' => 'RFP-202612-6404',
            'rfp_date' => now()->toDateString(),
            'due_date' => $firstDue,
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-6404',
            'total_dpp' => 1000000,
            'vat_rate' => 0,
            'vat_amount' => 0,
            'total_expenses' => 1000000,
            'status' => 'paid',
            'paid_at' => now(),
            'paid_by' => $this->financeUser->id,
            'created_by' => $this->gaHoUser->id,
        ]);

        $this->actingAs($this->financeUser)
            ->patch(route('travel.finance.rfps.due-date.update', $paidRfp), ['due_date' => $secondDue])
            ->assertStatus(403);

        // 8. Ditolak untuk status CANCELLED
        $cancelledRfp = TravelRfp::create([
            'rfp_number' => 'RFP-202612-6405',
            'rfp_date' => now()->toDateString(),
            'due_date' => $firstDue,
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-6405',
            'total_dpp' => 1000000,
            'vat_rate' => 0,
            'vat_amount' => 0,
            'total_expenses' => 1000000,
            'status' => 'cancelled',
            'created_by' => $this->gaHoUser->id,
        ]);

        $this->actingAs($this->financeUser)
            ->patch(route('travel.finance.rfps.due-date.update', $cancelledRfp), ['due_date' => $secondDue])
            ->assertStatus(403);
    }

    public function test_due_status_indicators_filters_mark_as_paid_and_outstanding_aging_consistency(): void
    {
        $rfpUpcoming = TravelRfp::create([
            'rfp_number' => 'RFP-DUE-UPCOMING',
            'rfp_date' => now()->subDays(5)->toDateString(),
            'due_date' => now()->addDays(5)->toDateString(),
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-UP',
            'total_dpp' => 1000000,
            'vat_rate' => 0,
            'vat_amount' => 0,
            'total_expenses' => 1000000,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        $rfpToday = TravelRfp::create([
            'rfp_number' => 'RFP-DUE-TODAY',
            'rfp_date' => now()->subDays(10)->toDateString(),
            'due_date' => now()->toDateString(),
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-TD',
            'total_dpp' => 2000000,
            'vat_rate' => 0,
            'vat_amount' => 0,
            'total_expenses' => 2000000,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        $rfpOverdue = TravelRfp::create([
            'rfp_number' => 'RFP-DUE-OVERDUE',
            'rfp_date' => now()->subDays(45)->toDateString(),
            'due_date' => now()->subDays(3)->toDateString(),
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-OD',
            'total_dpp' => 3000000,
            'vat_rate' => 0,
            'vat_amount' => 0,
            'total_expenses' => 3000000,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        $rfpNoDue = TravelRfp::create([
            'rfp_number' => 'RFP-DUE-NONE',
            'rfp_date' => now()->subDays(15)->toDateString(),
            'due_date' => null,
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-ND',
            'total_dpp' => 4000000,
            'vat_rate' => 0,
            'vat_amount' => 0,
            'total_expenses' => 4000000,
            'status' => 'unpaid',
            'created_by' => $this->gaHoUser->id,
        ]);

        // 10, 11, 12, 13: Evaluasi status jatuh tempo
        $this->assertEquals(TravelRfp::DUE_STATUS_UPCOMING, $rfpUpcoming->due_status);
        $this->assertEquals(TravelRfp::DUE_STATUS_DUE_TODAY, $rfpToday->due_status);
        $this->assertEquals(TravelRfp::DUE_STATUS_OVERDUE, $rfpOverdue->due_status);
        $this->assertEquals(TravelRfp::DUE_STATUS_NO_DUE_DATE, $rfpNoDue->due_status);
        $this->assertStringContainsString('Overdue', $rfpOverdue->due_status_meta['label']);
        $this->assertEquals('No Due Date', $rfpNoDue->due_status_meta['label']);

        // Filter due_status pada Finance Monitoring
        $overdueList = $this->actingAs($this->financeUser)->get(route('travel.finance.rfps.index', ['due_status' => 'overdue']));
        $overdueList->assertStatus(200);
        $overdueList->assertSee('RFP-DUE-OVERDUE', false);
        $overdueList->assertDontSee('RFP-DUE-UPCOMING', false);
        $overdueList->assertDontSee('RFP-DUE-NONE', false);

        // 16. Outstanding & Aging tetap konsisten dengan perhitungan existing (berdasarkan rfp_date)
        $dashData = app(TravelFinanceDashboardService::class)->getDashboardData(['period' => 'all'], $this->financeUser);
        $this->assertEquals(10000000.0, $dashData['kpi']['current_outstanding']);

        $vorSummary = app(VendorOutstandingReportService::class)->getSummary([]);
        $this->assertEquals(4, $vorSummary['total_unpaid_rfp']);
        $this->assertEquals(10000000.0, $vorSummary['total_outstanding_amount']);
        // 30 hari: rfpUpcoming (5h), rfpToday (10h), rfpNoDue (15h) = 7jt; 31-60 hari: rfpOverdue (45h) = 3jt
        $this->assertEquals(3, $vorSummary['aging_breakdown'][VendorOutstandingReportService::AGING_0_30]['count']);
        $this->assertEquals(7000000.0, $vorSummary['aging_breakdown'][VendorOutstandingReportService::AGING_0_30]['amount']);
        $this->assertEquals(1, $vorSummary['aging_breakdown'][VendorOutstandingReportService::AGING_31_60]['count']);
        $this->assertEquals(3000000.0, $vorSummary['aging_breakdown'][VendorOutstandingReportService::AGING_31_60]['amount']);

        // 14. Mark as Paid tetap berhasil untuk RFP tanpa Due Date
        $this->actingAs($this->financeUser)
            ->post(route('travel.finance.rfps.mark-as-paid', $rfpNoDue), ['notes' => 'Lunas tanpa due date'])
            ->assertRedirect();
        $this->assertEquals('paid', $rfpNoDue->fresh()->status);

        // 15. Mark as Paid tetap berhasil untuk RFP Overdue & tidak lagi dianggap Overdue
        $this->actingAs($this->financeUser)
            ->post(route('travel.finance.rfps.mark-as-paid', $rfpOverdue), ['notes' => 'Lunas setelah overdue'])
            ->assertRedirect();
        $rfpOverdue->refresh();
        $this->assertEquals('paid', $rfpOverdue->status);
        $this->assertNull($rfpOverdue->due_status);
    }
}
