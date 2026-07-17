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
        <div class="flex justify-center p-4 bg-gray-50/50 dark:bg-slate-700/30 border border-gray-200/50 dark:border-slate-600 rounded-xl">
            <img src="data:image/svg+xml;base64,{{ $qrCodeSvg }}"
                 alt="QR Code" class="w-48 h-48">
        </div>
    </div>

    {{-- Manual key --}}
    <div>
        <h3 class="text-sm font-semibold text-gray-800 mb-2">Can't scan? Enter the key manually</h3>
        <div class="flex items-center gap-2 p-3 bg-gray-50/50 dark:bg-slate-700/30 border border-gray-200/50 dark:border-slate-600 rounded-lg">
            <code class="flex-1 font-mono text-sm text-gray-800 dark:text-gray-200 tracking-widest break-all">{{ $secret }}</code>
            <button type="button" onclick="navigator.clipboard.writeText({{ json_encode($secret) }})"
                    class="text-xs text-blue-600 hover:underline flex-shrink-0">Copy</button>
        </div>
        <p class="text-xs text-gray-400 mt-1">Time-based (TOTP), 30-second interval</p>
    </div>

    {{-- Step 2: Verify --}}
    <div>
        <h3 class="text-sm font-semibold text-gray-800 mb-2">Step 2 — Verify and enable</h3>
        <form method="POST" action="{{ route('two-factor.enable') }}" class="space-y-4" id="two-factor-setup-form">
            @csrf
            <div>
                <label class="form-label">Enter the 6-digit code from your app</label>
                <div class="code-input">
                    <input type="text" name="code" required autofocus maxlength="6" inputmode="numeric" autocomplete="one-time-code"
                           class="w-12 h-12 text-center text-2xl font-bold border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition bg-white"
                           placeholder="000000" oninput="handleSetupCodeInput(this)">
                </div>
                @error('code')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="btn-primary w-full justify-center py-3" id="enable-button">
                <span id="enable-button-text">Enable Two-Factor Authentication</span>
                <svg class="w-4 h-4 animate-spin hidden" id="enable-spinner" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.047 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
            </button>
        </form>
    </div>

    <div class="text-center">
        <a href="{{ route('profile') }}" class="text-xs text-gray-400 hover:text-gray-600">Cancel — go back to profile</a>
    </div>
</div>

@push('scripts')
<script>
// Auto-submit when 6 digits are entered
function handleSetupCodeInput(input) {
    if (input.value.length === 6) {
        document.getElementById('two-factor-setup-form').submit();
    }
}

// Form submission loading state
document.getElementById('two-factor-setup-form').addEventListener('submit', function() {
    const button = document.getElementById('enable-button');
    const text = document.getElementById('enable-button-text');
    const spinner = document.getElementById('enable-spinner');
    button.disabled = true;
    text.classList.add('hidden');
    spinner.classList.remove('hidden');
});
</script>
@endpush
@endsection
