<?php

namespace App\Mail\Travel;

use App\Models\Travel\TravelInquiry;
use App\Services\Travel\MicrosoftGraphMailService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Travel inquiry email sent to the active travel vendor.
 *
 * Uses HR/GA Head Office operational mailbox (mia@rapidinfrastruktur.com)
 * as From/Sender via Microsoft Graph with employee requester as CC.
 */
class TravelInquiryMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public TravelInquiry $inquiry,
        public ?string $senderEmail = null,
        public ?string $senderName = null,
        public ?string $requesterEmail = null,
        public ?string $requesterName = null,
    ) {
    }

    public function envelope(): Envelope
    {
        $this->inquiry->loadMissing(['vendor.categoryContacts']);
        $category = $this->inquiry->service_category;
        $categoryContact = $category ? $this->inquiry->vendor?->getContactForCategory($category) : null;

        $fromEmail = $this->senderEmail ?: ($this->inquiry->sender_email ?: MicrosoftGraphMailService::HO_OPERATIONAL_MAILBOX);
        $fromName = $this->senderName ?? 'HR/GA Head Office - PT Rapid Infrastruktur Indonesia';

        $cc = [];
        $seenCc = [];

        if ($this->requesterEmail && filter_var($this->requesterEmail, FILTER_VALIDATE_EMAIL)) {
            $key = strtolower(trim($this->requesterEmail));
            $seenCc[$key] = true;
            $cc[] = new Address(trim($this->requesterEmail), $this->requesterName ?? 'Employee Pemohon');
        }

        foreach ($categoryContact?->cc_emails ?? [] as $catCc) {
            $key = strtolower(trim($catCc));
            if ($key !== '' && !isset($seenCc[$key]) && filter_var($catCc, FILTER_VALIDATE_EMAIL)) {
                $seenCc[$key] = true;
                $cc[] = new Address(trim($catCc), trim($catCc));
            }
        }

        $subject = $this->inquiry->buildVendorEmailSubject();

        return new Envelope(
            from: new Address($fromEmail, $fromName),
            cc: $cc,
            subject: $subject,
            using: [
                function (\Symfony\Component\Mime\Email $email) use ($fromEmail, $fromName) {
                    $email->sender(new \Symfony\Component\Mime\Address($fromEmail, $fromName));
                },
            ],
        );
    }

    public function content(): Content
    {
        $this->inquiry->loadMissing([
            'travelRequest.passengers.project',
            'travelRequest.passengers.spd.project',
            'travelRequest.project',
            'travelRequest.spd',
            'travelRequest.spds',
            'vendor.categoryContacts',
        ]);

        $category = $this->inquiry->service_category;
        $categoryContact = $category ? $this->inquiry->vendor?->getContactForCategory($category) : null;

        return new Content(
            view: 'emails.travel.inquiry',
            with: [
                'inquiry' => $this->inquiry,
                'travelRequest' => $this->inquiry->travelRequest,
                'vendor' => $this->inquiry->vendor,
                'category' => $category,
                'categoryContact' => $categoryContact,
                'categoryPassengers' => $this->inquiry->category_passengers,
            ],
        );
    }
}
