<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Referral;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReferralController extends Controller
{
    /**
     * Referral stats and referred users for the authenticated user.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $referrals = Referral::where('referrer_id', $user->id)
            ->with('referred')
            ->latest()
            ->paginate(min((int) $request->input('per_page', 15), 100));

        return response()->json([
            'referral_code' => $user->referral_code,
            'referral_link' => route('register', ['ref' => $user->referral_code]),
            'stats'         => [
                'total'     => Referral::where('referrer_id', $user->id)->count(),
                'completed' => Referral::where('referrer_id', $user->id)->where('status', 'completed')->count(),
                'pending'   => Referral::where('referrer_id', $user->id)->where('status', 'pending')->count(),
                'rewards'   => (float) Referral::where('referrer_id', $user->id)->where('status', 'completed')->sum('reward_amount'),
            ],
            'data' => collect($referrals->items())->map(fn ($referral) => [
                'id'         => $referral->id,
                'status'     => $referral->status,
                'reward_amount' => (float) $referral->reward_amount,
                'referred'   => $referral->referred ? [
                    'name'  => $referral->referred->name,
                    'joined_at' => $referral->referred->created_at->toISOString(),
                ] : null,
                'created_at' => $referral->created_at->toISOString(),
            ]),
            'pagination' => [
                'current_page' => $referrals->currentPage(),
                'last_page'    => $referrals->lastPage(),
                'per_page'     => $referrals->perPage(),
                'total'        => $referrals->total(),
            ],
        ]);
    }
}
