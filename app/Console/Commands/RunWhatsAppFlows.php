<?php

namespace App\Console\Commands;

use App\Services\WhatsAppFlowRunner;
use Illuminate\Console\Command;

class RunWhatsAppFlows extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'whatsapp:run-flows';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Advance WhatsApp automation flows that are due';

    /**
     * Execute the console command.
     */
    public function handle(WhatsAppFlowRunner $runner): int
    {
        $count = $runner->runDue();

        $this->info(__(':count flow session(s) advanced.', ['count' => $count]));

        return self::SUCCESS;
    }
}
