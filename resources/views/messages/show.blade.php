@extends('layouts.app')
@section('title', $thread->subject)
@section('page-title', 'Messages')

@push('styles')
<style>
    #messaging-panel { height: calc(100vh - 130px); }
    #chat-messages   { scroll-behavior: smooth; }
</style>
@endpush

@section('content')
<div id="messaging-panel" class="flex bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">

    {{-- ── Left panel: thread list ─────────────────────────────────────────── --}}
    <div class="hidden lg:flex w-1/3 border-r border-gray-200 flex-col flex-shrink-0">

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
            @forelse($threads as $t)
            @php $other = $t->other_participant; @endphp
            <a href="{{ route('messages.show', $t) }}"
               class="flex items-start gap-3 px-4 py-3 transition-colors group
                      {{ $t->id === $thread->id ? 'bg-blue-50 border-l-2 border-blue-600' : 'hover:bg-gray-50' }}">
                <div class="relative flex-shrink-0">
                    <img src="{{ $other?->avatar_url ?? 'https://ui-avatars.com/api/?name=Unknown&background=94a3b8&color=fff' }}"
                         class="w-10 h-10 rounded-full object-cover"
                         alt="{{ $other?->name }}">
                    @if($t->unread_count > 0)
                    <span class="absolute -top-0.5 -right-0.5 w-3 h-3 bg-blue-600 rounded-full border-2 border-white"></span>
                    @endif
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-1">
                        <span class="text-sm font-semibold text-gray-900 truncate">
                            {{ $other?->name ?? 'Unknown' }}
                        </span>
                        <span class="text-xs text-gray-400 flex-shrink-0">
                            {{ $t->last_message_at?->diffForHumans(null, true) }}
                        </span>
                    </div>
                    <p class="text-xs text-gray-500 truncate mt-0.5">{{ $t->subject }}</p>
                    @if($t->latest_message)
                    <p class="text-xs text-gray-400 truncate mt-0.5">
                        {{ Str::limit($t->latest_message->body, 50) }}
                    </p>
                    @endif
                </div>
                @if($t->unread_count > 0)
                <span class="flex-shrink-0 bg-blue-600 text-white text-xs font-bold w-5 h-5 rounded-full flex items-center justify-center">
                    {{ $t->unread_count }}
                </span>
                @endif
            </a>
            @empty
            <div class="flex flex-col items-center justify-center py-16 px-6 text-center">
                <p class="text-sm text-gray-400">No other conversations.</p>
            </div>
            @endforelse
        </div>
    </div>

    {{-- ── Right panel: active thread ──────────────────────────────────────── --}}
    <div class="flex-1 flex flex-col min-w-0">

        {{-- Thread header --}}
        @php $otherUser = $thread->participants->firstWhere('id', '!=', auth()->id()); @endphp
        <div class="px-4 py-3 border-b border-gray-100 bg-white flex items-center gap-3 flex-shrink-0">
            <a href="{{ route('messages.index') }}" class="lg:hidden text-gray-500 hover:text-gray-700 mr-1">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
            </a>
            <img src="{{ $otherUser?->avatar_url ?? 'https://ui-avatars.com/api/?name=Unknown&background=94a3b8&color=fff' }}"
                 class="w-9 h-9 rounded-full object-cover flex-shrink-0"
                 alt="{{ $otherUser?->name }}">
            <div class="flex-1 min-w-0">
                <p class="text-sm font-semibold text-gray-900 truncate">{{ $otherUser?->name ?? 'Unknown' }}</p>
                <p class="text-xs text-gray-400 truncate">{{ $thread->subject }}</p>
            </div>
            @if($thread->threadable)
            <a href="{{ route('assets.show', $thread->threadable) }}"
               class="hidden sm:flex items-center gap-1 text-xs text-blue-600 bg-blue-50 px-2 py-1 rounded-full hover:bg-blue-100 transition-colors">
                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                </svg>
                Asset linked
            </a>
            @endif
        </div>

        {{-- Messages area --}}
        <div id="chat-messages" class="flex-1 overflow-y-auto px-4 py-4 space-y-3 bg-gray-50">
            @forelse($thread->messages as $message)
            @php $isMine = $message->sender_id === auth()->id(); @endphp
            <div class="flex {{ $isMine ? 'justify-end' : 'justify-start' }} gap-2">
                @if(!$isMine)
                <img src="{{ $message->sender?->avatar_url }}"
                     class="w-7 h-7 rounded-full object-cover flex-shrink-0 self-end mb-1"
                     alt="{{ $message->sender?->name }}">
                @endif

                <div class="max-w-xs sm:max-w-sm lg:max-w-md xl:max-w-lg">
                    @if(!$isMine)
                    <p class="text-xs text-gray-400 mb-1 px-1">{{ $message->sender?->name }}</p>
                    @endif
                    <div class="px-3.5 py-2.5 rounded-2xl text-sm leading-relaxed
                        {{ $isMine
                            ? 'bg-blue-600 text-white rounded-br-sm'
                            : 'bg-white text-gray-800 rounded-bl-sm shadow-sm border border-gray-100' }}">
                        {!! nl2br(e($message->body)) !!}
                    </div>
                    <p class="text-xs text-gray-400 mt-1 px-1 {{ $isMine ? 'text-right' : 'text-left' }}">
                        {{ $message->created_at->format('H:i') }}
                        @if($isMine && $message->created_at->isToday())
                        · Today
                        @elseif($isMine)
                        · {{ $message->created_at->format('d M') }}
                        @endif
                    </p>
                </div>
            </div>
            @empty
            <div class="flex flex-col items-center justify-center h-full py-12 text-center">
                <p class="text-gray-400 text-sm">No messages yet. Say hello!</p>
            </div>
            @endforelse
        </div>

        {{-- Reply form --}}
        @if(!$thread->is_closed)
        <div class="px-4 py-3 bg-white border-t border-gray-100 flex-shrink-0">
            @if($errors->any())
            <p class="text-red-600 text-xs mb-2">{{ $errors->first() }}</p>
            @endif
            <form method="POST" action="{{ route('messages.reply', $thread) }}"
                  class="flex items-end gap-2">
                @csrf
                <textarea name="body"
                          rows="1"
                          placeholder="Type a message…"
                          required
                          class="flex-1 resize-none rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:border-blue-400 focus:ring-2 focus:ring-blue-100 transition-all"
                          style="max-height: 120px;"
                          oninput="this.style.height='auto';this.style.height=Math.min(this.scrollHeight,120)+'px'">{{ old('body') }}</textarea>
                <button type="submit"
                        class="w-10 h-10 bg-blue-600 hover:bg-blue-700 text-white rounded-full flex items-center justify-center flex-shrink-0 transition-colors">
                    <svg class="w-4 h-4 -rotate-45" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                    </svg>
                </button>
            </form>
        </div>
        @else
        <div class="px-4 py-3 bg-gray-50 border-t border-gray-100 text-center text-xs text-gray-400">
            This conversation has been closed.
        </div>
        @endif

    </div>
</div>
@endsection

@push('scripts')
<script>
    // Scroll chat to bottom on load
    const chat = document.getElementById('chat-messages');
    if (chat) chat.scrollTop = chat.scrollHeight;
</script>
@endpush
