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
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'total_users'       => User::count(),
            'total_assets'      => Asset::count(),
            'pending_verifications' => VerificationRequest::where('status', 'pending')->count(),
            'in_review'         => VerificationRequest::where('status', 'in_review')->count(),
            'approved_today'    => VerificationRequest::where('status', 'approved')
                                      ->whereDate('approved_at', today())->count(),
            'pending_transfers' => OwnershipTransferRequest::whereIn('status', ['new_owner_confirmed', 'in_review'])->count(),
            'total_revenue'     => Payment::where('status', 'success')->sum('amount'),
            'monthly_revenue'   => Payment::where('status', 'success')
                                      ->whereMonth('created_at', now()->month)->sum('amount'),
            'stolen_active'     => StolenReport::where('status', 'active')->count(),
        ];

        $recentVerifications = VerificationRequest::with(['asset', 'requester'])
            ->whereIn('status', ['pending', 'in_review'])
            ->latest()->take(10)->get();

        $recentTransfers = OwnershipTransferRequest::with(['asset', 'currentOwner'])
            ->whereIn('status', ['new_owner_confirmed', 'in_review'])
            ->latest()->take(5)->get();

        $recentUsers    = User::latest()->take(5)->get();
        $recentActivity = AuditLog::with('user')->latest()->take(10)->get();

        // ── Chart data ──────────────────────────────────────────────────────

        // 1. Monthly verifications — last 6 months (line)
        $monthly = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = now()->subMonths($i);
            $monthly[] = [
                'label'    => $m->format('M'),
                'submitted'=> VerificationRequest::whereYear('created_at', $m->year)->whereMonth('created_at', $m->month)->count(),
                'approved' => VerificationRequest::where('status', 'approved')->whereYear('approved_at', $m->year)->whereMonth('approved_at', $m->month)->count(),
                'rejected' => VerificationRequest::where('status', 'rejected')->whereYear('updated_at', $m->year)->whereMonth('updated_at', $m->month)->count(),
            ];
        }

        // 2. Assets by type (doughnut)
        $assetsByType = Asset::selectRaw('asset_type, count(*) as total')
            ->groupBy('asset_type')
            ->pluck('total', 'asset_type')
            ->toArray();

        // 3. Verification status breakdown (bar)
        $verificationByStatus = VerificationRequest::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        // 4. Verification stage pipeline (horizontal bar)
        $verificationByStage = VerificationRequest::whereNotIn('status', ['approved', 'rejected'])
            ->selectRaw('current_stage, count(*) as total')
            ->groupBy('current_stage')
            ->pluck('total', 'current_stage')
            ->toArray();

        // 5. Monthly new users — last 6 months
        $monthlyUsers = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = now()->subMonths($i);
            $monthlyUsers[] = User::whereYear('created_at', $m->year)->whereMonth('created_at', $m->month)->count();
        }

        return view('admin.dashboard', compact(
            'stats', 'recentVerifications', 'recentTransfers',
            'recentUsers', 'recentActivity',
            'monthly', 'assetsByType', 'verificationByStatus', 'verificationByStage', 'monthlyUsers'
        ));
    }
}
