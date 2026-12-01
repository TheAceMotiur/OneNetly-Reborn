<?php

namespace App\Console\Commands;

use App\Services\EmailSequenceRunner;
use Illuminate\Console\Command;

class RunEmailSequences extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'email:run-sequences';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send the drip sequence emails that are due';

    /**
     * Execute the console command.
     */
    public function handle(EmailSequenceRunner $runner): int
    {
        $sent = $runner->run();

        if ($sent > 0) {
            $this->info("Sent {$sent} sequence email(s).");
        }

        return self::SUCCESS;
    }
}
