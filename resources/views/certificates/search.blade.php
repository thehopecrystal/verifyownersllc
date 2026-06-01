@extends('layouts.app')
@section('title', 'Search Certificates')
@section('page-title', 'Certificate & Asset Search')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">

    {{-- Search hero --}}
    <div class="bg-gradient-to-r from-blue-600 to-indigo-700 rounded-2xl p-8 text-white text-center shadow-lg">
        <div class="w-14 h-14 bg-white/20 rounded-full flex items-center justify-center mx-auto mb-4">
            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
        </div>
        <h2 class="text-2xl font-bold mb-2">Search Asset Certificates</h2>
        <p class="text-blue-200 text-sm mb-6">
            Look up any verified asset by certificate number or asset ID.
            Full certificate details require a one-time fee of
            <strong class="text-white">₦{{ number_format($fee, 0) }}</strong>,
            deducted from your wallet.
        </p>
        <form method="GET" action="{{ route('certificates.access.search') }}" class="flex gap-3 max-w-lg mx-auto">
            <input type="text" name="q" value="{{ $query }}" required
                   placeholder="Enter certificate number or asset ID…"
                   autofocus
                   class="flex-1 px-4 py-3 rounded-xl bg-white/20 text-white placeholder-blue-200 border border-white/30 focus:outline-none focus:ring-2 focus:ring-white/50 text-sm">
            <button type="submit" class="px-6 py-3 bg-white text-blue-700 font-bold rounded-xl hover:bg-blue-50 transition-colors text-sm">
                Search
            </button>
        </form>
    </div>

    {{-- Results --}}
    @if(strlen($query) >= 3)
    <div class="card">
        <div class="card-header">
            <h3 class="font-semibold text-gray-900">
                {{ $results->count() }} result{{ $results->count() !== 1 ? 's' : '' }} for
                "<span class="text-blue-700">{{ $query }}</span>"
            </h3>
        </div>

        @if($results->count() > 0)
        <div class="divide-y divide-gray-50">
            @foreach($results as $cert)
            <div class="flex items-center justify-between px-5 py-4 hover:bg-gray-50 transition-colors">
                <div class="flex items-center gap-4">
                    {{-- Asset type icon --}}
                    @php
                        $type = $cert->asset->asset_type ?? 'other';
                        $icons = ['vehicle'=>'🚗','electronics'=>'📱','land'=>'🏡','building'=>'🏢'];
                        $icon  = $icons[$type] ?? '📦';
                    @endphp
                    <div class="w-12 h-12 bg-blue-50 rounded-xl flex items-center justify-center text-2xl flex-shrink-0">
                        {{ $icon }}
                    </div>
                    <div>
                        {{-- Show asset type + number, hide title --}}
                        <div class="font-semibold text-gray-900">
                            {{ $cert->asset->asset_type_label ?? 'Asset' }}
                        </div>
                        <div class="text-xs font-mono text-gray-500 mt-0.5">
                            Asset: {{ $cert->asset->asset_number }}
                        </div>
                        <div class="text-xs font-mono text-blue-700 mt-0.5">
                            Cert: {{ $cert->certificate_number }}
                        </div>
                        <div class="flex items-center gap-2 mt-1">
                            <span class="badge badge-green text-xs">
                                <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                Verified
                            </span>
                            <span class="text-xs text-gray-400">Issued {{ $cert->issued_at->format('d M Y') }}</span>
                        </div>
                    </div>
                </div>
                <div class="flex-shrink-0 ml-4 flex flex-col gap-2 items-end">
                    @if($cert->user_has_access)
                    <a href="{{ route('certificates.access.view', $cert) }}"
                       class="btn-success btn-sm">View Certificate</a>
                    @php
                        $dlAccess = $cert->access_record;
                        $canDownload = $dlAccess === null || ($dlAccess->expires_at === null || $dlAccess->expires_at > now());
                    @endphp
                    @if($canDownload)
                    <a href="{{ route('certificates.access.download', $cert) }}"
                       class="btn-secondary btn-sm inline-flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        Download PDF
                    </a>
                    @if($dlAccess && $dlAccess->expires_at)
                    <span class="text-xs text-gray-400">Expires {{ $dlAccess->expires_at->format('d M Y') }}</span>
                    @endif
                    @endif
                    @else
                    <a href="{{ route('certificates.access.request', $cert) }}"
                       class="btn-primary btn-sm">
                        @if($cert->search_fee > 0)
                            View &amp; Download — ₦{{ number_format($cert->search_fee, 0) }}
                        @else
                            View Certificate
                        @endif
                    </a>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
        @else
        <div class="card-body text-center py-10">
            <svg class="w-12 h-12 text-gray-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <p class="text-gray-500 font-medium">No verified certificates found</p>
            <p class="text-gray-400 text-sm mt-1">Try searching by the exact certificate number (e.g. <span class="font-mono">VO-VEH-00000001</span>) or asset ID.</p>
        </div>
        @endif
    </div>
    @endif

    {{-- Info box --}}
    <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 flex gap-3">
        <svg class="w-5 h-5 text-amber-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <div class="text-sm text-amber-800">
            <p class="font-semibold mb-1">How certificate access works</p>
            <ul class="space-y-0.5 text-amber-700 text-xs">
                <li>• Search is free — only full certificate details require a fee</li>
                <li>• Fee of ₦{{ number_format($fee, 0) }} is deducted from your wallet per certificate</li>
                <li>• Access lasts <strong>90 days</strong> from purchase</li>
                <li>• Owners can always view their own certificates for free</li>
                <li>• Results only show verified, non-revoked assets</li>
            </ul>
        </div>
    </div>
</div>
@endsection
