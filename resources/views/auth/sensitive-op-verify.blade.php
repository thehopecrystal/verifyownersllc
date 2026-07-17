@extends('layouts.auth')
@section('title', 'Confirm Your Password')
@section('auth-title', 'Confirm Your Password')
@section('auth-subtitle', 'Re-enter your password to continue with this sensitive operation')

@section('content')
<div class="space-y-5">
    <div class="p-4 bg-yellow-50/80 dark:bg-yellow-900/20 border border-yellow-200/50 dark:border-yellow-800/30 rounded-xl flex items-start gap-3">
        <svg class="w-5 h-5 text-yellow-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M12 3a9 9 0 100 18A9 9 0 0012 3z"/>
        </svg>
        <div>
            <p class="text-yellow-900 dark:text-yellow-300 text-sm font-medium">Security confirmation required</p>
            <p class="text-yellow-700 dark:text-yellow-400 text-xs mt-0.5">This action requires you to confirm your password. Enable two-factor authentication for stronger protection.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('sensitive-op.verify.post') }}" class="space-y-5" id="sensitive-form">
        @csrf
        <div>
            <label class="form-label">Password</label>
            <div class="relative">
                <input type="password" name="password" required autofocus id="sensitive-password"
                       class="form-input w-full pr-10 @error('password') border-red-400 @enderror"
                       autocomplete="current-password" placeholder="Enter your password">
                <button type="button" onclick="toggleSensitivePassword()" class="password-toggle">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" id="sensitive-eye-icon">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                </button>
            </div>
            @error('password')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="btn-primary w-full justify-center py-3 text-base" id="confirm-button">
            <span id="confirm-button-text">Confirm & Continue</span>
            <svg class="w-4 h-4 animate-spin hidden" id="confirm-spinner" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.047 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
        </button>
    </form>

    <div class="mt-6 text-center">
        <p class="text-xs text-gray-500">
            Want stronger security?
            <a href="{{ route('two-factor.setup') }}" class="text-blue-600 hover:underline">Enable two-factor authentication</a>
        </p>
    </div>
</div>

@push('scripts')
<script>
function toggleSensitivePassword() {
    const input = document.getElementById('sensitive-password');
    const icon = document.getElementById('sensitive-eye-icon');
    const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
    input.setAttribute('type', type);
    updateSensitiveEyeIcon(icon, type);
}

function updateSensitiveEyeIcon(icon, type) {
    if (type === 'text') {
        icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 0M9.878 16.992l5.694-5.694M9.88 16.992a3 3 0 01-4.242-4.242m7.532 7.532a3 3 0 01-4.242-4.242M21.75 12a9.75 9.75 0 01-1.063 4.658M15.75 12a3.75 3.75 0 00-3.75-3.75"/>';
    } else {
        icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>';
    }
}

// Form submission loading state
document.getElementById('sensitive-form').addEventListener('submit', function() {
    const button = document.getElementById('confirm-button');
    const text = document.getElementById('confirm-button-text');
    const spinner = document.getElementById('confirm-spinner');
    button.disabled = true;
    text.classList.add('hidden');
    spinner.classList.remove('hidden');
});
</script>
@endpush
@endsection
