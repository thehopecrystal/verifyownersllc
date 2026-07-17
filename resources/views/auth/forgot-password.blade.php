@extends('layouts.auth')
@section('title', 'Forgot Password')
@section('auth-title', 'Reset your password')
@section('auth-subtitle', 'Enter your email to receive a reset link')

@section('content')
<div class="space-y-5">
    <div class="w-16 h-16 bg-blue-100/50 dark:bg-blue-900/30 rounded-full flex items-center justify-center mx-auto">
        <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4H12a2 2 0 002-2V7a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
        </svg>
    </div>

    <p class="text-center text-gray-600 text-sm">
        Enter the email address associated with your account and we'll send you a link to reset your password.
    </p>

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5" id="forgot-form">
        @csrf
        <div>
            <label class="form-label">Email Address</label>
            <div class="relative">
                <div class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                </div>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus
                       class="form-input-icon @error('email') border-red-400 @enderror"
                       placeholder="you@example.com">
            </div>
            @error('email')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="btn-primary w-full justify-center py-3" id="forgot-button">
            <span id="forgot-button-text">Send Reset Link</span>
            <svg class="w-4 h-4 animate-spin hidden" id="forgot-spinner" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.047 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
        </button>
    </form>

    <div class="mt-6 text-center">
        <a href="{{ route('login') }}" class="text-sm text-blue-600 hover:underline">Back to sign in</a>
    </div>
</div>

@push('scripts')
<script>
document.getElementById('forgot-form').addEventListener('submit', function() {
    const button = document.getElementById('forgot-button');
    const text = document.getElementById('forgot-button-text');
    const spinner = document.getElementById('forgot-spinner');
    button.disabled = true;
    text.classList.add('hidden');
    spinner.classList.remove('hidden');
});
</script>
@endpush
@endsection
