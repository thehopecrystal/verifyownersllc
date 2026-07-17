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
<div class="space-y-6">
    @if(isset($referrer) && $referrer)
    <div class="p-3 bg-indigo-50/80 dark:bg-indigo-900/20 border border-indigo-200/50 dark:border-indigo-800/30 rounded-xl flex items-center gap-3">
        <img src="{{ $referrer->avatar_url }}" class="w-9 h-9 rounded-full flex-shrink-0" alt="">
        <div class="text-sm">
            <span class="font-semibold text-indigo-900 dark:text-indigo-300">{{ $referrer->name }}</span>
            <span class="text-indigo-700 dark:text-indigo-400"> invited you to join VerifyOwners!</span>
        </div>
    </div>
    @endif

    {{-- Step Indicator --}}
    <div class="step-indicator">
        <div class="step-indicator-item active" data-step="1">
            <div class="step-indicator-circle">1</div>
        </div>
        <div class="step-indicator-item" data-step="2">
            <div class="step-indicator-circle">2</div>
        </div>
        <div class="step-indicator-item" data-step="3">
            <div class="step-indicator-circle">3</div>
        </div>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-5" id="register-form">
        @csrf

        {{-- Step 1: Personal Information --}}
        <div class="form-step" id="step-1">
            <div class="space-y-4">
                <div>
                    <label class="form-label">Full Name</label>
                    <div class="relative">
                        <div class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                        </div>
                        <input type="text" name="name" value="{{ old('name') }}" required
                               class="form-input-icon @error('name') border-red-400 @enderror"
                               placeholder="John Adeyemi">
                    </div>
                    @error('name')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label">Email Address</label>
                    <div class="relative">
                        <div class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <input type="email" name="email" value="{{ old('email') }}" required
                               class="form-input-icon @error('email') border-red-400 @enderror"
                               placeholder="john@example.com">
                    </div>
                    @error('email')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label">Phone Number</label>
                    <div class="relative">
                        <div class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.503a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.503 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                            </svg>
                        </div>
                        <input type="tel" name="phone" value="{{ old('phone') }}" required
                               class="form-input-icon @error('phone') border-red-400 @enderror"
                               placeholder="+234 800 000 0000">
                    </div>
                    @error('phone')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="flex justify-end pt-4">
                <button type="button" onclick="nextStep(2)" class="btn-primary px-6">Continue</button>
            </div>
        </div>

        {{-- Step 2: Security --}}
        <div class="form-step hidden" id="step-2">
            <div class="space-y-4">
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
                    <label class="form-label">Password</label>
                    <div class="relative">
                        <input type="password" name="password" required id="register-password"
                               class="form-input w-full pr-10 @error('password') border-red-400 @enderror"
                               placeholder="Minimum 8 characters" oninput="checkPasswordStrength()">
                        <button type="button" onclick="toggleRegisterPassword()" class="password-toggle">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" id="register-eye-icon">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                        </button>
                    </div>
                    <div class="password-strength">
                        <div class="password-strength-bar" id="password-strength-bar"></div>
                    </div>
                    <p class="text-xs text-gray-400 mt-1" id="password-strength-text">Password strength: None</p>
                    @error('password')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label">Confirm Password</label>
                    <div class="relative">
                        <input type="password" name="password_confirmation" required id="confirm-password"
                               class="form-input w-full pr-10" placeholder="Repeat your password">
                        <button type="button" onclick="toggleConfirmPassword()" class="password-toggle">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" id="confirm-eye-icon">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
            <div class="flex justify-between pt-4">
                <button type="button" onclick="prevStep(1)" class="btn-secondary px-6">Back</button>
                <button type="button" onclick="nextStep(3)" class="btn-primary px-6">Continue</button>
            </div>
        </div>

        {{-- Step 3: Plan Selection & Terms --}}
        <div class="form-step hidden" id="step-3">
            {{-- Plan Selection --}}
            @if($plans->count() > 0)
            <div>
                <label class="form-label mb-2 flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    Choose a Plan
                </label>
                <input type="hidden" name="plan_id" id="plan_id_input" value="{{ old('plan_id', $selectedPlanId ?? '') }}">
                <div class="space-y-2">
                    @foreach($plans as $plan)
                    @php
                        $isFree    = (float) $plan->price === 0.0;
                        $available = $isFree || $paymentEnabled;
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
                @if(!$paymentEnabled && $plans->where('price', '>', 0)->count() > 0)
                <p class="text-xs text-amber-600 mt-2 flex items-center gap-1">
                    <svg class="w-3.5 h-3.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                    Paid plans require an active payment gateway. The admin can enable Paystack, Flutterwave, Stripe, or Bank Transfer in Settings.
                </p>
                @endif
                @error('plan_id')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>
            @endif

            <div class="pt-2">
                <label class="flex items-start gap-2 cursor-pointer">
                    <input type="checkbox" name="terms" id="terms" value="1" required
                           class="w-4 h-4 text-blue-600 rounded border-gray-300 mt-0.5 flex-shrink-0">
                    <span class="text-sm text-gray-600">
                        I agree to the <a href="{{ route('legal.terms') }}" target="_blank" class="text-blue-600 hover:underline">Terms of Service</a> and
                        <a href="{{ route('legal.privacy') }}" target="_blank" class="text-blue-600 hover:underline">Privacy Policy</a>
                    </span>
                </label>
            </div>

            {{-- Referral Code --}}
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

            <div class="flex justify-between pt-4">
                <button type="button" onclick="prevStep(2)" class="btn-secondary px-6">Back</button>
                <button type="submit" class="btn-primary px-6" id="register-button">
                    <span id="register-button-text">
                        @php
                            $selectedId  = old('plan_id', $selectedPlanId);
                            $hasPaidPlan = $paymentEnabled && $plans->where('price', '>', 0)->pluck('id')->contains($selectedId);
                        @endphp
                        @if($hasPaidPlan)
                        Create Account & Pay
                        @else
                        Create Account
                        @endif
                    </span>
                    <svg class="w-4 h-4 animate-spin hidden" id="register-spinner" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.047 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                </button>
            </div>
        </div>
    </form>

    <div class="mt-6 text-center">
        <p class="text-sm text-gray-500">
            Already have an account?
            <a href="{{ route('login') }}" class="text-blue-600 font-medium hover:underline">Sign in</a>
        </p>
    </div>
</div>

@push('scripts')
<script>
const paymentEnabled = {{ $paymentEnabled ? 'true' : 'false' }};

// Multi-step form navigation
function nextStep(step) {
    // Validate current step before proceeding
    if (step === 2) {
        const name = document.querySelector('input[name="name"]').value;
        const email = document.querySelector('input[name="email"]').value;
        const phone = document.querySelector('input[name="phone"]').value;
        if (!name || !email || !phone) {
            alert('Please fill in all required fields');
            return;
        }
    }
    if (step === 3) {
        const username = document.querySelector('input[name="username"]').value;
        const password = document.querySelector('input[name="password"]').value;
        const confirmPassword = document.querySelector('input[name="password_confirmation"]').value;
        if (!username || !password || !confirmPassword) {
            alert('Please fill in all required fields');
            return;
        }
        if (password !== confirmPassword) {
            alert('Passwords do not match');
            return;
        }
    }

    document.getElementById('step-' + (step - 1)).classList.add('hidden');
    document.getElementById('step-' + step).classList.remove('hidden');

    // Update step indicator
    document.querySelectorAll('.step-indicator-item').forEach((item, index) => {
        if (index < step) {
            item.classList.add('completed');
            item.classList.add('active');
        } else {
            item.classList.remove('active');
        }
    });
    document.querySelector('.step-indicator-item[data-step="' + step + '"]').classList.add('active');
}

function prevStep(step) {
    document.getElementById('step-' + (step + 1)).classList.add('hidden');
    document.getElementById('step-' + step).classList.remove('hidden');

    // Update step indicator
    document.querySelectorAll('.step-indicator-item').forEach((item, index) => {
        if (index >= step) {
            item.classList.remove('active');
        }
    });
    document.querySelector('.step-indicator-item[data-step="' + step + '"]').classList.add('active');
}

// Plan selection
function selectPlan(planId, card) {
    document.getElementById('plan_id_input').value = planId;

    document.querySelectorAll('.plan-card:not(.cursor-not-allowed)').forEach(c => {
        c.classList.remove('border-blue-500', 'bg-blue-50');
        c.classList.add('border-gray-200', 'bg-white');
        c.querySelector('.plan-radio').classList.remove('border-blue-500');
        c.querySelector('.plan-radio').classList.add('border-gray-300');
        c.querySelector('.plan-dot').classList.add('hidden');
    });

    card.classList.add('border-blue-500', 'bg-blue-50');
    card.classList.remove('border-gray-200', 'bg-white');
    card.querySelector('.plan-radio').classList.add('border-blue-500');
    card.querySelector('.plan-radio').classList.remove('border-gray-300');
    card.querySelector('.plan-dot').classList.remove('hidden');

    const btn = document.getElementById('register-button-text');
    const isPaid = paymentEnabled && card.dataset.paid === '1';
    btn.innerHTML = isPaid ? 'Create Account & Pay' : 'Create Account';
}

// Mark paid plans
@foreach($plans as $plan)
@if((float) $plan->price > 0)
document.querySelector('[data-plan-id="{{ $plan->id }}"]')?.setAttribute('data-paid', '1');
@endif
@endforeach

// Password strength checker
function checkPasswordStrength() {
    const password = document.getElementById('register-password').value;
    const strengthBar = document.getElementById('password-strength-bar');
    const strengthText = document.getElementById('password-strength-text');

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
function toggleRegisterPassword() {
    const input = document.getElementById('register-password');
    const icon = document.getElementById('register-eye-icon');
    const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
    input.setAttribute('type', type);
    updateEyeIcon(icon, type);
}

function toggleConfirmPassword() {
    const input = document.getElementById('confirm-password');
    const icon = document.getElementById('confirm-eye-icon');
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
document.getElementById('register-form').addEventListener('submit', function() {
    const button = document.getElementById('register-button');
    const text = document.getElementById('register-button-text');
    const spinner = document.getElementById('register-spinner');
    button.disabled = true;
    text.classList.add('hidden');
    spinner.classList.remove('hidden');
});
</script>
@endpush
@endsection
