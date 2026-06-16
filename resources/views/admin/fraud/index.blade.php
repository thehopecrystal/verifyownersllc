@extends('layouts.admin')
@section('title', 'Fraud Alerts')
@section('page-title', 'Fraud Alerts')

@section('content')
<div class="space-y-5">
    {{-- Filter bar --}}
    <div class="card">
        <div class="card-body">
            <form method="GET" class="flex flex-col sm:flex-row sm:flex-wrap gap-3 sm:items-end">
                <div>
                    <label class="form-label text-xs">Severity</label>
                    <select name="severity" class="form-select w-full sm:w-36">
                        <option value="">All Severities</option>
                        <option value="critical" {{ request('severity') === 'critical' ? 'selected' : '' }}>Critical</option>
                        <option value="high" {{ request('severity') === 'high' ? 'selected' : '' }}>High</option>
                        <option value="medium" {{ request('severity') === 'medium' ? 'selected' : '' }}>Medium</option>
                        <option value="low" {{ request('severity') === 'low' ? 'selected' : '' }}>Low</option>
                    </select>
                </div>
                <div>
                    <label class="form-label text-xs">Type</label>
                    <select name="alert_type" class="form-select w-full sm:w-48">
                        <option value="">All Types</option>
                        <option value="duplicate_document" {{ request('alert_type') === 'duplicate_document' ? 'selected' : '' }}>Duplicate Document</option>
                        <option value="multiple_accounts" {{ request('alert_type') === 'multiple_accounts' ? 'selected' : '' }}>Multiple Accounts</option>
                        <option value="rapid_transfers" {{ request('alert_type') === 'rapid_transfers' ? 'selected' : '' }}>Rapid Transfers</option>
                        <option value="stolen_asset" {{ request('alert_type') === 'stolen_asset' ? 'selected' : '' }}>Stolen Asset</option>
                        <option value="suspicious_activity" {{ request('alert_type') === 'suspicious_activity' ? 'selected' : '' }}>Suspicious Activity</option>
                    </select>
                </div>
                <div>
                    <label class="form-label text-xs">Status</label>
                    <select name="resolved" class="form-select w-full sm:w-36">
                        <option value="">All</option>
                        <option value="0" {{ request('resolved') === '0' ? 'selected' : '' }}>Unresolved</option>
                        <option value="1" {{ request('resolved') === '1' ? 'selected' : '' }}>Resolved</option>
                    </select>
                </div>
                <button type="submit" class="btn-primary btn-sm">Filter</button>
                <a href="{{ route('admin.fraud.index') }}" class="btn-secondary btn-sm">Clear</a>
                @php
                    $unresolved = \App\Models\FraudAlert::where('is_resolved', false)->count();
                @endphp
                @if($unresolved > 0)
                <div class="ml-auto flex items-center gap-2 bg-red-50 border border-red-200 px-3 py-1.5 rounded-lg">
                    <div class="w-2 h-2 bg-red-500 rounded-full animate-pulse"></div>
                    <span class="text-sm text-red-700 font-medium">{{ $unresolved }} unresolved alert{{ $unresolved !== 1 ? 's' : '' }}</span>
                </div>
                @endif
            </form>
        </div>
    </div>

    <div class="card">
        @if(isset($alerts) && $alerts->count() > 0)
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Severity</th>
                        <th>Type</th>
                        <th>Description</th>
                        <th>User</th>
                        <th>Asset</th>
                        <th>Detected</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($alerts as $alert)
                    <tr class="{{ !$alert->is_resolved ? 'bg-red-50/30' : '' }}">
                        <td>
                            <span class="badge badge-{{ $alert->severity_color }} font-semibold">
                                {{ strtoupper($alert->severity) }}
                            </span>
                        </td>
                        <td class="text-sm text-gray-700">{{ str_replace('_', ' ', ucfirst($alert->alert_type)) }}</td>
                        <td class="text-sm text-gray-600 max-w-xs">
                            <span class="line-clamp-2">{{ $alert->description }}</span>
                        </td>
                        <td>
                            @if($alert->user)
                            <div class="flex items-center gap-2">
                                <img src="{{ $alert->user->avatar_url }}" class="w-6 h-6 rounded-full" alt="">
                                <span class="text-sm text-gray-900">{{ $alert->user->name }}</span>
                            </div>
                            @else
                            <span class="text-gray-400 text-xs">—</span>
                            @endif
                        </td>
                        <td class="text-sm font-mono text-blue-700">{{ $alert->asset?->asset_number ?? '—' }}</td>
                        <td class="text-xs text-gray-500">{{ $alert->created_at->diffForHumans() }}</td>
                        <td>
                            @if($alert->is_resolved)
                            <span class="badge badge-green">Resolved</span>
                            @else
                            <span class="badge badge-red">Open</span>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('admin.fraud.show', $alert) }}" class="btn-primary btn-sm">
                                Review
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4">{{ $alerts->links() }}</div>
        @else
        <div class="card-body text-center py-14">
            <div class="w-16 h-16 bg-green-50 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                </svg>
            </div>
            <h3 class="font-semibold text-gray-700">No fraud alerts</h3>
            <p class="text-gray-400 text-sm mt-1">The system will automatically flag suspicious activity here.</p>
        </div>
        @endif
    </div>
</div>
@endsection
