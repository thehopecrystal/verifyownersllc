@extends('layouts.app')
@section('title', 'Bank Transfer Instructions')
@section('page-title', 'Complete Your Subscription Payment')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100">
            <h2 class="font-semibold text-gray-900">Bank Transfer Instructions</h2>
            <p class="text-gray-500 text-sm mt-0.5">Complete your subscription payment via bank transfer</p>
        </div>

        <div class="p-6 space-y-6">
            {{-- Payment Details --}}
            <div class="bg-blue-50 border border-blue-200 rounded-xl p-5 space-y-3">
                <p class="text-xs font-semibold text-blue-700 uppercase tracking-wider">Payment Reference</p>
                <div class="flex items-center gap-3">
                    <code class="text-2xl font-bold text-blue-900 font-mono tracking-wider">{{ $payment->reference }}</code>
                    <button onclick="copyReference()" class="p-2 text-blue-600 hover:bg-blue-100 rounded-lg transition-colors" title="Copy reference">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012 2h8a2 2 0 012-2v2m-6 12h8a2 2 0 002-2V9a2 2 0 00-2-2h-2"/>
                        </svg>
                    </button>
                </div>
                <p class="text-sm text-blue-700">Amount: <span class="font-bold">₦{{ number_format($payment->amount, 2) }}</span></p>
                @if($plan)
                <p class="text-sm text-blue-700">Plan: <span class="font-bold">{{ $plan->name }}</span></p>
                @endif
            </div>

            {{-- Bank Details --}}
            <div class="bg-gray-50 border border-gray-200 rounded-xl p-5 space-y-3">
                <p class="text-xs font-semibold text-gray-700 uppercase tracking-wider">Our Bank Account Details</p>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <p class="text-xs text-gray-500 mb-0.5">Bank Name</p>
                        <p class="text-sm font-bold text-gray-900">{{ \App\Models\Setting::get('bank_name', '—') }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 mb-0.5">Account Number</p>
                        <p class="text-sm font-bold text-gray-900 font-mono tracking-widest">{{ \App\Models\Setting::get('bank_account_number', '—') }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 mb-0.5">Account Name</p>
                        <p class="text-sm font-bold text-gray-900">{{ \App\Models\Setting::get('bank_account_name', '—') }}</p>
                    </div>
                </div>
                @if(\App\Models\Setting::get('bank_transfer_instructions'))
                <div class="pt-2 border-t border-gray-200">
                    <p class="text-xs text-gray-600">{{ \App\Models\Setting::get('bank_transfer_instructions') }}</p>
                </div>
                @endif
            </div>

            {{-- Instructions --}}
            <div class="space-y-3">
                <h3 class="font-semibold text-gray-900">Next Steps</h3>
                <ol class="list-decimal list-inside space-y-2 text-sm text-gray-600">
                    <li>Transfer exactly <strong>₦{{ number_format($payment->amount, 2) }}</strong> to the account above.</li>
                    <li>Use the reference <strong>{{ $payment->reference }}</strong> as the transfer note/narration.</li>
                    <li>After completing the transfer, go to your Wallet page and submit proof of payment.</li>
                    <li>Your subscription will be activated within 24 hours after admin verification.</li>
                </ol>
            </div>

            {{-- Action Buttons --}}
            <div class="flex gap-3 pt-4">
                <a href="{{ route('wallet.index') }}" class="flex-1 inline-flex items-center justify-center gap-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold px-6 py-3 rounded-lg text-sm transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                    </svg>
                    Go to Wallet
                </a>
                <a href="{{ route('verification.notice') }}" class="flex-1 inline-flex items-center justify-center gap-2 bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold px-6 py-3 rounded-lg text-sm transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    Back to Dashboard
                </a>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function copyReference() {
    const reference = '{{ $payment->reference }}';
    navigator.clipboard.writeText(reference).then(() => {
        alert('Reference copied to clipboard!');
    });
}
</script>
@endpush
@endsection
