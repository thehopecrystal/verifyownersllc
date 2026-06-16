@extends('layouts.admin')
@section('title', 'Fraud Alert')
@section('page-title', 'Fraud Alert Detail')

@section('content')
<div class="max-w-3xl mx-auto space-y-5">
    {{-- Alert summary --}}
    <div class="card border-{{ $alert->severity === 'critical' ? 'red' : ($alert->severity === 'high' ? 'orange' : 'yellow') }}-300">
        <div class="card-body">
            <div class="flex items-start justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 bg-red-100 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="badge badge-{{ $alert->severity_color }} font-bold">{{ strtoupper($alert->severity) }}</span>
                            <span class="text-sm font-medium text-gray-700">{{ str_replace('_', ' ', ucfirst($alert->alert_type)) }}</span>
                        </div>
                        <p class="text-gray-600 text-sm mt-1">{{ $alert->description }}</p>
                        <p class="text-xs text-gray-400 mt-1">Detected {{ $alert->created_at->format('d M Y \a\t H:i') }}</p>
                    </div>
                </div>
                <span class="badge {{ $alert->is_resolved ? 'badge-green' : 'badge-red' }} text-sm px-3 py-1">
                    {{ $alert->is_resolved ? 'Resolved' : 'Open' }}
                </span>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        {{-- User info --}}
        @if($alert->user)
        <div class="card">
            <div class="card-header"><h3 class="font-semibold text-gray-900 text-sm">Flagged User</h3></div>
            <div class="card-body">
                <div class="flex items-center gap-3 mb-3">
                    <img src="{{ $alert->user->avatar_url }}" class="w-10 h-10 rounded-full" alt="">
                    <div>
                        <div class="font-semibold text-gray-900">{{ $alert->user->name }}</div>
                        <div class="text-sm text-gray-500">{{ $alert->user->email }}</div>
                    </div>
                </div>
                <dl class="text-xs space-y-1">
                    <div class="flex justify-between"><dt class="text-gray-500">KYC</dt><dd><span class="badge badge-{{ $alert->user->kyc_status === 'verified' ? 'green' : 'yellow' }}">{{ ucfirst($alert->user->kyc_status) }}</span></dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Assets</dt><dd class="text-gray-700">{{ $alert->user->assets()->count() }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Member since</dt><dd class="text-gray-700">{{ $alert->user->created_at->format('M Y') }}</dd></div>
                </dl>
                <a href="{{ route('admin.users.show', $alert->user) }}" class="btn-secondary btn-sm mt-3 inline-flex">View User</a>
            </div>
        </div>
        @endif

        {{-- Asset info --}}
        @if($alert->asset)
        <div class="card">
            <div class="card-header"><h3 class="font-semibold text-gray-900 text-sm">Linked Asset</h3></div>
            <div class="card-body text-sm">
                <dl class="space-y-1.5">
                    <div class="flex justify-between"><dt class="text-gray-500">Title</dt><dd class="font-medium text-gray-900">{{ $alert->asset->title }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Number</dt><dd class="font-mono text-gray-900">{{ $alert->asset->asset_number }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Type</dt><dd class="text-gray-900">{{ $alert->asset->asset_type_label }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Status</dt><dd><span class="badge badge-{{ $alert->asset->status_color }}">{{ ucfirst($alert->asset->status) }}</span></dd></div>
                </dl>
                <a href="{{ route('assets.show', $alert->asset) }}" class="btn-secondary btn-sm mt-3 inline-flex">View Asset</a>
            </div>
        </div>
        @endif
    </div>

    {{-- Evidence --}}
    @if($alert->evidence)
    <div class="card">
        <div class="card-header"><h3 class="font-semibold text-gray-900 text-sm">Evidence</h3></div>
        <div class="card-body">
            <pre class="bg-gray-50 rounded-lg p-4 text-xs font-mono text-gray-700 overflow-x-auto whitespace-pre-wrap">{{ json_encode($alert->evidence, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
        </div>
    </div>
    @endif

    {{-- Resolve --}}
    @if(!$alert->is_resolved)
    <div class="card border-green-200">
        <div class="card-header"><h3 class="font-semibold text-gray-900 text-sm">Resolve Alert</h3></div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.fraud.resolve', $alert) }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Resolution Notes <span class="text-red-500">*</span></label>
                    <textarea name="notes" required rows="3" class="form-input" placeholder="Explain how this alert was investigated and resolved..."></textarea>
                </div>
                <button type="submit" class="btn-success" onclick="return confirm('Mark this alert as resolved?')">
                    Mark as Resolved
                </button>
            </form>
        </div>
    </div>
    @else
    <div class="card border-green-200 bg-green-50">
        <div class="card-body">
            <p class="text-sm font-medium text-green-900">Resolved by {{ $alert->resolver?->name ?? 'Admin' }} on {{ $alert->resolved_at?->format('d M Y \a\t H:i') }}</p>
            @if($alert->resolution_notes)
            <p class="text-sm text-green-800 mt-2 whitespace-pre-wrap">{{ $alert->resolution_notes }}</p>
            @endif
        </div>
    </div>
    @endif

    <a href="{{ route('admin.fraud.index') }}" class="btn-secondary inline-flex">← Back to Fraud Alerts</a>
</div>
@endsection
