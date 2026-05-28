@extends('layouts.app')
@section('title', 'Ownership Transfers')
@section('page-title', 'Ownership Transfers')

@section('content')
<div class="space-y-5">
    <div class="card">
        <div class="card-header">
            <h3 class="font-semibold text-gray-900">My Transfer Requests</h3>
        </div>
        @if($transfers->count() > 0)
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Asset</th>
                        <th>New Owner</th>
                        <th>Type</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($transfers as $transfer)
                    <tr>
                        <td class="font-mono text-xs">{{ $transfer->reference }}</td>
                        <td>
                            <div class="font-medium text-gray-900">{{ $transfer->asset->title ?? 'N/A' }}</div>
                            <div class="text-xs text-gray-400">{{ $transfer->asset->asset_number ?? '' }}</div>
                        </td>
                        <td>
                            <div class="text-sm text-gray-900">{{ $transfer->new_owner_name }}</div>
                            <div class="text-xs text-gray-400">{{ $transfer->new_owner_email }}</div>
                        </td>
                        <td class="text-sm text-gray-700">{{ ucfirst(str_replace('_', ' ', $transfer->transfer_type)) }}</td>
                        <td class="text-sm text-gray-600">{{ $transfer->created_at->format('d M Y') }}</td>
                        <td><span class="badge badge-{{ $transfer->status_color }}">{{ $transfer->status_label }}</span></td>
                        <td>
                            <a href="{{ route('transfers.show', $transfer) }}" class="btn-secondary btn-sm">View</a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $transfers->links() }}</div>
        @else
        <div class="card-body text-center py-12">
            <div class="w-14 h-14 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-7 h-7 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
            </div>
            <p class="text-gray-500 text-sm">No transfer requests yet.</p>
            <p class="text-gray-400 text-xs mt-1">You can transfer ownership from a verified asset's page.</p>
        </div>
        @endif
    </div>
</div>
@endsection
