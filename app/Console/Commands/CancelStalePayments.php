<?php

namespace App\Console\Commands;

use App\Models\Payment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class CancelStalePayments extends Command
{
    protected $signature = 'payments:cancel-stale
                          {--hours=1 : Mark payments older than this many hours as failed}
                          {--dry-run : Only count, do not update}';

    protected $description = 'Cancel stale pending payments that were never completed';

    public function handle(): int
    {
        $hours = (int) $this->option('hours');
        $dryRun = (bool) $this->option('dry-run');

        $cutoff = now()->subHours($hours);

        $stalePayments = Payment::where('status', 'pending')
            ->where('created_at', '<', $cutoff)
            ->where('gateway', '!=', 'bank_transfer') // Don't auto-cancel bank transfers
            ->get();

        $count = $stalePayments->count();

        if ($count === 0) {
            $this->info("No stale pending payments found older than {$hours} hour(s).");

            return Command::SUCCESS;
        }

        if ($dryRun) {
            $this->info("[DRY RUN] Found {$count} stale pending payment(s) older than {$hours} hour(s) that would be cancelled.");

            return Command::SUCCESS;
        }

        foreach ($stalePayments as $payment) {
            $payment->update([
                'status' => 'failed',
                'gateway_response' => array_merge(
                    (array) ($payment->gateway_response ?? []),
                    ['cancelled_at' => now()->toDateTimeString(), 'reason' => 'Stale payment auto-cancelled']
                ),
            ]);
        }

        Log::info("Cancelled {$count} stale pending payments older than {$hours} hour(s).");

        $this->info("Cancelled {$count} stale pending payment(s) older than {$hours} hour(s).");

        return Command::SUCCESS;
    }
}
