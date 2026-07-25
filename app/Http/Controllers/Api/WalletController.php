<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\WalletTransaction;
use App\Models\Setting;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class WalletController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService
    ) {}

    /**
     * Get wallet balance and transaction history.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $transactions = WalletTransaction::where('user_id', $user->id)
            ->latest()
            ->paginate(min((int) $request->input('per_page', 20), 100));

        return response()->json([
            'balance'      => (float) $user->wallet_balance,
            'currency'     => 'NGN',
            'transactions' => [
                'data' => $transactions->map(fn (WalletTransaction $tx) => [
                    'id'             => $tx->id,
                    'type'           => $tx->type,
                    'amount'         => (float) $tx->amount,
                    'balance_after'  => (float) $tx->balance_after,
                    'description'    => $tx->description,
                    'reference'      => $tx->reference,
                    'created_at'     => $tx->created_at->toISOString(),
                ]),
                'pagination' => [
                    'current_page' => $transactions->currentPage(),
                    'last_page'    => $transactions->lastPage(),
                    'per_page'     => $transactions->perPage(),
                    'total'        => $transactions->total(),
                ],
            ],
        ]);
    }

    /**
     * Initialize a wallet top-up via Paystack.
     */
    public function topup(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:100', 'max:10000000'],
        ]);

        $user      = $request->user();
        $amount    = round((float) $validated['amount'], 2);
        $reference = $this->paymentService->generateReference(config('payments.prefixes.wallet'));
        $amountKobo = (int) ($amount * 100);

        Payment::create([
            'user_id'     => $user->id,
            'reference'   => $reference,
            'amount'      => $amount,
            'currency'    => 'NGN',
            'status'      => 'pending',
            'gateway'     => 'paystack',
            'description' => 'API Wallet top-up',
        ]);

        $idempotencyKey = 'wallet_topup_' . md5($user->id . $amountKobo);

        $response = \Illuminate\Support\Facades\Http::withToken(config('services.paystack.secret'))
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->post(config('services.paystack.url') . '/transaction/initialize', [
                'email'        => $user->email,
                'amount'       => $amountKobo,
                'reference'    => $reference,
                'callback_url' => route('wallet.callback'),
                'metadata'     => [
                    'user_id' => $user->id,
                    'type'    => 'wallet_topup',
                    'source'  => 'api',
                ],
            ]);

        if (!$response->successful()) {
            Log::error('API Wallet topup Paystack init failed', [
                'error' => $response->json(), 'user_id' => $user->id,
            ]);
            return response()->json(['message' => 'Could not initialize payment.'], 502);
        }

        $authData = $response->json('data');

        return response()->json([
            'reference'         => $reference,
            'authorization_url' => $authData['authorization_url'],
            'access_code'       => $authData['access_code'],
            'amount'            => $amount,
        ]);
    }

    /**
     * Get bank transfer details for manual top-up.
     */
    public function bankTransferDetails(Request $request): JsonResponse
    {
        if (!Setting::get('bank_transfer_enabled')) {
            return response()->json(['message' => 'Bank transfers are currently unavailable.'], 503);
        }

        return response()->json([
            'bank_name'    => Setting::get('bank_name', 'Guaranty Trust Bank'),
            'account_name' => Setting::get('bank_account_name', 'VerifyOwners LLC'),
            'account_number' => Setting::get('bank_account_number', ''),
            'instructions' => 'Transfer the exact amount and include your reference in the narration.',
        ]);
    }
}