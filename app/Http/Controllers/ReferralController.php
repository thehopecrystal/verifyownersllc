<?php

namespace App\Http\Controllers;

use App\Models\Referral;
use Illuminate\View\View;

class ReferralController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();

        $referrals = Referral::where('referrer_id', $user->id)
            ->with('referred')
            ->latest()
            ->paginate(15);

        $stats = [
            'total'     => Referral::where('referrer_id', $user->id)->count(),
            'completed' => Referral::where('referrer_id', $user->id)->where('status', 'completed')->count(),
            'pending'   => Referral::where('referrer_id', $user->id)->where('status', 'pending')->count(),
            'rewards'   => Referral::where('referrer_id', $user->id)->where('status', 'completed')->sum('reward_amount'),
        ];

        $referralLink = route('register', ['ref' => $user->referral_code]);

        return view('referrals.index', compact('user', 'referrals', 'stats', 'referralLink'));
    }
}
