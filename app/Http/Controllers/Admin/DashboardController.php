<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\OwnershipTransferRequest;
use App\Models\Payment;
use App\Models\StolenReport;
use App\Models\User;
use App\Models\VerificationRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'total_users' => User::count(),
            'total_assets' => Asset::count(),
            'pending_verifications' => VerificationRequest::where('status', 'pending')->count(),
            'in_review' => VerificationRequest::where('status', 'in_review')->count(),
            'approved_today' => VerificationRequest::where('status', 'approved')
                ->whereDate('approved_at', today())->count(),
            'pending_transfers' => OwnershipTransferRequest::whereIn('status', ['new_owner_confirmed', 'in_review'])->count(),
            'total_revenue' => Payment::where('status', 'success')->sum('amount'),
            'monthly_revenue' => Payment::where('status', 'success')
                ->whereMonth('created_at', now()->month)->sum('amount'),
            'stolen_active' => StolenReport::where('status', 'active')->count(),
        ];

        $recentVerifications = VerificationRequest::with(['asset', 'requester'])
            ->whereIn('status', ['pending', 'in_review'])
            ->latest()->take(10)->get();

        $recentTransfers = OwnershipTransferRequest::with(['asset', 'currentOwner'])
            ->whereIn('status', ['new_owner_confirmed', 'in_review'])
            ->latest()->take(5)->get();

        $recentUsers = User::latest()->take(5)->get();
        $recentActivity = AuditLog::with('user')->latest()->take(10)->get();

        // ── Chart data ──────────────────────────────────────────────────────

        // ── Chart data — all loaded in O(1) queries, not N loops ────────────
        $sixAgo = now()->subMonths(5)->startOfMonth();

        // DATE_FORMAT is MySQL-only; SQLite (tests) needs strftime
        $ym = fn (string $column): string => DB::getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', {$column})"
            : "DATE_FORMAT({$column},'%Y-%m')";

        // Monthly verification submissions (1 query)
        $rawSubmitted = VerificationRequest::where('created_at', '>=', $sixAgo)
            ->selectRaw($ym('created_at').' as ym, count(*) as total')
            ->groupBy('ym')->pluck('total', 'ym');

        // Monthly approvals (1 query)
        $rawApproved = VerificationRequest::where('status', 'approved')
            ->whereNotNull('approved_at')->where('approved_at', '>=', $sixAgo)
            ->selectRaw($ym('approved_at').' as ym, count(*) as total')
            ->groupBy('ym')->pluck('total', 'ym');

        // Monthly rejections (1 query)
        $rawRejected = VerificationRequest::where('status', 'rejected')
            ->where('updated_at', '>=', $sixAgo)
            ->selectRaw($ym('updated_at').' as ym, count(*) as total')
            ->groupBy('ym')->pluck('total', 'ym');

        // Monthly new users (1 query)
        $rawUsers = User::where('created_at', '>=', $sixAgo)
            ->selectRaw($ym('created_at').' as ym, count(*) as total')
            ->groupBy('ym')->pluck('total', 'ym');

        $monthly = [];
        $monthlyUsers = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = now()->subMonths($i);
            $ym = $m->format('Y-m');
            $monthly[] = [
                'label' => $m->format('M'),
                'submitted' => $rawSubmitted[$ym] ?? 0,
                'approved' => $rawApproved[$ym] ?? 0,
                'rejected' => $rawRejected[$ym] ?? 0,
            ];
            $monthlyUsers[] = $rawUsers[$ym] ?? 0;
        }

        // Assets by type (doughnut)
        $assetsByType = Asset::selectRaw('asset_type, count(*) as total')
            ->groupBy('asset_type')->pluck('total', 'asset_type')->toArray();

        // Verification status breakdown (bar)
        $verificationByStatus = VerificationRequest::selectRaw('status, count(*) as total')
            ->groupBy('status')->pluck('total', 'status')->toArray();

        // Active pipeline by stage (bar)
        $verificationByStage = VerificationRequest::whereNotIn('status', ['approved', 'rejected'])
            ->selectRaw('current_stage, count(*) as total')
            ->groupBy('current_stage')->pluck('total', 'current_stage')->toArray();

        return view('admin.dashboard', compact(
            'stats', 'recentVerifications', 'recentTransfers',
            'recentUsers', 'recentActivity',
            'monthly', 'assetsByType', 'verificationByStatus', 'verificationByStage', 'monthlyUsers'
        ));
    }
}
