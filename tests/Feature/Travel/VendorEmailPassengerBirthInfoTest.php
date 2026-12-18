<?php

namespace Tests\Feature\Travel;

use App\Jobs\Travel\SendTravelInquiryEmailJob;
use App\Mail\Travel\TravelInquiryMail;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Project;
use App\Models\Spd;
use App\Models\Travel\TravelBooking;
use App\Models\Travel\TravelBookingService;
use App\Models\Travel\TravelInquiry;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\TravelRequestPassenger;
use App\Models\Travel\Vendor;
use App\Models\Travel\VendorCategoryContact;
use App\Models\Travel\VendorQuotationPackage;
use App\Models\Travel\VendorQuotationService;
use App\Models\User;
use App\Services\Travel\MicrosoftGraphMailService;
use App\Services\Travel\TravelRequestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class VendorEmailPassengerBirthInfoTest extends TestCase
{
    use RefreshDatabase;

    protected User $gaHoUser;
    protected User $requestorUser;
    protected Employee $requestorEmployee;
    protected Project $project;
    protected Vendor $vendor;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Http::preventStrayRequests();

        config([
            'services.microsoft.tenant_id' => 'test-tenant-id',
            'services.microsoft.client_id' => 'test-client-id',
            'services.microsoft.client_secret' => 'test-client-secret',
            'travel.ho_mailbox' => 'mia@rapidinfrastruktur.com',
            'travel.ho_sender_name' => 'HR/GA Head Office - PT Rapid Infrastruktur Indonesia',
        ]);

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $division = Division::create(['name' => 'Operations', 'code' => 'OPS', 'is_active' => true]);
        $position = Position::create(['name' => 'Site Admin', 'code' => 'OPS-01', 'division_id' => $division->id, 'is_active' => true]);

        $this->gaHoUser = User::create([
            'username' => 'mia.ho',
            'email' => 'mia@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->gaHoUser->assignRole('GA HO');

        $this->project = Project::create([
            'name' => 'Proyek Jembatan Kalimantan',
            'location' => 'Balikpapan',
            'cost_center' => 'CC-KAL-67',
        ]);

        $this->requestorEmployee = Employee::create([
            'nik' => 'EMP-6701',
            'nik_ktp' => '3171011505900001',
            'full_name' => 'Budi Santoso',
            'email' => 'requestor@rapidinfrastruktur.com',
            'phone_number' => '081299998888',
            'gender' => 'Male',
            'religion' => 'Islam',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'project_id' => $this->project->id,
            'employee_status' => 'Permanent',
            'spd_limit' => 5000000,
            'total_annual_leave' => 12,
        ]);

        $this->requestorUser = User::create([
            'employee_id' => $this->requestorEmployee->id,
            'username' => 'site.requestor',
            'email' => 'requestor@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->requestorUser->assignRole('HR/GA Site');

        $this->vendor = Vendor::create([
            'code' => 'VND-67',
            'name' => 'PT Nusantara Travelindo',
            'email' => 'ops@nusantaratravel.co.id',
            'contact_person' => 'Rina Desk',
            'is_active' => true,
        ]);

        foreach (['flight', 'hotel', 'ground_transport', 'other'] as $cat) {
            VendorCategoryContact::create([
                'vendor_id' => $this->vendor->id,
                'service_category' => $cat,
                'pic_name' => strtoupper($cat) . ' PIC',
                'email_to' => "{$cat}@nusantaratravel.co.id",
                'is_active' => true,
            ]);
        }
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_subject_uses_inquiry_created_at_indonesian_date_per_category_and_keeps_inq_number(): void
    {
        // Tanggal pengajuan inquiry: 04 Desember 2026 WIB (sedangkan tanggal berangkat 20 Desember 2026)
        Carbon::setTestNow(Carbon::create(2026, 12, 4, 14, 30, 0, 'Asia/Jakarta'));

        $tr = TravelRequest::create([
            'request_number' => 'TR-67-001',
            'source_type' => 'project',
            'project_id' => $this->project->id,
            'travel_category' => 'domestic',
            'status' => 'approved',
            'request_date' => '2026-12-01',
            'departure_date' => '2026-12-20',
            'return_date' => '2026-12-25',
            'origin' => 'Jakarta',
            'destination' => 'Balikpapan',
            'need_flight' => true,
            'created_by' => $this->requestorUser->id,
        ]);

        $expectedSubjects = [
            'INQ-202612-0004-FLT' => 'Pemesanan Tiket Pesawat Periode 04 Desember 2026 - PT. Rapid Infrastruktur Indonesia [INQ-202612-0004-FLT]',
            'INQ-202612-0004-HTL' => 'Pemesanan Akomodasi Hotel Periode 04 Desember 2026 - PT. Rapid Infrastruktur Indonesia [INQ-202612-0004-HTL]',
            'INQ-202612-0004-TRN' => 'Pemesanan Transportasi Darat & Laut Periode 04 Desember 2026 - PT. Rapid Infrastruktur Indonesia [INQ-202612-0004-TRN]',
            'INQ-202612-0004-OTH' => 'Pemesanan Layanan Perjalanan Periode 04 Desember 2026 - PT. Rapid Infrastruktur Indonesia [INQ-202612-0004-OTH]',
            'INQ-202612-0004' => 'Pemesanan Perjalanan Dinas Periode 04 Desember 2026 - PT. Rapid Infrastruktur Indonesia [INQ-202612-0004]',
        ];

        foreach ($expectedSubjects as $inqNumber => $expectedSubject) {
            $inq = TravelInquiry::create([
                'inquiry_number' => $inqNumber,
                'travel_request_id' => $tr->id,
                'vendor_id' => $this->vendor->id,
                'recipient_email' => 'flight@nusantaratravel.co.id',
                'status' => 'queued',
                'created_by' => $this->gaHoUser->id,
            ]);

            $this->assertSame($expectedSubject, $inq->buildVendorEmailSubject());
            $this->assertStringNotContainsString('20 Desember 2026', $inq->buildVendorEmailSubject());

            $mailable = new TravelInquiryMail($inq, 'mia@rapidinfrastruktur.com');
            $this->assertSame($expectedSubject, $mailable->envelope()->subject);
        }
    }

    public function test_project_and_spd_requestor_notes_exclude_hr_approval_logs_and_hide_section_when_empty(): void
    {
        // 1. Project Request dengan catatan Requestor + log revisi & persetujuan HR/GA HO
        $projectTr = TravelRequest::create([
            'request_number' => 'TR-67-NOTES-1',
            'source_type' => 'project',
            'project_id' => $this->project->id,
            'travel_category' => 'domestic',
            'status' => 'approved',
            'request_date' => '2026-12-04',
            'need_flight' => true,
            'notes' => "Mohon kursi dekat jendela untuk penumpang senior.\n[Catatan Revisi dari HR/GA HO (Mia) pada 04/12/2026 09:00]: Cek NIK\n[Disetujui oleh HR/GA HO: Mia pada 04/12/2026 10:15]",
            'created_by' => $this->requestorUser->id,
        ]);

        $inq1 = TravelInquiry::create([
            'inquiry_number' => 'INQ-202612-0011-FLT',
            'travel_request_id' => $projectTr->id,
            'vendor_id' => $this->vendor->id,
            'status' => 'draft',
            'created_by' => $this->gaHoUser->id,
        ]);

        $html1 = view('emails.travel.inquiry', [
            'inquiry' => $inq1,
            'travelRequest' => $projectTr,
            'vendor' => $this->vendor,
        ])->render();

        $this->assertStringContainsString('Catatan Tambahan', $html1);
        $this->assertStringContainsString('Mohon kursi dekat jendela untuk penumpang senior.', $html1);
        $this->assertStringNotContainsString('Disetujui oleh HR/GA HO', $html1);
        $this->assertStringNotContainsString('Catatan Revisi dari HR/GA HO', $html1);

        // 2. Project Request tanpa catatan Requestor (hanya ada log persetujuan HR/GA HO) -> bagian Catatan Tambahan disembunyikan!
        $projectTrEmpty = TravelRequest::create([
            'request_number' => 'TR-67-NOTES-2',
            'source_type' => 'project',
            'project_id' => $this->project->id,
            'travel_category' => 'domestic',
            'status' => 'approved',
            'request_date' => '2026-12-04',
            'need_flight' => true,
            'notes' => "[Disetujui oleh HR/GA HO: Mia pada 04/12/2026 10:15]",
            'created_by' => $this->requestorUser->id,
        ]);

        $inq2 = TravelInquiry::create([
            'inquiry_number' => 'INQ-202612-0012-FLT',
            'travel_request_id' => $projectTrEmpty->id,
            'vendor_id' => $this->vendor->id,
            'status' => 'draft',
            'created_by' => $this->gaHoUser->id,
        ]);

        $html2 = view('emails.travel.inquiry', [
            'inquiry' => $inq2,
            'travelRequest' => $projectTrEmpty,
            'vendor' => $this->vendor,
        ])->render();

        $this->assertStringNotContainsString('Catatan Tambahan', $html2);
        $this->assertStringNotContainsString('Disetujui oleh HR/GA HO', $html2);

        // 3. SPD Request: mengambil dari spds.note, mengabaikan Auto-synced Purpose & log HR/GA HO
        $spd = Spd::create([
            'spd_number' => 'RII/HC-SPD/12/2026/671',
            'document_year' => 2026,
            'document_sequence' => 671,
            'employee_id' => $this->requestorEmployee->id,
            'manager_id' => $this->requestorEmployee->id,
            'approval_document_id' => $this->requestorEmployee->id,
            'project_id' => $this->project->id,
            'travel_type' => 'domestic',
            'from' => 'Jakarta',
            'destination' => 'Balikpapan',
            'date_departure' => '2026-12-18',
            'date_return' => '2026-12-22',
            'total_days' => 5,
            'transportation' => 'plane',
            'ticket_booking_plan' => 'pp',
            'purpose' => 'Audit Internal Proyek Rahasia',
            'note' => 'Bagasi tercatat 20kg karena membawa alat ukur.',
            'status' => 'approved',
            'created_by' => $this->requestorUser->id,
        ]);

        $spdTr = app(TravelRequestService::class)->syncFromApprovedSpd($spd);
        $spdTr->update([
            'status' => 'approved',
            'notes' => $spdTr->notes . "\n[Disetujui oleh HR/GA HO: Mia pada 04/12/2026 11:00]",
        ]);

        $inq3 = TravelInquiry::create([
            'inquiry_number' => 'INQ-202612-0013-FLT',
            'travel_request_id' => $spdTr->id,
            'vendor_id' => $this->vendor->id,
            'status' => 'draft',
            'created_by' => $this->gaHoUser->id,
        ]);

        $html3 = view('emails.travel.inquiry', [
            'inquiry' => $inq3,
            'travelRequest' => $spdTr->fresh(),
            'vendor' => $this->vendor,
        ])->render();

        $this->assertStringContainsString('Catatan Tambahan', $html3);
        $this->assertStringContainsString('Bagasi tercatat 20kg karena membawa alat ukur.', $html3);
        $this->assertStringNotContainsString('Audit Internal Proyek Rahasia', $html3);
        $this->assertStringNotContainsString('Disetujui oleh HR/GA HO', $html3);

        // Pastikan histori di database travel_requests.notes tetap utuh tidak terhapus
        $this->assertStringContainsString('[Disetujui oleh HR/GA HO', $projectTr->fresh()->notes);
        $this->assertStringContainsString('[Disetujui oleh HR/GA HO', $spdTr->fresh()->notes);
    }

    public function test_all_passenger_table_variations_display_birth_info_null_fallback_and_remove_internal_fields(): void
    {
        $tr = TravelRequest::create([
            'request_number' => 'TR-67-ALL-CAT',
            'source_type' => 'project',
            'project_id' => $this->project->id,
            'travel_category' => 'international',
            'status' => 'approved',
            'request_date' => '2026-12-04',
            'need_flight' => true,
            'need_hotel' => true,
            'need_local_transport' => true,
            'created_by' => $this->requestorUser->id,
        ]);

        // Flight passenger 1: lengkap dengan Place & Date of Birth
        $tr->passengers()->create([
            'project_id' => $this->project->id,
            'passenger_name' => 'Andi Pratama',
            'id_card_type' => 'ktp',
            'id_card_number' => '3171000011112222',
            'gender' => 'male',
            'place_of_birth' => 'Bandung',
            'date_of_birth' => '1991-05-14',
            'phone_number' => '081122334455',
            'origin' => 'Jakarta',
            'destination' => 'Balikpapan',
            'departure_date' => '2026-12-20',
            'return_date' => '2026-12-24',
            'ticket_booking_plan' => 'pp',
        ]);

        // Flight passenger 2: NULL Place & Date of Birth -> fallback '-'
        $tr->passengers()->create([
            'project_id' => $this->project->id,
            'passenger_name' => 'Siti Rahma',
            'id_card_type' => 'ktp',
            'id_card_number' => '3171000033334444',
            'gender' => 'female',
            'place_of_birth' => null,
            'date_of_birth' => null,
            'phone_number' => '081166778899',
            'origin' => 'Jakarta',
            'destination' => 'Balikpapan',
            'departure_date' => '2026-12-20',
            'return_date' => null,
            'ticket_booking_plan' => 'one_way',
        ]);

        // Hotel guest
        $tr->passengers()->create([
            'project_id' => $this->project->id,
            'passenger_name' => 'Andi Pratama',
            'id_card_type' => 'ktp',
            'id_card_number' => '3171000011112222',
            'gender' => 'male',
            'place_of_birth' => 'Surabaya',
            'date_of_birth' => '1988-08-20',
            'phone_number' => '081122334455',
            'destination' => 'Balikpapan',
            'departure_date' => '2026-12-20',
            'return_date' => '2026-12-24',
            'return_time_window' => '1',
            'ticket_booking_plan' => 'hotel',
        ]);

        // Ground transport participant
        $tr->passengers()->create([
            'project_id' => $this->project->id,
            'passenger_name' => 'Dedi Kurniawan',
            'id_card_type' => 'ktp',
            'id_card_number' => '3171000055556666',
            'gender' => 'male',
            'place_of_birth' => 'Medan',
            'date_of_birth' => '1995-01-09',
            'phone_number' => '081177889900',
            'origin' => 'Balikpapan',
            'destination' => 'Penajam',
            'departure_date' => '2026-12-20',
            'ticket_booking_plan' => 'car_rental',
        ]);

        // Other service participant (NULL birth fields)
        $tr->passengers()->create([
            'project_id' => $this->project->id,
            'passenger_name' => 'Rudi Hartono',
            'id_card_type' => 'ktp',
            'id_card_number' => '3171000077778888',
            'gender' => 'male',
            'place_of_birth' => null,
            'date_of_birth' => null,
            'origin' => 'Jakarta',
            'destination' => 'Balikpapan',
            'departure_date' => '2026-12-20',
            'ticket_booking_plan' => 'other',
        ]);

        $categories = [
            'FLT' => ['Bandung', '14 Mei 1991', 'Siti Rahma'],
            'HTL' => ['Surabaya', '20 Agt 1988'],
            'TRN' => ['Medan', '09 Jan 1995'],
            'OTH' => ['Rudi Hartono'],
        ];

        foreach ($categories as $suffix => $expectedTexts) {
            $inq = TravelInquiry::create([
                'inquiry_number' => "INQ-202612-0020-{$suffix}",
                'travel_request_id' => $tr->id,
                'vendor_id' => $this->vendor->id,
                'status' => 'draft',
                'created_by' => $this->gaHoUser->id,
            ]);

            $html = view('emails.travel.inquiry', [
                'inquiry' => $inq,
                'travelRequest' => $tr->fresh(['passengers', 'project']),
                'vendor' => $this->vendor,
            ])->render();

            $this->assertStringContainsString('Place of Birth', $html);
            $this->assertStringContainsString('Date of Birth', $html);
            $this->assertStringContainsString('overflow-x:auto', $html);
            $this->assertStringContainsString('min-width:920px', $html);

            // Pastikan informasi internal yang diminta dihapus tidak muncul di email vendor
            $this->assertStringNotContainsString('Project / Cost Center', $html);
            $this->assertStringNotContainsString('CC-KAL-67', $html);
            $this->assertStringNotContainsString('Kategori Perjalanan', $html);
            $this->assertStringNotContainsString('>Rencana Tiket<', $html);

            foreach ($expectedTexts as $txt) {
                $this->assertStringContainsString($txt, $html);
            }
        }

        // Pastikan fallback '-' muncul untuk penumpang dengan birth info NULL
        $fltInq = TravelInquiry::where('inquiry_number', 'INQ-202612-0020-FLT')->firstOrFail();
        $fltHtml = view('emails.travel.inquiry', [
            'inquiry' => $fltInq,
            'travelRequest' => $tr->fresh(['passengers']),
            'vendor' => $this->vendor,
        ])->render();
        $this->assertMatchesRegularExpression('/>\s*-\s*</', $fltHtml);

        // Pastikan data Project di database tetap utuh
        $this->assertSame($this->project->id, $tr->fresh()->project_id);
    }

    public function test_final_booking_confirmation_includes_birth_info_and_graph_reconciliation_plus_inbound_matching_still_work(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 4, 10, 0, 0, 'Asia/Jakarta'));

        $tr = TravelRequest::create([
            'request_number' => 'TR-67-BKG-1',
            'source_type' => 'project',
            'project_id' => $this->project->id,
            'travel_category' => 'domestic',
            'status' => 'approved',
            'request_date' => '2026-12-04',
            'need_flight' => true,
            'created_by' => $this->requestorUser->id,
        ]);

        $pax1 = TravelRequestPassenger::create([
            'travel_request_id' => $tr->id,
            'project_id' => $this->project->id,
            'passenger_name' => 'Dimas Anggara',
            'id_card_type' => 'ktp',
            'id_card_number' => '3171099988887777',
            'gender' => 'male',
            'place_of_birth' => 'Yogyakarta',
            'date_of_birth' => '1993-11-05',
            'origin' => 'Jakarta',
            'destination' => 'Balikpapan',
            'departure_date' => '2026-12-21',
            'ticket_booking_plan' => 'one_way',
        ]);

        $inquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-202612-0077-FLT',
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendor->id,
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'flight@nusantaratravel.co.id',
            'status' => 'failed',
            'email_attempts' => 1,
            'created_by' => $this->gaHoUser->id,
        ]);

        $expectedInquirySubject = 'Pemesanan Tiket Pesawat Periode 04 Desember 2026 - PT. Rapid Infrastruktur Indonesia [INQ-202612-0077-FLT]';

        // 1. Uji Sent Items Reconciliation & Inbound Thread Matching dengan Subject Baru (Http::fake — tidak ada email nyata)
        Http::fake([
            'https://login.microsoftonline.com/*' => Http::response(['access_token' => 'fake-graph-token'], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/mailFolders/sentitems/messages*' => Http::response([
                'value' => [
                    [
                        'id' => 'graph-sent-0077',
                        'conversationId' => 'conv-0077',
                        'internetMessageId' => '<msg-0077@rapidinfrastruktur.com>',
                        'subject' => $expectedInquirySubject,
                        'sentDateTime' => now()->subMinutes(2)->toIso8601String(),
                        'toRecipients' => [
                            ['emailAddress' => ['address' => 'flight@nusantaratravel.co.id']],
                        ],
                    ],
                ],
            ], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/mailFolders/inbox/messages*' => Http::response([
                'value' => [
                    [
                        'id' => 'graph-inb-0077',
                        'conversationId' => 'conv-0077',
                        'internetMessageId' => '<reply-0077@nusantaratravel.co.id>',
                        'subject' => 'Re: ' . $expectedInquirySubject,
                        'receivedDateTime' => now()->toIso8601String(),
                        'hasAttachments' => false,
                        'from' => [
                            'emailAddress' => [
                                'address' => 'flight@nusantaratravel.co.id',
                                'name' => 'Flight PIC',
                            ],
                        ],
                        'toRecipients' => [
                            ['emailAddress' => ['address' => 'mia@rapidinfrastruktur.com']],
                        ],
                        'bodyPreview' => 'Berikut penawaran tiket pesawat.',
                        'body' => ['contentType' => 'html', 'content' => '<p>Berikut penawaran tiket pesawat.</p>'],
                    ],
                ],
            ], 200),
            'https://graph.microsoft.com/v1.0/users/*/messages/*/reply' => Http::response([], 202),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/messages' => Http::response([
                'id' => 'draft-bkg-0077',
                'conversationId' => 'conv-bkg-0077',
                'internetMessageId' => '<bkg-0077@rapidinfrastruktur.com>',
            ], 201),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/messages/draft-bkg-0077/send' => Http::response([], 202),
        ]);

        $graphService = app(MicrosoftGraphMailService::class);

        // Sent Items Reconciliation berhasil mencocokkan subject baru
        SendTravelInquiryEmailJob::dispatchSync($inquiry->id, forceResend: true);
        $inquiry->refresh();
        $this->assertSame('sent', $inquiry->status);
        $this->assertSame('graph-sent-0077', $inquiry->graph_message_id);

        Mail::assertSent(TravelInquiryMail::class, function (TravelInquiryMail $mail) use ($expectedInquirySubject) {
            return $mail->envelope()->subject === $expectedInquirySubject;
        });

        // Inbound Thread Matching berhasil mencocokkan balasan "Re: Pemesanan Tiket Pesawat..."
        $pollStats = $graphService->pollActiveInquiries($inquiry->id);
        $this->assertGreaterThanOrEqual(1, $pollStats['new_messages'] ?? 0);
        $this->assertDatabaseHas('vendor_email_messages', [
            'travel_inquiry_id' => $inquiry->id,
            'direction' => 'inbound',
            'graph_message_id' => 'graph-inb-0077',
        ]);

        // 2. Uji Final Booking Confirmation tetap mempertahankan subject konfirmasi & menampilkan Place/Date of Birth
        $pax2 = TravelRequestPassenger::create([
            'travel_request_id' => $tr->id,
            'project_id' => $this->project->id,
            'passenger_name' => 'Lina Marlina',
            'id_card_type' => 'ktp',
            'id_card_number' => '3171099900001111',
            'gender' => 'female',
            'place_of_birth' => null,
            'date_of_birth' => null,
            'origin' => 'Jakarta',
            'destination' => 'Balikpapan',
            'departure_date' => '2026-12-21',
            'ticket_booking_plan' => 'one_way',
        ]);

        $pkg = VendorQuotationPackage::create([
            'quotation_number' => 'QUO-202612-0077',
            'travel_inquiry_id' => $inquiry->id,
            'vendor_id' => $this->vendor->id,
            'package_name' => 'Garuda Economy',
            'total_estimated_cost' => 5000000,
            'valid_until' => now()->addDays(2),
            'status' => 'selected',
        ]);

        $qSvc = VendorQuotationService::create([
            'vendor_quotation_package_id' => $pkg->id,
            'service_type' => 'flight',
            'service_name' => 'Garuda GA-560',
            'trip_segment' => 'departure',
            'flight_number' => 'GA-560',
            'service_date' => '2026-12-21',
            'estimated_cost' => 5000000,
        ]);
        $qSvc->passengers()->attach([$pax1->id, $pax2->id]);

        $booking = TravelBooking::create([
            'booking_number' => 'BKG-202612-0077-FLT',
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendor->id,
            'vendor_quotation_package_id' => $pkg->id,
            'service_category' => 'flight',
            'status' => 'draft',
            'total_actual_amount' => 5000000,
            'confirmed_by' => $this->gaHoUser->id,
        ]);

        $bSvc = TravelBookingService::create([
            'travel_booking_id' => $booking->id,
            'vendor_quotation_service_id' => $qSvc->id,
            'service_type' => 'flight',
            'service_name' => 'Garuda GA-560',
            'trip_segment' => 'departure',
            'flight_number' => 'GA-560',
            'service_date' => '2026-12-21',
            'actual_cost' => 5000000,
            'status' => 'ticketed',
        ]);
        $bSvc->passengers()->attach([$pax1->id, $pax2->id]);

        $confirmMsg = $graphService->sendFinalBookingConfirmation($booking, 'Mohon segera issue tiket.', $this->gaHoUser->id);

        $this->assertStringContainsString('[EIMS] Final Booking Confirmation BKG-202612-0077-FLT', $confirmMsg->subject);
        $this->assertStringContainsString('Place of Birth', $confirmMsg->body_html);
        $this->assertStringContainsString('Yogyakarta', $confirmMsg->body_html);
        $this->assertStringContainsString('Date of Birth', $confirmMsg->body_html);
        $this->assertStringContainsString('05 Nov 1993', $confirmMsg->body_html);
        $this->assertStringContainsString('Lina Marlina', $confirmMsg->body_html);
        $this->assertMatchesRegularExpression('/>\s*-\s*</', $confirmMsg->body_html);
    }
}
