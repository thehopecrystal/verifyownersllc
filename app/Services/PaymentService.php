<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\User;
use App\Models\UserSubscription;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PaymentService
{
    /**
     * Tolerance (in major units, e.g. 0.01 NGN) allowed between the expected
     * and the gateway-reported amount before a payment is rejected.
     */
    private const AMOUNT_TOLERANCE = 0.01;

    /**
     * Generate a unique payment reference with the given prefix.
     */
    public function generateReference(string $prefix = 'VO-'): string
    {
        return $prefix.strtoupper(Str::random(10));
    }

    /**
     * Verify a payment with Paystack by reference.
     *
     * @return array{success: bool, data: array|null, message: string}
     */
    public function verifyWithPaystack(string $reference): array
    {
        $response = Http::withToken(config('services.paystack.secret'))
            ->get(config('services.paystack.url')."/transaction/verify/{$reference}");

        if (! $response->successful()) {
            Log::error('Paystack verification failed', [
                'reference' => $reference,
                'status' => $response->status(),
            ]);

            return ['success' => false, 'data' => null, 'message' => 'Verification request failed.'];
        }

        $data = $response->json('data');
        $status = $data['status'] ?? 'failed';

        if ($status !== 'success') {
            return ['success' => false, 'data' => $data, 'message' => 'Payment was not successful.'];
        }

        return ['success' => true, 'data' => $data, 'message' => 'Payment verified successfully.'];
    }

    /**
     * Handle a successful payment — validate the amount, mark the payment
     * successful, then credit the wallet or activate the subscription.
     *
     * The caller MUST wrap this in a database transaction; the user row is
     * locked here so wallet credits are race-condition safe. Returns false
     * (changing nothing) when the payment cannot be honoured.
     */
    public function handleSuccessfulPayment(Payment $payment, array $gatewayData): bool
    {
        if ($payment->status === 'success') {
            return false; // already processed (idempotency guard)
        }

        // Validate the paid amount — never credit based on status alone
        $paidAmount = $this->resolvePaidAmount($payment->gateway, $gatewayData);

        if ($paidAmount === null) {
            Log::error('Successful payment payload is missing the amount', [
                'payment_id' => $payment->id,
                'reference' => $payment->reference,
                'gateway' => $payment->gateway,
            ]);

            return false;
        }

        if (abs($paidAmount - (float) $payment->amount) > self::AMOUNT_TOLERANCE) {
            Log::error('Payment amount mismatch', [
                'expected' => $payment->amount,
                'received' => $paidAmount,
                'reference' => $payment->reference,
                'gateway' => $payment->gateway,
            ]);

            return false;
        }

        $payment->update([
            'status' => 'success',
            'gateway_reference' => $gatewayData['id'] ?? $payment->gateway_reference,
            'gateway_response' => $gatewayData,
        ]);

        Log::info('Payment marked as successful', [
            'payment_id' => $payment->id,
            'reference' => $payment->reference,
            'amount' => $payment->amount,
            'user_id' => $payment->user_id,
        ]);

        // Wallet top-up (no payable, or explicitly a wallet payment)
        if (! $payment->payable_type || $payment->payable_type === 'wallet') {
            $this->creditWallet($payment);

            return true;
        }

        // Subscription activation
        if ($payment->payable_type === UserSubscription::class && $payment->payable_id) {
            $this->activateSubscription($payment);
        }

        return true;
    }

    /**
     * Credit a user's wallet from a successful payment.
     * The user row is locked so concurrent credits cannot race.
     */
    public function creditWallet(Payment $payment): void
    {
        User::where('id', $payment->user_id)->lockForUpdate()->increment('wallet_balance', $payment->amount);
        $newBalance = (float) User::where('id', $payment->user_id)->value('wallet_balance');

        WalletTransaction::create([
            'user_id' => $payment->user_id,
            'type' => 'credit',
            'amount' => $payment->amount,
            'balance_after' => $newBalance,
            'description' => $payment->description ?? 'Wallet top-up via '.ucfirst($payment->gateway),
            'reference' => $payment->reference,
            'transactionable_type' => Payment::class,
            'transactionable_id' => $payment->id,
        ]);

        Log::info("Wallet credited {$payment->amount} for user {$payment->user_id}", [
            'payment_id' => $payment->id,
            'balance_after' => $newBalance,
        ]);
    }

    /**
     * Activate a subscription from a successful payment.
     */
    public function activateSubscription(Payment $payment): void
    {
        $subscription = UserSubscription::find($payment->payable_id);
        if ($subscription) {
            $plan = $subscription->plan;
            $subscription->update([
                'status' => 'active',
                'starts_at' => now(),
                'ends_at' => now()->addDays($plan?->duration_days ?? 30),
            ]);
            Log::info("Subscription {$subscription->id} activated for user {$payment->user_id}");
        }
    }

    /**
     * Resolve the paid amount from gateway-specific data structures.
     * Paystack returns amounts in kobo (integer); divide by 100 to get NGN.
     * Flutterwave returns major units; Stripe returns minor units (amount_total).
     */
    public function resolvePaidAmount(string $gateway, array $gatewayData): ?float
    {
        return match ($gateway) {
            'paystack' => isset($gatewayData['amount']) ? round(((int) $gatewayData['amount']) / 100, 2) : null,
            'flutterwave' => isset($gatewayData['amount']) ? round((float) $gatewayData['amount'], 2) : null,
            'stripe' => isset($gatewayData['amount_total']) ? round(((int) $gatewayData['amount_total']) / 100, 2) : null,
            default => isset($gatewayData['amount']) ? round((float) $gatewayData['amount'], 2) : null,
        };
    }
}
