<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="@yield('meta-description', "Africa's Trusted Asset & Ownership Verification Network — Register, verify, and transfer land, vehicles, electronics and more.")">
    <title>@yield('title', 'VerifyOwners') — Africa\'s Trusted Asset Verification Network</title>
    @include('partials._favicon')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="font-sans bg-white text-gray-900 antialiased">

{{-- ── Navigation ── --}}
<nav id="navbar" class="fixed top-0 inset-x-0 z-50 transition-all duration-300" x-data="{ open: false }">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16 lg:h-18">
            {{-- Logo --}}
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 flex-shrink-0">
                <div class="w-9 h-9 bg-blue-600 rounded-xl flex items-center justify-center shadow-lg shadow-blue-600/30">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                </div>
                <span class="nav-logo-text font-bold text-lg transition-colors">VerifyOwners</span>
            </a>

            {{-- Desktop nav --}}
            <div class="hidden lg:flex items-center gap-1">
                @foreach([
                    ['route'=>'home',         'label'=>'Home'],
                    ['route'=>'about',         'label'=>'About'],
                    ['route'=>'how-it-works',  'label'=>'How It Works'],
                    ['route'=>'pricing',       'label'=>'Pricing'],
                    ['route'=>'faq',           'label'=>'FAQ'],
                    ['route'=>'contact',       'label'=>'Contact'],
                ] as $link)
                <a href="{{ route($link['route']) }}"
                   class="nav-link px-3 py-2 rounded-lg text-sm font-medium transition-colors
                       {{ request()->routeIs($link['route']) ? 'nav-link-active' : '' }}">
                    {{ $link['label'] }}
                </a>
                @endforeach
            </div>

            {{-- Auth buttons --}}
            <div class="hidden lg:flex items-center gap-3">
                @auth
                <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('dashboard') }}"
                   class="nav-cta-secondary">Dashboard</a>
                @else
                <a href="{{ route('login') }}"    class="nav-cta-secondary">Sign In</a>
                <a href="{{ route('register') }}" class="nav-cta-primary">Get Started Free</a>
                @endauth
            </div>

            {{-- Mobile burger --}}
            <button id="mobile-toggle" class="lg:hidden nav-mobile-btn p-2 rounded-lg" aria-label="Menu">
                <svg id="burger-icon" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
                <svg id="close-icon" class="w-5 h-5 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    </div>

    {{-- Mobile menu --}}
    <div id="mobile-menu" class="hidden lg:hidden mobile-menu-bg border-t border-white/10">
        <div class="max-w-7xl mx-auto px-4 py-3 space-y-1">
            @foreach([
                ['route'=>'home',        'label'=>'Home'],
                ['route'=>'about',       'label'=>'About'],
                ['route'=>'how-it-works','label'=>'How It Works'],
                ['route'=>'pricing',     'label'=>'Pricing'],
                ['route'=>'faq',         'label'=>'FAQ'],
                ['route'=>'contact',     'label'=>'Contact'],
            ] as $link)
            <a href="{{ route($link['route']) }}"
               class="block px-3 py-2.5 rounded-lg text-sm font-medium mobile-nav-link">{{ $link['label'] }}</a>
            @endforeach
            <div class="pt-3 pb-1 border-t border-white/10 flex flex-col gap-2 mt-2">
                @auth
                <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('dashboard') }}"
                   class="btn-primary w-full justify-center text-center py-2.5">Dashboard</a>
                @else
                <a href="{{ route('login') }}"    class="mobile-sign-in text-sm font-medium text-center py-2.5 rounded-lg">Sign In</a>
                <a href="{{ route('register') }}" class="btn-primary w-full justify-center text-center py-2.5">Get Started Free</a>
                @endauth
            </div>
        </div>
    </div>
</nav>

{{-- Page content --}}
<main>@yield('content')</main>

{{-- ── Footer ── --}}
<footer class="bg-slate-900 text-slate-400">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16 pb-8">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-10 mb-12">
            {{-- Brand --}}
            <div class="lg:col-span-2">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 mb-4">
                    <div class="w-9 h-9 bg-blue-600 rounded-xl flex items-center justify-center">
                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </div>
                    <span class="text-white font-bold text-lg">VerifyOwners</span>
                </a>
                <p class="text-sm leading-relaxed mb-6 max-w-sm">
                    Africa's most trusted platform for registering, verifying, and transferring ownership of land, vehicles, electronics and other valuable assets.
                </p>
                <div class="flex items-center gap-1.5 bg-slate-800 rounded-full px-3 py-1.5 w-fit text-xs text-slate-300 mb-5">
                    <span class="w-2 h-2 bg-green-400 rounded-full animate-pulse"></span>
                    Platform operational · 99.9% uptime
                </div>
                {{-- Social media links --}}
                @php
                $socials = [
                    'social_facebook'  => ['icon'=>'<path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>', 'label'=>'Facebook'],
                    'social_twitter'   => ['icon'=>'<path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-4.714-6.231-5.401 6.231H2.742l7.736-8.848L2.25 2.25h6.828l4.25 5.625zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>', 'label'=>'Twitter/X'],
                    'social_instagram' => ['icon'=>'<path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/>', 'label'=>'Instagram'],
                    'social_linkedin'  => ['icon'=>'<path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433c-1.144 0-2.063-.926-2.063-2.065 0-1.138.92-2.063 2.063-2.063 1.14 0 2.064.925 2.064 2.063 0 1.139-.925 2.065-2.064 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/>', 'label'=>'LinkedIn'],
                    'social_youtube'   => ['icon'=>'<path d="M23.495 6.205a3.007 3.007 0 0 0-2.088-2.088c-1.87-.501-9.396-.501-9.396-.501s-7.507-.01-9.396.501A3.007 3.007 0 0 0 .527 6.205a31.247 31.247 0 0 0-.522 5.805 31.247 31.247 0 0 0 .522 5.783 3.007 3.007 0 0 0 2.088 2.088c1.868.502 9.396.502 9.396.502s7.506 0 9.396-.502a3.007 3.007 0 0 0 2.088-2.088 31.247 31.247 0 0 0 .5-5.783 31.247 31.247 0 0 0-.5-5.805zM9.609 15.601V8.408l6.264 3.602z"/>', 'label'=>'YouTube'],
                    'social_whatsapp'  => ['icon'=>'<path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>', 'label'=>'WhatsApp'],
                ];
                @endphp
                @php $hasSocial = false;
                foreach(array_keys($socials) as $k){ if(\App\Models\Setting::get($k)) { $hasSocial=true; break; } }
                @endphp
                @if($hasSocial)
                <div class="flex gap-3">
                    @foreach($socials as $key => $social)
                    @php $url = \App\Models\Setting::get($key); @endphp
                    @if($url && str_starts_with(strtolower($url), 'http'))
                    <a href="{{ $url }}" target="_blank" rel="noopener noreferrer"
                       class="w-8 h-8 bg-slate-700 hover:bg-slate-600 rounded-lg flex items-center justify-center transition-colors"
                       aria-label="{{ $social['label'] }}">
                        <svg class="w-4 h-4 text-slate-300" viewBox="0 0 24 24" fill="currentColor">{!! $social['icon'] !!}</svg>
                    </a>
                    @endif
                    @endforeach
                </div>
                @endif
            </div>

            {{-- Product --}}
            <div>
                <h4 class="text-white font-semibold text-sm mb-4">Platform</h4>
                <ul class="space-y-2.5 text-sm">
                    @foreach(['How It Works'=>'how-it-works','Features'=>'home','Pricing'=>'pricing','FAQ'=>'faq'] as $label => $route)
                    <li><a href="{{ route($route) }}" class="hover:text-white transition-colors">{{ $label }}</a></li>
                    @endforeach
                </ul>
            </div>

            {{-- Company --}}
            <div>
                <h4 class="text-white font-semibold text-sm mb-4">Company</h4>
                <ul class="space-y-2.5 text-sm">
                    @foreach(['About Us'=>'about','Contact Us'=>'contact'] as $label => $route)
                    <li><a href="{{ route($route) }}" class="hover:text-white transition-colors">{{ $label }}</a></li>
                    @endforeach
                    @auth
                    <li><a href="{{ route('certificates.access.search') }}" class="hover:text-white transition-colors">Verify Certificate</a></li>
                    @else
                    <li><a href="{{ route('login') }}" class="hover:text-white transition-colors">Verify Certificate</a></li>
                    @endauth
                </ul>
            </div>

            {{-- Legal --}}
            <div>
                <h4 class="text-white font-semibold text-sm mb-4">Legal</h4>
                <ul class="space-y-2.5 text-sm">
                    @foreach(['Privacy Policy'=>'legal.privacy','Terms of Service'=>'legal.terms','Refund Policy'=>'legal.refund'] as $label => $route)
                    <li><a href="{{ route($route) }}" class="hover:text-white transition-colors">{{ $label }}</a></li>
                    @endforeach
                </ul>
            </div>
        </div>

        <div class="border-t border-slate-800 pt-8 flex flex-col sm:flex-row items-center justify-between gap-4">
            <p class="text-sm text-slate-500">
                &copy; {{ date('Y') }} VerifyOwners. All rights reserved. Built with ❤ for Africa 🌍
            </p>
            <div class="flex items-center gap-4 text-xs text-slate-500">
                <a href="{{ route('legal.privacy') }}" class="hover:text-slate-300 transition-colors">Privacy</a>
                <span>·</span>
                <a href="{{ route('legal.terms') }}"   class="hover:text-slate-300 transition-colors">Terms</a>
                <span>·</span>
                <a href="{{ route('legal.refund') }}"  class="hover:text-slate-300 transition-colors">Refund</a>
            </div>
        </div>
    </div>
</footer>

<script>
// ── Navbar scroll behaviour ────────────────────────────────────────────────
const navbar  = document.getElementById('navbar');
const isHero  = document.body.classList.contains('hero-page');

function setNavStyle() {
    const scrolled = window.scrollY > 30;
    if (isHero) {
        navbar.classList.toggle('bg-white/95',  scrolled);
        navbar.classList.toggle('backdrop-blur-md', scrolled);
        navbar.classList.toggle('shadow-sm',    scrolled);
        navbar.classList.toggle('nav-dark',    !scrolled);
        navbar.classList.toggle('nav-scrolled', scrolled);
    } else {
        navbar.classList.add('bg-white/95','backdrop-blur-md','shadow-sm','nav-scrolled');
    }
}
window.addEventListener('scroll', setNavStyle, { passive: true });
setNavStyle();

// ── Mobile menu ────────────────────────────────────────────────────────────
const toggle = document.getElementById('mobile-toggle');
const menu   = document.getElementById('mobile-menu');
const burger = document.getElementById('burger-icon');
const close  = document.getElementById('close-icon');
toggle.addEventListener('click', () => {
    const open = menu.classList.toggle('hidden');
    burger.classList.toggle('hidden', !open);
    close.classList.toggle('hidden',   open);
});
</script>

@stack('scripts')
</body>
</html>
