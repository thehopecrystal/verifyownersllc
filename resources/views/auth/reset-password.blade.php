@extends('layouts.auth')
@section('title', 'Reset Password')
@section('auth-title', 'Choose a new password')
@section('auth-subtitle', 'Enter your new password below')

@section('content')
<form method="POST" action="{{ route('password.update') }}" class="space-y-5" id="reset-form">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">

    <div>
        <label class="form-label">Email Address</label>
        <div class="relative">
            <div class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
            </div>
            <input type="email" name="email" value="{{ old('email', $email) }}" required readonly
                   class="form-input-icon @error('email') border-red-400 @enderror bg-gray-50 cursor-not-allowed">
        </div>
    </div>

    <div>
        <label class="form-label">New Password</label>
        <div class="relative">
            <input type="password" name="password" required id="reset-password"
                   class="form-input w-full pr-10 @error('password') border-red-400 @enderror"
                   placeholder="Minimum 8 characters" oninput="checkResetPasswordStrength()">
            <button type="button" onclick="toggleResetPassword()" class="password-toggle">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" id="reset-eye-icon">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                </svg>
            </button>
        </div>
        <div class="password-strength">
            <div class="password-strength-bar" id="reset-strength-bar"></div>
        </div>
        <p class="text-xs text-gray-400 mt-1" id="reset-strength-text">Password strength: None</p>
        @error('password')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="form-label">Confirm Password</label>
        <div class="relative">
            <input type="password" name="password_confirmation" required id="reset-confirm-password"
                   class="form-input w-full pr-10" placeholder="Repeat your password">
            <button type="button" onclick="toggleResetConfirmPassword()" class="password-toggle">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" id="reset-confirm-eye-icon">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                </svg>
            </button>
        </div>
    </div>

    <button type="submit" class="btn-primary w-full justify-center py-3" id="reset-button">
        <span id="reset-button-text">Reset Password</span>
        <svg class="w-4 h-4 animate-spin hidden" id="reset-spinner" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.047 1.135 5.824 3 7.938l3-2.647z"></path>
        </svg>
    </button>
</form>

@push('scripts')
<script>
// Password strength checker
function checkResetPasswordStrength() {
    const password = document.getElementById('reset-password').value;
    const strengthBar = document.getElementById('reset-strength-bar');
    const strengthText = document.getElementById('reset-strength-text');

    let strength = 0;
    if (password.length >= 8) strength++;
    if (password.match(/[a-z]/)) strength++;
    if (password.match(/[A-Z]/)) strength++;
    if (password.match(/[0-9]/)) strength++;
    if (password.match(/[^a-zA-Z0-9]/)) strength++;

    strengthBar.className = 'password-strength-bar';
    if (strength <= 2) {
        strengthBar.classList.add('strength-weak');
        strengthText.textContent = 'Password strength: Weak';
    } else if (strength === 3) {
        strengthBar.classList.add('strength-fair');
        strengthText.textContent = 'Password strength: Fair';
    } else if (strength === 4) {
        strengthBar.classList.add('strength-good');
        strengthText.textContent = 'Password strength: Good';
    } else {
        strengthBar.classList.add('strength-strong');
        strengthText.textContent = 'Password strength: Strong';
    }
}

// Password visibility toggles
function toggleResetPassword() {
    const input = document.getElementById('reset-password');
    const icon = document.getElementById('reset-eye-icon');
    const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
    input.setAttribute('type', type);
    updateEyeIcon(icon, type);
}

function toggleResetConfirmPassword() {
    const input = document.getElementById('reset-confirm-password');
    const icon = document.getElementById('reset-confirm-eye-icon');
    const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
    input.setAttribute('type', type);
    updateEyeIcon(icon, type);
}

function updateEyeIcon(icon, type) {
    if (type === 'text') {
        icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 0M9.878 16.992l5.694-5.694M9.88 16.992a3 3 0 01-4.242-4.242m7.532 7.532a3 3 0 01-4.242-4.242M21.75 12a9.75 9.75 0 01-1.063 4.658M15.75 12a3.75 3.75 0 00-3.75-3.75"/>';
    } else {
        icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>';
    }
}

// Form submission loading state
document.getElementById('reset-form').addEventListener('submit', function() {
    const button = document.getElementById('reset-button');
    const text = document.getElementById('reset-button-text');
    const spinner = document.getElementById('reset-spinner');
    button.disabled = true;
    text.classList.add('hidden');
    spinner.classList.remove('hidden');
});
</script>
@endpush
@endsection
