<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\WalletTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class WalletController extends Controller
{
    use RedirectsToPaystack;

    public function index(): View
    {
        $user         = auth()->user();
        $transactions = WalletTransaction::where('user_id', $user->id)->latest()->paginate(20);

        return view('wallet.index', compact('user', 'transactions'));
    }

    public function topup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:100', 'max:10000000'],
        ]);

        $user      = auth()->user();
        $amount    = round((float) $validated['amount'], 2);
        $reference = 'VO-WT-' . strtoupper(Str::random(10));

        Payment::create([
            'user_id'     => $user->id,
            'reference'   => $reference,
            'amount'      => $amount,
            'currency'    => 'NGN',
            'status'      => 'pending',
            'gateway'     => 'paystack',
            'description' => 'Wallet top-up',
        ]);

        $response = Http::withToken(config('services.paystack.secret'))
            ->post(config('services.paystack.url') . '/transaction/initialize', [
                'email'        => $user->email,
                'amount'       => (int) ($amount * 100),
                'reference'    => $reference,
                'callback_url' => route('wallet.callback'),
                'metadata'     => [
                    'user_id'       => $user->id,
                    'type'          => 'wallet_topup',
                    'cancel_action' => route('wallet.index'),
                ],
            ]);

        if (!$response->successful() || !$response->json('status')) {
            Log::error('Wallet topup Paystack init failed', $response->json() ?? []);
            return redirect()->route('wallet.index')
                ->with('error', 'Could not connect to payment gateway. Please try again.');
        }

        return $this->paystackRedirect($response->json('data.authorization_url'), 'wallet.index');
    }

    public function callback(Request $request): RedirectResponse
    {
        $reference = $request->query('reference') ?? $request->query('trxref');

        // Validate reference format before hitting the DB or Paystack API
        if (!$reference || !preg_match('/^VO-WT-[A-Z0-9]{10}$/', $reference)) {
            return redirect()->route('wallet.index')->with('error', 'Invalid payment reference.');
        }

        // Verify with Paystack first — never trust callback params alone
        $response = Http::withToken(config('services.paystack.secret'))
            ->get(config('services.paystack.url') . "/transaction/verify/{$reference}");

        if (!$response->successful() || $response->json('data.status') !== 'success') {
            return redirect()->route('wallet.index')
                ->with('error', 'Payment verification failed. Please contact support.');
        }

        $data = $response->json('data');

        // Atomic, locked transaction to prevent double-credit race conditions
        $result = DB::transaction(function () use ($reference, $data) {
            $payment = Payment::where('reference', $reference)
                ->lockForUpdate()
                ->first();

            if (!$payment) {
                return ['error' => 'Payment record not found.'];
            }

            if ($payment->status === 'success') {
                return ['success' => 'Wallet already topped up for this transaction.'];
            }

            $payment->update([
                'status'            => 'success',
                'gateway_reference' => $data['id'] ?? null,
                'gateway_response'  => $data,
            ]);

            // Atomic increment prevents read-modify-write race
            \App\Models\User::where('id', $payment->user_id)
                ->lockForUpdate()
                ->increment('wallet_balance', $payment->amount);

            $newBalance = \App\Models\User::find($payment->user_id)->wallet_balance;

            WalletTransaction::create([
                'user_id'              => $payment->user_id,
                'type'                 => 'credit',
                'amount'               => $payment->amount,
                'balance_after'        => $newBalance,
                'description'          => 'Wallet top-up via Paystack',
                'reference'            => $reference,
                'transactionable_type' => Payment::class,
                'transactionable_id'   => $payment->id,
            ]);

            return ['success' => '₦' . number_format($payment->amount, 2) . ' added to your wallet.'];
        });

        $key = array_key_first($result);
        return redirect()->route('wallet.index')->with($key, $result[$key]);
    }

    public function bankTransferSubmit(Request $request): RedirectResponse
    {
        if (!Setting::get('bank_transfer_enabled')) {
            return redirect()->route('wallet.index')->with('error', 'Bank transfer payments are currently unavailable.');
        }

        $validated = $request->validate([
            'amount'    => ['required', 'numeric', 'min:100', 'max:10000000'],
            'user_note' => ['required', 'string', 'max:500'],
            'proof'     => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $user      = auth()->user();
        $amount    = round((float) $validated['amount'], 2);
        $reference = 'VO-BT-' . strtoupper(Str::random(10));

        $gatewayResponse = ['user_note' => $validated['user_note'], 'proof_path' => null];

        if ($request->hasFile('proof')) {
            $proofFile    = $request->file('proof');
            $allowedMimes = ['image/jpeg', 'image/png', 'application/pdf'];
            $finfo        = finfo_open(FILEINFO_MIME_TYPE);
            $actualMime   = finfo_file($finfo, $proofFile->getRealPath());
            finfo_close($finfo);

            if (!in_array($actualMime, $allowedMimes, true)) {
                return back()->withErrors(['proof' => 'Proof file content does not match an allowed type (JPG, PNG, PDF).']);
            }

            $gatewayResponse['proof_path']     = $proofFile->store('bank_transfer_proofs', 'local');
            $gatewayResponse['original_name']  = basename($proofFile->getClientOriginalName());
        }

        Payment::create([
            'user_id'          => $user->id,
            'reference'        => $reference,
            'amount'           => $amount,
            'currency'         => 'NGN',
            'status'           => 'pending',
            'gateway'          => 'bank_transfer',
            'description'      => 'Wallet top-up via bank transfer',
            'gateway_response' => $gatewayResponse,
        ]);

        AuditLog::record('bank_transfer_submitted', "Bank transfer submitted ₦{$amount}", ['reference' => $reference]);

        return redirect()->route('wallet.index')
            ->with('success', "Transfer submitted (ref: {$reference}). Your wallet will be credited after admin verification — usually within 24 hours.");
    }
}
