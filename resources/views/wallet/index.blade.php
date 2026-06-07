@extends('layouts.app')
@section('title', 'My Wallet')
@section('page-title', 'My Wallet')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    {{-- ── Wallet Balance Card ───────────────────────────────────────────── --}}
    <div class="bg-gradient-to-br from-blue-600 to-indigo-700 rounded-2xl p-6 text-white shadow-xl shadow-blue-600/20">
        <div class="flex items-start justify-between mb-6">
            <div>
                <p class="text-blue-200 text-sm font-medium mb-1">Available Balance</p>
                <p class="text-4xl font-black tracking-tight">
                    ₦{{ number_format($user->wallet_balance, 2) }}
                </p>
            </div>
            <div class="w-12 h-12 bg-white/20 rounded-xl flex items-center justify-center">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                </svg>
            </div>
        </div>

        {{-- Quick Top-Up Amounts --}}
        <div class="border-t border-white/20 pt-5">
            <p class="text-blue-200 text-xs font-semibold uppercase tracking-wider mb-3">Quick Top-Up</p>
            <div class="flex flex-wrap gap-2 mb-4">
                @foreach([1000, 5000, 10000] as $quick)
                <form method="POST" action="{{ route('wallet.topup') }}">
                    @csrf
                    <input type="hidden" name="amount" value="{{ $quick }}">
                    <button type="submit"
                            class="bg-white/20 hover:bg-white/30 border border-white/30 text-white text-sm font-semibold px-4 py-2 rounded-lg transition-colors">
                        ₦{{ number_format($quick) }}
                    </button>
                </form>
                @endforeach
            </div>

            {{-- Custom Amount --}}
            <form method="POST" action="{{ route('wallet.topup') }}" class="flex gap-2">
                @csrf
                <div class="flex-1 relative">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 font-semibold text-sm">₦</span>
                    <input type="number" name="amount" min="100" step="50" placeholder="Custom amount (min ₦100)"
                           class="w-full bg-white/20 border border-white/30 text-white placeholder-blue-200 rounded-lg pl-7 pr-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-white/50">
                </div>
                <button type="submit"
                        class="bg-white text-blue-700 font-bold px-5 py-2 rounded-lg text-sm hover:bg-blue-50 transition-colors whitespace-nowrap">
                    Top Up
                </button>
            </form>
            @error('amount')
            <p class="text-red-300 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>
    </div>

    {{-- ── Bank Transfer Top-Up ────────────────────────────────────────── --}}
    @if(\App\Models\Setting::get('bank_transfer_enabled'))
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center gap-3">
            <div class="w-9 h-9 bg-blue-100 rounded-lg flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"/>
                </svg>
            </div>
            <div>
                <h2 class="font-semibold text-gray-900">Bank Transfer Top-Up</h2>
                <p class="text-gray-500 text-sm">Transfer directly to our account and submit your proof</p>
            </div>
        </div>

        <div class="p-6 space-y-5">
            {{-- Bank details card --}}
            <div class="bg-blue-50 border border-blue-200 rounded-xl p-5 space-y-3">
                <p class="text-xs font-semibold text-blue-700 uppercase tracking-wider">Our Bank Account Details</p>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <p class="text-xs text-blue-500 mb-0.5">Bank Name</p>
                        <p class="text-sm font-bold text-blue-900">{{ \App\Models\Setting::get('bank_name', '—') }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-blue-500 mb-0.5">Account Number</p>
                        <p class="text-sm font-bold text-blue-900 font-mono tracking-widest">{{ \App\Models\Setting::get('bank_account_number', '—') }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-blue-500 mb-0.5">Account Name</p>
                        <p class="text-sm font-bold text-blue-900">{{ \App\Models\Setting::get('bank_account_name', '—') }}</p>
                    </div>
                </div>
                @if(\App\Models\Setting::get('bank_transfer_instructions'))
                <div class="pt-2 border-t border-blue-200">
                    <p class="text-xs text-blue-600">{{ \App\Models\Setting::get('bank_transfer_instructions') }}</p>
                </div>
                @endif
            </div>

            {{-- Submission form --}}
            <form method="POST" action="{{ route('wallet.bank-transfer') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Amount Transferred (₦) <span class="text-red-500">*</span></label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500 font-semibold text-sm">₦</span>
                            <input type="number" name="amount" min="100" step="50" placeholder="e.g. 5000"
                                   value="{{ old('amount') }}"
                                   class="w-full border border-gray-200 rounded-lg pl-7 pr-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-400 outline-none @error('amount') border-red-400 @enderror">
                        </div>
                        @error('amount')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Proof of Payment <span class="text-gray-400 font-normal text-xs">— JPG/PNG/PDF · max 5 MB</span></label>
                        <input type="file" name="proof" accept=".jpg,.jpeg,.png,.pdf"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm text-gray-600 focus:ring-2 focus:ring-blue-500 outline-none @error('proof') border-red-400 @enderror">
                        @error('proof')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Transfer Note / Reference <span class="text-red-500">*</span></label>
                    <textarea name="user_note" rows="2" maxlength="500" placeholder="e.g. Transferred ₦5,000 on 7 June 2026 from GTBank, sender: John Doe"
                              class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-400 outline-none resize-none @error('user_note') border-red-400 @enderror">{{ old('user_note') }}</textarea>
                    @error('user_note')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div class="flex items-center gap-4 pt-1">
                    <button type="submit"
                            class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold px-6 py-2.5 rounded-lg text-sm transition-colors shadow shadow-blue-600/20">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Submit Transfer
                    </button>
                    <p class="text-xs text-gray-400">Your wallet will be credited within 24 hours after admin verification.</p>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- ── Transaction History ───────────────────────────────────────────── --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100">
            <h2 class="font-semibold text-gray-900">Transaction History</h2>
            <p class="text-gray-500 text-sm mt-0.5">All wallet credits and debits</p>
        </div>

        @if($transactions->isEmpty())
        <div class="py-16 text-center">
            <div class="w-14 h-14 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-7 h-7 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
            </div>
            <p class="text-gray-500 text-sm">No transactions yet. Top up your wallet to get started.</p>
        </div>
        @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="text-left text-xs font-semibold text-gray-500 uppercase tracking-wider px-6 py-3">Type</th>
                        <th class="text-left text-xs font-semibold text-gray-500 uppercase tracking-wider px-6 py-3">Description</th>
                        <th class="text-right text-xs font-semibold text-gray-500 uppercase tracking-wider px-6 py-3">Amount</th>
                        <th class="text-right text-xs font-semibold text-gray-500 uppercase tracking-wider px-6 py-3">Balance After</th>
                        <th class="text-left text-xs font-semibold text-gray-500 uppercase tracking-wider px-6 py-3">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach($transactions as $tx)
                    <tr class="hover:bg-gray-50/50 transition-colors">
                        <td class="px-6 py-4">
                            @if($tx->type === 'credit')
                            <span class="inline-flex items-center gap-1.5 text-emerald-700 bg-emerald-50 border border-emerald-200 text-xs font-semibold px-2.5 py-1 rounded-full">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 10l7-7m0 0l7 7m-7-7v18"/>
                                </svg>
                                Credit
                            </span>
                            @else
                            <span class="inline-flex items-center gap-1.5 text-red-700 bg-red-50 border border-red-200 text-xs font-semibold px-2.5 py-1 rounded-full">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 14l-7 7m0 0l-7-7m7 7V3"/>
                                </svg>
                                Debit
                            </span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <p class="text-gray-900 font-medium">{{ $tx->description }}</p>
                            @if($tx->reference)
                            <p class="text-gray-400 text-xs mt-0.5 font-mono">{{ $tx->reference }}</p>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-right font-semibold {{ $tx->type === 'credit' ? 'text-emerald-600' : 'text-red-600' }}">
                            {{ $tx->type === 'credit' ? '+' : '-' }}₦{{ number_format($tx->amount, 2) }}
                        </td>
                        <td class="px-6 py-4 text-right text-gray-700 font-medium">
                            ₦{{ number_format($tx->balance_after, 2) }}
                        </td>
                        <td class="px-6 py-4 text-gray-500">
                            {{ $tx->created_at->format('d M Y, g:i A') }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($transactions->hasPages())
        <div class="px-6 py-4 border-t border-gray-100">
            {{ $transactions->links() }}
        </div>
        @endif
        @endif
    </div>
</div>
@endsection
