<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService
    ) {}

    /**
     * List the authenticated user's payments.
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'status'  => ['nullable', 'in:pending,success,failed,refunded'],
            'gateway' => ['nullable', 'in:paystack,flutterwave,stripe,wallet,bank_transfer'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Payment::where('user_id', $request->user()->id);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('gateway')) {
            $query->where('gateway', $request->gateway);
        }

        $payments = $query->latest()->paginate(min((int) $request->input('per_page', 15), 100));

        return response()->json([
            'data' => $payments->map(fn (Payment $payment) => $this->formatPayment($payment)),
            'pagination' => [
                'current_page' => $payments->currentPage(),
                'last_page'    => $payments->lastPage(),
                'per_page'     => $payments->perPage(),
                'total'        => $payments->total(),
            ],
        ]);
    }

    /**
     * Show a single payment record.
     */
    public function show(Request $request, Payment $payment): JsonResponse
    {
        if ($payment->user_id !== $request->user()->id) {
            abort(403, 'You do not have access to this payment.');
        }

        return response()->json($this->formatPayment($payment, detailed: true));
    }

    /**
     * Verify a payment against the gateway.
     */
    public function verify(Request $request, string $reference): JsonResponse
    {
        $payment = Payment::where('reference', $reference)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$payment) {
            return response()->json(['message' => 'Payment not found.'], 404);
        }

        if ($payment->status === 'success') {
            return response()->json([
                'verified'  => true,
                'reference' => $payment->reference,
                'amount'    => $payment->amount,
                'status'    => $payment->status,
            ]);
        }

        if ($payment->gateway !== 'paystack') {
            return response()->json([
                'verified' => false,
                'message'  => 'Verification only supported for Paystack payments.',
            ], 400);
        }

        $result = $this->paymentService->verifyWithPaystack($reference);

        if (!$result['success']) {
            return response()->json([
                'verified' => false,
                'message'  => $result['message'],
            ], 502);
        }

        DB::transaction(function () use ($payment, $result) {
            $this->paymentService->handleSuccessfulPayment($payment, $result['data']);
        });

        return response()->json([
            'verified'  => true,
            'reference' => $payment->reference,
            'amount'    => $payment->amount,
            'status'    => $payment->fresh()->status,
        ]);
    }

    private function formatPayment(Payment $payment, bool $detailed = false): array
    {
        $data = [
            'id'          => $payment->id,
            'reference'   => $payment->reference,
            'amount'      => (float) $payment->amount,
            'currency'    => $payment->currency,
            'status'      => $payment->status,
            'gateway'     => $payment->gateway,
            'description' => $payment->description,
            'created_at'  => $payment->created_at->toISOString(),
        ];

        if ($detailed) {
            $data['gateway_reference'] = $payment->gateway_reference;
            $data['updated_at'] = $payment->updated_at->toISOString();
        }

        return $data;
    }
}