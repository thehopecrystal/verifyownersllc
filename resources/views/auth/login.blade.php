@extends('layouts.auth')
@section('title', 'Sign In')
@section('auth-title', 'Welcome back')
@section('auth-subtitle', 'Sign in to your VerifyOwners account')

@section('content')
<form method="POST" action="{{ route('login') }}" class="space-y-5">
    @csrf
    <div>
        <label class="form-label">Email or Username</label>
        <input type="text" name="login" value="{{ old('login') }}" required autofocus
               class="form-input @error('login') border-red-400 @enderror"
               placeholder="you@example.com or @username">
        @error('login')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
    </div>
    <div>
        <div class="flex items-center justify-between mb-1.5">
            <label class="form-label mb-0">Password</label>
            <a href="{{ route('password.request') }}" class="text-xs text-blue-600 hover:underline">Forgot password?</a>
        </div>
        <input type="password" name="password" required
               class="form-input @error('password') border-red-400 @enderror"
               placeholder="••••••••">
    </div>
    <div class="flex items-center gap-2">
        <input type="checkbox" name="remember" id="remember" class="w-4 h-4 text-blue-600 rounded border-gray-300">
        <label for="remember" class="text-sm text-gray-600">Remember me</label>
    </div>
    <button type="submit" class="btn-primary w-full justify-center py-3 text-base">
        Sign In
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
        <div class="relative flex justify-center text-xs text-gray-400 bg-white px-3">Secure login powered by VerifyOwners</div>
    </div>
</div>
@endsection
