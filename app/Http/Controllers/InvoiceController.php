<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    /**
     * List invoices. Admins see all users' invoices; regular users see only their own.
     */
    public function index(): View
    {
        if (auth()->user()->isAdmin()) {
            $invoices = Invoice::with('user')->latest()->paginate(20);
        } else {
            $invoices = Invoice::where('user_id', auth()->id())
                ->latest()
                ->paginate(20);
        }

        return view('invoices.index', compact('invoices'));
    }

    /**
     * Show a single invoice (owner or admin only).
     */
    public function show(Invoice $invoice): View
    {
        abort_unless(
            $invoice->user_id === auth()->id() || auth()->user()->isAdmin(),
            403
        );

        $invoice->load('user');

        return view('invoices.show', compact('invoice'));
    }

    /**
     * Return a print-optimised standalone view of the invoice.
     */
    public function print(Invoice $invoice): View
    {
        abort_unless(
            $invoice->user_id === auth()->id() || auth()->user()->isAdmin(),
            403
        );

        $invoice->load('user');

        return view('invoices.print', compact('invoice'));
    }

    /**
     * Admin: create an invoice for a user.
     */
    public function generate(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $validated = $request->validate([
            'user_id'               => ['required', 'integer', 'exists:users,id'],
            'items'                 => ['required', 'array', 'min:1'],
            'items.*.description'   => ['required', 'string', 'max:255'],
            'items.*.qty'           => ['required', 'numeric', 'min:1'],
            'items.*.unit_price'    => ['required', 'numeric', 'min:0'],
            'due_at'                => ['required', 'date'],
            'notes'                 => ['nullable', 'string', 'max:1000'],
        ]);

        // Compute totals
        $subtotal = collect($validated['items'])->sum(
            fn ($item) => $item['qty'] * $item['unit_price']
        );
        $tax   = round($subtotal * 0.075, 2); // 7.5% VAT
        $total = $subtotal + $tax;

        // Enrich items with line total
        $items = array_map(function ($item) {
            $item['total'] = round($item['qty'] * $item['unit_price'], 2);
            return $item;
        }, $validated['items']);

        $invoice = Invoice::create([
            'user_id'        => $validated['user_id'],
            'reference'      => 'REF-' . strtoupper(\Illuminate\Support\Str::random(8)),
            'invoice_number' => Invoice::generateInvoiceNumber(),
            'items'          => $items,
            'subtotal'       => $subtotal,
            'tax'            => $tax,
            'total'          => $total,
            'currency'       => 'NGN',
            'status'         => 'sent',
            'due_at'         => $validated['due_at'],
            'notes'          => $validated['notes'] ?? null,
        ]);

        return redirect()->route('admin.invoices.show', $invoice)
            ->with('success', "Invoice {$invoice->invoice_number} created successfully.");
    }
}
