@extends('layouts.app')
@section('title', 'Notifications')
@section('page-title', 'Notifications')

@section('content')
<div class="max-w-3xl mx-auto space-y-4">

    {{-- Header row --}}
    <div class="flex items-center justify-between">
        <p class="text-sm text-gray-500">
            {{ $notifications->total() }} notification{{ $notifications->total() !== 1 ? 's' : '' }}
            @if(auth()->user()->unreadNotifications->count() > 0)
            &mdash; <span class="text-blue-600 font-medium">{{ auth()->user()->unreadNotifications->count() }} unread</span>
            @endif
        </p>
        @if(auth()->user()->unreadNotifications->count() > 0)
        <form method="POST" action="{{ route('notifications.mark-all-read') }}">
            @csrf
            <button type="submit" class="btn-secondary btn-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                Mark all read
            </button>
        </form>
        @endif
    </div>

    {{-- Notifications list --}}
    @forelse($notifications as $notification)
    @php
        $data    = $notification->data;
        $isRead  = !is_null($notification->read_at);
        $icon    = $data['icon'] ?? 'default';
    @endphp

    <div class="card {{ $isRead ? '' : 'border-l-4 border-l-blue-500' }} relative">
        <div class="card-body">
            <div class="flex items-start gap-4">

                {{-- Icon --}}
                <div class="flex-shrink-0 w-10 h-10 rounded-full flex items-center justify-center
                    {{ match($icon) {
                        'verification' => 'bg-blue-100 text-blue-600',
                        'transfer'     => 'bg-purple-100 text-purple-600',
                        'asset'        => 'bg-green-100 text-green-600',
                        'stolen'       => 'bg-red-100 text-red-600',
                        default        => 'bg-gray-100 text-gray-500',
                    } }}">
                    @if($icon === 'verification')
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    @elseif($icon === 'transfer')
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                    </svg>
                    @elseif($icon === 'asset')
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                    </svg>
                    @elseif($icon === 'stolen')
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                    </svg>
                    @else
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                    @endif
                </div>

                {{-- Content --}}
                <div class="flex-1 min-w-0">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="text-sm font-semibold text-gray-900 {{ $isRead ? '' : 'text-blue-900' }}">
                                {{ $data['title'] ?? 'Notification' }}
                            </p>
                            <p class="text-sm text-gray-600 mt-0.5">{{ $data['message'] ?? '' }}</p>
                        </div>
                        @if(!$isRead)
                        <span class="flex-shrink-0 w-2 h-2 mt-1.5 rounded-full bg-blue-500"></span>
                        @endif
                    </div>
                    <div class="flex items-center gap-4 mt-2">
                        <span class="text-xs text-gray-400">{{ $notification->created_at->diffForHumans() }}</span>
                        @if(isset($data['url']))
                        <a href="{{ $data['url'] }}" class="text-xs text-blue-600 hover:underline">View details</a>
                        @endif
                        @if(!$isRead)
                        <form method="POST" action="{{ route('notifications.mark-read', $notification->id) }}" class="inline">
                            @csrf
                            <button type="submit" class="text-xs text-gray-400 hover:text-gray-600">Mark read</button>
                        </form>
                        @endif
                        <form method="POST" action="{{ route('notifications.destroy', $notification->id) }}" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs text-red-400 hover:text-red-600"
                                    onclick="return confirm('Delete this notification?')">Delete</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @empty
    {{-- Empty state --}}
    <div class="card">
        <div class="card-body py-16 flex flex-col items-center justify-center text-center">
            <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mb-4">
                <svg class="w-8 h-8 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                          d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                </svg>
            </div>
            <h3 class="text-base font-semibold text-gray-900 mb-1">No notifications yet</h3>
            <p class="text-sm text-gray-500 max-w-xs">You're all caught up! Notifications about your assets, verifications, and transfers will appear here.</p>
        </div>
    </div>
    @endforelse

    {{-- Pagination --}}
    @if($notifications->hasPages())
    <div class="mt-4">
        {{ $notifications->links() }}
    </div>
    @endif

</div>
@endsection
