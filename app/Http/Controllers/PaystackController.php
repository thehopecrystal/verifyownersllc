<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\UserSubscription;
use App\Models\WalletTransaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PaystackController extends Controller
{
    /**
     * Handle incoming Paystack webhooks.
     */
    public function webhook(Request $request): JsonResponse
    {
        // Verify the Paystack signature
        $signature = $request->header('x-paystack-signature');
        $computed  = hash_hmac('sha512', $request->getContent(), config('services.paystack.secret'));

        if (!hash_equals($computed, (string) $signature)) {
            Log::warning('Paystack webhook: invalid signature');
            return response()->json(['status' => 'invalid signature'], 400);
        }

        $payload = $request->json()->all();
        $event   = $payload['event'] ?? null;
        $data    = $payload['data']  ?? [];

        Log::info("Paystack webhook received: {$event}", ['reference_hash' => hash('sha256', $data['reference'] ?? '')]);

        match ($event) {
            'charge.success'     => $this->handleChargeSuccess($data),
            'subscription.create' => $this->handleSubscriptionCreate($data),
            default              => null,
        };

        return response()->json(['status' => 'ok']);
    }

    /**
     * Handle a successful charge event.
     */
    protected function handleChargeSuccess(array $data): void
    {
        $reference = $data['reference'] ?? null;

        if (!$reference) {
            return;
        }

        DB::transaction(function () use ($reference, $data) {
            $payment = Payment::where('reference', $reference)->lockForUpdate()->first();

            if (!$payment || $payment->status === 'success') {
                return;
            }

            $payment->update([
                'status'            => 'success',
                'gateway_reference' => $data['id'] ?? null,
                'gateway_response'  => $this->sanitizeGatewayResponse($data),
            ]);

            $user = $payment->user;

            // Credit wallet if this is a wallet top-up (no payable / payable_type = 'wallet')
            if (!$payment->payable_type || $payment->payable_type === 'wallet') {
                User::where('id', $payment->user_id)->lockForUpdate()->increment('wallet_balance', $payment->amount);
                $newBalance = User::find($payment->user_id)->wallet_balance;

                WalletTransaction::create([
                    'user_id'               => $user->id,
                    'type'                  => 'credit',
                    'amount'                => $payment->amount,
                    'balance_after'         => $newBalance,
                    'description'           => $payment->description ?? 'Wallet top-up via Paystack',
                    'reference'             => $reference,
                    'transactionable_type'  => Payment::class,
                    'transactionable_id'    => $payment->id,
                ]);

                Log::info("Wallet credited ₦{$payment->amount} for user {$user->id}");
                return;
            }

            // Activate subscription if payable is a UserSubscription
            if ($payment->payable_type === UserSubscription::class && $payment->payable_id) {
                $subscription = UserSubscription::find($payment->payable_id);
                if ($subscription) {
                    $plan = $subscription->plan;
                    $subscription->update([
                        'status'     => 'active',
                        'starts_at'  => now(),
                        'expires_at' => now()->addDays($plan?->duration_days ?? 30),
                    ]);
                    Log::info("Subscription {$subscription->id} activated for user {$user->id}");
                }
            }
        });
    }

    /**
     * Log a subscription.create event.
     */
    protected function handleSubscriptionCreate(array $data): void
    {
        Log::info('Paystack subscription.create event', [
            'subscription_code' => $data['subscription_code'] ?? null,
            'customer'          => $data['customer']['email'] ?? null,
            'plan'              => $data['plan']['name'] ?? null,
        ]);
    }

    /**
     * Initialize a Paystack payment and return the authorization URL.
     */
    public function initializePayment(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'amount'      => ['required', 'numeric', 'min:1'],
            'description' => ['required', 'string', 'max:255'],
            'metadata'    => ['sometimes', 'array'],
        ]);

        $user  = auth()->user();
        $email = $user->email;
        $reference = 'VO-' . strtoupper(Str::random(12));
        $amountKobo = (int) bcmul((string) $validated['amount'], '100');

        $response = Http::withToken(config('services.paystack.secret'))
            ->post(config('services.paystack.url') . '/transaction/initialize', [
                'email'     => $email,
                'amount'    => $amountKobo,
                'reference' => $reference,
                'callback_url' => route('wallet.callback'),
                'metadata'  => array_merge([
                    'user_id'     => $user->id,
                    'description' => $validated['description'],
                ], $validated['metadata'] ?? []),
            ]);

        if (!$response->successful() || !($response->json('status'))) {
            Log::error('Paystack initialize failed', $response->json() ?? []);
            return response()->json(['message' => 'Could not initialize payment. Please try again.'], 502);
        }

        $authData = $response->json('data');

        // Create pending payment record
        Payment::create([
            'user_id'     => $user->id,
            'reference'   => $reference,
            'amount'      => $validated['amount'],
            'currency'    => 'NGN',
            'status'      => 'pending',
            'gateway'     => 'paystack',
            'description' => $validated['description'],
        ]);

        return response()->json([
            'authorization_url' => $authData['authorization_url'],
            'access_code'       => $authData['access_code'],
            'reference'         => $reference,
        ]);
    }

    /**
     * Verify a payment by reference and update the record.
     */
    public function verifyPayment(Request $request, string $reference): JsonResponse
    {
        $payment = Payment::where('reference', $reference)->first();

        if (!$payment) {
            return response()->json(['message' => 'Payment record not found.'], 404);
        }

        abort_unless(
            $payment->user_id === auth()->id() || auth()->user()->isAdmin(),
            403
        );

        if ($payment->status === 'success') {
            return response()->json([
                'verified'  => true,
                'status'    => 'success',
                'reference' => $reference,
                'amount'    => $payment->amount,
            ]);
        }

        $response = Http::withToken(config('services.paystack.secret'))
            ->get(config('services.paystack.url') . "/transaction/verify/{$reference}");

        if (!$response->successful()) {
            return response()->json(['message' => 'Verification request failed.'], 502);
        }

        $data   = $response->json('data');
        $status = $data['status'] ?? 'failed';

        $gatewayStatus = match ($status) {
            'success' => 'success',
            'abandoned' => 'cancelled',
            default => 'failed',
        };

        DB::transaction(function () use ($reference, $gatewayStatus, $data) {
            $payment = Payment::where('reference', $reference)->lockForUpdate()->first();

            if (!$payment || $payment->status === 'success') {
                return;
            }

            $payment->update([
                'status'            => $gatewayStatus,
                'gateway_reference' => $data['id'] ?? null,
                'gateway_response'  => $this->sanitizeGatewayResponse($data),
            ]);
        });

        return response()->json([
            'verified'  => $status === 'success',
            'status'    => $gatewayStatus,
            'reference' => $reference,
            'amount'    => ($data['amount'] ?? 0) / 100,
        ]);
    }

    private function sanitizeGatewayResponse(array $data): array
    {
        return [
            'status'    => $data['status']  ?? null,
            'reference' => $data['reference'] ?? null,
            'amount'    => $data['amount']   ?? null,
            'channel'   => $data['channel']  ?? null,
            'fees'      => $data['fees']     ?? null,
        ];
    }
}
