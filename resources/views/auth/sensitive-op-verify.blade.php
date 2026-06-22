@extends('layouts.auth')
@section('title', 'Confirm Your Password')
@section('auth-title', 'Confirm Your Password')
@section('auth-subtitle', 'Re-enter your password to continue with this sensitive operation')

@section('content')
<div class="mb-5 p-4 bg-yellow-50 border border-yellow-200 rounded-lg flex items-start gap-3">
    <svg class="w-5 h-5 text-yellow-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M12 3a9 9 0 100 18A9 9 0 0012 3z"/>
    </svg>
    <div>
        <p class="text-yellow-900 text-sm font-medium">Security confirmation required</p>
        <p class="text-yellow-700 text-xs mt-0.5">This action requires you to confirm your password. Enable two-factor authentication for stronger protection.</p>
    </div>
</div>

<form method="POST" action="{{ route('sensitive-op.verify.post') }}" class="space-y-5">
    @csrf
    <div>
        <label class="form-label">Password</label>
        <input type="password" name="password" required autofocus
               class="form-input @error('password') border-red-400 @enderror"
               autocomplete="current-password">
        @error('password')
        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <button type="submit" class="btn-primary w-full justify-center py-3 text-base">
        Confirm & Continue
    </button>
</form>

<div class="mt-6 text-center">
    <p class="text-xs text-gray-500">
        Want stronger security?
        <a href="{{ route('two-factor.setup') }}" class="text-blue-600 hover:underline">Enable two-factor authentication</a>
    </p>
</div>
@endsection
