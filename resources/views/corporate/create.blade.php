@extends('layouts.app')
@section('title', 'Create Corporate Account')
@section('page-title', 'Create Corporate Account')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-6 py-5 border-b border-gray-100">
            <h2 class="font-semibold text-gray-900">Corporate Account Details</h2>
            <p class="text-gray-500 text-sm mt-0.5">
                Register your company on VerifyOwners to manage assets and team members under a single account.
            </p>
        </div>

        <form method="POST" action="{{ route('corporate.store') }}" class="px-6 py-6 space-y-5">
            @csrf

            {{-- Company Name --}}
            <div>
                <label for="name" class="block text-sm font-semibold text-gray-700 mb-1.5">
                    Company Name <span class="text-red-500">*</span>
                </label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" required
                       placeholder="Acme Enterprises Ltd."
                       class="w-full border {{ $errors->has('name') ? 'border-red-400' : 'border-gray-200' }} rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                @error('name')
                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- RC Number --}}
            <div>
                <label for="rc_number" class="block text-sm font-semibold text-gray-700 mb-1.5">
                    RC Number <span class="text-red-500">*</span>
                </label>
                <input type="text" id="rc_number" name="rc_number" value="{{ old('rc_number') }}" required
                       placeholder="RC123456"
                       class="w-full border {{ $errors->has('rc_number') ? 'border-red-400' : 'border-gray-200' }} rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                <p class="text-gray-400 text-xs mt-1">Corporate Affairs Commission registration number.</p>
                @error('rc_number')
                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Description --}}
            <div>
                <label for="description" class="block text-sm font-semibold text-gray-700 mb-1.5">
                    Description
                </label>
                <textarea id="description" name="description" rows="3"
                          placeholder="Brief description of your company..."
                          class="w-full border {{ $errors->has('description') ? 'border-red-400' : 'border-gray-200' }} rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none">{{ old('description') }}</textarea>
                @error('description')
                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Address --}}
            <div>
                <label for="address" class="block text-sm font-semibold text-gray-700 mb-1.5">
                    Business Address
                </label>
                <textarea id="address" name="address" rows="2"
                          placeholder="123 Business Avenue, Victoria Island, Lagos"
                          class="w-full border {{ $errors->has('address') ? 'border-red-400' : 'border-gray-200' }} rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none">{{ old('address') }}</textarea>
                @error('address')
                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Email + Phone --}}
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label for="email" class="block text-sm font-semibold text-gray-700 mb-1.5">
                        Corporate Email
                    </label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                           placeholder="info@company.com"
                           class="w-full border {{ $errors->has('email') ? 'border-red-400' : 'border-gray-200' }} rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    @error('email')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="phone" class="block text-sm font-semibold text-gray-700 mb-1.5">
                        Corporate Phone
                    </label>
                    <input type="tel" id="phone" name="phone" value="{{ old('phone') }}"
                           placeholder="+234 800 000 0000"
                           class="w-full border {{ $errors->has('phone') ? 'border-red-400' : 'border-gray-200' }} rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    @error('phone')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Notice --}}
            <div class="bg-blue-50 border border-blue-100 rounded-xl px-4 py-3 flex items-start gap-3">
                <svg class="w-5 h-5 text-blue-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <p class="text-blue-700 text-sm">
                    By creating a corporate account you will be set as the account owner and can add team members after creation.
                </p>
            </div>

            {{-- Actions --}}
            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('dashboard') }}"
                   class="px-5 py-2.5 text-sm font-semibold text-gray-600 hover:text-gray-900 border border-gray-200 rounded-xl transition-colors">
                    Cancel
                </a>
                <button type="submit"
                        class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-6 py-2.5 rounded-xl text-sm transition-colors">
                    Create Corporate Account
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
