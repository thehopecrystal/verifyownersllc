@extends('layouts.app')
@section('title', 'Invoice '.$invoice->invoice_number)
@section('page-title', 'Invoice')

@section('content')
<div class="max-w-3xl mx-auto space-y-5">
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="font-bold text-gray-900 text-lg">{{ $invoice->invoice_number }}</h2>
                <p class="text-sm text-gray-500">Created {{ $invoice->created_at->format('d M Y') }}</p>
            </div>
            <div class="flex items-center gap-3">
                <span class="badge badge-{{ $invoice->status_color }} text-sm px-3 py-1.5">{{ ucfirst($invoice->status) }}</span>
                <a href="{{ route('invoices.print', $invoice) }}" target="_blank" class="btn-secondary btn-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    Print
                </a>
            </div>
        </div>
        <div class="card-body">
            {{-- Items table --}}
            <div class="table-container mb-5">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Description</th>
                            <th class="text-right">Qty</th>
                            <th class="text-right">Unit Price</th>
                            <th class="text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($invoice->items ?? [] as $item)
                        <tr>
                            <td class="text-sm text-gray-900">{{ $item['description'] ?? '' }}</td>
                            <td class="text-sm text-gray-600 text-right">{{ $item['qty'] ?? 1 }}</td>
                            <td class="text-sm text-gray-600 text-right">₦{{ number_format($item['unit_price'] ?? 0, 2) }}</td>
                            <td class="text-sm font-medium text-gray-900 text-right">₦{{ number_format(($item['qty'] ?? 1) * ($item['unit_price'] ?? 0), 2) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{-- Totals --}}
            <div class="flex justify-end">
                <div class="w-64 space-y-2 text-sm">
                    <div class="flex justify-between text-gray-600"><span>Subtotal</span><span>₦{{ number_format($invoice->subtotal, 2) }}</span></div>
                    @if($invoice->tax > 0)
                    <div class="flex justify-between text-gray-600"><span>Tax</span><span>₦{{ number_format($invoice->tax, 2) }}</span></div>
                    @endif
                    <div class="flex justify-between font-bold text-gray-900 text-base border-t border-gray-200 pt-2"><span>Total</span><span>₦{{ number_format($invoice->total, 2) }}</span></div>
                </div>
            </div>
            @if($invoice->notes)
            <div class="mt-5 pt-4 border-t border-gray-100">
                <p class="text-xs text-gray-500 font-medium mb-1">Notes</p>
                <p class="text-sm text-gray-600">{{ $invoice->notes }}</p>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
