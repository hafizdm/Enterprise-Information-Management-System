<?php

namespace Tests\Feature\Travel;

use App\Models\Division;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Project;
use App\Models\Travel\TravelInquiry;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\Vendor;
use App\Models\Travel\VendorEmailAttachment;
use App\Models\Travel\VendorEmailMessage;
use App\Models\User;
use App\Services\Travel\MicrosoftGraphMailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InboundEmailAuditFixTest extends TestCase
{
    use RefreshDatabase;

    protected User $hrdUser;
    protected Employee $hrdEmployee;
    protected Vendor $vendor;
    protected Vendor $freemailVendor;
    protected TravelRequest $travelRequest;
    protected TravelInquiry $inquiry;
    protected MicrosoftGraphMailService $graphService;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $division = Division::create(['name' => 'HR & GA', 'code' => 'HRGA', 'is_active' => true]);
        $position = Position::create(['name' => 'HR Staff', 'code' => 'HR-01', 'division_id' => $division->id, 'is_active' => true]);

        $this->hrdEmployee = Employee::create([
            'nik' => 'NIK-HR-001',
            'full_name' => 'HR Admin Travel',
            'email' => 'hrd@rapidinfrastruktur.com',
            'religion' => 'Islam',
            'gender' => 'Male',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'employee_status' => 'Permanent',
            'is_active' => true,
        ]);

        $this->hrdUser = User::create([
            'name' => 'HR Admin Travel',
            'username' => 'hrd_travel',
            'email' => 'hrd@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'employee_id' => $this->hrdEmployee->id,
        ]);
        $this->hrdUser->assignRole('HRD');

        $project = Project::create([
            'name' => 'Tol Trans Sumatera',
            'location' => 'Sumatera',
            'cost_center' => 'CC-TTS-01',
        ]);

        $this->vendor = Vendor::create([
            'code' => 'VEND-ANTAVAYA',
            'name' => 'PT Antavaya Corporate Travel',
            'email' => 'booking@antavaya.co.id',
            'phone' => '021-12345678',
            'is_active' => true,
        ]);

        $this->freemailVendor = Vendor::create([
            'code' => 'VEND-DUTAPELANGI',
            'name' => 'BPW Duta Pelangi',
            'email' => 'hafizdmuhammad1996@gmail.com',
            'phone' => '081234567890',
            'is_active' => true,
        ]);

        $this->travelRequest = TravelRequest::create([
            'request_number' => 'TR-202611-0099',
            'request_date' => now()->toDateString(),
            'created_by' => $this->hrdUser->id,
            'employee_id' => $this->hrdEmployee->id,
            'user_id' => $this->hrdUser->id,
            'project_id' => $project->id,
            'service_type' => 'flight',
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Banda Aceh (BTJ)',
            'departure_date' => now()->addDays(5)->toDateString(),
            'status' => 'approved',
        ]);

        $this->inquiry = TravelInquiry::create([
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->vendor->id,
            'created_by' => $this->hrdUser->id,
            'inquiry_number' => 'INQ-202611-0001',
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'booking@antavaya.co.id',
            'status' => 'sent',
            'sent_at' => now()->subHours(2),
        ]);

        $this->graphService = app(MicrosoftGraphMailService::class);
    }

    /**
     * 1. Email vendor dengan nomor Inquiry pada subject.
     */
    public function test_scenario_01_vendor_reply_with_inquiry_number_in_subject(): void
    {
        Http::fake([
            'https://login.microsoftonline.com/*' => Http::response(['access_token' => 'mock-token'], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/mailFolders/inbox/messages*' => Http::response([
                'value' => [
                    [
                        'id' => 'msg-001',
                        'conversationId' => 'exchange-conv-001',
                        'internetMessageId' => '<msg-001@antavaya.co.id>',
                        'subject' => "Re: [EIMS] Travel Inquiry {$this->inquiry->inquiry_number} - Ref TR",
                        'from' => ['emailAddress' => ['address' => 'booking@antavaya.co.id']],
                        'bodyPreview' => 'Berikut harga penawaran tiket Jakarta - Aceh.',
                        'body' => ['contentType' => 'html', 'content' => '<p>Berikut harga penawaran tiket Jakarta - Aceh.</p>'],
                        'hasAttachments' => false,
                        'receivedDateTime' => now()->subHour()->toIso8601String(),
                    ],
                ],
            ], 200),
        ]);

        $result = $this->graphService->pollActiveInquiries($this->inquiry->id);

        $this->assertSame(1, $result['new_messages']);
        $this->assertDatabaseHas('vendor_email_messages', [
            'travel_inquiry_id' => $this->inquiry->id,
            'direction' => 'inbound',
            'sender_email' => 'booking@antavaya.co.id',
            'matching_status' => 'matched',
            'graph_conversation_id' => 'exchange-conv-001',
        ]);

        $this->inquiry->refresh();
        $this->assertSame('vendor_replied', $this->inquiry->status);
    }

    /**
     * 2. Email vendor dengan subject yang berubah tetapi nomor Inquiry tersedia pada body.
     */
    public function test_scenario_02_vendor_reply_with_altered_subject_and_inquiry_number_in_body(): void
    {
        Http::fake([
            'https://login.microsoftonline.com/*' => Http::response(['access_token' => 'mock-token'], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/mailFolders/inbox/messages*' => Http::response([
                'value' => [
                    [
                        'id' => 'msg-002',
                        'conversationId' => 'exchange-conv-002',
                        'internetMessageId' => '<msg-002@antavaya.co.id>',
                        'subject' => 'Penawaran Tiket Garuda Indonesia Rute Banda Aceh',
                        'from' => ['emailAddress' => ['address' => 'booking@antavaya.co.id']],
                        'bodyPreview' => "Merujuk pada surat permintaan {$this->inquiry->inquiry_number}, terlampir jadwal penerbangan.",
                        'body' => ['contentType' => 'html', 'content' => "<p>Merujuk pada surat permintaan {$this->inquiry->inquiry_number}, terlampir jadwal penerbangan.</p>"],
                        'hasAttachments' => false,
                        'receivedDateTime' => now()->subHour()->toIso8601String(),
                    ],
                ],
            ], 200),
        ]);

        $result = $this->graphService->pollActiveInquiries($this->inquiry->id);

        $this->assertSame(1, $result['new_messages']);
        $this->assertDatabaseHas('vendor_email_messages', [
            'travel_inquiry_id' => $this->inquiry->id,
            'subject' => 'Penawaran Tiket Garuda Indonesia Rute Banda Aceh',
            'matching_status' => 'matched',
        ]);
    }

    /**
     * 3. Balasan pertama dan balasan lanjutan dalam conversation yang sama.
     */
    public function test_scenario_03_first_reply_and_subsequent_replies_in_same_conversation(): void
    {
        $this->assertNull($this->inquiry->graph_conversation_id);

        $messagesSequence = Http::sequence()
            ->push([
                'value' => [
                    [
                        'id' => 'msg-conv-step1',
                        'conversationId' => 'AAQkAG-real-exchange-conv-123',
                        'internetMessageId' => '<step1@antavaya.co.id>',
                        'subject' => "Re: [EIMS] Travel Inquiry {$this->inquiry->inquiry_number}",
                        'from' => ['emailAddress' => ['address' => 'booking@antavaya.co.id']],
                        'bodyPreview' => 'Penawaran awal kami.',
                        'body' => ['contentType' => 'text', 'content' => 'Penawaran awal kami.'],
                        'hasAttachments' => false,
                        'receivedDateTime' => now()->subMinutes(50)->toIso8601String(),
                    ],
                ],
            ], 200)
            ->push([
                'value' => [
                    [
                        'id' => 'msg-conv-step2',
                        'conversationId' => 'AAQkAG-real-exchange-conv-123',
                        'internetMessageId' => '<step2@antavaya.co.id>',
                        'subject' => 'Re: Update Jadwal',
                        'from' => ['emailAddress' => ['address' => 'booking@antavaya.co.id']],
                        'bodyPreview' => 'Ada update jam keberangkatan dari maskapai.',
                        'body' => ['contentType' => 'text', 'content' => 'Ada update jam keberangkatan dari maskapai.'],
                        'hasAttachments' => false,
                        'receivedDateTime' => now()->subMinutes(20)->toIso8601String(),
                    ],
                ],
            ], 200);

        Http::fake([
            'https://login.microsoftonline.com/*' => Http::response(['access_token' => 'mock-token'], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/mailFolders/inbox/messages*' => $messagesSequence,
        ]);

        $this->graphService->pollActiveInquiries($this->inquiry->id);

        $this->inquiry->refresh();
        $this->assertSame('AAQkAG-real-exchange-conv-123', $this->inquiry->graph_conversation_id);

        $result2 = $this->graphService->pollActiveInquiries($this->inquiry->id);

        $this->assertSame(1, $result2['new_messages']);
        $this->assertDatabaseHas('vendor_email_messages', [
            'travel_inquiry_id' => $this->inquiry->id,
            'graph_message_id' => 'msg-conv-step2',
            'graph_conversation_id' => 'AAQkAG-real-exchange-conv-123',
            'matching_status' => 'matched',
        ]);
    }

    /**
     * 4. Balasan vendor dari email terdaftar.
     */
    public function test_scenario_04_reply_from_registered_vendor_email(): void
    {
        $inqFreemail = TravelInquiry::create([
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->freemailVendor->id,
            'created_by' => $this->hrdUser->id,
            'inquiry_number' => 'INQ-202611-0007',
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'hafizdmuhammad1996@gmail.com',
            'status' => 'sent',
            'sent_at' => now()->subHours(1),
        ]);

        Http::fake([
            'https://login.microsoftonline.com/*' => Http::response(['access_token' => 'mock-token'], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/mailFolders/inbox/messages*' => Http::response([
                'value' => [
                    [
                        'id' => 'msg-freemail-valid',
                        'conversationId' => 'conv-free-01',
                        'internetMessageId' => '<valid-gmail@gmail.com>',
                        'subject' => "Re: [EIMS] Travel Inquiry {$inqFreemail->inquiry_number}",
                        'from' => ['emailAddress' => ['address' => 'hafizdmuhammad1996@gmail.com']],
                        'bodyPreview' => 'Opsi tiket: Garuda Rp 2.500.000, Lion Air Rp 1.800.000',
                        'body' => ['contentType' => 'text', 'content' => 'Opsi tiket: Garuda Rp 2.500.000, Lion Air Rp 1.800.000'],
                        'hasAttachments' => false,
                        'receivedDateTime' => now()->subMinutes(10)->toIso8601String(),
                    ],
                ],
            ], 200),
        ]);

        $result = $this->graphService->pollActiveInquiries($inqFreemail->id);

        $this->assertSame(1, $result['new_messages']);
        $this->assertDatabaseHas('vendor_email_messages', [
            'travel_inquiry_id' => $inqFreemail->id,
            'sender_email' => 'hafizdmuhammad1996@gmail.com',
            'matching_status' => 'matched',
        ]);
        $inqFreemail->refresh();
        $this->assertSame('vendor_replied', $inqFreemail->status);
    }

    /**
     * 5. Email dari pengirim tidak dikenal (termasuk freemail spoofing dari sesama gmail.com).
     */
    public function test_scenario_05_unrecognized_sender_and_freemail_spoofing_routed_to_manual_review(): void
    {
        $inqFreemail = TravelInquiry::create([
            'travel_request_id' => $this->travelRequest->id,
            'vendor_id' => $this->freemailVendor->id,
            'created_by' => $this->hrdUser->id,
            'inquiry_number' => 'INQ-202611-0008',
            'sender_email' => 'mia@rapidinfrastruktur.com',
            'recipient_email' => 'hafizdmuhammad1996@gmail.com',
            'status' => 'sent',
            'sent_at' => now()->subHours(1),
        ]);

        // Attacker or stranger also uses @gmail.com
        Http::fake([
            'https://login.microsoftonline.com/*' => Http::response(['access_token' => 'mock-token'], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/mailFolders/inbox/messages*' => Http::response([
                'value' => [
                    [
                        'id' => 'msg-stranger-gmail',
                        'conversationId' => 'conv-free-stranger',
                        'internetMessageId' => '<stranger@gmail.com>',
                        'subject' => "Re: [EIMS] Travel Inquiry {$inqFreemail->inquiry_number}",
                        'from' => ['emailAddress' => ['address' => 'stranger.travel@gmail.com']],
                        'bodyPreview' => 'Saya mau menawarkan tiket promo.',
                        'body' => ['contentType' => 'text', 'content' => 'Saya mau menawarkan tiket promo.'],
                        'hasAttachments' => false,
                        'receivedDateTime' => now()->subMinutes(5)->toIso8601String(),
                    ],
                ],
            ], 200),
        ]);

        $result = $this->graphService->pollActiveInquiries($inqFreemail->id);

        $this->assertSame(1, $result['new_messages']);
        $this->assertDatabaseHas('vendor_email_messages', [
            'travel_inquiry_id' => $inqFreemail->id,
            'sender_email' => 'stranger.travel@gmail.com',
            'matching_status' => 'needs_manual_review',
        ]);

        $inqFreemail->refresh();
        $this->assertSame('needs_manual_review', $inqFreemail->status);
    }

    /**
     * 6. Balasan untuk inquiry cancelled tetap tersimpan di riwayat, tidak mengubah status cancelled, dan tidak dapat diapprove.
     */
    public function test_scenario_06_cancelled_inquiry_reply_recorded_as_manual_review_and_status_stays_cancelled(): void
    {
        $this->inquiry->update(['status' => 'cancelled']);

        Http::fake([
            'https://login.microsoftonline.com/*' => Http::response(['access_token' => 'mock-token'], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/mailFolders/inbox/messages*' => Http::response([
                'value' => [
                    [
                        'id' => 'msg-cancelled-inq',
                        'conversationId' => 'conv-cancelled-01',
                        'internetMessageId' => '<reply-cancelled@antavaya.co.id>',
                        'subject' => "Re: [EIMS] Travel Inquiry {$this->inquiry->inquiry_number}",
                        'from' => ['emailAddress' => ['address' => 'booking@antavaya.co.id']],
                        'bodyPreview' => 'Kami sudah siapkan penawarannya.',
                        'body' => ['contentType' => 'text', 'content' => 'Kami sudah siapkan penawarannya.'],
                        'hasAttachments' => false,
                        'receivedDateTime' => now()->subMinutes(5)->toIso8601String(),
                    ],
                ],
            ], 200),
        ]);

        $result = $this->graphService->pollActiveInquiries($this->inquiry->id);

        $this->assertSame(1, $result['new_messages']);
        $this->inquiry->refresh();
        // Inquiry status MUST remain cancelled!
        $this->assertSame('cancelled', $this->inquiry->status);

        $msg = VendorEmailMessage::where('graph_message_id', 'msg-cancelled-inq')->firstOrFail();
        $this->assertSame('needs_manual_review', $msg->matching_status);
        $this->assertStringContainsString('dibatalkan', $msg->manual_review_notes);

        // Attempting to approve via reviewMessage must be rejected (forbidden 403 or redirect with error)
        $response = $this->actingAs($this->hrdUser)->post(route('travel.email-messages.review', $msg), [
            'action' => 'approve',
        ]);
        $this->assertTrue(in_array($response->status(), [403, 302], true));
        if ($response->status() === 302) {
            $response->assertSessionHas('error');
        }
        $msg->refresh();
        $this->assertSame('needs_manual_review', $msg->matching_status);
        $this->assertSame('cancelled', $this->inquiry->fresh()->status);
    }

    /**
     * 7. Email dengan attachment PDF disimpan di private storage.
     */
    public function test_scenario_07_inbound_email_with_pdf_attachment_stored_in_private_storage(): void
    {
        $pdfData = '%PDF-1.4 Mock PDF Quotation File Content';

        Http::fake([
            'https://login.microsoftonline.com/*' => Http::response(['access_token' => 'mock-token'], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/mailFolders/inbox/messages*' => Http::response([
                'value' => [
                    [
                        'id' => 'msg-with-pdf',
                        'conversationId' => 'conv-pdf-01',
                        'internetMessageId' => '<msg-pdf@antavaya.co.id>',
                        'subject' => "Re: [EIMS] Travel Inquiry {$this->inquiry->inquiry_number}",
                        'from' => ['emailAddress' => ['address' => 'booking@antavaya.co.id']],
                        'bodyPreview' => 'Terlampir penawaran PDF resmi.',
                        'body' => ['contentType' => 'html', 'content' => '<p>Terlampir penawaran PDF resmi.</p>'],
                        'hasAttachments' => true,
                        'receivedDateTime' => now()->subMinutes(15)->toIso8601String(),
                    ],
                ],
            ], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/messages/msg-with-pdf/attachments' => Http::response([
                'value' => [
                    [
                        '@odata.type' => '#microsoft.graph.fileAttachment',
                        'id' => 'att-graph-pdf-01',
                        'name' => 'Penawaran_Tiket_Antavaya.pdf',
                        'contentType' => 'application/pdf',
                        'contentBytes' => base64_encode($pdfData),
                        'isInline' => false,
                    ],
                ],
            ], 200),
        ]);

        $result = $this->graphService->pollActiveInquiries($this->inquiry->id);

        $this->assertSame(1, $result['new_messages']);
        $this->assertSame(1, $result['attachments_saved']);

        $attachment = VendorEmailAttachment::where('graph_attachment_id', 'att-graph-pdf-01')->firstOrFail();
        $this->assertSame('Penawaran_Tiket_Antavaya.pdf', $attachment->attachment_name);
        Storage::disk('local')->assertExists($attachment->file_path);
    }

    /**
     * 8. Email tanpa attachment tetap tersimpan di riwayat komunikasi tanpa kendala.
     */
    public function test_scenario_08_inbound_email_without_attachment_stored_properly(): void
    {
        Http::fake([
            'https://login.microsoftonline.com/*' => Http::response(['access_token' => 'mock-token'], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/mailFolders/inbox/messages*' => Http::response([
                'value' => [
                    [
                        'id' => 'msg-no-attachment',
                        'conversationId' => 'conv-no-att-01',
                        'internetMessageId' => '<no-att@antavaya.co.id>',
                        'subject' => "Re: [EIMS] Travel Inquiry {$this->inquiry->inquiry_number}",
                        'from' => ['emailAddress' => ['address' => 'booking@antavaya.co.id']],
                        'bodyPreview' => 'Hanya teks penawaran saja tanpa lampiran berkas.',
                        'body' => ['contentType' => 'text', 'content' => 'Hanya teks penawaran saja tanpa lampiran berkas.'],
                        'hasAttachments' => false,
                        'receivedDateTime' => now()->subMinutes(10)->toIso8601String(),
                    ],
                ],
            ], 200),
        ]);

        $result = $this->graphService->pollActiveInquiries($this->inquiry->id);

        $this->assertSame(1, $result['new_messages']);
        $this->assertSame(0, $result['attachments_saved']);

        $this->assertDatabaseHas('vendor_email_messages', [
            'travel_inquiry_id' => $this->inquiry->id,
            'graph_message_id' => 'msg-no-attachment',
            'has_attachments' => false,
            'body_text' => 'Hanya teks penawaran saja tanpa lampiran berkas.',
        ]);
    }

    /**
     * 9. Pencegahan duplikasi pesan berdasarkan identifier Microsoft Graph.
     */
    public function test_scenario_09_duplicate_message_prevention(): void
    {
        Http::fake([
            'https://login.microsoftonline.com/*' => Http::response(['access_token' => 'mock-token'], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/mailFolders/inbox/messages*' => Http::response([
                'value' => [
                    [
                        'id' => 'duplicate-msg-id-123',
                        'conversationId' => 'conv-dup-01',
                        'internetMessageId' => '<duplicate-internet-id@antavaya.co.id>',
                        'subject' => "Re: [EIMS] Travel Inquiry {$this->inquiry->inquiry_number}",
                        'from' => ['emailAddress' => ['address' => 'booking@antavaya.co.id']],
                        'bodyPreview' => 'Pesan pertama kali diproses.',
                        'body' => ['contentType' => 'text', 'content' => 'Pesan pertama kali diproses.'],
                        'hasAttachments' => false,
                        'receivedDateTime' => now()->subMinutes(30)->toIso8601String(),
                    ],
                ],
            ], 200),
        ]);

        // First poll: 1 message processed
        $result1 = $this->graphService->pollActiveInquiries($this->inquiry->id);
        $this->assertSame(1, $result1['new_messages']);

        // Second poll with same message payload
        $result2 = $this->graphService->pollActiveInquiries($this->inquiry->id);
        $this->assertSame(0, $result2['new_messages']);

        $totalRecords = VendorEmailMessage::where('graph_message_id', 'duplicate-msg-id-123')->count();
        $this->assertSame(1, $totalRecords);
    }

    /**
     * 10. Kegagalan Graph API (HTTP 400, 401, 403, 500) dilaporkan sebagai error dan command mengembalikan status gagal.
     */
    public function test_scenario_10_graph_api_http_error_reported_as_failure(): void
    {
        Http::fake([
            'https://login.microsoftonline.com/*' => Http::response(['access_token' => 'mock-token'], 200),
            'https://graph.microsoft.com/v1.0/users/mia@rapidinfrastruktur.com/mailFolders/inbox/messages*' => Http::response([
                'error' => [
                    'code' => 'BadRequest',
                    'message' => 'Simulated Invalid filter clause error.',
                ],
            ], 400),
        ]);

        $result = $this->graphService->pollActiveInquiries($this->inquiry->id);

        $this->assertSame(1, $result['errors']);
        $this->assertNotEmpty($result['error_details']);
        $this->assertStringContainsString('HTTP 400', $result['error_details'][0]);

        // Artisan command must exit with code 1 (Command::FAILURE)
        $this->artisan('travel:poll-inbound', ['--inquiry' => $this->inquiry->id])
            ->expectsOutputToContain('Errors encountered during polling')
            ->assertExitCode(1);
    }
}
