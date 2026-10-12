<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Notifications\BankTransferStatusChanged;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class BankTransferController extends Controller
{
    public function index(): View
    {
        $payments = Payment::where('gateway', 'bank_transfer')
            ->with('user')
            ->latest()
            ->paginate(25);

        $pendingCount = Payment::where('gateway', 'bank_transfer')->where('status', 'pending')->count();

        return view('admin.bank-transfers.index', compact('payments', 'pendingCount'));
    }

    public function proof(Payment $payment): Response
    {
        abort_unless($payment->gateway === 'bank_transfer', 404);

        $resp = $payment->gateway_response ?? [];
        $path = $resp['proof_path'] ?? null;

        abort_if(! $path || ! Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path));
    }

    public function approve(Request $request, Payment $payment): RedirectResponse
    {
        try {
            DB::transaction(function () use ($payment) {
                // Re-fetch inside transaction with lock to prevent double-approval race
                $payment = Payment::where('id', $payment->id)->lockForUpdate()->firstOrFail();

                if ($payment->gateway !== 'bank_transfer' || $payment->status !== 'pending') {
                    throw new \RuntimeException('already_processed');
                }

                $payment->update([
                    'status' => 'success',
                    'gateway_reference' => 'admin-approved-'.now()->timestamp,
                ]);

                User::where('id', $payment->user_id)->lockForUpdate()->increment('wallet_balance', $payment->amount);

                $newBalance = User::find($payment->user_id)->wallet_balance;

                WalletTransaction::create([
                    'user_id' => $payment->user_id,
                    'type' => 'credit',
                    'amount' => $payment->amount,
                    'balance_after' => $newBalance,
                    'description' => 'Wallet top-up via bank transfer (verified)',
                    'reference' => $payment->reference,
                    'transactionable_type' => Payment::class,
                    'transactionable_id' => $payment->id,
                ]);

                AuditLog::record('bank_transfer_approved', "Bank transfer approved: {$payment->reference} — ₦{$payment->amount}");

                try {
                    $payment->user->notify(new BankTransferStatusChanged($payment, 'approved'));
                } catch (\Exception) {
                }
            });
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === 'already_processed') {
                return back()->with('error', 'This payment has already been processed.');
            }
            throw $e;
        }

        return back()->with('success', '₦'.number_format($payment->amount, 2)." credited to user's wallet.");
    }

    public function reject(Request $request, Payment $payment): RedirectResponse
    {
        if ($payment->gateway !== 'bank_transfer' || $payment->status !== 'pending') {
            return back()->with('error', 'This payment cannot be rejected.');
        }

        $request->validate(['reason' => ['nullable', 'string', 'max:500']]);

        $resp = $payment->gateway_response ?? [];
        $resp['rejection_reason'] = $request->input('reason', 'Rejected by admin');

        $payment->update(['status' => 'failed', 'gateway_response' => $resp]);

        AuditLog::record('bank_transfer_rejected', "Bank transfer rejected: {$payment->reference}");

        try {
            $payment->user->notify(new BankTransferStatusChanged($payment->fresh(), 'rejected'));
        } catch (\Exception) {
        }

        return back()->with('success', 'Bank transfer has been rejected.');
    }
}
