@extends('layouts.admin')
@section('title', 'Verification Requests')
@section('page-title', 'Verification Requests')

@section('content')
<div class="space-y-5">
    {{-- Filter panel --}}
    <div class="card">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.verifications.index') }}" class="space-y-3">
                <div class="flex flex-col sm:flex-row sm:flex-wrap gap-3">
                    <div>
                        <label class="form-label text-xs">Search</label>
                        <input type="text" name="search" value="{{ request('search') }}"
                               placeholder="Reference, asset title, number..." class="form-input w-full sm:w-64">
                    </div>
                    <div>
                        <label class="form-label text-xs">Asset Category</label>
                        <select name="asset_type" class="form-select w-full sm:w-44">
                            <option value="">All Categories</option>
                            <option value="land" {{ request('asset_type') === 'land' ? 'selected' : '' }}>Land Property</option>
                            <option value="building" {{ request('asset_type') === 'building' ? 'selected' : '' }}>Building</option>
                            <option value="vehicle" {{ request('asset_type') === 'vehicle' ? 'selected' : '' }}>Vehicle</option>
                            <option value="electronics" {{ request('asset_type') === 'electronics' ? 'selected' : '' }}>Electronics</option>
                            <option value="commercial_equipment" {{ request('asset_type') === 'commercial_equipment' ? 'selected' : '' }}>Commercial Equipment</option>
                            <option value="agricultural" {{ request('asset_type') === 'agricultural' ? 'selected' : '' }}>Agricultural</option>
                            <option value="corporate" {{ request('asset_type') === 'corporate' ? 'selected' : '' }}>Corporate</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label text-xs">Verification Stage</label>
                        <select name="stage" class="form-select w-full sm:w-48">
                            <option value="">All Stages</option>
                            @foreach($stages as $key => $stage)
                            <option value="{{ $key }}" {{ request('stage') === $key ? 'selected' : '' }}>{{ $stage['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label text-xs">Assigned</label>
                        <select name="assigned" class="form-select w-full sm:w-36">
                            <option value="">Anyone</option>
                            <option value="me" {{ request('assigned') === 'me' ? 'selected' : '' }}>Assigned to Me</option>
                            <option value="unassigned" {{ request('assigned') === 'unassigned' ? 'selected' : '' }}>Unassigned</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label text-xs">From Date</label>
                        <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-input w-full sm:w-36">
                    </div>
                    <div>
                        <label class="form-label text-xs">To Date</label>
                        <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-input w-full sm:w-36">
                    </div>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="btn-primary btn-sm">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 010 2H4a1 1 0 01-1-1zM3 8a1 1 0 011-1h10a1 1 0 010 2H4a1 1 0 01-1-1zM3 12a1 1 0 011-1h4a1 1 0 010 2H4a1 1 0 01-1-1z"/></svg>
                        Apply Filters
                    </button>
                    <a href="{{ route('admin.verifications.index') }}" class="btn-secondary btn-sm">Clear Filters</a>
                    <div class="ml-4 flex items-center gap-2 text-sm text-gray-500">
                        Showing <strong class="text-gray-900">{{ $verifications->total() }}</strong> results
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Status filter tabs --}}
    <div class="flex gap-2 flex-wrap">
        @foreach([
            ['status' => '', 'label' => 'All', 'key' => 'all'],
            ['status' => 'pending', 'label' => 'Pending', 'key' => 'pending'],
            ['status' => 'in_review', 'label' => 'In Review', 'key' => 'in_review'],
            ['status' => 'approved', 'label' => 'Approved', 'key' => 'approved'],
            ['status' => 'rejected', 'label' => 'Rejected', 'key' => 'rejected'],
        ] as $tab)
        <a href="{{ route('admin.verifications.index', array_merge(request()->except('status', 'page'), ['status' => $tab['status']])) }}"
           class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium transition-colors
               {{ request('status', '') === $tab['status']
                   ? 'bg-blue-600 text-white'
                   : 'bg-white text-gray-600 hover:bg-gray-50 border border-gray-200' }}">
            {{ $tab['label'] }}
            <span class="text-xs {{ request('status', '') === $tab['status'] ? 'bg-blue-500' : 'bg-gray-100 text-gray-600' }} px-1.5 py-0.5 rounded-full">
                {{ $counts[$tab['key']] ?? 0 }}
            </span>
        </a>
        @endforeach
    </div>

    {{-- Table --}}
    <div class="card">
        @if($verifications->count() > 0)
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Asset</th>
                        <th>Category</th>
                        <th>Requester</th>
                        <th>Stage</th>
                        <th>Status</th>
                        <th>Assigned To</th>
                        <th>Submitted</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($verifications as $verification)
                    <tr>
                        <td class="font-mono text-xs font-medium text-blue-700">{{ $verification->reference }}</td>
                        <td>
                            <div class="font-medium text-gray-900 text-sm max-w-[150px] truncate">{{ $verification->asset->title }}</div>
                            <div class="text-xs text-gray-400">{{ $verification->asset->asset_number }}</div>
                        </td>
                        <td>
                            <span class="badge badge-gray text-xs">{{ $verification->asset->asset_type_label }}</span>
                        </td>
                        <td>
                            <div class="flex items-center gap-2">
                                <img src="{{ $verification->requester->avatar_url }}" class="w-7 h-7 rounded-full flex-shrink-0" alt="">
                                <div>
                                    <div class="text-sm text-gray-900 leading-tight">{{ $verification->requester->name }}</div>
                                    <div class="text-xs text-gray-400">{{ $verification->requester->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="text-xs font-medium text-gray-700">{{ $verification->stage_label }}</div>
                            <div class="w-full bg-gray-200 rounded-full h-1 mt-1">
                                <div class="bg-blue-500 h-1 rounded-full" style="width: {{ ($verification->stage_order / 5) * 100 }}%"></div>
                            </div>
                        </td>
                        <td>
                            <span class="badge badge-{{ $verification->status_color }}">{{ $verification->status_label }}</span>
                        </td>
                        <td>
                            @if($verification->assignedTo)
                            <div class="flex items-center gap-1.5">
                                <img src="{{ $verification->assignedTo->avatar_url }}" class="w-5 h-5 rounded-full" alt="">
                                <span class="text-xs text-gray-700">{{ $verification->assignedTo->name }}</span>
                            </div>
                            @else
                            <span class="text-xs text-gray-400 italic">Unassigned</span>
                            @endif
                        </td>
                        <td class="text-xs text-gray-500">{{ $verification->created_at->format('d M Y') }}</td>
                        <td>
                            <a href="{{ route('admin.verifications.show', $verification) }}" class="btn-primary btn-sm">
                                Review
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4">{{ $verifications->links() }}</div>
        @else
        <div class="card-body text-center py-12 text-gray-400">
            <svg class="w-12 h-12 mx-auto mb-3 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            No verification requests found matching your filters.
        </div>
        @endif
    </div>
</div>
@endsection
