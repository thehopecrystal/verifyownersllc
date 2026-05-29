@extends('layouts.app')
@section('title', 'Messages')
@section('page-title', 'Messages')

@push('styles')
<style>
    /* Make the messaging panel fill the remaining viewport height */
    #messaging-panel { height: calc(100vh - 130px); }
</style>
@endpush

@section('content')
<div id="messaging-panel" class="flex bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">

    {{-- ── Left panel: thread list ─────────────────────────────────────────── --}}
    <div class="w-full lg:w-1/3 border-r border-gray-200 flex flex-col flex-shrink-0">

        {{-- Header --}}
        <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between bg-gray-50">
            <h2 class="font-semibold text-gray-800 text-sm">Conversations</h2>
            <a href="{{ route('messages.create') }}"
               class="w-8 h-8 bg-blue-600 hover:bg-blue-700 text-white rounded-full flex items-center justify-center transition-colors"
               title="New message">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
            </a>
        </div>

        {{-- Thread list --}}
        <div class="flex-1 overflow-y-auto divide-y divide-gray-100">
            @forelse($threads as $thread)
            @php $other = $thread->other_participant; @endphp
            <a href="{{ route('messages.show', $thread) }}"
               class="flex items-start gap-3 px-4 py-3 hover:bg-gray-50 transition-colors group">
                {{-- Avatar --}}
                <div class="relative flex-shrink-0">
                    <img src="{{ $other?->avatar_url ?? 'https://ui-avatars.com/api/?name=Unknown&background=94a3b8&color=fff' }}"
                         class="w-10 h-10 rounded-full object-cover"
                         alt="{{ $other?->name }}">
                    @if($thread->unread_count > 0)
                    <span class="absolute -top-0.5 -right-0.5 w-3 h-3 bg-blue-600 rounded-full border-2 border-white"></span>
                    @endif
                </div>

                {{-- Thread info --}}
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-1">
                        <span class="text-sm font-semibold text-gray-900 truncate">
                            {{ $other?->name ?? 'Unknown' }}
                        </span>
                        <span class="text-xs text-gray-400 flex-shrink-0">
                            {{ $thread->last_message_at?->diffForHumans(null, true) }}
                        </span>
                    </div>
                    <p class="text-xs text-gray-500 truncate mt-0.5">{{ $thread->subject }}</p>
                    @if($thread->latest_message)
                    <p class="text-xs text-gray-400 truncate mt-0.5">
                        {{ Str::limit($thread->latest_message->body, 50) }}
                    </p>
                    @endif
                </div>

                {{-- Unread badge --}}
                @if($thread->unread_count > 0)
                <span class="flex-shrink-0 bg-blue-600 text-white text-xs font-bold w-5 h-5 rounded-full flex items-center justify-center">
                    {{ $thread->unread_count }}
                </span>
                @endif
            </a>
            @empty
            <div class="flex flex-col items-center justify-center h-full py-16 text-center px-6">
                <div class="w-12 h-12 bg-gray-100 rounded-full flex items-center justify-center mb-3">
                    <svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                    </svg>
                </div>
                <p class="text-sm font-medium text-gray-600">No conversations yet</p>
                <p class="text-xs text-gray-400 mt-1">Start a new message to get going.</p>
                <a href="{{ route('messages.create') }}" class="mt-3 btn-primary btn-sm">New Message</a>
            </div>
            @endforelse
        </div>
    </div>

    {{-- ── Right panel: empty state ────────────────────────────────────────── --}}
    <div class="hidden lg:flex flex-1 flex-col items-center justify-center bg-gray-50 text-center px-8">
        <div class="w-16 h-16 bg-blue-50 rounded-full flex items-center justify-center mb-4">
            <svg class="w-8 h-8 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
            </svg>
        </div>
        <h3 class="text-gray-700 font-semibold text-lg">Select a conversation</h3>
        <p class="text-gray-400 text-sm mt-1">Choose a thread on the left or start a new one.</p>
        <a href="{{ route('messages.create') }}" class="mt-4 btn-primary">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            New Message
        </a>
    </div>

</div>
@endsection
