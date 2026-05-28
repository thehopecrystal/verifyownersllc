@extends('layouts.app')
@section('title', 'My Referrals')
@section('page-title', 'Referral Programme')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    {{-- Hero card --}}
    <div class="relative overflow-hidden bg-gradient-to-r from-indigo-600 via-blue-600 to-cyan-600 rounded-2xl p-6 text-white shadow-lg">
        <div class="absolute -top-10 -right-10 w-40 h-40 bg-white/10 rounded-full"></div>
        <div class="absolute -bottom-8 right-20 w-24 h-24 bg-white/5 rounded-full"></div>
        <div class="relative flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-extrabold mb-1">Invite Friends, Earn Rewards 🎁</h2>
                <p class="text-blue-100 text-sm max-w-md">Share your referral link and earn rewards when friends register and complete verification.</p>
            </div>
            <div class="bg-white/20 backdrop-blur-sm border border-white/30 rounded-xl px-5 py-3 text-center flex-shrink-0">
                <div class="text-xs text-blue-200 mb-1 font-medium">Total Referrals</div>
                <div class="text-3xl font-black">{{ $stats['total'] }}</div>
            </div>
        </div>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        @foreach([
            ['val'=>$stats['total'],     'label'=>'Total Invited',      'color'=>'blue',   'icon'=>'👥'],
            ['val'=>$stats['completed'], 'label'=>'Completed',          'color'=>'green',  'icon'=>'✅'],
            ['val'=>$stats['pending'],   'label'=>'Pending',            'color'=>'yellow', 'icon'=>'⏳'],
            ['val'=>'₦'.number_format($stats['rewards'],0), 'label'=>'Rewards Earned', 'color'=>'purple','icon'=>'💰'],
        ] as $s)
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 text-center">
            <div class="text-2xl mb-1">{{ $s['icon'] }}</div>
            <div class="text-2xl font-extrabold text-gray-900">{{ $s['val'] }}</div>
            <div class="text-xs text-gray-500 mt-0.5 font-medium">{{ $s['label'] }}</div>
        </div>
        @endforeach
    </div>

    {{-- Referral link --}}
    <div class="card">
        <div class="card-header">
            <h3 class="font-semibold text-gray-900">Your Referral Code & Link</h3>
        </div>
        <div class="card-body space-y-4">
            {{-- Code display --}}
            <div class="flex items-center gap-4">
                <div class="flex-1">
                    <label class="form-label text-xs">Your Referral Code</label>
                    <div class="flex items-center gap-2">
                        <div class="font-mono text-2xl font-black text-blue-700 tracking-widest bg-blue-50 border border-blue-200 rounded-xl px-5 py-3 select-all">
                            {{ $user->referral_code }}
                        </div>
                        <button onclick="copyCode('{{ $user->referral_code }}')"
                                class="btn-secondary btn-sm flex-shrink-0" id="copy-code-btn">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                            Copy Code
                        </button>
                    </div>
                </div>
            </div>

            {{-- Shareable link --}}
            <div>
                <label class="form-label text-xs">Shareable Registration Link</label>
                <div class="flex gap-2">
                    <input type="text" id="referral-link" readonly value="{{ $referralLink }}"
                           class="form-input font-mono text-xs flex-1 bg-gray-50 text-gray-600 cursor-text select-all">
                    <button onclick="copyLink()" class="btn-primary btn-sm flex-shrink-0" id="copy-link-btn">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                        Copy Link
                    </button>
                </div>
            </div>

            {{-- Share buttons --}}
            <div>
                <div class="text-xs text-gray-500 font-medium mb-2">Share via</div>
                <div class="flex flex-wrap gap-2">
                    @php
                    $shareText = urlencode("Register on VerifyOwners — Africa's trusted asset verification platform. Use my referral code {$user->referral_code}: ");
                    $shareUrl  = urlencode($referralLink);
                    @endphp
                    <a href="https://wa.me/?text={{ $shareText }}{{ $shareUrl }}" target="_blank"
                       class="inline-flex items-center gap-2 bg-green-600 hover:bg-green-700 text-white text-xs font-medium px-3 py-2 rounded-lg transition-colors">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                        WhatsApp
                    </a>
                    <a href="https://twitter.com/intent/tweet?text={{ $shareText }}{{ $shareUrl }}" target="_blank"
                       class="inline-flex items-center gap-2 bg-sky-500 hover:bg-sky-600 text-white text-xs font-medium px-3 py-2 rounded-lg transition-colors">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-4.714-6.231-5.401 6.231H2.742l7.736-8.848L2.25 2.25h6.828l4.25 5.625zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                        Twitter/X
                    </a>
                    <a href="https://www.facebook.com/sharer/sharer.php?u={{ $shareUrl }}" target="_blank"
                       class="inline-flex items-center gap-2 bg-blue-700 hover:bg-blue-800 text-white text-xs font-medium px-3 py-2 rounded-lg transition-colors">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                        Facebook
                    </a>
                    <button onclick="copyLink()" class="inline-flex items-center gap-2 bg-gray-600 hover:bg-gray-700 text-white text-xs font-medium px-3 py-2 rounded-lg transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                        Copy Link
                    </button>
                </div>
            </div>

            {{-- How it works --}}
            <div class="bg-blue-50 rounded-xl p-4 border border-blue-100">
                <h4 class="text-sm font-semibold text-blue-900 mb-2">How the Referral Programme Works</h4>
                <ol class="text-xs text-blue-800 space-y-1.5 list-decimal list-inside">
                    <li>Share your unique referral code or link with friends, family, or colleagues</li>
                    <li>They register using your link or enter your code on the sign-up page</li>
                    <li>When they complete their first verification, your referral is marked <strong>Completed</strong></li>
                    <li>Rewards are credited to your account wallet automatically</li>
                </ol>
            </div>
        </div>
    </div>

    {{-- Referral list --}}
    <div class="card">
        <div class="card-header">
            <h3 class="font-semibold text-gray-900">People You've Referred</h3>
            <span class="text-sm text-gray-400">{{ $stats['total'] }} total</span>
        </div>
        @if($referrals->count() > 0)
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Joined</th>
                        <th>Status</th>
                        <th>Reward</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($referrals as $ref)
                    <tr>
                        <td>
                            <div class="flex items-center gap-2">
                                <img src="{{ $ref->referred->avatar_url }}" class="w-7 h-7 rounded-full" alt="">
                                <span class="text-sm font-medium text-gray-900">{{ $ref->referred->name }}</span>
                            </div>
                        </td>
                        <td class="text-sm text-gray-600">{{ $ref->referred->email }}</td>
                        <td class="text-xs text-gray-400">{{ $ref->created_at->format('d M Y') }}</td>
                        <td>
                            <span class="badge {{ $ref->status === 'completed' ? 'badge-green' : 'badge-yellow' }}">
                                {{ ucfirst($ref->status) }}
                            </span>
                        </td>
                        <td class="text-sm font-medium {{ $ref->reward_amount > 0 ? 'text-green-700' : 'text-gray-400' }}">
                            {{ $ref->reward_amount > 0 ? '₦'.number_format($ref->reward_amount,0) : '—' }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $referrals->links() }}</div>
        @else
        <div class="card-body text-center py-12">
            <div class="text-4xl mb-3">🔗</div>
            <p class="text-gray-600 font-medium mb-1">No referrals yet</p>
            <p class="text-gray-400 text-sm">Share your link above to start inviting people.</p>
        </div>
        @endif
    </div>

</div>

@push('scripts')
<script>
function copyCode(code) {
    navigator.clipboard.writeText(code).then(() => {
        const btn = document.getElementById('copy-code-btn');
        const orig = btn.innerHTML;
        btn.innerHTML = '<svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg> Copied!';
        btn.classList.add('bg-green-100','text-green-800','border-green-300');
        setTimeout(() => { btn.innerHTML = orig; btn.classList.remove('bg-green-100','text-green-800','border-green-300'); }, 2000);
    });
}
function copyLink() {
    const link = document.getElementById('referral-link').value;
    navigator.clipboard.writeText(link).then(() => {
        const btn = document.getElementById('copy-link-btn');
        const orig = btn.innerHTML;
        btn.innerHTML = '✓ Copied!';
        btn.classList.replace('bg-blue-600','bg-green-600');
        setTimeout(() => { btn.innerHTML = orig; btn.classList.replace('bg-green-600','bg-blue-600'); }, 2000);
    });
}
</script>
@endpush
@endsection
