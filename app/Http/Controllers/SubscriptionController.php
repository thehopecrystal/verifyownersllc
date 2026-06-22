<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\UserSubscription;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SubscriptionController extends Controller
{
    public function callback(Request $request): RedirectResponse
    {
        $reference = $request->query('reference') ?? $request->query('trxref');

        if (!$reference || !preg_match('/^VO-SUB-[A-Z0-9]{10}$/', $reference)) {
            return redirect()->route('verification.notice')
                ->with('error', 'Invalid subscription payment reference.');
        }

        $response = Http::withToken(config('services.paystack.secret'))
            ->get(config('services.paystack.url') . "/transaction/verify/{$reference}");

        if (!$response->successful() || $response->json('data.status') !== 'success') {
            Log::warning("Subscription payment verification failed for reference: {$reference}");
            return redirect()->route('verification.notice')
                ->with('warning', 'Payment could not be verified. Your account is active but your subscription is pending. Please contact support with reference: ' . $reference);
        }

        $data = $response->json('data');

        DB::transaction(function () use ($reference, $data) {
            $payment = Payment::where('reference', $reference)->lockForUpdate()->first();

            if (!$payment || $payment->status === 'success') {
                return;
            }

            $payment->update([
                'status'            => 'success',
                'gateway_reference' => $data['id'] ?? null,
                'gateway_response'  => $data,
            ]);

            if ($payment->payable_type === UserSubscription::class && $payment->payable_id) {
                $subscription = UserSubscription::find($payment->payable_id);
                if ($subscription) {
                    $plan = $subscription->plan;
                    $subscription->update([
                        'status'    => 'active',
                        'starts_at' => now(),
                        'ends_at'   => now()->addDays($plan?->duration_days ?? 30),
                    ]);
                    Log::info("Subscription {$subscription->id} activated via callback for user {$payment->user_id}");
                }
            }
        });

        return redirect()->route('verification.notice')
            ->with('success', 'Payment successful! Your subscription plan is now active.');
    }
}
