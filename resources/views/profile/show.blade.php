@extends('layouts.app')
@section('title', 'Profile')
@section('page-title', 'My Profile')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    {{-- Profile info --}}
    <div class="card">
        <div class="card-header"><h3 class="font-semibold text-gray-900">Profile Information</h3></div>
        <div class="card-body">
            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf @method('PUT')
                <div class="flex items-center gap-4 mb-4">
                    <img src="{{ $user->avatar_url }}" class="w-16 h-16 rounded-full object-cover" alt="">
                    <div>
                        <label class="form-label text-xs">Change Avatar</label>
                        <input type="file" name="avatar" accept="image/*" class="form-input text-xs w-48">
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Full Name</label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="form-input">
                    </div>
                    <div>
                        <label class="form-label">Username</label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 select-none text-sm">@</span>
                            <input type="text" name="username" value="{{ old('username', $user->username) }}"
                                   class="form-input pl-7 @error('username') border-red-400 @enderror"
                                   placeholder="yourname" minlength="3" maxlength="30"
                                   oninput="this.value=this.value.toLowerCase().replace(/[^a-z0-9_]/g,'')">
                        </div>
                        @error('username')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="form-label">Email Address</label>
                        <input type="email" value="{{ $user->email }}" disabled class="form-input bg-gray-50 text-gray-500">
                    </div>
                    <div>
                        <label class="form-label">Phone Number</label>
                        <input type="tel" name="phone" value="{{ old('phone', $user->phone) }}" class="form-input">
                    </div>
                    <div>
                        <label class="form-label">State</label>
                        <select name="state" class="form-select">
                            <option value="">Select state</option>
                            @foreach(['Abia','Adamawa','Akwa Ibom','Anambra','Bauchi','Bayelsa','Benue','Borno','Cross River','Delta','Ebonyi','Edo','Ekiti','Enugu','FCT','Gombe','Imo','Jigawa','Kaduna','Kano','Katsina','Kebbi','Kogi','Kwara','Lagos','Nasarawa','Niger','Ogun','Ondo','Osun','Oyo','Plateau','Rivers','Sokoto','Taraba','Yobe','Zamfara'] as $state)
                            <option value="{{ $state }}" {{ old('state', $user->state) === $state ? 'selected' : '' }}>{{ $state }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="form-label">Address</label>
                        <textarea name="address" rows="2" class="form-input">{{ old('address', $user->address) }}</textarea>
                    </div>
                </div>
                <button type="submit" class="btn-primary">Update Profile</button>
            </form>
        </div>
    </div>

    {{-- KYC status --}}
    <div class="card">
        <div class="card-header">
            <h3 class="font-semibold text-gray-900">KYC Verification Status</h3>
            <span class="badge badge-{{ $user->kyc_status === 'verified' ? 'green' : ($user->kyc_status === 'pending' ? 'yellow' : 'gray') }}">
                {{ ucfirst($user->kyc_status) }}
            </span>
        </div>
        <div class="card-body">
            @if($user->kyc_status === 'verified')
            <div class="flex items-center gap-3 text-green-700">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <div>
                    <div class="font-medium">Identity Verified</div>
                    <div class="text-sm text-green-600">Verified on {{ $user->kyc_verified_at?->format('d M Y') }}</div>
                </div>
            </div>
            @else
            <p class="text-sm text-gray-600 mb-4">
                Complete your KYC verification to unlock full platform features including asset verification and ownership transfers.
            </p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div class="p-3 bg-gray-50 rounded-lg">
                    <div class="text-xs font-semibold text-gray-500 mb-1">Required Documents</div>
                    <ul class="text-xs text-gray-700 space-y-1">
                        <li>• Government-issued ID (NIN/BVN/Passport)</li>
                        <li>• Proof of Address (Utility bill)</li>
                        <li>• Recent passport photograph</li>
                    </ul>
                </div>
                <div class="p-3 bg-blue-50 rounded-lg">
                    <div class="text-xs font-semibold text-blue-700 mb-1">Benefits of KYC</div>
                    <ul class="text-xs text-blue-700 space-y-1">
                        <li>• Verified badge on your profile</li>
                        <li>• Higher trust for asset transactions</li>
                        <li>• Faster verification approvals</li>
                    </ul>
                </div>
            </div>
            <button class="btn-primary mt-4" disabled>Submit KYC Documents (Coming Soon)</button>
            @endif
        </div>
    </div>

    {{-- Security --}}
    <div class="card">
        <div class="card-header"><h3 class="font-semibold text-gray-900">Change Password</h3></div>
        <div class="card-body">
            <form method="POST" action="{{ route('profile.password') }}" class="space-y-4">
                @csrf @method('PUT')
                <div>
                    <label class="form-label">Current Password</label>
                    <input type="password" name="current_password" required class="form-input @error('current_password') border-red-400 @enderror">
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">New Password</label>
                        <input type="password" name="password" required class="form-input @error('password') border-red-400 @enderror" placeholder="Min. 8 characters">
                    </div>
                    <div>
                        <label class="form-label">Confirm New Password</label>
                        <input type="password" name="password_confirmation" required class="form-input">
                    </div>
                </div>
                <button type="submit" class="btn-primary">Update Password</button>
            </form>
        </div>
    </div>

    {{-- Two-Factor Authentication --}}
    <div class="card">
        <div class="card-header flex items-center justify-between">
            <h3 class="font-semibold text-gray-900">Two-Factor Authentication</h3>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium
                {{ auth()->user()->two_factor_enabled
                    ? 'bg-green-100 text-green-700'
                    : 'bg-gray-100 text-gray-600' }}">
                @if(auth()->user()->two_factor_enabled)
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    Enabled
                @else
                    Disabled
                @endif
            </span>
        </div>
        <div class="card-body">
            @if(auth()->user()->two_factor_enabled)
                <p class="text-sm text-gray-600 mb-4">
                    Your account is protected with an authenticator app.
                    @if(($remaining = auth()->user()->recoveryCodesRemaining()) > 0)
                        You have <strong>{{ $remaining }}</strong> unused recovery code{{ $remaining === 1 ? '' : 's' }}.
                    @else
                        <span class="text-amber-600 font-medium">You have no recovery codes left — regenerate them now so you can't lose access.</span>
                    @endif
                </p>
                <div class="space-y-4">
                    <form method="POST" action="{{ route('two-factor.codes.regenerate') }}" class="p-4 bg-gray-50 dark:bg-slate-700/40 rounded-lg space-y-3">
                        @csrf
                        <p class="text-xs text-gray-500">Generate a fresh set of recovery codes. All previously issued codes stop working.</p>
                        <div class="flex flex-col sm:flex-row gap-2">
                            <input type="password" name="password" required placeholder="Confirm your password"
                                   class="form-input flex-1 @error('password') border-red-400 @enderror">
                            <button type="submit" class="btn-secondary whitespace-nowrap">Regenerate Codes</button>
                        </div>
                        @error('password')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    </form>
                    <form method="POST" action="{{ route('two-factor.disable') }}" class="p-4 bg-red-50/60 dark:bg-red-900/10 border border-red-100 dark:border-red-900/30 rounded-lg space-y-3">
                        @csrf
                        <p class="text-xs text-gray-600 dark:text-gray-400">Disable 2FA — your account will no longer require authenticator codes.</p>
                        <div class="flex flex-col sm:flex-row gap-2">
                            <input type="password" name="password" required placeholder="Confirm your password"
                                   class="form-input flex-1 @error('password') border-red-400 @enderror">
                            <button type="submit" class="px-4 py-2 text-sm font-medium text-red-600 border border-red-200 rounded-lg hover:bg-red-50 whitespace-nowrap">Disable 2FA</button>
                        </div>
                        @error('password')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    </form>
                </div>
            @else
                <p class="text-sm text-gray-600 mb-4">Add an extra layer of security. Sign-in will require a 6-digit code from an authenticator app (Google Authenticator, Authy, etc.).</p>
                <a href="{{ route('two-factor.setup') }}" class="btn-primary">Enable Two-Factor Authentication</a>
            @endif
        </div>
    </div>
</div>
@endsection
