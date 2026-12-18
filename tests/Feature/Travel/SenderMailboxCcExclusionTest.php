<?php

namespace Tests\Feature\Travel;

use App\Models\Division;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Project;
use App\Models\Travel\TravelBooking;
use App\Models\Travel\TravelInquiry;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\TravelRequestPassenger;
use App\Models\Travel\TravelVendorControl;
use App\Models\Travel\Vendor;
use App\Models\Travel\VendorCategoryContact;
use App\Models\Travel\VendorQuotationPackage;
use App\Models\User;
use App\Services\Travel\MicrosoftGraphMailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SenderMailboxCcExclusionTest extends TestCase
{
    use RefreshDatabase;

    protected User $miaUser;
    protected Employee $miaEmployee;
    protected User $travelerUser;
    protected Employee $travelerEmployee;
    protected Project $project;
    protected Vendor $vendor;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $division = Division::create(['name' => 'HR & GA', 'code' => 'HRGA', 'is_active' => true]);
        $position = Position::create(['name' => 'HR Officer', 'code' => 'HR-01', 'division_id' => $division->id, 'is_active' => true]);

        $this->project = Project::create([
            'name' => 'Head Office Jakarta',
            'location' => 'Jakarta',
            'cost_center' => 'CC-HO-01',
        ]);

        $this->miaUser = User::create([
            'username' => 'mia.agustina',
            'email' => 'mia@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->miaUser->assignRole('HRD');

        $this->miaEmployee = Employee::create([
            'user_id' => $this->miaUser->id,
            'nik' => 'HO-MIA-001',
            'full_name' => 'Mia Agustina',
            'religion' => 'Islam',
            'gender' => 'Female',
            'email' => 'mia@rapidinfrastruktur.com',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'employee_status' => 'Permanent',
            'total_annual_leave' => 12,
        ]);

        $this->travelerUser = User::create([
            'username' => 'andi.pratama',
            'email' => 'andi.pratama@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);

        $this->travelerEmployee = Employee::create([
            'user_id' => $this->travelerUser->id,
            'nik' => 'EMP-002',
            'full_name' => 'Andi Pratama',
            'religion' => 'Islam',
            'gender' => 'Male',
            'email' => 'andi.pratama@rapidinfrastruktur.com',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'employee_status' => 'Permanent',
            'total_annual_leave' => 12,
        ]);

        $this->vendor = Vendor::create([
            'name' => 'PT Panorama JTB Tours',
            'code' => 'VND-001',
            'email' => 'vendor@panoramajtb.co.id',
            'is_active' => true,
        ]);

        VendorCategoryContact::create([
            'vendor_id' => $this->vendor->id,
            'service_category' => 'flight',
            'pic_name' => 'Rina',
            'email_to' => 'flight@panoramajtb.co.id',
            'email_cc' => 'ticketing@panoramajtb.co.id',
        ]);

        TravelVendorControl::updateOrCreate(['id' => 1], ['active_vendor_id' => $this->vendor->id]);
    }

    public function test_resolver_excludes_sender_mailbox_case_insensitively_and_keeps_valid_cc_recipients(): void
    {
        // Simulate Mia's email having mixed casing and whitespace
        $this->miaUser->update(['email' => '  MIA@RapidInfrastruktur.COM  ']);
        $this->miaEmployee->update(['email' => '  MIA@RapidInfrastruktur.COM  ']);

        $tr = TravelRequest::create([
            'request_number' => 'TR-202612-9001',
            'request_date' => now()->toDateString(),
            'source_type' => 'project',
            'project_id' => $this->project->id,
            'created_by' => $this->miaUser->id,
            'origin' => 'Jakarta',
            'destination' => 'Surabaya',
            'departure_date' => now()->addDays(5),
            'return_date' => now()->addDays(7),
            'need_flight' => true,
            'ticket_booking_plan' => 'pp',
            'status' => 'approved',
        ]);

        TravelRequestPassenger::create([
            'travel_request_id' => $tr->id,
            'employee_id' => $this->travelerEmployee->id,
            'passenger_name' => $this->travelerEmployee->full_name,
            'ticket_booking_plan' => 'pp',
        ]);

        // Duplicate passenger pointing to same traveler email with different casing
        TravelRequestPassenger::create([
            'travel_request_id' => $tr->id,
            'employee_id' => $this->travelerEmployee->id,
            'passenger_name' => 'ANDI PRATAMA',
            'ticket_booking_plan' => 'pp',
        ]);

        $service = app(MicrosoftGraphMailService::class);
        $cc = $service->resolveRequesterCcRecipients($tr);
        $addresses = array_map(fn ($item) => strtolower($item['emailAddress']['address']), $cc);

        $this->assertNotContains('mia@rapidinfrastruktur.com', $addresses);
        $this->assertContains(strtolower(MicrosoftGraphMailService::STATIC_CC_MAILBOX), $addresses);
        $this->assertContains('andi.pratama@rapidinfrastruktur.com', $addresses);
        $this->assertCount(2, $addresses, 'Deduplication must keep only Andi and static CC Iwan.');
    }

    public function test_booking_show_inquiry_create_and_inquiry_show_exclude_sender_from_cc_modal(): void
    {
        $tr = TravelRequest::create([
            'request_number' => 'TR-202612-9002',
            'request_date' => now()->toDateString(),
            'source_type' => 'project',
            'project_id' => $this->project->id,
            'created_by' => $this->miaUser->id,
            'origin' => 'Jakarta',
            'destination' => 'Makassar',
            'departure_date' => now()->addDays(6),
            'return_date' => now()->addDays(8),
            'need_flight' => true,
            'ticket_booking_plan' => 'pp',
            'status' => 'approved',
        ]);

        TravelRequestPassenger::create([
            'travel_request_id' => $tr->id,
            'employee_id' => $this->travelerEmployee->id,
            'passenger_name' => $this->travelerEmployee->full_name,
            'ticket_booking_plan' => 'pp',
        ]);

        // 1. Travel Inquiry Create UI
        $this->actingAs($this->miaUser)
            ->get(route('travel.inquiries.create', ['travel_request_id' => $tr->id]))
            ->assertOk()
            ->assertViewHas('ccRecipients', function (array $cc) {
                $addrs = array_map(fn ($i) => strtolower($i['emailAddress']['address']), $cc);
                return !in_array('mia@rapidinfrastruktur.com', $addrs, true)
                    && in_array(strtolower(MicrosoftGraphMailService::STATIC_CC_MAILBOX), $addrs, true)
                    && in_array('andi.pratama@rapidinfrastruktur.com', $addrs, true);
            });

        $inquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-202612-9002-FLT',
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendor->id,
            'service_category' => 'flight',
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'flight@panoramajtb.co.id',
            'status' => 'sent',
            'created_by' => $this->miaUser->id,
        ]);

        // 2. Travel Inquiry Show / Revision Modal UI
        $this->actingAs($this->miaUser)
            ->get(route('travel.inquiries.show', $inquiry))
            ->assertOk()
            ->assertViewHas('ccRecipients', function (array $cc) {
                $addrs = array_map(fn ($i) => strtolower($i['emailAddress']['address']), $cc);
                return !in_array('mia@rapidinfrastruktur.com', $addrs, true)
                    && in_array(strtolower(MicrosoftGraphMailService::STATIC_CC_MAILBOX), $addrs, true)
                    && in_array('andi.pratama@rapidinfrastruktur.com', $addrs, true);
            });

        $package = VendorQuotationPackage::create([
            'travel_inquiry_id' => $inquiry->id,
            'vendor_id' => $this->vendor->id,
            'quotation_number' => 'QT-202612-9002',
            'package_name' => 'Paket A',
            'total_estimated_cost' => 2500000,
            'valid_until' => now()->addDays(2),
            'status' => 'selected',
            'created_by' => $this->miaUser->id,
        ]);

        $booking = TravelBooking::create([
            'booking_number' => 'BK-202612-9002',
            'travel_request_id' => $tr->id,
            'vendor_quotation_package_id' => $package->id,
            'vendor_id' => $this->vendor->id,
            'service_category' => 'flight',
            'total_cost' => 2500000,
            'status' => 'confirmed',
            'confirmed_by' => $this->miaUser->id,
            'confirmed_at' => now(),
            'created_by' => $this->miaUser->id,
        ]);

        // 3. Final Booking Confirmation Modal UI
        $this->actingAs($this->miaUser)
            ->get(route('travel.bookings.show', $booking))
            ->assertOk()
            ->assertViewHas('ccRecipients', function (array $cc) {
                $addrs = array_map(fn ($i) => strtolower($i['emailAddress']['address']), $cc);
                return !in_array('mia@rapidinfrastruktur.com', $addrs, true)
                    && in_array(strtolower(MicrosoftGraphMailService::STATIC_CC_MAILBOX), $addrs, true)
                    && in_array('andi.pratama@rapidinfrastruktur.com', $addrs, true);
            });

        // 4. Verify Graph payload matches UI internal CC + category CC and keeps mia as sender only
        Http::fake([
            'https://graph.microsoft.com/v1.0/users/*/messages' => Http::response([
                'id' => 'draft-msg-9002',
                'conversationId' => 'conv-9002',
                'internetMessageId' => '<bk-9002@rapidinfrastruktur.com>',
            ], 201),
            'https://graph.microsoft.com/v1.0/users/*/messages/*/send' => Http::response(null, 202),
        ]);

        app(MicrosoftGraphMailService::class)->sendFinalBookingConfirmation($booking, 'Mohon segera issued.', $this->miaUser->id);

        Http::assertSent(function (ClientRequest $request) {
            if (!str_ends_with($request->url(), '/messages')) {
                return false;
            }
            $data = $request->data();
            $from = strtolower($data['from']['emailAddress']['address'] ?? '');
            $cc = array_map(fn ($item) => strtolower($item['emailAddress']['address']), $data['ccRecipients'] ?? []);

            return $from === 'mia@rapidinfrastruktur.com'
                && !in_array('mia@rapidinfrastruktur.com', $cc, true)
                && in_array(strtolower(MicrosoftGraphMailService::STATIC_CC_MAILBOX), $cc, true)
                && in_array('andi.pratama@rapidinfrastruktur.com', $cc, true)
                && in_array('ticketing@panoramajtb.co.id', $cc, true);
        });
    }
}
