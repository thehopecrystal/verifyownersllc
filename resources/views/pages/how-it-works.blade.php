@extends('layouts.public')
@section('title', 'How It Works')
@section('meta-description', 'Learn how VerifyOwners verifies your assets in 4 steps — from registration to certified ownership certificate.')

@section('content')
<section class="bg-slate-900 pt-28 pb-16">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <div class="section-tag bg-blue-600/20 text-blue-300 border border-blue-500/30 mb-5">The Process</div>
        <h1 class="text-4xl sm:text-5xl font-black text-white mb-5">How Verification Works</h1>
        <p class="text-slate-400 text-lg max-w-2xl mx-auto">From registration to certified certificate — a clear, transparent process built around trust.</p>
    </div>
</section>

<section class="py-20 bg-white">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="space-y-0">
            @foreach([
                ['step'=>'01','icon'=>'📋','color'=>'blue',
                 'title'=>'Create Account & Register Your Asset',
                 'desc'=>'Sign up for free and complete your KYC verification. Then register your asset by selecting its type and filling in all relevant details — location, identifying numbers, estimated value, and a description.',
                 'points'=>['Registration takes under 10 minutes','No hidden fees for basic registration','Supports land, vehicles, electronics, buildings, and more']],
                ['step'=>'02','icon'=>'📁','color'=>'indigo',
                 'title'=>'Upload Supporting Documents',
                 'desc'=>'Upload all relevant documents to your secure digital vault. We accept PDF, JPG, and PNG files up to 10 MB each. Documents are encrypted and can only be accessed by you and our verification team.',
                 'points'=>['Title deeds, receipts, survey plans, IDs','Documents are encrypted at rest','OCR extraction for quick text verification']],
                ['step'=>'03','icon'=>'🔍','color'=>'purple',
                 'title'=>'Expert Verification Review',
                 'desc'=>'Our team of trained verifiers reviews your submission through a rigorous 5-stage pipeline: document submission → document review → field inspection → government verification → final approval. You can track your progress in real time.',
                 'points'=>['5-stage verification pipeline','Field inspection for high-value assets','Government cross-referencing where required','Average turnaround: 3-5 business days']],
                ['step'=>'04','icon'=>'🏅','color'=>'green',
                 'title'=>'Receive Your Certificate',
                 'desc'=>'Once approved, we generate a tamper-proof digital certificate with a unique QR code. Anyone can scan or enter the certificate number to instantly verify authenticity — no account needed. Your certificate is valid for 2 years and renewable.',
                 'points'=>['Downloadable PDF certificate','QR code verifiable by anyone anywhere','Unique cryptographic hash for tamper detection','Certificate valid for 2 years']],
            ] as $step)
            <div class="flex gap-6 lg:gap-10 pb-12 {{ !$loop->last ? 'border-l-2 border-' . $step['color'] . '-100 ml-6 pl-6 lg:pl-10 lg:ml-8' : '' }} relative">
                <div class="flex-shrink-0 relative -ml-6 lg:-ml-8">
                    <div class="w-12 h-12 lg:w-16 lg:h-16 bg-{{ $step['color'] }}-100 border-4 border-white rounded-2xl flex items-center justify-center text-2xl shadow-sm">{{ $step['icon'] }}</div>
                    <div class="absolute -top-1 -right-1 w-5 h-5 bg-{{ $step['color'] }}-600 text-white text-xs font-black rounded-full flex items-center justify-center">{{ $step['step'] }}</div>
                </div>
                <div class="flex-1 pb-4">
                    <h3 class="text-xl font-bold text-gray-900 mb-3">{{ $step['title'] }}</h3>
                    <p class="text-gray-600 leading-relaxed mb-4">{{ $step['desc'] }}</p>
                    <ul class="space-y-2">
                        @foreach($step['points'] as $pt)
                        <li class="flex items-center gap-2 text-sm text-gray-600">
                            <svg class="w-4 h-4 text-{{ $step['color'] }}-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                            {{ $pt }}
                        </li>
                        @endforeach
                    </ul>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- Ownership Transfer section --}}
<section class="py-20 bg-slate-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-14">
            <div class="section-tag bg-purple-50 text-purple-700 mb-4">Transfers</div>
            <h2 class="section-heading">How Ownership Transfer Works</h2>
            <p class="section-sub">Transferring a verified asset is safe, documented, and takes just a few minutes.</p>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 max-w-4xl mx-auto">
            @foreach([
                ['icon'=>'📝','step'=>'1','title'=>'Initiate Transfer','desc'=>'As the current owner, fill in the new owner\'s contact details, transfer type (sale, gift, inheritance) and any relevant amount.'],
                ['icon'=>'📧','step'=>'2','title'=>'New Owner Confirms','desc'=>'An email is sent to the new owner with a secure confirmation link. They review the details and confirm acceptance.'],
                ['icon'=>'✅','step'=>'3','title'=>'Admin Approves','desc'=>'Our team reviews the transfer, verifies identities, and approves. The asset record is instantly updated in the system.'],
            ] as $t)
            <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm text-center">
                <div class="w-14 h-14 bg-purple-50 rounded-2xl flex items-center justify-center text-2xl mx-auto mb-4">{{ $t['icon'] }}</div>
                <div class="text-xs font-bold text-purple-600 mb-2">STEP {{ $t['step'] }}</div>
                <h3 class="font-bold text-gray-900 mb-2">{{ $t['title'] }}</h3>
                <p class="text-gray-500 text-sm leading-relaxed">{{ $t['desc'] }}</p>
            </div>
            @endforeach
        </div>
    </div>
</section>

<section class="py-16 bg-blue-600">
    <div class="max-w-3xl mx-auto px-4 text-center">
        <h2 class="text-2xl sm:text-3xl font-black text-white mb-4">Ready to Register Your First Asset?</h2>
        <a href="{{ route('register') }}" class="bg-white text-blue-700 hover:bg-blue-50 font-bold px-8 py-3 rounded-xl text-base transition-all inline-block">Start for Free</a>
    </div>
</section>
@endsection
