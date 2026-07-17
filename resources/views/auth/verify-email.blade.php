@extends('layouts.auth')
@section('title', 'Verify Email')
@section('auth-title', 'Check your email')
@section('auth-subtitle', 'We sent a verification link to your email')

@section('content')
<div class="text-center space-y-5">
    <div class="w-16 h-16 bg-blue-100/50 dark:bg-blue-900/30 rounded-full flex items-center justify-center mx-auto">
        <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
        </svg>
    </div>

    <p class="text-gray-600 text-sm">
        Thanks for registering! Before getting started, please verify your email address by clicking on the link we just emailed to you.
    </p>

    @if(session('message'))
    <div class="p-4 bg-green-50/80 dark:bg-green-900/20 border border-green-200/50 dark:border-green-800/30 rounded-xl animate-fade-in">
        <p class="text-green-800 dark:text-green-300 text-sm">{{ session('message') }}</p>
    </div>
    @endif

    <form method="POST" action="{{ route('verification.send') }}" id="resend-form">
        @csrf
        <button type="submit" class="btn-primary w-full justify-center py-3" id="resend-button" {{ session('message') ? 'disabled' : '' }}>
            <span id="resend-text">Resend Verification Email</span>
            <span id="countdown-timer" class="hidden"></span>
        </button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-4">
        @csrf
        <button type="submit" class="text-sm text-gray-500 hover:text-gray-700">Log out</button>
    </form>
</div>

@push('scripts')
<script>
// Resend timer functionality
(function() {
    const button = document.getElementById('resend-button');
    const text = document.getElementById('resend-text');
    const timer = document.getElementById('countdown-timer');

    // Check if we should start with a timer (from session)
    const lastSent = localStorage.getItem('lastVerificationSent');
    const now = Date.now();

    if (lastSent && now - parseInt(lastSent) < 60000) {
        // 60 second cooldown
        button.disabled = true;
        text.classList.add('hidden');
        timer.classList.remove('hidden');

        let seconds = Math.ceil((60000 - (now - parseInt(lastSent))) / 1000);
        timer.textContent = `Resend in ${seconds}s`;

        const interval = setInterval(() => {
            seconds--;
            if (seconds <= 0) {
                clearInterval(interval);
                button.disabled = false;
                text.classList.remove('hidden');
                timer.classList.add('hidden');
                localStorage.removeItem('lastVerificationSent');
            } else {
                timer.textContent = `Resend in ${seconds}s`;
            }
        }, 1000);
    }

    // Set timer on form submit
    document.getElementById('resend-form').addEventListener('submit', function() {
        localStorage.setItem('lastVerificationSent', Date.now().toString());
    });
})();
</script>
@endpush
@endsection
