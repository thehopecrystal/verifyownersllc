<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class PruneUnverifiedAccounts extends Command
{
    protected $signature = 'app:prune-unverified-accounts';

    protected $description = 'Delete unverified user accounts older than 7 days';

    public function handle(): void
    {
        $cutoff = now()->subDays(7);

        $count = User::whereNull('email_verified_at')
            ->where('created_at', '<', $cutoff)
            ->delete();

        Log::info("Pruned {$count} unverified accounts older than 7 days.");
        $this->info("Pruned {$count} unverified account(s).");
    }
}
