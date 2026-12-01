<?php

namespace App\Console\Commands;

use App\Models\AutomationActivity;
use App\Models\WhatsAppCampaign;
use App\Services\WhatsAppCampaignSender;
use Illuminate\Console\Command;

class SendScheduledWhatsAppCampaigns extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'whatsapp:send-scheduled-campaigns';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send WhatsApp campaigns whose scheduled time has arrived';

    /**
     * Execute the console command.
     */
    public function handle(WhatsAppCampaignSender $sender): int
    {
        $campaigns = WhatsAppCampaign::query()
            ->where('status', WhatsAppCampaign::STATUS_SCHEDULED)
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now())
            ->with('profile')
            ->get();

        foreach ($campaigns as $campaign) {
            $campaign = $sender->send($campaign);

            AutomationActivity::query()->create([
                'profile_id' => $campaign->profile_id,
                'tool' => 'whatsapp',
                'automation_key' => 'campaign',
                'trigger' => 'scheduled',
                'status' => $campaign->status === WhatsAppCampaign::STATUS_FAILED
                    ? AutomationActivity::STATUS_FAILED
                    : AutomationActivity::STATUS_SENT,
                'rule_name' => $campaign->name,
                'detail' => __(':sent sent, :failed failed.', [
                    'sent' => $campaign->sent_count,
                    'failed' => $campaign->failed_count,
                ]),
            ]);
        }

        $this->info(__(':count scheduled campaign(s) processed.', ['count' => $campaigns->count()]));

        return self::SUCCESS;
    }
}
