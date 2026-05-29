@extends('layouts.app')
@section('title', 'New Message')
@section('page-title', 'New Message')

@section('content')
<div class="max-w-xl mx-auto">
    <div class="card">
        <div class="card-header flex items-center gap-3">
            <a href="{{ route('messages.index') }}" class="text-gray-400 hover:text-gray-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
            </a>
            <h2 class="font-semibold text-gray-900">Start a new conversation</h2>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('messages.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">To (email address)</label>
                    <input type="email" name="recipient_email" required
                           value="{{ old('recipient_email') }}"
                           placeholder="recipient@example.com"
                           class="input w-full">
                    @error('recipient_email')
                    <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Subject</label>
                    <input type="text" name="subject" required
                           value="{{ old('subject') }}"
                           placeholder="What is this about?"
                           class="input w-full">
                    @error('subject')
                    <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Message</label>
                    <textarea name="body" rows="5" required
                              placeholder="Write your message here…"
                              class="input w-full resize-none">{{ old('body') }}</textarea>
                    @error('body')
                    <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center gap-3 pt-2">
                    <button type="submit" class="btn-primary">Send Message</button>
                    <a href="{{ route('messages.index') }}" class="btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
