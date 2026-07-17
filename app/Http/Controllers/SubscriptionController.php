<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Setting;
use App\Models\UserSubscription;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SubscriptionController extends Controller
{
    /**
     * Unified callback entry point — detects the gateway from the query string
     * and routes to the appropriate verification handler.
     *
     * Paystack:    ?reference=VO-SUB-...  (or ?trxref=...)
     * Flutterwave: ?tx_ref=VO-SUB-...&transaction_id=...&status=...
     * Stripe:      ?session_id=cs_...
     */
    public function callback(Request $request): RedirectResponse
    {
        // Stripe
        if ($request->filled('session_id')) {
            return $this->handleStripeCallback($request->query('session_id'));
        }

        // Flutterwave
        if ($request->filled('tx_ref')) {
            return $this->handleFlutterwaveCallback(
                $request->query('tx_ref'),
                $request->query('transaction_id'),
                $request->query('status')
            );
        }

        // Paystack
        $reference = $request->query('reference') ?? $request->query('trxref');
        if ($reference) {
            return $this->handlePaystackCallback($reference);
        }

        return redirect()->route('verification.notice')
            ->with('error', 'Invalid payment callback. Please contact support.');
    }

    // ── Gateway handlers ─────────────────────────────────────────────────────

    private function handlePaystackCallback(string $reference): RedirectResponse
    {
        if (!preg_match('/^VO-SUB-[A-Z0-9]{10}$/', $reference)) {
            return redirect()->route('verification.notice')
                ->with('error', 'Invalid payment reference.');
        }

        $response = Http::withToken(config('services.paystack.secret'))
            ->get(config('services.paystack.url') . "/transaction/verify/{$reference}");

        if (!$response->successful() || $response->json('data.status') !== 'success') {
            Log::warning("Paystack subscription verification failed for ref: {$reference}");
            return redirect()->route('verification.notice')
                ->with('warning', "Payment could not be verified. Contact support with reference: {$reference}");
        }

        $this->activateSubscription($reference, $response->json('data'));

        return redirect()->route('verification.notice')
            ->with('success', 'Payment successful! Your subscription plan is now active.');
    }

    private function handleFlutterwaveCallback(string $txRef, ?string $transactionId, ?string $status): RedirectResponse
    {
        if (!preg_match('/^VO-SUB-[A-Z0-9]{10}$/', $txRef)) {
            return redirect()->route('verification.notice')
                ->with('error', 'Invalid payment reference.');
        }

        if ($status !== 'successful' || !$transactionId) {
            Log::info("Flutterwave subscription payment not completed. tx_ref: {$txRef}, transaction_id: {$transactionId}, status: {$status}");
            return redirect()->route('verification.notice')
                ->with('warning', 'Payment was not completed. Your account is active — contact support to activate your plan.');
        }

        $secret   = Setting::getEncrypted('flutterwave_secret_key');
        $response = Http::withToken($secret)
            ->get("https://api.flutterwave.com/v3/transactions/{$transactionId}/verify");

        if (!$response->successful() || $response->json('data.status') !== 'successful') {
            Log::warning("Flutterwave subscription verification failed. tx_ref: {$txRef}, transaction_id: {$transactionId}");
            return redirect()->route('verification.notice')
                ->with('warning', "Payment verification failed. Contact support with reference: {$txRef}");
        }

        // Flutterwave's tx_ref is our payment reference
        $this->activateSubscription($txRef, $response->json('data'));

        return redirect()->route('verification.notice')
            ->with('success', 'Payment successful! Your subscription plan is now active.');
    }

    private function handleStripeCallback(string $sessionId): RedirectResponse
    {
        $secret   = Setting::getEncrypted('stripe_secret');
        $response = Http::withBasicAuth($secret, '')
            ->get("https://api.stripe.com/v1/checkout/sessions/{$sessionId}");

        if (!$response->successful() || $response->json('payment_status') !== 'paid') {
            Log::warning("Stripe subscription verification failed. session_id: {$sessionId}");
            return redirect()->route('verification.notice')
                ->with('warning', 'Payment could not be verified. Contact support if your card was charged.');
        }

        // We stored our reference as client_reference_id when creating the session
        $reference = $response->json('client_reference_id');

        if (!$reference || !preg_match('/^VO-SUB-[A-Z0-9]{10}$/', $reference)) {
            Log::error("Stripe callback missing valid client_reference_id. session_id: {$sessionId}");
            return redirect()->route('verification.notice')
                ->with('error', 'Payment session mismatch. Please contact support.');
        }

        $this->activateSubscription($reference, $response->json());

        return redirect()->route('verification.notice')
            ->with('success', 'Payment successful! Your subscription plan is now active.');
    }

    // ── Shared activation ────────────────────────────────────────────────────

    private function activateSubscription(string $reference, array $gatewayData): void
    {
        DB::transaction(function () use ($reference, $gatewayData) {
            $payment = Payment::where('reference', $reference)->lockForUpdate()->first();

            if (!$payment || $payment->status === 'success') {
                return;
            }

            // Resolve the amount paid from gateway-specific data structures.
            // Paystack returns amounts in kobo (integer); divide by 100 to get NGN.
            // Flutterwave and Stripe return amounts in the major currency unit.
            $paidAmount = match ($payment->gateway) {
                'paystack'    => isset($gatewayData['amount']) ? (float) $gatewayData['amount'] / 100 : null,
                'flutterwave' => isset($gatewayData['amount']) ? (float) $gatewayData['amount'] : null,
                'stripe'      => isset($gatewayData['amount_total']) ? (float) $gatewayData['amount_total'] / 100 : null,
                default       => null,
            };

            if ($paidAmount === null || $paidAmount < (float) $payment->amount) {
                Log::error("Subscription payment amount mismatch for reference {$reference}. Expected: {$payment->amount}, Got: {$paidAmount}, Gateway: {$payment->gateway}");
                return;
            }

            $payment->update([
                'status'            => 'success',
                'gateway_reference' => $gatewayData['id'] ?? null,
                'gateway_response'  => $gatewayData,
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
                    Log::info("Subscription {$subscription->id} activated via {$payment->gateway} callback for user {$payment->user_id}");
                }
            }
        });
    }

    /**
     * Show bank transfer instructions for subscription payment.
     */
    public function bankTransferInstructions(string $reference)
    {
        $payment = Payment::where('reference', $reference)
            ->where('user_id', auth()->id())
            ->where('status', 'pending')
            ->firstOrFail();

        $plan = $payment->payable->plan ?? null;

        return view('subscriptions.bank-transfer-instructions', compact('payment', 'plan'));
    }
}
