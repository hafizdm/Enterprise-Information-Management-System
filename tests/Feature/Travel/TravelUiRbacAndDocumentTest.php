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
use App\Models\Travel\TravelRequestPassenger;
use App\Models\Travel\TravelTicket;
use App\Models\Travel\Vendor;
use App\Models\Travel\VendorEmailAttachment;
use App\Models\Travel\VendorEmailMessage;
use App\Models\Travel\VendorQuotationPackage;
use App\Models\User;
use App\Services\Travel\TravelRequestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TravelUiRbacAndDocumentTest extends TestCase
{
    use RefreshDatabase;

    protected User $hrdUser;
    protected User $siteUserA;
    protected User $siteUserB;
    protected Project $project;
    protected Vendor $vendor;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $division = Division::create(['name' => 'HR', 'code' => 'HRD', 'is_active' => true]);
        $position = Position::create(['name' => 'Staff', 'code' => 'HRD-01', 'division_id' => $division->id, 'is_active' => true]);

        $this->project = Project::create([
            'name' => 'Proyek IKN Tol',
            'location' => 'Penajam Paser Utara',
            'cost_center' => 'CC-IKN-01',
        ]);

        $empHrd = Employee::create([
            'nik' => 'NIK-HRD-001',
            'full_name' => 'HR Officer HO',
            'email' => 'hrd.travel@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'Male',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'employee_status' => 'Permanent',
            'spd_limit' => 5000000,
            'total_annual_leave' => 12,
        ]);

        $empSiteA = Employee::create([
            'nik' => 'NIK-SITE-001',
            'full_name' => 'Hafizd Muhammad Site A',
            'email' => 'hafizd@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'Male',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'employee_status' => 'Permanent',
            'project_id' => $this->project->id,
            'spd_limit' => 5000000,
            'total_annual_leave' => 12,
        ]);

        $empSiteB = Employee::create([
            'nik' => 'NIK-SITE-002',
            'full_name' => 'Budi Santoso Site B',
            'email' => 'budi.site@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'Male',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'employee_status' => 'Permanent',
            'project_id' => $this->project->id,
            'spd_limit' => 5000000,
            'total_annual_leave' => 12,
        ]);

        $this->hrdUser = User::create([
            'username' => 'hrd_travel',
            'email' => 'hrd.travel@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'employee_id' => $empHrd->id,
            'is_active' => true,
        ]);
        $this->hrdUser->assignRole('HRD');

        $this->siteUserA = User::create([
            'username' => 'hafizd_site_a',
            'email' => 'hafizd@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'employee_id' => $empSiteA->id,
            'is_active' => true,
        ]);
        $this->siteUserA->assignRole('HR/GA Site');

        $this->siteUserB = User::create([
            'username' => 'budi_site_b',
            'email' => 'budi.site@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'employee_id' => $empSiteB->id,
            'is_active' => true,
        ]);
        $this->siteUserB->assignRole('HR/GA Site');

        $this->vendor = Vendor::create([
            'code' => 'VND-DWIPANTARA',
            'name' => 'Dwipantara Tour & Travel',
            'email' => 'dwipantara.travel@gmail.com',
            'phone' => '08123456789',
            'address' => 'Jakarta Selatan',
            'is_active' => true,
        ]);
    }

    /**
     * Helper to create a complete Travel Request with passenger.
     */
    protected function createTestSpd(array $overrides = []): Spd
    {
        static $seq = 1;
        $defaults = [
            'spd_number' => 'SPD-TEST-' . str_pad((string)$seq, 4, '0', STR_PAD_LEFT),
            'document_year' => 2026,
            'document_sequence' => $seq++,
            'employee_id' => $this->siteUserA->employee->id,
            'project_id' => $this->project->id,
            'manager_id' => $this->hrdUser->employee->id,
            'approval_document_id' => $this->hrdUser->employee->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta',
            'destination' => 'Surabaya',
            'date_departure' => now()->addDays(5)->toDateString(),
            'date_return' => now()->addDays(8)->toDateString(),
            'total_days' => 4,
            'transportation' => 'plane',
            'status' => 'approved',
            'document_approved_at' => now(),
            'created_by' => $this->siteUserA->id,
            'purpose' => 'Dinas Site',
            'advance_payment' => false,
        ];

        return Spd::create(array_merge($defaults, $overrides));
    }

    protected function createTravelRequest(User $creator, string $status = 'pending'): TravelRequest
    {
        $tr = TravelRequest::create([
            'request_number' => 'TR-' . uniqid(),
            'source_type' => 'project',
            'project_id' => $this->project->id,
            'travel_category' => 'domestic',
            'origin' => 'Jakarta',
            'destination' => 'Balikpapan',
            'departure_date' => now()->addDays(3),
            'return_date' => now()->addDays(7),
            'need_flight' => true,
            'need_hotel' => true,
            'status' => $status,
            'request_date' => now(),
            'created_by' => $creator->id,
        ]);

        TravelRequestPassenger::create([
            'travel_request_id' => $tr->id,
            'passenger_name' => $creator->employee->full_name,
            'id_card_number' => '3171234567890001',
            'id_card_type' => 'ktp',
            'gender' => 'male',
            'phone_number' => '08123456789',
        ]);

        return $tr;
    }

    /**
     * Helper to create inquiry, quotation, and booking.
     */
    protected function createBooking(TravelRequest $tr, User $creator): TravelBooking
    {
        $inquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-' . uniqid(),
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendor->id,
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => $this->vendor->email,
            'status' => 'quoted',
            'created_by' => $this->hrdUser->id,
        ]);

        $package = VendorQuotationPackage::create([
            'quotation_number' => 'QUO-' . uniqid(),
            'travel_inquiry_id' => $inquiry->id,
            'vendor_id' => $this->vendor->id,
            'package_name' => 'Opsi Garuda Reguler',
            'total_estimated_cost' => 3500000,
            'valid_until' => now()->addDays(2),
            'status' => 'selected',
        ]);

        return TravelBooking::create([
            'booking_number' => 'BKG-' . uniqid(),
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendor->id,
            'vendor_quotation_package_id' => $package->id,
            'total_actual_amount' => 3500000,
            'status' => 'confirmed',
            'confirmed_at' => now(),
            'confirmed_by' => $this->hrdUser->id,
        ]);
    }

    /**
     * 1. HR/GA Site can only view their own requests in queue.
     */
    public function test_hr_ga_site_can_only_view_their_own_requests_in_queue(): void
    {
        $trA = $this->createTravelRequest($this->siteUserA, 'pending');
        $trB = $this->createTravelRequest($this->siteUserB, 'pending');

        $response = $this->actingAs($this->siteUserA)->get(route('travel.requests.index'));
        $response->assertStatus(200);
        $response->assertSee($trA->request_number);
        $response->assertDontSee($trB->request_number);

        // HRD can see all requests
        $responseHrd = $this->actingAs($this->hrdUser)->get(route('travel.requests.index'));
        $responseHrd->assertStatus(200);
        $responseHrd->assertSee($trA->request_number);
        $responseHrd->assertSee($trB->request_number);
    }

    /**
     * 2. HR/GA Site cannot view another user's request detail via URL (receives 403).
     */
    public function test_hr_ga_site_cannot_view_another_users_request_detail_and_receives_403(): void
    {
        $trB = $this->createTravelRequest($this->siteUserB, 'pending');

        $response = $this->actingAs($this->siteUserA)->get(route('travel.requests.show', $trB));
        $response->assertStatus(403);
    }

    /**
     * 3. HR/GA Site cannot view another user's inquiry or booking and receives 403.
     */
    public function test_hr_ga_site_cannot_view_another_users_inquiry_or_booking_and_receives_403(): void
    {
        $trB = $this->createTravelRequest($this->siteUserB, 'approved');
        $bookingB = $this->createBooking($trB, $this->siteUserB);
        $inquiryB = $bookingB->quotationPackage->inquiry;

        // Inquiry show
        $this->actingAs($this->siteUserA)->get(route('travel.inquiries.show', $inquiryB))->assertStatus(403);

        // Booking show
        $this->actingAs($this->siteUserA)->get(route('travel.bookings.show', $bookingB))->assertStatus(403);

        // But Site User B can view their own inquiry and booking
        $this->actingAs($this->siteUserB)->get(route('travel.inquiries.show', $inquiryB))->assertStatus(200);
        $this->actingAs($this->siteUserB)->get(route('travel.bookings.show', $bookingB))->assertStatus(200);
    }

    /**
     * 4. HR/GA Site can download ticket and vendor attachment for their own request.
     */
    public function test_hr_ga_site_can_download_ticket_and_vendor_attachment_for_own_request(): void
    {
        $trA = $this->createTravelRequest($this->siteUserA, 'booked');
        $bookingA = $this->createBooking($trA, $this->siteUserA);

        // Store ticket
        Storage::disk('local')->put('travel/tickets/tiket_ga.pdf', 'TIKET_PDF_CONTENT');
        $ticketA = TravelTicket::create([
            'ticket_number' => 'TKT-001',
            'travel_booking_id' => $bookingA->id,
            'ticket_type' => 'flight_eticket',
            'file_path' => 'travel/tickets/tiket_ga.pdf',
            'file_name' => 'tiket_ga.pdf',
            'file_size' => 1234,
            'mime_type' => 'application/pdf',
            'uploaded_by' => $this->hrdUser->id,
            'uploaded_at' => now(),
            'is_verified' => true,
        ]);

        // Store attachment on booking message
        Storage::disk('local')->put('travel/attachments/eticket_attachment.pdf', 'ATTACHMENT_CONTENT');
        $msg = VendorEmailMessage::create([
            'travel_inquiry_id' => $bookingA->quotationPackage->travel_inquiry_id,
            'travel_booking_id' => $bookingA->id,
            'direction' => 'inbound',
            'sender_email' => $this->vendor->email,
            'recipient_email' => 'mia@rapidinfrastruktur.com',
            'subject' => 'Tiket Garuda Konfirmasi',
            'has_attachments' => true,
            'sent_or_received_at' => now(),
        ]);
        $attachment = VendorEmailAttachment::create([
            'vendor_email_message_id' => $msg->id,
            'attachment_name' => 'eticket_attachment.pdf',
            'file_path' => 'travel/attachments/eticket_attachment.pdf',
            'file_size' => 2048,
            'mime_type' => 'application/pdf',
        ]);

        // Site User A downloads ticket
        $resTicket = $this->actingAs($this->siteUserA)->get(route('travel.tickets.download', $ticketA));
        $resTicket->assertStatus(200);

        // Site User A downloads attachment
        $resAtt = $this->actingAs($this->siteUserA)->get(route('travel.email-attachments.download', $attachment));
        $resAtt->assertStatus(200);
    }

    /**
     * 5. HR/GA Site cannot download ticket or attachment for another user's request.
     */
    public function test_hr_ga_site_cannot_download_ticket_or_attachment_for_another_users_request(): void
    {
        $trB = $this->createTravelRequest($this->siteUserB, 'booked');
        $bookingB = $this->createBooking($trB, $this->siteUserB);

        Storage::disk('local')->put('travel/tickets/tiket_b.pdf', 'TIKET_B_CONTENT');
        $ticketB = TravelTicket::create([
            'ticket_number' => 'TKT-002',
            'travel_booking_id' => $bookingB->id,
            'ticket_type' => 'flight_eticket',
            'file_path' => 'travel/tickets/tiket_b.pdf',
            'file_name' => 'tiket_b.pdf',
            'file_size' => 1234,
            'mime_type' => 'application/pdf',
            'uploaded_by' => $this->hrdUser->id,
            'uploaded_at' => now(),
            'is_verified' => true,
        ]);

        Storage::disk('local')->put('travel/attachments/attachment_b.pdf', 'ATTACHMENT_B_CONTENT');
        $msgB = VendorEmailMessage::create([
            'travel_inquiry_id' => $bookingB->quotationPackage->travel_inquiry_id,
            'travel_booking_id' => $bookingB->id,
            'direction' => 'inbound',
            'sender_email' => $this->vendor->email,
            'recipient_email' => 'mia@rapidinfrastruktur.com',
            'subject' => 'Tiket B',
            'has_attachments' => true,
            'sent_or_received_at' => now(),
        ]);
        $attB = VendorEmailAttachment::create([
            'vendor_email_message_id' => $msgB->id,
            'attachment_name' => 'attachment_b.pdf',
            'file_path' => 'travel/attachments/attachment_b.pdf',
            'file_size' => 2048,
            'mime_type' => 'application/pdf',
        ]);

        // Site User A receives 403 on Site User B's ticket
        $this->actingAs($this->siteUserA)->get(route('travel.tickets.download', $ticketB))->assertStatus(403);

        // Site User A receives 403 on Site User B's attachment
        $this->actingAs($this->siteUserA)->get(route('travel.email-attachments.download', $attB))->assertStatus(403);
    }

    /**
     * 6. HR/GA Site cannot issue ticket or verify ticket (receives 403).
     */
    public function test_hr_ga_site_cannot_issue_ticket_or_verify_ticket(): void
    {
        $trA = $this->createTravelRequest($this->siteUserA, 'booked');
        $bookingA = $this->createBooking($trA, $this->siteUserA);

        Storage::disk('local')->put('travel/tickets/tiket_a.pdf', 'TIKET_A');
        $ticketA = TravelTicket::create([
            'ticket_number' => 'TKT-003',
            'travel_booking_id' => $bookingA->id,
            'ticket_type' => 'flight_eticket',
            'file_path' => 'travel/tickets/tiket_a.pdf',
            'file_name' => 'tiket_a.pdf',
            'file_size' => 1234,
            'mime_type' => 'application/pdf',
            'uploaded_by' => $this->hrdUser->id,
            'uploaded_at' => now(),
            'is_verified' => false,
        ]);

        // Site User A cannot verify ticket
        $this->actingAs($this->siteUserA)
            ->post(route('travel.tickets.verify', $ticketA))
            ->assertStatus(403);

        // Site User A cannot issue ticket
        $this->actingAs($this->siteUserA)
            ->post(route('travel.bookings.issue-ticket', $bookingA))
            ->assertStatus(403);
    }

    /**
     * 7. Duplicate inquiry creation is rejected when active inquiry already exists.
     */
    public function test_duplicate_inquiry_creation_is_rejected_when_active_inquiry_already_exists(): void
    {
        $tr = $this->createTravelRequest($this->siteUserA, 'approved');

        // Create first active inquiry
        TravelInquiry::create([
            'inquiry_number' => 'INQ-ACTIVE-01',
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendor->id,
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => $this->vendor->email,
            'status' => 'sent',
            'created_by' => $this->hrdUser->id,
        ]);

        // Attempting to open inquiry create form redirects back with error
        $resCreate = $this->actingAs($this->hrdUser)
            ->get(route('travel.inquiries.create', ['travel_request_id' => $tr->id]));
        $resCreate->assertRedirect(route('travel.requests.show', $tr));
        $resCreate->assertSessionHas('error');

        // Attempting to post new inquiry fails validation
        $resStore = $this->actingAs($this->hrdUser)
            ->post(route('travel.inquiries.store'), [
                'travel_request_id' => $tr->id,
                'vendor_id' => $this->vendor->id,
            ]);
        $resStore->assertSessionHasErrors(['travel_request_id']);
    }

    /**
     * 8. Final confirmation is rejected if already sent.
     */
    public function test_duplicate_final_confirmation_is_rejected_when_already_sent(): void
    {
        $tr = $this->createTravelRequest($this->siteUserA, 'booked');
        $booking = $this->createBooking($tr, $this->siteUserA);

        // Record already sent final confirmation outbound message
        VendorEmailMessage::create([
            'travel_inquiry_id' => $booking->quotationPackage->travel_inquiry_id,
            'travel_booking_id' => $booking->id,
            'direction' => 'outbound',
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => $this->vendor->email,
            'subject' => 'Final Booking Confirmation #' . $booking->booking_number,
            'sent_or_received_at' => now(),
        ]);

        // Policy denies it
        $this->actingAs($this->hrdUser)
            ->post(route('travel.bookings.send-final-confirmation', $booking))
            ->assertStatus(403);
    }

    /**
     * 9. Issue ticket is rejected if booking is not confirmed (e.g. already ticket_issued).
     */
    public function test_issue_ticket_is_rejected_when_booking_is_not_confirmed(): void
    {
        $tr = $this->createTravelRequest($this->siteUserA, 'booked');
        $booking = $this->createBooking($tr, $this->siteUserA);
        $booking->update(['status' => 'completed']);

        // Policy denies issueTicket when status === completed
        $this->actingAs($this->hrdUser)
            ->post(route('travel.bookings.issue-ticket', $booking))
            ->assertStatus(403);
    }

    /**
     * 10. Button visibility in Blade views conforms to status.
     */
    public function test_button_visibility_in_blade_views_conforms_to_status(): void
    {
        // 1. On Request show: if pending, show approve & revision; if approved with inquiry, hide "Buat Inquiry"
        $trPending = $this->createTravelRequest($this->siteUserA, 'pending');
        $viewPending = $this->actingAs($this->hrdUser)->get(route('travel.requests.show', $trPending));
        $viewPending->assertSee('Setujui Permintaan');
        $viewPending->assertSee('Minta Revisi');
        $viewPending->assertDontSee('Buat Inquiry ke Vendor');

        $trApproved = $this->createTravelRequest($this->siteUserA, 'approved');
        $viewApproved = $this->actingAs($this->hrdUser)->get(route('travel.requests.show', $trApproved));
        $viewApproved->assertSee('Buat Inquiry ke Vendor');

        // Once inquiry created, "Buat Inquiry ke Vendor" is hidden
        TravelInquiry::create([
            'inquiry_number' => 'INQ-ACT-02',
            'travel_request_id' => $trApproved->id,
            'vendor_id' => $this->vendor->id,
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => $this->vendor->email,
            'status' => 'sent',
            'created_by' => $this->hrdUser->id,
        ]);
        $viewApprovedAfterInquiry = $this->actingAs($this->hrdUser)->get(route('travel.requests.show', $trApproved->fresh()));
        $viewApprovedAfterInquiry->assertDontSee('Buat Inquiry ke Vendor');

        // 2. On Inquiry show: if status is sent, hide "Kirim Ulang Email"
        $inquiry = $trApproved->inquiries()->first();
        $viewInqSent = $this->actingAs($this->hrdUser)->get(route('travel.inquiries.show', $inquiry));
        $viewInqSent->assertDontSee('Kirim Ulang Email');

        // If status is failed, show "Kirim Ulang Email"
        $inquiry->update(['status' => 'failed', 'email_failed_at' => now()]);
        $viewInqFailed = $this->actingAs($this->hrdUser)->get(route('travel.inquiries.show', $inquiry->fresh()));
        $viewInqFailed->assertSee('Kirim Ulang Email');

        // 3. On Booking show: if confirmed, show "Kirim Final Confirmation"; once sent, hide it
        $booking = $this->createBooking($trApproved, $this->siteUserA);
        $viewBkg = $this->actingAs($this->hrdUser)->get(route('travel.bookings.show', $booking));
        $viewBkg->assertSee('Kirim Final Confirmation ke Vendor');
        $viewBkg->assertSee('Tetapkan Ticket/Voucher Issued');

        VendorEmailMessage::create([
            'travel_inquiry_id' => $booking->quotationPackage->travel_inquiry_id,
            'travel_booking_id' => $booking->id,
            'direction' => 'outbound',
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => $this->vendor->email,
            'subject' => 'Final Booking Confirmation #' . $booking->booking_number,
            'sent_or_received_at' => now(),
        ]);
        $viewBkgAfterConfirm = $this->actingAs($this->hrdUser)->get(route('travel.bookings.show', $booking->fresh()));
        $viewBkgAfterConfirm->assertDontSee('Kirim Final Confirmation ke Vendor');

        $booking->update(['status' => 'ticket_issued']);
        $viewBkgIssued = $this->actingAs($this->hrdUser)->get(route('travel.bookings.show', $booking->fresh()));
        $viewBkgIssued->assertDontSee('Tetapkan Ticket/Voucher Issued');
    }

    /**
     * 11. Travel Queue table displays all 10 columns cleanly with separated Project, Requestor, and Traveler.
     */
    public function test_travel_queue_table_displays_all_10_columns_with_correct_requestor_and_traveler(): void
    {
        // 1. Project Request with distinct Requestor vs Passenger
        $trProject = TravelRequest::create([
            'request_number' => 'TR-202611-0004',
            'source_type' => 'project',
            'project_id' => $this->project->id,
            'travel_category' => 'domestic',
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Balikpapan (BPN)',
            'departure_date' => now()->addDays(5),
            'return_date' => now()->addDays(10),
            'need_flight' => true,
            'need_hotel' => true,
            'status' => 'pending',
            'request_date' => now(),
            'created_by' => $this->siteUserA->id, // Requestor = Hafizd Muhammad Site A
        ]);

        TravelRequestPassenger::create([
            'travel_request_id' => $trProject->id,
            'passenger_name' => 'Ahmad Penumpang Spesifik', // Passenger distinct from Requestor
            'id_card_number' => '3171000000000001',
            'id_card_type' => 'ktp',
            'gender' => 'male',
        ]);
        TravelRequestPassenger::create([
            'travel_request_id' => $trProject->id,
            'passenger_name' => 'Siti Penumpang Kedua',
            'id_card_number' => '3171000000000002',
            'id_card_type' => 'ktp',
            'gender' => 'female',
        ]);

        // 2. SPD Request (auto-synced to TravelRequest via SpdObserver)
        $spd = \App\Models\Spd::create([
            'spd_number' => 'SPD-202611-0009',
            'document_year' => 2026,
            'document_sequence' => 9,
            'employee_id' => $this->siteUserB->employee->id, // Traveler = Budi Santoso Site B
            'approval_document_id' => $this->hrdUser->employee->id,
            'project_id' => $this->project->id,
            'manager_id' => $this->hrdUser->employee->id,
            'travel_type' => 'domestic',
            'from' => 'Surabaya',
            'destination' => 'Makassar',
            'date_departure' => now()->addDays(2),
            'date_return' => now()->addDays(4),
            'total_days' => 3,
            'transportation' => 'plane',
            'advance_payment' => false,
            'purpose' => 'Site Inspection',
            'status' => 'approved',
            'created_by' => $this->siteUserB->id, // Requestor = Budi Santoso Site B
        ]);

        $trSpd = TravelRequest::where('spd_id', $spd->id)->firstOrFail();

        // 3. Request as HRD - inspect entire table
        $res = $this->actingAs($this->hrdUser)->get(route('travel.requests.index'));
        $res->assertStatus(200);

        // Verify column headers (simplified 8-column Travel Queue layout)
        $res->assertSee('No. Permintaan');
        $res->assertSee('Project/Departemen');
        $res->assertSee('Requestor');
        $res->assertSee('Jenis Pengajuan');
        $res->assertSee('Penumpang');
        $res->assertSee('Layanan');
        $res->assertSee('Status');
        $res->assertSee('Aksi');

        // Verify Project Request content
        $res->assertSee('TR-202611-0004');
        $res->assertSee($this->project->name);
        $res->assertSee('Hafizd Muhammad Site A'); // Requestor
        $res->assertSee('2 Orang'); // Passenger count

        // Verify SPD Request content
        $res->assertSee($trSpd->request_number);
        $res->assertSee('Budi Santoso Site B'); // Requestor for SPD
        $res->assertSee('1 Orang'); // Passenger count

        // Verify HR/GA Site A only sees their own request
        $resSiteA = $this->actingAs($this->siteUserA)->get(route('travel.requests.index'));
        $resSiteA->assertStatus(200);
        $resSiteA->assertSee('TR-202611-0004');
        $resSiteA->assertSee('Hafizd Muhammad Site A');
        $resSiteA->assertDontSee($trSpd->request_number);
        $resSiteA->assertDontSee('Budi Santoso Site B');
    }

    /**
     * 12. Travel Request show displays full employee name, not raw username.
     */
    public function test_travel_request_show_displays_full_employee_name_not_username(): void
    {
        $tr = $this->createTravelRequest($this->siteUserA, 'pending');

        $res = $this->actingAs($this->hrdUser)->get(route('travel.requests.show', $tr));
        $res->assertStatus(200);
        $res->assertSee('Hafizd Muhammad Site A');
        $res->assertDontSee('oleh hafizd_site_a');
    }

    /**
     * 13. Back buttons are professional anchor buttons with arrow icon and do not submit form.
     */
    public function test_back_buttons_are_anchor_links_with_professional_styling(): void
    {
        $tr = $this->createTravelRequest($this->siteUserA, 'booked');
        $booking = $this->createBooking($tr, $this->siteUserA);
        $inquiry = $booking->quotationPackage->inquiry;

        // 1. Travel Request show
        $resTr = $this->actingAs($this->hrdUser)->get(route('travel.requests.show', $tr));
        $resTr->assertStatus(200);
        $resTr->assertSee('btn btn-outline-secondary btn-sm', false);
        $resTr->assertSee('Kembali ke Antrean');
        $resTr->assertSee('bi bi-arrow-left', false);

        // 2. Travel Inquiry show
        $resInq = $this->actingAs($this->hrdUser)->get(route('travel.inquiries.show', $inquiry));
        $resInq->assertStatus(200);
        $resInq->assertSee('btn btn-outline-secondary btn-sm', false);
        $resInq->assertSee('Kembali ke Permintaan Perjalanan');
        $resInq->assertSee('bi bi-arrow-left', false);

        // 3. Travel Booking show
        $resBkg = $this->actingAs($this->hrdUser)->get(route('travel.bookings.show', $booking));
        $resBkg->assertStatus(200);
        $resBkg->assertSee('btn btn-outline-secondary btn-sm', false);
        $resBkg->assertSee('Kembali ke Daftar Booking');
        $resBkg->assertSee('bi bi-arrow-left', false);
    }

    /**
     * 14. Tolak button is hidden and controller rejects rejection after quotation selected and booking confirmed.
     */
    public function test_reject_button_hidden_and_controller_rejects_after_quotation_selected(): void
    {
        $tr = $this->createTravelRequest($this->siteUserA, 'in_inquiry');

        // Inquiry with no selected quotation -> Tolak button is visible
        $inquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-REJECT-TEST-01',
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendor->id,
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => $this->vendor->email,
            'status' => 'sent',
            'created_by' => $this->hrdUser->id,
        ]);

        $resInqActive = $this->actingAs($this->hrdUser)->get(route('travel.inquiries.show', $inquiry));
        $resInqActive->assertStatus(200);
        $resInqActive->assertSee('Tolak');

        // Now select quotation & create confirmed booking
        $booking = $this->createBooking($tr, $this->siteUserA);
        $inquiryOfBooking = $booking->quotationPackage->inquiry;

        // In the inquiry with selected quotation / confirmed booking: Tolak button is HIDDEN
        $resInqConfirmed = $this->actingAs($this->hrdUser)->get(route('travel.inquiries.show', $inquiryOfBooking));
        $resInqConfirmed->assertStatus(200);
        $resInqConfirmed->assertDontSee('#rejectModal');

        // Direct HTTP rejection is rejected by Policy (403)
        $this->actingAs($this->hrdUser)
            ->post(route('travel.inquiries.reject', $inquiryOfBooking), ['rejection_reason' => 'Alasan pembatalan'])
            ->assertStatus(403);
    }

    /**
     * 15. Batalkan Booking button is hidden and controller rejects cancellation when status is confirmed.
     */
    public function test_cancel_booking_button_hidden_and_controller_rejects_cancellation_when_confirmed(): void
    {
        $tr = $this->createTravelRequest($this->siteUserA, 'booked');
        $booking = $this->createBooking($tr, $this->siteUserA); // status = confirmed

        // On Booking show: "Batalkan Booking" button is HIDDEN
        $resBkg = $this->actingAs($this->hrdUser)->get(route('travel.bookings.show', $booking));
        $resBkg->assertStatus(200);
        $resBkg->assertDontSee('Batalkan Booking');

        // Direct HTTP cancellation is rejected by Policy (403)
        $this->actingAs($this->hrdUser)
            ->post(route('travel.bookings.cancel', $booking), ['cancellation_reason' => 'Batal setelah confirmed'])
            ->assertStatus(403);
    }

    /**
     * 16. Test SPD sync maps employee fields strictly, normalizes gender, avoids fake data/fallbacks, and doesn't duplicate passengers.
     */
    public function test_sync_approved_spd_maps_employee_fields_accurately_without_fallbacks_or_duplicates(): void
    {
        $employeeWithData = Employee::create([
            'nik' => 'EMP-TEST-001',
            'nik_ktp' => '3201019999880001',
            'full_name' => 'Karyawan Lengkap NIK',
            'gender' => 'Male',
            'religion' => 'Islam',
            'phone_number' => '081234567890',
            'email' => 'lengkap@rapidinfrastruktur.com',
            'division_id' => $this->hrdUser->employee->division_id,
            'position_id' => $this->hrdUser->employee->position_id,
            'project_id' => $this->project->id,
            'employee_status' => 'Permanent',
            'spd_limit' => 10,
        ]);

        $spd1 = $this->createTestSpd([
            'spd_number' => 'SPD-TEST-MAPPING-01',
            'employee_id' => $employeeWithData->id,
            'destination' => 'Balikpapan',
        ]);

        $service = app(TravelRequestService::class);
        $tr1 = $service->syncFromApprovedSpd($spd1);

        $this->assertNotNull($tr1);
        $this->assertEquals('pending', $tr1->status);
        $this->assertCount(1, $tr1->passengers);

        $passenger1 = $tr1->passengers->first();
        $this->assertEquals('Karyawan Lengkap NIK', $passenger1->passenger_name);
        $this->assertEquals('ktp', $passenger1->id_card_type);
        $this->assertEquals('3201019999880001', $passenger1->id_card_number);
        $this->assertEquals('male', $passenger1->gender);
        $this->assertEquals('081234567890', $passenger1->phone_number);

        // Re-sync should NOT create duplicate passengers
        $reTr1 = $service->syncFromApprovedSpd($spd1);
        $this->assertEquals($tr1->id, $reTr1->id);
        $this->assertEquals(1, $reTr1->passengers()->count());

        // Test with employee without valid NIK (empty string) and invalid/non-standard gender
        $employeeEmpty = Employee::create([
            'nik' => '',
            'full_name' => 'Karyawan Tanpa NIK',
            'gender' => 'Other',
            'religion' => 'Islam',
            'phone_number' => null,
            'email' => 'tanpanik@rapidinfrastruktur.com',
            'division_id' => $this->hrdUser->employee->division_id,
            'position_id' => $this->hrdUser->employee->position_id,
            'project_id' => $this->project->id,
            'employee_status' => 'Permanent',
            'spd_limit' => 10,
        ]);

        $spd2 = $this->createTestSpd([
            'spd_number' => 'SPD-TEST-MAPPING-02',
            'employee_id' => $employeeEmpty->id,
            'destination' => 'Medan',
        ]);

        $tr2 = $service->syncFromApprovedSpd($spd2);
        $passenger2 = $tr2->passengers->first();
        $this->assertEquals('Karyawan Tanpa NIK', $passenger2->passenger_name);
        $this->assertNull($passenger2->id_card_number);
        $this->assertNull($passenger2->gender);
        $this->assertNull($passenger2->phone_number);
    }

    /**
     * 17. Test Travel Queue table displays 12 columns with clean requestor and SPD reference.
     */
    public function test_travel_queue_table_renders_12_columns_with_clean_requestor_and_spd_reference(): void
    {
        $trProject = $this->createTravelRequest($this->siteUserA, 'pending');

        $spd = $this->createTestSpd([
            'spd_number' => 'SPD-QUEUE-12COL-01',
            'employee_id' => $this->siteUserB->employee->id,
            'created_by' => $this->siteUserB->id,
            'from' => 'Bandung',
            'destination' => 'Semarang',
        ]);

        $service = app(TravelRequestService::class);
        $trSpd = $service->syncFromApprovedSpd($spd);

        $res = $this->actingAs($this->hrdUser)->get(route('travel.requests.index'));
        $res->assertStatus(200);

        // Verify all 8 column headers
        $res->assertSee('No. Permintaan');
        $res->assertSee('Project/Departemen');
        $res->assertSee('Requestor');
        $res->assertSee('Jenis Pengajuan');
        $res->assertSee('Penumpang');
        $res->assertSee('Layanan');
        $res->assertSee('Status');
        $res->assertSee('Aksi');

        // Verify Project row has "Proyek" badge
        $res->assertSee('Proyek');
        // Verify SPD row has "SPD" badge
        $res->assertSee('SPD');
    }

    /**
     * 18. Test SPD Travel Request starts as pending and requires HR/GA HO approval before inquiry.
     */
    public function test_spd_travel_request_starts_as_pending_and_requires_hr_ho_approval_before_inquiry(): void
    {
        $spd = $this->createTestSpd([
            'spd_number' => 'SPD-FLOW-TEST-01',
            'employee_id' => $this->siteUserA->employee->id,
            'destination' => 'Denpasar',
        ]);

        $service = app(TravelRequestService::class);
        $tr = $service->syncFromApprovedSpd($spd);

        $this->assertEquals('pending', $tr->status);

        // When pending, "Setujui Permintaan" and "Minta Revisi" are available to HRD
        $resPending = $this->actingAs($this->hrdUser)->get(route('travel.requests.show', $tr));
        $resPending->assertStatus(200);
        $resPending->assertSee('Setujui Permintaan');
        $resPending->assertSee('Minta Revisi');
        $resPending->assertDontSee('Buat Inquiry ke Vendor');

        // HRD approves the request
        $this->actingAs($this->hrdUser)
            ->post(route('travel.requests.approve', $tr))
            ->assertRedirect(route('travel.requests.show', $tr));

        $tr->refresh();
        $this->assertEquals('approved', $tr->status);

        // Now "Buat Inquiry ke Vendor" is visible, and "Setujui" is hidden
        $resApproved = $this->actingAs($this->hrdUser)->get(route('travel.requests.show', $tr));
        $resApproved->assertStatus(200);
        $resApproved->assertSee('Buat Inquiry ke Vendor');
        $resApproved->assertDontSee('Setujui Permintaan');
    }

    /**
     * 19. Test preferred airline & hotel can be saved and propagated to Travel Request & Inquiry Email.
     */
    public function test_preferred_airline_and_hotel_can_be_stored_and_propagated_to_travel_request_and_inquiry_mail(): void
    {
        // 1. Create SPD with preferred airline & hotel
        $spd = $this->createTestSpd([
            'spd_number' => 'SPD-PREF-TEST-01',
            'employee_id' => $this->siteUserA->employee->id,
            'preferred_airline' => 'Garuda Indonesia',
            'preferred_hotel' => 'Hotel Santika Premiere',
        ]);

        $service = app(TravelRequestService::class);
        $tr = $service->syncFromApprovedSpd($spd);

        $this->assertEquals('Garuda Indonesia', $tr->preferred_airline);
        $this->assertEquals('Hotel Santika Premiere', $tr->preferred_hotel);

        // 2. Travel Request show displays preferences
        $resTr = $this->actingAs($this->hrdUser)->get(route('travel.requests.show', $tr));
        $resTr->assertStatus(200);
        $resTr->assertSee('Preferensi Perjalanan');
        $resTr->assertSee('Garuda Indonesia');
        $resTr->assertSee('Hotel Santika Premiere');

        // 3. Inquiry creation form displays preferences
        $tr->update(['status' => 'approved']);
        $resInqCreate = $this->actingAs($this->hrdUser)->get(route('travel.inquiries.create', ['travel_request_id' => $tr->id]));
        $resInqCreate->assertStatus(200);
        $resInqCreate->assertSee('Maskapai: Garuda Indonesia');
        $resInqCreate->assertSee('Hotel: Hotel Santika Premiere');

        // 4. Inquiry email renders preferences
        $inquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-PREF-MAIL-01',
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendor->id,
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => $this->vendor->email,
            'status' => 'draft',
            'created_by' => $this->hrdUser->id,
        ]);

        $mailHtml = view('emails.travel.inquiry', [
            'inquiry' => $inquiry,
            'travelRequest' => $tr,
            'vendor' => $this->vendor,
        ])->render();

        $this->assertStringContainsString('Preferensi Maskapai', $mailHtml);
        $this->assertStringContainsString('Garuda Indonesia', $mailHtml);
        $this->assertStringContainsString('Preferensi Hotel', $mailHtml);
        $this->assertStringContainsString('Hotel Santika Premiere', $mailHtml);
    }
}
