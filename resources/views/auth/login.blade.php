@extends('layouts.auth')
@section('title', 'Sign In')
@section('auth-title', 'Welcome back')
@section('auth-subtitle', 'Sign in to your VerifyOwners account')

@section('content')
<div class="space-y-5"><form method="POST" action="{{ route('login') }}" class="space-y-5" id="login-form">
        @csrf
        <div>
            <label class="form-label">Email or Username</label>
            <div class="relative">
                <div class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V11a1 1 0 00-1-1h-1.7c-.313 0-.61-.084-.877-.238-.268-.15-.526-.374-.734-.642z"/>
                    </svg>
                </div>
                <input type="text" name="login" value="{{ old('login') }}" required autofocus
                       class="form-input-icon @error('login') border-red-400 @enderror"
                       placeholder="you@example.com or @username">
            </div>
            @error('login')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <div class="flex items-center justify-between mb-1.5">
                <label class="form-label mb-0">Password</label>
                <a href="{{ route('password.request') }}" class="text-xs text-blue-600 hover:underline">Forgot password?</a>
            </div>
            <div class="relative">
                <input type="password" name="password" required id="password-input"
                       class="form-input w-full pr-10 @error('password') border-red-400 @enderror"
                       placeholder="••••••••">
                <button type="button" onclick="togglePassword()" class="password-toggle" id="password-toggle">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" id="eye-icon">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                </button>
            </div>
            @error('password')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
        </div>
        <div class="flex items-center justify-between">
            <label class="flex items-center gap-2 cursor-pointer">
                <input type="checkbox" name="remember" id="remember" class="sr-only peer" {{ old('remember') ? 'checked' : '' }}>
                <div class="w-9 h-5 bg-gray-200 peer-checked:bg-blue-600 rounded-full relative transition-colors">
                    <div class="w-4 h-4 bg-white rounded-full absolute top-0.5 left-0.5 transition-transform peer-checked:translate-x-4"></div>
                </div>
                <span class="text-sm text-gray-600">Remember me</span>
            </label>
        </div>
        <button type="submit" class="btn-primary w-full justify-center py-3 text-base" id="login-button">
            <span id="button-text">Sign In</span>
            <svg class="w-4 h-4 animate-spin hidden" id="loading-spinner" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.047 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
        </button>
    </form>

    <div class="mt-6 text-center">
        <p class="text-sm text-gray-500">
            Don't have an account?
            <a href="{{ route('register') }}" class="text-blue-600 font-medium hover:underline">Create one</a>
        </p>
    </div>

    <div class="mt-6">
        <div class="relative">
            <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-gray-200"></div></div>
            <div class="relative flex justify-center text-xs text-gray-400 bg-white/80 dark:bg-slate-800/80 px-3">Secure login powered by VerifyOwners</div>
        </div>
    </div>
</div>

@push('scripts')
<script>
// Password visibility toggle
function togglePassword() {
    const input = document.getElementById('password-input');
    const icon = document.getElementById('eye-icon');
    const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
    input.setAttribute('type', type);

    if (type === 'text') {
        icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 0M9.878 16.992l5.694-5.694M9.88 16.992a3 3 0 01-4.242-4.242m7.532 7.532a3 3 0 01-4.242-4.242M21.75 12a9.75 9.75 0 01-1.063 4.658M15.75 12a3.75 3.75 0 00-3.75-3.75"/>';
    } else {
        icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>';
    }
}

// Form submission loading state
document.getElementById('login-form').addEventListener('submit', function() {
    const button = document.getElementById('login-button');
    const text = document.getElementById('button-text');
    const spinner = document.getElementById('loading-spinner');
    button.disabled = true;
    text.classList.add('hidden');
    spinner.classList.remove('hidden');
});
</script>
@endpush
@endsection
