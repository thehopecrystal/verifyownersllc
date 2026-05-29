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
