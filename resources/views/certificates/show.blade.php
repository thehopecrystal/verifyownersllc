@extends('layouts.app')
@section('title', 'Certificate — '.$certificate->certificate_number)
@section('page-title', 'Your Certificate')

@section('content')
<div class="max-w-2xl mx-auto space-y-5">

    {{-- Status banner --}}
    @if($certificate->is_revoked)
    <div class="bg-red-50 border border-red-200 rounded-xl p-4 flex items-center gap-3">
        <svg class="w-6 h-6 text-red-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
        <div>
            <p class="text-sm font-semibold text-red-800">Certificate Revoked</p>
            <p class="text-xs text-red-700 mt-0.5">{{ $certificate->revoked_reason }}</p>
        </div>
    </div>
    @elseif($certificate->expires_at && $certificate->expires_at->isPast())
    <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 flex items-center gap-3">
        <svg class="w-6 h-6 text-amber-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <p class="text-sm font-semibold text-amber-800">This certificate expired on {{ $certificate->expires_at->format('d M Y') }}</p>
    </div>
    @else
    <div class="bg-green-50 border border-green-200 rounded-xl p-4 flex items-center gap-3">
        <svg class="w-6 h-6 text-green-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
        <p class="text-sm font-semibold text-green-800">Valid & Active Certificate</p>
    </div>
    @endif

    {{-- Certificate card --}}
    <div class="card overflow-hidden">
        {{-- Header --}}
        <div class="bg-gradient-to-r from-blue-600 to-indigo-700 px-6 py-8 text-center text-white">
            <div class="w-16 h-16 bg-white/20 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-9 h-9" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                </svg>
            </div>
            <h2 class="text-2xl font-bold">Ownership Certificate</h2>
            <p class="text-blue-200 text-sm mt-1">VerifyOwners Verified Asset</p>
            <p class="font-mono text-lg font-bold mt-3 bg-white/10 inline-block px-4 py-1.5 rounded-full">
                {{ $certificate->certificate_number }}
            </p>
        </div>

        {{-- Details --}}
        <div class="card-body space-y-4">
            <dl class="grid grid-cols-2 gap-x-8 gap-y-4 text-sm">
                <div>
                    <dt class="text-gray-500 text-xs uppercase tracking-wide mb-1">Asset</dt>
                    <dd class="font-semibold text-gray-900">{{ $certificate->asset->title }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500 text-xs uppercase tracking-wide mb-1">Asset Number</dt>
                    <dd class="font-mono font-medium text-gray-900">{{ $certificate->asset->asset_number }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500 text-xs uppercase tracking-wide mb-1">Asset Type</dt>
                    <dd class="text-gray-900">{{ $certificate->asset->asset_type_label }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500 text-xs uppercase tracking-wide mb-1">Registered Owner</dt>
                    <dd class="font-semibold text-gray-900">{{ $certificate->asset->owner->name }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500 text-xs uppercase tracking-wide mb-1">Issued</dt>
                    <dd class="text-gray-900">{{ $certificate->issued_at->format('d M Y') }}</dd>
                </div>
                @if($certificate->expires_at)
                <div>
                    <dt class="text-gray-500 text-xs uppercase tracking-wide mb-1">Expires</dt>
                    <dd class="{{ $certificate->expires_at->isPast() ? 'text-red-600 font-semibold' : 'text-gray-900' }}">
                        {{ $certificate->expires_at->format('d M Y') }}
                    </dd>
                </div>
                @endif
                <div class="col-span-2">
                    <dt class="text-gray-500 text-xs uppercase tracking-wide mb-1">Verification Hash</dt>
                    <dd class="font-mono text-xs text-gray-600 break-all bg-gray-50 px-3 py-2 rounded-lg">{{ $certificate->hash }}</dd>
                </div>
            </dl>

            <div class="pt-4 border-t border-gray-100 flex flex-wrap gap-3">
                <a href="{{ route('certificates.verify', $certificate->certificate_number) }}"
                   target="_blank" class="btn-primary btn-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    Public Verify Page
                </a>
                <a href="{{ route('assets.show', $certificate->asset) }}" class="btn-secondary btn-sm">View Asset</a>
                <button onclick="navigator.clipboard.writeText('{{ $certificate->certificate_number }}').then(()=>this.textContent='Copied!')"
                        class="btn-secondary btn-sm">Copy Cert No.</button>
            </div>

            {{-- Scan stats --}}
            <div class="flex items-center gap-4 pt-2 text-xs text-gray-400">
                <span>Scanned {{ number_format($certificate->scan_count) }} time(s)</span>
                @if($certificate->last_scanned_at)
                <span>·</span>
                <span>Last scanned {{ $certificate->last_scanned_at->diffForHumans() }}</span>
                @endif
            </div>
        </div>
    </div>

    <div class="text-center">
        <a href="{{ route('assets.index') }}" class="text-sm text-blue-600 hover:underline">← Back to my assets</a>
    </div>
</div>
@endsection
