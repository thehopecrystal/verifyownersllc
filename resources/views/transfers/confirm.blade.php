<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Confirm Transfer — VerifyOwners</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gradient-to-br from-slate-900 to-blue-950 min-h-screen flex items-center justify-center p-4 font-sans">
<div class="w-full max-w-lg">
    <div class="text-center mb-6">
        <div class="inline-flex items-center gap-2.5 mb-4">
            <div class="w-10 h-10 bg-blue-600 rounded-xl flex items-center justify-center">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                </svg>
            </div>
            <span class="text-white font-bold text-xl">VerifyOwners</span>
        </div>
        <h1 class="text-white text-2xl font-bold">Confirm Ownership Transfer</h1>
        <p class="text-slate-400 text-sm mt-1">Review the details below before accepting this asset</p>
    </div>

    <div class="bg-white rounded-2xl shadow-2xl overflow-hidden">
        {{-- Warning banner --}}
        <div class="bg-amber-50 border-b border-amber-200 px-6 py-3 flex items-center gap-3">
            <svg class="w-5 h-5 text-amber-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <p class="text-amber-800 text-sm font-medium">
                You are about to accept ownership of an asset. Review all details carefully before confirming.
            </p>
        </div>

        <div class="p-6 space-y-5">
            {{-- Asset info --}}
            <div class="bg-gray-50 rounded-xl p-4">
                <div class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-3">Asset Being Transferred</div>
                <div class="font-bold text-gray-900 text-lg">{{ $transfer->asset->title }}</div>
                <div class="text-sm text-gray-500 mt-1">{{ $transfer->asset->asset_type_label }} · {{ $transfer->asset->asset_number }}</div>
                @if($transfer->asset->location_address)
                <div class="text-sm text-gray-500 mt-0.5">📍 {{ $transfer->asset->location_address }}, {{ $transfer->asset->state }}</div>
                @endif
                @if($transfer->asset->estimated_value)
                <div class="text-sm font-semibold text-gray-700 mt-1">₦{{ number_format($transfer->asset->estimated_value, 0) }}</div>
                @endif
            </div>

            {{-- Transfer details --}}
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between items-center py-2 border-b border-gray-100">
                    <dt class="text-gray-500">From (Current Owner)</dt>
                    <dd class="font-semibold text-gray-900">{{ $transfer->currentOwner->name }}</dd>
                </div>
                <div class="flex justify-between items-center py-2 border-b border-gray-100">
                    <dt class="text-gray-500">To (You)</dt>
                    <dd class="font-semibold text-blue-700">{{ $transfer->new_owner_name }}</dd>
                </div>
                <div class="flex justify-between items-center py-2 border-b border-gray-100">
                    <dt class="text-gray-500">Transfer Type</dt>
                    <dd class="font-medium text-gray-900">{{ ucfirst(str_replace('_', ' ', $transfer->transfer_type)) }}</dd>
                </div>
                @if($transfer->transfer_amount)
                <div class="flex justify-between items-center py-2 border-b border-gray-100">
                    <dt class="text-gray-500">Transaction Amount</dt>
                    <dd class="font-semibold text-gray-900">₦{{ number_format($transfer->transfer_amount, 2) }}</dd>
                </div>
                @endif
                <div class="flex justify-between items-center py-2 border-b border-gray-100">
                    <dt class="text-gray-500">Reference</dt>
                    <dd class="font-mono text-xs text-gray-700">{{ $transfer->reference }}</dd>
                </div>
            </dl>

            @if($transfer->transfer_reason)
            <div class="bg-blue-50 rounded-xl p-3 text-sm text-blue-800">
                <span class="font-semibold">Note from seller:</span> {{ $transfer->transfer_reason }}
            </div>
            @endif

            @auth
                @if(strtolower(auth()->user()->email) === strtolower($transfer->new_owner_email))
                {{-- Correct user — show confirm form --}}
                <form method="POST" action="{{ route('transfers.confirm.post', $token) }}">
                    @csrf
                    <div class="flex items-start gap-2 mb-4">
                        <input type="checkbox" id="agree" required
                               class="w-4 h-4 text-blue-600 rounded border-gray-300 mt-0.5 flex-shrink-0">
                        <label for="agree" class="text-sm text-gray-600">
                            I confirm that I am <strong>{{ $transfer->new_owner_name }}</strong>, I have reviewed all details above,
                            and I consent to receive ownership of this asset.
                        </label>
                    </div>
                    <button type="submit"
                            class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-3 rounded-xl text-sm transition-colors">
                        ✓ Confirm & Accept Transfer
                    </button>
                </form>
                @else
                {{-- Wrong account logged in --}}
                <div class="bg-red-50 border border-red-200 rounded-xl p-4 text-sm text-red-800">
                    <p class="font-semibold mb-1">Wrong account</p>
                    <p>You are logged in as <strong>{{ auth()->user()->email }}</strong>, but this transfer was sent to <strong>{{ $transfer->new_owner_email }}</strong>. Please log out and sign in with the correct account.</p>
                </div>
                <a href="{{ route('logout') }}"
                   onclick="event.preventDefault(); document.getElementById('logout-form').submit();"
                   class="mt-3 block w-full text-center bg-gray-700 hover:bg-gray-800 text-white font-semibold py-2.5 rounded-xl text-sm transition-colors">
                    Switch Account
                </a>
                <form id="logout-form" action="{{ route('logout') }}" method="POST" class="hidden">@csrf</form>
                @endif
            @else
                {{-- Not logged in — must sign in first --}}
                <div class="bg-blue-50 border border-blue-200 rounded-xl p-4 text-sm text-blue-800 mb-4">
                    <p class="font-semibold mb-1">Sign in required</p>
                    <p>You must be signed in as <strong>{{ $transfer->new_owner_email }}</strong> to accept this transfer.</p>
                </div>
                <a href="{{ route('login') }}?redirect={{ urlencode(request()->fullUrl()) }}"
                   class="block w-full text-center bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-xl text-sm transition-colors">
                    Sign In to Continue
                </a>
                <p class="text-center text-xs text-gray-500 mt-2">
                    Don't have an account?
                    <a href="{{ route('register') }}" class="text-blue-600 hover:underline">Create one first</a>
                </p>
            @endauth

            <p class="text-center text-xs text-gray-400">
                If you did not request this transfer, ignore this page and contact
                <a href="{{ route('contact') }}" class="text-blue-600 hover:underline">VerifyOwners support</a>.
            </p>
        </div>
    </div>

    <p class="text-center text-slate-500 text-xs mt-5">&copy; {{ date('Y') }} VerifyOwners. All rights reserved.</p>
</div>
</body>
</html>
