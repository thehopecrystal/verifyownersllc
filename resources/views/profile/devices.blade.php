@extends('layouts.app')
@section('title', 'Login Devices')
@section('page-title', 'Login Devices')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">

    <div class="card">
        <div class="card-header">
            <h3 class="font-semibold text-gray-900">Recognised Devices</h3>
            <span class="text-xs text-gray-400">{{ $devices->count() }} device(s) on record</span>
        </div>
        @if($devices->count() > 0)
        <div class="divide-y divide-gray-100">
            @foreach($devices as $device)
            <div class="px-6 py-4 flex items-start justify-between gap-4">
                <div class="flex items-start gap-3">
                    {{-- Device icon --}}
                    <div class="w-10 h-10 rounded-full bg-gray-100 flex items-center justify-center flex-shrink-0 mt-0.5">
                        @php
                            $ua = strtolower($device->user_agent ?? '');
                            $isPhone   = str_contains($ua, 'iphone') || str_contains($ua, 'android');
                            $isTablet  = str_contains($ua, 'ipad');
                        @endphp
                        @if($isPhone)
                        <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                        </svg>
                        @elseif($isTablet)
                        <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                        </svg>
                        @else
                        <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                        @endif
                    </div>

                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-medium text-gray-900 text-sm">{{ $device->device_name ?? 'Unknown Device' }}</span>
                            @if($device->is_trusted)
                            <span class="badge badge-green text-xs">Trusted</span>
                            @endif
                        </div>
                        <div class="text-xs text-gray-500 mt-0.5">
                            IP: {{ $device->ip_address }}
                            @if($device->city || $device->country)
                            &mdash; {{ implode(', ', array_filter([$device->city, $device->country])) }}
                            @endif
                        </div>
                        <div class="text-xs text-gray-400 mt-0.5">
                            Last seen: {{ $device->last_seen_at?->diffForHumans() }}
                            &middot;
                            First seen: {{ $device->first_seen_at?->format('d M Y') }}
                        </div>
                        @if($device->user_agent)
                        <div class="text-xs text-gray-300 mt-0.5 truncate max-w-xs" title="{{ $device->user_agent }}">
                            {{ Str::limit($device->user_agent, 60) }}
                        </div>
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-2 flex-shrink-0">
                    <form method="POST" action="{{ route('profile.devices.trust', $device) }}">
                        @csrf @method('PATCH')
                        <button type="submit"
                                class="text-xs {{ $device->is_trusted ? 'text-amber-600 hover:text-amber-800' : 'text-blue-600 hover:text-blue-800' }} font-medium hover:underline">
                            {{ $device->is_trusted ? 'Untrust' : 'Trust' }}
                        </button>
                    </form>
                    <span class="text-gray-200">|</span>
                    <form method="POST" action="{{ route('profile.devices.remove', $device) }}"
                          onsubmit="return confirm('Remove this device from your account?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-xs text-red-600 hover:text-red-800 font-medium hover:underline">
                            Remove
                        </button>
                    </form>
                </div>
            </div>
            @endforeach
        </div>
        @else
        <div class="card-body text-center py-10 text-gray-400">
            <svg class="w-10 h-10 mx-auto mb-3 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
            </svg>
            <p class="text-sm">No devices recorded yet.</p>
        </div>
        @endif
    </div>

    <div class="p-4 bg-amber-50 border border-amber-200 rounded-lg text-xs text-amber-800">
        <strong>Security tip:</strong> If you see a device you don't recognise, remove it immediately and change your password. Trusted devices skip the new-device notification on login.
    </div>

    <div class="text-right">
        <a href="{{ route('profile') }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; Back to Profile</a>
    </div>
</div>
@endsection
