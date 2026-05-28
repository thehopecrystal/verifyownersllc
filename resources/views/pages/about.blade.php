@extends('layouts.public')
@section('title', 'About Us')
@section('meta-description', 'Learn about VerifyOwners — our mission, team, and commitment to ending asset fraud in Africa.')

@section('content')
{{-- Page hero --}}
<section class="bg-slate-900 pt-28 pb-16">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <div class="section-tag bg-blue-600/20 text-blue-300 border border-blue-500/30 mb-5">Our Story</div>
        <h1 class="text-4xl sm:text-5xl font-black text-white mb-5">Built to End Asset Fraud<br>Across Africa</h1>
        <p class="text-slate-400 text-lg max-w-2xl mx-auto">VerifyOwners was founded on a simple belief — every person deserves a trustworthy, legally-backed record of what they own.</p>
    </div>
</section>

{{-- Mission --}}
<section class="py-20 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-16 items-center">
            <div>
                <div class="section-tag bg-blue-50 text-blue-700 mb-5">Our Mission</div>
                <h2 class="section-heading mb-5">Democratising Ownership Verification</h2>
                <p class="text-gray-600 leading-relaxed mb-5">
                    In Nigeria alone, property fraud causes losses of over ₦5 trillion annually. Stolen vehicles flood the market. Electronic devices are resold without any proof of legitimate ownership. Ordinary citizens lose their life savings to fraudsters.
                </p>
                <p class="text-gray-600 leading-relaxed mb-5">
                    VerifyOwners exists to change that. We combine technology, rigorous verification processes, and a trusted network of government liaisons to give every Nigerian — and eventually every African — a reliable way to prove what they own.
                </p>
                <p class="text-gray-600 leading-relaxed">
                    Our platform is built on principles of transparency, integrity, and accessibility. Whether you own a plot of land in Anambra or a smartphone in Lagos, your ownership deserves a verified record.
                </p>
            </div>
            <div class="grid grid-cols-2 gap-4">
                @foreach([
                    ['val'=>'2024','label'=>'Year Founded',              'bg'=>'bg-blue-600 text-white'],
                    ['val'=>'36',  'label'=>'States Covered',            'bg'=>'bg-slate-100 text-slate-900'],
                    ['val'=>'50K+','label'=>'Assets on Platform',        'bg'=>'bg-slate-100 text-slate-900'],
                    ['val'=>'₦0',  'label'=>'Cost to Verify (Free Plan)','bg'=>'bg-green-600 text-white'],
                ] as $m)
                <div class="{{ $m['bg'] }} p-6 rounded-2xl">
                    <div class="text-3xl font-black mb-1">{{ $m['val'] }}</div>
                    <div class="text-sm opacity-80">{{ $m['label'] }}</div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- Values --}}
<section class="py-20 bg-slate-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-14">
            <div class="section-tag bg-indigo-50 text-indigo-700 mb-4">Our Values</div>
            <h2 class="section-heading">What We Stand For</h2>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @foreach([
                ['icon'=>'🛡️','title'=>'Integrity',      'desc'=>'Every verification is conducted with complete honesty. We never compromise on accuracy.'],
                ['icon'=>'🔓','title'=>'Transparency',   'desc'=>'Full audit trails for every action. Nothing is hidden from asset owners or authorities.'],
                ['icon'=>'🌍','title'=>'Accessibility',  'desc'=>'Built for every Nigerian, not just the privileged. Affordable plans for individuals and businesses.'],
                ['icon'=>'⚡','title'=>'Innovation',     'desc'=>'We continuously improve our technology to stay ahead of fraud and deliver faster verifications.'],
            ] as $v)
            <div class="bg-white rounded-2xl p-6 border border-gray-100 text-center shadow-sm">
                <div class="text-3xl mb-4">{{ $v['icon'] }}</div>
                <h3 class="font-bold text-gray-900 mb-2">{{ $v['title'] }}</h3>
                <p class="text-gray-500 text-sm leading-relaxed">{{ $v['desc'] }}</p>
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- CTA --}}
<section class="py-16 bg-blue-600">
    <div class="max-w-3xl mx-auto px-4 text-center">
        <h2 class="text-2xl sm:text-3xl font-black text-white mb-4">Join Our Growing Community</h2>
        <p class="text-blue-200 mb-8">Be part of the movement building a fraud-free asset ecosystem in Africa.</p>
        <a href="{{ route('register') }}" class="bg-white text-blue-700 hover:bg-blue-50 font-bold px-8 py-3 rounded-xl text-base transition-all">Get Started Today</a>
    </div>
</section>
@endsection
