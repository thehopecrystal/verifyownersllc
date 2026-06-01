<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>VerifyOwners — Africa's Trusted Asset & Ownership Verification Network</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-900 font-sans">
    {{-- Navigation --}}
    <nav class="border-b border-slate-800 px-6 py-4">
        <div class="max-w-6xl mx-auto flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 bg-blue-600 rounded-lg flex items-center justify-center">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                </div>
                <span class="text-white font-bold text-lg">VerifyOwners</span>
            </div>
            <div class="flex items-center gap-4">
                @auth
                <a href="{{ url('/dashboard') }}" class="text-slate-300 hover:text-white text-sm transition-colors">Dashboard</a>
                @else
                <a href="{{ route('login') }}" class="text-slate-300 hover:text-white text-sm transition-colors">Sign In</a>
                <a href="{{ route('register') }}" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition-colors">Get Started</a>
                @endauth
            </div>
        </div>
    </nav>

    {{-- Hero --}}
    <section class="max-w-6xl mx-auto px-6 py-20 text-center">
        <div class="inline-flex items-center gap-2 bg-blue-600/20 border border-blue-500/30 text-blue-400 text-xs font-medium px-4 py-2 rounded-full mb-6">
            <span class="w-2 h-2 bg-blue-400 rounded-full animate-pulse"></span>
            Africa's Trusted Asset & Ownership Verification Network
        </div>
        <h1 class="text-4xl md:text-6xl font-extrabold text-white leading-tight mb-6">
            Verify Ownership.<br>
            <span class="text-transparent bg-clip-text bg-gradient-to-r from-blue-400 to-amber-400">Protect Your Assets.</span>
        </h1>
        <p class="text-slate-400 text-lg md:text-xl max-w-3xl mx-auto mb-10">
            Register, verify, and transfer ownership of land, vehicles, electronics, and other valuable assets on Africa's most trusted verification platform.
        </p>
        <div class="flex flex-col sm:flex-row gap-4 justify-center">
            <a href="{{ route('register') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-8 py-4 rounded-xl text-lg transition-colors">
                Start Registering Assets →
            </a>
            @auth
            <a href="{{ route('certificates.access.search') }}" class="border border-slate-600 hover:border-slate-400 text-slate-300 hover:text-white font-medium px-8 py-4 rounded-xl text-lg transition-colors">
                Search Certificates
            </a>
            @else
            <a href="{{ route('login') }}?redirect={{ urlencode(route('certificates.access.search')) }}" class="border border-slate-600 hover:border-slate-400 text-slate-300 hover:text-white font-medium px-8 py-4 rounded-xl text-lg transition-colors">
                Verify a Certificate
            </a>
            @endauth
        </div>
    </section>

    {{-- Features --}}
    <section class="max-w-6xl mx-auto px-6 py-16">
        <h2 class="text-center text-3xl font-bold text-white mb-4">Everything You Need to Verify Ownership</h2>
        <p class="text-center text-slate-400 mb-12">Comprehensive tools for individuals, businesses, and government agencies</p>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            @foreach([
                ['icon' => '🏠', 'color' => 'green', 'title' => 'Land & Property', 'desc' => 'Register land titles, buildings, and real estate with government-grade verification'],
                ['icon' => '🚗', 'color' => 'blue', 'title' => 'Vehicle Registry', 'desc' => 'Verify ownership via plate number, VIN, and engine number. Theft alerts included'],
                ['icon' => '📱', 'color' => 'purple', 'title' => 'Electronics & Devices', 'desc' => 'Register smartphones, laptops, and devices via IMEI and serial number'],
                ['icon' => '📜', 'color' => 'amber', 'title' => 'Digital Certificates', 'desc' => 'Tamper-proof QR-coded certificates you can verify anywhere instantly'],
                ['icon' => '🔄', 'color' => 'indigo', 'title' => 'Ownership Transfer', 'desc' => 'Secure, documented transfer of ownership with full audit trail'],
                ['icon' => '🛡️', 'color' => 'red', 'title' => 'Fraud Prevention', 'desc' => 'Advanced fraud detection and stolen asset reporting system'],
            ] as $feature)
            <div class="bg-slate-800 rounded-xl p-6 border border-slate-700 hover:border-slate-500 transition-colors">
                <div class="text-3xl mb-3">{{ $feature['icon'] }}</div>
                <h3 class="text-white font-bold mb-2">{{ $feature['title'] }}</h3>
                <p class="text-slate-400 text-sm">{{ $feature['desc'] }}</p>
            </div>
            @endforeach
        </div>
    </section>

    {{-- Stats --}}
    <section class="border-y border-slate-800 py-12">
        <div class="max-w-6xl mx-auto px-6">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-8 text-center">
                @foreach([
                    ['number' => '50K+', 'label' => 'Assets Registered'],
                    ['number' => '12K+', 'label' => 'Verified Owners'],
                    ['number' => '36', 'label' => 'States Covered'],
                    ['number' => '99.9%', 'label' => 'Uptime'],
                ] as $stat)
                <div>
                    <div class="text-3xl font-extrabold text-white">{{ $stat['number'] }}</div>
                    <div class="text-slate-400 text-sm mt-1">{{ $stat['label'] }}</div>
                </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- CTA --}}
    <section class="max-w-4xl mx-auto px-6 py-20 text-center">
        <h2 class="text-3xl font-bold text-white mb-4">Ready to Secure Your Assets?</h2>
        <p class="text-slate-400 mb-8">Join thousands of Nigerians protecting their property on VerifyOwners</p>
        <a href="{{ route('register') }}" class="bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white font-bold px-10 py-4 rounded-xl text-lg transition-all shadow-lg shadow-blue-900/50">
            Create Free Account
        </a>
    </section>

    {{-- Footer --}}
    <footer class="border-t border-slate-800 py-8 text-center">
        <p class="text-slate-500 text-sm">
            &copy; {{ date('Y') }} VerifyOwners. Built for Africa. 🌍
        </p>
    </footer>
</body>
</html>
