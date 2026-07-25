<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\User;
use App\Models\UserSubscription;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PaymentService
{
    /**
     * Generate a unique payment reference with the given prefix.
     */
    public function generateReference(string $prefix = 'VO-'): string
    {
        return $prefix . strtoupper(Str::random(10));
    }

    /**
     * Verify a payment with Paystack by reference.
     *
     * @return array{success: bool, data: array|null, message: string}
     */
    public function verifyWithPaystack(string $reference): array
    {
        $response = Http::withToken(config('services.paystack.secret'))
            ->get(config('services.paystack.url') . "/transaction/verify/{$reference}");

        if (!$response->successful()) {
            Log::error('Paystack verification failed', [
                'reference' => $reference,
                'status'    => $response->status(),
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
     * Handle a successful payment — update status, credit wallet, or activate subscription.
     * Must be called within a database transaction.
     */
    public function handleSuccessfulPayment(Payment $payment, array $gatewayData): void
    {
        if ($payment->status === 'success') {
            return;
        }

        // Validate amount
        $paidAmount = $this->resolvePaidAmount($payment->gateway, $gatewayData);
        if ($paidAmount !== null && abs($paidAmount - (float) $payment->amount) > 0.01) {
            Log::error('Payment amount mismatch', [
                'expected'  => $payment->amount,
                'received'  => $paidAmount,
                'reference' => $payment->reference,
                'gateway'   => $payment->gateway,
            ]);
            return;
        }

        $payment->update([
            'status'            => 'success',
            'gateway_reference' => $gatewayData['id'] ?? null,
            'gateway_response'  => $gatewayData,
        ]);

        Log::info('Payment marked as successful', [
            'payment_id' => $payment->id,
            'reference'  => $payment->reference,
            'amount'     => $payment->amount,
            'user_id'    => $payment->user_id,
        ]);

        // Credit wallet if applicable
        if (!$payment->payable_type || $payment->payable_type === 'wallet') {
            $this->creditWallet($payment);
            return;
        }

        // Activate subscription if applicable
        if ($payment->payable_type === UserSubscription::class && $payment->payable_id) {
            $this->activateSubscription($payment);
        }
    }

    /**
     * Credit a user's wallet from a successful payment.
     */
    public function creditWallet(Payment $payment): void
    {
        User::where('id', $payment->user_id)->lockForUpdate()->increment('wallet_balance', $payment->amount);
        $newBalance = User::find($payment->user_id)->wallet_balance;

        WalletTransaction::create([
            'user_id'               => $payment->user_id,
            'type'                  => 'credit',
            'amount'                => $payment->amount,
            'balance_after'         => $newBalance,
            'description'           => $payment->description ?? 'Wallet top-up via ' . ucfirst($payment->gateway),
            'reference'             => $payment->reference,
            'transactionable_type'  => Payment::class,
            'transactionable_id'    => $payment->id,
        ]);

        Log::info("Wallet credited ₦{$payment->amount} for user {$payment->user_id}");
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
                'status'     => 'active',
                'starts_at'  => now(),
                'expires_at' => now()->addDays($plan?->duration_days ?? 30),
            ]);
            Log::info("Subscription {$subscription->id} activated for user {$payment->user_id}");
        }
    }

    /**
     * Resolve the paid amount from gateway-specific data structures.
     * Paystack returns amounts in kobo (integer); divide by 100 to get NGN.
     * Flutterwave and Stripe return amounts in the major currency unit.
     */
    public function resolvePaidAmount(string $gateway, array $gatewayData): ?float
    {
        return match ($gateway) {
            'paystack'    => isset($gatewayData['amount']) ? (float) $gatewayData['amount'] / 100 : null,
            'flutterwave' => isset($gatewayData['amount']) ? (float) $gatewayData['amount'] : null,
            'stripe'      => isset($gatewayData['amount_total']) ? (float) $gatewayData['amount_total'] / 100 : null,
            default       => isset($gatewayData['amount']) ? (float) $gatewayData['amount'] : null,
        };
    }
}
