@extends('layouts.admin')
@section('title', 'Transfer Review')
@section('page-title', 'Review Transfer Request')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="card">
        <div class="card-body">
            <div class="flex items-start justify-between">
                <div>
                    <p class="font-mono text-sm text-gray-500">{{ $transfer->reference }}</p>
                    <h2 class="text-xl font-bold text-gray-900 mt-1">{{ $transfer->asset->title }}</h2>
                    <p class="text-sm text-gray-500">{{ $transfer->asset->asset_type_label }} • {{ $transfer->asset->asset_number }}</p>
                </div>
                <span class="badge badge-{{ $transfer->status_color }} text-sm px-3 py-1.5">{{ $transfer->status_label }}</span>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="card">
            <div class="card-header"><h3 class="font-semibold text-gray-900 text-sm">Current Owner</h3></div>
            <div class="card-body">
                <div class="flex items-center gap-3 mb-4">
                    <img src="{{ $transfer->currentOwner->avatar_url }}" class="w-12 h-12 rounded-full" alt="">
                    <div>
                        <div class="font-bold text-gray-900">{{ $transfer->currentOwner->name }}</div>
                        <div class="text-sm text-gray-500">{{ $transfer->currentOwner->email }}</div>
                    </div>
                </div>
                <dl class="text-sm space-y-1.5">
                    <div class="flex justify-between"><dt class="text-gray-500">Phone</dt><dd>{{ $transfer->currentOwner->phone }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">KYC</dt><dd><span class="badge badge-{{ $transfer->currentOwner->kyc_status === 'verified' ? 'green' : 'yellow' }}">{{ ucfirst($transfer->currentOwner->kyc_status) }}</span></dd></div>
                </dl>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h3 class="font-semibold text-gray-900 text-sm">New Owner</h3></div>
            <div class="card-body">
                <dl class="text-sm space-y-1.5">
                    <div class="flex justify-between"><dt class="text-gray-500">Name</dt><dd class="font-semibold">{{ $transfer->new_owner_name }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Email</dt><dd>{{ $transfer->new_owner_email }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Phone</dt><dd>{{ $transfer->new_owner_phone }}</dd></div>
                    @if($transfer->new_owner_address)
                    <div><dt class="text-gray-500">Address</dt><dd class="mt-1">{{ $transfer->new_owner_address }}</dd></div>
                    @endif
                    @if($transfer->new_owner_id_type)
                    <div class="flex justify-between"><dt class="text-gray-500">ID Type</dt><dd>{{ str_replace('_', ' ', ucfirst($transfer->new_owner_id_type)) }}</dd></div>
                    @endif
                    @if($transfer->new_owner_id_number)
                    <div class="flex justify-between"><dt class="text-gray-500">ID Number</dt><dd class="font-mono text-xs">{{ $transfer->new_owner_id_number }}</dd></div>
                    @endif
                    <div class="flex justify-between pt-2 border-t border-gray-100">
                        <dt class="text-gray-500">Confirmed</dt>
                        <dd>
                            @if($transfer->new_owner_confirmed_at)
                            <span class="badge badge-green">Confirmed {{ $transfer->new_owner_confirmed_at->format('d M Y') }}</span>
                            @else
                            <span class="badge badge-yellow">Awaiting Confirmation</span>
                            @endif
                        </dd>
                    </div>
                </dl>
            </div>
        </div>

        <div class="card md:col-span-2">
            <div class="card-header"><h3 class="font-semibold text-gray-900 text-sm">Transfer Terms</h3></div>
            <div class="card-body">
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                    <div><dt class="text-gray-500 text-xs">Type</dt><dd class="font-medium mt-0.5">{{ ucfirst(str_replace('_', ' ', $transfer->transfer_type)) }}</dd></div>
                    @if($transfer->transfer_amount)<div><dt class="text-gray-500 text-xs">Amount</dt><dd class="font-medium mt-0.5">₦{{ number_format($transfer->transfer_amount, 2) }}</dd></div>@endif
                    @if($transfer->transfer_date)<div><dt class="text-gray-500 text-xs">Transfer Date</dt><dd class="font-medium mt-0.5">{{ $transfer->transfer_date->format('d M Y') }}</dd></div>@endif
                    <div><dt class="text-gray-500 text-xs">Submitted</dt><dd class="font-medium mt-0.5">{{ $transfer->created_at->format('d M Y') }}</dd></div>
                </div>
                @if($transfer->transfer_reason)
                <div class="mt-4 pt-3 border-t border-gray-100 text-sm">
                    <dt class="text-gray-500 text-xs mb-1">Transfer Reason</dt>
                    <dd class="text-gray-700">{{ $transfer->transfer_reason }}</dd>
                </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Admin actions --}}
    @if(in_array($transfer->status, ['new_owner_confirmed', 'in_review', 'pending_confirmation']))
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="card border-green-200">
            <div class="card-body">
                <h4 class="font-semibold text-green-900 mb-2">Approve Transfer</h4>
                <p class="text-sm text-gray-600 mb-4">This will transfer ownership to {{ $transfer->new_owner_name }} and update all records.</p>
                <form method="POST" action="{{ route('admin.transfers.approve', $transfer) }}"
                      onsubmit="return confirm('Are you sure you want to approve this ownership transfer? This cannot be undone.')">
                    @csrf
                    <button type="submit" class="btn-success w-full justify-center">Approve & Complete Transfer</button>
                </form>
            </div>
        </div>

        <div class="card border-red-200">
            <div class="card-body">
                <h4 class="font-semibold text-red-900 mb-2">Reject Transfer</h4>
                <form method="POST" action="{{ route('admin.transfers.reject', $transfer) }}"
                      onsubmit="return confirm('Reject this transfer request?')">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label text-xs">Reason for rejection <span class="text-red-500">*</span></label>
                        <textarea name="rejection_reason" required rows="3" class="form-input"
                                  placeholder="Explain why this transfer is being rejected...">{{ old('rejection_reason') }}</textarea>
                    </div>
                    <button type="submit" class="btn-danger w-full justify-center">Reject Transfer</button>
                </form>
            </div>
        </div>
    </div>
    @elseif($transfer->status === 'completed')
    <div class="card border-green-200 bg-green-50">
        <div class="card-body text-center">
            <svg class="w-10 h-10 text-green-600 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <h4 class="font-bold text-green-900">Transfer Completed</h4>
            <p class="text-green-700 text-sm mt-1">Completed on {{ $transfer->completed_at?->format('d M Y \a\t H:i') }}</p>
        </div>
    </div>
    @endif
</div>
@endsection
