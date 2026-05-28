<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Certificate Verification — VerifyOwners</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gradient-to-br from-slate-900 to-blue-950 min-h-screen flex items-center justify-center p-4 font-sans">
<div class="w-full max-w-lg">
    <div class="text-center mb-8">
        <div class="inline-flex items-center gap-3">
            <div class="w-10 h-10 bg-blue-600 rounded-xl flex items-center justify-center">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
            </div>
            <span class="text-white text-xl font-bold">VerifyOwners</span>
        </div>
        <p class="text-slate-400 text-sm mt-2">Certificate Verification Portal</p>
    </div>

    @if($certificate && $certificate->isValid())
    {{-- Valid certificate --}}
    <div class="bg-white rounded-2xl shadow-2xl overflow-hidden">
        <div class="bg-gradient-to-r from-green-500 to-green-600 p-6 text-center text-white">
            <div class="w-16 h-16 bg-white/20 rounded-full flex items-center justify-center mx-auto mb-3">
                <svg class="w-9 h-9" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h2 class="text-2xl font-bold">VERIFIED</h2>
            <p class="text-green-100 text-sm mt-1">This asset certificate is authentic and valid</p>
        </div>

        <div class="p-6 space-y-4">
            <div class="text-center">
                <p class="text-xs text-gray-400 uppercase tracking-wider">Certificate Number</p>
                <p class="font-mono text-xl font-bold text-gray-900 mt-1">{{ $certificate->certificate_number }}</p>
            </div>

            <div class="border-t border-gray-100 pt-4 space-y-3">
                <div class="flex justify-between text-sm">
                    <span class="text-gray-500">Asset</span>
                    <span class="font-semibold text-gray-900 text-right max-w-[60%]">{{ $certificate->asset->title }}</span>
                </div>
                <div class="flex justify-between text-sm">
                    <span class="text-gray-500">Type</span>
                    <span class="text-gray-900">{{ $certificate->asset->asset_type_label }}</span>
                </div>
                <div class="flex justify-between text-sm">
                    <span class="text-gray-500">Asset Number</span>
                    <span class="font-mono text-gray-900">{{ $certificate->asset->asset_number }}</span>
                </div>
                <div class="flex justify-between text-sm">
                    <span class="text-gray-500">Registered Owner</span>
                    <span class="font-semibold text-gray-900">{{ $certificate->asset->owner->name }}</span>
                </div>
                <div class="flex justify-between text-sm">
                    <span class="text-gray-500">Issued</span>
                    <span class="text-gray-900">{{ $certificate->issued_at->format('d M Y') }}</span>
                </div>
                @if($certificate->expires_at)
                <div class="flex justify-between text-sm">
                    <span class="text-gray-500">Expires</span>
                    <span class="text-gray-900">{{ $certificate->expires_at->format('d M Y') }}</span>
                </div>
                @endif
                <div class="flex justify-between text-sm">
                    <span class="text-gray-500">Verified by</span>
                    <span class="text-gray-900">VerifyOwners Platform</span>
                </div>
            </div>

            <div class="border-t border-gray-100 pt-4">
                <div class="bg-gray-50 rounded-lg p-3 text-center">
                    <p class="text-xs text-gray-500 mb-1">Verification Hash</p>
                    <p class="font-mono text-xs text-gray-700 break-all">{{ substr($certificate->hash, 0, 32) }}...</p>
                </div>
            </div>

            <p class="text-xs text-center text-gray-400">Verified {{ now()->format('d M Y \a\t H:i') }} • Scan #{{ $certificate->scan_count }}</p>
        </div>
    </div>

    @elseif($certificate && !$certificate->isValid())
    {{-- Revoked/expired --}}
    <div class="bg-white rounded-2xl shadow-2xl overflow-hidden">
        <div class="bg-red-500 p-6 text-center text-white">
            <svg class="w-14 h-14 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <h2 class="text-2xl font-bold">{{ $certificate->is_revoked ? 'REVOKED' : 'EXPIRED' }}</h2>
            <p class="text-red-100 text-sm mt-1">This certificate is no longer valid</p>
        </div>
        <div class="p-6 text-center">
            <p class="text-gray-600 text-sm">
                @if($certificate->is_revoked)
                This certificate was revoked on {{ $certificate->revoked_at->format('d M Y') }}.
                @if($certificate->revoked_reason)<br>Reason: {{ $certificate->revoked_reason }}@endif
                @else
                This certificate expired on {{ $certificate->expires_at->format('d M Y') }}.
                @endif
            </p>
        </div>
    </div>

    @else
    {{-- Not found --}}
    <div class="bg-white rounded-2xl shadow-2xl overflow-hidden">
        <div class="bg-gray-700 p-6 text-center text-white">
            <svg class="w-14 h-14 mx-auto mb-3 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <h2 class="text-2xl font-bold">NOT FOUND</h2>
            <p class="text-gray-300 text-sm mt-1">No certificate found for: {{ $number }}</p>
        </div>
        <div class="p-6 text-center">
            <p class="text-gray-600 text-sm">This certificate does not exist in our system. It may be fake or the number may be incorrect.</p>
            <p class="text-xs text-gray-400 mt-3">If you believe this is an error, please contact support.</p>
        </div>
    </div>
    @endif

    <div class="text-center mt-6">
        <a href="{{ route('home') }}" class="text-blue-300 hover:text-blue-200 text-sm hover:underline">← Go to VerifyOwners</a>
    </div>
</div>
</body>
</html>
