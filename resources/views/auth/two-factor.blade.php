@extends('layouts.auth')
@section('title', 'Two-Factor Authentication')
@section('auth-title', 'Two-Factor Authentication')
@section('auth-subtitle', 'Enter the 6-digit code from your authenticator app')

@section('content')
<div class="space-y-6">
    <div class="p-4 bg-blue-50/80 dark:bg-blue-900/20 border border-blue-200/50 dark:border-blue-800/30 rounded-xl flex items-start gap-3">
        <svg class="w-5 h-5 text-blue-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
        </svg>
        <div>
            <p class="text-blue-900 dark:text-blue-300 text-sm font-medium">Authentication required</p>
            <p class="text-blue-700 dark:text-blue-400 text-xs mt-0.5">Enter the 6-digit code from your authenticator app — or one of your recovery codes (format: XXXXX-XXXXX).</p>
        </div>
    </div>

    <form method="POST" action="{{ route('two-factor.verify') }}" class="space-y-5" id="two-factor-form">
        @csrf
        <div>
            <label class="form-label">Authentication or Recovery Code</label>
            <div class="code-input">
                <input type="text" name="code" required autofocus maxlength="11" autocomplete="one-time-code"
                       class="w-full h-12 text-center text-xl font-bold tracking-widest border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition bg-white"
                       placeholder="000000 or XXXXX-XXXXX" id="code-input" oninput="handleCodeInput(this)">
            </div>
            @error('code')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="btn-primary w-full justify-center py-3 text-base" id="verify-button">
            <span id="verify-button-text">Verify & Continue</span>
            <svg class="w-4 h-4 animate-spin hidden" id="verify-spinner" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.047 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
        </button>
    </form>

    <div class="mt-6">
        <div class="relative">
            <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-gray-200"></div></div>
            <div class="relative flex justify-center text-xs text-gray-400 bg-white/80 dark:bg-slate-800/80 px-3">Having trouble?</div>
        </div>
        <p class="text-center text-xs text-gray-500 mt-4">
            Lost your authenticator app? Use one of the recovery codes you saved when enabling 2FA.
            Each code works once — no recovery codes left?
            <a href="{{ route('contact') }}" class="text-blue-600 hover:underline">contact support</a>.
        </p>
    </div>
</div>

@push('scripts')
<script>
// Auto-submit only when a complete 6-digit TOTP code is entered
// (recovery codes are 11 characters and should be submitted manually)
function handleCodeInput(input) {
    if (input.value.length === 6 && /^\d{6}$/.test(input.value)) {
        document.getElementById('two-factor-form').submit();
    }
}

// Form submission loading state
document.getElementById('two-factor-form').addEventListener('submit', function() {
    const button = document.getElementById('verify-button');
    const text = document.getElementById('verify-button-text');
    const spinner = document.getElementById('verify-spinner');
    button.disabled = true;
    text.classList.add('hidden');
    spinner.classList.remove('hidden');
});
</script>
@endpush
@endsection
