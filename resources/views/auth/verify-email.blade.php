@extends('layouts.auth')
@section('title', 'Verify Email')
@section('auth-title', 'Check your email')
@section('auth-subtitle', 'We sent a verification link to your email')

@section('content')
<div class="text-center">
    <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-4">
        <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
        </svg>
    </div>
    <p class="text-gray-600 text-sm mb-6">
        Thanks for registering! Before getting started, please verify your email address by clicking on the link we just emailed to you.
    </p>
    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button type="submit" class="btn-primary w-full justify-center">
            Resend Verification Email
        </button>
    </form>
    <form method="POST" action="{{ route('logout') }}" class="mt-4">
        @csrf
        <button type="submit" class="text-sm text-gray-500 hover:text-gray-700">Log out</button>
    </form>
</div>
@endsection
