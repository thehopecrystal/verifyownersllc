@extends('layouts.app')
@section('title', 'Verification Status')
@section('page-title', 'Verification Request')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div class="card">
        <div class="card-body">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm text-gray-500 font-mono">{{ $verification->reference }}</p>
                    <h2 class="text-xl font-bold text-gray-900 mt-1">{{ $verification->asset->title }}</h2>
                </div>
                <span class="badge badge-{{ $verification->status_color }} text-sm px-3 py-1.5">{{ $verification->status_label }}</span>
            </div>

            {{-- Stage progress --}}
            <div class="mt-6 pt-6 border-t border-gray-100">
                <div class="flex justify-between gap-1">
                    @foreach(\App\Models\VerificationRequest::$stages as $key => $stage)
                    @php
                    $isDone = $stage['order'] < $verification->stage_order;
                    $isActive = $key === $verification->current_stage;
                    @endphp
                    <div class="flex-1 flex flex-col items-center text-center">
                        <div class="w-9 h-9 rounded-full flex items-center justify-center text-xs font-bold mb-2
                            {{ $isDone ? 'bg-green-500 text-white' : ($isActive ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-500') }}">
                            @if($isDone)✓@else{{ $stage['order'] }}@endif
                        </div>
                        <div class="text-xs {{ $isActive ? 'text-blue-700 font-semibold' : ($isDone ? 'text-green-700' : 'text-gray-400') }}">
                            {{ $stage['label'] }}
                        </div>
                    </div>
                    @if(!$loop->last)
                    <div class="flex-1 flex items-start pt-4"><div class="w-full h-0.5 {{ $isDone ? 'bg-green-500' : 'bg-gray-200' }}"></div></div>
                    @endif
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    @if($verification->notes)
    <div class="card border-blue-200 bg-blue-50">
        <div class="card-body">
            <h4 class="text-sm font-semibold text-blue-900 mb-1">Admin Notes</h4>
            <p class="text-sm text-blue-800">{{ $verification->notes }}</p>
        </div>
    </div>
    @endif

    @if($verification->status === 'rejected')
    <div class="card border-red-200 bg-red-50">
        <div class="card-body">
            <h4 class="text-sm font-semibold text-red-900 mb-1">Rejection Reason</h4>
            <p class="text-sm text-red-800">{{ $verification->rejection_reason }}</p>
        </div>
    </div>
    @endif

    {{-- Activity timeline --}}
    @if($verification->stageLogs->count() > 0)
    <div class="card">
        <div class="card-header"><h3 class="font-semibold text-gray-900 text-sm">Activity Timeline</h3></div>
        <div class="card-body">
            <div class="space-y-4">
                @foreach($verification->stageLogs as $log)
                <div class="flex gap-4">
                    <div class="flex flex-col items-center">
                        <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center flex-shrink-0">
                            <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        @if(!$loop->last)<div class="w-0.5 flex-1 bg-gray-200 my-1 mt-1"></div>@endif
                    </div>
                    <div class="pb-4">
                        <div class="text-sm font-medium text-gray-900">{{ $log->action }}</div>
                        @if($log->notes)<div class="text-sm text-gray-600 mt-1">{{ $log->notes }}</div>@endif
                        <div class="text-xs text-gray-400 mt-1">{{ $log->created_at->format('d M Y \a\t H:i') }}</div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
    @endif

    <div class="flex gap-3">
        <a href="{{ route('assets.show', $verification->asset) }}" class="btn-secondary">View Asset</a>
        <a href="{{ route('verifications.index') }}" class="btn-secondary">All Verifications</a>
    </div>
</div>
@endsection
