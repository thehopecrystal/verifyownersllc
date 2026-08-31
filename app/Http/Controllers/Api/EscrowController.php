<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\EscrowTransaction;
use App\Models\OwnershipTransferRequest;
use App\Models\Payment;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class EscrowController extends Controller
{
    /**
     * Show the escrow for a transfer request.
     */
    public function show(Request $request, OwnershipTransferRequest $transfer): JsonResponse
    {
        $this->authorizeEscrowAccess($request, $transfer);

        $escrow = EscrowTransaction::where('transfer_request_id', $transfer->id)->latest()->first();

        return response()->json([
            'data' => [
                'transfer' => [
                    'id'          => $transfer->id,
                    'reference'   => $transfer->reference,
                    'status'      => $transfer->status,
                    'amount'      => $transfer->transfer_amount !== null ? (float) $transfer->transfer_amount : null,
                    'currency'    => $transfer->transfer_currency ?? 'NGN',
                ],
                'escrow' => $escrow ? [
                    'id'               => $escrow->id,
                    'status'           => $escrow->status,
                    'amount'           => (float) $escrow->amount,
                    'currency'         => $escrow->currency,
                    'payment_reference' => $escrow->payment_reference,
                    'funded_at'        => $escrow->funded_at?->toISOString(),
                    'released_at'      => $escrow->released_at?->toISOString(),
                    'refunded_at'      => $escrow->refunded_at?->toISOString(),
                    'dispute_reason'   => $escrow->dispute_reason,
                ] : null,
            ],
        ]);
    }

    /**
     * Buyer funds the escrow via Paystack.
     */
    public function fund(Request $request, OwnershipTransferRequest $transfer): JsonResponse
    {
        $user = $request->user();

        if ($transfer->new_owner_id !== $user->id) {
            return response()->json(['message' => 'Only the buyer may fund escrow.'], 403);
        }

        if ($transfer->status !== 'new_owner_confirmed') {
            return response()->json(['message' => 'Escrow can only be funded once the new owner has confirmed.'], 422);
        }

        [$reference, $escrow] = DB::transaction(function () use ($user, $transfer) {
            $existing = EscrowTransaction::where('transfer_request_id', $transfer->id)
                ->whereIn('status', ['funded', 'released'])
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return [null, null];
            }

            $amount    = $transfer->transfer_amount;
            $reference = 'VO-ESC-' . strtoupper(Str::random(10));

            $payment = Payment::create([
                'user_id'      => $user->id,
                'payable_type' => EscrowTransaction::class,
                'reference'    => $reference,
                'amount'       => $amount,
                'currency'     => $transfer->transfer_currency ?? 'NGN',
                'status'       => 'pending',
                'gateway'      => 'paystack',
                'description'  => "Escrow funding for transfer #{$transfer->reference}",
            ]);

            $escrow = EscrowTransaction::create([
                'transfer_request_id' => $transfer->id,
                'payer_id'            => $user->id,
                'payee_id'            => $transfer->current_owner_id,
                'amount'              => $amount,
                'currency'            => $transfer->transfer_currency ?? 'NGN',
                'status'              => 'pending',
                'payment_reference'   => $reference,
            ]);

            $payment->update(['payable_id' => $escrow->id]);

            return [$reference, $escrow];
        });

        if ($reference === null) {
            return response()->json(['message' => 'Escrow is already funded for this transfer.'], 409);
        }

        $response = Http::withToken(config('services.paystack.secret'))
            ->post(config('services.paystack.url') . '/transaction/initialize', [
                'email'        => $user->email,
                'amount'       => (int) ((float) $transfer->transfer_amount * 100),
                'reference'    => $reference,
                'callback_url' => route('escrow.fund.callback', $transfer),
                'metadata'     => [
                    'user_id'     => $user->id,
                    'type'        => 'escrow_funding',
                    'source'      => 'api',
                    'transfer_id' => $transfer->id,
                    'escrow_id'   => $escrow->id,
                ],
            ]);

        if (!$response->successful() || !$response->json('status')) {
            Log::error('API escrow funding Paystack init failed', ['error' => $response->json(), 'user_id' => $user->id]);
            return response()->json(['message' => 'Could not connect to payment gateway. Please try again.'], 502);
        }

        return response()->json([
            'message'           => 'Escrow funding initialized. Complete the payment at the authorization URL.',
            'reference'         => $reference,
            'authorization_url' => $response->json('data.authorization_url'),
            'access_code'       => $response->json('data.access_code'),
            'amount'            => (float) $transfer->transfer_amount,
        ], 201);
    }

    /**
     * Release the escrowed funds to the seller.
     */
    public function release(Request $request, OwnershipTransferRequest $transfer): JsonResponse
    {
        $this->authorizeEscrowAccess($request, $transfer);

        $result = DB::transaction(function () use ($transfer) {
            $escrow = EscrowTransaction::where('transfer_request_id', $transfer->id)
                ->where('status', 'funded')
                ->lockForUpdate()
                ->first();

            if (!$escrow) {
                return ['error' => 'No funded escrow transaction found, or funds have already been released.'];
            }

            $freshTransfer = OwnershipTransferRequest::lockForUpdate()->find($transfer->id);
            if ($freshTransfer->status === 'disputed') {
                return ['error' => 'Transfer was disputed — cannot release funds.'];
            }

            $escrow->update(['status' => 'released', 'released_at' => now()]);

            User::where('id', $escrow->payee_id)->lockForUpdate()->increment('wallet_balance', $escrow->amount);
            $newBalance = (float) User::where('id', $escrow->payee_id)->value('wallet_balance');

            WalletTransaction::create([
                'user_id'              => $escrow->payee_id,
                'type'                 => 'credit',
                'amount'               => $escrow->amount,
                'balance_after'        => $newBalance,
                'description'          => "Escrow release for transfer #{$transfer->reference}",
                'reference'            => 'ESC-REL-' . strtoupper(Str::random(8)),
                'transactionable_type' => EscrowTransaction::class,
                'transactionable_id'   => $escrow->id,
            ]);

            $transfer->update(['status' => 'completed', 'completed_at' => now()]);

            return ['message' => 'Escrow released and funds credited to the seller.'];
        });

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], 409);
        }

        return response()->json(['message' => $result['message']]);
    }

    /**
     * Raise a dispute on the escrow.
     */
    public function dispute(Request $request, OwnershipTransferRequest $transfer): JsonResponse
    {
        $this->authorizeEscrowAccess($request, $transfer);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:20', 'max:1000'],
        ]);

        $escrow = EscrowTransaction::where('transfer_request_id', $transfer->id)
            ->where('status', 'funded')
            ->first();

        if (!$escrow) {
            return response()->json(['message' => 'No active escrow to dispute.'], 404);
        }

        $escrow->update([
            'status'         => 'disputed',
            'dispute_reason' => $validated['reason'],
        ]);

        AuditLog::record('escrow_dispute_raised_api', "Dispute raised via API on escrow for transfer #{$transfer->id}: {$validated['reason']}");

        return response()->json(['message' => 'Dispute raised. Our team will review and contact you within 24 hours.']);
    }

    /**
     * Ensure only the buyer, seller, or admin may access escrow details.
     */
    private function authorizeEscrowAccess(Request $request, OwnershipTransferRequest $transfer): void
    {
        $user = $request->user();

        if (
            $user->isAdmin() ||
            $transfer->current_owner_id === $user->id ||
            $transfer->new_owner_id === $user->id
        ) {
            return;
        }

        abort(403);
    }
}
