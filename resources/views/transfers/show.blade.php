@extends('layouts.app')
@section('title', 'Transfer Request')
@section('page-title', 'Ownership Transfer Request')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    {{-- Header --}}
    <div class="card">
        <div class="card-body">
            <div class="flex items-start justify-between">
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Transfer Request</h2>
                    <p class="font-mono text-sm text-gray-500 mt-1">{{ $transfer->reference }}</p>
                </div>
                <span class="badge badge-{{ $transfer->status_color }} text-sm px-3 py-1.5">
                    {{ $transfer->status_label }}
                </span>
            </div>
        </div>
    </div>

    {{-- Status tracker --}}
    <div class="card">
        <div class="card-header">
            <h3 class="font-semibold text-gray-900">Transfer Progress</h3>
        </div>
        <div class="card-body">
            @php
            $steps = [
                ['label' => 'Request Submitted', 'icon' => '📝', 'step' => 1],
                ['label' => 'New Owner Confirmation', 'icon' => '📧', 'step' => 2],
                ['label' => 'Under Review', 'icon' => '🔍', 'step' => 3],
                ['label' => 'Admin Approval', 'icon' => '✅', 'step' => 4],
                ['label' => 'Transfer Complete', 'icon' => '🎉', 'step' => 5],
            ];
            $currentStep = $transfer->current_step;
            $isRejected = in_array($transfer->status, ['rejected', 'cancelled']);
            @endphp

            <div class="relative">
                {{-- Progress line --}}
                <div class="absolute top-5 left-0 right-0 h-0.5 bg-gray-200 z-0" style="margin: 0 10%"></div>
                @if(!$isRejected && $currentStep > 1)
                <div class="absolute top-5 left-0 h-0.5 bg-green-500 z-0 transition-all"
                     style="margin-left: 10%; width: {{ min(80, ($currentStep - 1) * 20) }}%"></div>
                @endif

                <div class="relative z-10 flex justify-between">
                    @foreach($steps as $step)
                    @php
                    $isDone = !$isRejected && $currentStep > $step['step'];
                    $isActive = !$isRejected && $currentStep === $step['step'];
                    $isPending = $isRejected || $currentStep < $step['step'];
                    @endphp
                    <div class="step-item flex-1">
                        <div class="step-circle mx-auto {{ $isDone ? 'completed' : ($isActive ? 'active' : 'pending') }}">
                            @if($isDone)
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                            @elseif($isActive && $isRejected)
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                            @else
                            {{ $step['step'] }}
                            @endif
                        </div>
                        <div class="text-xs mt-2 {{ $isDone ? 'text-green-700 font-medium' : ($isActive ? 'text-blue-700 font-semibold' : 'text-gray-400') }}">
                            {{ $step['label'] }}
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            @if($isRejected)
            <div class="mt-4 p-3 bg-red-50 border border-red-200 rounded-lg">
                <p class="text-sm font-medium text-red-800">Transfer {{ ucfirst($transfer->status) }}</p>
                @if($transfer->rejection_reason)
                <p class="text-sm text-red-700 mt-1">{{ $transfer->rejection_reason }}</p>
                @endif
            </div>
            @elseif($transfer->status === 'completed')
            <div class="mt-4 p-3 bg-green-50 border border-green-200 rounded-lg">
                <p class="text-sm font-medium text-green-800">Transfer completed on {{ $transfer->completed_at?->format('d M Y \a\t H:i') }}</p>
            </div>
            @elseif($transfer->status === 'pending_confirmation')
            <div class="mt-4 p-3 bg-yellow-50 border border-yellow-200 rounded-lg flex items-start gap-2">
                <svg class="w-5 h-5 text-yellow-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                <p class="text-sm text-yellow-800">Waiting for <strong>{{ $transfer->new_owner_name }}</strong> ({{ $transfer->new_owner_email }}) to confirm the transfer via email link.</p>
            </div>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        {{-- Asset info --}}
        <div class="card">
            <div class="card-header"><h3 class="font-semibold text-gray-900 text-sm">Asset Being Transferred</h3></div>
            <div class="card-body text-sm">
                <dl class="space-y-2">
                    <div class="flex justify-between"><dt class="text-gray-500">Asset</dt><dd class="font-medium text-gray-900 text-right">{{ $transfer->asset->title }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Number</dt><dd class="font-mono text-gray-900">{{ $transfer->asset->asset_number }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Type</dt><dd class="text-gray-900">{{ $transfer->asset->asset_type_label }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Current Owner</dt><dd class="font-medium text-gray-900">{{ $transfer->currentOwner->name }}</dd></div>
                </dl>
            </div>
        </div>

        {{-- New owner info --}}
        <div class="card">
            <div class="card-header"><h3 class="font-semibold text-gray-900 text-sm">New Owner Details</h3></div>
            <div class="card-body text-sm">
                <dl class="space-y-2">
                    <div class="flex justify-between"><dt class="text-gray-500">Name</dt><dd class="font-medium text-gray-900">{{ $transfer->new_owner_name }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Email</dt><dd class="text-gray-900 text-right">{{ $transfer->new_owner_email }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Phone</dt><dd class="text-gray-900">{{ $transfer->new_owner_phone }}</dd></div>
                    @if($transfer->new_owner_address)
                    <div><dt class="text-gray-500">Address</dt><dd class="text-gray-900 mt-1">{{ $transfer->new_owner_address }}</dd></div>
                    @endif
                </dl>
            </div>
        </div>

        {{-- Transfer terms --}}
        <div class="card md:col-span-2">
            <div class="card-header"><h3 class="font-semibold text-gray-900 text-sm">Transfer Terms</h3></div>
            <div class="card-body text-sm">
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div>
                        <div class="text-gray-500 text-xs mb-1">Transfer Type</div>
                        <div class="font-medium text-gray-900">{{ ucfirst(str_replace('_', ' ', $transfer->transfer_type)) }}</div>
                    </div>
                    @if($transfer->transfer_amount)
                    <div>
                        <div class="text-gray-500 text-xs mb-1">Amount</div>
                        <div class="font-medium text-gray-900">₦{{ number_format($transfer->transfer_amount, 2) }}</div>
                    </div>
                    @endif
                    @if($transfer->transfer_date)
                    <div>
                        <div class="text-gray-500 text-xs mb-1">Transfer Date</div>
                        <div class="font-medium text-gray-900">{{ $transfer->transfer_date->format('d M Y') }}</div>
                    </div>
                    @endif
                    @if($transfer->new_owner_confirmed_at)
                    <div>
                        <div class="text-gray-500 text-xs mb-1">Confirmed At</div>
                        <div class="font-medium text-green-700">{{ $transfer->new_owner_confirmed_at->format('d M Y H:i') }}</div>
                    </div>
                    @endif
                </div>
                @if($transfer->transfer_reason)
                <div class="mt-4 pt-4 border-t border-gray-100">
                    <div class="text-gray-500 text-xs mb-1">Transfer Reason</div>
                    <div class="text-gray-700">{{ $transfer->transfer_reason }}</div>
                </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Actions --}}
    @if(in_array($transfer->status, ['draft', 'pending_confirmation']) && $transfer->current_owner_id === auth()->id())
    <div class="flex gap-3">
        <form method="POST" action="{{ route('transfers.cancel', $transfer) }}" onsubmit="return confirm('Are you sure you want to cancel this transfer?')">
            @csrf
            <button type="submit" class="btn-danger btn-sm">Cancel Transfer</button>
        </form>
    </div>
    @endif
</div>
@endsection
