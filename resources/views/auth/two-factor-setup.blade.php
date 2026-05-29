@extends('layouts.auth')
@section('title', 'Set Up Two-Factor Authentication')
@section('auth-title', 'Enable 2FA')
@section('auth-subtitle', 'Protect your account with an authenticator app')

@section('content')
<div class="space-y-6">
    {{-- Step 1: Scan QR --}}
    <div>
        <h3 class="text-sm font-semibold text-gray-800 mb-2">Step 1 — Scan the QR code</h3>
        <p class="text-xs text-gray-500 mb-4">Open your authenticator app (Google Authenticator, Authy, Microsoft Authenticator) and scan the QR code below.</p>
        <div class="flex justify-center p-4 bg-gray-50 border border-gray-200 rounded-xl">
            <img src="https://chart.googleapis.com/chart?chs=200x200&chld=M|0&cht=qr&chl={{ urlencode($qrCodeUrl) }}"
                 alt="QR Code" class="w-48 h-48">
        </div>
    </div>

    {{-- Manual key --}}
    <div>
        <h3 class="text-sm font-semibold text-gray-800 mb-2">Can't scan? Enter the key manually</h3>
        <div class="flex items-center gap-2 p-3 bg-gray-50 border border-gray-200 rounded-lg">
            <code class="flex-1 font-mono text-sm text-gray-800 tracking-widest break-all">{{ $secret }}</code>
            <button type="button" onclick="navigator.clipboard.writeText('{{ $secret }}')"
                    class="text-xs text-blue-600 hover:underline flex-shrink-0">Copy</button>
        </div>
        <p class="text-xs text-gray-400 mt-1">Time-based (TOTP), 30-second interval</p>
    </div>

    {{-- Step 2: Verify --}}
    <div>
        <h3 class="text-sm font-semibold text-gray-800 mb-2">Step 2 — Verify and enable</h3>
        <form method="POST" action="{{ route('two-factor.enable') }}" class="space-y-4">
            @csrf
            <div>
                <label class="form-label">Enter the 6-digit code from your app</label>
                <input type="text" name="code" required autofocus
                       class="form-input text-center text-xl tracking-widest font-mono @error('code') border-red-400 @enderror"
                       placeholder="000000" maxlength="6" inputmode="numeric" autocomplete="one-time-code">
                @error('code')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="btn-primary w-full justify-center py-3">
                Enable Two-Factor Authentication
            </button>
        </form>
    </div>

    <div class="text-center">
        <a href="{{ route('profile') }}" class="text-xs text-gray-400 hover:text-gray-600">Cancel — go back to profile</a>
    </div>
</div>
@endsection
