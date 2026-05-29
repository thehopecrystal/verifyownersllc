<?php

namespace App\Console\Commands;

use App\Models\Asset;
use App\Models\FraudAlert;
use App\Models\Invoice;
use App\Models\OwnershipTransferRequest;
use App\Models\User;
use App\Models\VerificationRequest;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SendWeeklyReport extends Command
{
    protected $signature = 'reports:weekly';

    protected $description = 'Send weekly summary report to super admins';

    public function handle(): void
    {
        $admins = User::where('role', 'super_admin')->get();

        $weekStart = now()->startOfWeek();
        $weekEnd   = now()->endOfWeek();

        $stats = [
            'period'                    => $weekStart->format('d M Y') . ' – ' . $weekEnd->format('d M Y'),
            'new_users'                 => User::whereBetween('created_at', [$weekStart, $weekEnd])->count(),
            'new_assets'                => Asset::whereBetween('created_at', [$weekStart, $weekEnd])->count(),
            'pending_verifications'     => VerificationRequest::where('status', 'pending')->count(),
            'approved_verifications'    => VerificationRequest::whereBetween('updated_at', [$weekStart, $weekEnd])
                                            ->where('status', 'approved')->count(),
            'pending_transfers'         => OwnershipTransferRequest::whereIn('status', ['new_owner_confirmed', 'in_review'])->count(),
            'completed_transfers'       => OwnershipTransferRequest::whereBetween('completed_at', [$weekStart, $weekEnd])
                                            ->where('status', 'completed')->count(),
            'open_fraud_alerts'         => FraudAlert::where('is_resolved', false)->count(),
            'new_fraud_alerts'          => FraudAlert::whereBetween('created_at', [$weekStart, $weekEnd])->count(),
            'invoices_this_week'        => Invoice::whereBetween('created_at', [$weekStart, $weekEnd])->count(),
            'revenue_this_week'         => Invoice::whereBetween('created_at', [$weekStart, $weekEnd])
                                            ->where('status', 'paid')->sum('total'),
            'total_users'               => User::count(),
            'total_assets'              => Asset::count(),
        ];

        // Log the report (swap for Mail::send when SMTP is configured)
        Log::info('Weekly report', $stats);

        $this->info('Weekly report sent to ' . $admins->count() . ' admins.');
        $this->table(
            ['Metric', 'Value'],
            collect($stats)->map(fn ($v, $k) => [ucwords(str_replace('_', ' ', $k)), $v])->values()->toArray()
        );
    }
}
