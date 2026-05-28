@extends('layouts.auth')
@section('title', 'Reset Password')
@section('auth-title', 'Choose a new password')
@section('auth-subtitle', 'Enter your new password below')

@section('content')
<form method="POST" action="{{ route('password.update') }}" class="space-y-5">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div>
        <label class="form-label">Email Address</label>
        <input type="email" name="email" value="{{ old('email', $email) }}" required
               class="form-input @error('email') border-red-400 @enderror">
    </div>
    <div>
        <label class="form-label">New Password</label>
        <input type="password" name="password" required
               class="form-input @error('password') border-red-400 @enderror"
               placeholder="Minimum 8 characters">
    </div>
    <div>
        <label class="form-label">Confirm Password</label>
        <input type="password" name="password_confirmation" required class="form-input">
    </div>
    <button type="submit" class="btn-primary w-full justify-center py-3">Reset Password</button>
</form>
@endsection
