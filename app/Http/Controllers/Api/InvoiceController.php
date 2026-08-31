<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    /**
     * List invoices (admins see all users', others see their own).
     */
    public function index(Request $request): JsonResponse
    {
        $query = $request->user()->isAdmin()
            ? Invoice::with('user')
            : Invoice::where('user_id', $request->user()->id);

        $invoices = $query->latest()
            ->paginate(min((int) $request->input('per_page', 20), 100));

        return response()->json([
            'data' => collect($invoices->items())->map(fn (Invoice $invoice) => $this->format($invoice)),
            'pagination' => [
                'current_page' => $invoices->currentPage(),
                'last_page'    => $invoices->lastPage(),
                'per_page'     => $invoices->perPage(),
                'total'        => $invoices->total(),
            ],
        ]);
    }

    /**
     * Show a single invoice (owner or admin only).
     */
    public function show(Request $request, Invoice $invoice): JsonResponse
    {
        abort_unless(
            $invoice->user_id === $request->user()->id || $request->user()->isAdmin(),
            403
        );

        $invoice->load('user');

        return response()->json(['data' => $this->format($invoice, detailed: true)]);
    }

    private function format(Invoice $invoice, bool $detailed = false): array
    {
        $data = [
            'id'             => $invoice->id,
            'invoice_number' => $invoice->invoice_number,
            'reference'      => $invoice->reference,
            'total'          => (float) $invoice->total,
            'currency'       => $invoice->currency,
            'status'         => $invoice->status,
            'due_at'         => $invoice->due_at?->toISOString(),
            'created_at'     => $invoice->created_at->toISOString(),
        ];

        if ($detailed) {
            $data['items']    = $invoice->items;
            $data['subtotal'] = (float) $invoice->subtotal;
            $data['tax']      = (float) $invoice->tax;
            $data['notes']    = $invoice->notes;
            $data['user']     = $invoice->user ? [
                'id'    => $invoice->user->id,
                'name'  => $invoice->user->name,
                'email' => $invoice->user->email,
            ] : null;
        }

        return $data;
    }
}
