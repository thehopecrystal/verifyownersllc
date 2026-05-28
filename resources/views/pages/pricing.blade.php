@extends('layouts.public')
@section('title', 'Pricing')
@section('meta-description', 'VerifyOwners pricing — Free, Standard, and Business plans. Start for free, upgrade anytime.')

@section('content')
<section class="bg-slate-900 pt-28 pb-16">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <div class="section-tag bg-blue-600/20 text-blue-300 border border-blue-500/30 mb-5">Pricing</div>
        <h1 class="text-4xl sm:text-5xl font-black text-white mb-5">Simple, Honest Pricing</h1>
        <p class="text-slate-400 text-lg max-w-2xl mx-auto">Start free and upgrade as you grow. No hidden fees, no surprises.</p>
    </div>
</section>

<section class="py-20 bg-white">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-16">
            @foreach($plans as $plan)
            @php $popular = $plan->slug === 'standard'; @endphp
            <div class="relative rounded-2xl border {{ $popular ? 'border-blue-600 shadow-2xl shadow-blue-600/15 scale-105' : 'border-gray-200' }} p-8 flex flex-col bg-white">
                @if($popular)
                <div class="absolute -top-4 left-1/2 -translate-x-1/2 bg-blue-600 text-white text-xs font-black px-5 py-1.5 rounded-full shadow-lg shadow-blue-600/30">✨ Most Popular</div>
                @endif
                <div class="mb-6">
                    <h2 class="font-black text-gray-900 text-2xl mb-1">{{ $plan->name }}</h2>
                    <p class="text-gray-400 text-sm">{{ $plan->description }}</p>
                </div>
                <div class="mb-6">
                    @if($plan->price == 0)
                    <span class="text-5xl font-black text-gray-900">Free</span>
                    @else
                    <div class="flex items-end gap-1">
                        <span class="text-slate-400 text-sm mb-1">₦</span>
                        <span class="text-5xl font-black text-gray-900">{{ number_format($plan->price, 0) }}</span>
                        <span class="text-slate-400 text-sm mb-1">/month</span>
                    </div>
                    @endif
                </div>

                <div class="space-y-2 mb-8 flex-1">
                    @php
                    $allFeatures = [
                        "Up to {$plan->asset_limit} assets" . ($plan->asset_limit >= 999 ? ' (unlimited)' : ''),
                        "Up to {$plan->transfer_limit} transfers/month" . ($plan->transfer_limit >= 999 ? ' (unlimited)' : ''),
                        $plan->priority_verification ? 'Priority verification queue' : 'Standard verification queue',
                        'QR-coded certificates',
                        'Secure document vault',
                        'Ownership history timeline',
                    ];
                    if ($plan->slug === 'business') $allFeatures = array_merge($allFeatures, ['Dedicated account manager','REST API access','Bulk operations','Custom reports','Escrow payment support']);
                    if ($plan->slug === 'standard') $allFeatures = array_merge($allFeatures, ['SMS & email alerts','Stolen device alerts']);
                    @endphp
                    @foreach($allFeatures as $f)
                    <div class="flex items-center gap-2.5 text-sm text-gray-600">
                        <svg class="w-4 h-4 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                        {{ $f }}
                    </div>
                    @endforeach
                </div>

                <a href="{{ route('register') }}"
                   class="{{ $popular ? 'bg-blue-600 text-white hover:bg-blue-700 shadow-lg shadow-blue-600/30' : 'bg-gray-50 text-gray-900 hover:bg-gray-100 border border-gray-200' }} w-full py-3.5 rounded-xl text-sm font-bold text-center transition-all block">
                    {{ $plan->price == 0 ? 'Get Started Free' : 'Start '.$plan->name }}
                </a>
            </div>
            @endforeach
        </div>

        {{-- Feature comparison --}}
        <div class="border border-gray-200 rounded-2xl overflow-hidden">
            <div class="bg-slate-50 px-6 py-4 border-b border-gray-200">
                <h3 class="font-bold text-gray-900">Full Feature Comparison</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-100">
                            <th class="text-left px-6 py-4 text-gray-500 font-semibold w-1/2">Feature</th>
                            @foreach($plans as $plan)
                            <th class="px-6 py-4 text-center font-bold {{ $plan->slug === 'standard' ? 'text-blue-700 bg-blue-50/50' : 'text-gray-900' }}">{{ $plan->name }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @foreach([
                            ['label'=>'Registered Assets',           'values'=>['Up to 3','Up to 20','Unlimited']],
                            ['label'=>'Ownership Transfers/Month',   'values'=>['1','10','Unlimited']],
                            ['label'=>'Priority Verification',       'values'=>[false,true,true]],
                            ['label'=>'QR-Coded Certificates',       'values'=>[true,true,true]],
                            ['label'=>'Document Vault',              'values'=>[true,true,true]],
                            ['label'=>'SMS Notifications',           'values'=>[false,true,true]],
                            ['label'=>'Stolen Asset Alerts',         'values'=>[false,true,true]],
                            ['label'=>'API Access',                  'values'=>[false,false,true]],
                            ['label'=>'Bulk Operations',             'values'=>[false,false,true]],
                            ['label'=>'Dedicated Account Manager',   'values'=>[false,false,true]],
                            ['label'=>'Custom Reports',              'values'=>[false,false,true]],
                        ] as $row)
                        <tr class="hover:bg-gray-50/50">
                            <td class="px-6 py-3.5 text-gray-600">{{ $row['label'] }}</td>
                            @foreach($row['values'] as $i => $val)
                            @php $isPop = $plans[$i]?->slug === 'standard'; @endphp
                            <td class="px-6 py-3.5 text-center {{ $isPop ? 'bg-blue-50/30' : '' }}">
                                @if($val === true)
                                <svg class="w-5 h-5 text-green-500 mx-auto" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                @elseif($val === false)
                                <svg class="w-5 h-5 text-gray-200 mx-auto" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                                @else
                                <span class="text-gray-700 font-medium text-xs">{{ $val }}</span>
                                @endif
                            </td>
                            @endforeach
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- FAQ --}}
        <div class="mt-16 text-center">
            <h3 class="text-xl font-bold text-gray-900 mb-3">Questions about pricing?</h3>
            <p class="text-gray-500 mb-6">Check our FAQ or contact us directly.</p>
            <div class="flex gap-3 justify-center">
                <a href="{{ route('faq') }}" class="btn-secondary">Read FAQ</a>
                <a href="{{ route('contact') }}" class="btn-primary">Contact Us</a>
            </div>
        </div>
    </div>
</section>
@endsection
