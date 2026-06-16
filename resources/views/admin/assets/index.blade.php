@extends('layouts.admin')
@section('title', 'Asset Management')
@section('page-title', 'Asset Management')

@section('content')
<div class="space-y-5">
    <div class="card">
        <div class="card-body">
            <form method="GET" class="flex flex-col sm:flex-row sm:flex-wrap gap-3 sm:items-end">
                <div>
                    <label class="form-label text-xs">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Title, asset ID, owner name or email..."
                           class="form-input w-full sm:w-72">
                </div>
                <div>
                    <label class="form-label text-xs">Type</label>
                    <select name="type" class="form-select w-full sm:w-44">
                        <option value="">All Types</option>
                        <option value="land"                 {{ request('type') === 'land'                 ? 'selected' : '' }}>Land Property</option>
                        <option value="building"             {{ request('type') === 'building'             ? 'selected' : '' }}>Building</option>
                        <option value="vehicle"              {{ request('type') === 'vehicle'              ? 'selected' : '' }}>Vehicle</option>
                        <option value="electronics"          {{ request('type') === 'electronics'          ? 'selected' : '' }}>Electronics</option>
                        <option value="commercial_equipment" {{ request('type') === 'commercial_equipment' ? 'selected' : '' }}>Commercial Equipment</option>
                        <option value="agricultural"         {{ request('type') === 'agricultural'         ? 'selected' : '' }}>Agricultural</option>
                        <option value="corporate"            {{ request('type') === 'corporate'            ? 'selected' : '' }}>Corporate Asset</option>
                    </select>
                </div>
                <div>
                    <label class="form-label text-xs">Status</label>
                    <select name="status" class="form-select w-full sm:w-36">
                        <option value="">All Statuses</option>
                        <option value="draft"      {{ request('status') === 'draft'      ? 'selected' : '' }}>Draft</option>
                        <option value="pending"    {{ request('status') === 'pending'    ? 'selected' : '' }}>Pending</option>
                        <option value="in_review"  {{ request('status') === 'in_review'  ? 'selected' : '' }}>In Review</option>
                        <option value="approved"   {{ request('status') === 'approved'   ? 'selected' : '' }}>Approved</option>
                        <option value="rejected"   {{ request('status') === 'rejected'   ? 'selected' : '' }}>Rejected</option>
                    </select>
                </div>
                <button type="submit" class="btn-primary btn-sm">Filter</button>
                <a href="{{ route('admin.assets.index') }}" class="btn-secondary btn-sm">Clear</a>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Asset</th>
                        <th>Type</th>
                        <th>Owner</th>
                        <th>Status</th>
                        <th>Est. Value</th>
                        <th>Registered</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($assets as $asset)
                    <tr>
                        <td>
                            <div class="font-medium text-sm text-gray-900">{{ $asset->title }}</div>
                            <div class="text-xs text-gray-400 font-mono">{{ $asset->asset_number }}</div>
                        </td>
                        <td>
                            <span class="badge badge-gray text-xs">{{ $asset->asset_type_label }}</span>
                        </td>
                        <td>
                            @if($asset->owner)
                            <a href="{{ route('admin.users.show', $asset->owner) }}"
                               class="text-sm text-blue-600 hover:underline font-medium">
                                {{ $asset->owner->name }}
                            </a>
                            <div class="text-xs text-gray-400">{{ $asset->owner->email }}</div>
                            @else
                            <span class="text-gray-400 text-sm">—</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge badge-{{ $asset->status_color }}">{{ ucfirst(str_replace('_', ' ', $asset->status)) }}</span>
                        </td>
                        <td class="text-sm text-gray-700">
                            @if($asset->estimated_value)
                                {{ $asset->currency }} {{ number_format($asset->estimated_value) }}
                            @else
                                <span class="text-gray-400">—</span>
                            @endif
                        </td>
                        <td class="text-xs text-gray-500">{{ $asset->created_at->format('d M Y') }}</td>
                        <td>
                            <a href="{{ route('admin.assets.show', $asset) }}" class="btn-secondary btn-sm">View</a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center text-gray-400 py-8">No assets found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4">{{ $assets->links() }}</div>
    </div>
</div>
@endsection
