@extends('layouts.admin')
@section('title', 'Platform Settings')
@section('page-title', 'Platform Settings')

@section('content')
@php
    $activeTab = session('active_tab', 'general');
    $tabs = [
        ['id' => 'general',  'label' => 'General',          'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>'],
        ['id' => 'payments', 'label' => 'Payments',          'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>'],
        ['id' => 'smtp',     'label' => 'Email / SMTP',      'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>'],
        ['id' => 'captcha',  'label' => 'Captcha',           'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>'],
        ['id' => 'sms',      'label' => 'SMS Notifications', 'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>'],
        ['id' => 'pricing',  'label' => 'Pricing Plans',     'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>'],
        ['id' => 'roles',    'label' => 'User Roles',        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>'],
    ];
@endphp

<div class="max-w-5xl mx-auto space-y-6">

    {{-- Tab navigation --}}
    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-700 p-1.5">
        <div class="flex gap-1 overflow-x-auto scrollbar-hide">
            @foreach($tabs as $tab)
            <button type="button" data-tab="{{ $tab['id'] }}"
                class="tab-btn group flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-medium transition-all whitespace-nowrap flex-shrink-0
                    {{ $activeTab === $tab['id']
                        ? 'bg-blue-600 text-white shadow-sm'
                        : 'text-gray-500 dark:text-slate-400 hover:bg-gray-50 dark:hover:bg-slate-700 hover:text-gray-800 dark:hover:text-slate-200' }}">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    {!! $tab['icon'] !!}
                </svg>
                {{ $tab['label'] }}
            </button>
            @endforeach
        </div>
    </div>

    {{-- ── GENERAL ─────────────────────────────────────────────────────────────── --}}
    <div class="tab-panel {{ $activeTab === 'general' ? '' : 'hidden' }}" id="panel-general">
        <div class="space-y-5">

            {{-- Site Identity --}}
            <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-700 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-700 flex items-center gap-3">
                    <div class="w-8 h-8 bg-blue-100 dark:bg-blue-900/30 rounded-lg flex items-center justify-center">
                        <svg class="w-4 h-4 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-900 dark:text-gray-100">Site Identity</h3>
                        <p class="text-xs text-gray-500 dark:text-slate-400">Basic information about your platform</p>
                    </div>
                </div>
                <div class="p-6">
                    <form method="POST" action="{{ route('admin.settings.general') }}" enctype="multipart/form-data" class="space-y-5">
                        @csrf
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="form-label">Platform Name</label>
                                <input type="text" name="app_name" value="{{ \App\Models\Setting::get('app_name','VerifyOwners') }}" class="form-input">
                            </div>
                            <div>
                                <label class="form-label">Support Email</label>
                                <input type="email" name="app_email" value="{{ \App\Models\Setting::get('app_email') }}" class="form-input" placeholder="support@verifyowners.com">
                            </div>
                            <div>
                                <label class="form-label">Support Phone</label>
                                <input type="text" name="app_phone" value="{{ \App\Models\Setting::get('app_phone') }}" class="form-input">
                            </div>
                            <div>
                                <label class="form-label">Office Address</label>
                                <input type="text" name="app_address" value="{{ \App\Models\Setting::get('app_address') }}" class="form-input">
                            </div>
                            <div class="md:col-span-2">
                                <label class="form-label">Platform Description</label>
                                <textarea name="app_description" rows="2" class="form-input">{{ \App\Models\Setting::get('app_description') }}</textarea>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 pt-4 border-t border-gray-100 dark:border-slate-700">
                            <div>
                                <label class="form-label">Site Logo <span class="text-gray-400 font-normal text-xs">PNG/JPG · max 2 MB</span></label>
                                @if(\App\Models\Setting::get('app_logo'))
                                <div class="mb-2"><img src="{{ asset('storage/'.\App\Models\Setting::get('app_logo')) }}" class="h-10 rounded border border-gray-200" alt="Logo"></div>
                                @endif
                                <input type="file" name="logo" accept="image/*" class="form-input text-xs">
                            </div>
                            <div>
                                <label class="form-label">Site Favicon <span class="text-gray-400 font-normal text-xs">PNG/ICO/SVG · max 512 KB</span></label>
                                @if(\App\Models\Setting::get('app_favicon'))
                                <div class="mb-2 flex items-center gap-2">
                                    <img src="{{ asset('storage/'.\App\Models\Setting::get('app_favicon')) }}" class="w-8 h-8 rounded" alt="Favicon">
                                    <span class="text-xs text-gray-400">Current favicon</span>
                                </div>
                                @endif
                                <input type="file" name="favicon" accept=".png,.ico,.jpg,.svg" class="form-input text-xs">
                                <p class="text-xs text-gray-400 mt-1">Recommended: 32×32 PNG</p>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-gray-100 dark:border-slate-700">
                            <label class="form-label">Certificate Search Fee (₦)
                                <span class="text-gray-400 font-normal text-xs ml-1">— charged per certificate access request</span>
                            </label>
                            <div class="flex items-center gap-3">
                                <div class="relative w-48">
                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500 font-medium text-sm">₦</span>
                                    <input type="number" name="certificate_search_fee" min="0" step="50"
                                           value="{{ \App\Models\Setting::get('certificate_search_fee', 500) }}"
                                           class="form-input pl-7">
                                </div>
                                <p class="text-xs text-gray-400">Set to 0 to make it free.</p>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-gray-100 dark:border-slate-700">
                            @php $maintenanceOn = \App\Models\Setting::get('maintenance_mode'); @endphp
                            <label class="flex items-center gap-3 cursor-pointer">
                                <div class="relative flex-shrink-0">
                                    <input type="checkbox" name="maintenance_mode" value="1" class="sr-only peer"
                                        {{ $maintenanceOn ? 'checked' : '' }}>
                                    <div class="w-10 h-6 bg-gray-200 rounded-full peer peer-checked:bg-red-500 after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full"></div>
                                </div>
                                <div>
                                    <div class="text-sm font-medium text-gray-900 dark:text-gray-100 flex items-center gap-2">
                                        Maintenance Mode
                                        @if($maintenanceOn)
                                        <span class="text-xs bg-red-100 text-red-700 font-semibold px-2 py-0.5 rounded-full">ACTIVE</span>
                                        @endif
                                    </div>
                                    <div class="text-xs text-gray-500 dark:text-slate-400">Disables public access during updates</div>
                                </div>
                            </label>
                        </div>

                        <div class="flex justify-end pt-2">
                            <button type="submit" class="btn-primary">Save Site Identity</button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Social Media Links --}}
            <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-700 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-700 flex items-center gap-3">
                    <div class="w-8 h-8 bg-purple-100 dark:bg-purple-900/30 rounded-lg flex items-center justify-center">
                        <svg class="w-4 h-4 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"/></svg>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-900 dark:text-gray-100">Social Media Links</h3>
                        <p class="text-xs text-gray-500 dark:text-slate-400">Shown in the public website footer</p>
                    </div>
                </div>
                <div class="p-6">
                    <form method="POST" action="{{ route('admin.settings.general') }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="app_name"        value="{{ \App\Models\Setting::get('app_name','VerifyOwners') }}">
                        <input type="hidden" name="app_email"       value="{{ \App\Models\Setting::get('app_email') }}">
                        <input type="hidden" name="app_phone"       value="{{ \App\Models\Setting::get('app_phone') }}">
                        <input type="hidden" name="app_address"     value="{{ \App\Models\Setting::get('app_address') }}">
                        <input type="hidden" name="app_description" value="{{ \App\Models\Setting::get('app_description') }}">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach([
                                ['key'=>'social_facebook',  'label'=>'Facebook',  'ph'=>'https://facebook.com/verifyowners'],
                                ['key'=>'social_twitter',   'label'=>'Twitter/X', 'ph'=>'https://x.com/verifyowners'],
                                ['key'=>'social_instagram', 'label'=>'Instagram', 'ph'=>'https://instagram.com/verifyowners'],
                                ['key'=>'social_linkedin',  'label'=>'LinkedIn',  'ph'=>'https://linkedin.com/company/verifyowners'],
                                ['key'=>'social_youtube',   'label'=>'YouTube',   'ph'=>'https://youtube.com/@verifyowners'],
                                ['key'=>'social_whatsapp',  'label'=>'WhatsApp',  'ph'=>'https://wa.me/2348000000000'],
                            ] as $social)
                            <div>
                                <label class="form-label text-xs">{{ $social['label'] }}</label>
                                <input type="url" name="{{ $social['key'] }}" value="{{ \App\Models\Setting::get($social['key']) }}"
                                       class="form-input text-sm" placeholder="{{ $social['ph'] }}">
                            </div>
                            @endforeach
                        </div>
                        <div class="flex justify-end pt-2">
                            <button type="submit" class="btn-primary btn-sm">Save Social Links</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- ── PAYMENTS ─────────────────────────────────────────────────────────────── --}}
    <div class="tab-panel {{ $activeTab === 'payments' ? '' : 'hidden' }}" id="panel-payments">
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-700 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-700 flex items-center gap-3">
                <div class="w-8 h-8 bg-blue-100 dark:bg-blue-900/30 rounded-lg flex items-center justify-center">
                    <svg class="w-4 h-4 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-gray-100">Payment Gateways</h3>
                    <p class="text-xs text-gray-500 dark:text-slate-400">Enable and configure payment providers</p>
                </div>
            </div>
            <div class="p-6">
                <form method="POST" action="{{ route('admin.settings.payments') }}" class="space-y-4">
                    @csrf
                    @foreach([
                        ['id'=>'paystack',    'name'=>'Paystack',    'desc'=>'Nigeria & Africa · Recommended', 'color'=>'blue',
                         'badge'=>'🇳🇬',
                         'fields'=>[['key'=>'paystack_public_key','label'=>'Public Key','ph'=>'pk_live_...'],['key'=>'paystack_secret_key','label'=>'Secret Key','ph'=>'sk_live_...']]],
                        ['id'=>'flutterwave', 'name'=>'Flutterwave', 'desc'=>'Pan-Africa payments', 'color'=>'amber',
                         'badge'=>'🌍',
                         'fields'=>[['key'=>'flutterwave_public_key','label'=>'Public Key','ph'=>'FLWPUBK-...'],['key'=>'flutterwave_secret_key','label'=>'Secret Key','ph'=>'FLWSECK-...']]],
                        ['id'=>'stripe',      'name'=>'Stripe',      'desc'=>'International card payments', 'color'=>'purple',
                         'badge'=>'💳',
                         'fields'=>[['key'=>'stripe_key','label'=>'Publishable Key','ph'=>'pk_live_...'],['key'=>'stripe_secret','label'=>'Secret Key','ph'=>'sk_live_...']]],
                    ] as $gw)
                    @php $enabled = \App\Models\Setting::get("{$gw['id']}_enabled"); @endphp
                    <div class="rounded-xl border {{ $enabled ? 'border-blue-200 bg-blue-50/50 dark:border-blue-800 dark:bg-blue-900/10' : 'border-gray-200 dark:border-slate-600' }} overflow-hidden">
                        <div class="flex items-center justify-between px-4 py-3">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 bg-white dark:bg-slate-700 rounded-lg flex items-center justify-center text-lg shadow-sm border border-gray-100 dark:border-slate-600">{{ $gw['badge'] }}</div>
                                <div>
                                    <div class="font-semibold text-sm text-gray-900 dark:text-gray-100 flex items-center gap-2">
                                        {{ $gw['name'] }}
                                        @if($enabled)
                                        <span class="text-xs bg-green-100 dark:bg-green-900/40 text-green-700 dark:text-green-400 font-medium px-1.5 py-0.5 rounded-full">Active</span>
                                        @endif
                                    </div>
                                    <div class="text-xs text-gray-500 dark:text-slate-400">{{ $gw['desc'] }}</div>
                                </div>
                            </div>
                            <label class="relative cursor-pointer flex-shrink-0">
                                <input type="checkbox" name="{{ $gw['id'] }}_enabled" value="1"
                                    class="sr-only peer gateway-toggle" data-target="{{ $gw['id'] }}-keys"
                                    {{ $enabled ? 'checked' : '' }}>
                                <div class="w-11 h-6 bg-gray-200 rounded-full peer peer-checked:bg-blue-600 after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full"></div>
                            </label>
                        </div>
                        <div id="{{ $gw['id'] }}-keys" class="{{ $enabled ? '' : 'hidden' }} px-4 pb-4 border-t border-gray-100 dark:border-slate-700 pt-4">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                @foreach($gw['fields'] as $field)
                                <div>
                                    <label class="form-label text-xs">{{ $field['label'] }}</label>
                                    <input type="text" name="{{ $field['key'] }}"
                                        value="{{ \App\Models\Setting::get($field['key']) }}"
                                        class="form-input font-mono text-xs" placeholder="{{ $field['ph'] }}">
                                </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    @endforeach

                    {{-- Bank Transfer --}}
                    @php $btEnabled = \App\Models\Setting::get('bank_transfer_enabled'); @endphp
                    <div class="rounded-xl border {{ $btEnabled ? 'border-green-200 bg-green-50/50 dark:border-green-800 dark:bg-green-900/10' : 'border-gray-200 dark:border-slate-600' }} overflow-hidden">
                        <div class="flex items-center justify-between px-4 py-3">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 bg-white dark:bg-slate-700 rounded-lg flex items-center justify-center text-lg shadow-sm border border-gray-100 dark:border-slate-600">🏦</div>
                                <div>
                                    <div class="font-semibold text-sm text-gray-900 dark:text-gray-100 flex items-center gap-2">
                                        Bank Transfer
                                        @if($btEnabled)
                                        <span class="text-xs bg-green-100 dark:bg-green-900/40 text-green-700 dark:text-green-400 font-medium px-1.5 py-0.5 rounded-full">Active</span>
                                        @endif
                                    </div>
                                    <div class="text-xs text-gray-500 dark:text-slate-400">Manual transfer — admin verifies before crediting</div>
                                </div>
                            </div>
                            <label class="relative cursor-pointer flex-shrink-0">
                                <input type="checkbox" name="bank_transfer_enabled" value="1"
                                    class="sr-only peer gateway-toggle" data-target="bank-transfer-keys"
                                    {{ $btEnabled ? 'checked' : '' }}>
                                <div class="w-11 h-6 bg-gray-200 rounded-full peer peer-checked:bg-green-600 after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full"></div>
                            </label>
                        </div>
                        <div id="bank-transfer-keys" class="{{ $btEnabled ? '' : 'hidden' }} px-4 pb-4 border-t border-gray-100 dark:border-slate-700 pt-4 space-y-3">
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                <div>
                                    <label class="form-label text-xs">Bank Name</label>
                                    <input type="text" name="bank_name" value="{{ \App\Models\Setting::get('bank_name') }}" class="form-input" placeholder="First Bank of Nigeria">
                                </div>
                                <div>
                                    <label class="form-label text-xs">Account Number</label>
                                    <input type="text" name="bank_account_number" value="{{ \App\Models\Setting::get('bank_account_number') }}" class="form-input font-mono" placeholder="0123456789">
                                </div>
                                <div>
                                    <label class="form-label text-xs">Account Name</label>
                                    <input type="text" name="bank_account_name" value="{{ \App\Models\Setting::get('bank_account_name') }}" class="form-input" placeholder="VerifyOwners Ltd">
                                </div>
                            </div>
                            <div>
                                <label class="form-label text-xs">Transfer Instructions <span class="text-gray-400 font-normal">(shown to users)</span></label>
                                <textarea name="bank_transfer_instructions" rows="2" class="form-input" placeholder="Use your name as narration. Allow 24 hours for wallet credit.">{{ \App\Models\Setting::get('bank_transfer_instructions') }}</textarea>
                            </div>
                            <a href="{{ route('admin.bank-transfers.index') }}" class="inline-flex items-center gap-1.5 text-sm text-green-700 dark:text-green-400 font-medium hover:underline">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                                View pending transfers →
                            </a>
                        </div>
                    </div>

                    <div class="flex justify-end pt-2">
                        <button type="submit" class="btn-primary">Save Payment Settings</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ── SMTP ─────────────────────────────────────────────────────────────────── --}}
    <div class="tab-panel {{ $activeTab === 'smtp' ? '' : 'hidden' }}" id="panel-smtp">
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-700 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-700 flex items-center gap-3">
                <div class="w-8 h-8 bg-teal-100 dark:bg-teal-900/30 rounded-lg flex items-center justify-center">
                    <svg class="w-4 h-4 text-teal-600 dark:text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-gray-100">Email / SMTP</h3>
                    <p class="text-xs text-gray-500 dark:text-slate-400">Outgoing mail server configuration</p>
                </div>
            </div>
            <div class="p-6">
                <form method="POST" action="{{ route('admin.settings.smtp') }}" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="form-label">SMTP Host</label>
                            <input type="text" name="mail_host" value="{{ \App\Models\Setting::get('mail_host','smtp.gmail.com') }}" class="form-input">
                        </div>
                        <div>
                            <label class="form-label">Port</label>
                            <input type="number" name="mail_port" value="{{ \App\Models\Setting::get('mail_port','587') }}" class="form-input">
                        </div>
                        <div>
                            <label class="form-label">Username</label>
                            <input type="text" name="mail_username" value="{{ \App\Models\Setting::get('mail_username') }}" class="form-input" placeholder="your@gmail.com">
                        </div>
                        <div>
                            <label class="form-label">Password</label>
                            <input type="password" name="mail_password" class="form-input" placeholder="Leave blank to keep current">
                        </div>
                        <div>
                            <label class="form-label">Encryption</label>
                            <select name="mail_encryption" class="form-select">
                                <option value="tls" {{ \App\Models\Setting::get('mail_encryption') === 'tls' ? 'selected' : '' }}>TLS</option>
                                <option value="ssl" {{ \App\Models\Setting::get('mail_encryption') === 'ssl' ? 'selected' : '' }}>SSL</option>
                                <option value=""   {{ \App\Models\Setting::get('mail_encryption') === '' ? 'selected' : '' }}>None</option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label">From Address</label>
                            <input type="email" name="mail_from_address" value="{{ \App\Models\Setting::get('mail_from_address','noreply@verifyowners.com') }}" class="form-input">
                        </div>
                        <div class="md:col-span-2">
                            <label class="form-label">From Name</label>
                            <input type="text" name="mail_from_name" value="{{ \App\Models\Setting::get('mail_from_name','VerifyOwners') }}" class="form-input">
                        </div>
                    </div>
                    <div class="flex justify-end pt-2">
                        <button type="submit" class="btn-primary">Save SMTP Settings</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ── CAPTCHA ───────────────────────────────────────────────────────────────── --}}
    <div class="tab-panel {{ $activeTab === 'captcha' ? '' : 'hidden' }}" id="panel-captcha">
        @php $currentDriver = \App\Models\Setting::get('captcha_driver', 'none') ?? 'none'; @endphp
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-700 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-700 flex items-center gap-3">
                <div class="w-8 h-8 bg-green-100 dark:bg-green-900/30 rounded-lg flex items-center justify-center">
                    <svg class="w-4 h-4 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-gray-100">Captcha & Bot Protection</h3>
                    <p class="text-xs text-gray-500 dark:text-slate-400">Protect registration and login from bots</p>
                </div>
            </div>
            <div class="p-6">
                <form method="POST" action="{{ route('admin.settings.captcha') }}" class="space-y-6">
                    @csrf

                    {{-- Driver selector --}}
                    <div>
                        <label class="form-label mb-3">Captcha Provider</label>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            @foreach([
                                ['value'=>'none',      'label'=>'Disabled',    'desc'=>'No captcha verification', 'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>'],
                                ['value'=>'hcaptcha',  'label'=>'hCaptcha',    'desc'=>'Privacy-friendly · hcaptcha.com', 'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>'],
                                ['value'=>'recaptcha', 'label'=>'reCAPTCHA v2','desc'=>'By Google · recaptcha.google.com', 'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>'],
                            ] as $driver)
                            <label class="captcha-driver-card cursor-pointer rounded-xl border-2 p-4 transition-all
                                {{ $currentDriver === $driver['value']
                                    ? 'border-blue-500 bg-blue-50 dark:bg-blue-900/20 dark:border-blue-500'
                                    : 'border-gray-200 dark:border-slate-600 hover:border-blue-300 dark:hover:border-blue-600' }}">
                                <input type="radio" name="captcha_driver" value="{{ $driver['value'] }}"
                                    class="sr-only captcha-radio"
                                    {{ $currentDriver === $driver['value'] ? 'checked' : '' }}
                                    onchange="toggleCaptchaFields()">
                                <div class="flex items-start gap-3">
                                    <div class="w-9 h-9 rounded-lg flex items-center justify-center flex-shrink-0
                                        {{ $currentDriver === $driver['value'] ? 'bg-blue-100 dark:bg-blue-900/50' : 'bg-gray-100 dark:bg-slate-700' }}">
                                        <svg class="w-5 h-5 {{ $currentDriver === $driver['value'] ? 'text-blue-600 dark:text-blue-400' : 'text-gray-400 dark:text-slate-400' }}"
                                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            {!! $driver['icon'] !!}
                                        </svg>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="font-semibold text-sm text-gray-900 dark:text-gray-100">{{ $driver['label'] }}</div>
                                        <div class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">{{ $driver['desc'] }}</div>
                                    </div>
                                </div>
                            </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- hCaptcha keys --}}
                    <div id="hcaptcha-fields" class="{{ $currentDriver === 'hcaptcha' ? '' : 'hidden' }} space-y-4 p-4 bg-gray-50 dark:bg-slate-700/50 rounded-xl border border-gray-200 dark:border-slate-600">
                        <div class="flex items-center gap-2 mb-1">
                            <span class="text-sm font-semibold text-gray-800 dark:text-gray-200">hCaptcha Configuration</span>
                            <a href="https://www.hcaptcha.com/" target="_blank" rel="noopener" class="text-xs text-blue-600 hover:underline">Get keys →</a>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="form-label text-xs">Site Key <span class="text-gray-400 font-normal">(public)</span></label>
                                <input type="text" name="hcaptcha_site_key"
                                    value="{{ \App\Models\Setting::get('hcaptcha_site_key') }}"
                                    class="form-input font-mono text-xs" placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx">
                            </div>
                            <div>
                                <label class="form-label text-xs">Secret Key <span class="text-gray-400 font-normal">(stored encrypted)</span></label>
                                <input type="password" name="hcaptcha_secret_key"
                                    class="form-input font-mono text-xs"
                                    placeholder="{{ \App\Models\Setting::get('hcaptcha_site_key') ? '••••••••••••••• (saved — leave blank to keep)' : 'ES_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx' }}">
                            </div>
                        </div>
                    </div>

                    {{-- reCAPTCHA keys --}}
                    <div id="recaptcha-fields" class="{{ $currentDriver === 'recaptcha' ? '' : 'hidden' }} space-y-4 p-4 bg-gray-50 dark:bg-slate-700/50 rounded-xl border border-gray-200 dark:border-slate-600">
                        <div class="flex items-center gap-2 mb-1">
                            <span class="text-sm font-semibold text-gray-800 dark:text-gray-200">reCAPTCHA v2 Configuration</span>
                            <a href="https://www.google.com/recaptcha/admin" target="_blank" rel="noopener" class="text-xs text-blue-600 hover:underline">Get keys →</a>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="form-label text-xs">Site Key <span class="text-gray-400 font-normal">(public)</span></label>
                                <input type="text" name="recaptcha_site_key"
                                    value="{{ \App\Models\Setting::get('recaptcha_site_key') }}"
                                    class="form-input font-mono text-xs" placeholder="6Lcxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx">
                            </div>
                            <div>
                                <label class="form-label text-xs">Secret Key <span class="text-gray-400 font-normal">(stored encrypted)</span></label>
                                <input type="password" name="recaptcha_secret_key"
                                    class="form-input font-mono text-xs"
                                    placeholder="{{ \App\Models\Setting::get('recaptcha_site_key') ? '••••••••••••••• (saved — leave blank to keep)' : '6Lcxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx' }}">
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end pt-2">
                        <button type="submit" class="btn-primary">Save Captcha Settings</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ── SMS NOTIFICATIONS ───────────────────────────────────────────────────── --}}
    <div class="tab-panel {{ $activeTab === 'sms' ? '' : 'hidden' }}" id="panel-sms">
        @php $currentSmsProvider = \App\Models\Setting::get('sms_provider', 'none') ?? 'none'; @endphp
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-700 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-700 flex items-center gap-3">
                <div class="w-8 h-8 bg-purple-100 dark:bg-purple-900/30 rounded-lg flex items-center justify-center">
                    <svg class="w-4 h-4 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-gray-100">SMS Notifications</h3>
                    <p class="text-xs text-gray-500 dark:text-slate-400">Deliver KYC, transfer and verification alerts by text message (powered by the user's SMS preference)</p>
                </div>
            </div>
            <div class="p-6">
                <form method="POST" action="{{ route('admin.settings.sms') }}" class="space-y-6">
                    @csrf

                    {{-- Provider selector --}}
                    <div>
                        <label class="form-label mb-3">SMS Provider</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach([
                                ['value'=>'none',   'label'=>'Disabled',     'desc'=>'No SMS messages are sent', 'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>'],
                                ['value'=>'termii', 'label'=>'Termii',       'desc'=>'Nigeria-first SMS · termii.com', 'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>'],
                            ] as $provider)
                            <label class="sms-provider-card cursor-pointer rounded-xl border-2 p-4 transition-all
                                {{ $currentSmsProvider === $provider['value']
                                    ? 'border-blue-500 bg-blue-50 dark:bg-blue-900/20 dark:border-blue-500'
                                    : 'border-gray-200 dark:border-slate-600 hover:border-blue-300 dark:hover:border-blue-600' }}">
                                <input type="radio" name="sms_provider" value="{{ $provider['value'] }}"
                                    class="sr-only sms-provider-radio"
                                    {{ $currentSmsProvider === $provider['value'] ? 'checked' : '' }}
                                    onchange="toggleSmsFields()">
                                <div class="flex items-start gap-3">
                                    <div class="w-9 h-9 bg-gray-100 dark:bg-slate-700 rounded-lg flex items-center justify-center flex-shrink-0">
                                        <svg class="w-4 h-4 text-gray-600 dark:text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">{!! $provider['icon'] !!}</svg>
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $provider['label'] }}</p>
                                        <p class="text-xs text-gray-500 dark:text-slate-400">{{ $provider['desc'] }}</p>
                                    </div>
                                </div>
                            </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- Termii credentials --}}
                    <div id="termii-fields" class="{{ $currentSmsProvider === 'termii' ? '' : 'hidden' }} space-y-4 p-4 bg-gray-50 dark:bg-slate-700/50 rounded-xl border border-gray-200 dark:border-slate-600">
                        <div class="flex items-center gap-2 mb-1">
                            <span class="text-sm font-semibold text-gray-800 dark:text-gray-200">Termii Configuration</span>
                            <a href="https://termii.com/" target="_blank" rel="noopener" class="text-xs text-blue-600 hover:underline">Get an API key →</a>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="form-label text-xs">Sender ID <span class="text-gray-400 font-normal">(max 11 chars)</span></label>
                                <input type="text" name="termii_sender_id"
                                    value="{{ \App\Models\Setting::get('termii_sender_id') }}"
                                    class="form-input" maxlength="11" placeholder="VerifyOwners">
                            </div>
                            <div>
                                <label class="form-label text-xs">API Key <span class="text-gray-400 font-normal">(stored encrypted)</span></label>
                                <input type="password" name="termii_api_key"
                                    class="form-input font-mono text-xs"
                                    placeholder="{{ \App\Models\Setting::getEncrypted('termii_api_key') !== '' ? '••••••••••••••• (saved — leave blank to keep)' : 'TL_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx' }}">
                            </div>
                        </div>
                        <p class="text-xs text-gray-500 dark:text-slate-400">
                            Messages are only sent to users who opted into SMS for that notification type and have a phone number on their account.
                        </p>
                    </div>

                    <div class="flex justify-end pt-2">
                        <button type="submit" class="btn-primary">Save SMS Settings</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ── PRICING PLANS ────────────────────────────────────────────────────────── --}}
    <div class="tab-panel {{ $activeTab === 'pricing' ? '' : 'hidden' }}" id="panel-pricing">
        @php $plans = \App\Models\SubscriptionPlan::orderBy('sort_order')->get(); @endphp
        <div class="space-y-4">
            @foreach($plans as $plan)
            <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border dark:border-slate-700 overflow-hidden {{ !$plan->is_active ? 'opacity-60' : '' }}
                {{ (float) $plan->price === 0.0 ? 'border-green-200 dark:border-green-800' : 'border-gray-100' }}">
                <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-700 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center text-base font-bold
                            {{ (float) $plan->price === 0.0 ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400' : 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400' }}">
                            {{ substr($plan->name, 0, 1) }}
                        </div>
                        <div>
                            <div class="font-semibold text-gray-900 dark:text-gray-100 flex items-center gap-2">
                                {{ $plan->name }} Plan
                                @if($plan->is_active)
                                <span class="text-xs bg-green-100 dark:bg-green-900/40 text-green-700 dark:text-green-400 font-medium px-1.5 py-0.5 rounded-full">Active</span>
                                @else
                                <span class="text-xs bg-gray-100 dark:bg-slate-700 text-gray-500 dark:text-slate-400 font-medium px-1.5 py-0.5 rounded-full">Inactive</span>
                                @endif
                            </div>
                            <div class="text-xs text-gray-500 dark:text-slate-400">
                                @if((float) $plan->price === 0.0)
                                    Free · {{ $plan->duration_days }}-day access
                                @else
                                    ₦{{ number_format($plan->price) }} · {{ $plan->duration_days }}-day plan
                                @endif
                            </div>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('admin.plans.toggle', $plan) }}">
                        @csrf
                        <button type="submit" class="{{ $plan->is_active ? 'btn-danger' : 'btn-success' }} btn-sm">
                            {{ $plan->is_active ? 'Deactivate' : 'Activate' }}
                        </button>
                    </form>
                </div>
                <div class="p-6">
                    <form method="POST" action="{{ route('admin.plans.update', $plan) }}" class="space-y-4">
                        @csrf @method('PUT')
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="form-label text-xs">Plan Name</label>
                                <input type="text" name="name" value="{{ $plan->name }}" required class="form-input">
                            </div>
                            <div>
                                <label class="form-label text-xs">Price (₦) <span class="text-gray-400">0 = free</span></label>
                                <input type="number" name="price" value="{{ $plan->price }}" min="0" step="100" required class="form-input">
                            </div>
                            <div>
                                <label class="form-label text-xs">Duration (days)</label>
                                <input type="number" name="duration_days" value="{{ $plan->duration_days }}" min="1" required class="form-input">
                            </div>
                            <div>
                                <label class="form-label text-xs">Asset Limit <span class="text-gray-400">999 = unlimited</span></label>
                                <input type="number" name="asset_limit" value="{{ $plan->asset_limit }}" min="1" required class="form-input">
                            </div>
                            <div>
                                <label class="form-label text-xs">Transfers/Month <span class="text-gray-400">999 = unlimited</span></label>
                                <input type="number" name="transfer_limit" value="{{ $plan->transfer_limit }}" min="0" required class="form-input">
                            </div>
                            <div class="flex items-end">
                                <label class="flex items-center gap-2 cursor-pointer pb-2">
                                    <input type="checkbox" name="priority_verification" value="1"
                                           class="w-4 h-4 text-blue-600 rounded"
                                           {{ $plan->priority_verification ? 'checked' : '' }}>
                                    <span class="text-sm text-gray-700 dark:text-gray-300">Priority Verification</span>
                                </label>
                            </div>
                            <div class="md:col-span-2">
                                <label class="form-label text-xs">Description</label>
                                <input type="text" name="description" value="{{ $plan->description }}" class="form-input">
                            </div>
                            <div class="md:col-span-3">
                                <label class="form-label text-xs">Features <span class="text-gray-400">(one per line)</span></label>
                                <textarea name="features" rows="4" class="form-input font-mono text-xs">{{ implode("\n", $plan->features ?? []) }}</textarea>
                            </div>
                        </div>
                        <div class="flex justify-end">
                            <button type="submit" class="btn-primary btn-sm">Update {{ $plan->name }} Plan</button>
                        </div>
                    </form>
                </div>
            </div>
            @endforeach
        </div>
    </div>

    {{-- ── USER ROLES ───────────────────────────────────────────────────────────── --}}
    <div class="tab-panel {{ $activeTab === 'roles' ? '' : 'hidden' }}" id="panel-roles">
        <div class="space-y-4">
            <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-700 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-700 flex items-center gap-3">
                    <div class="w-8 h-8 bg-violet-100 dark:bg-violet-900/30 rounded-lg flex items-center justify-center">
                        <svg class="w-4 h-4 text-violet-600 dark:text-violet-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-900 dark:text-gray-100">Create New Role</h3>
                        <p class="text-xs text-gray-500 dark:text-slate-400">Define custom roles with granular permissions</p>
                    </div>
                </div>
                <div class="p-6">
                    <form method="POST" action="{{ route('admin.roles.store') }}" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="form-label">Role Name <span class="text-red-500">*</span></label>
                                <input type="text" name="name" required class="form-input" placeholder="e.g. Compliance Officer">
                            </div>
                            <div>
                                <label class="form-label">Description</label>
                                <input type="text" name="description" class="form-input" placeholder="Brief description">
                            </div>
                        </div>
                        <div>
                            <label class="form-label">Permissions</label>
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 mt-1 p-4 bg-gray-50 dark:bg-slate-700/50 rounded-xl">
                                @foreach(['view_assets','manage_assets','verify_assets','view_users','manage_users','view_transfers','approve_transfers','view_reports','manage_settings'] as $perm)
                                <label class="flex items-center gap-2 text-sm cursor-pointer">
                                    <input type="checkbox" name="permissions[]" value="{{ $perm }}" class="w-4 h-4 text-blue-600 rounded border-gray-300">
                                    <span class="text-gray-700 dark:text-gray-300">{{ str_replace('_',' ',ucfirst($perm)) }}</span>
                                </label>
                                @endforeach
                            </div>
                        </div>
                        <div class="flex justify-end">
                            <button type="submit" class="btn-primary btn-sm">Create Role</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-700 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-700">
                    <h3 class="font-semibold text-gray-900 dark:text-gray-100">Existing Roles</h3>
                </div>
                @php $roles = \App\Models\Role::withCount('users')->latest()->get(); @endphp
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Role</th>
                                <th>Permissions</th>
                                <th>Users</th>
                                <th>Type</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($roles as $role)
                            <tr>
                                <td>
                                    <div class="font-medium text-gray-900 dark:text-gray-100">{{ $role->name }}</div>
                                    @if($role->description)<div class="text-xs text-gray-400">{{ $role->description }}</div>@endif
                                </td>
                                <td>
                                    @if($role->permissions && count($role->permissions))
                                    <div class="flex flex-wrap gap-1">
                                        @foreach(array_slice($role->permissions,0,3) as $p)
                                        <span class="badge badge-blue text-xs">{{ str_replace('_',' ',ucfirst($p)) }}</span>
                                        @endforeach
                                        @if(count($role->permissions)>3)<span class="badge badge-gray text-xs">+{{ count($role->permissions)-3 }}</span>@endif
                                    </div>
                                    @else<span class="text-xs text-gray-400 italic">None</span>@endif
                                </td>
                                <td class="text-sm text-gray-700 dark:text-gray-300">{{ $role->users_count }}</td>
                                <td><span class="badge {{ $role->is_system ? 'badge-blue' : 'badge-gray' }}">{{ $role->is_system ? 'System' : 'Custom' }}</span></td>
                                <td>
                                    @if(!$role->is_system)
                                    <div class="flex gap-2">
                                        <button type="button"
                                            data-id="{{ $role->id }}"
                                            data-name="{{ $role->name }}"
                                            data-description="{{ $role->description ?? '' }}"
                                            data-permissions="{{ json_encode($role->permissions ?? []) }}"
                                            onclick="openEditRole(this.dataset.id, this.dataset.name, this.dataset.description, JSON.parse(this.dataset.permissions || '[]'))"
                                            class="btn-secondary btn-sm">Edit</button>
                                        <form method="POST" action="{{ route('admin.roles.destroy',$role) }}" onsubmit="return confirm('Delete this role?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn-danger btn-sm">Delete</button>
                                        </form>
                                    </div>
                                    @else<span class="text-xs text-gray-400 italic">Protected</span>@endif
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="5" class="text-center py-8 text-gray-400">No roles defined.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

</div>

{{-- Edit Role Modal --}}
<div id="edit-role-modal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-2xl w-full max-w-lg">
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 dark:border-slate-700">
            <h3 class="font-bold text-gray-900 dark:text-gray-100">Edit Role</h3>
            <button onclick="closeEditRole()" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <form id="edit-role-form" method="POST" class="p-6 space-y-4">
            @csrf @method('PUT')
            <div class="grid grid-cols-1 gap-4">
                <div><label class="form-label">Role Name</label><input type="text" id="edit-role-name" name="name" required class="form-input"></div>
                <div><label class="form-label">Description</label><input type="text" id="edit-role-description" name="description" class="form-input"></div>
            </div>
            <div>
                <label class="form-label">Permissions</label>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 mt-1 p-4 bg-gray-50 dark:bg-slate-700/50 rounded-xl">
                    @foreach(['view_assets','manage_assets','verify_assets','view_users','manage_users','view_transfers','approve_transfers','view_reports','manage_settings'] as $perm)
                    <label class="flex items-center gap-2 text-sm cursor-pointer">
                        <input type="checkbox" name="permissions[]" value="{{ $perm }}" class="edit-perm-check w-4 h-4 text-blue-600 rounded border-gray-300">
                        <span class="text-gray-700 dark:text-gray-300">{{ str_replace('_',' ',ucfirst($perm)) }}</span>
                    </label>
                    @endforeach
                </div>
            </div>
            <div class="flex gap-3">
                <button type="submit" class="btn-primary flex-1 justify-center">Save Changes</button>
                <button type="button" onclick="closeEditRole()" class="btn-secondary">Cancel</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
// Tab switching
const tabBtns = document.querySelectorAll('.tab-btn');
tabBtns.forEach(btn => {
    btn.addEventListener('click', () => {
        const target = btn.dataset.tab;
        tabBtns.forEach(b => {
            const isActive = b.dataset.tab === target;
            b.classList.toggle('bg-blue-600', isActive);
            b.classList.toggle('text-white', isActive);
            b.classList.toggle('shadow-sm', isActive);
            b.classList.toggle('text-gray-500', !isActive);
            b.classList.toggle('hover:bg-gray-50', !isActive);
            b.classList.toggle('hover:text-gray-800', !isActive);
        });
        document.querySelectorAll('.tab-panel').forEach(p =>
            p.classList.toggle('hidden', !p.id.endsWith(target))
        );
    });
});

// Gateway toggles
document.querySelectorAll('.gateway-toggle').forEach(t => {
    t.addEventListener('change', () => {
        document.getElementById(t.dataset.target)?.classList.toggle('hidden', !t.checked);
    });
});

// Captcha driver card selection
function toggleCaptchaFields() {
    const selected = document.querySelector('input[name="captcha_driver"]:checked')?.value ?? 'none';
    document.getElementById('hcaptcha-fields')?.classList.toggle('hidden', selected !== 'hcaptcha');
    document.getElementById('recaptcha-fields')?.classList.toggle('hidden', selected !== 'recaptcha');

    // Update card visual state
    document.querySelectorAll('.captcha-driver-card').forEach(card => {
        const radio = card.querySelector('input[type="radio"]');
        const isActive = radio.checked;
        card.classList.toggle('border-blue-500', isActive);
        card.classList.toggle('bg-blue-50', isActive);
        card.classList.toggle('dark:bg-blue-900/20', isActive);
        card.classList.toggle('dark:border-blue-500', isActive);
        card.classList.toggle('border-gray-200', !isActive);
        card.classList.toggle('dark:border-slate-600', !isActive);
    });
}

// Captcha card click targets the radio
document.querySelectorAll('.captcha-driver-card').forEach(card => {
    card.addEventListener('click', () => {
        card.querySelector('input[type="radio"]').checked = true;
        toggleCaptchaFields();
    });
});

function toggleSmsFields() {
    const selected = document.querySelector('input[name="sms_provider"]:checked')?.value ?? 'none';
    document.getElementById('termii-fields')?.classList.toggle('hidden', selected !== 'termii');

    // Update card visual state
    document.querySelectorAll('.sms-provider-card').forEach(card => {
        const radio = card.querySelector('input[type="radio"]');
        const isActive = radio.checked;
        card.classList.toggle('border-blue-500', isActive);
        card.classList.toggle('bg-blue-50', isActive);
        card.classList.toggle('dark:bg-blue-900/20', isActive);
        card.classList.toggle('dark:border-blue-500', isActive);
        card.classList.toggle('border-gray-200', !isActive);
        card.classList.toggle('dark:border-slate-600', !isActive);
    });
}

// SMS card click targets the radio
document.querySelectorAll('.sms-provider-card').forEach(card => {
    card.addEventListener('click', () => {
        card.querySelector('input[type="radio"]').checked = true;
        toggleSmsFields();
    });
});

// Edit role modal
function openEditRole(id, name, desc, perms) {
    document.getElementById('edit-role-form').action = `/admin/roles/${id}`;
    document.getElementById('edit-role-name').value = name;
    document.getElementById('edit-role-description').value = desc;
    document.querySelectorAll('.edit-perm-check').forEach(cb => { cb.checked = perms.includes(cb.value); });
    document.getElementById('edit-role-modal').classList.remove('hidden');
}
function closeEditRole() {
    document.getElementById('edit-role-modal').classList.add('hidden');
}
</script>
@endpush
@endsection
