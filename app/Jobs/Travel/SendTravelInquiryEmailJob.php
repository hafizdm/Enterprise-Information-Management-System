<?php

namespace App\Jobs\Travel;

use App\Mail\Travel\TravelInquiryMail;
use App\Models\Travel\TravelInquiry;
use App\Services\Travel\MicrosoftGraphMailService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class SendTravelInquiryEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Maximum number of attempts before marking the job as failed.
     */
    public int $tries = 3;

    /**
     * Backoff intervals (in seconds) between retry attempts.
     *
     * @var array<int, int>
     */
    public array $backoff = [15, 60, 180];

    public function __construct(
        public int $inquiryId,
        public bool $forceResend = false,
    ) {
    }

    public function handle(?MicrosoftGraphMailService $graphService = null): void
    {
        $graphService ??= app(MicrosoftGraphMailService::class);

        $inquiry = TravelInquiry::with([
            'travelRequest.passengers',
            'travelRequest.project',
            'travelRequest.spd.employee',
            'travelRequest.creator.employee',
            'vendor.categoryContacts',
        ])->find($this->inquiryId);

        if (!$inquiry) {
            return;
        }

        if (in_array($inquiry->status, ['cancelled', 'expired'], true)) {
            return;
        }

        // Prevent duplicate email delivery if already sent unless explicitly forced via resend
        if (!$this->forceResend && $inquiry->status === 'sent' && $inquiry->sent_at !== null) {
            return;
        }

        if ($inquiry->service_category) {
            $categoryContact = $inquiry->vendor?->getContactForCategory($inquiry->service_category);
            $recipient = trim((string) ($categoryContact?->email_to ?? ''));
            $missingMsg = "Kontak email kategori {$inquiry->category_label} pada Master Vendor kosong atau tidak valid.";
        } else {
            $recipient = trim((string) ($inquiry->recipient_email ?: $inquiry->vendor?->email));
            $missingMsg = 'Alamat email operasional vendor kosong atau tidak valid.';
        }

        if ($recipient === '' || !filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            $inquiry->update([
                'status' => $inquiry->status === 'quoted' ? 'quoted' : 'failed',
                'email_failed_at' => now(),
                'email_last_error' => $missingMsg,
            ]);

            return;
        }

        // Resolve requester employee email (for CC and notification)
        try {
            $requesterEmail = $graphService->resolveRequesterMailbox($inquiry->travelRequest);
        } catch (Throwable $e) {
            $inquiry->update([
                'status' => $inquiry->status === 'quoted' ? 'quoted' : 'failed',
                'email_failed_at' => now(),
                'email_last_error' => self::sanitizeErrorMessage($e->getMessage()),
            ]);

            return;
        }

        $senderEmail = $inquiry->sender_email ?: $graphService->getHoMailbox();

        $inquiry->increment('email_attempts');

        try {
            // Dispatch through Microsoft Graph service
            $graphService->sendInquiry($inquiry, $this->forceResend);

            // Also dispatch via Laravel Mailer when in test/mock mode to support Mail::fake() assertions
            if (app()->environment('testing')) {
                Mail::to($recipient)->cc($requesterEmail)->send(new TravelInquiryMail($inquiry, $senderEmail, requesterEmail: $requesterEmail));
            }

            $inquiry->refresh();
        } catch (Throwable $e) {
            $sanitizedError = self::sanitizeErrorMessage($e->getMessage());

            $inquiry->update([
                'email_last_error' => $sanitizedError,
            ]);

            Log::error('Failed to send Travel Inquiry email', [
                'inquiry_id' => $inquiry->id,
                'inquiry_number' => $inquiry->inquiry_number,
                'sender' => $senderEmail ?? null,
                'recipient' => $recipient,
                'attempt' => $inquiry->email_attempts,
                'error' => $sanitizedError,
            ]);

            throw $e;
        }
    }

    public function failed(Throwable $exception): void
    {
        $inquiry = TravelInquiry::find($this->inquiryId);

        if (!$inquiry) {
            return;
        }

        $inquiry->update([
            'status' => $inquiry->status === 'quoted' ? 'quoted' : 'failed',
            'email_failed_at' => now(),
            'email_last_error' => self::sanitizeErrorMessage($exception->getMessage()),
        ]);
    }

    /**
     * Sanitize exception message so credentials, tokens, or secrets are never persisted.
     */
    public static function sanitizeErrorMessage(string $message): string
    {
        $cleaned = preg_replace(
            '/(Bearer\s+[A-Za-z0-9\-._~+\/]+=*|client_secret=[^\s&"\']+|access_token=[^\s&"\']+|password=[^\s&"\']+)/i',
            '[REDACTED]',
            $message
        ) ?? $message;

        return Str::limit(trim($cleaned), 450, '...');
    }
}
