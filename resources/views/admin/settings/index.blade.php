@extends('layouts.admin')
@section('title', 'Platform Settings')
@section('page-title', 'Platform Settings')

@section('content')
@php $activeTab = session('active_tab', 'general'); @endphp

<div class="max-w-4xl mx-auto">
    {{-- Tab bar --}}
    <div class="flex gap-1 bg-gray-100 p-1 rounded-xl mb-6 overflow-x-auto">
        @foreach([
            ['id'=>'general',  'icon'=>'⚙️',  'label'=>'General'],
            ['id'=>'payments', 'icon'=>'💳',  'label'=>'Payment Gateways'],
            ['id'=>'social',   'icon'=>'🔐',  'label'=>'Social Login'],
            ['id'=>'smtp',     'icon'=>'📧',  'label'=>'Email / SMTP'],
            ['id'=>'pricing',  'icon'=>'💰',  'label'=>'Pricing Plans'],
            ['id'=>'roles',    'icon'=>'👥',  'label'=>'User Roles'],
        ] as $tab)
        <button type="button" data-tab="{{ $tab['id'] }}"
            class="tab-btn flex items-center gap-2 px-4 py-2.5 rounded-lg text-sm font-medium transition-all whitespace-nowrap flex-shrink-0
                {{ $activeTab === $tab['id'] ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-500 hover:text-gray-700' }}">
            <span>{{ $tab['icon'] }}</span> {{ $tab['label'] }}
        </button>
        @endforeach
    </div>

    {{-- ── GENERAL ── --}}
    <div class="tab-panel {{ $activeTab === 'general' ? '' : 'hidden' }}" id="panel-general">
        <div class="space-y-5">
            <div class="card">
                <div class="card-header"><h3 class="font-semibold text-gray-900">Site Identity</h3></div>
                <div class="card-body">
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

                        {{-- Logo + Favicon side by side --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 pt-2 border-t border-gray-100">
                            <div>
                                <label class="form-label">Site Logo <span class="text-gray-400 font-normal text-xs">PNG/JPG · max 2 MB</span></label>
                                @if(\App\Models\Setting::get('app_logo'))
                                <div class="mb-2">
                                    <img src="{{ asset('storage/'.\App\Models\Setting::get('app_logo')) }}" class="h-10 rounded border border-gray-200" alt="Logo">
                                </div>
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
                                <p class="text-xs text-gray-400 mt-1">Recommended: 32×32 or 64×64 PNG</p>
                            </div>
                        </div>

                        {{-- Certificate search fee --}}
                        <div class="pt-3 border-t border-gray-100">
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
                                <p class="text-xs text-gray-400">Set to 0 to make certificate search free for all users.</p>
                            </div>
                        </div>

                        <div class="pt-2 border-t border-gray-100">
                            <label class="flex items-center gap-3 cursor-pointer">
                                <div class="relative">
                                    <input type="checkbox" name="maintenance_mode" value="1" class="sr-only peer"
                                        {{ \App\Models\Setting::get('maintenance_mode') ? 'checked' : '' }}>
                                    <div class="w-10 h-6 bg-gray-200 rounded-full peer peer-checked:bg-red-500 after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full"></div>
                                </div>
                                <div>
                                    <div class="text-sm font-medium text-gray-900">Maintenance Mode</div>
                                    <div class="text-xs text-gray-500">Disable public access during updates</div>
                                </div>
                            </label>
                        </div>

                        <button type="submit" class="btn-primary">Save Site Identity</button>
                    </form>
                </div>
            </div>

            {{-- Social Media Links --}}
            <div class="card">
                <div class="card-header">
                    <h3 class="font-semibold text-gray-900">Social Media Links</h3>
                    <p class="text-xs text-gray-400">Shown in the public website footer</p>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.settings.general') }}" class="space-y-4">
                        @csrf
                        {{-- Hidden fields to preserve other settings --}}
                        <input type="hidden" name="app_name"        value="{{ \App\Models\Setting::get('app_name','VerifyOwners') }}">
                        <input type="hidden" name="app_email"       value="{{ \App\Models\Setting::get('app_email') }}">
                        <input type="hidden" name="app_phone"       value="{{ \App\Models\Setting::get('app_phone') }}">
                        <input type="hidden" name="app_address"     value="{{ \App\Models\Setting::get('app_address') }}">
                        <input type="hidden" name="app_description" value="{{ \App\Models\Setting::get('app_description') }}">

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach([
                                ['key'=>'social_facebook',  'label'=>'Facebook',  'ph'=>'https://facebook.com/verifyowners',  'icon'=>'📘'],
                                ['key'=>'social_twitter',   'label'=>'Twitter/X',  'ph'=>'https://x.com/verifyowners',        'icon'=>'🐦'],
                                ['key'=>'social_instagram', 'label'=>'Instagram', 'ph'=>'https://instagram.com/verifyowners', 'icon'=>'📸'],
                                ['key'=>'social_linkedin',  'label'=>'LinkedIn',  'ph'=>'https://linkedin.com/company/verifyowners','icon'=>'💼'],
                                ['key'=>'social_youtube',   'label'=>'YouTube',   'ph'=>'https://youtube.com/@verifyowners',  'icon'=>'▶️'],
                                ['key'=>'social_whatsapp',  'label'=>'WhatsApp',  'ph'=>'https://wa.me/2348000000000',        'icon'=>'💬'],
                            ] as $social)
                            <div>
                                <label class="form-label text-xs">{{ $social['icon'] }} {{ $social['label'] }}</label>
                                <input type="url" name="{{ $social['key'] }}"
                                       value="{{ \App\Models\Setting::get($social['key']) }}"
                                       class="form-input text-sm" placeholder="{{ $social['ph'] }}">
                            </div>
                            @endforeach
                        </div>
                        <button type="submit" class="btn-primary btn-sm">Save Social Links</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- ── PAYMENT GATEWAYS ── --}}
    <div class="tab-panel {{ $activeTab === 'payments' ? '' : 'hidden' }}" id="panel-payments">
        <form method="POST" action="{{ route('admin.settings.payments') }}" class="space-y-4">
            @csrf
            @foreach([
                ['id'=>'paystack',    'name'=>'Paystack',    'desc'=>'Nigeria & Africa (recommended)', 'color'=>'blue',
                 'fields'=>[['key'=>'paystack_public_key','label'=>'Public Key','ph'=>'pk_live_...'],['key'=>'paystack_secret_key','label'=>'Secret Key','ph'=>'sk_live_...']]],
                ['id'=>'flutterwave', 'name'=>'Flutterwave', 'desc'=>'Pan-Africa payments',            'color'=>'amber',
                 'fields'=>[['key'=>'flutterwave_public_key','label'=>'Public Key','ph'=>'FLWPUBK-...'],['key'=>'flutterwave_secret_key','label'=>'Secret Key','ph'=>'FLWSECK-...']]],
                ['id'=>'stripe',      'name'=>'Stripe',      'desc'=>'International card payments',   'color'=>'purple',
                 'fields'=>[['key'=>'stripe_key','label'=>'Publishable Key','ph'=>'pk_live_...'],['key'=>'stripe_secret','label'=>'Secret Key','ph'=>'sk_live_...']]],
            ] as $gw)
            @php $enabled = \App\Models\Setting::get("{$gw['id']}_enabled"); @endphp
            <div class="card">
                <div class="card-body">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-{{ $gw['color'] }}-100 rounded-xl flex items-center justify-center text-lg">
                                {{ $gw['id'] === 'paystack' ? '🇳🇬' : ($gw['id'] === 'flutterwave' ? '🌍' : '💳') }}
                            </div>
                            <div>
                                <div class="font-semibold text-gray-900">{{ $gw['name'] }}</div>
                                <div class="text-xs text-gray-500">{{ $gw['desc'] }}</div>
                            </div>
                        </div>
                        <label class="relative cursor-pointer">
                            <input type="checkbox" name="{{ $gw['id'] }}_enabled" value="1"
                                class="sr-only peer gateway-toggle" data-target="{{ $gw['id'] }}-keys"
                                {{ $enabled ? 'checked' : '' }}>
                            <div class="w-11 h-6 bg-gray-200 rounded-full peer peer-checked:bg-{{ $gw['color'] }}-600 after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full"></div>
                        </label>
                    </div>
                    <div id="{{ $gw['id'] }}-keys" class="{{ $enabled ? '' : 'hidden' }} mt-4 pt-4 border-t border-gray-100">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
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
            </div>
            @endforeach

            {{-- Bank Transfer --}}
            @php $btEnabled = \App\Models\Setting::get('bank_transfer_enabled'); @endphp
            <div class="card">
                <div class="card-body">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-green-100 rounded-xl flex items-center justify-center text-lg">🏦</div>
                            <div>
                                <div class="font-semibold text-gray-900">Bank Transfer</div>
                                <div class="text-xs text-gray-500">Manual bank transfer — admin verifies before crediting wallet</div>
                            </div>
                        </div>
                        <label class="relative cursor-pointer">
                            <input type="checkbox" name="bank_transfer_enabled" value="1"
                                class="sr-only peer gateway-toggle" data-target="bank-transfer-keys"
                                {{ $btEnabled ? 'checked' : '' }}>
                            <div class="w-11 h-6 bg-gray-200 rounded-full peer peer-checked:bg-green-600 after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full"></div>
                        </label>
                    </div>
                    <div id="bank-transfer-keys" class="{{ $btEnabled ? '' : 'hidden' }} mt-4 pt-4 border-t border-gray-100 space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="form-label text-xs">Bank Name</label>
                                <input type="text" name="bank_name" value="{{ \App\Models\Setting::get('bank_name') }}" class="form-input" placeholder="e.g. First Bank of Nigeria">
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
                            <textarea name="bank_transfer_instructions" rows="2" class="form-input" placeholder="e.g. Use your name as payment narration. Allow up to 24 hours for wallet credit after submission.">{{ \App\Models\Setting::get('bank_transfer_instructions') }}</textarea>
                        </div>
                        <a href="{{ route('admin.bank-transfers.index') }}" class="inline-flex items-center gap-2 text-sm text-green-700 font-medium hover:underline">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                            View pending bank transfers →
                        </a>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn-primary">Save Payment Settings</button>
        </form>
    </div>

    {{-- ── SOCIAL LOGIN ── --}}
    <div class="tab-panel {{ $activeTab === 'social' ? '' : 'hidden' }}" id="panel-social">
        <form method="POST" action="{{ route('admin.settings.social') }}" class="space-y-4">
            @csrf
            @foreach([
                ['id'=>'google',   'name'=>'Google',   'color'=>'red',
                 'fields'=>[['key'=>'google_client_id','label'=>'Client ID','ph'=>'123...apps.googleusercontent.com'],['key'=>'google_client_secret','label'=>'Client Secret','ph'=>'GOCSPX-...']]],
                ['id'=>'facebook', 'name'=>'Facebook', 'color'=>'blue',
                 'fields'=>[['key'=>'facebook_client_id','label'=>'App ID','ph'=>'1234567890'],['key'=>'facebook_client_secret','label'=>'App Secret','ph'=>'abc123...']]],
            ] as $provider)
            @php $enabled = \App\Models\Setting::get("{$provider['id']}_login_enabled"); @endphp
            <div class="card">
                <div class="card-body">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-{{ $provider['color'] }}-100 rounded-xl flex items-center justify-center text-lg">
                                {{ $provider['id'] === 'google' ? '🔵' : '📘' }}
                            </div>
                            <div>
                                <div class="font-semibold text-gray-900">{{ $provider['name'] }} Login</div>
                                <div class="text-xs text-gray-500">Allow users to sign in with {{ $provider['name'] }}</div>
                            </div>
                        </div>
                        <label class="relative cursor-pointer">
                            <input type="checkbox" name="{{ $provider['id'] }}_login_enabled" value="1"
                                class="sr-only peer gateway-toggle" data-target="{{ $provider['id'] }}-keys"
                                {{ $enabled ? 'checked' : '' }}>
                            <div class="w-11 h-6 bg-gray-200 rounded-full peer peer-checked:bg-{{ $provider['color'] }}-600 after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full"></div>
                        </label>
                    </div>
                    <div id="{{ $provider['id'] }}-keys" class="{{ $enabled ? '' : 'hidden' }} mt-4 pt-4 border-t border-gray-100">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach($provider['fields'] as $field)
                            <div>
                                <label class="form-label text-xs">{{ $field['label'] }}</label>
                                <input type="text" name="{{ $field['key'] }}"
                                    value="{{ \App\Models\Setting::get($field['key']) }}"
                                    class="form-input font-mono text-xs" placeholder="{{ $field['ph'] }}">
                            </div>
                            @endforeach
                        </div>
                        <p class="text-xs text-gray-400 mt-3">OAuth callback: <code class="bg-gray-100 px-1.5 py-0.5 rounded">{{ url('/auth/'.$provider['id'].'/callback') }}</code></p>
                    </div>
                </div>
            </div>
            @endforeach
            <button type="submit" class="btn-primary">Save Social Login Settings</button>
        </form>
    </div>

    {{-- ── SMTP ── --}}
    <div class="tab-panel {{ $activeTab === 'smtp' ? '' : 'hidden' }}" id="panel-smtp">
        <div class="card">
            <div class="card-header"><h3 class="font-semibold text-gray-900">Email / SMTP Settings</h3></div>
            <div class="card-body">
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
                    <button type="submit" class="btn-primary">Save SMTP Settings</button>
                </form>
            </div>
        </div>
    </div>

    {{-- ── PRICING PLANS ── --}}
    <div class="tab-panel {{ $activeTab === 'pricing' ? '' : 'hidden' }}" id="panel-pricing">
        @php $plans = \App\Models\SubscriptionPlan::orderBy('sort_order')->get(); @endphp
        <div class="space-y-5">
            @foreach($plans as $plan)
            <div class="card {{ !$plan->is_active ? 'opacity-60' : '' }}">
                <div class="card-header">
                    <div class="flex items-center gap-3">
                        <h3 class="font-semibold text-gray-900">{{ $plan->name }} Plan</h3>
                        @if(!$plan->is_active)
                        <span class="badge badge-gray text-xs">Inactive</span>
                        @else
                        <span class="badge badge-green text-xs">Active</span>
                        @endif
                    </div>
                    <div class="flex gap-2">
                        <form method="POST" action="{{ route('admin.plans.toggle', $plan) }}">
                            @csrf
                            <button type="submit" class="{{ $plan->is_active ? 'btn-danger' : 'btn-success' }} btn-sm">
                                {{ $plan->is_active ? 'Deactivate' : 'Activate' }}
                            </button>
                        </form>
                    </div>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.plans.update', $plan) }}" class="space-y-4">
                        @csrf @method('PUT')
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="form-label text-xs">Plan Name</label>
                                <input type="text" name="name" value="{{ $plan->name }}" required class="form-input">
                            </div>
                            <div>
                                <label class="form-label text-xs">Price (₦/month) <span class="text-gray-400">0 = free</span></label>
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
                                <label class="form-label text-xs">Transfer Limit/Month <span class="text-gray-400">999 = unlimited</span></label>
                                <input type="number" name="transfer_limit" value="{{ $plan->transfer_limit }}" min="0" required class="form-input">
                            </div>
                            <div class="flex items-end">
                                <label class="flex items-center gap-2 cursor-pointer pb-2">
                                    <input type="checkbox" name="priority_verification" value="1"
                                           class="w-4 h-4 text-blue-600 rounded"
                                           {{ $plan->priority_verification ? 'checked' : '' }}>
                                    <span class="text-sm text-gray-700">Priority Verification</span>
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
                        <button type="submit" class="btn-primary btn-sm">Update {{ $plan->name }} Plan</button>
                    </form>
                </div>
            </div>
            @endforeach
        </div>
    </div>

    {{-- ── ROLES ── --}}
    <div class="tab-panel {{ $activeTab === 'roles' ? '' : 'hidden' }}" id="panel-roles">
        <div class="space-y-4">
            <div class="card">
                <div class="card-header"><h3 class="font-semibold text-gray-900">Create New Role</h3></div>
                <div class="card-body">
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
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 mt-1 p-4 bg-gray-50 rounded-xl">
                                @foreach(['view_assets','manage_assets','verify_assets','view_users','manage_users','view_transfers','approve_transfers','view_reports','manage_settings'] as $perm)
                                <label class="flex items-center gap-2 text-sm cursor-pointer">
                                    <input type="checkbox" name="permissions[]" value="{{ $perm }}" class="w-4 h-4 text-blue-600 rounded border-gray-300">
                                    <span class="text-gray-700">{{ str_replace('_',' ',ucfirst($perm)) }}</span>
                                </label>
                                @endforeach
                            </div>
                        </div>
                        <button type="submit" class="btn-primary btn-sm">Create Role</button>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="font-semibold text-gray-900">Existing Roles</h3></div>
                @php $roles = \App\Models\Role::withCount('users')->latest()->get(); @endphp
                <div class="table-container">
                    <table class="table">
                        <thead><tr><th>Role</th><th>Permissions</th><th>Users</th><th>Type</th><th>Actions</th></tr></thead>
                        <tbody>
                            @forelse($roles as $role)
                            <tr>
                                <td>
                                    <div class="font-medium text-gray-900">{{ $role->name }}</div>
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
                                <td class="text-sm text-gray-700">{{ $role->users_count }}</td>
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
                            <tr><td colspan="5" class="text-center py-6 text-gray-400">No roles defined.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Edit Role Modal --}}
<div id="edit-role-modal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4 bg-black/50">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg">
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
            <h3 class="font-bold text-gray-900">Edit Role</h3>
            <button onclick="closeEditRole()" class="text-gray-400 hover:text-gray-600">✕</button>
        </div>
        <form id="edit-role-form" method="POST" class="p-6 space-y-4">
            @csrf @method('PUT')
            <div class="grid grid-cols-1 gap-4">
                <div><label class="form-label">Role Name</label><input type="text" id="edit-role-name" name="name" required class="form-input"></div>
                <div><label class="form-label">Description</label><input type="text" id="edit-role-description" name="description" class="form-input"></div>
            </div>
            <div>
                <label class="form-label">Permissions</label>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 mt-1 p-4 bg-gray-50 rounded-xl">
                    @foreach(['view_assets','manage_assets','verify_assets','view_users','manage_users','view_transfers','approve_transfers','view_reports','manage_settings'] as $perm)
                    <label class="flex items-center gap-2 text-sm cursor-pointer">
                        <input type="checkbox" name="permissions[]" value="{{ $perm }}" class="edit-perm-check w-4 h-4 text-blue-600 rounded border-gray-300">
                        <span class="text-gray-700">{{ str_replace('_',' ',ucfirst($perm)) }}</span>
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
document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const target = btn.dataset.tab;
        document.querySelectorAll('.tab-btn').forEach(b => {
            const active = b.dataset.tab === target;
            b.classList.toggle('bg-white', active);
            b.classList.toggle('text-gray-900', active);
            b.classList.toggle('shadow-sm', active);
            b.classList.toggle('text-gray-500', !active);
        });
        document.querySelectorAll('.tab-panel').forEach(p => p.classList.toggle('hidden', !p.id.endsWith(target)));
    });
});
// Gateway toggles
document.querySelectorAll('.gateway-toggle').forEach(t => {
    t.addEventListener('change', () => {
        document.getElementById(t.dataset.target)?.classList.toggle('hidden', !t.checked);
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
function closeEditRole() { document.getElementById('edit-role-modal').classList.add('hidden'); }
</script>
@endpush
@endsection
