<?php

namespace App\Console\Commands;

use App\Models\UserSubscription;
use Illuminate\Console\Command;

class ExpireSubscriptions extends Command
{
    protected $signature = 'subscriptions:expire {--dry-run : Report what would be expired without changing anything}';

    protected $description = 'Mark active subscriptions whose end date has passed as expired';

    public function handle(): int
    {
        $query = UserSubscription::query()
            ->where('status', 'active')
            ->whereNotNull('ends_at')
            ->where('ends_at', '<', now());

        if ($this->option('dry-run')) {
            $count = (clone $query)->count();
            $this->info("{$count} subscription(s) would be expired.");

            return self::SUCCESS;
        }

        $count = $query->update(['status' => 'expired']);

        $this->info("Expired {$count} subscription(s).");

        if ($count > 0) {
            logger()->info('Expired subscriptions', ['count' => $count]);
        }

        return self::SUCCESS;
    }
}
