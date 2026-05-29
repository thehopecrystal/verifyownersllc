@extends('layouts.admin')
@section('title', 'Inspection Detail')
@section('page-title', 'Inspection Detail')

@section('content')
@php
    $verification = $schedule->verificationRequest;
    $asset        = $verification?->asset;
    $statusColor  = match($schedule->status) {
        'scheduled' => 'yellow',
        'completed' => 'green',
        'cancelled' => 'red',
        default     => 'gray',
    };
@endphp

<div class="max-w-3xl space-y-5">

    <div class="flex items-center gap-3">
        <a href="{{ route('admin.inspections.index') }}" class="text-gray-400 hover:text-gray-600">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
        </a>
        <span class="badge badge-{{ $statusColor }} text-sm">{{ ucfirst($schedule->status) }}</span>
    </div>

    {{-- Asset & Verification --}}
    <div class="card">
        <div class="card-header"><h3 class="font-semibold text-gray-900">Asset & Verification</h3></div>
        <div class="card-body grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <div class="text-xs text-gray-400 mb-1">Asset</div>
                <div class="font-medium text-gray-900">{{ $asset?->title ?? '—' }}</div>
                <div class="text-xs text-gray-400 mt-0.5">{{ $asset?->asset_type_label }}</div>
            </div>
            <div>
                <div class="text-xs text-gray-400 mb-1">Verification Reference</div>
                @if($verification)
                <a href="{{ route('admin.verifications.show', $verification) }}"
                   class="font-mono text-sm text-blue-600 hover:underline">{{ $verification->reference }}</a>
                <div class="text-xs text-gray-400 mt-0.5">
                    Status: <span class="badge badge-{{ $verification->status_color }}">{{ $verification->status_label }}</span>
                </div>
                @else
                <span class="text-gray-400">—</span>
                @endif
            </div>
            <div>
                <div class="text-xs text-gray-400 mb-1">Requester</div>
                @if($verification?->requester)
                <div class="flex items-center gap-2">
                    <img src="{{ $verification->requester->avatar_url }}" class="w-6 h-6 rounded-full" alt="">
                    <div>
                        <div class="text-sm font-medium text-gray-900">{{ $verification->requester->name }}</div>
                        <div class="text-xs text-gray-400">{{ $verification->requester->email }}</div>
                    </div>
                </div>
                @else
                <span class="text-gray-400">—</span>
                @endif
            </div>
            <div>
                <div class="text-xs text-gray-400 mb-1">Asset Number</div>
                <div class="font-mono text-sm text-gray-700">{{ $asset?->asset_number ?? '—' }}</div>
            </div>
        </div>
    </div>

    {{-- Inspection Details --}}
    <div class="card">
        <div class="card-header"><h3 class="font-semibold text-gray-900">Inspection Details</h3></div>
        <div class="card-body grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <div class="text-xs text-gray-400 mb-1">Inspector</div>
                @if($schedule->inspector)
                <div class="flex items-center gap-2">
                    <img src="{{ $schedule->inspector->avatar_url }}" class="w-6 h-6 rounded-full" alt="">
                    <div>
                        <div class="text-sm font-medium text-gray-900">{{ $schedule->inspector->name }}</div>
                        <div class="text-xs text-gray-400">{{ $schedule->inspector->email }}</div>
                    </div>
                </div>
                @else
                <span class="text-gray-400">—</span>
                @endif
            </div>
            <div>
                <div class="text-xs text-gray-400 mb-1">Scheduled At</div>
                <div class="text-sm font-medium text-gray-900">{{ $schedule->scheduled_at->format('d M Y, H:i') }}</div>
                <div class="text-xs text-gray-400">{{ $schedule->scheduled_at->diffForHumans() }}</div>
            </div>
            <div class="sm:col-span-2">
                <div class="text-xs text-gray-400 mb-1">Location</div>
                <div class="text-sm text-gray-900">{{ $schedule->location }}</div>
            </div>
            @if($schedule->notes)
            <div class="sm:col-span-2">
                <div class="text-xs text-gray-400 mb-1">Notes</div>
                <div class="text-sm text-gray-700 whitespace-pre-line">{{ $schedule->notes }}</div>
            </div>
            @endif
        </div>
    </div>

    {{-- Report (if completed) --}}
    @if($schedule->status === 'completed')
    <div class="card">
        <div class="card-header">
            <h3 class="font-semibold text-gray-900">Inspection Report</h3>
            <span class="text-xs text-gray-400">Submitted {{ $schedule->completed_at?->format('d M Y, H:i') }}</span>
        </div>
        <div class="card-body">
            <div class="p-4 bg-green-50 border border-green-200 rounded-lg text-sm text-gray-700 whitespace-pre-line">
                {{ $schedule->report }}
            </div>
        </div>
    </div>
    @elseif($schedule->status === 'scheduled')
    <div class="card">
        <div class="card-header">
            <h3 class="font-semibold text-gray-900">Schedule New Inspection</h3>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.inspections.schedule', $verification) }}">
                @csrf
                <div class="space-y-4">
                    <div>
                        <label class="form-label">Inspector <span class="text-red-500">*</span></label>
                        <select name="inspector_id" class="form-input" required>
                            <option value="">Select inspector…</option>
                            @php
                                $inspectors = \App\Models\User::whereIn('role', ['admin', 'super_admin'])
                                    ->orWhereJsonContains('sub_roles', 'inspector')
                                    ->orderBy('name')->get();
                            @endphp
                            @foreach($inspectors as $inspector)
                            <option value="{{ $inspector->id }}"
                                    {{ $schedule->inspector_id == $inspector->id ? 'selected' : '' }}>
                                {{ $inspector->name }} — {{ $inspector->email }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">New Scheduled Date & Time <span class="text-red-500">*</span></label>
                        <input type="datetime-local" name="scheduled_at" class="form-input" required
                               min="{{ now()->addHour()->format('Y-m-d\TH:i') }}">
                    </div>
                    <div>
                        <label class="form-label">Location <span class="text-red-500">*</span></label>
                        <input type="text" name="location" class="form-input" required value="{{ $schedule->location }}">
                    </div>
                    <div>
                        <label class="form-label">Notes</label>
                        <textarea name="notes" rows="3" class="form-input">{{ $schedule->notes }}</textarea>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="btn-primary">Reschedule Inspection</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    @endif

</div>
@endsection
