@extends('layouts.auth')
@section('title', 'Two-Factor Authentication')
@section('auth-title', 'Two-Factor Authentication')
@section('auth-subtitle', 'Enter the 6-digit code from your authenticator app')

@section('content')
<div class="mb-5 p-4 bg-blue-50 border border-blue-200 rounded-lg flex items-start gap-3">
    <svg class="w-5 h-5 text-blue-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
    </svg>
    <div>
        <p class="text-blue-900 text-sm font-medium">Authentication required</p>
        <p class="text-blue-700 text-xs mt-0.5">Open your authenticator app (Google Authenticator, Authy, etc.) and enter the 6-digit code shown.</p>
    </div>
</div>

<form method="POST" action="{{ route('two-factor.verify') }}" class="space-y-5">
    @csrf
    <div>
        <label class="form-label">Authentication Code</label>
        <input type="text" name="code" required autofocus
               class="form-input text-center text-2xl tracking-widest font-mono @error('code') border-red-400 @enderror"
               placeholder="000000" maxlength="6" inputmode="numeric" autocomplete="one-time-code">
        @error('code')
        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <button type="submit" class="btn-primary w-full justify-center py-3 text-base">
        Verify & Continue
    </button>
</form>

<div class="mt-6">
    <div class="relative">
        <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-gray-200"></div></div>
        <div class="relative flex justify-center text-xs text-gray-400 bg-white px-3">Having trouble?</div>
    </div>
    <p class="text-center text-xs text-gray-500 mt-4">
        If you've lost access to your authenticator app, please
        <a href="{{ route('contact') }}" class="text-blue-600 hover:underline">contact support</a>.
    </p>
</div>
@endsection
