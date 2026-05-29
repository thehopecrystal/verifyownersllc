@extends('layouts.app')
@section('title', 'Escrow — Transfer #' . $transfer->reference)
@section('page-title', 'Escrow Details')

@section('content')
@php
    $user   = auth()->user();
    $isBuyer  = $transfer->new_owner_id === $user->id;
    $isSeller = $transfer->current_owner_id === $user->id;
    $isAdmin  = $user->isAdmin();

    $statusSteps = [
        ['key' => 'pending',   'label' => 'Transfer Initiated'],
        ['key' => 'funded',    'label' => 'Escrow Funded'],
        ['key' => 'released',  'label' => 'Funds Released'],
    ];
    $currentStep = match($escrow?->status ?? 'pending') {
        'funded'    => 1,
        'released'  => 2,
        'disputed'  => 1,
        default     => 0,
    };
@endphp

<div class="max-w-3xl mx-auto space-y-6">

    {{-- ── Transfer Info ──────────────────────────────────────────────────── --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-6 py-5 border-b border-gray-100 flex items-center justify-between">
            <div>
                <h2 class="font-semibold text-gray-900">Transfer #{{ $transfer->reference }}</h2>
                <p class="text-gray-500 text-sm mt-0.5">{{ $transfer->asset->title ?? 'Asset' }}</p>
            </div>
            @php
                $escrowStatus = $escrow?->status ?? 'pending';
                $statusColor = match($escrowStatus) {
                    'funded'   => 'blue',
                    'released' => 'emerald',
                    'disputed' => 'red',
                    'refunded' => 'purple',
                    default    => 'yellow',
                };
            @endphp
            <span class="inline-flex items-center gap-1.5 text-{{ $statusColor }}-700 bg-{{ $statusColor }}-50 border border-{{ $statusColor }}-200 text-xs font-bold px-3 py-1.5 rounded-full uppercase">
                {{ ucfirst($escrowStatus) }}
            </span>
        </div>

        {{-- Amount Card --}}
        <div class="px-6 py-5">
            <div class="bg-gradient-to-r from-slate-50 to-blue-50 border border-slate-200 rounded-xl p-5 mb-5">
                <p class="text-sm text-gray-500 mb-1">Escrow Amount</p>
                <p class="text-3xl font-black text-gray-900">
                    ₦{{ number_format($transfer->transfer_amount, 2) }}
                </p>
                <p class="text-xs text-gray-400 mt-1">{{ $transfer->transfer_currency ?? 'NGN' }}</p>
            </div>

            <div class="grid grid-cols-2 gap-4 text-sm">
                <div>
                    <p class="text-gray-400 text-xs font-medium uppercase tracking-wider mb-1">Buyer</p>
                    <p class="font-semibold text-gray-900">{{ $transfer->newOwner->name ?? $transfer->new_owner_name }}</p>
                    <p class="text-gray-400 text-xs">{{ $transfer->newOwner->email ?? $transfer->new_owner_email }}</p>
                </div>
                <div>
                    <p class="text-gray-400 text-xs font-medium uppercase tracking-wider mb-1">Seller</p>
                    <p class="font-semibold text-gray-900">{{ $transfer->currentOwner->name }}</p>
                    <p class="text-gray-400 text-xs">{{ $transfer->currentOwner->email }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Escrow Status Timeline ──────────────────────────────────────────── --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
        <h3 class="font-semibold text-gray-900 mb-5">Escrow Timeline</h3>

        <div class="relative">
            <div class="absolute left-4 top-0 bottom-0 w-0.5 bg-gray-200"></div>

            @foreach($statusSteps as $i => $step)
            @php $done = $i <= $currentStep; @endphp
            <div class="relative flex gap-4 {{ !$loop->last ? 'pb-6' : '' }}">
                <div class="flex-shrink-0 w-8 h-8 rounded-full flex items-center justify-center z-10
                            {{ $done ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-400' }}">
                    @if($done)
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                    </svg>
                    @else
                    <span class="text-xs font-bold">{{ $i + 1 }}</span>
                    @endif
                </div>
                <div class="flex-1 pt-1">
                    <p class="font-medium text-sm {{ $done ? 'text-gray-900' : 'text-gray-400' }}">{{ $step['label'] }}</p>
                    @if($i === 0 && $escrow?->funded_at)
                        <p class="text-xs text-gray-400 mt-0.5">Funded {{ $escrow->funded_at->diffForHumans() }}</p>
                    @elseif($i === 2 && $escrow?->released_at)
                        <p class="text-xs text-gray-400 mt-0.5">Released {{ $escrow->released_at->diffForHumans() }}</p>
                    @endif
                </div>
            </div>
            @endforeach
        </div>

        @if($escrow?->status === 'disputed')
        <div class="mt-4 p-4 bg-red-50 border border-red-200 rounded-xl">
            <p class="text-red-800 text-sm font-semibold mb-1">Dispute Raised</p>
            <p class="text-red-700 text-sm">{{ $escrow->dispute_reason }}</p>
        </div>
        @endif
    </div>

    {{-- ── Actions ─────────────────────────────────────────────────────────── --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-4">
        <h3 class="font-semibold text-gray-900">Actions</h3>

        {{-- Buyer: Fund Escrow --}}
        @if($isBuyer && (!$escrow || $escrow->status === 'pending') && in_array($transfer->status, ['new_owner_confirmed', 'approved']))
        <form method="POST" action="{{ route('escrow.fund', $transfer) }}">
            @csrf
            <button type="submit"
                    class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-6 rounded-xl transition-colors">
                Fund Escrow — ₦{{ number_format($transfer->transfer_amount, 2) }}
            </button>
            <p class="text-gray-400 text-xs text-center mt-2">Funds will be held securely until the transfer is completed.</p>
        </form>
        @endif

        {{-- Admin: Release Funds --}}
        @if($isAdmin && $escrow?->status === 'funded')
        <form method="POST" action="{{ route('escrow.release', $transfer) }}">
            @csrf
            <button type="submit"
                    onclick="return confirm('Release funds to the seller?')"
                    class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-3 px-6 rounded-xl transition-colors">
                Release Funds to Seller
            </button>
        </form>
        @endif

        {{-- Buyer or Seller: Raise Dispute --}}
        @if(($isBuyer || $isSeller) && $escrow?->status === 'funded')
        <details class="border border-red-200 rounded-xl">
            <summary class="px-4 py-3 text-red-700 font-semibold text-sm cursor-pointer hover:bg-red-50 rounded-xl">
                Raise a Dispute
            </summary>
            <div class="px-4 pb-4">
                <form method="POST" action="{{ route('escrow.dispute', $transfer) }}" class="mt-3 space-y-3">
                    @csrf
                    <textarea name="reason" rows="4" required minlength="20"
                              placeholder="Describe the issue in detail (minimum 20 characters)..."
                              class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-red-500 resize-none"></textarea>
                    @error('reason')
                    <p class="text-red-600 text-xs">{{ $message }}</p>
                    @enderror
                    <button type="submit"
                            class="w-full bg-red-600 hover:bg-red-700 text-white font-bold py-2.5 px-6 rounded-xl text-sm transition-colors">
                        Submit Dispute
                    </button>
                </form>
            </div>
        </details>
        @endif

        {{-- No actions available --}}
        @if(!$isBuyer && !$isSeller && !$isAdmin)
        <p class="text-gray-400 text-sm text-center py-4">You do not have any available actions for this escrow.</p>
        @endif
    </div>

</div>
@endsection
