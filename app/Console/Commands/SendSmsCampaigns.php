<?php

namespace App\Console\Commands;

use App\Models\SmsCampaign;
use App\Services\Sms\SmsCampaignSender;
use Illuminate\Console\Command;

class SendSmsCampaigns extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sms:send-campaigns {--limit=20 : How many campaigns one run may send}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send scheduled SMS campaigns whose time has arrived';

    /**
     * Execute the console command.
     */
    public function handle(SmsCampaignSender $sender): int
    {
        $limit = max(1, min(100, (int) $this->option('limit')));

        $campaigns = SmsCampaign::query()
            ->where('status', SmsCampaign::STATUS_SCHEDULED)
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now())
            ->orderBy('scheduled_at')
            ->limit($limit)
            ->get();

        foreach ($campaigns as $campaign) {
            $sender->send($campaign);

            $this->line(__('Sent SMS campaign :name.', ['name' => $campaign->name]));
        }

        return self::SUCCESS;
    }
}
