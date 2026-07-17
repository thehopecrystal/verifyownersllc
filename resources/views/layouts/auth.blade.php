a<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Auth') — VerifyOwners</title>
    @include('partials._favicon')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen font-sans flex items-center justify-center p-4 relative">
    {{-- Animated gradient background --}}
    <div class="absolute inset-0 bg-gradient-to-br from-slate-900 via-blue-950 to-slate-900 -z-10"></div>

    {{-- Floating decorative elements --}}
    <div class="absolute top-0 -left-40 w-96 h-96 bg-blue-600/20 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute bottom-0 -right-40 w-96 h-96 bg-indigo-600/15 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute top-1/3 right-20 w-64 h-64 bg-emerald-500/10 rounded-full blur-2xl pointer-events-none"></div>

    <div class="w-full max-w-md relative z-10">
        {{-- Logo --}}
        <div class="text-center mb-8">
            <div class="inline-flex items-center gap-3 mb-4">
                <div class="w-12 h-12 bg-blue-600 rounded-xl flex items-center justify-center shadow-lg shadow-blue-600/30">
                    <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                </div>
                <div class="text-left">
                    <div class="text-white font-bold text-xl">VerifyOwners</div>
                    <div class="text-blue-300 text-xs">Africa's Trusted Asset Network</div>
                </div>
            </div>
            <h2 class="text-white text-2xl font-bold">@yield('auth-title')</h2>
            <p class="text-slate-400 text-sm mt-1">@yield('auth-subtitle')</p>
        </div>

        {{-- Glassmorphism Card --}}
        <div class="auth-card bg-white/95 dark:bg-slate-800/95 backdrop-blur-xl rounded-2xl shadow-2xl p-6 sm:p-8 border border-white/20 dark:border-slate-700/50 max-h-[90vh] overflow-y-auto">
            @if($errors->any())
            <div class="mb-5 p-4 bg-red-50/80 dark:bg-red-900/20 border border-red-200/50 dark:border-red-800/30 rounded-xl animate-fade-in">
                <ul class="text-red-700 dark:text-red-300 text-sm space-y-1">
                    @foreach($errors->all() as $error)
                    <li class="flex items-center gap-2"><svg class="w-4 h-4 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            @if(session('success'))
            <div class="mb-5 p-4 bg-green-50/80 dark:bg-green-900/20 border border-green-200/50 dark:border-green-800/30 rounded-xl animate-fade-in">
                <p class="text-green-800 dark:text-green-300 text-sm">{{ session('success') }}</p>
            </div>
            @endif

            @yield('content')
        </div>

        <p class="text-center text-slate-500 text-xs mt-6">
            &copy; {{ date('Y') }} VerifyOwners. All rights reserved.
        </p>
    </div>
    @stack('scripts')
</body>
</html>
