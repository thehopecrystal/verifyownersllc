<?php

namespace App\Console\Commands;

use App\Models\Payment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ReconcilePayments extends Command
{
    protected $signature = 'payments:reconcile
                          {--days=7 : Reconcile payments from the last N days}
                          {--dry-run : Only report, do not update}';

    protected $description = 'Reconcile pending payments with Paystack records';

    public function handle(): int
    {
        $days = (int) $this->option('days');
        $dryRun = (bool) $this->option('dry-run');

        $cutoff = now()->subDays($days);

        $pendingPayments = Payment::where('status', 'pending')
            ->where('gateway', 'paystack')
            ->where('created_at', '>=', $cutoff)
            ->get();

        if ($pendingPayments->isEmpty()) {
            $this->info("No pending Paystack payments found in the last {$days} day(s).");
            return Command::SUCCESS;
        }

        $this->info("Found {$pendingPayments->count()} pending payment(s) to reconcile...");

        $reconciled = 0;
        $failed = 0;

        foreach ($pendingPayments as $payment) {
            try {
                $response = Http::withToken(config('services.paystack.secret'))
                    ->get(config('services.paystack.url') . "/transaction/verify/{$payment->reference}");

                if (!$response->successful()) {
                    $this->warn("  [SKIP] Could not verify {$payment->reference}: HTTP {$response->status()}");
                    continue;
                }

                $data = $response->json('data');
                $gatewayStatus = $data['status'] ?? 'unknown';

                if ($gatewayStatus === 'success' && !$dryRun) {
                    $payment->update([
                        'status'            => 'success',
                        'gateway_reference' => $data['id'] ?? null,
                        'gateway_response'  => $data,
                    ]);
                    $this->info("  [RECONCILED] {$payment->reference} -> success");
                    $reconciled++;
                } elseif ($gatewayStatus === 'failed' || $gatewayStatus === 'abandoned') {
                    if (!$dryRun) {
                        $payment->update([
                            'status'            => 'failed',
                            'gateway_reference' => $data['id'] ?? null,
                            'gateway_response'  => $data,
                        ]);
                    }
                    $this->info("  [CONFIRMED FAILED] {$payment->reference} -> {$gatewayStatus}");
                    $failed++;
                } else {
                    $this->line("  [PENDING] {$payment->reference} -> gateway status: {$gatewayStatus}");
                }
            } catch (\Throwable $e) {
                $this->error("  [ERROR] {$payment->reference}: {$e->getMessage()}");
                Log::error("Payment reconciliation error for {$payment->reference}", [
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->newLine();
        $this->info("Reconciliation complete: {$reconciled} reconciled, {$failed} confirmed failed.");

        if ($dryRun) {
            $this->warn("This was a dry run — no changes were made.");
        }

        Log::info("Payment reconciliation completed", [
            'total'      => $pendingPayments->count(),
            'reconciled' => $reconciled,
            'failed'     => $failed,
            'dry_run'    => $dryRun,
        ]);

        return Command::SUCCESS;
    }
}
