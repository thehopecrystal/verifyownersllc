@extends('layouts.app')
@section('title', 'My Inspections')
@section('page-title', 'My Inspections')

@section('content')
<div class="space-y-5">

    <p class="text-sm text-gray-500">
        Showing {{ $inspections->count() }} inspection{{ $inspections->count() !== 1 ? 's' : '' }} assigned to you.
    </p>

    @forelse($inspections as $schedule)
    @php
        $verification = $schedule->verificationRequest;
        $asset        = $verification?->asset;
        $statusColor  = match($schedule->status) {
            'scheduled'  => 'yellow',
            'completed'  => 'green',
            'cancelled'  => 'red',
            default      => 'gray',
        };
    @endphp

    <div class="card">
        <div class="card-header">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                    </svg>
                </div>
                <div class="flex-1 min-w-0">
                    <h3 class="font-semibold text-gray-900 truncate">{{ $asset?->title ?? 'Unknown Asset' }}</h3>
                    <p class="text-xs text-gray-400 mt-0.5">{{ $asset?->asset_type_label }} &middot; {{ $verification?->reference }}</p>
                </div>
            </div>
            <span class="badge badge-{{ $statusColor }} flex-shrink-0">{{ ucfirst($schedule->status) }}</span>
        </div>

        <div class="card-body">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-4">
                <div class="flex items-center gap-2 text-sm">
                    <svg class="w-4 h-4 text-gray-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    <div>
                        <div class="text-gray-500 text-xs">Scheduled</div>
                        <div class="font-medium text-gray-800">{{ $schedule->scheduled_at->format('d M Y, H:i') }}</div>
                    </div>
                </div>
                <div class="flex items-center gap-2 text-sm">
                    <svg class="w-4 h-4 text-gray-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    <div>
                        <div class="text-gray-500 text-xs">Location</div>
                        <div class="font-medium text-gray-800">{{ $schedule->location }}</div>
                    </div>
                </div>
                <div class="flex items-center gap-2 text-sm">
                    <svg class="w-4 h-4 text-gray-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                    <div>
                        <div class="text-gray-500 text-xs">Requester</div>
                        <div class="font-medium text-gray-800">{{ $verification?->requester?->name ?? '—' }}</div>
                    </div>
                </div>
            </div>

            @if($schedule->notes)
            <div class="p-3 bg-gray-50 rounded-lg text-sm text-gray-600 mb-4">
                <span class="font-medium text-gray-700">Notes:</span> {{ $schedule->notes }}
            </div>
            @endif

            @if($schedule->status === 'completed')
            {{-- Show submitted report --}}
            <div class="p-4 bg-green-50 border border-green-200 rounded-lg">
                <div class="flex items-center gap-2 mb-2">
                    <svg class="w-4 h-4 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span class="text-sm font-medium text-green-700">Report Submitted &mdash; {{ $schedule->completed_at?->format('d M Y, H:i') }}</span>
                </div>
                <p class="text-sm text-green-800 whitespace-pre-line">{{ $schedule->report }}</p>
            </div>
            @elseif($schedule->status === 'scheduled')
            {{-- Submit report form --}}
            <div class="border-t border-gray-100 pt-4">
                <h4 class="text-sm font-semibold text-gray-700 mb-3">Submit Inspection Report</h4>
                <form method="POST" action="{{ route('inspections.complete', $schedule) }}">
                    @csrf
                    <div class="space-y-3">
                        <div>
                            <label for="report_{{ $schedule->id }}" class="form-label">
                                Report <span class="text-red-500">*</span>
                                <span class="text-gray-400 font-normal">(minimum 50 characters)</span>
                            </label>
                            <textarea
                                id="report_{{ $schedule->id }}"
                                name="report"
                                rows="5"
                                class="form-input"
                                placeholder="Describe your findings in detail. Include the condition of the asset, location confirmation, any discrepancies, and your professional assessment…"
                                required
                                minlength="50">{{ old('report') }}</textarea>
                            @error('report')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="flex justify-end">
                            <button type="submit" class="btn-primary"
                                    onclick="return confirm('Submit this inspection report? This action cannot be undone.')">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                Submit Report
                            </button>
                        </div>
                    </div>
                </form>
            </div>
            @endif
        </div>
    </div>
    @empty
    <div class="card">
        <div class="card-body py-16 flex flex-col items-center justify-center text-center">
            <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mb-4">
                <svg class="w-8 h-8 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                </svg>
            </div>
            <h3 class="text-base font-semibold text-gray-900 mb-1">No inspections assigned</h3>
            <p class="text-sm text-gray-500">Inspections assigned to you will appear here.</p>
        </div>
    </div>
    @endforelse
</div>
@endsection
