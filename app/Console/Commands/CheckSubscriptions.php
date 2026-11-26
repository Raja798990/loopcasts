<?php

namespace App\Console\Commands;

use App\Support\SubscriptionCheck;
use Illuminate\Console\Command;

/** Runs every morning through the scheduler; can also be started by hand for a demo. */
class CheckSubscriptions extends Command
{
    protected $signature = 'subscriptions:check';

    protected $description = 'Send renewal reminders and ask staff to approve ended subscriptions';

    public function handle(SubscriptionCheck $check): int
    {
        $summary = $check->run();

        $this->info("Reminders sent: {$summary['reminders']}");
        $this->info("Renewed (closed quietly): {$summary['renewed']}");
        $this->info("Waiting for staff approval: {$summary['waiting_for_approval']}");

        return self::SUCCESS;
    }
}
