@extends('layouts.app')
@section('title', 'My Assets')
@section('page-title', 'My Assets')

@section('content')
<div class="space-y-5">
    {{-- Filters --}}
    <div class="card">
        <div class="card-body">
            <form method="GET" action="{{ route('assets.index') }}" class="flex flex-wrap gap-3 items-end">
                <div>
                    <label class="form-label text-xs">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Title or asset number..." class="form-input w-56">
                </div>
                <div>
                    <label class="form-label text-xs">Asset Type</label>
                    <select name="type" class="form-select w-40">
                        <option value="">All Types</option>
                        <option value="land" {{ request('type') === 'land' ? 'selected' : '' }}>Land</option>
                        <option value="vehicle" {{ request('type') === 'vehicle' ? 'selected' : '' }}>Vehicle</option>
                        <option value="electronics" {{ request('type') === 'electronics' ? 'selected' : '' }}>Electronics</option>
                        <option value="building" {{ request('type') === 'building' ? 'selected' : '' }}>Building</option>
                    </select>
                </div>
                <div>
                    <label class="form-label text-xs">Status</label>
                    <select name="status" class="form-select w-36">
                        <option value="">All Statuses</option>
                        <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="in_review" {{ request('status') === 'in_review' ? 'selected' : '' }}>In Review</option>
                        <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                        <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    </select>
                </div>
                <button type="submit" class="btn-primary btn-sm">Filter</button>
                <a href="{{ route('assets.index') }}" class="btn-secondary btn-sm">Clear</a>
                <div class="ml-auto">
                    <a href="{{ route('assets.create') }}" class="btn-primary btn-sm">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        Register Asset
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- Assets grid --}}
    @if($assets->count() > 0)
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        @foreach($assets as $asset)
        <a href="{{ route('assets.show', $asset) }}" class="card hover:shadow-md transition-shadow block">
            <div class="card-body">
                <div class="flex items-start justify-between mb-3">
                    <div class="w-10 h-10 rounded-lg flex items-center justify-center
                        {{ $asset->asset_type === 'land' ? 'bg-green-100' : ($asset->asset_type === 'vehicle' ? 'bg-blue-100' : 'bg-purple-100') }}">
                        @if($asset->asset_type === 'vehicle')
                        <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        @elseif($asset->asset_type === 'electronics')
                        <svg class="w-5 h-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                        @else
                        <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2"/></svg>
                        @endif
                    </div>
                    <span class="badge badge-{{ $asset->status_color }}">{{ ucfirst($asset->status) }}</span>
                </div>
                <h3 class="font-semibold text-gray-900 text-sm truncate">{{ $asset->title }}</h3>
                <p class="text-xs text-gray-500 mt-0.5">{{ $asset->asset_number }}</p>
                @if($asset->location_address)
                <p class="text-xs text-gray-400 mt-1 flex items-center gap-1">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/></svg>
                    {{ Str::limit($asset->location_address, 40) }}, {{ $asset->state }}
                </p>
                @endif
                @if($asset->estimated_value)
                <p class="text-xs font-medium text-gray-700 mt-2">₦{{ number_format($asset->estimated_value, 0) }}</p>
                @endif
                @if($asset->certificate)
                <div class="mt-2 flex items-center gap-1 text-xs text-green-700">
                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                    Certified
                </div>
                @endif
            </div>
        </a>
        @endforeach
    </div>
    <div>{{ $assets->links() }}</div>
    @else
    <div class="card">
        <div class="card-body text-center py-16">
            <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
            </div>
            <h3 class="text-lg font-semibold text-gray-700 mb-2">No assets found</h3>
            <p class="text-gray-400 text-sm mb-6">Start by registering your first asset on the platform.</p>
            <a href="{{ route('assets.create') }}" class="btn-primary inline-flex">Register Your First Asset</a>
        </div>
    </div>
    @endif
</div>
@endsection
