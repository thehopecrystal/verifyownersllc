@extends('layouts.admin')
@section('title', $asset->title)
@section('page-title', 'Asset Details')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">

    {{-- Header card --}}
    <div class="card">
        <div class="card-body">
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                <div class="flex-1 min-w-0">
                    <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100 break-words">{{ $asset->title }}</h2>
                    <p class="text-xs font-mono text-gray-500 mt-0.5">{{ $asset->asset_number }}</p>
                    <div class="flex flex-wrap gap-2 mt-3">
                        <span class="badge badge-gray">{{ $asset->asset_type_label }}</span>
                        <span class="badge badge-{{ $asset->status_color }}">{{ ucfirst(str_replace('_', ' ', $asset->status)) }}</span>
                        @if($asset->estimated_value)
                        <span class="badge badge-blue">{{ $asset->currency }} {{ number_format($asset->estimated_value) }}</span>
                        @endif
                    </div>
                </div>
                <div class="flex items-center gap-2 flex-shrink-0">
                    <a href="{{ route('admin.assets.edit', $asset) }}" class="btn-primary btn-sm">Edit</a>
                    @if(auth()->user()->isSuperAdmin())
                    <form method="POST" action="{{ route('admin.assets.destroy', $asset) }}"
                          data-number="{{ $asset->asset_number }}"
                          onsubmit="return confirm('Delete asset ' + this.dataset.number + '? This cannot be undone.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-danger btn-sm">Delete</button>
                    </form>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Left column --}}
        <div class="lg:col-span-2 space-y-6">

            {{-- Core details --}}
            <div class="card">
                <div class="card-header"><h3 class="font-semibold text-gray-900 dark:text-gray-100 text-sm">Asset Details</h3></div>
                <div class="card-body divide-y divide-gray-100 dark:divide-slate-700">
                    <div class="flex justify-between py-2 text-sm">
                        <span class="text-gray-500">Asset Number</span>
                        <span class="font-mono font-medium text-gray-900 dark:text-gray-100">{{ $asset->asset_number }}</span>
                    </div>
                    <div class="flex justify-between py-2 text-sm">
                        <span class="text-gray-500">Type</span>
                        <span class="text-gray-900 dark:text-gray-100">{{ $asset->asset_type_label }}</span>
                    </div>
                    <div class="flex justify-between py-2 text-sm">
                        <span class="text-gray-500">Status</span>
                        <span class="badge badge-{{ $asset->status_color }}">{{ ucfirst(str_replace('_', ' ', $asset->status)) }}</span>
                    </div>
                    <div class="flex justify-between py-2 text-sm">
                        <span class="text-gray-500">Verification Score</span>
                        <span class="text-gray-900 dark:text-gray-100">{{ $asset->verification_score }}%</span>
                    </div>
                    @if($asset->estimated_value)
                    <div class="flex justify-between py-2 text-sm">
                        <span class="text-gray-500">Estimated Value</span>
                        <span class="text-gray-900 dark:text-gray-100">{{ $asset->currency }} {{ number_format($asset->estimated_value, 2) }}</span>
                    </div>
                    @endif
                    @if($asset->location_address)
                    <div class="flex justify-between py-2 text-sm">
                        <span class="text-gray-500">Address</span>
                        <span class="text-gray-900 dark:text-gray-100 text-right max-w-xs">{{ $asset->location_address }}</span>
                    </div>
                    @endif
                    @if($asset->state)
                    <div class="flex justify-between py-2 text-sm">
                        <span class="text-gray-500">State / LGA</span>
                        <span class="text-gray-900 dark:text-gray-100">{{ $asset->state }}{{ $asset->lga ? ', ' . $asset->lga : '' }}</span>
                    </div>
                    @endif
                    <div class="flex justify-between py-2 text-sm">
                        <span class="text-gray-500">Registered</span>
                        <span class="text-gray-900 dark:text-gray-100">{{ $asset->created_at->format('d M Y, g:ia') }}</span>
                    </div>
                    @if($asset->approved_at)
                    <div class="flex justify-between py-2 text-sm">
                        <span class="text-gray-500">Approved</span>
                        <span class="text-gray-900 dark:text-gray-100">{{ $asset->approved_at->format('d M Y') }}</span>
                    </div>
                    @endif
                    @if($asset->rejection_reason)
                    <div class="py-2 text-sm">
                        <span class="text-gray-500 block mb-1">Rejection Reason</span>
                        <span class="text-red-700 dark:text-red-400">{{ $asset->rejection_reason }}</span>
                    </div>
                    @endif
                    @if($asset->description)
                    <div class="py-2 text-sm">
                        <span class="text-gray-500 block mb-1">Description</span>
                        <p class="text-gray-700 dark:text-gray-300">{{ $asset->description }}</p>
                    </div>
                    @endif
                </div>
            </div>

            {{-- Type-specific details --}}
            @if($asset->vehicle)
            <div class="card">
                <div class="card-header"><h3 class="font-semibold text-gray-900 dark:text-gray-100 text-sm">Vehicle Information</h3></div>
                <div class="card-body divide-y divide-gray-100 dark:divide-slate-700">
                    @foreach([
                        'Make' => $asset->vehicle->make,
                        'Model' => $asset->vehicle->model,
                        'Year' => $asset->vehicle->year,
                        'Color' => $asset->vehicle->color,
                        'Plate Number' => $asset->vehicle->plate_number,
                        'Engine Number' => $asset->vehicle->engine_number,
                        'VIN / Chassis' => $asset->vehicle->vin,
                        'Vehicle Type' => $asset->vehicle->vehicle_type,
                        'Fuel Type' => $asset->vehicle->fuel_type,
                    ] as $label => $value)
                    @if($value)
                    <div class="flex justify-between py-2 text-sm">
                        <span class="text-gray-500">{{ $label }}</span>
                        <span class="text-gray-900 dark:text-gray-100">{{ $value }}</span>
                    </div>
                    @endif
                    @endforeach
                </div>
            </div>
            @endif

            @if($asset->landProperty)
            <div class="card">
                <div class="card-header"><h3 class="font-semibold text-gray-900 dark:text-gray-100 text-sm">Land Information</h3></div>
                <div class="card-body divide-y divide-gray-100 dark:divide-slate-700">
                    @foreach([
                        'Plot Number' => $asset->landProperty->plot_number,
                        'Survey Plan' => $asset->landProperty->survey_plan_number,
                        'Size (sqm)' => $asset->landProperty->size_sqm,
                        'Land Use' => $asset->landProperty->land_use_type,
                        'Title Type' => $asset->landProperty->title_type,
                        'Title Reference' => $asset->landProperty->title_reference,
                    ] as $label => $value)
                    @if($value)
                    <div class="flex justify-between py-2 text-sm">
                        <span class="text-gray-500">{{ $label }}</span>
                        <span class="text-gray-900 dark:text-gray-100">{{ $value }}</span>
                    </div>
                    @endif
                    @endforeach
                </div>
            </div>
            @endif

            @if($asset->electronics)
            <div class="card">
                <div class="card-header"><h3 class="font-semibold text-gray-900 dark:text-gray-100 text-sm">Electronics Information</h3></div>
                <div class="card-body divide-y divide-gray-100 dark:divide-slate-700">
                    @foreach([
                        'Device Type' => $asset->electronics->device_type,
                        'Brand' => $asset->electronics->brand,
                        'Model' => $asset->electronics->model,
                        'Serial Number' => $asset->electronics->serial_number,
                        'IMEI' => $asset->electronics->imei,
                        'Storage' => $asset->electronics->storage_capacity,
                        'RAM' => $asset->electronics->ram,
                        'Color' => $asset->electronics->color,
                    ] as $label => $value)
                    @if($value)
                    <div class="flex justify-between py-2 text-sm">
                        <span class="text-gray-500">{{ $label }}</span>
                        <span class="text-gray-900 dark:text-gray-100">{{ $value }}</span>
                    </div>
                    @endif
                    @endforeach
                </div>
            </div>
            @endif

            {{-- Ownership History --}}
            @if($asset->ownershipHistory->count() > 0)
            <div class="card">
                <div class="card-header"><h3 class="font-semibold text-gray-900 dark:text-gray-100 text-sm">Ownership History</h3></div>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>From</th>
                                <th>To</th>
                                <th>Type</th>
                                <th>Date</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($asset->ownershipHistory->sortByDesc('transfer_date') as $history)
                            <tr>
                                <td class="text-sm">{{ $history->fromUser?->name ?? '—' }}</td>
                                <td class="text-sm">{{ $history->toUser?->name ?? '—' }}</td>
                                <td><span class="badge badge-gray text-xs">{{ ucfirst($history->transfer_type) }}</span></td>
                                <td class="text-xs text-gray-500">{{ \Carbon\Carbon::parse($history->transfer_date)->format('d M Y') }}</td>
                                <td class="text-xs text-gray-500 max-w-xs truncate">{{ $history->notes ?? '—' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif

        </div>

        {{-- Right column --}}
        <div class="space-y-6">

            {{-- Owner --}}
            <div class="card">
                <div class="card-header"><h3 class="font-semibold text-gray-900 dark:text-gray-100 text-sm">Current Owner</h3></div>
                <div class="card-body">
                    @if($asset->owner)
                    <div class="flex items-center gap-3 mb-3">
                        <img src="{{ $asset->owner->avatar_url }}" class="w-10 h-10 rounded-full" alt="">
                        <div>
                            <div class="font-medium text-gray-900 dark:text-gray-100 text-sm">{{ $asset->owner->name }}</div>
                            <div class="text-xs text-gray-500">{{ $asset->owner->email }}</div>
                        </div>
                    </div>
                    <a href="{{ route('admin.users.show', $asset->owner) }}"
                       class="btn-secondary btn-sm w-full text-center block">View User</a>
                    @else
                    <p class="text-gray-400 text-sm">No owner assigned.</p>
                    @endif
                </div>
            </div>

            {{-- Transfer ownership --}}
            <div class="card">
                <div class="card-header"><h3 class="font-semibold text-gray-900 dark:text-gray-100 text-sm">Transfer Ownership</h3></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.assets.transfer', $asset) }}"
                          onsubmit="return confirm('Transfer ownership of this asset? This action will be logged.')">
                        @csrf
                        <div class="space-y-3">
                            <div>
                                <label class="form-label text-xs">New Owner Email</label>
                                <input type="email" name="new_owner_email"
                                       placeholder="user@example.com"
                                       class="form-input w-full @error('new_owner_email') border-red-400 @enderror"
                                       value="{{ old('new_owner_email') }}" required>
                                @error('new_owner_email')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="form-label text-xs">Reason</label>
                                <textarea name="reason" rows="3"
                                          placeholder="Reason for admin transfer..."
                                          class="form-input w-full @error('reason') border-red-400 @enderror"
                                          required>{{ old('reason') }}</textarea>
                                @error('reason')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <button type="submit" class="btn-primary btn-sm w-full">Transfer Ownership</button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Verification Requests --}}
            @if($asset->verificationRequests->count() > 0)
            <div class="card">
                <div class="card-header"><h3 class="font-semibold text-gray-900 dark:text-gray-100 text-sm">Verifications ({{ $asset->verificationRequests->count() }})</h3></div>
                <div class="card-body space-y-2">
                    @foreach($asset->verificationRequests->sortByDesc('created_at')->take(5) as $vr)
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-gray-500 text-xs">{{ $vr->created_at->format('d M Y') }}</span>
                        <span class="badge badge-{{ match($vr->status) { 'approved' => 'green', 'rejected' => 'red', 'in_review' => 'blue', default => 'yellow' } }}">
                            {{ ucfirst(str_replace('_', ' ', $vr->status)) }}
                        </span>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            {{-- Stolen Reports --}}
            @if($asset->stolenReports->count() > 0)
            <div class="card border-red-200">
                <div class="card-header bg-red-50 dark:bg-red-900/20">
                    <h3 class="font-semibold text-red-700 dark:text-red-400 text-sm">Stolen Reports ({{ $asset->stolenReports->count() }})</h3>
                </div>
                <div class="card-body space-y-2">
                    @foreach($asset->stolenReports->sortByDesc('created_at') as $report)
                    <div class="text-sm">
                        <div class="flex justify-between">
                            <span class="text-gray-500 text-xs">{{ $report->created_at->format('d M Y') }}</span>
                            <span class="badge {{ $report->is_resolved ? 'badge-green' : 'badge-red' }} text-xs">
                                {{ $report->is_resolved ? 'Resolved' : 'Active' }}
                            </span>
                        </div>
                        @if($report->description)
                        <p class="text-xs text-gray-500 mt-1 truncate">{{ $report->description }}</p>
                        @endif
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

        </div>
    </div>

    <div class="flex gap-3">
        <a href="{{ route('admin.assets.index') }}" class="btn-secondary btn-sm">← Back to Assets</a>
        <a href="{{ route('admin.assets.edit', $asset) }}" class="btn-primary btn-sm">Edit Asset</a>
    </div>

</div>
@endsection
