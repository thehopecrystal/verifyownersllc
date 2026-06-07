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
</div>
@endsection
