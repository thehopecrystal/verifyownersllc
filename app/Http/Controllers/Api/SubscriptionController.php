<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\SubscriptionPlan;
use App\Models\UserSubscription;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SubscriptionController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService
    ) {}

    /**
     * List available subscription plans.
     */
    public function plans(): JsonResponse
    {
        $plans = SubscriptionPlan::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('price')
            ->get()
            ->map(fn ($plan) => [
                'id' => $plan->id,
                'name' => $plan->name,
                'slug' => $plan->slug,
                'description' => $plan->description,
                'price' => (float) $plan->price,
                'currency' => $plan->currency,
                'duration_days' => $plan->duration_days,
                'features' => $plan->features,
                'asset_limit' => $plan->asset_limit,
                'transfer_limit' => $plan->transfer_limit,
                'priority_verification' => $plan->priority_verification,
            ]);

        return response()->json(['data' => $plans]);
    }

    /**
     * Get the authenticated user's current subscription.
     */
    public function current(Request $request): JsonResponse
    {
        $user = $request->user();
        $subscription = UserSubscription::where('user_id', $user->id)
            ->with('plan')
            ->latest()
            ->first();

        if (! $subscription) {
            return response()->json(['subscribed' => false, 'data' => null]);
        }

        return response()->json([
            'subscribed' => $subscription->status === 'active',
            'data' => [
                'id' => $subscription->id,
                'plan' => $subscription->plan?->name,
                'status' => $subscription->status,
                'starts_at' => $subscription->starts_at?->toISOString(),
                'ends_at' => $subscription->ends_at?->toISOString(),
                'created_at' => $subscription->created_at->toISOString(),
            ],
        ]);
    }

    /**
     * Initialize a subscription purchase.
     */
    public function subscribe(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'plan_id' => ['required', 'exists:subscription_plans,id'],
        ]);

        $user = $request->user();
        $plan = SubscriptionPlan::findOrFail($validated['plan_id']);

        if (! $plan->is_active) {
            return response()->json(['message' => 'This plan is not available.'], 400);
        }

        // An active, UNEXPIRED subscription blocks a new purchase — a stale
        // row still marked 'active' but past its ends_at must not
        if ($user->hasActiveSubscription()) {
            $existing = $user->subscription;

            return response()->json([
                'message' => 'You already have an active subscription.',
                'subscription' => [
                    'plan' => $existing?->plan?->name,
                    'ends_at' => $existing?->ends_at?->toISOString(),
                ],
            ], 409);
        }

        $reference = $this->paymentService->generateReference(config('payments.prefixes.subscription'));
        $amountKobo = (int) ($plan->price * 100);

        // Created as 'pending' — only a successful payment (webhook / verify)
        // activates it. The subscription gate filters on status='active', so
        // an unpaid subscription can never unlock premium endpoints.
        $subscription = UserSubscription::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'status' => 'pending',
            'starts_at' => now(),
            'ends_at' => now()->addDays($plan->duration_days),
        ]);

        // Create payment record
        $payment = Payment::create([
            'user_id' => $user->id,
            'payable_type' => UserSubscription::class,
            'payable_id' => $subscription->id,
            'reference' => $reference,
            'amount' => $plan->price,
            'currency' => $plan->currency,
            'status' => 'pending',
            'gateway' => 'paystack',
            'description' => "Subscription: {$plan->name}",
        ]);

        $idempotencyKey = 'sub_init_'.md5($user->id.$plan->id.$reference);

        $response = Http::withToken(config('services.paystack.secret'))
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->post(config('services.paystack.url').'/transaction/initialize', [
                'email' => $user->email,
                'amount' => $amountKobo,
                'reference' => $reference,
                'callback_url' => route('subscription.callback'),
                'metadata' => [
                    'user_id' => $user->id,
                    'type' => 'subscription',
                    'plan_id' => $plan->id,
                    'subscription_id' => $subscription->id,
                ],
            ]);

        if (! $response->successful()) {
            Log::error('API Subscription init failed', [
                'error' => $response->json(), 'user_id' => $user->id,
            ]);

            // Leave no orphan subscription/payment rows behind a failed init
            $subscription->delete();
            $payment->delete();

            return response()->json(['message' => 'Could not initialize payment.'], 502);
        }

        $authData = $response->json('data');

        return response()->json([
            'reference' => $reference,
            'authorization_url' => $authData['authorization_url'],
            'access_code' => $authData['access_code'],
            'plan' => $plan->name,
            'amount' => (float) $plan->price,
        ]);
    }
}
