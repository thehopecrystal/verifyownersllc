@extends('layouts.public')
@section('title', isset($term) ? 'Search Results for "' . $term . '"' : 'Public Asset Registry Search')
@section('meta-description', 'Search the VerifyOwners public asset registry by vehicle plate, VIN, IMEI, plot number, or asset number.')

@section('content')
{{-- ── Hero Search Section ──────────────────────────────────────────────────── --}}
<section class="bg-gradient-to-b from-slate-900 to-slate-800 pt-28 pb-16">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 text-center">
        <div class="inline-flex items-center gap-2 bg-blue-600/20 border border-blue-500/30 text-blue-300 text-xs font-semibold px-4 py-2 rounded-full mb-5">
            <span class="w-2 h-2 bg-blue-400 rounded-full animate-pulse"></span>
            Public Asset Registry
        </div>
        <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black text-white mb-4 leading-tight">
            Verify Any Asset Instantly
        </h1>
        <p class="text-slate-300 text-lg mb-8 max-w-xl mx-auto">
            Search by vehicle plate number, VIN, electronics IMEI, land plot number, or asset ID.
        </p>

        {{-- Search Bar --}}
        <form method="GET" action="{{ route('asset.search') }}" class="flex gap-3 max-w-2xl mx-auto">
            <div class="flex-1 relative">
                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                    <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <input type="text" name="q" value="{{ $term ?? '' }}" required minlength="2"
                       placeholder="e.g. LAG-123-AA, VIN123456, 353888114..., PLT/KD/001"
                       autofocus
                       class="w-full bg-white/10 backdrop-blur border border-white/20 text-white placeholder-slate-400 rounded-xl pl-12 pr-4 py-4 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>
            <button type="submit"
                    class="bg-blue-600 hover:bg-blue-500 text-white font-bold px-8 py-4 rounded-xl text-sm transition-all shadow-lg shadow-blue-600/30 whitespace-nowrap">
                Search
            </button>
        </form>

        @error('q')
        <p class="text-red-400 text-sm mt-2">{{ $message }}</p>
        @enderror

        {{-- Search hints --}}
        <div class="flex flex-wrap justify-center gap-3 mt-5">
            @foreach([
                ['icon'=>'🚗', 'label'=>'Plate No / VIN'],
                ['icon'=>'📱', 'label'=>'IMEI'],
                ['icon'=>'🏘', 'label'=>'Plot Number'],
                ['icon'=>'🔢', 'label'=>'Asset Number'],
            ] as $hint)
            <span class="flex items-center gap-1.5 text-xs text-slate-400 bg-white/10 border border-white/10 px-3 py-1.5 rounded-full">
                {{ $hint['icon'] }} {{ $hint['label'] }}
            </span>
            @endforeach
        </div>
    </div>
</section>

{{-- ── Search Results ───────────────────────────────────────────────────────── --}}
@if(isset($results))
<section class="bg-gray-50 py-12">
    <div class="max-w-5xl mx-auto px-4 sm:px-6">

        <div class="flex items-center justify-between mb-6">
            <div>
                <h2 class="text-lg font-bold text-gray-900">
                    {{ $results->total() }} {{ Str::plural('result', $results->total()) }}
                    for <span class="text-blue-600">"{{ $term }}"</span>
                </h2>
                <p class="text-gray-500 text-sm mt-0.5">Showing only verified & approved assets</p>
            </div>
        </div>

        @if($results->isEmpty())
        {{-- No Results --}}
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm py-20 text-center">
            <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                          d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
            </div>
            <h3 class="text-gray-700 font-semibold text-lg mb-2">No Results Found</h3>
            <p class="text-gray-400 text-sm max-w-sm mx-auto">
                No approved assets match <strong>"{{ $term }}"</strong>. Try a different search term or check your spelling.
            </p>
        </div>
        @else
        {{-- Results Grid --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($results as $asset)
            @php
                $isStolen = $asset->stolenReports->where('status', 'confirmed')->isNotEmpty();
                $typeIcons = [
                    'vehicle'    => '🚗',
                    'electronics' => '📱',
                    'land'       => '🏘',
                    'building'   => '🏗',
                    'corporate'  => '🏢',
                    'agricultural' => '🌾',
                ];
                $icon = $typeIcons[$asset->asset_type] ?? '📄';
            @endphp
            <div class="bg-white rounded-2xl border {{ $isStolen ? 'border-red-200' : 'border-gray-100' }} shadow-sm hover:shadow-md transition-shadow overflow-hidden">
                {{-- Stolen Banner --}}
                @if($isStolen)
                <div class="bg-red-600 text-white text-xs font-bold text-center py-1.5 flex items-center justify-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    REPORTED STOLEN
                </div>
                @endif

                <div class="p-5">
                    {{-- Header --}}
                    <div class="flex items-start justify-between mb-3">
                        <div class="text-2xl">{{ $icon }}</div>
                        <span class="text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-1 rounded-full flex items-center gap-1">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                            </svg>
                            Verified
                        </span>
                    </div>

                    {{-- Asset Info --}}
                    <h3 class="font-bold text-gray-900 text-base mb-0.5 truncate">{{ $asset->title }}</h3>
                    <p class="text-xs text-blue-600 font-mono font-semibold mb-2">{{ $asset->asset_number }}</p>

                    {{-- Type --}}
                    <p class="text-xs text-gray-400 uppercase tracking-wider font-semibold mb-3">{{ $asset->asset_type_label }}</p>

                    {{-- Type-specific details --}}
                    <div class="space-y-1 mb-4 text-sm text-gray-500">
                        @if($asset->vehicle)
                        <p class="flex items-center gap-1.5">
                            <span class="text-gray-300">Plate:</span>
                            <span class="font-semibold text-gray-700 font-mono">{{ $asset->vehicle->plate_number }}</span>
                        </p>
                        @if($asset->vehicle->vin)
                        <p class="flex items-center gap-1.5">
                            <span class="text-gray-300">VIN:</span>
                            <span class="font-mono text-xs text-gray-600">{{ $asset->vehicle->vin }}</span>
                        </p>
                        @endif
                        @elseif($asset->electronics)
                        <p class="flex items-center gap-1.5">
                            <span class="text-gray-300">IMEI:</span>
                            <span class="font-mono text-xs text-gray-700">{{ $asset->electronics->imei }}</span>
                        </p>
                        @elseif($asset->landProperty && $asset->landProperty->plot_number)
                        <p class="flex items-center gap-1.5">
                            <span class="text-gray-300">Plot:</span>
                            <span class="font-semibold text-gray-700">{{ $asset->landProperty->plot_number }}</span>
                        </p>
                        @endif
                    </div>

                    {{-- Owner --}}
                    <div class="flex items-center gap-2 bg-gray-50 rounded-lg px-3 py-2 mb-4">
                        <div class="w-6 h-6 bg-blue-100 rounded-full flex items-center justify-center flex-shrink-0">
                            <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs text-gray-400">Registered Owner</p>
                            <p class="text-sm font-semibold text-gray-900 truncate">{{ $asset->owner->name }}</p>
                        </div>
                    </div>

                    {{-- Certificate Button --}}
                    @if($asset->certificate)
                    <a href="{{ route('certificates.verify', $asset->certificate->certificate_number) }}"
                       class="block w-full text-center bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold py-2.5 rounded-xl transition-colors">
                        View Certificate
                    </a>
                    @else
                    <span class="block w-full text-center bg-gray-100 text-gray-400 text-sm font-semibold py-2.5 rounded-xl cursor-not-allowed">
                        No Certificate
                    </span>
                    @endif
                </div>
            </div>
            @endforeach
        </div>

        {{-- Pagination --}}
        @if($results->hasPages())
        <div class="mt-8">
            {{ $results->links() }}
        </div>
        @endif
        @endif
    </div>
</section>
@else
{{-- ── Info Section (shown before any search) ──────────────────────────────── --}}
<section class="bg-gray-50 py-16">
    <div class="max-w-4xl mx-auto px-4 sm:px-6">
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @foreach([
                ['icon'=>'🚗', 'title'=>'Vehicles', 'desc'=>'Search by plate number or VIN'],
                ['icon'=>'📱', 'title'=>'Electronics', 'desc'=>'Verify by IMEI number'],
                ['icon'=>'🏘', 'title'=>'Land', 'desc'=>'Look up by plot number'],
                ['icon'=>'📄', 'title'=>'All Assets', 'desc'=>'Search by asset number'],
            ] as $card)
            <div class="bg-white rounded-2xl border border-gray-100 p-5 text-center shadow-sm">
                <div class="text-3xl mb-3">{{ $card['icon'] }}</div>
                <h3 class="font-bold text-gray-900 text-sm mb-1">{{ $card['title'] }}</h3>
                <p class="text-gray-400 text-xs">{{ $card['desc'] }}</p>
            </div>
            @endforeach
        </div>

        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 mt-6">
            <div class="flex items-start gap-4">
                <div class="w-10 h-10 bg-blue-50 rounded-xl flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900 mb-1">How the Registry Works</h3>
                    <p class="text-gray-500 text-sm leading-relaxed">
                        The VerifyOwners public registry shows only assets that have been fully verified and approved by our team.
                        Results include ownership information and a link to the official digital certificate.
                        If an asset is not found, it may not yet be registered or is pending verification.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>
@endif
@endsection
