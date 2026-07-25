<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\UserSubscription;
use App\Models\WalletTransaction;
use App\Models\User;
use App\Models\ProcessedWebhook;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PaystackController extends Controller
{
    /**
     * Paystack webhook IP addresses (verified from Paystack's published list).
     */
    private const ALLOWED_WEBHOOK_IPS = [
        '52.31.139.75',
        '52.49.173.169',
        '54.87.8.170',
        '54.166.161.140',
    ];

    /**
     * Handle incoming Paystack webhooks.
     */
    public function webhook(Request $request): JsonResponse
    {
        // Verify the webhook IP is from Paystack
        if (!in_array($request->ip(), self::ALLOWED_WEBHOOK_IPS, true)) {
            Log::warning('Paystack webhook from unauthorized IP', ['ip' => $request->ip()]);
            return response()->json(['status' => 'unauthorized'], 403);
        }

        // Verify the Paystack signature
        $signature = $request->header('x-paystack-signature');
        $computed  = hash_hmac('sha512', $request->getContent(), config('services.paystack.secret'));

        if (!hash_equals((string) $computed, (string) $signature)) {
            Log::warning('Paystack webhook: invalid signature');
            return response()->json(['status' => 'invalid signature'], 400);
        }

        $payload = $request->json()->all();
        $event   = $payload['event'] ?? null;
        $data    = $payload['data']  ?? [];

        Log::info("Paystack webhook received: {$event}", [
            'reference_hash' => hash('sha256', $data['reference'] ?? ''),
            'event_id'       => $data['id'] ?? null,
        ]);

        // Duplicate webhook detection — prevent replay attacks
        $eventId = $data['id'] ?? null;
        if ($eventId) {
            $alreadyProcessed = ProcessedWebhook::where('gateway', 'paystack')
                ->where('event_id', (string) $eventId)
                ->exists();

            if ($alreadyProcessed) {
                Log::info("Paystack webhook duplicate ignored", ['event_id' => $eventId, 'event' => $event]);
                return response()->json(['status' => 'ok']);
            }
        }

        // Process the event inside a try-catch to ensure we log failures but still return 200
        // (Paystack will retry if we return non-200)
        try {
            match ($event) {
                'charge.success'       => $this->handleChargeSuccess($data),
                'charge.failed'        => $this->handleChargeFailed($data),
                'subscription.create'  => $this->handleSubscriptionCreate($data),
                'subscription.disable' => $this->handleSubscriptionDisable($data),
                'subscription.not_renew' => $this->handleSubscriptionNotRenew($data),
                'transfer.failed'      => $this->handleTransferFailed($data),
                default                => $this->logUnhandledEvent($event, $data),
            };

            // Mark webhook event as processed (idempotency)
            if ($eventId) {
                try {
                    ProcessedWebhook::create([
                        'gateway'   => 'paystack',
                        'event_id'  => (string) $eventId,
                        'event'     => $event,
                        'reference' => $data['reference'] ?? null,
                        'processed_at' => now(),
                    ]);
                } catch (\Exception $e) {
                    // Ignore duplicate key errors from race conditions
                    Log::warning('Could not record processed webhook', ['event_id' => $eventId, 'error' => $e->getMessage()]);
                }
            }
        } catch (\Throwable $e) {
            Log::error('Paystack webhook processing failed', [
                'event'      => $event,
                'reference'  => $data['reference'] ?? null,
                'error'      => $e->getMessage(),
                'trace'      => $e->getTraceAsString(),
            ]);
            // Still return 200 to prevent Paystack retry spam — failure is logged for manual review
        }

        return response()->json(['status' => 'ok']);
    }

    /**
     * Handle a successful charge event with amount validation.
     */
    protected function handleChargeSuccess(array $data): void
    {
        $reference = $data['reference'] ?? null;

        if (!$reference) {
            Log::error('Paystack webhook charge.success: missing reference');
            return;
        }

        DB::transaction(function () use ($reference, $data) {
            $payment = Payment::where('reference', $reference)->lockForUpdate()->first();

            if (!$payment || $payment->status === 'success') {
                return;
            }

            // Validate amount — prevent inflated credit from compromised webhook
            $paidAmount = isset($data['amount']) ? (float) $data['amount'] / 100 : null;

            if ($paidAmount === null) {
                Log::error('Paystack webhook charge.success: missing amount', ['reference' => $reference]);
                return;
            }

            // Allow slight rounding differences (within 1 kobo)
            $expectedAmount = (float) $payment->amount;
            if (abs($paidAmount - $expectedAmount) > 0.01) {
                Log::error('Paystack webhook amount mismatch', [
                    'expected'  => $expectedAmount,
                    'received'  => $paidAmount,
                    'reference' => $reference,
                    'user_id'   => $payment->user_id,
                ]);
                return;
            }

            $payment->update([
                'status'            => 'success',
                'gateway_reference' => $data['id'] ?? null,
                'gateway_response'  => $this->sanitizeGatewayResponse($data),
            ]);

            $user = $payment->user;

            Log::info('Payment marked as successful', [
                'payment_id'  => $payment->id,
                'reference'   => $reference,
                'amount'      => $payment->amount,
                'user_id'     => $payment->user_id,
            ]);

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
     * Handle a failed charge event.
     */
    protected function handleChargeFailed(array $data): void
    {
        $reference = $data['reference'] ?? null;

        if (!$reference) {
            Log::error('Paystack webhook charge.failed: missing reference');
            return;
        }

        DB::transaction(function () use ($reference, $data) {
            $payment = Payment::where('reference', $reference)->lockForUpdate()->first();

            if (!$payment || $payment->status !== 'pending') {
                return;
            }

            $payment->update([
                'status'            => 'failed',
                'gateway_reference' => $data['id'] ?? null,
                'gateway_response'  => $this->sanitizeGatewayResponse($data),
            ]);

            Log::warning('Payment failed', [
                'payment_id'  => $payment->id,
                'reference'   => $reference,
                'amount'      => $payment->amount,
                'user_id'     => $payment->user_id,
                'failure_reason' => $data['gateway_response'] ?? 'unknown',
            ]);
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
            'status'            => $data['status'] ?? null,
        ]);
    }

    /**
     * Handle subscription.disable event (cancellation).
     */
    protected function handleSubscriptionDisable(array $data): void
    {
        $subscriptionCode = $data['subscription_code'] ?? null;

        Log::info('Paystack subscription.disable event received', [
            'subscription_code' => $subscriptionCode,
            'customer'          => $data['customer']['email'] ?? null,
            'plan'              => $data['plan']['name'] ?? null,
        ]);

        if ($subscriptionCode) {
            // Try to find a local subscription by the Paystack subscription code reference
            $payment = Payment::where('gateway_reference', $subscriptionCode)
                ->orWhere('reference', 'LIKE', 'VO-SUB-%')
                ->first();

            if ($payment && $payment->payable_type === UserSubscription::class && $payment->payable_id) {
                $subscription = UserSubscription::find($payment->payable_id);
                if ($subscription && $subscription->status === 'active') {
                    $subscription->update(['status' => 'cancelled']);
                    Log::info("Subscription {$subscription->id} cancelled via webhook");
                }
            }
        }
    }

    /**
     * Handle subscription.not_renew event (expired).
     */
    protected function handleSubscriptionNotRenew(array $data): void
    {
        $subscriptionCode = $data['subscription_code'] ?? null;

        Log::info('Paystack subscription.not_renew event received', [
            'subscription_code' => $subscriptionCode,
            'customer'          => $data['customer']['email'] ?? null,
            'plan'              => $data['plan']['name'] ?? null,
        ]);

        if ($subscriptionCode) {
            $payment = Payment::where('gateway_reference', $subscriptionCode)->first();
            if ($payment && $payment->payable_type === UserSubscription::class && $payment->payable_id) {
                $subscription = UserSubscription::find($payment->payable_id);
                if ($subscription && $subscription->status === 'active') {
                    $subscription->update(['status' => 'expired']);
                    Log::info("Subscription {$subscription->id} marked as expired via webhook");
                }
            }
        }
    }

    /**
     * Log transfer failures.
     */
    protected function handleTransferFailed(array $data): void
    {
        Log::error('Paystack transfer failed', [
            'transfer_code' => $data['transfer_code'] ?? null,
            'reason'        => $data['reason'] ?? 'unknown',
            'amount'        => isset($data['amount']) ? $data['amount'] / 100 : null,
            'currency'      => $data['currency'] ?? null,
            'recipient'     => $data['recipient']['name'] ?? null,
        ]);
    }

    /**
     * Log unhandled webhook events for visibility.
     */
    protected function logUnhandledEvent(?string $event, array $data): void
    {
        Log::info('Paystack unhandled webhook event', [
            'event'    => $event,
            'type'     => $data['type'] ?? null,
            'id'       => $data['id'] ?? null,
            'status'   => $data['status'] ?? null,
        ]);
    }

    /**
     * Initialize a Paystack payment with idempotency key and return the authorization URL.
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

        // Idempotency key — prevents duplicate payment records on network retry
        $idempotencyKey = 'payment_init_' . md5($user->id . $amountKobo);

        $response = Http::withToken(config('services.paystack.secret'))
            ->withHeader('Idempotency-Key', $idempotencyKey)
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
            Log::error('Paystack initialize failed', [
                'error'      => $response->json(),
                'user_id'    => $user->id,
                'amount'     => $validated['amount'],
                'http_code'  => $response->status(),
            ]);
            return response()->json(['message' => 'Could not initialize payment. Please try again.'], 502);
        }

        $authData = $response->json('data');

        // Check if a pending payment with this reference already exists (idempotency)
        $existingPayment = Payment::where('reference', $reference)->first();
        if ($existingPayment) {
            return response()->json([
                'authorization_url' => $authData['authorization_url'],
                'access_code'       => $authData['access_code'],
                'reference'         => $reference,
            ]);
        }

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

        Log::info('Payment initialized', [
            'reference'   => $reference,
            'user_id'     => $user->id,
            'amount'      => $validated['amount'],
            'gateway'     => 'paystack',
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
            Log::error('Paystack verification request failed', [
                'reference' => $reference,
                'status'    => $response->status(),
            ]);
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
