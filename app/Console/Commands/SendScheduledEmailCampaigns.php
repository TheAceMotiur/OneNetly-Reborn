<?php

namespace App\Console\Commands;

use App\Models\EmailCampaign;
use App\Services\EmailCampaignSender;
use Illuminate\Console\Command;

class SendScheduledEmailCampaigns extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'email:send-scheduled';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send email campaigns whose scheduled time has arrived';

    /**
     * Execute the console command.
     */
    public function handle(EmailCampaignSender $sender): int
    {
        $campaigns = EmailCampaign::query()
            ->where('status', EmailCampaign::STATUS_SCHEDULED)
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now())
            ->orderBy('scheduled_at')
            ->limit(25)
            ->get();

        foreach ($campaigns as $campaign) {
            $sender->send($campaign);

            $this->info("Sent {$campaign->name} to {$campaign->sent_count} subscribers.");
        }

        return self::SUCCESS;
    }
}
