@extends('layouts.auth')
@section('title', 'Create Account')
@section('auth-title', 'Create your account')
@section('auth-subtitle', "Join Africa's trusted asset verification network")

@section('content')

@if(isset($referrer) && $referrer)
<div class="mb-5 p-3 bg-indigo-50 border border-indigo-200 rounded-xl flex items-center gap-3">
    <img src="{{ $referrer->avatar_url }}" class="w-9 h-9 rounded-full flex-shrink-0" alt="">
    <div class="text-sm">
        <span class="font-semibold text-indigo-900">{{ $referrer->name }}</span>
        <span class="text-indigo-700"> invited you to join VerifyOwners!</span>
    </div>
</div>
@endif

<form method="POST" action="{{ route('register') }}" class="space-y-4">
    @csrf
    <div class="grid grid-cols-1 gap-4">
        <div>
            <label class="form-label">Full Name</label>
            <input type="text" name="name" value="{{ old('name') }}" required autofocus
                   class="form-input @error('name') border-red-400 @enderror"
                   placeholder="John Adeyemi">
            @error('name')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="form-label">Username</label>
            <div class="relative">
                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 select-none text-sm">@</span>
                <input type="text" name="username" value="{{ old('username') }}" required
                       class="form-input pl-7 @error('username') border-red-400 @enderror"
                       placeholder="johnsmith23" minlength="3" maxlength="30"
                       oninput="this.value=this.value.toLowerCase().replace(/[^a-z0-9_]/g,'')">
            </div>
            <p class="text-xs text-gray-400 mt-1">Lowercase letters, numbers and underscores only.</p>
            @error('username')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="form-label">Email Address</label>
            <input type="email" name="email" value="{{ old('email') }}" required
                   class="form-input @error('email') border-red-400 @enderror"
                   placeholder="john@example.com">
            @error('email')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="form-label">Phone Number</label>
            <input type="tel" name="phone" value="{{ old('phone') }}" required
                   class="form-input @error('phone') border-red-400 @enderror"
                   placeholder="+234 800 000 0000">
            @error('phone')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="form-label">Password</label>
            <input type="password" name="password" required
                   class="form-input @error('password') border-red-400 @enderror"
                   placeholder="Minimum 8 characters">
            @error('password')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="form-label">Confirm Password</label>
            <input type="password" name="password_confirmation" required
                   class="form-input" placeholder="Repeat your password">
        </div>
        <div>
            <label class="form-label">
                Referral Code
                <span class="text-gray-400 font-normal text-xs">(optional)</span>
            </label>
            <input type="text" name="referral_code"
                   value="{{ old('referral_code', $referralCode ?? '') }}"
                   class="form-input font-mono tracking-wider uppercase @error('referral_code') border-red-400 @enderror"
                   placeholder="e.g. VOABC123"
                   maxlength="8">
            @error('referral_code')<p class="text-xs text-red-600 mt-1">Invalid referral code.</p>@enderror
        </div>
    </div>

    <div class="flex items-start gap-2 pt-1">
        <input type="checkbox" name="terms" id="terms" value="1" required
               class="w-4 h-4 text-blue-600 rounded border-gray-300 mt-0.5 flex-shrink-0">
        <label for="terms" class="text-sm text-gray-600">
            I agree to the <a href="{{ route('legal.terms') }}" target="_blank" class="text-blue-600 hover:underline">Terms of Service</a> and
            <a href="{{ route('legal.privacy') }}" target="_blank" class="text-blue-600 hover:underline">Privacy Policy</a>
        </label>
    </div>

    <button type="submit" class="btn-primary w-full justify-center py-3 text-base">
        Create Account
    </button>
</form>

<div class="mt-6 text-center">
    <p class="text-sm text-gray-500">
        Already have an account?
        <a href="{{ route('login') }}" class="text-blue-600 font-medium hover:underline">Sign in</a>
    </p>
</div>
@endsection
