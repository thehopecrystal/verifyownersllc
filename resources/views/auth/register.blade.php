@extends('layouts.auth')
@section('title', 'Create Account')
@section('auth-title', 'Create your account')
@section('auth-subtitle', "Join Africa's trusted asset verification network")

@if($captcha->isEnabled())
@push('head')
@if($captcha->driver() === 'hcaptcha')
<script src="https://js.hcaptcha.com/1/api.js" async defer></script>
@elseif($captcha->driver() === 'recaptcha')
<script src="https://www.google.com/recaptcha/api.js" async defer></script>
@endif
@endpush
@endif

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

    {{-- Plan Selection --}}
    @if($plans->count() > 0)
    <div class="pt-2">
        <label class="form-label mb-2 flex items-center gap-1.5">
            <svg class="w-4 h-4 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
            Choose a Plan
        </label>
        <input type="hidden" name="plan_id" id="plan_id_input" value="{{ old('plan_id', $selectedPlanId ?? '') }}">
        <div class="space-y-2">
            @foreach($plans as $plan)
            @php
                $isFree    = (float) $plan->price === 0.0;
                $available = $isFree || $paystackEnabled;
                $isSelected = $available && old('plan_id', $selectedPlanId ?? ($loop->first ? $plan->id : null)) == $plan->id;
            @endphp
            <div class="plan-card rounded-xl border-2 p-3 transition-all
                        {{ !$available ? 'opacity-50 cursor-not-allowed border-gray-200 bg-gray-50' : ($isSelected ? 'cursor-pointer border-blue-500 bg-blue-50' : 'cursor-pointer border-gray-200 bg-white hover:border-blue-300') }}"
                 data-plan-id="{{ $plan->id }}"
                 {{ $available ? "onclick=\"selectPlan({$plan->id}, this)\"" : '' }}>
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="plan-radio w-4 h-4 rounded-full border-2 flex-shrink-0 flex items-center justify-center
                                    {{ $isSelected ? 'border-blue-500' : 'border-gray-300' }}">
                            <div class="plan-dot w-2 h-2 rounded-full bg-blue-500 {{ $isSelected ? '' : 'hidden' }}"></div>
                        </div>
                        <div class="min-w-0">
                            <div class="font-semibold text-sm text-gray-900 flex items-center gap-1.5">
                                {{ $plan->name }}
                                @if($isFree)
                                <span class="text-xs bg-green-100 text-green-700 font-medium px-1.5 py-0.5 rounded-full">Free</span>
                                @elseif(!$available)
                                <span class="text-xs bg-gray-100 text-gray-500 font-medium px-1.5 py-0.5 rounded-full">Unavailable</span>
                                @elseif($plan->priority_verification)
                                <span class="text-xs bg-amber-100 text-amber-700 font-medium px-1.5 py-0.5 rounded-full">Popular</span>
                                @endif
                            </div>
                            @if(!$available)
                            <p class="text-xs text-gray-400 mt-0.5">Online payment not currently enabled</p>
                            @elseif($plan->description)
                            <p class="text-xs text-gray-500 mt-0.5 truncate">{{ $plan->description }}</p>
                            @endif
                        </div>
                    </div>
                    <div class="text-right flex-shrink-0 ml-3">
                        @if($isFree)
                        <div class="font-bold text-green-600 text-sm">Free</div>
                        @else
                        <div class="font-bold {{ $available ? 'text-blue-700' : 'text-gray-400' }} text-sm">₦{{ number_format($plan->price) }}</div>
                        <div class="text-xs text-gray-400">{{ $plan->duration_days }}-day plan</div>
                        @endif
                    </div>
                </div>
                @if($plan->features && count($plan->features) > 0)
                <div class="mt-2 pt-2 border-t border-gray-100 flex flex-wrap gap-x-3 gap-y-1">
                    @foreach(array_slice($plan->features, 0, 4) as $feature)
                    <span class="text-xs text-gray-600 flex items-center gap-1">
                        <svg class="w-3 h-3 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                        {{ $feature }}
                    </span>
                    @endforeach
                    @if(count($plan->features) > 4)
                    <span class="text-xs text-gray-400">+{{ count($plan->features) - 4 }} more</span>
                    @endif
                </div>
                @endif
            </div>
            @endforeach
        </div>
        @if(!$paystackEnabled && $plans->where('price', '>', 0)->count() > 0)
        <p class="text-xs text-amber-600 mt-2 flex items-center gap-1">
            <svg class="w-3.5 h-3.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
            Paid plans require an active payment gateway. The admin can enable Paystack in Settings.
        </p>
        @endif
        @error('plan_id')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
    </div>
    @endif

    <div class="flex items-start gap-2 pt-1">
        <input type="checkbox" name="terms" id="terms" value="1" required
               class="w-4 h-4 text-blue-600 rounded border-gray-300 mt-0.5 flex-shrink-0">
        <label for="terms" class="text-sm text-gray-600">
            I agree to the <a href="{{ route('legal.terms') }}" target="_blank" class="text-blue-600 hover:underline">Terms of Service</a> and
            <a href="{{ route('legal.privacy') }}" target="_blank" class="text-blue-600 hover:underline">Privacy Policy</a>
        </label>
    </div>

    {{-- Captcha --}}
    @if($captcha->isEnabled() && $captcha->siteKey())
    <div>
        @if($captcha->driver() === 'hcaptcha')
        <div class="h-captcha" data-sitekey="{{ $captcha->siteKey() }}"></div>
        @elseif($captcha->driver() === 'recaptcha')
        <div class="g-recaptcha" data-sitekey="{{ $captcha->siteKey() }}"></div>
        @endif
        @error('captcha')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
    </div>
    @endif

    <button type="submit" class="btn-primary w-full justify-center py-3 text-base">
        @php
            $selectedId  = old('plan_id', $selectedPlanId);
            $hasPaidPlan = $paystackEnabled && $plans->where('price', '>', 0)->pluck('id')->contains($selectedId);
        @endphp
        @if($hasPaidPlan)
        Create Account &amp; Pay
        @else
        Create Account
        @endif
    </button>
</form>

<div class="mt-6 text-center">
    <p class="text-sm text-gray-500">
        Already have an account?
        <a href="{{ route('login') }}" class="text-blue-600 font-medium hover:underline">Sign in</a>
    </p>
</div>

@push('scripts')
<script>
const paystackEnabled = {{ $paystackEnabled ? 'true' : 'false' }};

function selectPlan(planId, card) {
    // Update hidden input
    document.getElementById('plan_id_input').value = planId;

    // Reset selectable cards only
    document.querySelectorAll('.plan-card:not(.cursor-not-allowed)').forEach(c => {
        c.classList.remove('border-blue-500', 'bg-blue-50');
        c.classList.add('border-gray-200', 'bg-white');
        c.querySelector('.plan-radio').classList.remove('border-blue-500');
        c.querySelector('.plan-radio').classList.add('border-gray-300');
        c.querySelector('.plan-dot').classList.add('hidden');
    });

    // Highlight selected
    card.classList.add('border-blue-500', 'bg-blue-50');
    card.classList.remove('border-gray-200', 'bg-white');
    card.querySelector('.plan-radio').classList.add('border-blue-500');
    card.querySelector('.plan-radio').classList.remove('border-gray-300');
    card.querySelector('.plan-dot').classList.remove('hidden');

    // Update button text
    const btn = document.querySelector('button[type="submit"]');
    const isPaid = paystackEnabled && card.dataset.paid === '1';
    btn.textContent = isPaid ? 'Create Account & Pay' : 'Create Account';
}

// Mark paid plans
@foreach($plans as $plan)
@if((float) $plan->price > 0)
document.querySelector('[data-plan-id="{{ $plan->id }}"]')?.setAttribute('data-paid', '1');
@endif
@endforeach
</script>
@endpush
@endsection
