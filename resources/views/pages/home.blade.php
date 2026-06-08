@extends('layouts.public')
@section('title', 'Home')
@section('meta-description', "Register, verify and transfer ownership of land, vehicles, electronics and more. Africa's most trusted asset verification network.")

@section('content')
{{-- tell the layout this is a hero page so nav starts transparent --}}
<script>document.body.classList.add('hero-page');</script>

{{-- ══════════════════════════════════════════════════════════════════════════
     HERO — Slideshow
══════════════════════════════════════════════════════════════════════════ --}}
<section class="relative min-h-screen flex flex-col overflow-hidden bg-slate-900" id="hero-section">

    {{-- Shared background grid --}}
    <div class="absolute inset-0 opacity-20 pointer-events-none"
         style="background-image:linear-gradient(rgba(255,255,255,.05) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.05) 1px,transparent 1px);background-size:60px 60px"></div>

    {{-- ── SLIDE 1 · Land & Property ──────────────────────────────────────── --}}
    <div class="hero-slide absolute inset-0 flex flex-col justify-center transition-opacity duration-700 opacity-100" data-index="0">
        <div class="absolute top-1/4 -left-32 w-96 h-96 bg-emerald-600/25 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute bottom-1/3 -right-32 w-80 h-80 bg-teal-600/15 rounded-full blur-3xl pointer-events-none"></div>
        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-20 lg:pt-28 pb-24 lg:pb-32 w-full">
            <div class="flex flex-col lg:flex-row items-center gap-6 lg:gap-16">
                <div class="flex-1 text-center lg:text-left">
                    <div class="inline-flex items-center gap-2 bg-emerald-600/20 border border-emerald-500/30 text-emerald-300 text-xs font-semibold px-3 py-1.5 rounded-full mb-3 lg:mb-5">
                        <span class="text-sm">🏡</span> Land &amp; Property Verification
                    </div>
                    <h1 class="text-3xl sm:text-4xl lg:text-6xl font-black text-white leading-[1.1] tracking-tight mb-3 lg:mb-6">
                        Prove Your<br>Land Title.
                        <span class="text-transparent bg-clip-text bg-gradient-to-r from-emerald-400 via-teal-400 to-cyan-400">
                            Own It Forever.
                        </span>
                    </h1>
                    <p class="text-sm sm:text-base lg:text-lg text-slate-300 leading-relaxed mb-4 lg:mb-8 max-w-xl mx-auto lg:mx-0">
                        Register land titles, survey plans, and C-of-O. Create an unbreakable digital record of ownership that's instantly verifiable by anyone, anywhere.
                    </p>
                    <div class="flex flex-col sm:flex-row gap-3 justify-center lg:justify-start mb-5 lg:mb-10">
                        <a href="{{ route('register') }}" class="bg-emerald-600 hover:bg-emerald-500 text-white font-bold px-5 py-3 sm:px-8 sm:py-4 rounded-xl text-sm sm:text-base transition-all shadow-lg shadow-emerald-600/40 hover:-translate-y-0.5">Register Land Now →</a>
                        <a href="{{ route('how-it-works') }}" class="border border-slate-600 hover:border-slate-400 text-slate-300 hover:text-white font-semibold px-5 py-3 sm:px-8 sm:py-4 rounded-xl text-sm sm:text-base transition-all">How It Works</a>
                    </div>
                    <div class="hidden sm:flex flex-wrap gap-3 justify-center lg:justify-start text-xs text-slate-400">
                        @foreach(['🔒 Bank-grade encryption','✅ Government verified','🇳🇬 Made in Nigeria','⚡ Instant QR certificates'] as $b)
                        <span>{{ $b }}</span>
                        @endforeach
                    </div>
                </div>
                <div class="hidden md:block flex-1 w-full max-w-md lg:max-w-none">
                    <div class="relative">
                        <div class="bg-slate-800/70 backdrop-blur-xl border border-slate-700/50 rounded-2xl p-6 shadow-2xl">
                            <div class="flex items-center justify-between mb-5">
                                <div>
                                    <div class="text-xs text-slate-400 font-medium">Land Certificate</div>
                                    <div class="font-bold text-white mt-0.5">LND-A4C92F01</div>
                                </div>
                                <div class="bg-emerald-500/20 border border-emerald-500/40 text-emerald-400 text-xs font-bold px-3 py-1 rounded-full flex items-center gap-1.5">
                                    <span class="w-1.5 h-1.5 bg-emerald-400 rounded-full"></span> VERIFIED
                                </div>
                            </div>
                            <div class="bg-slate-900/60 rounded-xl p-4 mb-4">
                                <div class="text-xs text-slate-500 mb-1">Registered Property</div>
                                <div class="text-white font-semibold">Plot 14, Block C — Lekki Phase 1</div>
                                <div class="text-slate-400 text-xs mt-1">C-of-O No. LA-2024-00782 · Lagos State</div>
                            </div>
                            <div class="grid grid-cols-2 gap-3 mb-4">
                                <div class="bg-slate-900/60 rounded-xl p-3">
                                    <div class="text-xs text-slate-500 mb-1">Owner</div>
                                    <div class="text-white text-sm font-medium">Emeka Okonkwo</div>
                                </div>
                                <div class="bg-slate-900/60 rounded-xl p-3">
                                    <div class="text-xs text-slate-500 mb-1">Area</div>
                                    <div class="text-white text-sm font-medium">650 sqm</div>
                                </div>
                            </div>
                            <div class="flex items-center justify-between">
                                <div class="w-12 h-12 bg-white rounded-lg flex items-center justify-center flex-shrink-0">
                                    <svg class="w-8 h-8 text-slate-900" viewBox="0 0 24 24" fill="currentColor"><path d="M3 3h7v7H3V3zm1 1v5h5V4H4zm1 1h3v3H5V5zm9-2h7v7h-7V3zm1 1v5h5V4h-5zm1 1h3v3h-3V5zM3 14h7v7H3v-7zm1 1v5h5v-5H4zm1 1h3v3H5v-3zm9 0h2v2h-2v-2zm3 0h2v2h-2v-2zm-3 3h2v2h-2v-2zm3 0h2v2h-2v-2z"/></svg>
                                </div>
                                <div class="text-right">
                                    <div class="text-xs text-slate-400">Verified by</div>
                                    <div class="text-emerald-400 text-sm font-semibold">VerifyOwners</div>
                                </div>
                            </div>
                        </div>
                        <div class="absolute -top-4 -right-4 bg-emerald-500 text-white text-xs font-bold px-3 py-1.5 rounded-full shadow-lg shadow-emerald-500/40 flex items-center gap-1.5 animate-bounce">
                            <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                            Title Verified!
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── SLIDE 2 · Vehicle ───────────────────────────────────────────────── --}}
    <div class="hero-slide absolute inset-0 flex flex-col justify-center transition-opacity duration-700 opacity-0 pointer-events-none" data-index="1">
        <div class="absolute top-1/4 -left-32 w-96 h-96 bg-blue-600/30 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute bottom-1/3 -right-32 w-96 h-96 bg-indigo-600/20 rounded-full blur-3xl pointer-events-none"></div>
        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-20 lg:pt-28 pb-24 lg:pb-32 w-full">
            <div class="flex flex-col lg:flex-row items-center gap-6 lg:gap-16">
                <div class="flex-1 text-center lg:text-left">
                    <div class="inline-flex items-center gap-2 bg-blue-600/20 border border-blue-500/30 text-blue-300 text-xs font-semibold px-3 py-1.5 rounded-full mb-3 lg:mb-5">
                        <span class="text-sm">🚗</span> Vehicle Ownership Verification
                    </div>
                    <h1 class="text-3xl sm:text-4xl lg:text-6xl font-black text-white leading-[1.1] tracking-tight mb-3 lg:mb-6">
                        Stop Auto Fraud.<br>
                        <span class="text-transparent bg-clip-text bg-gradient-to-r from-blue-400 via-cyan-400 to-sky-400">
                            Verify Instantly.
                        </span>
                    </h1>
                    <p class="text-sm sm:text-base lg:text-lg text-slate-300 leading-relaxed mb-4 lg:mb-8 max-w-xl mx-auto lg:mx-0">
                        Verify cars, trucks, and motorcycles by plate number, VIN, and engine number. Enable theft alerts and confirm any vehicle's ownership history in seconds.
                    </p>
                    <div class="flex flex-col sm:flex-row gap-3 justify-center lg:justify-start mb-5 lg:mb-10">
                        <a href="{{ route('register') }}" class="bg-blue-600 hover:bg-blue-500 text-white font-bold px-5 py-3 sm:px-8 sm:py-4 rounded-xl text-sm sm:text-base transition-all shadow-lg shadow-blue-600/40 hover:-translate-y-0.5">Register Vehicle →</a>
                        <a href="{{ route('how-it-works') }}" class="border border-slate-600 hover:border-slate-400 text-slate-300 hover:text-white font-semibold px-5 py-3 sm:px-8 sm:py-4 rounded-xl text-sm sm:text-base transition-all">How It Works</a>
                    </div>
                    <div class="hidden sm:flex flex-wrap gap-3 justify-center lg:justify-start text-xs text-slate-400">
                        @foreach(['🔒 Bank-grade encryption','✅ Government verified','🇳🇬 Made in Nigeria','⚡ Instant QR certificates'] as $b)
                        <span>{{ $b }}</span>
                        @endforeach
                    </div>
                </div>
                <div class="hidden md:block flex-1 w-full max-w-md lg:max-w-none">
                    <div class="relative">
                        <div class="bg-slate-800/70 backdrop-blur-xl border border-slate-700/50 rounded-2xl p-6 shadow-2xl">
                            <div class="flex items-center justify-between mb-5">
                                <div>
                                    <div class="text-xs text-slate-400 font-medium">Vehicle Certificate</div>
                                    <div class="font-bold text-white mt-0.5">VEH-EDB67E41</div>
                                </div>
                                <div class="bg-green-500/20 border border-green-500/40 text-green-400 text-xs font-bold px-3 py-1 rounded-full flex items-center gap-1.5">
                                    <span class="w-1.5 h-1.5 bg-green-400 rounded-full"></span> VERIFIED
                                </div>
                            </div>
                            <div class="bg-slate-900/60 rounded-xl p-4 mb-4">
                                <div class="text-xs text-slate-500 mb-1">Registered Vehicle</div>
                                <div class="text-white font-semibold">2022 Toyota Camry LE</div>
                                <div class="text-slate-400 text-xs mt-1">Plate: LAG-123-AA · Silver · VIN: 4T1BF1FK6CU021</div>
                            </div>
                            <div class="grid grid-cols-2 gap-3 mb-4">
                                <div class="bg-slate-900/60 rounded-xl p-3">
                                    <div class="text-xs text-slate-500 mb-1">Owner</div>
                                    <div class="text-white text-sm font-medium">John Adeyemi</div>
                                </div>
                                <div class="bg-slate-900/60 rounded-xl p-3">
                                    <div class="text-xs text-slate-500 mb-1">Issued</div>
                                    <div class="text-white text-sm font-medium">15 Jan 2026</div>
                                </div>
                            </div>
                            <div class="flex items-center justify-between">
                                <div class="w-12 h-12 bg-white rounded-lg flex items-center justify-center flex-shrink-0">
                                    <svg class="w-8 h-8 text-slate-900" viewBox="0 0 24 24" fill="currentColor"><path d="M3 3h7v7H3V3zm1 1v5h5V4H4zm1 1h3v3H5V5zm9-2h7v7h-7V3zm1 1v5h5V4h-5zm1 1h3v3h-3V5zM3 14h7v7H3v-7zm1 1v5h5v-5H4zm1 1h3v3H5v-3zm9 0h2v2h-2v-2zm3 0h2v2h-2v-2zm-3 3h2v2h-2v-2zm3 0h2v2h-2v-2z"/></svg>
                                </div>
                                <div class="text-right">
                                    <div class="text-xs text-slate-400">Verified by</div>
                                    <div class="text-blue-400 text-sm font-semibold">VerifyOwners</div>
                                </div>
                            </div>
                        </div>
                        <div class="absolute -top-4 -right-4 bg-green-500 text-white text-xs font-bold px-3 py-1.5 rounded-full shadow-lg shadow-green-500/40 flex items-center gap-1.5 animate-bounce">
                            <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                            Ownership Confirmed!
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── SLIDE 3 · Electronics ───────────────────────────────────────────── --}}
    <div class="hero-slide absolute inset-0 flex flex-col justify-center transition-opacity duration-700 opacity-0 pointer-events-none" data-index="2">
        <div class="absolute top-1/4 -left-32 w-96 h-96 bg-purple-600/25 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute bottom-1/3 -right-32 w-80 h-80 bg-violet-600/15 rounded-full blur-3xl pointer-events-none"></div>
        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-20 lg:pt-28 pb-24 lg:pb-32 w-full">
            <div class="flex flex-col lg:flex-row items-center gap-6 lg:gap-16">
                <div class="flex-1 text-center lg:text-left">
                    <div class="inline-flex items-center gap-2 bg-purple-600/20 border border-purple-500/30 text-purple-300 text-xs font-semibold px-3 py-1.5 rounded-full mb-3 lg:mb-5">
                        <span class="text-sm">📱</span> Electronics &amp; Device Protection
                    </div>
                    <h1 class="text-3xl sm:text-4xl lg:text-6xl font-black text-white leading-[1.1] tracking-tight mb-3 lg:mb-6">
                        Register Devices.<br>
                        <span class="text-transparent bg-clip-text bg-gradient-to-r from-purple-400 via-violet-400 to-fuchsia-400">
                            Report Theft Fast.
                        </span>
                    </h1>
                    <p class="text-sm sm:text-base lg:text-lg text-slate-300 leading-relaxed mb-4 lg:mb-8 max-w-xl mx-auto lg:mx-0">
                        IMEI-verified records for smartphones, laptops, tablets and more. Mark a device stolen instantly and lock out fraudulent buyers across the entire platform.
                    </p>
                    <div class="flex flex-col sm:flex-row gap-3 justify-center lg:justify-start mb-5 lg:mb-10">
                        <a href="{{ route('register') }}" class="bg-purple-600 hover:bg-purple-500 text-white font-bold px-5 py-3 sm:px-8 sm:py-4 rounded-xl text-sm sm:text-base transition-all shadow-lg shadow-purple-600/40 hover:-translate-y-0.5">Register Device →</a>
                        <a href="{{ route('how-it-works') }}" class="border border-slate-600 hover:border-slate-400 text-slate-300 hover:text-white font-semibold px-5 py-3 sm:px-8 sm:py-4 rounded-xl text-sm sm:text-base transition-all">How It Works</a>
                    </div>
                    <div class="hidden sm:flex flex-wrap gap-3 justify-center lg:justify-start text-xs text-slate-400">
                        @foreach(['🔒 Bank-grade encryption','✅ Government verified','🇳🇬 Made in Nigeria','⚡ Instant QR certificates'] as $b)
                        <span>{{ $b }}</span>
                        @endforeach
                    </div>
                </div>
                <div class="hidden md:block flex-1 w-full max-w-md lg:max-w-none">
                    <div class="relative">
                        <div class="bg-slate-800/70 backdrop-blur-xl border border-slate-700/50 rounded-2xl p-6 shadow-2xl">
                            <div class="flex items-center justify-between mb-5">
                                <div>
                                    <div class="text-xs text-slate-400 font-medium">Electronics Certificate</div>
                                    <div class="font-bold text-white mt-0.5">ELC-7F3B2D09</div>
                                </div>
                                <div class="bg-purple-500/20 border border-purple-500/40 text-purple-400 text-xs font-bold px-3 py-1 rounded-full flex items-center gap-1.5">
                                    <span class="w-1.5 h-1.5 bg-purple-400 rounded-full"></span> REGISTERED
                                </div>
                            </div>
                            <div class="bg-slate-900/60 rounded-xl p-4 mb-4">
                                <div class="text-xs text-slate-500 mb-1">Registered Device</div>
                                <div class="text-white font-semibold">Apple iPhone 15 Pro Max</div>
                                <div class="text-slate-400 text-xs mt-1">IMEI: 352938110369027 · Titanium · 256GB</div>
                            </div>
                            <div class="grid grid-cols-2 gap-3 mb-4">
                                <div class="bg-slate-900/60 rounded-xl p-3">
                                    <div class="text-xs text-slate-500 mb-1">Owner</div>
                                    <div class="text-white text-sm font-medium">Amina Lawal</div>
                                </div>
                                <div class="bg-slate-900/60 rounded-xl p-3">
                                    <div class="text-xs text-slate-500 mb-1">Status</div>
                                    <div class="text-purple-400 text-sm font-medium">Active · Safe</div>
                                </div>
                            </div>
                            <div class="flex items-center justify-between">
                                <div class="w-12 h-12 bg-white rounded-lg flex items-center justify-center flex-shrink-0">
                                    <svg class="w-8 h-8 text-slate-900" viewBox="0 0 24 24" fill="currentColor"><path d="M3 3h7v7H3V3zm1 1v5h5V4H4zm1 1h3v3H5V5zm9-2h7v7h-7V3zm1 1v5h5V4h-5zm1 1h3v3h-3V5zM3 14h7v7H3v-7zm1 1v5h5v-5H4zm1 1h3v3H5v-3zm9 0h2v2h-2v-2zm3 0h2v2h-2v-2zm-3 3h2v2h-2v-2zm3 0h2v2h-2v-2z"/></svg>
                                </div>
                                <div class="text-right">
                                    <div class="text-xs text-slate-400">Verified by</div>
                                    <div class="text-purple-400 text-sm font-semibold">VerifyOwners</div>
                                </div>
                            </div>
                        </div>
                        <div class="absolute -top-4 -right-4 bg-purple-500 text-white text-xs font-bold px-3 py-1.5 rounded-full shadow-lg shadow-purple-500/40 flex items-center gap-1.5 animate-bounce">
                            <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                            IMEI Registered!
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── SLIDE 4 · Corporate / Business ─────────────────────────────────── --}}
    <div class="hero-slide absolute inset-0 flex flex-col justify-center transition-opacity duration-700 opacity-0 pointer-events-none" data-index="3">
        <div class="absolute top-1/4 -left-32 w-96 h-96 bg-amber-600/20 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute bottom-1/3 -right-32 w-80 h-80 bg-orange-600/15 rounded-full blur-3xl pointer-events-none"></div>
        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-20 lg:pt-28 pb-24 lg:pb-32 w-full">
            <div class="flex flex-col lg:flex-row items-center gap-6 lg:gap-16">
                <div class="flex-1 text-center lg:text-left">
                    <div class="inline-flex items-center gap-2 bg-amber-600/20 border border-amber-500/30 text-amber-300 text-xs font-semibold px-3 py-1.5 rounded-full mb-3 lg:mb-5">
                        <span class="text-sm">🏢</span> Corporate &amp; Business Assets
                    </div>
                    <h1 class="text-3xl sm:text-4xl lg:text-6xl font-black text-white leading-[1.1] tracking-tight mb-3 lg:mb-6">
                        Protect What Your<br>
                        <span class="text-transparent bg-clip-text bg-gradient-to-r from-amber-400 via-orange-400 to-yellow-400">
                            Business Built.
                        </span>
                    </h1>
                    <p class="text-sm sm:text-base lg:text-lg text-slate-300 leading-relaxed mb-4 lg:mb-8 max-w-xl mx-auto lg:mx-0">
                        Full asset management for corporate fleets, heavy equipment, and company property — with multi-user access controls and a complete audit trail.
                    </p>
                    <div class="flex flex-col sm:flex-row gap-3 justify-center lg:justify-start mb-5 lg:mb-10">
                        <a href="{{ route('register') }}" class="bg-amber-600 hover:bg-amber-500 text-white font-bold px-5 py-3 sm:px-8 sm:py-4 rounded-xl text-sm sm:text-base transition-all shadow-lg shadow-amber-600/40 hover:-translate-y-0.5">Start Protecting →</a>
                        <a href="{{ route('how-it-works') }}" class="border border-slate-600 hover:border-slate-400 text-slate-300 hover:text-white font-semibold px-5 py-3 sm:px-8 sm:py-4 rounded-xl text-sm sm:text-base transition-all">How It Works</a>
                    </div>
                    <div class="hidden sm:flex flex-wrap gap-3 justify-center lg:justify-start text-xs text-slate-400">
                        @foreach(['🔒 Bank-grade encryption','✅ Government verified','🇳🇬 Made in Nigeria','⚡ Instant QR certificates'] as $b)
                        <span>{{ $b }}</span>
                        @endforeach
                    </div>
                </div>
                <div class="hidden md:block flex-1 w-full max-w-md lg:max-w-none">
                    <div class="relative">
                        <div class="bg-slate-800/70 backdrop-blur-xl border border-slate-700/50 rounded-2xl p-6 shadow-2xl">
                            <div class="flex items-center justify-between mb-5">
                                <div>
                                    <div class="text-xs text-slate-400 font-medium">Corporate Certificate</div>
                                    <div class="font-bold text-white mt-0.5">CRP-B9E4A102</div>
                                </div>
                                <div class="bg-amber-500/20 border border-amber-500/40 text-amber-400 text-xs font-bold px-3 py-1 rounded-full flex items-center gap-1.5">
                                    <span class="w-1.5 h-1.5 bg-amber-400 rounded-full"></span> VERIFIED
                                </div>
                            </div>
                            <div class="bg-slate-900/60 rounded-xl p-4 mb-4">
                                <div class="text-xs text-slate-500 mb-1">Corporate Asset</div>
                                <div class="text-white font-semibold">CAT 320 Hydraulic Excavator</div>
                                <div class="text-slate-400 text-xs mt-1">Serial: CAT0320EJHK01982 · Heavy Equipment</div>
                            </div>
                            <div class="grid grid-cols-2 gap-3 mb-4">
                                <div class="bg-slate-900/60 rounded-xl p-3">
                                    <div class="text-xs text-slate-500 mb-1">Company</div>
                                    <div class="text-white text-sm font-medium">BuildRight Ltd.</div>
                                </div>
                                <div class="bg-slate-900/60 rounded-xl p-3">
                                    <div class="text-xs text-slate-500 mb-1">Fleet Size</div>
                                    <div class="text-amber-400 text-sm font-medium">14 Assets</div>
                                </div>
                            </div>
                            <div class="flex items-center justify-between">
                                <div class="w-12 h-12 bg-white rounded-lg flex items-center justify-center flex-shrink-0">
                                    <svg class="w-8 h-8 text-slate-900" viewBox="0 0 24 24" fill="currentColor"><path d="M3 3h7v7H3V3zm1 1v5h5V4H4zm1 1h3v3H5V5zm9-2h7v7h-7V3zm1 1v5h5V4h-5zm1 1h3v3h-3V5zM3 14h7v7H3v-7zm1 1v5h5v-5H4zm1 1h3v3H5v-3zm9 0h2v2h-2v-2zm3 0h2v2h-2v-2zm-3 3h2v2h-2v-2zm3 0h2v2h-2v-2z"/></svg>
                                </div>
                                <div class="text-right">
                                    <div class="text-xs text-slate-400">Verified by</div>
                                    <div class="text-amber-400 text-sm font-semibold">VerifyOwners</div>
                                </div>
                            </div>
                        </div>
                        <div class="absolute -top-4 -right-4 bg-amber-500 text-white text-xs font-bold px-3 py-1.5 rounded-full shadow-lg shadow-amber-500/40 flex items-center gap-1.5 animate-bounce">
                            <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                            Assets Secured!
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Prev / Next arrows ──────────────────────────────────────────────── --}}
    <button onclick="heroPrev()" aria-label="Previous slide"
            class="absolute left-3 sm:left-5 top-1/2 -translate-y-1/2 z-30 w-10 h-10 bg-white/10 hover:bg-white/25 backdrop-blur-sm border border-white/20 rounded-full flex items-center justify-center text-white transition-all">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
    </button>
    <button onclick="heroNext()" aria-label="Next slide"
            class="absolute right-3 sm:right-5 top-1/2 -translate-y-1/2 z-30 w-10 h-10 bg-white/10 hover:bg-white/25 backdrop-blur-sm border border-white/20 rounded-full flex items-center justify-center text-white transition-all">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
    </button>

    {{-- ── Dot navigation ─────────────────────────────────────────────────── --}}
    <div class="absolute bottom-[60px] sm:bottom-[68px] left-1/2 -translate-x-1/2 flex items-center gap-2.5 z-30" id="hero-dots">
        <button onclick="heroGoTo(0)" data-dot="0" aria-label="Slide 1" class="hero-dot h-2 rounded-full bg-white w-6 transition-all duration-300"></button>
        <button onclick="heroGoTo(1)" data-dot="1" aria-label="Slide 2" class="hero-dot h-2 rounded-full bg-white/30 w-2 transition-all duration-300"></button>
        <button onclick="heroGoTo(2)" data-dot="2" aria-label="Slide 3" class="hero-dot h-2 rounded-full bg-white/30 w-2 transition-all duration-300"></button>
        <button onclick="heroGoTo(3)" data-dot="3" aria-label="Slide 4" class="hero-dot h-2 rounded-full bg-white/30 w-2 transition-all duration-300"></button>
    </div>

    {{-- ── Stats bar ───────────────────────────────────────────────────────── --}}
    <div class="absolute bottom-0 left-0 right-0 border-t border-slate-800 bg-slate-900/60 backdrop-blur-sm z-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 text-center">
                @foreach([
                    ['val'=>'50,000+','label'=>'Assets Registered'],
                    ['val'=>'12,000+','label'=>'Verified Owners'],
                    ['val'=>'36 States','label'=>'Coverage Across Nigeria'],
                    ['val'=>'99.9%',  'label'=>'Platform Uptime'],
                ] as $s)
                <div>
                    <div class="text-xl lg:text-2xl font-black text-white">{{ $s['val'] }}</div>
                    <div class="text-slate-400 text-xs mt-0.5">{{ $s['label'] }}</div>
                </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ── Slideshow script ────────────────────────────────────────────────── --}}
    <script>
    (function () {
        var current = 0, total = 4, timer;

        function show(idx) {
            document.querySelectorAll('.hero-slide').forEach(function (s, i) {
                if (i === idx) {
                    s.classList.remove('opacity-0', 'pointer-events-none');
                    s.classList.add('opacity-100');
                } else {
                    s.classList.remove('opacity-100');
                    s.classList.add('opacity-0', 'pointer-events-none');
                }
            });
            document.querySelectorAll('.hero-dot').forEach(function (d, i) {
                if (i === idx) {
                    d.classList.replace('w-2', 'w-6');
                    d.classList.replace('bg-white/30', 'bg-white');
                } else {
                    d.classList.replace('w-6', 'w-2');
                    d.classList.replace('bg-white', 'bg-white/30');
                }
            });
            current = idx;
        }

        function tick() { show((current + 1) % total); }

        function start() { timer = setInterval(tick, 6000); }
        function stop()  { clearInterval(timer); }

        window.heroGoTo = function (i) { stop(); show(i); start(); };
        window.heroNext = function ()  { heroGoTo((current + 1) % total); };
        window.heroPrev = function ()  { heroGoTo((current - 1 + total) % total); };

        var el = document.getElementById('hero-section');
        el.addEventListener('mouseenter', stop);
        el.addEventListener('mouseleave', start);

        // Swipe support
        var sx = 0;
        el.addEventListener('touchstart', function (e) { sx = e.touches[0].clientX; }, { passive: true });
        el.addEventListener('touchend',   function (e) {
            var dx = e.changedTouches[0].clientX - sx;
            if (Math.abs(dx) > 50) { dx < 0 ? heroNext() : heroPrev(); }
        }, { passive: true });

        start();
    })();
    </script>
</section>

{{-- ══════════════════════════════════════════════════════════════════════════
     ASSET TYPES
══════════════════════════════════════════════════════════════════════════ --}}
<section class="py-20 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-14">
            <div class="section-tag bg-blue-50 text-blue-700 mb-4">What We Cover</div>
            <h2 class="section-heading">Register Any Valuable Asset</h2>
            <p class="section-sub">From your home to your smartphone — every asset deserves a verified record.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach([
                ['emoji'=>'🏡','title'=>'Land & Property',   'color'=>'green',  'desc'=>'Register land titles, survey plans, and C-of-O. Full ownership history from the very first acquisition.'],
                ['emoji'=>'🏢','title'=>'Buildings',          'color'=>'amber',  'desc'=>'Residential and commercial buildings. Capture floor plans, occupancy status, and construction records.'],
                ['emoji'=>'🚗','title'=>'Vehicles',           'color'=>'blue',   'desc'=>'Cars, trucks, motorcycles and boats. Verify via plate number, VIN, and engine number with theft alerts.'],
                ['emoji'=>'📱','title'=>'Electronics',        'color'=>'purple', 'desc'=>'Smartphones, laptops, and devices. IMEI verification, stolen device reporting, and warranty tracking.'],
                ['emoji'=>'🚜','title'=>'Agricultural Assets','color'=>'lime',   'desc'=>'Farm equipment, irrigation systems, and agric vehicles for smallholder and commercial farmers.'],
                ['emoji'=>'💼','title'=>'Corporate Assets',   'color'=>'gray',   'desc'=>'Company equipment, machinery, and fleet management with multi-user access controls.'],
            ] as $cat)
            <div class="group p-6 rounded-2xl border border-gray-100 hover:border-{{ $cat['color'] }}-200 hover:bg-{{ $cat['color'] }}-50/30 transition-all hover:shadow-md cursor-default">
                <div class="text-3xl mb-4">{{ $cat['emoji'] }}</div>
                <h3 class="font-bold text-gray-900 text-base mb-2">{{ $cat['title'] }}</h3>
                <p class="text-gray-500 text-sm leading-relaxed">{{ $cat['desc'] }}</p>
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ══════════════════════════════════════════════════════════════════════════
     HOW IT WORKS (abbreviated)
══════════════════════════════════════════════════════════════════════════ --}}
<section class="py-20 bg-slate-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-14">
            <div class="section-tag bg-indigo-50 text-indigo-700 mb-4">Simple Process</div>
            <h2 class="section-heading">Verified in 4 Easy Steps</h2>
            <p class="section-sub">Get your asset verified and certified in days, not months.</p>
        </div>

        <div class="relative">
            {{-- Connector line (desktop) --}}
            <div class="hidden lg:block absolute top-10 left-[12.5%] right-[12.5%] h-0.5 bg-gradient-to-r from-blue-200 via-indigo-300 to-green-200"></div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
                @foreach([
                    ['step'=>'01','icon'=>'📝','title'=>'Register Asset',    'desc'=>'Create an account and register your asset with all relevant details and documents.'],
                    ['step'=>'02','icon'=>'📁','title'=>'Upload Documents',  'desc'=>'Upload title deeds, receipts, IDs and any supporting documents to your secure vault.'],
                    ['step'=>'03','icon'=>'🔍','title'=>'Expert Verification','desc'=>'Our team reviews your documents, conducts field inspections where needed.'],
                    ['step'=>'04','icon'=>'🏅','title'=>'Get Certificate',   'desc'=>'Receive your tamper-proof QR-coded ownership certificate instantly downloadable.'],
                ] as $step)
                <div class="flex flex-col items-center text-center relative">
                    <div class="w-20 h-20 bg-white border-2 border-blue-100 rounded-2xl flex items-center justify-center text-3xl mb-4 shadow-sm relative z-10">
                        {{ $step['icon'] }}
                        <span class="absolute -top-2.5 -right-2.5 w-6 h-6 bg-blue-600 text-white text-xs font-black rounded-full flex items-center justify-center">{{ $step['step'] }}</span>
                    </div>
                    <h3 class="font-bold text-gray-900 mb-2">{{ $step['title'] }}</h3>
                    <p class="text-gray-500 text-sm leading-relaxed">{{ $step['desc'] }}</p>
                </div>
                @endforeach
            </div>
        </div>

        <div class="text-center mt-12">
            <a href="{{ route('how-it-works') }}" class="btn-primary px-8 py-3">Learn More About the Process</a>
        </div>
    </div>
</section>

{{-- ══════════════════════════════════════════════════════════════════════════
     FEATURES
══════════════════════════════════════════════════════════════════════════ --}}
<section class="py-20 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-16 items-center">
            <div>
                <div class="section-tag bg-green-50 text-green-700 mb-4">Why VerifyOwners</div>
                <h2 class="section-heading mb-4">Built for Africa's<br>Unique Challenges</h2>
                <p class="text-gray-500 leading-relaxed mb-8">
                    Property fraud, stolen vehicles, and ownership disputes cost Africans billions every year. VerifyOwners is built to solve this with technology that's trusted, accessible, and backed by real verification.
                </p>
                <div class="space-y-5">
                    @foreach([
                        ['icon'=>'🛡️','title'=>'Anti-Fraud Protection',    'desc'=>'Advanced fraud detection with AI-powered document analysis and duplicate detection.'],
                        ['icon'=>'📜','title'=>'Legally Recognised Records','desc'=>'Digital certificates admissible as supporting evidence in legal proceedings.'],
                        ['icon'=>'🔄','title'=>'Secure Ownership Transfer', 'desc'=>'Multi-step verified transfer workflow with full audit trail and confirmation from all parties.'],
                        ['icon'=>'📱','title'=>'Instant QR Verification',   'desc'=>'Anyone can scan a certificate QR code to instantly verify authenticity — no account needed.'],
                    ] as $feat)
                    <div class="flex gap-4">
                        <div class="w-11 h-11 bg-blue-50 rounded-xl flex items-center justify-center text-xl flex-shrink-0">{{ $feat['icon'] }}</div>
                        <div>
                            <h4 class="font-semibold text-gray-900 mb-1">{{ $feat['title'] }}</h4>
                            <p class="text-gray-500 text-sm leading-relaxed">{{ $feat['desc'] }}</p>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                @foreach([
                    ['num'=>'99%',   'label'=>'Fraud Prevention Rate',      'bg'=>'bg-blue-600',   'text'=>'text-white'],
                    ['num'=>'< 5d',  'label'=>'Average Verification Time',  'bg'=>'bg-slate-100',  'text'=>'text-slate-900'],
                    ['num'=>'256-bit','label'=>'Encryption Standard',       'bg'=>'bg-slate-100',  'text'=>'text-slate-900'],
                    ['num'=>'24/7',  'label'=>'Platform Availability',      'bg'=>'bg-green-600',  'text'=>'text-white'],
                ] as $metric)
                <div class="{{ $metric['bg'] }} {{ $metric['text'] }} p-6 rounded-2xl">
                    <div class="text-3xl font-black mb-1">{{ $metric['num'] }}</div>
                    <div class="text-sm opacity-80">{{ $metric['label'] }}</div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- ══════════════════════════════════════════════════════════════════════════
     TESTIMONIALS
══════════════════════════════════════════════════════════════════════════ --}}
<section class="py-20 bg-slate-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-14">
            <div class="section-tag bg-amber-50 text-amber-700 mb-4">Testimonials</div>
            <h2 class="section-heading">Trusted by Thousands</h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            @foreach([
                ['name'=>'Chinedu Okafor','role'=>'Property Developer, Abuja','quote'=>'VerifyOwners has saved us from two fraudulent land deals this year alone. The verification process is thorough and the certificates are instantly trusted by buyers.','avatar'=>'CO'],
                ['name'=>'Amina Mohammed','role'=>'Car Dealer, Kano','quote'=>'My customers now trust vehicle history records. I register every car before selling and it has completely eliminated disputes over ownership.','avatar'=>'AM'],
                ['name'=>'Tunde Adebayo','role'=>'Legal Practitioner, Lagos','quote'=>'As a lawyer handling property disputes, VerifyOwners records have become essential supporting evidence. The audit trail is excellent.','avatar'=>'TA'],
            ] as $t)
            <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm">
                <div class="flex gap-1 mb-4">
                    @for ($i = 0; $i < 5; $i++)
                    <svg class="w-4 h-4 text-amber-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                    @endfor
                </div>
                <p class="text-gray-600 text-sm leading-relaxed mb-5 italic">"{{ $t['quote'] }}"</p>
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-blue-600 rounded-full flex items-center justify-center text-white text-sm font-bold">{{ $t['avatar'] }}</div>
                    <div>
                        <div class="font-semibold text-gray-900 text-sm">{{ $t['name'] }}</div>
                        <div class="text-gray-400 text-xs">{{ $t['role'] }}</div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ══════════════════════════════════════════════════════════════════════════
     PRICING PREVIEW
══════════════════════════════════════════════════════════════════════════ --}}
<section class="py-20 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-14">
            <div class="section-tag bg-blue-50 text-blue-700 mb-4">Pricing</div>
            <h2 class="section-heading">Simple, Transparent Pricing</h2>
            <p class="section-sub">Start free. Upgrade when you need more.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 max-w-5xl mx-auto">
            @foreach($plans as $plan)
            @php $popular = $plan->slug === 'standard'; @endphp
            <div class="relative rounded-2xl border {{ $popular ? 'border-blue-600 shadow-xl shadow-blue-600/10' : 'border-gray-200' }} p-6 flex flex-col">
                @if($popular)
                <div class="absolute -top-3.5 left-1/2 -translate-x-1/2 bg-blue-600 text-white text-xs font-bold px-4 py-1 rounded-full">Most Popular</div>
                @endif
                <h3 class="font-bold text-gray-900 text-lg mb-1">{{ $plan->name }}</h3>
                <p class="text-gray-400 text-sm mb-4">{{ $plan->description }}</p>
                <div class="text-3xl font-black text-gray-900 mb-5">
                    @if($plan->price == 0) Free
                    @else ₦{{ number_format($plan->price, 0) }}<span class="text-base font-normal text-gray-400">/mo</span>
                    @endif
                </div>
                <ul class="space-y-2.5 mb-6 flex-1">
                    @if($plan->features)
                    @foreach($plan->features as $feature)
                    <li class="flex items-center gap-2 text-sm text-gray-600">
                        <svg class="w-4 h-4 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                        {{ $feature }}
                    </li>
                    @endforeach
                    @endif
                </ul>
                <a href="{{ route('register') }}"
                   class="{{ $popular ? 'bg-blue-600 text-white hover:bg-blue-700' : 'bg-gray-50 text-gray-900 hover:bg-gray-100 border border-gray-200' }} w-full py-3 rounded-xl text-sm font-semibold text-center transition-colors block">
                    {{ $plan->price == 0 ? 'Get Started Free' : 'Choose '.$plan->name }}
                </a>
            </div>
            @endforeach
        </div>

        <div class="text-center mt-8">
            <a href="{{ route('pricing') }}" class="text-blue-600 hover:underline text-sm font-medium">View full pricing details →</a>
        </div>
    </div>
</section>

{{-- ══════════════════════════════════════════════════════════════════════════
     CTA BANNER
══════════════════════════════════════════════════════════════════════════ --}}
<section class="py-20 bg-gradient-to-br from-blue-700 via-blue-600 to-indigo-700">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h2 class="text-3xl sm:text-4xl font-black text-white mb-4">Ready to Secure Your Assets?</h2>
        <p class="text-blue-200 text-lg mb-8">Join over 12,000 Nigerians who trust VerifyOwners to protect what they own.</p>
        <div class="flex flex-col sm:flex-row gap-4 justify-center">
            <a href="{{ route('register') }}"
               class="bg-white text-blue-700 hover:bg-blue-50 font-bold px-5 py-3 sm:px-8 sm:py-4 rounded-xl text-sm sm:text-base transition-all shadow-lg">
                Create Free Account
            </a>
            @auth
            <a href="{{ route('certificates.access.search') }}"
               class="border border-white/40 text-white hover:bg-white/10 font-semibold px-5 py-3 sm:px-8 sm:py-4 rounded-xl text-sm sm:text-base transition-all">
                Search Certificates
            </a>
            @else
            <a href="{{ route('login') }}"
               class="border border-white/40 text-white hover:bg-white/10 font-semibold px-5 py-3 sm:px-8 sm:py-4 rounded-xl text-sm sm:text-base transition-all">
                Verify a Certificate
            </a>
            @endauth
        </div>
    </div>
</section>

@endsection
