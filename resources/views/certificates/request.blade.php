@extends('layouts.app')
@section('title', 'View Certificate')
@section('page-title', 'Certificate Access')

@section('content')
<div class="max-w-2xl mx-auto space-y-5">

    {{-- Certificate teaser card --}}
    <div class="card border-blue-200">
        <div class="card-header bg-gradient-to-r from-blue-50 to-indigo-50 rounded-t-xl">
            <div>
                <h3 class="font-bold text-gray-900 flex items-center gap-2">
                    <svg class="w-5 h-5 text-green-600" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                    Verified Certificate
                </h3>
                <p class="font-mono text-sm text-blue-700 mt-0.5">{{ $certificate->certificate_number }}</p>
            </div>
            <span class="badge badge-green">Active</span>
        </div>
        <div class="card-body">
            <dl class="grid grid-cols-2 gap-x-6 gap-y-3 text-sm">
                <div>
                    <dt class="text-gray-400 text-xs uppercase tracking-wide">Asset Type</dt>
                    <dd class="font-semibold text-gray-900 mt-0.5">{{ $certificate->asset->asset_type_label }}</dd>
                </div>
                <div>
                    <dt class="text-gray-400 text-xs uppercase tracking-wide">Asset ID</dt>
                    <dd class="font-mono font-semibold text-blue-700 mt-0.5">{{ $certificate->asset->asset_number }}</dd>
                </div>
                <div>
                    <dt class="text-gray-400 text-xs uppercase tracking-wide">Location</dt>
                    <dd class="font-medium text-gray-700 mt-0.5">{{ $certificate->asset->state ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-400 text-xs uppercase tracking-wide">Issued</dt>
                    <dd class="font-medium text-gray-700 mt-0.5">{{ $certificate->issued_at->format('d M Y') }}</dd>
                </div>
                {{-- Sensitive fields are blurred until access is purchased --}}
                <div class="col-span-2">
                    <dt class="text-gray-400 text-xs uppercase tracking-wide mb-1">Registered Owner</dt>
                    @if($hasAccess)
                    <dd class="font-bold text-gray-900">{{ $certificate->asset->owner->name }}</dd>
                    @else
                    <dd class="flex items-center gap-2">
                        <span class="px-3 py-0.5 bg-gray-200 rounded text-gray-200 text-sm select-none filter blur-[3px]">████████████</span>
                        <span class="text-xs text-gray-400 italic">— purchase access to reveal</span>
                    </dd>
                    @endif
                </div>
            </dl>
        </div>
    </div>

    @if($hasAccess)
    {{-- Already has access — show view + download --}}
    <div class="card border-green-200 bg-green-50">
        <div class="card-body text-center py-6">
            <svg class="w-10 h-10 text-green-600 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
            </svg>
            <p class="font-bold text-green-900">You have access to this certificate</p>
            @if($access && $access->expires_at)
            <p class="text-sm text-green-700 mt-1">
                Access valid until <strong>{{ $access->expires_at->format('d M Y') }}</strong>
                ({{ $access->expires_at->diffForHumans() }})
            </p>
            @endif
            <div class="flex justify-center gap-3 mt-4">
                <a href="{{ route('certificates.access.view', $certificate) }}" class="btn-success">
                    View Full Certificate
                </a>
                @if($access === null || ($access->expires_at === null || $access->expires_at > now()))
                <a href="{{ route('certificates.access.download', $certificate) }}"
                   class="btn-secondary inline-flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    Download PDF
                </a>
                @endif
            </div>
        </div>
    </div>

    @elseif($isOwner)
    {{-- Owner can access for free --}}
    <div class="card border-blue-200 bg-blue-50">
        <div class="card-body text-center py-6">
            <p class="font-semibold text-blue-900 mb-4">This is your asset — access is free.</p>
            <form method="POST" action="{{ route('certificates.access.purchase', $certificate) }}">
                @csrf
                <button type="submit" class="btn-primary">View My Certificate</button>
            </form>
        </div>
    </div>

    @else
    {{-- Purchase access --}}
    <div class="card">
        <div class="card-header">
            <h3 class="font-semibold text-gray-900">Purchase Certificate Access</h3>
        </div>
        <div class="card-body space-y-4">
            <div class="flex items-center justify-between p-4 bg-gray-50 rounded-xl border border-gray-200">
                <div>
                    <div class="font-semibold text-gray-900">Certificate Access Fee</div>
                    <div class="text-xs text-gray-500 mt-0.5">One-time payment • Valid 90 days</div>
                </div>
                <div class="text-2xl font-extrabold text-blue-700">₦{{ number_format($fee, 0) }}</div>
            </div>

            <div class="flex items-center justify-between text-sm">
                <span class="text-gray-500">Your wallet balance</span>
                <span class="font-semibold {{ auth()->user()->wallet_balance >= $fee ? 'text-green-700' : 'text-red-600' }}">
                    ₦{{ number_format(auth()->user()->wallet_balance, 2) }}
                </span>
            </div>

            @if(auth()->user()->wallet_balance >= $fee)
            <form method="POST" action="{{ route('certificates.access.purchase', $certificate) }}">
                @csrf
                <button type="submit" class="btn-primary w-full justify-center py-3"
                        onclick="return confirm('Deduct ₦{{ number_format($fee, 0) }} from your wallet to access this certificate?')">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                    Pay ₦{{ number_format($fee, 0) }} & View Certificate
                </button>
            </form>
            @else
            <div class="bg-red-50 border border-red-200 rounded-lg p-3 text-sm text-red-700">
                Insufficient wallet balance. You need ₦{{ number_format($fee - auth()->user()->wallet_balance, 0) }} more.
            </div>
            <a href="{{ route('wallet.index') }}" class="btn-secondary w-full justify-center">Top Up Wallet</a>
            @endif
        </div>
    </div>

    <div class="text-center">
        <a href="{{ route('certificates.access.search') }}" class="text-sm text-gray-400 hover:text-gray-600">← Back to search</a>
    </div>
    @endif
</div>
@endsection
