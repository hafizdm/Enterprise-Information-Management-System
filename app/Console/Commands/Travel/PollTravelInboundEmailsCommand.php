<?php

namespace App\Console\Commands\Travel;

use App\Services\Travel\MicrosoftGraphMailService;
use Illuminate\Console\Command;

class PollTravelInboundEmailsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'travel:poll-inbound {--inquiry= : Optional specific Travel Inquiry ID}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Poll active travel inquiries from employee Microsoft 365 mailboxes for vendor replies';

    /**
     * Execute the console command.
     */
    public function handle(MicrosoftGraphMailService $graphService): int
    {
        $inquiryId = $this->option('inquiry') ? (int) $this->option('inquiry') : null;

        $this->info('Starting targeted active-thread polling for vendor replies...');

        try {
            $result = $graphService->pollActiveInquiries($inquiryId);

            $this->info("Checked {$result['checked_mailboxes']} mailbox(es).");
            $this->info("New messages processed: {$result['new_messages']}.");
            $this->info("Attachments saved to private storage: {$result['attachments_saved']}.");

            if (!empty($result['errors']) && $result['errors'] > 0) {
                $this->error("Errors encountered during polling ({$result['errors']} error(s)):");
                foreach ($result['error_details'] ?? [] as $err) {
                    $this->error(" - {$err}");
                }
                return Command::FAILURE;
            }

            return Command::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Failed to poll inbound emails: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
