@extends('layouts.admin')
@section('title', 'Transfer Requests')
@section('page-title', 'Ownership Transfer Requests')

@section('content')
<div class="space-y-5">
    <div class="card">
        <div class="card-body">
            <form method="GET" class="flex flex-col sm:flex-row sm:flex-wrap gap-3 sm:items-end">
                <div>
                    <label class="form-label text-xs">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Reference, name, email..." class="form-input w-full sm:w-64">
                </div>
                <div>
                    <label class="form-label text-xs">Status</label>
                    <select name="status" class="form-select w-full sm:w-48">
                        <option value="">All Statuses</option>
                        @foreach(\App\Models\OwnershipTransferRequest::$statuses as $key => $info)
                        <option value="{{ $key }}" {{ request('status') === $key ? 'selected' : '' }}>{{ $info['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn-primary btn-sm">Filter</button>
                <a href="{{ route('admin.transfers.index') }}" class="btn-secondary btn-sm">Clear</a>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Asset</th>
                        <th>Current Owner</th>
                        <th>New Owner</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transfers as $transfer)
                    <tr>
                        <td class="font-mono text-xs">{{ $transfer->reference }}</td>
                        <td>
                            <div class="font-medium text-sm text-gray-900">{{ $transfer->asset->title }}</div>
                            <div class="text-xs text-gray-400">{{ $transfer->asset->asset_number }}</div>
                        </td>
                        <td>
                            <div class="flex items-center gap-2">
                                <img src="{{ $transfer->currentOwner->avatar_url }}" class="w-7 h-7 rounded-full" alt="">
                                <span class="text-sm text-gray-900">{{ $transfer->currentOwner->name }}</span>
                            </div>
                        </td>
                        <td>
                            <div class="text-sm text-gray-900">{{ $transfer->new_owner_name }}</div>
                            <div class="text-xs text-gray-400">{{ $transfer->new_owner_email }}</div>
                        </td>
                        <td class="text-sm text-gray-600">{{ ucfirst(str_replace('_', ' ', $transfer->transfer_type)) }}</td>
                        <td><span class="badge badge-{{ $transfer->status_color }}">{{ $transfer->status_label }}</span></td>
                        <td class="text-xs text-gray-500">{{ $transfer->created_at->format('d M Y') }}</td>
                        <td>
                            <a href="{{ route('admin.transfers.show', $transfer) }}" class="btn-primary btn-sm">Review</a>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="text-center py-8 text-gray-400">No transfer requests found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4">{{ $transfers->links() }}</div>
    </div>
</div>
@endsection
