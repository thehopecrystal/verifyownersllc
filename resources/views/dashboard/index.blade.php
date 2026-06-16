@extends('layouts.app')
@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')
@php
$typeLabels  = ['land'=>'Land','building'=>'Building','vehicle'=>'Vehicle','electronics'=>'Electronics','commercial_equipment'=>'Commercial','agricultural'=>'Agricultural','corporate'=>'Corporate'];
$typeColors  = ['land'=>'#10b981','building'=>'#f59e0b','vehicle'=>'#3b82f6','electronics'=>'#8b5cf6','commercial_equipment'=>'#ef4444','agricultural'=>'#14b8a6','corporate'=>'#6366f1'];
$statusLabels= ['draft'=>'Draft','pending'=>'Pending','in_review'=>'In Review','approved'=>'Approved','rejected'=>'Rejected'];
$statusColors= ['draft'=>'#94a3b8','pending'=>'#f59e0b','in_review'=>'#3b82f6','approved'=>'#10b981','rejected'=>'#ef4444'];
@endphp

<div class="space-y-6">
    {{-- Welcome banner --}}
    <div class="relative overflow-hidden bg-gradient-to-r from-blue-600 via-blue-700 to-indigo-700 rounded-2xl p-6 text-white shadow-lg">
        <div class="absolute -top-10 -right-10 w-40 h-40 bg-white/10 rounded-full"></div>
        <div class="absolute -bottom-8 right-16 w-24 h-24 bg-white/5 rounded-full"></div>
        <div class="relative flex items-center justify-between">
            <div>
                <p class="text-blue-200 text-sm font-medium">{{ now()->format('l, d F Y') }}</p>
                <h2 class="text-2xl font-bold mt-1">Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening') }}, {{ Str::words(auth()->user()->name, 1, '') }}! 👋</h2>
                <p class="text-blue-200 text-sm mt-1">Africa's Trusted Asset & Ownership Verification Network</p>
            </div>
            <div class="hidden md:flex flex-col items-end gap-2">
                @if(!auth()->user()->isKycVerified())
                <a href="{{ route('kyc.index') }}" class="inline-flex items-center gap-2 bg-amber-400 hover:bg-amber-300 text-amber-900 text-xs font-bold px-4 py-2 rounded-full transition-colors shadow">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Complete KYC
                </a>
                @else
                <div class="inline-flex items-center gap-2 bg-green-400/20 text-green-200 text-xs font-medium px-3 py-1.5 rounded-full border border-green-400/30">
                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                    KYC Verified
                </div>
                @endif
                <a href="{{ route('assets.create') }}" class="inline-flex items-center gap-2 bg-white/20 hover:bg-white/30 text-white text-xs font-medium px-4 py-2 rounded-full transition-colors border border-white/20">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Register Asset
                </a>
            </div>
        </div>
    </div>

    {{-- Wallet balance strip --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-gradient-to-r from-emerald-50 to-teal-50 border border-emerald-200 rounded-2xl px-6 py-4 shadow-sm">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 bg-emerald-600 rounded-xl flex items-center justify-center shadow shadow-emerald-600/20 flex-shrink-0">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                </svg>
            </div>
            <div>
                <p class="text-xs text-emerald-700 font-semibold uppercase tracking-wider">Wallet Balance</p>
                <p class="text-3xl font-extrabold text-emerald-900 tracking-tight">₦{{ number_format($walletBalance, 2) }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('wallet.index') }}"
               class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-5 py-2.5 rounded-xl transition-colors shadow shadow-emerald-600/20">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Top Up
            </a>
            <a href="{{ route('wallet.index') }}"
               class="inline-flex items-center gap-2 border border-emerald-300 text-emerald-700 hover:bg-emerald-100 text-sm font-medium px-4 py-2.5 rounded-xl transition-colors">
                View History
            </a>
        </div>
    </div>

    {{-- Stat cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        @foreach([
            ['label'=>'Total Assets',        'value'=>$stats['total_assets'],          'icon'=>'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10', 'bg'=>'bg-blue-50',   'icon_bg'=>'bg-blue-100',   'icon_color'=>'text-blue-600',   'text_color'=>'text-blue-700',  'href'=>'assets.index',       'trend'=>'View all assets'],
            ['label'=>'Verified Assets',      'value'=>$stats['approved_assets'],       'icon'=>'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',                                                                                                                                             'bg'=>'bg-green-50',  'icon_bg'=>'bg-green-100',  'icon_color'=>'text-green-600',  'text_color'=>'text-green-700', 'href'=>'assets.index',       'trend'=>'With certificate'],
            ['label'=>'Pending Verification', 'value'=>$stats['pending_verifications'], 'icon'=>'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',                                                                                                                                              'bg'=>'bg-amber-50',  'icon_bg'=>'bg-amber-100',  'icon_color'=>'text-amber-600',  'text_color'=>'text-amber-700', 'href'=>'verifications.index','trend'=>'Under review'],
            ['label'=>'Active Transfers',     'value'=>$stats['active_transfers'],      'icon'=>'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4',                                                                                                                                         'bg'=>'bg-purple-50', 'icon_bg'=>'bg-purple-100', 'icon_color'=>'text-purple-600', 'text_color'=>'text-purple-700','href'=>'transfers.index',    'trend'=>'In progress'],
        ] as $card)
        <a href="{{ route($card['href']) }}" class="block {{ $card['bg'] }} rounded-2xl p-5 border border-white shadow-sm hover:shadow-md transition-shadow group">
            <div class="flex items-start justify-between mb-4">
                <div class="{{ $card['icon_bg'] }} w-11 h-11 rounded-xl flex items-center justify-center group-hover:scale-110 transition-transform">
                    <svg class="w-5 h-5 {{ $card['icon_color'] }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $card['icon'] }}"/></svg>
                </div>
                <svg class="w-4 h-4 text-gray-300 group-hover:text-gray-400 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </div>
            <div class="text-3xl font-extrabold text-gray-900">{{ number_format($card['value']) }}</div>
            <div class="text-sm font-medium text-gray-600 mt-0.5">{{ $card['label'] }}</div>
            <div class="text-xs {{ $card['text_color'] }} mt-1 font-medium">{{ $card['trend'] }}</div>
        </a>
        @endforeach
    </div>

    {{-- Charts row --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        {{-- Line chart: Monthly registrations --}}
        <div class="lg:col-span-2 card">
            <div class="card-header">
                <div>
                    <h3 class="text-base font-semibold text-gray-900">Asset Activity</h3>
                    <p class="text-xs text-gray-400 mt-0.5">Registrations vs verifications — last 6 months</p>
                </div>
                <div class="flex gap-3 text-xs text-gray-500">
                    <span class="flex items-center gap-1.5"><span class="inline-block w-3 h-0.5 bg-blue-500 rounded"></span>Registered</span>
                    <span class="flex items-center gap-1.5"><span class="inline-block w-3 h-0.5 bg-green-500 rounded"></span>Verified</span>
                </div>
            </div>
            <div class="card-body pt-2">
                <canvas id="activityChart" height="120"></canvas>
            </div>
        </div>

        {{-- Doughnut chart: Assets by type --}}
        <div class="card">
            <div class="card-header">
                <div>
                    <h3 class="text-base font-semibold text-gray-900">Asset Types</h3>
                    <p class="text-xs text-gray-400 mt-0.5">Breakdown by category</p>
                </div>
            </div>
            <div class="card-body pt-2 flex flex-col items-center">
                @if(array_sum($assetsByType) > 0)
                <div class="relative w-44 h-44">
                    <canvas id="typeChart"></canvas>
                    <div class="absolute inset-0 flex flex-col items-center justify-center">
                        <span class="text-2xl font-extrabold text-gray-900">{{ array_sum($assetsByType) }}</span>
                        <span class="text-xs text-gray-400">total</span>
                    </div>
                </div>
                <div class="mt-4 w-full space-y-2">
                    @foreach($assetsByType as $type => $count)
                    <div class="flex items-center justify-between text-xs">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full flex-shrink-0" style="background:{{ $typeColors[$type] ?? '#94a3b8' }}"></span>
                            <span class="text-gray-600">{{ $typeLabels[$type] ?? ucfirst($type) }}</span>
                        </div>
                        <span class="font-semibold text-gray-900">{{ $count }}</span>
                    </div>
                    @endforeach
                </div>
                @else
                <div class="flex flex-col items-center justify-center h-44 text-gray-300">
                    <svg class="w-12 h-12 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"/></svg>
                    <p class="text-xs text-gray-400">No assets yet</p>
                </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Status bar chart + Quick actions --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        {{-- Bar chart: Assets by status --}}
        <div class="card">
            <div class="card-header">
                <div>
                    <h3 class="text-base font-semibold text-gray-900">Status Overview</h3>
                    <p class="text-xs text-gray-400 mt-0.5">Assets by verification status</p>
                </div>
            </div>
            <div class="card-body pt-2">
                @if(array_sum($assetsByStatus) > 0)
                <canvas id="statusChart" height="160"></canvas>
                @else
                <div class="flex flex-col items-center justify-center h-32 text-gray-300">
                    <svg class="w-10 h-10 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    <p class="text-xs">No data yet</p>
                </div>
                @endif
            </div>
        </div>

        {{-- Quick actions --}}
        <div class="lg:col-span-2 card">
            <div class="card-header">
                <h3 class="text-base font-semibold text-gray-900">Quick Actions</h3>
            </div>
            <div class="card-body">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    @foreach([
                        ['href'=>route('assets.create').'#land',        'icon'=>'🏡', 'label'=>'Register Land',    'bg'=>'from-green-50 to-emerald-50',  'border'=>'border-green-200'],
                        ['href'=>route('assets.create').'#vehicle',     'icon'=>'🚗', 'label'=>'Register Vehicle', 'bg'=>'from-blue-50 to-cyan-50',      'border'=>'border-blue-200'],
                        ['href'=>route('assets.create').'#electronics', 'icon'=>'📱', 'label'=>'Register Device',  'bg'=>'from-purple-50 to-violet-50',  'border'=>'border-purple-200'],
                        ['href'=>route('verifications.index'),           'icon'=>'📋', 'label'=>'Verifications',    'bg'=>'from-amber-50 to-yellow-50',   'border'=>'border-amber-200'],
                    ] as $action)
                    <a href="{{ $action['href'] }}" class="flex flex-col items-center justify-center p-4 rounded-xl border {{ $action['border'] }} bg-gradient-to-br {{ $action['bg'] }} hover:shadow-sm transition-all group text-center">
                        <span class="text-2xl mb-2 group-hover:scale-110 transition-transform">{{ $action['icon'] }}</span>
                        <span class="text-xs font-semibold text-gray-700">{{ $action['label'] }}</span>
                    </a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- Recent activity split --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        {{-- Recent assets --}}
        <div class="card">
            <div class="card-header">
                <h3 class="text-base font-semibold text-gray-900">Recent Assets</h3>
                <a href="{{ route('assets.index') }}" class="text-sm text-blue-600 hover:underline font-medium">View all</a>
            </div>
            <div class="divide-y divide-gray-50">
                @forelse($recentAssets as $asset)
                <a href="{{ route('assets.show', $asset) }}" class="flex items-center gap-3 px-5 py-3 hover:bg-gray-50 transition-colors">
                    <div class="w-9 h-9 rounded-lg flex items-center justify-center flex-shrink-0 text-base
                        {{ $asset->asset_type === 'land' ? 'bg-green-100' : ($asset->asset_type === 'vehicle' ? 'bg-blue-100' : ($asset->asset_type === 'electronics' ? 'bg-purple-100' : 'bg-gray-100')) }}">
                        {{ $asset->asset_type === 'land' ? '🏡' : ($asset->asset_type === 'vehicle' ? '🚗' : ($asset->asset_type === 'electronics' ? '📱' : '🏢')) }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="text-sm font-semibold text-gray-900 truncate">{{ $asset->title }}</div>
                        <div class="text-xs text-gray-400">{{ $asset->asset_number }}</div>
                    </div>
                    <span class="badge badge-{{ $asset->status_color }} flex-shrink-0">{{ ucfirst($asset->status) }}</span>
                </a>
                @empty
                <div class="px-5 py-10 text-center">
                    <p class="text-sm text-gray-400 mb-3">No assets registered yet.</p>
                    <a href="{{ route('assets.create') }}" class="btn-primary btn-sm inline-flex">Register first asset →</a>
                </div>
                @endforelse
            </div>
        </div>

        {{-- Recent verifications + transfers --}}
        <div class="card">
            <div class="card-header">
                <h3 class="text-base font-semibold text-gray-900">Recent Activity</h3>
            </div>
            <div class="divide-y divide-gray-50">
                @forelse($recentVerifications->merge($recentTransfers)->sortByDesc('created_at')->take(6) as $item)
                @php $isVerification = $item instanceof \App\Models\VerificationRequest; @endphp
                <div class="flex items-center gap-3 px-5 py-3">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0 {{ $isVerification ? 'bg-blue-100' : 'bg-purple-100' }}">
                        @if($isVerification)
                        <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        @else
                        <svg class="w-4 h-4 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                        @endif
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="text-sm font-medium text-gray-800 truncate">
                            {{ $isVerification ? 'Verification: '.$item->asset->title : 'Transfer: '.$item->asset->title }}
                        </div>
                        <div class="text-xs text-gray-400">{{ $item->created_at->diffForHumans() }}</div>
                    </div>
                    <span class="badge badge-{{ $item->status_color }} flex-shrink-0">{{ $item->status_label }}</span>
                </div>
                @empty
                <div class="px-5 py-10 text-center text-sm text-gray-400">No recent activity.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
Chart.defaults.font.family = 'Inter, system-ui, sans-serif';
Chart.defaults.color = '#6b7280';

// ── Activity line chart ─────────────────────────────────────────────────────
@php
$monthlyLabels   = collect($monthly)->pluck('label');
$monthlyAssets   = collect($monthly)->pluck('assets');
$monthlyVerified = collect($monthly)->pluck('verified');
@endphp
new Chart(document.getElementById('activityChart'), {
  type: 'line',
  data: {
    labels: {!! json_encode($monthlyLabels, JSON_HEX_TAG | JSON_HEX_AMP) !!},
    datasets: [
      { label: 'Registered', data: {!! json_encode($monthlyAssets, JSON_HEX_TAG | JSON_HEX_AMP) !!},
        borderColor: '#3b82f6', backgroundColor: 'rgba(59,130,246,0.08)',
        tension: 0.4, fill: true, pointBackgroundColor: '#3b82f6', pointRadius: 4, pointHoverRadius: 6 },
      { label: 'Verified',   data: {!! json_encode($monthlyVerified, JSON_HEX_TAG | JSON_HEX_AMP) !!},
        borderColor: '#10b981', backgroundColor: 'rgba(16,185,129,0.08)',
        tension: 0.4, fill: true, pointBackgroundColor: '#10b981', pointRadius: 4, pointHoverRadius: 6 }
    ]
  },
  options: {
    responsive: true, maintainAspectRatio: true,
    plugins: { legend: { display: false } },
    scales: {
      x: { grid: { display: false }, border: { display: false } },
      y: { beginAtZero: true, ticks: { precision: 0, stepSize: 1 }, grid: { color: '#f3f4f6' }, border: { display: false } }
    }
  }
});

// ── Doughnut chart: asset types ─────────────────────────────────────────────
@if(array_sum($assetsByType) > 0)
@php
$typeKeys   = array_keys($assetsByType);
$typeValues = array_values($assetsByType);
$doughnutLabels = array_map(fn($k) => $typeLabels[$k] ?? ucfirst($k), $typeKeys);
$doughnutColors = array_map(fn($k) => $typeColors[$k] ?? '#94a3b8', $typeKeys);
@endphp
new Chart(document.getElementById('typeChart'), {
  type: 'doughnut',
  data: {
    labels: {!! json_encode($doughnutLabels, JSON_HEX_TAG | JSON_HEX_AMP) !!},
    datasets: [{ data: {!! json_encode($typeValues, JSON_HEX_TAG | JSON_HEX_AMP) !!}, backgroundColor: {!! json_encode($doughnutColors, JSON_HEX_TAG | JSON_HEX_AMP) !!},
      borderWidth: 2, borderColor: '#fff', hoverOffset: 4 }]
  },
  options: {
    cutout: '72%', responsive: true,
    plugins: {
      legend: { display: false },
      tooltip: { callbacks: { label: ctx => ` ${ctx.label}: ${ctx.parsed}` } }
    }
  }
});
@endif

// ── Bar chart: status ───────────────────────────────────────────────────────
@if(array_sum($assetsByStatus) > 0)
@php
$statusKeys   = array_keys($assetsByStatus);
$statusValues = array_values($assetsByStatus);
$barLabels    = array_map(fn($k) => $statusLabels[$k] ?? ucfirst($k), $statusKeys);
$barColors    = array_map(fn($k) => $statusColors[$k] ?? '#94a3b8', $statusKeys);
@endphp
new Chart(document.getElementById('statusChart'), {
  type: 'bar',
  data: {
    labels: {!! json_encode($barLabels, JSON_HEX_TAG | JSON_HEX_AMP) !!},
    datasets: [{ label: 'Assets', data: {!! json_encode($statusValues, JSON_HEX_TAG | JSON_HEX_AMP) !!},
      backgroundColor: {!! json_encode($barColors, JSON_HEX_TAG | JSON_HEX_AMP) !!}, borderRadius: 6, borderSkipped: false }]
  },
  options: {
    responsive: true, maintainAspectRatio: false, indexAxis: 'y',
    plugins: { legend: { display: false } },
    scales: {
      x: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f3f4f6' }, border: { display: false } },
      y: { grid: { display: false }, border: { display: false } }
    }
  }
});
@endif
</script>
@endpush
@endsection
