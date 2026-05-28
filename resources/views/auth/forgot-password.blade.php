@extends('layouts.auth')
@section('title', 'Forgot Password')
@section('auth-title', 'Reset your password')
@section('auth-subtitle', 'Enter your email to receive a reset link')

@section('content')
<form method="POST" action="{{ route('password.email') }}" class="space-y-5">
    @csrf
    <div>
        <label class="form-label">Email Address</label>
        <input type="email" name="email" value="{{ old('email') }}" required autofocus
               class="form-input @error('email') border-red-400 @enderror"
               placeholder="you@example.com">
    </div>
    <button type="submit" class="btn-primary w-full justify-center py-3">
        Send Reset Link
    </button>
</form>
<div class="mt-6 text-center">
    <a href="{{ route('login') }}" class="text-sm text-blue-600 hover:underline">Back to sign in</a>
</div>
@endsection
