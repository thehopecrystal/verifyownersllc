<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\OwnershipTransferRequest;
use App\Models\VerificationRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();

        $stats = [
            'total_assets' => Asset::where('user_id', $user->id)->count(),
            'approved_assets' => Asset::where('user_id', $user->id)->where('status', 'approved')->count(),
            'pending_verifications' => VerificationRequest::where('requested_by', $user->id)
                ->whereIn('status', ['pending', 'in_review'])->count(),
            'active_transfers' => OwnershipTransferRequest::where('current_owner_id', $user->id)
                ->whereNotIn('status', ['completed', 'rejected', 'cancelled'])->count(),
        ];

        $recentAssets = Asset::where('user_id', $user->id)
            ->with(['vehicle', 'electronics', 'landProperty', 'building'])
            ->latest()->take(5)->get();
        $recentVerifications = VerificationRequest::where('requested_by', $user->id)
            ->with('asset')->latest()->take(5)->get();
        $recentTransfers = OwnershipTransferRequest::where('current_owner_id', $user->id)
            ->with('asset')->latest()->take(5)->get();

        // ── Chart data ──────────────────────────────────────────────────────
        // 1. Assets by type (doughnut)
        $assetsByType = Asset::where('user_id', $user->id)
            ->selectRaw('asset_type, count(*) as total')
            ->groupBy('asset_type')
            ->pluck('total', 'asset_type')
            ->toArray();

        // 2. Assets by status (horizontal bar)
        $assetsByStatus = Asset::where('user_id', $user->id)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        // 3. Monthly registrations — last 6 months (2 queries total, not 12)
        $sixMonthsAgo = now()->subMonths(5)->startOfMonth();

        // DATE_FORMAT is MySQL-only; SQLite (tests) needs strftime
        $ym = fn (string $column): string => DB::getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', {$column})"
            : "DATE_FORMAT({$column},'%Y-%m')";

        $rawMonthlyAssets = Asset::where('user_id', $user->id)
            ->where('created_at', '>=', $sixMonthsAgo)
            ->selectRaw($ym('created_at').' as ym, count(*) as total')
            ->groupBy('ym')->pluck('total', 'ym');

        $rawMonthlyVerified = Asset::where('user_id', $user->id)
            ->where('status', 'approved')->whereNotNull('approved_at')
            ->where('approved_at', '>=', $sixMonthsAgo)
            ->selectRaw($ym('approved_at').' as ym, count(*) as total')
            ->groupBy('ym')->pluck('total', 'ym');

        $monthly = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = now()->subMonths($i);
            $ym = $m->format('Y-m');
            $monthly[] = [
                'label' => $m->format('M'),
                'assets' => $rawMonthlyAssets[$ym] ?? 0,
                'verified' => $rawMonthlyVerified[$ym] ?? 0,
            ];
        }

        $walletBalance = $user->wallet_balance;

        return view('dashboard.index', compact(
            'stats', 'recentAssets', 'recentVerifications', 'recentTransfers',
            'assetsByType', 'assetsByStatus', 'monthly', 'walletBalance'
        ));
    }
}
