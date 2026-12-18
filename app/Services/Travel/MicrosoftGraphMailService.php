<?php

namespace App\Services\Travel;

use App\Models\Travel\TravelBooking;
use App\Models\Travel\TravelBookingService;
use App\Models\Travel\TravelInquiry;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\VendorCategoryContact;
use App\Models\Travel\VendorEmailAttachment;
use App\Models\Travel\VendorEmailMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class MicrosoftGraphMailService
{
    /**
     * Operational HR/GA Head Office mailbox for Travel Booking communications (External Vendor Communication).
     */
    public const HO_OPERATIONAL_MAILBOX = 'mia@rapidinfrastruktur.com';
    public const HO_OPERATIONAL_NAME = 'HR/GA Head Office - PT Rapid Infrastruktur Indonesia';
    public const VENDOR_OPERATIONAL_MAILBOX = 'mia@rapidinfrastruktur.com';
    public const VENDOR_OPERATIONAL_NAME = 'HR/GA Head Office - PT Rapid Infrastruktur Indonesia';

    /**
     * Shared Mailbox for Internal Company Notifications (Vendor Outstanding Report, HR, Approvals, Reports).
     */
    public const NOTIFICATION_OPERATIONAL_MAILBOX = 'eims-notification@rapidinfrastruktur.com';
    public const NOTIFICATION_OPERATIONAL_NAME = 'EIMS Notification';

    /**
     * Permanent static CC recipient for all Travel Booking emails.
     */
    public const STATIC_CC_MAILBOX = 'iwan.krisnawan@rapidinfrastruktur.com';
    public const STATIC_CC_NAME = 'Iwan Krisnawan';

    protected string $tenantId;
    protected string $clientId;
    protected string $clientSecret;
    protected string $graphEndpoint = 'graph.microsoft.com';

    public function __construct()
    {
        $this->tenantId = (string) config('services.microsoft_graph.tenant_id');
        $this->clientId = (string) config('services.microsoft_graph.client_id');
        $this->clientSecret = (string) config('services.microsoft_graph.client_secret');
    }

    /**
     * Get the configured HR/GA HO operational mailbox (Vendor Communication).
     */
    public function getHoMailbox(): string
    {
        $vendorMailbox = (string) config('services.travel.vendor_mailbox');
        if (trim($vendorMailbox) !== '') {
            return trim($vendorMailbox);
        }

        $hoMailbox = (string) config('services.travel.ho_mailbox');
        if (trim($hoMailbox) !== '') {
            return trim($hoMailbox);
        }

        return self::HO_OPERATIONAL_MAILBOX;
    }

    /**
     * Get the configured HR/GA HO operational mailbox display name (Vendor Communication).
     */
    public function getHoSenderName(): string
    {
        $vendorName = (string) config('services.travel.vendor_sender_name');
        if (trim($vendorName) !== '') {
            return trim($vendorName);
        }

        $hoName = (string) config('services.travel.ho_sender_name');
        if (trim($hoName) !== '') {
            return trim($hoName);
        }

        return self::HO_OPERATIONAL_NAME;
    }

    /**
     * Get the configured External Vendor Communication mailbox.
     */
    public function getVendorMailbox(): string
    {
        return $this->getHoMailbox();
    }

    /**
     * Get the configured External Vendor Communication sender display name.
     */
    public function getVendorSenderName(): string
    {
        return $this->getHoSenderName();
    }

    /**
     * Get the configured Internal Company Notification mailbox (EIMS Notification).
     */
    public function getNotificationMailbox(): string
    {
        $mailbox = (string) config('services.notification.mailbox');
        return trim($mailbox) !== '' ? trim($mailbox) : self::NOTIFICATION_OPERATIONAL_MAILBOX;
    }

    /**
     * Get the configured Internal Company Notification sender display name.
     */
    public function getNotificationSenderName(): string
    {
        $name = (string) config('services.notification.sender_name');
        return trim($name) !== '' ? trim($name) : self::NOTIFICATION_OPERATIONAL_NAME;
    }

    /**
     * Resolve the employee requester's mailbox email address from Travel Request.
     *
     * Rules:
     * - source_type == 'spd': $tr->spd?->employee?->email ?? $tr->creator?->employee?->email
     * - source_type == 'project': $tr->creator?->employee?->email ?? $tr->creator?->email
     */
    public function resolveRequesterMailbox(TravelRequest $tr): string
    {
        $email = null;

        if ($tr->source_type === 'spd') {
            $tr->loadMissing('spd.employee', 'spds.employee', 'creator.employee');
            $email = $tr->spd?->employee?->email
                ?: $tr->spds->first()?->employee?->email
                ?: $tr->creator?->employee?->email;
        } else {
            $tr->loadMissing('creator.employee');
            $email = $tr->creator?->employee?->email ?: $tr->creator?->email;
        }

        $email = trim((string) $email);

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException(
                "Mailbox Microsoft 365 milik employee pemohon tidak ditemukan atau tidak valid untuk Travel Request #{$tr->request_number}. Pastikan data karyawan pemohon memiliki email terdaftar."
            );
        }

        return $email;
    }

    /**
     * Resolve all unique requester / traveler CC recipients for a Travel Request (supports merged SPDs).
     *
     * @return array<int, array{emailAddress: array{address: string, name: string}}>
     */
    public function resolveRequesterCcRecipients(TravelRequest $tr): array
    {
        $tr->loadMissing([
            'spd.employee.user',
            'spd.creator.employee',
            'spds.employee.user',
            'spds.creator.employee',
            'creator.employee',
            'passengers.employee',
        ]);

        $recipients = [];
        $senderMailbox = strtolower(trim($this->getHoMailbox()));

        $addRecipient = function (?string $rawEmail, ?string $name) use (&$recipients, $senderMailbox): void {
            $email = strtolower(trim((string) $rawEmail));
            if ($email !== '' && $email !== $senderMailbox && filter_var($email, FILTER_VALIDATE_EMAIL) && !isset($recipients[$email])) {
                $recipients[$email] = [
                    'emailAddress' => [
                        'address' => trim((string) $rawEmail),
                        'name' => trim((string) $name) ?: 'Employee Pemohon',
                    ],
                ];
            }
        };

        // 1. Primary requester mailbox
        try {
            $primaryEmail = $this->resolveRequesterMailbox($tr);
            $primaryName = $tr->source_type === 'spd'
                ? ($tr->spd?->employee?->full_name ?? $tr->spds->first()?->employee?->full_name)
                : ($tr->creator?->employee?->full_name ?? $tr->creator?->username);
            $addRecipient($primaryEmail, $primaryName);
        } catch (\Throwable $e) {
            // Handled gracefully if primary mailbox cannot be resolved
        }

        // 2. All employees from all merged SPDs
        foreach ($tr->spds as $spd) {
            $addRecipient($spd->employee?->email, $spd->employee?->full_name);
            $addRecipient($spd->creator?->employee?->email, $spd->creator?->employee?->full_name);
        }

        // 3. Single SPD if set directly
        if ($tr->spd) {
            $addRecipient($tr->spd->employee?->email, $tr->spd->employee?->full_name);
            $addRecipient($tr->spd->creator?->employee?->email, $tr->spd->creator?->employee?->full_name);
        }

        // 4. All passengers linked to an employee
        foreach ($tr->passengers as $pax) {
            if ($pax->employee) {
                $addRecipient($pax->employee->email, $pax->employee->full_name);
            }
        }

        // 5. Permanent static CC: iwan.krisnawan@rapidinfrastruktur.com
        $addRecipient(self::STATIC_CC_MAILBOX, self::STATIC_CC_NAME);

        return array_values($recipients);
    }

    /**
     * Obtain Microsoft Graph access token using OAuth 2.0 Client Credentials Grant.
     */
    public function getAccessToken(): string
    {
        if (app()->environment('testing') && !config('services.microsoft_graph.client_secret')) {
            return 'fake-test-graph-token';
        }

        if (empty($this->tenantId) || empty($this->clientId) || empty($this->clientSecret)) {
            throw new RuntimeException('Konfigurasi Microsoft Graph API (Tenant ID, Client ID, Client Secret) belum lengkap pada konfigurasi aplikasi.');
        }

        return Cache::remember('ms_graph_app_token_' . md5($this->clientId), 3000, function () {
            $tokenUrl = "https://login.microsoftonline.com/{$this->tenantId}/oauth2/v2.0/token";

            $response = Http::asForm()->timeout(15)->post($tokenUrl, [
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
                'scope' => 'https://graph.microsoft.com/.default',
                'grant_type' => 'client_credentials',
            ]);

            if (!$response->successful()) {
                $err = $response->json('error_description') ?: $response->body();
                throw new RuntimeException("Gagal melakukan autentikasi Microsoft Graph (OAuth token error): " . Str::limit($err, 300));
            }

            return $response->json('access_token');
        });
    }

    /**
     * Merge internal requester/traveler CC recipients with vendor category CCs and deduplicate.
     *
     * @param  array<int, array{emailAddress: array{address: string, name: string}}>  $internalCc
     * @return array<int, array{emailAddress: array{address: string, name: string}}>
     */
    protected function mergeCategoryCcRecipients(
        array $internalCc,
        ?VendorCategoryContact $categoryContact,
        string $recipientEmail,
        string $senderEmail
    ): array {
        $ccRecipients = [];
        $seenCc = [
            strtolower(trim($recipientEmail)) => true,
            strtolower(trim($senderEmail)) => true,
        ];

        foreach ($internalCc as $ccItem) {
            $addr = strtolower(trim((string) ($ccItem['emailAddress']['address'] ?? '')));
            if ($addr !== '' && !isset($seenCc[$addr]) && filter_var($addr, FILTER_VALIDATE_EMAIL)) {
                $seenCc[$addr] = true;
                $ccRecipients[] = $ccItem;
            }
        }

        foreach ($categoryContact?->cc_emails ?? [] as $cCc) {
            $addr = strtolower(trim((string) $cCc));
            if ($addr !== '' && !isset($seenCc[$addr]) && filter_var($addr, FILTER_VALIDATE_EMAIL)) {
                $seenCc[$addr] = true;
                $ccRecipients[] = [
                    'emailAddress' => [
                        'address' => $addr,
                        'name' => $addr,
                    ],
                ];
            }
        }

        return $ccRecipients;
    }

    /**
     * Send Travel Inquiry Outbound Email from HR/GA HO operational mailbox with requester as CC.
     */
    public function sendInquiry(TravelInquiry $inquiry, bool $forceResend = false): VendorEmailMessage
    {
        $inquiry->loadMissing([
            'travelRequest.passengers.project',
            'travelRequest.passengers.spd.project',
            'travelRequest.spd.employee',
            'travelRequest.spds',
            'travelRequest.creator.employee',
            'travelRequest.project',
            'vendor.categoryContacts',
        ]);

        $travelRequest = $inquiry->travelRequest;
        $vendor = $inquiry->vendor;

        // 1. Sender is ALWAYS HR/GA HO operational mailbox (From address)
        $senderEmail = $this->getHoMailbox();
        $senderName = $this->getHoSenderName();

        // 2. Resolve vendor recipient strictly by service category when inquiry has category suffix (NO fallback to vendors.email)
        $category = $inquiry->service_category;
        $categoryContact = $category ? $vendor?->getContactForCategory($category) : null;

        if ($category) {
            $recipientEmail = trim((string) ($categoryContact?->email_to ?? ''));
            if (!$categoryContact || $recipientEmail === '' || !filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException("Kontak email untuk kategori layanan {$inquiry->category_label} belum diatur atau tidak valid pada Master Vendor.");
            }
            $recipientName = $categoryContact->pic_name ?: ($vendor?->contact_person ?: ($vendor?->name ?? 'Rekanan Travel'));
        } else {
            $recipientEmail = trim((string) ($inquiry->recipient_email ?: $vendor?->email));
            if ($recipientEmail === '' || !filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException('Alamat email operasional vendor kosong atau tidak valid.');
            }
            $recipientName = $vendor?->contact_person ?: ($vendor?->name ?? 'Rekanan Travel');
        }

        // 3. Merge internal requester CC recipients with vendor category CCs and deduplicate
        $internalCc = $this->resolveRequesterCcRecipients($travelRequest);
        $ccRecipients = $this->mergeCategoryCcRecipients($internalCc, $categoryContact, $recipientEmail, $senderEmail);

        // Prevent duplicate email delivery if already sent unless forced
        if (!$forceResend && $inquiry->status === 'sent' && $inquiry->sent_at !== null) {
            $existing = VendorEmailMessage::where('travel_inquiry_id', $inquiry->id)
                ->where('direction', 'outbound')
                ->latest()
                ->first();
            if ($existing) {
                return $existing;
            }
        }

        $categoryPassengers = $inquiry->category_passengers;
        $subject = $inquiry->buildVendorEmailSubject();

        $htmlContent = view('emails.travel.inquiry', [
            'inquiry' => $inquiry,
            'travelRequest' => $travelRequest,
            'vendor' => $vendor,
            'category' => $category,
            'categoryContact' => $categoryContact,
            'categoryPassengers' => $categoryPassengers,
        ])->render();

        $token = $this->getAccessToken();

        // 4. Sent Items Reconciliation: Prevent duplicate email dispatch if message was already sent by Exchange
        if ($forceResend || $inquiry->status === 'failed' || !empty($inquiry->graph_message_id) || $inquiry->email_attempts > 0) {
            $sentItemsEndpoint = "https://{$this->graphEndpoint}/v1.0/users/{$senderEmail}/mailFolders/sentitems/messages"
                . "?\$filter=contains(subject,'{$inquiry->inquiry_number}')"
                . "&\$select=id,conversationId,subject,sentDateTime,internetMessageId,toRecipients"
                . "&\$top=10";

            $sentItemsResponse = Http::withToken($token)->timeout(15)->get($sentItemsEndpoint);

            if ($sentItemsResponse->successful()) {
                $sentMessages = $sentItemsResponse->json('value') ?? [];

                $minSentAt = ($inquiry->updated_at ?? $inquiry->created_at ?? now())->copy()->subMinutes(60);
                $maxSentAt = now()->addMinutes(15);
                $targetRecipient = strtolower(trim((string) $recipientEmail));
                $expectedConvId = trim((string) $inquiry->graph_conversation_id);

                $validCandidates = collect($sentMessages)->filter(function ($msg) use (
                    $inquiry,
                    $targetRecipient,
                    $expectedConvId,
                    $minSentAt,
                    $maxSentAt
                ) {
                    // 1. Subject must contain exact inquiry number
                    $msgSubject = trim((string) ($msg['subject'] ?? ''));
                    if (stripos($msgSubject, $inquiry->inquiry_number) === false) {
                        return false;
                    }

                    // 2. toRecipients must contain category recipient email
                    $toRecipients = collect($msg['toRecipients'] ?? [])
                        ->map(fn ($r) => strtolower(trim((string) ($r['emailAddress']['address'] ?? ''))))
                        ->filter()
                        ->all();
                    if (!in_array($targetRecipient, $toRecipients, true)) {
                        return false;
                    }

                    // 3. sentDateTime must be within reasonable relevance window
                    if (empty($msg['sentDateTime'])) {
                        return false;
                    }
                    $sentAt = Carbon::parse($msg['sentDateTime']);
                    if ($sentAt->lt($minSentAt) || $sentAt->gt($maxSentAt)) {
                        return false;
                    }

                    // 4. conversationId must match if already established on inquiry
                    if ($expectedConvId !== '' && !str_starts_with($expectedConvId, 'conv_')) {
                        $msgConvId = trim((string) ($msg['conversationId'] ?? ''));
                        if ($msgConvId !== '' && $msgConvId !== $expectedConvId) {
                            return false;
                        }
                    }

                    return true;
                });

                if ($validCandidates->count() === 1) {
                    $matchedSent = $validCandidates->first();

                    // Email was already sent by Exchange: reconcile status without sending again
                    $inquiry->update([
                        'sender_email' => $senderEmail,
                        'recipient_email' => $recipientEmail,
                        'graph_message_id' => $matchedSent['id'] ?? $inquiry->graph_message_id,
                        'graph_conversation_id' => $matchedSent['conversationId'] ?? $inquiry->graph_conversation_id,
                        'internet_message_id' => $matchedSent['internetMessageId'] ?? $inquiry->internet_message_id,
                        'status' => $inquiry->status === 'quoted' ? 'quoted' : 'sent',
                        'sent_at' => Carbon::parse($matchedSent['sentDateTime'] ?? now()),
                        'email_failed_at' => null,
                        'email_last_error' => null,
                        'notes' => ($inquiry->notes ? $inquiry->notes . "\n" : '') . "[Email terekonsiliasi dari Sent Items pada " . now()->format('d/m/Y H:i') . "]",
                    ]);

                    $existingMsg = VendorEmailMessage::where('travel_inquiry_id', $inquiry->id)
                        ->where('direction', 'outbound')
                        ->first();
                    if ($existingMsg) {
                        return $existingMsg;
                    }

                    return VendorEmailMessage::create([
                        'travel_inquiry_id' => $inquiry->id,
                        'travel_booking_id' => null,
                        'direction' => 'outbound',
                        'sender_email' => $senderEmail,
                        'recipient_email' => $recipientEmail,
                        'subject' => $matchedSent['subject'] ?? $subject,
                        'body_preview' => Str::limit(strip_tags($htmlContent), 250),
                        'body_html' => $htmlContent,
                        'graph_message_id' => $matchedSent['id'] ?? $inquiry->graph_message_id,
                        'graph_conversation_id' => $matchedSent['conversationId'] ?? $inquiry->graph_conversation_id,
                        'internet_message_id' => $matchedSent['internetMessageId'] ?? ('<rec-' . uniqid() . '@rapidinfrastruktur.com>'),
                        'has_attachments' => false,
                        'matching_status' => 'matched',
                        'sent_or_received_at' => Carbon::parse($matchedSent['sentDateTime'] ?? now()),
                    ]);
                }

                if ($validCandidates->count() > 1) {
                    throw new RuntimeException("Ditemukan {$validCandidates->count()} kandidat email di Sent Items untuk Inquiry #{$inquiry->inquiry_number} yang tidak dapat dibedakan secara meyakinkan. Sistem mempertahankan status untuk pemeriksaan manual guna mencegah duplikasi pengiriman.");
                }
            }
        }

        // 5. Draft-to-Send Idempotency & RFC 5322 Thread Tracking Mechanism
        $headers = [
            ['name' => 'X-EIMS-Inquiry-Number', 'value' => $inquiry->inquiry_number],
            ['name' => 'X-EIMS-Request-Number', 'value' => $travelRequest->request_number],
            ['name' => 'X-EIMS-Service-Category', 'value' => (string) ($category ?? 'legacy')],
        ];

        // RFC 5322 In-Reply-To and References headers for standard Exchange & client threading
        if (!empty($inquiry->internet_message_id)) {
            $headers[] = ['name' => 'In-Reply-To', 'value' => $inquiry->internet_message_id];
            $headers[] = ['name' => 'References', 'value' => $inquiry->internet_message_id];
        }

        $messagePayload = [
            'from' => [
                'emailAddress' => [
                    'address' => $senderEmail,
                    'name' => $senderName,
                ],
            ],
            'sender' => [
                'emailAddress' => [
                    'address' => $senderEmail,
                    'name' => $senderName,
                ],
            ],
            'subject' => $subject,
            'body' => [
                'contentType' => 'html',
                'content' => $htmlContent,
            ],
            'toRecipients' => [
                [
                    'emailAddress' => [
                        'address' => $recipientEmail,
                        'name' => $recipientName,
                    ],
                ],
            ],
            'ccRecipients' => $ccRecipients,
            'internetMessageHeaders' => $headers,
        ];

        // 4a. Create draft message in Microsoft Graph
        $createDraftEndpoint = "https://{$this->graphEndpoint}/v1.0/users/{$senderEmail}/messages";
        $createDraftResponse = Http::withToken($token)
            ->timeout(20)
            ->post($createDraftEndpoint, $messagePayload);

        if (!$createDraftResponse->successful() && $createDraftResponse->status() !== 201) {
            $err = $createDraftResponse->json('error.message') ?: $createDraftResponse->body();
            throw new RuntimeException("Gagal membuat draft inquiry di Microsoft Graph ({$senderEmail}): " . Str::limit($err, 300));
        }

        $draftData = $createDraftResponse->json();
        $draftId = $draftData['id'] ?? null;
        $conversationId = $draftData['conversationId'] ?? $inquiry->graph_conversation_id;
        $internetMessageId = $draftData['internetMessageId'] ?? null;

        if (empty($draftId)) {
            throw new RuntimeException("Microsoft Graph tidak mengembalikan ID draft yang valid untuk Inquiry #{$inquiry->inquiry_number}.");
        }

        // Immediately persist draft ID and conversation ID to travel_inquiries before sending
        $inquiry->update([
            'sender_email' => $senderEmail,
            'recipient_email' => $recipientEmail,
            'graph_message_id' => $draftId,
            'graph_conversation_id' => $conversationId ?: $inquiry->graph_conversation_id,
            'internet_message_id' => $internetMessageId ?: $inquiry->internet_message_id,
        ]);

        // 4b. Send the draft message via Microsoft Graph
        $sendDraftEndpoint = "https://{$this->graphEndpoint}/v1.0/users/{$senderEmail}/messages/{$draftId}/send";
        $sendDraftResponse = Http::withToken($token)
            ->timeout(25)
            ->post($sendDraftEndpoint);

        if (!$sendDraftResponse->successful() && $sendDraftResponse->status() !== 202) {
            $sendErr = $sendDraftResponse->json('error.message') ?: $sendDraftResponse->body();
            $inquiry->update([
                'status' => 'failed',
                'email_failed_at' => now(),
                'email_last_error' => Str::limit("Gagal mengirim draft inquiry: {$sendErr}", 500),
            ]);
            throw new RuntimeException("Gagal mengirim draft inquiry via Graph ({$senderEmail}): " . Str::limit($sendErr, 300));
        }

        $finalConvId = $conversationId ?: $inquiry->graph_conversation_id;
        $finalInternetMsgId = $internetMessageId ?: $inquiry->internet_message_id ?: ("<inq-{$inquiry->inquiry_number}-" . time() . "@rapidinfrastruktur.com>");

        $msgInternetMsgId = $finalInternetMsgId;
        if (VendorEmailMessage::where('internet_message_id', $msgInternetMsgId)->exists()) {
            $msgInternetMsgId = "<inq-{$inquiry->inquiry_number}-" . uniqid() . "@rapidinfrastruktur.com>";
        }

        // 4c. Update inquiry tracking columns on successful delivery
        $inquiry->update([
            'sender_email' => $senderEmail,
            'recipient_email' => $recipientEmail,
            'graph_message_id' => $draftId,
            'graph_conversation_id' => $finalConvId,
            'internet_message_id' => $msgInternetMsgId,
            'status' => $inquiry->status === 'quoted' ? 'quoted' : 'sent',
            'sent_at' => now(),
            'email_failed_at' => null,
            'email_last_error' => null,
        ]);

        // 5. Record communication history
        return VendorEmailMessage::create([
            'travel_inquiry_id' => $inquiry->id,
            'travel_booking_id' => null,
            'direction' => 'outbound',
            'sender_email' => $senderEmail,
            'recipient_email' => $recipientEmail,
            'subject' => $subject,
            'body_preview' => Str::limit(strip_tags($htmlContent), 250),
            'body_html' => $htmlContent,
            'graph_message_id' => $draftId,
            'graph_conversation_id' => $finalConvId,
            'internet_message_id' => $msgInternetMsgId,
            'has_attachments' => false,
            'matching_status' => 'matched',
            'sent_or_received_at' => now(),
        ]);
    }

    /**
     * Send Revision Email to vendor in the same thread using HR/GA HO operational mailbox with requester as CC.
     */
    public function sendRevision(TravelInquiry $inquiry, string $revisionNotes, int $userId): VendorEmailMessage
    {
        $inquiry->loadMissing(['travelRequest.spd.employee', 'travelRequest.creator.employee', 'vendor.categoryContacts']);

        $senderEmail = $this->getHoMailbox();
        $senderName = $this->getHoSenderName();

        $category = $inquiry->service_category;
        $categoryContact = $category ? $inquiry->vendor?->getContactForCategory($category) : null;
        if ($category) {
            $recipientEmail = trim((string) ($categoryContact?->email_to ?? $inquiry->recipient_email));
            if ($recipientEmail === '' || !filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException("Kontak email untuk kategori layanan {$inquiry->category_label} belum diatur atau tidak valid pada Master Vendor.");
            }
            $recipientName = $categoryContact?->pic_name ?: ($inquiry->vendor?->name ?? 'Vendor');
        } else {
            $recipientEmail = trim((string) ($inquiry->recipient_email ?: $inquiry->vendor?->email));
            $recipientName = $inquiry->vendor?->name ?? 'Vendor';
        }

        $internalCc = $this->resolveRequesterCcRecipients($inquiry->travelRequest);
        $ccRecipients = $this->mergeCategoryCcRecipients($internalCc, $categoryContact, $recipientEmail, $senderEmail);

        $subject = "Re: [EIMS] Travel Inquiry {$inquiry->inquiry_number} - Permintaan Revisi Penawaran";
        $htmlContent = "<p>Kepada Yth. <strong>" . e($recipientName) . "</strong>,</p>"
            . "<p>Terkait Travel Inquiry <strong>{$inquiry->inquiry_number}</strong> (Rute: {$inquiry->travelRequest->origin} - {$inquiry->travelRequest->destination}), mohon bantuan untuk melakukan penyesuaian/revisi penawaran harga dengan catatan sebagai berikut:</p>"
            . "<div style='background:#f8fafc; padding:12px; border-left:4px solid #1769aa; margin:16px 0;'>"
            . nl2br(e($revisionNotes))
            . "</div>"
            . "<p>Mohon mengirimkan alternatif penawaran harga yang telah diperbarui dengan membalas (reply) email ini.</p>"
            . "<p>Hormat kami,<br><strong>{$senderName}</strong></p>";

        $token = $this->getAccessToken();

        $messagePayload = [
            'from' => [
                'emailAddress' => ['address' => $senderEmail, 'name' => $senderName],
            ],
            'sender' => [
                'emailAddress' => ['address' => $senderEmail, 'name' => $senderName],
            ],
            'subject' => $subject,
            'body' => [
                'contentType' => 'html',
                'content' => $htmlContent,
            ],
            'toRecipients' => [
                ['emailAddress' => ['address' => $recipientEmail, 'name' => $recipientName]],
            ],
            'ccRecipients' => $ccRecipients,
            'conversationId' => $inquiry->graph_conversation_id,
            'internetMessageHeaders' => [
                ['name' => 'X-EIMS-Inquiry-Number', 'value' => $inquiry->inquiry_number],
            ],
        ];

        $sendMailEndpoint = "https://{$this->graphEndpoint}/v1.0/users/{$senderEmail}/sendMail";
        $sendResponse = Http::withToken($token)->timeout(20)->post($sendMailEndpoint, [
            'message' => $messagePayload,
            'saveToSentItems' => true,
        ]);

        if (!$sendResponse->successful() && $sendResponse->status() !== 202) {
            $err = $sendResponse->json('error.message') ?: $sendResponse->body();
            throw new RuntimeException("Gagal mengirim revisi via Graph sendMail ({$senderEmail}): " . Str::limit($err, 300));
        }

        $graphMessageId = null;
        $conversationId = $inquiry->graph_conversation_id;
        $internetMessageId = "<rev-{$inquiry->inquiry_number}-" . time() . "@rapidinfrastruktur.com>";

        $inquiry->update([
            'status' => 'revision_requested',
            'notes' => ($inquiry->notes ? $inquiry->notes . "\n" : '') . "[Revisi diminta pada " . now()->format('d/m/Y H:i') . "]: " . $revisionNotes,
        ]);

        return VendorEmailMessage::create([
            'travel_inquiry_id' => $inquiry->id,
            'travel_booking_id' => null,
            'direction' => 'outbound',
            'sender_email' => $senderEmail,
            'recipient_email' => $recipientEmail,
            'subject' => $subject,
            'body_preview' => Str::limit($revisionNotes, 200),
            'body_html' => $htmlContent,
            'graph_message_id' => $graphMessageId,
            'graph_conversation_id' => $conversationId,
            'internet_message_id' => $internetMessageId ?: ('<rev-' . uniqid() . '@rapidinfrastruktur.com>'),
            'has_attachments' => false,
            'matching_status' => 'matched',
            'sent_or_received_at' => now(),
        ]);
    }

    /**
     * Send Final Booking Confirmation to vendor by HR/GA HO operational mailbox with requester as CC.
     */
    public function sendFinalBookingConfirmation(TravelBooking $booking, ?string $notes = null, int $userId = 1): VendorEmailMessage
    {
        $booking->loadMissing([
            'travelRequest.spd.employee',
            'travelRequest.creator.employee',
            'travelRequest.passengers',
            'vendor.categoryContacts',
            'services.passengers',
            'services.quotationService.passengers',
            'tickets.passenger',
            'quotationPackage.inquiry',
        ]);

        $inquiry = $booking->quotationPackage?->inquiry;
        $travelRequest = $booking->travelRequest;
        $vendor = $booking->vendor;

        $senderEmail = $this->getHoMailbox();
        $senderName = $this->getHoSenderName();

        // 1. Resolve vendor recipient based on service category contacts with fallback to inquiry recipient or main vendor email
        $category = $booking->service_category;
        $categoryContact = $category ? $vendor?->getContactForCategory($category) : null;
        $recipientEmail = (!empty($categoryContact?->email_to))
            ? $categoryContact->email_to
            : ($inquiry?->recipient_email ?: $vendor?->email);
        $recipientEmail = trim((string) $recipientEmail);

        if ($recipientEmail === '' || !filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Alamat email operasional vendor kosong atau tidak valid.');
        }

        $recipientName = $categoryContact?->pic_name ?: ($vendor?->name ?? 'Rekanan Travel');

        // 2. Resolve CC recipients: merge internal requester CC with vendor category CCs and deduplicate
        $internalCc = $this->resolveRequesterCcRecipients($travelRequest);
        $ccRecipients = $this->mergeCategoryCcRecipients($internalCc, $categoryContact, $recipientEmail, $senderEmail);

        $packageLabel = $booking->quotationPackage?->package_name
            ?? ($booking->booking_type === 'return' ? 'Booking Tiket Pulang Terpisah' : '-');

        $categoryPart = $booking->service_category ? " ({$booking->category_label})" : '';
        $subject = "[EIMS] Final Booking Confirmation {$booking->booking_number}{$categoryPart}"
            . ($inquiry?->inquiry_number ? " - Ref Inquiry {$inquiry->inquiry_number}" : '');

        $confirmationViewData = $this->prepareFinalBookingConfirmationViewData($booking);

        $htmlContent = view('emails.travel.final-booking-confirmation', [
            'booking' => $booking,
            'inquiry' => $inquiry,
            'vendor' => $vendor,
            'senderName' => $senderName,
            'packageLabel' => $packageLabel,
            'passengerEntries' => $confirmationViewData['passengerEntries'],
            'sharedServices' => $confirmationViewData['sharedServices'],
            'unmappedServices' => $confirmationViewData['unmappedServices'],
            'notes' => $notes,
        ])->render();

        // 3. Persistent Idempotency Check: prevent duplicate outbound confirmation email
        $existingSentMessage = VendorEmailMessage::where('travel_booking_id', $booking->id)
            ->where('direction', 'outbound')
            ->where('subject', 'LIKE', '%Final Booking Confirmation%')
            ->first();

        if ($existingSentMessage) {
            if ($booking->graph_draft_message_id) {
                $booking->update(['graph_draft_message_id' => null]);
            }
            return $existingSentMessage;
        }

        // 4. Draft-to-Send Idempotency & Safe Retry Mechanism
        $token = $this->getAccessToken();
        $draftId = $booking->graph_draft_message_id;

        $headers = [
            ['name' => 'X-EIMS-Booking-Number', 'value' => $booking->booking_number],
            ['name' => 'X-EIMS-Inquiry-Number', 'value' => (string) $inquiry?->inquiry_number],
            ['name' => 'X-EIMS-Service-Category', 'value' => (string) ($booking->service_category ?? 'legacy')],
        ];

        $messagePayload = [
            'from' => [
                'emailAddress' => ['address' => $senderEmail, 'name' => $senderName],
            ],
            'sender' => [
                'emailAddress' => ['address' => $senderEmail, 'name' => $senderName],
            ],
            'subject' => $subject,
            'body' => [
                'contentType' => 'html',
                'content' => $htmlContent,
            ],
            'toRecipients' => [
                ['emailAddress' => ['address' => $recipientEmail, 'name' => $recipientName]],
            ],
            'ccRecipients' => $ccRecipients,
            'internetMessageHeaders' => $headers,
        ];

        if (!empty($draftId)) {
            // RETRY: Check if draft message is still available on Microsoft Graph
            $checkDraftEndpoint = "https://{$this->graphEndpoint}/v1.0/users/{$senderEmail}/messages/{$draftId}";
            $checkDraftResponse = Http::withToken($token)->timeout(15)->get($checkDraftEndpoint);

            if ($checkDraftResponse->successful()) {
                // Draft still present in Drafts folder -> proceed to send it
                $draftData = $checkDraftResponse->json();
                $categoryConvId = $draftData['conversationId'] ?? $booking->graph_conversation_id;
            } else {
                // Draft NOT found (404/deleted/already sent). Check Sent Items with strict multi-criteria reconciliation.
                $sentItemsEndpoint = "https://{$this->graphEndpoint}/v1.0/users/{$senderEmail}/mailFolders/sentitems/messages"
                    . "?\$filter=contains(subject,'{$booking->booking_number}')"
                    . "&\$select=id,conversationId,subject,sentDateTime,internetMessageId,toRecipients"
                    . "&\$top=10";

                $sentItemsResponse = Http::withToken($token)->timeout(15)->get($sentItemsEndpoint);

                if ($sentItemsResponse->successful()) {
                    $sentMessages = $sentItemsResponse->json('value') ?? [];

                    // Timestamp boundaries based on draft update timestamp with clock skew tolerance
                    $minSentAt = ($booking->updated_at ?? now())->copy()->subMinutes(30);
                    $maxSentAt = now()->addMinutes(15);
                    $expectedSubjectPrefix = "[EIMS] Final Booking Confirmation {$booking->booking_number}";
                    $targetRecipient = strtolower(trim((string) $recipientEmail));
                    $expectedConvId = trim((string) $booking->graph_conversation_id);

                    $validCandidates = collect($sentMessages)->filter(function ($msg) use (
                        $booking,
                        $expectedSubjectPrefix,
                        $targetRecipient,
                        $expectedConvId,
                        $minSentAt,
                        $maxSentAt
                    ) {
                        // 1. Subject pattern must match actual outbound final booking confirmation
                        $msgSubject = trim((string) ($msg['subject'] ?? ''));
                        if (stripos($msgSubject, $expectedSubjectPrefix) === false) {
                            return false;
                        }

                        // 2. Exact category booking number with suffix (FLT, HTL, TRN, OTH)
                        if (stripos($msgSubject, $booking->booking_number) === false) {
                            return false;
                        }

                        // 3. toRecipients must contain category vendor operational email
                        $toRecipients = collect($msg['toRecipients'] ?? [])
                            ->map(fn ($r) => strtolower(trim((string) ($r['emailAddress']['address'] ?? ''))))
                            ->filter()
                            ->all();
                        if (!in_array($targetRecipient, $toRecipients, true)) {
                            return false;
                        }

                        // 4. sentDateTime must be within reasonable relevance window
                        if (empty($msg['sentDateTime'])) {
                            return false;
                        }
                        $sentAt = Carbon::parse($msg['sentDateTime']);
                        if ($sentAt->lt($minSentAt) || $sentAt->gt($maxSentAt)) {
                            return false;
                        }

                        // 5. conversationId must match if already established and valid on booking
                        if ($expectedConvId !== '' && !str_starts_with($expectedConvId, 'conv_')) {
                            $msgConvId = trim((string) ($msg['conversationId'] ?? ''));
                            if ($msgConvId !== '' && $msgConvId !== $expectedConvId) {
                                return false;
                            }
                        }

                        return true;
                    });

                    if ($validCandidates->count() === 1) {
                        $matchedSent = $validCandidates->first();

                        // Email was indeed sent by Exchange in previous attempt: reconcile without duplicate send
                        $booking->update([
                            'graph_draft_message_id' => null,
                            'graph_conversation_id' => $matchedSent['conversationId'] ?? $booking->graph_conversation_id,
                            'status' => 'confirmed',
                            'confirmed_at' => now(),
                            'confirmed_by' => $userId,
                            'notes' => ($booking->notes ? $booking->notes . "\n" : '') . "[Final Confirmation terekonsiliasi dari Sent Items pada " . now()->format('d/m/Y H:i') . "]",
                        ]);

                        return VendorEmailMessage::create([
                            'travel_inquiry_id' => $inquiry?->id,
                            'travel_booking_id' => $booking->id,
                            'direction' => 'outbound',
                            'sender_email' => $senderEmail,
                            'recipient_email' => $recipientEmail,
                            'subject' => $matchedSent['subject'] ?? $subject,
                            'body_preview' => "Final Booking Confirmation {$booking->booking_number}" . ($booking->service_category ? " ({$booking->category_label})" : ''),
                            'body_html' => $htmlContent,
                            'graph_message_id' => $matchedSent['id'] ?? null,
                            'graph_conversation_id' => $matchedSent['conversationId'] ?? $booking->graph_conversation_id,
                            'internet_message_id' => $matchedSent['internetMessageId'] ?? ('<bkg-' . uniqid() . '@rapidinfrastruktur.com>'),
                            'has_attachments' => false,
                            'matching_status' => 'matched',
                            'sent_or_received_at' => Carbon::parse($matchedSent['sentDateTime'] ?? now()),
                        ]);
                    }

                    if ($validCandidates->count() > 1) {
                        throw new RuntimeException("Ditemukan {$validCandidates->count()} kandidat email di Sent Items untuk Booking #{$booking->booking_number} yang tidak dapat dibedakan secara meyakinkan. Sistem mempertahankan status pending untuk rekonsiliasi manual guna mencegah duplikasi pengiriman.");
                    }
                }

                // If not found in Sent Items or criteria not met, condition is pending/ambiguous: halt to prevent duplicate dispatch
                throw new RuntimeException("Status pengiriman sebelumnya untuk Booking #{$booking->booking_number} belum dapat dipastikan (Draft {$draftId} tidak ditemukan dan tidak terdeteksi di Sent Items dengan kriteria yang valid). Sistem mempertahankan status pending untuk rekonsiliasi manual guna mencegah pengiriman duplikat.");
            }
        } else {
            // FIRST DISPATCH: Create actual draft message in Microsoft Graph
            $createDraftEndpoint = "https://{$this->graphEndpoint}/v1.0/users/{$senderEmail}/messages";
            $createResponse = Http::withToken($token)->timeout(20)->post($createDraftEndpoint, $messagePayload);

            if (!$createResponse->successful() && $createResponse->status() !== 201) {
                $err = $createResponse->json('error.message') ?: $createResponse->body();
                throw new RuntimeException("Gagal membuat draft konfirmasi booking di Microsoft Graph ({$senderEmail}): " . Str::limit($err, 300));
            }

            $draftData = $createResponse->json();
            $draftId = $draftData['id'] ?? null;
            $categoryConvId = $draftData['conversationId'] ?? null;

            if (empty($draftId)) {
                throw new RuntimeException("Microsoft Graph tidak mengembalikan ID draft yang valid untuk Booking #{$booking->booking_number}.");
            }

            // Immediately persist actual draft message ID and conversation ID to travel_bookings
            $booking->update([
                'graph_draft_message_id' => $draftId,
                'graph_conversation_id' => $categoryConvId ?: $booking->graph_conversation_id,
            ]);
            $booking->graph_draft_message_id = $draftId;
            $booking->graph_conversation_id = $categoryConvId ?: $booking->graph_conversation_id;
        }

        // Send the actual draft message via Graph API
        $draftSendEndpoint = "https://{$this->graphEndpoint}/v1.0/users/{$senderEmail}/messages/{$draftId}/send";
        $sendResponse = Http::withToken($token)->timeout(25)->post($draftSendEndpoint);

        if (!$sendResponse->successful() && $sendResponse->status() !== 202) {
            $err = $sendResponse->json('error.message') ?: $sendResponse->body();
            throw new RuntimeException("Gagal mengirim draft booking confirmation via Graph API ({$senderEmail}): " . Str::limit($err, 300));
        }

        $internetMessageId = "<bkg-{$booking->booking_number}-" . time() . "@rapidinfrastruktur.com>";

        // On confirmed send: clear draft message ID and confirm booking
        $booking->update([
            'graph_draft_message_id' => null,
            'status' => 'confirmed',
            'confirmed_at' => now(),
            'confirmed_by' => $userId,
            'notes' => ($booking->notes ? $booking->notes . "\n" : '') . "[Final Confirmation dikirim ke vendor pada " . now()->format('d/m/Y H:i') . "]",
        ]);

        return VendorEmailMessage::create([
            'travel_inquiry_id' => $inquiry?->id,
            'travel_booking_id' => $booking->id,
            'direction' => 'outbound',
            'sender_email' => $senderEmail,
            'recipient_email' => $recipientEmail,
            'subject' => $subject,
            'body_preview' => "Final Booking Confirmation {$booking->booking_number}" . ($booking->service_category ? " ({$booking->category_label})" : ''),
            'body_html' => $htmlContent,
            'graph_message_id' => $draftId,
            'graph_conversation_id' => $booking->graph_conversation_id,
            'internet_message_id' => $internetMessageId,
            'has_attachments' => false,
            'matching_status' => 'matched',
            'sent_or_received_at' => now(),
        ]);
    }

    /**
     * Assemble structured passenger-centric and shared-service view data for Final Booking Confirmation emails.
     *
     * Strictly resolves routes & schedules from TravelRequestPassenger or service schedule columns
     * without falling back to TravelRequest header attributes.
     *
     * @return array{passengerEntries: array<int, array<string, mixed>>, sharedServices: array<int, array<string, mixed>>, unmappedServices: array<int, TravelBookingService>}
     */
    protected function prepareFinalBookingConfirmationViewData(TravelBooking $booking): array
    {
        $isReturnBooking = $booking->booking_type === 'return';

        $formatCost = static function (float $amount) use ($isReturnBooking): string {
            if ($isReturnBooking && $amount <= 0) {
                return 'Belum ditetapkan';
            }

            return 'Rp ' . number_format($amount, 0, ',', '.');
        };

        $formatDate = static function ($date): ?string {
            if (!$date) {
                return null;
            }

            return Carbon::parse($date)->locale('id')->translatedFormat('d F Y');
        };

        $resolvePassengerMeta = static function ($pax, ?string $serviceRouteHint = null) use ($isReturnBooking, $formatDate): array {
            $nik = $pax->id_card_number
                ? strtoupper($pax->id_card_type ?? 'KTP') . ' ' . $pax->id_card_number
                : 'Belum tersedia';

            if ($isReturnBooking) {
                if (!empty($serviceRouteHint)) {
                    $route = $serviceRouteHint;
                } elseif (!empty($pax->origin) && !empty($pax->destination)) {
                    $route = "{$pax->destination} → {$pax->origin}";
                } else {
                    $route = 'Belum tersedia';
                }
                $ticketPlan = 'Return (Tiket Pulang)';
            } else {
                $route = (!empty($pax->origin) && !empty($pax->destination))
                    ? "{$pax->origin} → {$pax->destination}"
                    : 'Belum tersedia';
                $ticketPlan = match ($pax->ticket_booking_plan) {
                    'one_way' => 'One Way',
                    'pp' => 'PP',
                    default => 'Belum tersedia',
                };
            }

            return [
                'id' => $pax->id,
                'name' => $pax->passenger_name,
                'nik' => $nik,
                'place_of_birth' => trim((string) ($pax->place_of_birth ?? '')) !== ''
                    ? trim((string) $pax->place_of_birth)
                    : '-',
                'date_of_birth' => $pax->date_of_birth
                    ? Carbon::parse($pax->date_of_birth)->locale('id')->translatedFormat('d M Y')
                    : '-',
                'route' => $route,
                'return_route' => (!empty($pax->origin) && !empty($pax->destination))
                    ? "{$pax->destination} → {$pax->origin}"
                    : 'Belum tersedia',
                'ticket_plan' => $ticketPlan,
                'dep_date' => $formatDate($pax->departure_date),
                'dep_time' => $pax->departure_time_window,
                'ret_date' => $formatDate($pax->return_date),
                'ret_time' => $pax->return_time_window,
                'is_pp' => ($pax->ticket_booking_plan ?? 'pp') !== 'one_way',
                'total_cost' => 0.0,
                'total_cost_label' => null,
                'services' => [],
            ];
        };

        $formatServiceSchedule = static function ($svc, ?array $paxMeta = null, ?string $effectiveSegment = null) use ($isReturnBooking, $formatDate): string {
            $qSvc = $svc->quotationService;
            $svcDate = $formatDate($svc->service_date ?? $qSvc?->service_date);
            $svcEndDate = $formatDate($svc->service_end_date ?? $qSvc?->service_end_date);
            $svcTime = $svc->service_time ?? $qSvc?->service_time;

            if ($svc->service_type === 'hotel') {
                $checkIn = $svcDate ?: 'Belum tersedia';
                $checkOut = $svcEndDate ?: 'Belum tersedia';

                return "Check-In: {$checkIn} s/d Check-Out: {$checkOut}";
            }

            if (!$svc->isIndividualServiceType()) {
                $parts = [];
                if ($svcDate) {
                    $parts[] = $svcEndDate ? "{$svcDate} s/d {$svcEndDate}" : $svcDate;
                }
                if ($svcTime) {
                    $parts[] = "({$svcTime})";
                }

                return !empty($parts) ? implode(' ', $parts) : 'Belum tersedia';
            }

            if ($isReturnBooking || $effectiveSegment === 'return') {
                $retDate = $isReturnBooking
                    ? ($svcDate ?? ($paxMeta['ret_date'] ?? null))
                    : ($paxMeta['ret_date'] ?? $svcDate);
                if (!$retDate) {
                    return 'Belum tersedia';
                }

                $retTime = $svcTime ?: ($paxMeta['ret_time'] ?? null);

                return $retTime ? "{$retDate} ({$retTime})" : $retDate;
            }

            if ($effectiveSegment === 'departure') {
                $depDate = $paxMeta['dep_date'] ?? $svcDate;
                if (!$depDate) {
                    return 'Belum tersedia';
                }

                $depTime = $svcTime ?: ($paxMeta['dep_time'] ?? null);

                return $depTime ? "{$depDate} ({$depTime})" : $depDate;
            }

            if ($paxMeta) {
                $depDate = $paxMeta['dep_date'] ?? null;
                $depStr = $depDate ? ($depDate . (!empty($paxMeta['dep_time']) ? " ({$paxMeta['dep_time']})" : '')) : 'Belum tersedia';

                if (!empty($paxMeta['is_pp'])) {
                    $retDate = $paxMeta['ret_date'] ?? null;
                    $retStr = $retDate ? ($retDate . (!empty($paxMeta['ret_time']) ? " ({$paxMeta['ret_time']})" : '')) : 'Belum tersedia';
                    $schedule = "Berangkat: {$depStr} | Kembali: {$retStr}";
                } else {
                    $schedule = $depStr;
                }

                if ($svcTime && strcasecmp(trim((string) $svcTime), trim((string) ($paxMeta['dep_time'] ?? ''))) !== 0) {
                    $schedule .= " ({$svcTime})";
                }

                return $schedule;
            }

            return $svcDate ? ($svcTime ? "{$svcDate} ({$svcTime})" : $svcDate) : 'Belum tersedia';
        };

        $resolvedServices = $booking->services->map(function ($svc) {
            $pax = $svc->passengers->isNotEmpty()
                ? $svc->passengers
                : ($svc->quotationService?->passengers ?? collect());

            return [
                'service' => $svc,
                'passengers' => $pax,
            ];
        });

        $hasMappedServices = $resolvedServices->contains(fn ($row) => $row['passengers']->isNotEmpty());

        if (!$hasMappedServices && !$isReturnBooking) {
            $legacyEntries = [];
            foreach ($booking->travelRequest?->passengers ?? [] as $pax) {
                $legacyEntries[] = $resolvePassengerMeta($pax);
            }

            return [
                'passengerEntries' => $legacyEntries,
                'sharedServices' => [],
                'unmappedServices' => $booking->services->all(),
            ];
        }

        $passengerEntriesById = [];
        $sharedServices = [];
        $unmappedServices = [];

        foreach ($resolvedServices as $row) {
            $svc = $row['service'];
            $paxList = $row['passengers'];
            $svcDetails = $svc->service_details ?? $svc->quotationService?->service_details;

            if ($paxList->isEmpty()) {
                $unmappedServices[] = $svc;
                continue;
            }

            $routeHint = null;
            if ($isReturnBooking && is_string($svcDetails) && str_starts_with($svcDetails, 'Rute Pulang: ')) {
                $routeHint = str_replace('->', '→', trim(substr($svcDetails, strlen('Rute Pulang: '))));
            }

            foreach ($paxList as $pax) {
                if (!isset($passengerEntriesById[$pax->id])) {
                    $passengerEntriesById[$pax->id] = $resolvePassengerMeta($pax, $routeHint);
                }
            }

            if ($paxList->count() === 1 && $svc->isIndividualServiceType()) {
                $targetPax = $paxList->first();
                $paxMeta = $passengerEntriesById[$targetPax->id];
                $effectiveSegment = $isReturnBooking
                    ? 'return'
                    : ($svc->trip_segment ?? $svc->quotationService?->trip_segment);
                $segmentLabel = match ($effectiveSegment) {
                    'return' => 'Return (Kepulangan)',
                    'departure' => 'Departure (Keberangkatan)',
                    default => null,
                };
                $segmentRoute = match ($effectiveSegment) {
                    'return' => $routeHint ?: ($paxMeta['return_route'] ?? 'Belum tersedia'),
                    'departure' => $paxMeta['route'] ?? 'Belum tersedia',
                    default => null,
                };
                $flightNumber = $svc->flight_number ?? $svc->quotationService?->flight_number;

                $passengerEntriesById[$targetPax->id]['services'][] = [
                    'name' => $svc->service_name,
                    'segment' => $effectiveSegment,
                    'segment_label' => $segmentLabel,
                    'flight_number' => $flightNumber,
                    'route' => $segmentRoute,
                    'details' => $svcDetails,
                    'schedule' => $formatServiceSchedule($svc, $paxMeta, $effectiveSegment),
                    'cost_label' => $formatCost((float) $svc->actual_cost),
                    'cost_numeric' => (float) $svc->actual_cost,
                ];
            } else {
                $sharedServices[] = [
                    'name' => $svc->service_name,
                    'details' => $svcDetails,
                    'schedule' => $formatServiceSchedule($svc),
                    'cost_label' => $formatCost((float) $svc->actual_cost),
                    'passenger_names' => $paxList->pluck('passenger_name')->join(', ', ' dan '),
                ];
            }
        }

        // Sort segments deterministically (departure before return) and compute per-passenger subtotal
        foreach ($passengerEntriesById as $paxId => $entry) {
            if (!empty($entry['services'])) {
                usort(
                    $entry['services'],
                    static fn (array $a, array $b): int => (($a['segment'] ?? '') === 'return' ? 1 : 0) <=> (($b['segment'] ?? '') === 'return' ? 1 : 0)
                );
                $totalCost = array_reduce(
                    $entry['services'],
                    static fn (float $sum, array $item): float => $sum + (float) ($item['cost_numeric'] ?? 0),
                    0.0
                );
                $entry['total_cost'] = $totalCost;
                $entry['total_cost_label'] = $formatCost($totalCost);
                $passengerEntriesById[$paxId] = $entry;
            }
        }

        // If a return booking only has ticket passengers without mapped booking services (legacy edge case)
        if ($isReturnBooking && empty($passengerEntriesById) && $booking->tickets->isNotEmpty()) {
            foreach ($booking->tickets->pluck('passenger')->filter()->unique('id') as $ticketPax) {
                $passengerEntriesById[$ticketPax->id] = $resolvePassengerMeta($ticketPax);
            }
        }

        return [
            'passengerEntries' => array_values($passengerEntriesById),
            'sharedServices' => $sharedServices,
            'unmappedServices' => $unmappedServices,
        ];
    }

    /**
     * Send internal notification email to Mia within the same Outlook conversation thread as the vendor's reply.
     *
     * Uses Microsoft Graph action endpoint:
     * POST /users/{mailbox}/messages/{vendorMessageId}/reply
     *
     * Ensures:
     * - Only requires Mail.Send (does not require Mail.ReadWrite permissions on Exchange).
     * - Vendor NEVER receives this notification (toRecipients is strictly overridden to Mia only, CC/BCC cleared).
     * - Inherits parent conversationId & thread-index so Outlook groups both into ONE conversation.
     * - Idempotency: checks persistent database record before sending to prevent duplicate notifications.
     */
    public function sendInboundThreadNotification(TravelInquiry $inquiry, VendorEmailMessage $vendorMessage): ?VendorEmailMessage
    {
        // 1. Guard conditions
        if ($vendorMessage->direction !== 'inbound') {
            return null;
        }

        if (empty($vendorMessage->graph_message_id)) {
            Log::warning("Inbound Thread Notification: Message {$vendorMessage->id} lacks graph_message_id.");
            return null;
        }

        if ($inquiry->status === 'cancelled') {
            return null;
        }

        $hoMailbox = $this->getHoMailbox();

        // 2. Persistent Idempotency Check:
        // Do not send if an internal notification was already sent in reply to this inbound message
        $alreadyNotified = VendorEmailMessage::where('travel_inquiry_id', $inquiry->id)
            ->where('direction', 'outbound')
            ->where('recipient_email', $hoMailbox)
            ->where('in_reply_to', $vendorMessage->internet_message_id)
            ->exists();

        if ($alreadyNotified) {
            Log::info("Inbound Thread Notification: Notifikasi sudah pernah dikirim untuk inbound message {$vendorMessage->id} ({$inquiry->inquiry_number}).");
            return null;
        }

        // 3. Prepare URLs and HTML Content
        $reviewUrl = $inquiry->quotations()->exists()
            ? route('travel.quotations.review', $inquiry)
            : route('travel.inquiries.show', $inquiry);
        $revisionUrl = route('travel.inquiries.show', ['inquiry' => $inquiry, 'action' => 'revision']);
        $cancelUrl = route('travel.inquiries.show', ['inquiry' => $inquiry, 'action' => 'cancel']);

        $inquiry->loadMissing(['travelRequest.project', 'vendor']);

        $htmlContent = view('emails.travel.inbound-thread-notification', [
            'inquiry' => $inquiry,
            'vendorMessage' => $vendorMessage,
            'hoMailbox' => $hoMailbox,
            'reviewUrl' => $reviewUrl,
            'revisionUrl' => $revisionUrl,
            'cancelUrl' => $cancelUrl,
        ])->render();

        $token = $this->getAccessToken();
        $senderMailbox = $vendorMessage->recipient_email ?: $hoMailbox;

        $subject = $vendorMessage->subject
            ? (str_starts_with(strtoupper($vendorMessage->subject), 'RE:') ? $vendorMessage->subject : "Re: {$vendorMessage->subject}")
            : "Re: {$inquiry->inquiry_number}";

        // Send Reply via Microsoft Graph action endpoint
        // By passing 'message.toRecipients' strictly set to Mia, Graph replies into the exact same thread
        // while routing the email exclusively to Mia and excluding the vendor.
        $replyEndpoint = "https://{$this->graphEndpoint}/v1.0/users/{$senderMailbox}/messages/{$vendorMessage->graph_message_id}/reply";

        $replyPayload = [
            'message' => [
                'toRecipients' => [
                    [
                        'emailAddress' => [
                            'address' => $hoMailbox,
                            'name' => $this->getHoSenderName(),
                        ],
                    ],
                ],
                'ccRecipients' => [],
                'bccRecipients' => [],
                'body' => [
                    'contentType' => 'HTML',
                    'content' => $htmlContent,
                ],
            ],
            'comment' => '',
        ];

        $replyResponse = Http::withToken($token)->timeout(25)->post($replyEndpoint, $replyPayload);

        if (!$replyResponse->successful() && $replyResponse->status() !== 202) {
            $err = $replyResponse->json('error.message') ?: $replyResponse->body();
            Log::error("Inbound Thread Notification: Gagal mengirim reply ({$vendorMessage->graph_message_id}): " . Str::limit($err, 250));
            return null;
        }

        // Record outbound notification in vendor_email_messages for persistent idempotency and audit trail
        return VendorEmailMessage::create([
            'travel_inquiry_id' => $inquiry->id,
            'travel_booking_id' => $vendorMessage->travel_booking_id,
            'direction' => 'outbound',
            'sender_email' => $hoMailbox,
            'recipient_email' => $hoMailbox,
            'subject' => $subject,
            'body_preview' => Str::limit(strip_tags($htmlContent), 250),
            'body_html' => $htmlContent,
            'body_text' => strip_tags($htmlContent),
            'graph_message_id' => null,
            'graph_conversation_id' => $vendorMessage->graph_conversation_id,
            'internet_message_id' => '<notif-inq-' . $inquiry->inquiry_number . '-' . time() . '@rapidinfrastruktur.com>',
            'in_reply_to' => $vendorMessage->internet_message_id,
            'has_attachments' => false,
            'matching_status' => 'matched',
            'manual_review_notes' => 'Notifikasi internal terkirim ke Mia dalam conversation thread Outlook yang sama.',
            'sent_or_received_at' => now(),
        ]);
    }

    /**
     * Targeted Active-Thread Polling: Check mailboxes of employees with active inquiries.
     *
     * Rules:
     * - Only queries mailboxes associated with active inquiries.
     * - Only matches emails in the specific thread (conversationId) or containing inquiry/booking number.
     * - NEVER scrapes global inbox.
     * - Detects duplicates via internet_message_id / graph_message_id.
     * - Validates vendor sender, flags unknown as 'needs_manual_review'.
     * - Downloads attachments to private storage.
     */
    public function pollActiveInquiries(?int $specificInquiryId = null): array
    {
        $query = TravelInquiry::with([
            'travelRequest.spd.employee',
            'travelRequest.spds.employee',
            'travelRequest.creator.employee',
            'travelRequest.bookings',
            'vendor.categoryContacts',
        ]);

        if ($specificInquiryId) {
            // Specific inquiry lookup: check without general status filter restriction
            $query->where('id', $specificInquiryId)->whereHas('travelRequest');
        } else {
            // Background polling monitors:
            // 1. Inquiries in quotation stages (sent, queued, vendor_replied, revision_requested, needs_manual_review, quoted)
            // 2. Inquiries whose travel request has bookings in status 'confirmed' (awaiting e-tickets / vouchers from vendor)
            $query->where(function ($q) {
                $q->whereIn('status', [
                    'sent',
                    'queued',
                    'vendor_replied',
                    'revision_requested',
                    'needs_manual_review',
                    'quoted',
                ])->orWhereHas('travelRequest.bookings', function ($b) {
                    $b->where('status', 'confirmed');
                });
            })->whereHas('travelRequest');
        }

        $activeInquiries = $query->get();

        if ($activeInquiries->isEmpty()) {
            return [
                'checked_mailboxes' => 0,
                'new_messages' => 0,
                'attachments_saved' => 0,
            ];
        }

        // Standardize sender_email to HR/GA HO operational mailbox if empty
        $hoMailbox = $this->getHoMailbox();
        foreach ($activeInquiries as $inquiry) {
            if (empty($inquiry->sender_email)) {
                $inquiry->update(['sender_email' => $hoMailbox]);
                $inquiry->sender_email = $hoMailbox;
            }
        }

        $inquiriesByMailbox = $activeInquiries
            ->filter(fn ($inq) => !empty($inq->sender_email) && filter_var($inq->sender_email, FILTER_VALIDATE_EMAIL))
            ->groupBy('sender_email');

        if ($inquiriesByMailbox->isEmpty()) {
            return [
                'checked_mailboxes' => 0,
                'new_messages' => 0,
                'attachments_saved' => 0,
            ];
        }

        $token = $this->getAccessToken();
        $checkedMailboxesCount = 0;
        $newMessagesCount = 0;
        $attachmentsSavedCount = 0;
        $errorsCount = 0;
        $errorDetails = [];

        foreach ($inquiriesByMailbox as $senderMailbox => $inquiries) {
            $senderMailbox = trim((string) $senderMailbox);
            if ($senderMailbox === '' || !filter_var($senderMailbox, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            $checkedMailboxesCount++;

            // Earliest sent date formatted as UTC Y-m-d\TH:i:s\Z to prevent OData bad request
            $minSentAt = $inquiries->min('sent_at') ?: now()->subDays(7);
            $filterDate = Carbon::parse($minSentAt)->utc()->format('Y-m-d\TH:i:s\Z');

            // Build targeted query: fetch messages received since inquiry was sent
            $endpoint = "https://{$this->graphEndpoint}/v1.0/users/{$senderMailbox}/mailFolders/inbox/messages"
                . "?\$filter=receivedDateTime ge {$filterDate}"
                . "&\$select=id,conversationId,internetMessageId,subject,from,sender,toRecipients,receivedDateTime,body,bodyPreview,hasAttachments"
                . "&\$top=30";

            $pageCount = 0;
            $maxPages = 5;

            while ($endpoint && $pageCount < $maxPages) {
                $pageCount++;
                $response = Http::withToken($token)->timeout(20)->get($endpoint);

                if (!$response->successful()) {
                    $errorsCount++;
                    $status = $response->status();
                    $errCode = $response->json('error.code') ?? "HTTP_{$status}";
                    $errMsg = $response->json('error.message') ?? Str::limit($response->body(), 200);
                    $errorDetails[] = "Inbox {$senderMailbox} (HTTP {$status} - {$errCode}): {$errMsg}";
                    Log::error("Microsoft Graph Inbound Poll: Gagal membaca inbox {$senderMailbox} (HTTP {$status} - {$errCode}): {$errMsg}");
                    break;
                }

                $responseData = $response->json();
                $messages = $responseData['value'] ?? [];
                $endpoint = $responseData['@odata.nextLink'] ?? null;

                foreach ($messages as $msg) {
                    $graphMsgId = $msg['id'] ?? null;
                    $conversationId = $msg['conversationId'] ?? null;
                    $internetMsgId = $msg['internetMessageId'] ?? null;
                    $fromAddress = strtolower(trim((string) ($msg['from']['emailAddress']['address'] ?? '')));

                    // 1. Skip if message was sent by the operational mailbox itself (outbound loop)
                    if ($fromAddress === strtolower($senderMailbox)) {
                        continue;
                    }

                    // 2. Prevent duplicate processing (idempotency)
                    if ($internetMsgId && VendorEmailMessage::where('internet_message_id', $internetMsgId)->exists()) {
                        continue;
                    }
                    if ($graphMsgId && VendorEmailMessage::where('graph_message_id', $graphMsgId)->exists()) {
                        continue;
                    }

                    // 3. Matching Hierarchy
                    $matchedBooking = null;
                    $matchedInquiry = null;

                    // LEVEL 1: Exact Thread Matching by conversationId against TravelBooking
                    if ($conversationId) {
                        $matchedBooking = TravelBooking::with(['vendor.categoryContacts', 'travelRequest.inquiries', 'travelRequest.bookings', 'quotationPackage.inquiry'])
                            ->where('graph_conversation_id', $conversationId)
                            ->first();

                        if ($matchedBooking) {
                            $matchedInquiry = $matchedBooking->quotationPackage?->inquiry
                                ?? ($matchedBooking->service_category
                                    ? $matchedBooking->travelRequest?->inquiries?->first(fn ($i) => $i->service_category === $matchedBooking->service_category)
                                    : null)
                                ?? $matchedBooking->travelRequest?->inquiries?->sortByDesc('id')->first();
                        } else {
                            // If not matched to booking, check inquiry's graph_conversation_id
                            $matchedInquiry = $inquiries->firstWhere('graph_conversation_id', $conversationId);
                            if (!$matchedInquiry) {
                                $matchedInquiry = TravelInquiry::with(['vendor.categoryContacts', 'travelRequest.bookings'])
                                    ->where('graph_conversation_id', $conversationId)
                                    ->first();
                            }
                        }
                    }

                    $subject = (string) ($msg['subject'] ?? '');
                    $preview = (string) ($msg['bodyPreview'] ?? '');
                    $bodyContent = (string) ($msg['body']['content'] ?? '');
                    $searchContent = $preview . ' ' . strip_tags($bodyContent);

                    // LEVEL 2: Regex Booking Number Matching from Subject or Body
                    if (!$matchedBooking) {
                        if (preg_match('/\b(BKG-\d{6}-\d{4}(?:-(?:FLT|HTL|TRN|OTH))?)\b/i', $subject . ' ' . $searchContent, $bkgMatches)) {
                            $bkgNumber = strtoupper($bkgMatches[1]);
                            $matchedBooking = TravelBooking::with(['vendor.categoryContacts', 'travelRequest.inquiries', 'travelRequest.bookings', 'quotationPackage.inquiry'])
                                ->where('booking_number', $bkgNumber)
                                ->first();

                            if ($matchedBooking && !$matchedInquiry) {
                                $matchedInquiry = $matchedBooking->quotationPackage?->inquiry
                                    ?? ($matchedBooking->service_category
                                        ? $matchedBooking->travelRequest?->inquiries?->first(fn ($i) => $i->service_category === $matchedBooking->service_category)
                                        : null)
                                    ?? $matchedBooking->travelRequest?->inquiries?->sortByDesc('id')->first()
                                    ?? TravelInquiry::with(['vendor.categoryContacts', 'travelRequest.bookings'])->where('travel_request_id', $matchedBooking->travel_request_id)->latest('id')->first();
                            }
                        }
                    }

                    // Inquiry Matching (if not yet matched via booking)
                    if (!$matchedInquiry) {
                        // Extract Inquiry Number from subject first, then from body
                        $extractedInquiryNumber = null;
                        if (preg_match('/\b(INQ-[A-Za-z0-9\-]+)\b/i', $subject, $matches)) {
                            $extractedInquiryNumber = strtoupper($matches[1]);
                        } elseif (preg_match('/\b(INQ-[A-Za-z0-9\-]+)\b/i', $searchContent, $matches)) {
                            $extractedInquiryNumber = strtoupper($matches[1]);
                        }

                        if ($extractedInquiryNumber) {
                            $matchedInquiry = $inquiries->first(fn ($inq) => strcasecmp($inq->inquiry_number, $extractedInquiryNumber) === 0);
                            if (!$matchedInquiry) {
                                $matchedInquiry = TravelInquiry::with(['vendor.categoryContacts', 'travelRequest.bookings'])
                                    ->where('inquiry_number', $extractedInquiryNumber)
                                    ->first();
                            }
                        }

                        if (!$matchedInquiry) {
                            foreach ($inquiries as $inq) {
                                if (stripos($subject, $inq->inquiry_number) !== false || stripos($searchContent, $inq->inquiry_number) !== false) {
                                    $matchedInquiry = $inq;
                                    break;
                                }
                                if ($inq->travelRequest && $inq->travelRequest->bookings) {
                                    foreach ($inq->travelRequest->bookings as $bkg) {
                                        if (!empty($bkg->booking_number) && (stripos($subject, $bkg->booking_number) !== false || stripos($searchContent, $bkg->booking_number) !== false)) {
                                            $matchedInquiry = $inq;
                                            $matchedBooking = $bkg;
                                            break 2;
                                        }
                                    }
                                }
                            }
                        }

                        // Fallback: check general booking number pattern if still unmatched
                        if (!$matchedInquiry && preg_match('/\b(BKG-[A-Za-z0-9\-]+)\b/i', $subject . ' ' . $searchContent, $bkgMatches)) {
                            $bkgNumber = strtoupper($bkgMatches[1]);
                            $matchedBooking = TravelBooking::where('booking_number', $bkgNumber)->first();
                            if ($matchedBooking && $matchedBooking->travel_request_id) {
                                $matchedInquiry = TravelInquiry::with(['vendor.categoryContacts', 'travelRequest.bookings'])
                                    ->where('travel_request_id', $matchedBooking->travel_request_id)
                                    ->latest('id')
                                    ->first();
                            }
                        }
                    }

                    // If not related to any inquiry in system, ignore message
                    if (!$matchedInquiry) {
                        continue;
                    }

                    // Save real Exchange conversationId on inquiry if missing
                    if ($conversationId && $matchedInquiry) {
                        if (empty($matchedInquiry->graph_conversation_id) || str_starts_with($matchedInquiry->graph_conversation_id, 'conv_')) {
                            $matchedInquiry->update(['graph_conversation_id' => $conversationId]);
                            $matchedInquiry->graph_conversation_id = $conversationId;
                        }
                    }

                    // LEVEL 3: Ambiguity Guard for Booking Association
                    $associatedBooking = $matchedBooking;
                    $isAmbiguousCategory = false;
                    $manualReviewNotes = null;

                    if (!$associatedBooking && $matchedInquiry) {
                        if ($matchedInquiry->service_category && $matchedInquiry->status !== 'quoted') {
                            $associatedBooking = null;
                        } else {
                            $activeBookingsQuery = $matchedInquiry->travelRequest?->bookings()
                                ->whereIn('status', ['confirmed', 'partially_issued']);

                            if ($matchedInquiry->service_category) {
                                $activeBookingsQuery?->where('service_category', $matchedInquiry->service_category);
                            }

                            $activeBookings = $activeBookingsQuery?->get() ?? collect();

                            if ($activeBookings->count() === 1) {
                                $associatedBooking = $activeBookings->first();
                            } elseif ($activeBookings->count() > 1) {
                                $associatedBooking = null;
                                $isAmbiguousCategory = true;
                                $activeSummary = $activeBookings->map(fn ($b) => "{$b->booking_number} ({$b->category_label})")->join(', ');
                                $manualReviewNotes = "Pesan masuk mencantumkan Inquiry {$matchedInquiry->inquiry_number} tetapi Travel Request memiliki beberapa booking aktif ({$activeSummary}). Diperlukan peninjauan manual HR/GA HO untuk menautkan ke kategori booking yang tepat.";
                            }
                        }
                    }

                    // 4. Strict Sender Validation: only exact registered vendor addresses are verified
                    $vendor = $matchedInquiry?->vendor ?? $associatedBooking?->vendor;
                    $vendorEmail = strtolower(trim((string) $vendor?->email));
                    $inquiryRecipientEmail = strtolower(trim((string) ($matchedInquiry?->recipient_email ?? '')));
                    $vendorDomain = Str::after($vendorEmail, '@');
                    $senderDomain = Str::after($fromAddress, '@');

                    $registeredVendorEmails = [];
                    if ($vendorEmail !== '' && filter_var($vendorEmail, FILTER_VALIDATE_EMAIL)) {
                        $registeredVendorEmails[] = $vendorEmail;
                    }
                    if ($inquiryRecipientEmail !== '' && filter_var($inquiryRecipientEmail, FILTER_VALIDATE_EMAIL)) {
                        $registeredVendorEmails[] = $inquiryRecipientEmail;
                    }

                    if ($vendor) {
                        $vendor->loadMissing('categoryContacts');
                        foreach ($vendor->categoryContacts as $catContact) {
                            if (!empty($catContact->email_to)) {
                                $cleanEmailTo = strtolower(trim((string) $catContact->email_to));
                                if ($cleanEmailTo !== '' && filter_var($cleanEmailTo, FILTER_VALIDATE_EMAIL)) {
                                    $registeredVendorEmails[] = $cleanEmailTo;
                                }
                            }
                            foreach ($catContact->cc_emails as $ccAddr) {
                                $cleanCc = strtolower(trim((string) $ccAddr));
                                if ($cleanCc !== '' && filter_var($cleanCc, FILTER_VALIDATE_EMAIL)) {
                                    $registeredVendorEmails[] = $cleanCc;
                                }
                            }
                        }
                    }

                    $registeredVendorEmails = array_values(array_unique($registeredVendorEmails));

                    $freemailDomains = [
                        'gmail.com', 'googlemail.com', 'yahoo.com', 'yahoo.co.id', 'ymail.com',
                        'hotmail.com', 'outlook.com', 'live.com', 'msn.com',
                        'icloud.com', 'me.com', 'mac.com', 'aol.com', 'mail.com',
                        'zoho.com', 'protonmail.com', 'proton.me', 'yandex.com',
                    ];

                    $isFreemail = in_array($vendorDomain, $freemailDomains, true) || in_array($senderDomain, $freemailDomains, true);

                    // Strict Exact Match: Only addresses explicitly registered in Master Vendor / Category Contacts
                    $isExactMatch = ($fromAddress !== '' && in_array($fromAddress, $registeredVendorEmails, true));
                    // Domain check: used strictly for audit logging, NOT for granting automatic matched status
                    $isDomainMatch = (!$isFreemail && $vendorDomain !== '' && $senderDomain !== '' && $senderDomain === $vendorDomain);

                    // Determine matching status, booking association, and audit trail
                    if ($matchedInquiry && $matchedInquiry->status === 'cancelled') {
                        $matchingStatus = 'needs_manual_review';
                        $associatedBooking = null;
                        $manualReviewNotes = $isExactMatch
                            ? "Balasan vendor diterima untuk Inquiry {$matchedInquiry->inquiry_number} yang telah dibatalkan (cancelled)."
                            : "Email dari pengirim tidak dikenal ({$fromAddress}) untuk Inquiry {$matchedInquiry->inquiry_number} yang telah dibatalkan (cancelled).";
                    } elseif (!$isExactMatch) {
                        $matchingStatus = 'needs_manual_review';
                        $associatedBooking = null; // Do NOT auto-associate with booking
                        if ($isDomainMatch) {
                            $manualReviewNotes = "Domain pengirim cocok dengan vendor ({$senderDomain}), tetapi alamat email spesifik ({$fromAddress}) belum terdaftar dan memerlukan verifikasi HR/GA HO.";
                        } else {
                            $inqRef = $matchedInquiry ? "Inquiry {$matchedInquiry->inquiry_number}" : ($associatedBooking ? "Booking {$associatedBooking->booking_number}" : 'EIMS');
                            $manualReviewNotes = "Email masuk dari pengirim tidak dikenal ({$fromAddress}) dengan referensi {$inqRef}.";
                        }
                    } elseif ($isAmbiguousCategory) {
                        $matchingStatus = 'needs_manual_review';
                        $associatedBooking = null;
                        // $manualReviewNotes is already formulated by ambiguity guard
                    } else {
                        $matchingStatus = 'matched';
                        $manualReviewNotes = null;
                    }

                    // Prepare body HTML and body text
                    $bodyHtml = ($msg['body']['contentType'] ?? '') === 'text' ? null : ($msg['body']['content'] ?? null);
                    $bodyText = ($msg['body']['contentType'] ?? '') === 'text'
                        ? ($msg['body']['content'] ?? null)
                        : ($msg['bodyPreview'] ?? null);

                    if (empty($bodyText) && !empty($msg['bodyPreview'])) {
                        $bodyText = $msg['bodyPreview'];
                    }

                    // 5. Store inbound message record
                    $emailMessage = VendorEmailMessage::create([
                        'travel_inquiry_id' => $matchedInquiry?->id,
                        'travel_booking_id' => $associatedBooking?->id,
                        'direction' => 'inbound',
                        'sender_email' => $fromAddress,
                        'recipient_email' => $senderMailbox,
                        'subject' => $msg['subject'] ?? '(Tanpa Judul)',
                        'body_preview' => Str::limit($msg['bodyPreview'] ?? '', 250),
                        'body_html' => $bodyHtml,
                        'body_text' => $bodyText,
                        'graph_message_id' => $graphMsgId,
                        'graph_conversation_id' => $conversationId,
                        'internet_message_id' => $internetMsgId ?: ('<in-' . uniqid() . '@graph.inbound>'),
                        'has_attachments' => !empty($msg['hasAttachments']),
                        'matching_status' => $matchingStatus,
                        'manual_review_notes' => $manualReviewNotes,
                        'sent_or_received_at' => Carbon::parse($msg['receivedDateTime'] ?? now()),
                    ]);

                    $newMessagesCount++;

                    // 6. Update inquiry status accordingly (Never mutate booking status to ticket_issued)
                    if ($matchedInquiry) {
                        if ($matchedInquiry->status === 'cancelled') {
                            // Retain cancelled status - do not mutate
                        } elseif ($matchingStatus === 'matched') {
                            if (!in_array($matchedInquiry->status, ['quoted'], true) && !$associatedBooking) {
                                $matchedInquiry->update(['status' => 'vendor_replied']);
                            }
                        } else {
                            $matchedInquiry->update(['status' => 'needs_manual_review']);
                        }
                    }

                    // 7. Download attachments if present (Private Storage only)
                    if (!empty($msg['hasAttachments']) && $graphMsgId) {
                        $attCount = $this->fetchAndStoreAttachments($token, $senderMailbox, $graphMsgId, $emailMessage);
                        $attachmentsSavedCount += $attCount;
                    }

                    // 8. EIMS Inbound Thread Notification to Mia:
                    // When a valid vendor reply is matched to an active inquiry (not cancelled),
                    // send an internal notification into the same Outlook conversation thread with 3 action buttons.
                    if ($matchingStatus === 'matched' && $matchedInquiry && $matchedInquiry->status !== 'cancelled') {
                        try {
                            $this->sendInboundThreadNotification($matchedInquiry, $emailMessage);
                        } catch (Throwable $e) {
                            Log::error("Microsoft Graph Inbound Poll: Gagal mengirim thread notification untuk Inquiry {$matchedInquiry->inquiry_number}: " . $e->getMessage());
                        }
                    }
                }
            }
        }

        return [
            'checked_mailboxes' => $checkedMailboxesCount,
            'new_messages' => $newMessagesCount,
            'attachments_saved' => $attachmentsSavedCount,
            'errors' => $errorsCount,
            'error_details' => $errorDetails,
        ];
    }

    /**
     * Fetch attachments from Graph API and store securely in private storage.
     */
    protected function fetchAndStoreAttachments(string $token, string $userMailbox, string $messageId, VendorEmailMessage $emailMessage): int
    {
        $endpoint = "https://{$this->graphEndpoint}/v1.0/users/{$userMailbox}/messages/{$messageId}/attachments";
        $response = Http::withToken($token)->timeout(25)->get($endpoint);

        if (!$response->successful()) {
            Log::warning("Graph Attachments: Gagal mengambil lampiran untuk message {$messageId}: " . $response->body());
            return 0;
        }

        $attachments = $response->json('value') ?? [];
        $savedCount = 0;

        $allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx', 'zip'];

        foreach ($attachments as $att) {
            // Only handle file attachments
            if (($att['@odata.type'] ?? '') !== '#microsoft.graph.fileAttachment') {
                continue;
            }

            $name = $att['name'] ?? 'attachment.bin';
            $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));

            if (!in_array($extension, $allowedExtensions, true)) {
                Log::info("Graph Attachments: Mengabaikan lampiran dengan ekstensi tidak diizinkan: {$name}");
                continue;
            }

            $contentBytes = $att['contentBytes'] ?? null;
            if (!$contentBytes) {
                continue;
            }

            $binaryData = base64_decode($contentBytes);
            $fileSize = strlen($binaryData);

            // Max 15MB
            if ($fileSize > 15 * 1024 * 1024) {
                Log::warning("Graph Attachments: Ukuran lampiran melebihi 15MB: {$name}");
                continue;
            }

            $safeFileName = Str::uuid() . '.' . $extension;
            $inquiryFolder = $emailMessage->travel_inquiry_id ?: 'unmatched';
            $storagePath = "travel/email-attachments/{$inquiryFolder}/{$safeFileName}";

            // Store strictly in private storage
            Storage::disk('local')->put($storagePath, $binaryData);

            VendorEmailAttachment::create([
                'vendor_email_message_id' => $emailMessage->id,
                'attachment_name' => $name,
                'mime_type' => $att['contentType'] ?? 'application/octet-stream',
                'file_size' => $fileSize,
                'file_path' => $storagePath,
                'graph_attachment_id' => $att['id'] ?? null,
                'is_inline' => !empty($att['isInline']),
            ]);

            $savedCount++;
        }

        return $savedCount;
    }

    /**
     * Send a configured notification email with an optional file attachment via Microsoft Graph
     * using Draft-to-Send and Sent Items Reconciliation.
     *
     * Note: HTTP 202 from Graph /send indicates acceptance into Microsoft Graph / Exchange pipeline,
     * NOT confirmed delivery into the recipient's inbox.
     *
     * @param  array{
     *     subject: string,
     *     html_body: string,
     *     to_recipients: array<int, array{name?: string, email: string}>,
     *     cc_recipients?: array<int, array{name?: string, email: string}>,
     *     attachment?: array{name: string, content_type: string, content_bytes: string}|null,
     *     headers?: array<int, array{name: string, value: string}>,
     *     existing_draft_id?: string|null,
     *     existing_internet_message_id?: string|null,
     *     min_sent_at?: \Carbon\CarbonInterface|null,
     *     on_draft_created?: callable|null
     * }  $payload
     * @return array{
     *     graph_status: string,
     *     graph_message_id: string,
     *     internet_message_id: string|null,
     *     sender_email: string,
     *     accepted_at: Carbon
     * }
     */
    public function sendNotificationEmailWithAttachment(array $payload): array
    {
        $senderEmail = trim((string) ($payload['sender_email'] ?? $this->getHoMailbox()));
        $senderName = trim((string) ($payload['sender_name'] ?? $this->getHoSenderName()));

        if ($senderEmail === '' || !filter_var($senderEmail, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Mailbox pengirim operasional Microsoft Graph belum dikonfigurasi atau tidak valid.');
        }

        $subject = trim((string) ($payload['subject'] ?? ''));
        if ($subject === '') {
            throw new InvalidArgumentException('Subjek email notifikasi tidak boleh kosong.');
        }

        $htmlBody = (string) ($payload['html_body'] ?? '');
        if (trim($htmlBody) === '') {
            throw new InvalidArgumentException('Isi email notifikasi tidak boleh kosong.');
        }

        // Build deduplicated TO and CC recipient payloads strictly from provided snapshots
        $toRecipients = [];
        $ccRecipients = [];
        $seenAddresses = [];
        $expectedToEmails = [];

        foreach ($payload['to_recipients'] ?? [] as $item) {
            $addr = strtolower(trim((string) ($item['email'] ?? '')));
            if ($addr === '' || !filter_var($addr, FILTER_VALIDATE_EMAIL) || isset($seenAddresses[$addr])) {
                continue;
            }
            $seenAddresses[$addr] = true;
            $expectedToEmails[] = $addr;
            $name = trim((string) ($item['name'] ?? '')) ?: $addr;
            $toRecipients[] = [
                'emailAddress' => [
                    'address' => $addr,
                    'name' => $name,
                ],
            ];
        }

        if (empty($toRecipients)) {
            throw new InvalidArgumentException('Tidak ada penerima utama (TO) yang valid untuk pengiriman email notifikasi.');
        }

        foreach ($payload['cc_recipients'] ?? [] as $item) {
            $addr = strtolower(trim((string) ($item['email'] ?? '')));
            if ($addr === '' || !filter_var($addr, FILTER_VALIDATE_EMAIL) || isset($seenAddresses[$addr])) {
                continue;
            }
            $seenAddresses[$addr] = true;
            $name = trim((string) ($item['name'] ?? '')) ?: $addr;
            $ccRecipients[] = [
                'emailAddress' => [
                    'address' => $addr,
                    'name' => $name,
                ],
            ];
        }

        $attachmentsPayload = [];
        $hasAttachment = false;
        if (!empty($payload['attachment']) && is_array($payload['attachment'])) {
            $attName = trim((string) ($payload['attachment']['name'] ?? 'attachment.pdf'));
            $attMime = trim((string) ($payload['attachment']['content_type'] ?? 'application/pdf'));
            $rawBytes = (string) ($payload['attachment']['content_bytes'] ?? '');
            $byteLength = strlen($rawBytes);

            if ($byteLength === 0) {
                throw new InvalidArgumentException('File lampiran PDF kosong dan tidak dapat dikirim.');
            }

            // Direct JSON attachment payload limit safety guard (3 MB raw binary -> ~4 MB JSON payload)
            if ($byteLength > 3 * 1024 * 1024) {
                throw new RuntimeException('Ukuran lampiran PDF melebihi batas pengiriman langsung Microsoft Graph (maksimal 3 MB).');
            }

            $attachmentsPayload[] = [
                '@odata.type' => '#microsoft.graph.fileAttachment',
                'name' => $attName,
                'contentType' => $attMime,
                'contentBytes' => base64_encode($rawBytes),
            ];
            $hasAttachment = true;
        }

        $headersPayload = [];
        foreach ($payload['headers'] ?? [] as $hdr) {
            $hName = trim((string) ($hdr['name'] ?? ''));
            $hVal = trim((string) ($hdr['value'] ?? ''));
            if ($hName !== '' && $hVal !== '') {
                $headersPayload[] = [
                    'name' => $hName,
                    'value' => Str::limit($hVal, 250, ''),
                ];
            }
        }

        $token = $this->getAccessToken();

        $draftId = trim((string) ($payload['existing_draft_id'] ?? ''));
        $internetMessageId = isset($payload['existing_internet_message_id']) && trim((string) $payload['existing_internet_message_id']) !== ''
            ? trim((string) $payload['existing_internet_message_id'])
            : null;

        if ($draftId !== '') {
            // RETRY PATH: Inspect existing draft before creating or re-sending anything
            $checkDraftEndpoint = "https://{$this->graphEndpoint}/v1.0/users/{$senderEmail}/messages/{$draftId}?\$select=id,isDraft,subject,internetMessageId";
            $checkDraftResponse = Http::withToken($token)->timeout(15)->get($checkDraftEndpoint);

            if ($checkDraftResponse->successful()) {
                $draftJson = $checkDraftResponse->json() ?? [];
                $internetMessageId = $draftJson['internetMessageId'] ?? $internetMessageId;

                if (array_key_exists('isDraft', $draftJson) && $draftJson['isDraft'] === false) {
                    return [
                        'graph_status' => 'reconciled_sent_message',
                        'graph_message_id' => (string) ($draftJson['id'] ?? $draftId),
                        'internet_message_id' => $internetMessageId,
                        'sender_email' => $senderEmail,
                        'accepted_at' => now(),
                    ];
                }
                // Draft is still unsent in Drafts folder -> proceed directly to /send below without creating a new draft
            } elseif ($checkDraftResponse->status() === 404) {
                // Draft disappeared from Drafts (likely sent by Exchange before previous worker crashed). Reconcile Sent Items strictly.
                $sentItemsEndpoint = "https://{$this->graphEndpoint}/v1.0/users/{$senderEmail}/mailFolders/sentitems/messages"
                    . '?$select=id,subject,sentDateTime,internetMessageId,toRecipients,hasAttachments&$top=15';

                $sentItemsResponse = Http::withToken($token)->timeout(15)->get($sentItemsEndpoint);

                if ($sentItemsResponse->successful()) {
                    $sentMessages = $sentItemsResponse->json('value') ?? [];
                    $minSentAt = isset($payload['min_sent_at']) && $payload['min_sent_at'] instanceof \Carbon\CarbonInterface
                        ? Carbon::instance($payload['min_sent_at'])->copy()->subMinutes(10)
                        : now()->subMinutes(60);
                    $maxSentAt = now()->addMinutes(15);

                    $validCandidates = collect($sentMessages)->filter(function ($msg) use (
                        $subject,
                        $internetMessageId,
                        $expectedToEmails,
                        $hasAttachment,
                        $minSentAt,
                        $maxSentAt
                    ) {
                        // Exact RFC 5322 Internet-Message-ID match if known from draft creation
                        if ($internetMessageId !== null && !empty($msg['internetMessageId'])) {
                            if (trim((string) $msg['internetMessageId']) === $internetMessageId) {
                                return true;
                            }
                        }

                        if (trim((string) ($msg['subject'] ?? '')) !== $subject) {
                            return false;
                        }

                        if ($hasAttachment && empty($msg['hasAttachments'])) {
                            return false;
                        }

                        $actualTo = collect($msg['toRecipients'] ?? [])
                            ->map(fn ($r) => strtolower(trim((string) ($r['emailAddress']['address'] ?? ''))))
                            ->filter()
                            ->all();

                        foreach ($expectedToEmails as $expectedAddr) {
                            if (!in_array($expectedAddr, $actualTo, true)) {
                                return false;
                            }
                        }

                        if (empty($msg['sentDateTime'])) {
                            return false;
                        }

                        $sentAt = Carbon::parse($msg['sentDateTime']);

                        return !$sentAt->lt($minSentAt) && !$sentAt->gt($maxSentAt);
                    });

                    if ($validCandidates->count() === 1) {
                        $matched = $validCandidates->first();

                        return [
                            'graph_status' => 'reconciled_from_sent_items',
                            'graph_message_id' => (string) ($matched['id'] ?? $draftId),
                            'internet_message_id' => $matched['internetMessageId'] ?? $internetMessageId,
                            'sender_email' => $senderEmail,
                            'accepted_at' => !empty($matched['sentDateTime']) ? Carbon::parse($matched['sentDateTime']) : now(),
                        ];
                    }

                    if ($validCandidates->count() > 1) {
                        throw new \App\Services\Notification\Exceptions\AmbiguousGraphDeliveryException(
                            "Ditemukan {$validCandidates->count()} kandidat pesan di Sent Items Microsoft Graph yang tidak dapat dibedakan secara tunggal. Pengiriman ulang otomatis dihentikan untuk mencegah email duplikat."
                        );
                    }
                }

                throw new \App\Services\Notification\Exceptions\AmbiguousGraphDeliveryException(
                    "Status pengiriman draft Microsoft Graph ({$draftId}) sebelumnya ambigu (draft tidak ditemukan dan belum terverifikasi tunggal di Sent Items). Pengiriman ulang otomatis dihentikan untuk mencegah email ganda."
                );
            } else {
                $err = $checkDraftResponse->json('error.message') ?: $checkDraftResponse->body();
                throw new RuntimeException("Gagal memeriksa status draft notifikasi di Microsoft Graph: " . Str::limit($err, 250));
            }
        } else {
            // FIRST ATTEMPT: Create draft message in Microsoft Graph
            $messagePayload = [
                'from' => [
                    'emailAddress' => [
                        'address' => $senderEmail,
                        'name' => $senderName,
                    ],
                ],
                'sender' => [
                    'emailAddress' => [
                        'address' => $senderEmail,
                        'name' => $senderName,
                    ],
                ],
                'subject' => $subject,
                'body' => [
                    'contentType' => 'html',
                    'content' => $htmlBody,
                ],
                'toRecipients' => $toRecipients,
                'ccRecipients' => $ccRecipients,
            ];

            if (!empty($headersPayload)) {
                $messagePayload['internetMessageHeaders'] = array_slice($headersPayload, 0, 5);
            }

            if (!empty($attachmentsPayload)) {
                $messagePayload['attachments'] = $attachmentsPayload;
            }

            $createDraftEndpoint = "https://{$this->graphEndpoint}/v1.0/users/{$senderEmail}/messages";
            $createResponse = Http::withToken($token)->timeout(25)->post($createDraftEndpoint, $messagePayload);

            if (!$createResponse->successful() && $createResponse->status() !== 201) {
                $err = $createResponse->json('error.message') ?: $createResponse->body();
                throw new RuntimeException("Gagal membuat draft email notifikasi di Microsoft Graph ({$senderEmail}): " . Str::limit($err, 250));
            }

            $draftData = $createResponse->json() ?? [];
            $draftId = trim((string) ($draftData['id'] ?? ''));
            $internetMessageId = !empty($draftData['internetMessageId'])
                ? trim((string) $draftData['internetMessageId'])
                : null;

            if ($draftId === '') {
                throw new RuntimeException('Microsoft Graph tidak mengembalikan ID draft yang valid untuk email notifikasi.');
            }

            if (isset($payload['on_draft_created']) && is_callable($payload['on_draft_created'])) {
                ($payload['on_draft_created'])($draftId, $internetMessageId);
            }
        }

        // Send the draft message via Microsoft Graph (/send returns HTTP 202 Accepted)
        $sendEndpoint = "https://{$this->graphEndpoint}/v1.0/users/{$senderEmail}/messages/{$draftId}/send";
        $sendResponse = Http::withToken($token)->timeout(30)->post($sendEndpoint);

        if (!$sendResponse->successful() && $sendResponse->status() !== 202) {
            $err = $sendResponse->json('error.message') ?: $sendResponse->body();
            throw new RuntimeException("Gagal mengirim draft email notifikasi melalui Microsoft Graph ({$senderEmail}): " . Str::limit($err, 250));
        }

        return [
            'graph_status' => 'accepted_by_graph_202',
            'graph_message_id' => $draftId,
            'internet_message_id' => $internetMessageId,
            'sender_email' => $senderEmail,
            'accepted_at' => now(),
        ];
    }
}
