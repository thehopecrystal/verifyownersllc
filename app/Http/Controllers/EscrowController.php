<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\EscrowTransaction;
use App\Models\OwnershipTransferRequest;
use App\Models\Payment;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class EscrowController extends Controller
{
    use RedirectsToPaystack;

    public function __construct(private readonly PaymentService $paymentService) {}

    /**
     * Show the escrow detail for a transfer request.
     */
    public function show(OwnershipTransferRequest $transfer): View
    {
        $this->authorizeEscrowAccess($transfer);

        $transfer->load(['asset', 'currentOwner', 'newOwner']);
        $escrow = EscrowTransaction::where('transfer_request_id', $transfer->id)->latest()->first();

        return view('escrow.show', compact('transfer', 'escrow'));
    }

    /**
     * Buyer funds escrow via Paystack.
     */
    public function fund(Request $request, OwnershipTransferRequest $transfer): RedirectResponse
    {
        $user = auth()->user();

        // Only the new owner (buyer) may fund escrow
        if ($transfer->new_owner_id !== $user->id) {
            abort(403, 'Only the buyer may fund escrow.');
        }

        if ($transfer->status !== 'new_owner_confirmed') {
            return back()->with('error', 'Escrow can only be funded once the new owner has confirmed.');
        }

        [$reference, $escrow, $amountKobo] = DB::transaction(function () use ($user, $transfer) {
            $existing = EscrowTransaction::where('transfer_request_id', $transfer->id)
                ->whereIn('status', ['funded', 'released'])
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return [null, null, null];
            }

            $amount = $transfer->transfer_amount;
            $reference = 'VO-ESC-'.strtoupper(Str::random(10));

            $payment = Payment::create([
                'user_id' => $user->id,
                'payable_type' => EscrowTransaction::class,
                'reference' => $reference,
                'amount' => $amount,
                'currency' => $transfer->transfer_currency ?? 'NGN',
                'status' => 'pending',
                'gateway' => 'paystack',
                'description' => "Escrow funding for transfer #{$transfer->reference}",
            ]);

            $escrow = EscrowTransaction::create([
                'transfer_request_id' => $transfer->id,
                'payer_id' => $user->id,
                'payee_id' => $transfer->current_owner_id,
                'amount' => $amount,
                'currency' => $transfer->transfer_currency ?? 'NGN',
                'status' => 'pending',
                'payment_reference' => $reference,
            ]);

            $payment->update(['payable_id' => $escrow->id]);

            return [$reference, $escrow, (int) ($amount * 100)];
        });

        if ($reference === null) {
            return back()->with('error', 'Escrow is already funded for this transfer.');
        }

        $response = Http::withToken(config('services.paystack.secret'))
            ->post(config('services.paystack.url').'/transaction/initialize', [
                'email' => $user->email,
                'amount' => $amountKobo,
                'reference' => $reference,
                'callback_url' => route('escrow.fund.callback', $transfer),
                'metadata' => [
                    'user_id' => $user->id,
                    'type' => 'escrow_funding',
                    'transfer_id' => $transfer->id,
                    'escrow_id' => $escrow->id,
                ],
            ]);

        if (! $response->successful() || ! $response->json('status')) {
            Log::error('Escrow funding Paystack init failed', $response->json() ?? []);

            return back()->with('error', 'Could not connect to payment gateway. Please try again.');
        }

        return $this->paystackRedirect($response->json('data.authorization_url'), 'transfers.index');
    }

    /**
     * Callback after buyer pays escrow via Paystack.
     */
    public function fundCallback(Request $request, OwnershipTransferRequest $transfer): RedirectResponse
    {
        $reference = $request->query('reference') ?? $request->query('trxref');

        if (! $reference) {
            return redirect()->route('escrow.show', $transfer)
                ->with('error', 'No payment reference found.');
        }

        $response = Http::withToken(config('services.paystack.secret'))
            ->get(config('services.paystack.url')."/transaction/verify/{$reference}");

        if (! $response->successful() || $response->json('data.status') !== 'success') {
            return redirect()->route('escrow.show', $transfer)
                ->with('error', 'Payment verification failed or payment was not successful.');
        }

        $data = $response->json('data');

        $credited = DB::transaction(function () use ($reference, $data, $transfer) {
            $payment = Payment::where('reference', $reference)->lockForUpdate()->first();
            $escrow = EscrowTransaction::where('payment_reference', $reference)->lockForUpdate()->first();

            // Validates the paid amount before the escrow can be funded
            if ($payment && $payment->status !== 'success') {
                if (! $this->paymentService->handleSuccessfulPayment($payment, $data)) {
                    return false;
                }
            }

            if ($escrow && $escrow->status === 'pending') {
                $escrow->update([
                    'status' => 'funded',
                    'funded_at' => now(),
                ]);

                $transfer->update(['status' => 'in_review']);
            }

            return true;
        });

        if (! $credited) {
            return redirect()->route('escrow.show', $transfer)
                ->with('error', 'Payment could not be verified for funding. Please contact support.');
        }

        return redirect()->route('escrow.show', $transfer)
            ->with('success', 'Escrow funded successfully. The transfer is now under review.');
    }

    /**
     * Admin releases escrow funds to seller.
     */
    public function release(OwnershipTransferRequest $transfer): RedirectResponse
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        // Block release if the transfer is under dispute
        if ($transfer->status === 'disputed') {
            return back()->with('error', 'Cannot release funds while the transfer is disputed. Resolve the dispute first.');
        }

        $result = DB::transaction(function () use ($transfer) {
            $escrow = EscrowTransaction::where('transfer_request_id', $transfer->id)
                ->where('status', 'funded')
                ->lockForUpdate()
                ->first();

            if (! $escrow) {
                return ['error' => 'No funded escrow transaction found, or funds have already been released.'];
            }

            // Re-check dispute status inside the lock
            $freshTransfer = OwnershipTransferRequest::lockForUpdate()->find($transfer->id);
            if ($freshTransfer->status === 'disputed') {
                return ['error' => 'Transfer was disputed — cannot release funds.'];
            }

            $escrow->update(['status' => 'released', 'released_at' => now()]);

            // Atomic wallet credit — avoids race condition
            User::where('id', $escrow->payee_id)
                ->lockForUpdate()
                ->increment('wallet_balance', $escrow->amount);

            $newBalance = (float) User::where('id', $escrow->payee_id)->value('wallet_balance');

            WalletTransaction::create([
                'user_id' => $escrow->payee_id,
                'type' => 'credit',
                'amount' => $escrow->amount,
                'balance_after' => $newBalance,
                'description' => "Escrow release for transfer #{$transfer->reference}",
                'reference' => 'ESC-REL-'.strtoupper(Str::random(8)),
                'transactionable_type' => EscrowTransaction::class,
                'transactionable_id' => $escrow->id,
            ]);

            $transfer->update(['status' => 'completed', 'completed_at' => now()]);

            return ['success' => 'Escrow released and funds credited to the seller.'];
        });

        $key = array_key_first($result);

        return back()->with($key, $result[$key]);
    }

    /**
     * Raise a dispute on the escrow.
     */
    public function dispute(Request $request, OwnershipTransferRequest $transfer): RedirectResponse
    {
        $this->authorizeEscrowAccess($transfer);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:20', 'max:1000'],
        ]);

        $escrow = EscrowTransaction::where('transfer_request_id', $transfer->id)
            ->where('status', 'funded')
            ->first();

        if (! $escrow) {
            return back()->with('error', 'No active escrow to dispute.');
        }

        $escrow->update([
            'status' => 'disputed',
            'dispute_reason' => $validated['reason'],
        ]);

        AuditLog::record('escrow_dispute_raised', "Dispute raised on escrow for transfer #{$transfer->id}: {$validated['reason']}");

        return back()->with('success', 'Dispute raised. Our team will review and contact you within 24 hours.');
    }

    /**
     * Ensure only the buyer, seller, or admin may access escrow details.
     */
    private function authorizeEscrowAccess(OwnershipTransferRequest $transfer): void
    {
        $user = auth()->user();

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
