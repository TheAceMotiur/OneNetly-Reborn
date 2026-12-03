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
    protected $signature = 'whatsapp:run-flows {--prune-days= : Stop runs idle for this many days}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Advance WhatsApp automation flows that are due and clean up stale runs';

    /**
     * Execute the console command.
     */
    public function handle(WhatsAppFlowRunner $runner): int
    {
        $days = (int) ($this->option('prune-days') ?: WhatsAppFlowRunner::STALE_DAYS);

        $pruned = $runner->prune($days);
        $count = $runner->runDue();

        $this->info(__(':count flow session(s) advanced, :pruned stale run(s) stopped.', [
            'count' => $count,
            'pruned' => $pruned,
        ]));

        return self::SUCCESS;
    }
}
