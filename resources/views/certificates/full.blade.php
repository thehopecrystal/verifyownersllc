@extends('layouts.app')
@section('title', 'Certificate '.$certificate->certificate_number)
@section('page-title', 'Full Certificate')

@section('content')
<div class="max-w-3xl mx-auto space-y-5">

    {{-- Access banner --}}
    @if(!$isOwner && $access)
    <div class="bg-blue-50 border border-blue-200 rounded-xl px-5 py-3 flex items-center justify-between text-sm">
        <div class="flex items-center gap-2 text-blue-700">
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/></svg>
            Access purchased on {{ $access->created_at->format('d M Y') }}
        </div>
        @if($access->expires_at)
        <span class="text-blue-600 font-medium">Expires {{ $access->expires_at->format('d M Y') }}</span>
        @endif
    </div>
    @endif

    {{-- Certificate card --}}
    <div class="card overflow-hidden">
        {{-- Green header --}}
        <div class="bg-gradient-to-r from-green-600 to-emerald-600 p-6 text-white">
            <div class="flex items-start justify-between">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                        <span class="font-bold text-lg">VERIFIED CERTIFICATE</span>
                    </div>
                    <p class="font-mono text-green-100 text-sm">{{ $certificate->certificate_number }}</p>
                </div>
                <div class="text-right">
                    <div class="text-xs text-green-200 uppercase tracking-wider">VerifyOwners</div>
                    <div class="text-xs text-green-200 mt-0.5">Africa's Asset Registry</div>
                </div>
            </div>
        </div>

        <div class="card-body space-y-5">
            {{-- Core details --}}
            <dl class="grid grid-cols-2 gap-x-8 gap-y-4 text-sm">
                <div>
                    <dt class="text-xs text-gray-400 uppercase tracking-wide">Asset Title</dt>
                    <dd class="font-bold text-gray-900 mt-0.5">{{ $certificate->asset->title }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-400 uppercase tracking-wide">Asset ID</dt>
                    <dd class="font-mono font-bold text-blue-700 mt-0.5">{{ $certificate->asset->asset_number }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-400 uppercase tracking-wide">Asset Type</dt>
                    <dd class="font-medium text-gray-900 mt-0.5">{{ $certificate->asset->asset_type_label }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-400 uppercase tracking-wide">Location</dt>
                    <dd class="font-medium text-gray-900 mt-0.5">{{ $certificate->asset->location_address }}, {{ $certificate->asset->state }}</dd>
                </div>
                <div class="col-span-2">
                    <dt class="text-xs text-gray-400 uppercase tracking-wide">Registered Owner</dt>
                    <dd class="font-bold text-gray-900 text-base mt-0.5">{{ $certificate->asset->owner->name }}</dd>
                </div>
                @if($certificate->asset->vehicle)
                <div>
                    <dt class="text-xs text-gray-400 uppercase tracking-wide">Plate Number</dt>
                    <dd class="font-mono font-bold mt-0.5">{{ $certificate->asset->vehicle->plate_number ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-400 uppercase tracking-wide">VIN</dt>
                    <dd class="font-mono text-xs mt-0.5">{{ $certificate->asset->vehicle->vin_number ?? '—' }}</dd>
                </div>
                @endif
                @if($certificate->asset->electronics)
                <div>
                    <dt class="text-xs text-gray-400 uppercase tracking-wide">IMEI</dt>
                    <dd class="font-mono text-xs mt-0.5">{{ $certificate->asset->electronics->imei ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-400 uppercase tracking-wide">Serial No.</dt>
                    <dd class="font-mono text-xs mt-0.5">{{ $certificate->asset->electronics->serial_number ?? '—' }}</dd>
                </div>
                @endif
            </dl>

            <div class="border-t border-gray-100 pt-4 grid grid-cols-3 gap-4 text-sm">
                <div>
                    <dt class="text-xs text-gray-400 uppercase tracking-wide">Issued</dt>
                    <dd class="font-medium text-gray-900 mt-0.5">{{ $certificate->issued_at->format('d M Y') }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-400 uppercase tracking-wide">Expires</dt>
                    <dd class="font-medium {{ $certificate->expires_at?->isPast() ? 'text-red-600' : 'text-gray-900' }} mt-0.5">
                        {{ $certificate->expires_at?->format('d M Y') ?? 'No expiry' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-400 uppercase tracking-wide">Verified by</dt>
                    <dd class="font-medium text-gray-900 mt-0.5">VerifyOwners</dd>
                </div>
            </div>

            {{-- Hash --}}
            <div class="bg-gray-50 rounded-lg p-3">
                <div class="text-xs text-gray-400 uppercase tracking-wide mb-1">Verification Hash</div>
                <div class="font-mono text-xs text-gray-600 break-all">{{ $certificate->hash }}</div>
            </div>
        </div>
    </div>

    <div class="flex flex-wrap gap-3">
        {{-- Download PDF button — visible to owner always, or to purchaser within 30-day window --}}
        @if($isOwner || ($access && ($access->expires_at === null || $access->expires_at > now())))
        <a href="{{ route('certificates.access.download', $certificate) }}"
           class="btn-primary btn-sm inline-flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
            </svg>
            Download PDF
        </a>
        @endif

        <a href="{{ route('certificates.verify', $certificate->certificate_number) }}" target="_blank"
           class="btn-secondary btn-sm">
            Public Verify Link
        </a>

        <a href="{{ route('certificates.access.search') }}" class="btn-secondary btn-sm">Search Again</a>

        @if(!$isOwner && $access)
        <span class="inline-flex items-center text-xs text-gray-400 ml-2">
            <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Download available until {{ $access->expires_at ? $access->expires_at->format('d M Y') : 'no expiry' }}
        </span>
        @endif
    </div>
</div>
@endsection
