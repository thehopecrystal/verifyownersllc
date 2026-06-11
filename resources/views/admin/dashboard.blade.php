@extends('layouts.admin')
@section('title', 'Admin Dashboard')
@section('page-title', 'Admin Dashboard')

@section('content')
@php
$stageLabels = [
    'document_submission'   => 'Doc. Submission',
    'document_review'       => 'Doc. Review',
    'field_inspection'      => 'Field Inspection',
    'government_verification'=> 'Govt. Verification',
    'final_approval'        => 'Final Approval',
];
$assetTypeLabels = [
    'land'=>'Land','building'=>'Building','vehicle'=>'Vehicle',
    'electronics'=>'Electronics','commercial_equipment'=>'Commercial',
    'agricultural'=>'Agricultural','corporate'=>'Corporate',
];
$assetTypeColors = [
    'land'=>'#10b981','building'=>'#f59e0b','vehicle'=>'#3b82f6',
    'electronics'=>'#8b5cf6','commercial_equipment'=>'#ef4444',
    'agricultural'=>'#14b8a6','corporate'=>'#6366f1',
];
$verStatusColors = [
    'draft'=>'#94a3b8','pending'=>'#f59e0b','in_review'=>'#3b82f6',
    'inspection_scheduled'=>'#a855f7','government_review'=>'#f97316',
    'approved'=>'#10b981','rejected'=>'#ef4444',
];
$monthlyLabels = collect($monthly)->pluck('label');
@endphp

<div class="space-y-6">

    {{-- ── Welcome banner ── --}}
    <div class="relative overflow-hidden bg-gradient-to-r from-slate-800 via-slate-900 to-indigo-900 rounded-2xl p-6 text-white shadow-xl">
        <div class="absolute -top-10 -right-10 w-48 h-48 bg-white/5 rounded-full"></div>
        <div class="absolute -bottom-8 right-32 w-28 h-28 bg-amber-500/10 rounded-full"></div>
        <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <p class="text-slate-400 text-sm font-medium">{{ now()->format('l, d F Y') }}</p>
                <h2 class="text-2xl font-bold mt-1 text-white">
                    Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening') }},
                    {{ Str::words(auth()->user()->name, 1, '') }}!
                </h2>
                <p class="text-slate-400 text-sm mt-1">VerifyOwners Admin Panel &mdash; Africa's Trusted Asset &amp; Ownership Verification Network</p>
            </div>
            <div class="flex flex-wrap gap-3 flex-shrink-0">
                <a href="{{ route('admin.verifications.index') }}"
                   class="inline-flex items-center gap-2 bg-amber-500 hover:bg-amber-400 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition-colors shadow shadow-amber-500/20">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                    Review Queue
                    @if(($stats['pending_verifications'] + $stats['in_review']) > 0)
                    <span class="bg-white/20 text-white text-xs font-bold px-1.5 py-0.5 rounded-full">{{ $stats['pending_verifications'] + $stats['in_review'] }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.users.index') }}"
                   class="inline-flex items-center gap-2 bg-white/10 hover:bg-white/20 border border-white/20 text-white text-xs font-medium px-4 py-2.5 rounded-xl transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197"/></svg>
                    Manage Users
                </a>
            </div>
        </div>
    </div>

    {{-- ── Stats row (4 cards) ── --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="stat-card border-l-4 border-blue-500">
            <div class="flex items-center justify-between mb-2">
                <div class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Total Users</div>
                <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center">
                    <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                </div>
            </div>
            <div class="text-3xl font-extrabold text-gray-900">{{ number_format($stats['total_users']) }}</div>
            <a href="{{ route('admin.users.index') }}" class="text-blue-600 text-xs mt-2 block hover:underline">Manage users →</a>
        </div>

        <div class="stat-card border-l-4 border-indigo-500">
            <div class="flex items-center justify-between mb-2">
                <div class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Total Assets</div>
                <div class="w-8 h-8 bg-indigo-100 rounded-lg flex items-center justify-center">
                    <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                </div>
            </div>
            <div class="text-3xl font-extrabold text-gray-900">{{ number_format($stats['total_assets']) }}</div>
            <div class="text-xs text-gray-400 mt-2">Registered on platform</div>
        </div>

        <div class="stat-card border-l-4 border-yellow-500">
            <div class="flex items-center justify-between mb-2">
                <div class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Pending Reviews</div>
                <div class="w-8 h-8 bg-yellow-100 rounded-lg flex items-center justify-center">
                    <svg class="w-4 h-4 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <div class="text-3xl font-extrabold text-gray-900">{{ number_format($stats['pending_verifications'] + $stats['in_review']) }}</div>
            <a href="{{ route('admin.verifications.index') }}?status=pending" class="text-yellow-600 text-xs mt-2 block hover:underline">Review now →</a>
        </div>

        <div class="stat-card border-l-4 border-purple-500">
            <div class="flex items-center justify-between mb-2">
                <div class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Pending Transfers</div>
                <div class="w-8 h-8 bg-purple-100 rounded-lg flex items-center justify-center">
                    <svg class="w-4 h-4 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                </div>
            </div>
            <div class="text-3xl font-extrabold text-gray-900">{{ number_format($stats['pending_transfers']) }}</div>
            <a href="{{ route('admin.transfers.index') }}" class="text-purple-600 text-xs mt-2 block hover:underline">View transfers →</a>
        </div>
    </div>

    {{-- ── Charts row 1 ── --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

        {{-- Verification trend (line) --}}
        <div class="lg:col-span-2 card">
            <div class="card-header">
                <div>
                    <h3 class="text-base font-semibold text-gray-900">Verification Trend</h3>
                    <p class="text-xs text-gray-400 mt-0.5">Submitted vs approved vs rejected — last 6 months</p>
                </div>
                <div class="flex gap-3 text-xs text-gray-500">
                    <span class="flex items-center gap-1"><span class="inline-block w-3 h-0.5 bg-blue-500 rounded"></span>Submitted</span>
                    <span class="flex items-center gap-1"><span class="inline-block w-3 h-0.5 bg-green-500 rounded"></span>Approved</span>
                    <span class="flex items-center gap-1"><span class="inline-block w-3 h-0.5 bg-red-400 rounded"></span>Rejected</span>
                </div>
            </div>
            <div class="card-body pt-2"><canvas id="verTrendChart" height="110"></canvas></div>
        </div>

        {{-- Asset type doughnut --}}
        <div class="card">
            <div class="card-header">
                <div>
                    <h3 class="text-base font-semibold text-gray-900">Assets by Type</h3>
                    <p class="text-xs text-gray-400 mt-0.5">{{ array_sum($assetsByType) }} total</p>
                </div>
            </div>
            <div class="card-body pt-2 flex flex-col items-center">
                @if(array_sum($assetsByType) > 0)
                <div class="relative w-40 h-40">
                    <canvas id="assetTypeChart"></canvas>
                    <div class="absolute inset-0 flex flex-col items-center justify-center">
                        <span class="text-2xl font-extrabold text-gray-900">{{ array_sum($assetsByType) }}</span>
                        <span class="text-xs text-gray-400">assets</span>
                    </div>
                </div>
                <div class="mt-3 w-full space-y-1.5">
                    @foreach($assetsByType as $type => $count)
                    <div class="flex items-center justify-between text-xs">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full" style="background:{{ $assetTypeColors[$type] ?? '#94a3b8' }}"></span>
                            <span class="text-gray-600">{{ $assetTypeLabels[$type] ?? ucfirst($type) }}</span>
                        </div>
                        <span class="font-semibold text-gray-900">{{ $count }}</span>
                    </div>
                    @endforeach
                </div>
                @else
                <div class="flex flex-col items-center justify-center h-40 text-gray-300 text-xs">No assets yet</div>
                @endif
            </div>
        </div>
    </div>

    {{-- ── Charts row 2 ── --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

        {{-- Verification status bar --}}
        <div class="card">
            <div class="card-header">
                <h3 class="text-base font-semibold text-gray-900">Verification Status</h3>
            </div>
            <div class="card-body pt-2">
                @if(array_sum($verificationByStatus) > 0)
                <canvas id="verStatusChart" height="180"></canvas>
                @else
                <div class="flex items-center justify-center h-32 text-gray-300 text-xs">No data</div>
                @endif
            </div>
        </div>

        {{-- Stage pipeline --}}
        <div class="card">
            <div class="card-header">
                <div>
                    <h3 class="text-base font-semibold text-gray-900">Active Pipeline</h3>
                    <p class="text-xs text-gray-400 mt-0.5">In-progress by stage</p>
                </div>
            </div>
            <div class="card-body pt-2">
                @if(array_sum($verificationByStage) > 0)
                <canvas id="stageChart" height="180"></canvas>
                @else
                <div class="flex items-center justify-center h-32 text-gray-300 text-xs">No active verifications</div>
                @endif
            </div>
        </div>

        {{-- New users trend --}}
        <div class="card">
            <div class="card-header">
                <div>
                    <h3 class="text-base font-semibold text-gray-900">New Registrations</h3>
                    <p class="text-xs text-gray-400 mt-0.5">Users joined — last 6 months</p>
                </div>
            </div>
            <div class="card-body pt-2"><canvas id="usersChart" height="180"></canvas></div>
        </div>
    </div>

    {{-- ── Data tables ── --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Pending verifications --}}
        <div class="lg:col-span-2 card">
            <div class="card-header">
                <h3 class="font-semibold text-gray-900">Pending Verification Requests</h3>
                <a href="{{ route('admin.verifications.index') }}" class="text-sm text-blue-600 hover:underline">View all</a>
            </div>
            @if($recentVerifications->count() > 0)
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr><th>Reference</th><th>Asset</th><th>Requester</th><th>Stage</th><th>Status</th><th>Age</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach($recentVerifications as $v)
                        <tr>
                            <td class="font-mono text-xs text-blue-700">{{ $v->reference }}</td>
                            <td>
                                <div class="font-medium text-sm text-gray-900 max-w-32 truncate">{{ $v->asset->title }}</div>
                                <div class="text-xs text-gray-400">{{ $v->asset->asset_type_label }}</div>
                            </td>
                            <td>
                                <div class="flex items-center gap-2">
                                    <img src="{{ $v->requester->avatar_url }}" class="w-6 h-6 rounded-full" alt="">
                                    <span class="text-sm text-gray-900">{{ Str::words($v->requester->name, 1) }}</span>
                                </div>
                            </td>
                            <td>
                                <div class="text-xs text-gray-600">{{ $v->stage_label }}</div>
                                <div class="w-16 bg-gray-200 rounded-full h-1 mt-1">
                                    <div class="bg-blue-500 h-1 rounded-full" style="width:{{ ($v->stage_order/5)*100 }}%"></div>
                                </div>
                            </td>
                            <td><span class="badge badge-{{ $v->status_color }}">{{ $v->status_label }}</span></td>
                            <td class="text-xs text-gray-400">{{ $v->created_at->diffForHumans(null, true) }}</td>
                            <td><a href="{{ route('admin.verifications.show', $v) }}" class="btn-primary btn-sm">Review</a></td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
            <div class="card-body text-center py-8 text-gray-400 text-sm">No pending verifications 🎉</div>
            @endif
        </div>

        {{-- Side panel --}}
        <div class="space-y-5">
            {{-- Revenue --}}
            <div class="card">
                <div class="card-header"><h3 class="font-semibold text-gray-900 text-sm">Revenue</h3></div>
                <div class="card-body space-y-3">
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-gray-500">Total</span>
                        <span class="font-bold text-gray-900">₦{{ number_format($stats['total_revenue'], 0) }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-gray-500">This Month</span>
                        <span class="font-semibold text-green-700">₦{{ number_format($stats['monthly_revenue'], 0) }}</span>
                    </div>
                    @if($stats['stolen_active'] > 0)
                    <div class="flex justify-between items-center pt-2 border-t border-gray-100">
                        <span class="text-sm text-red-600 flex items-center gap-1">🔴 Stolen Reports</span>
                        <span class="font-bold text-red-700">{{ $stats['stolen_active'] }} active</span>
                    </div>
                    @endif
                </div>
            </div>

            {{-- Recent users --}}
            <div class="card">
                <div class="card-header">
                    <h3 class="font-semibold text-gray-900 text-sm">New Users</h3>
                    <a href="{{ route('admin.users.index') }}" class="text-xs text-blue-600 hover:underline">All →</a>
                </div>
                <div class="divide-y divide-gray-50">
                    @foreach($recentUsers as $user)
                    <div class="flex items-center gap-3 px-4 py-2.5">
                        <img src="{{ $user->avatar_url }}" class="w-8 h-8 rounded-full" alt="">
                        <div class="flex-1 min-w-0">
                            <div class="text-sm font-medium text-gray-900 truncate">{{ $user->name }}</div>
                            <div class="text-xs text-gray-400">{{ $user->created_at->diffForHumans() }}</div>
                        </div>
                        <span class="badge {{ $user->kyc_status==='verified' ? 'badge-green' : 'badge-gray' }} text-xs">{{ ucfirst($user->kyc_status) }}</span>
                    </div>
                    @endforeach
                </div>
            </div>

            {{-- Pending transfers --}}
            @if($recentTransfers->count() > 0)
            <div class="card">
                <div class="card-header">
                    <h3 class="font-semibold text-gray-900 text-sm">Pending Transfers</h3>
                    <a href="{{ route('admin.transfers.index') }}" class="text-xs text-blue-600 hover:underline">All →</a>
                </div>
                <div class="divide-y divide-gray-50">
                    @foreach($recentTransfers as $t)
                    <div class="px-4 py-3">
                        <div class="text-sm font-medium text-gray-900 truncate">{{ $t->asset->title }}</div>
                        <div class="text-xs text-gray-400 mt-0.5">→ {{ $t->new_owner_name }}</div>
                        <div class="flex items-center justify-between mt-1.5">
                            <span class="badge badge-{{ $t->status_color }} text-xs">{{ $t->status_label }}</span>
                            <a href="{{ route('admin.transfers.show', $t) }}" class="text-xs text-blue-600 hover:underline">Review</a>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </div>

    {{-- Activity log --}}
    <div class="card">
        <div class="card-header"><h3 class="font-semibold text-gray-900">Recent Activity</h3></div>
        <div class="divide-y divide-gray-50">
            @foreach($recentActivity as $log)
            <div class="flex items-center gap-4 px-6 py-3">
                <div class="w-7 h-7 bg-slate-100 rounded-full flex items-center justify-center flex-shrink-0">
                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="text-sm text-gray-700">
                        <span class="font-medium">{{ $log->user?->name ?? 'System' }}</span>
                        {{ $log->description }}
                    </div>
                    <div class="text-xs text-gray-400">{{ $log->created_at->diffForHumans() }}</div>
                </div>
                <span class="text-xs text-gray-300 font-mono hidden sm:block">{{ str_replace('_',' ',$log->action) }}</span>
            </div>
            @endforeach
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
Chart.defaults.font.family = 'Inter, system-ui, sans-serif';
Chart.defaults.color = '#6b7280';

// ── 1. Verification trend (line) ─────────────────────────────────────────────
new Chart(document.getElementById('verTrendChart'), {
  type: 'line',
  data: {
    labels: {!! json_encode($monthlyLabels, JSON_HEX_TAG | JSON_HEX_AMP) !!},
    datasets: [
      { label: 'Submitted', data: {!! json_encode(collect($monthly)->pluck('submitted'), JSON_HEX_TAG | JSON_HEX_AMP) !!},
        borderColor:'#3b82f6', backgroundColor:'rgba(59,130,246,0.07)', tension:0.4, fill:true,
        pointBackgroundColor:'#3b82f6', pointRadius:4, pointHoverRadius:6 },
      { label: 'Approved',  data: {!! json_encode(collect($monthly)->pluck('approved'), JSON_HEX_TAG | JSON_HEX_AMP) !!},
        borderColor:'#10b981', backgroundColor:'rgba(16,185,129,0.07)', tension:0.4, fill:true,
        pointBackgroundColor:'#10b981', pointRadius:4, pointHoverRadius:6 },
      { label: 'Rejected',  data: {!! json_encode(collect($monthly)->pluck('rejected'), JSON_HEX_TAG | JSON_HEX_AMP) !!},
        borderColor:'#f87171', backgroundColor:'rgba(248,113,113,0.07)', tension:0.4, fill:true,
        pointBackgroundColor:'#f87171', pointRadius:4, pointHoverRadius:6 },
    ]
  },
  options: {
    responsive:true, maintainAspectRatio:true,
    plugins:{ legend:{ display:false } },
    scales:{
      x:{ grid:{ display:false }, border:{ display:false } },
      y:{ beginAtZero:true, ticks:{ precision:0 }, grid:{ color:'#f3f4f6' }, border:{ display:false } }
    }
  }
});

// ── 2. Asset type doughnut ───────────────────────────────────────────────────
@if(array_sum($assetsByType) > 0)
@php
$dKeys   = array_keys($assetsByType);
$dVals   = array_values($assetsByType);
$dLabels = array_map(fn($k) => $assetTypeLabels[$k] ?? ucfirst($k), $dKeys);
$dColors = array_map(fn($k) => $assetTypeColors[$k] ?? '#94a3b8', $dKeys);
@endphp
new Chart(document.getElementById('assetTypeChart'), {
  type: 'doughnut',
  data: {
    labels: {!! json_encode($dLabels, JSON_HEX_TAG | JSON_HEX_AMP) !!},
    datasets:[{ data:{!! json_encode($dVals, JSON_HEX_TAG | JSON_HEX_AMP) !!}, backgroundColor:{!! json_encode($dColors, JSON_HEX_TAG | JSON_HEX_AMP) !!},
      borderWidth:2, borderColor:'#fff', hoverOffset:4 }]
  },
  options:{ cutout:'72%', responsive:true,
    plugins:{ legend:{ display:false },
      tooltip:{ callbacks:{ label: ctx => ` ${ctx.label}: ${ctx.parsed}` }} }
  }
});
@endif

// ── 3. Verification status (horizontal bar) ──────────────────────────────────
@if(array_sum($verificationByStatus) > 0)
@php
$vsKeys   = array_keys($verificationByStatus);
$vsVals   = array_values($verificationByStatus);
$vsLabels = array_map(fn($k) => str_replace('_',' ',ucfirst($k)), $vsKeys);
$vsColors = array_map(fn($k) => $verStatusColors[$k] ?? '#94a3b8', $vsKeys);
@endphp
new Chart(document.getElementById('verStatusChart'), {
  type: 'bar',
  data: {
    labels: {!! json_encode($vsLabels, JSON_HEX_TAG | JSON_HEX_AMP) !!},
    datasets:[{ data:{!! json_encode($vsVals, JSON_HEX_TAG | JSON_HEX_AMP) !!}, backgroundColor:{!! json_encode($vsColors, JSON_HEX_TAG | JSON_HEX_AMP) !!},
      borderRadius:5, borderSkipped:false }]
  },
  options:{
    responsive:true, maintainAspectRatio:false, indexAxis:'y',
    plugins:{ legend:{ display:false } },
    scales:{
      x:{ beginAtZero:true, ticks:{ precision:0 }, grid:{ color:'#f3f4f6' }, border:{ display:false } },
      y:{ grid:{ display:false }, border:{ display:false }, ticks:{ font:{ size:11 } } }
    }
  }
});
@endif

// ── 4. Stage pipeline (bar) ──────────────────────────────────────────────────
@if(array_sum($verificationByStage) > 0)
@php
$spKeys   = array_keys($verificationByStage);
$spVals   = array_values($verificationByStage);
$spLabels = array_map(fn($k) => $stageLabels[$k] ?? ucfirst(str_replace('_',' ',$k)), $spKeys);
@endphp
new Chart(document.getElementById('stageChart'), {
  type: 'bar',
  data: {
    labels: {!! json_encode($spLabels, JSON_HEX_TAG | JSON_HEX_AMP) !!},
    datasets:[{ data:{!! json_encode($spVals, JSON_HEX_TAG | JSON_HEX_AMP) !!},
      backgroundColor:'rgba(99,102,241,0.8)', borderRadius:5, borderSkipped:false }]
  },
  options:{
    responsive:true, maintainAspectRatio:false, indexAxis:'y',
    plugins:{ legend:{ display:false } },
    scales:{
      x:{ beginAtZero:true, ticks:{ precision:0 }, grid:{ color:'#f3f4f6' }, border:{ display:false } },
      y:{ grid:{ display:false }, border:{ display:false }, ticks:{ font:{ size:10 } } }
    }
  }
});
@endif

// ── 5. New users trend (bar) ─────────────────────────────────────────────────
new Chart(document.getElementById('usersChart'), {
  type: 'bar',
  data: {
    labels: {!! json_encode($monthlyLabels, JSON_HEX_TAG | JSON_HEX_AMP) !!},
    datasets:[{ label:'New Users', data:{!! json_encode($monthlyUsers, JSON_HEX_TAG | JSON_HEX_AMP) !!},
      backgroundColor:'rgba(16,185,129,0.75)', borderRadius:6, borderSkipped:false }]
  },
  options:{
    responsive:true, maintainAspectRatio:false,
    plugins:{ legend:{ display:false } },
    scales:{
      x:{ grid:{ display:false }, border:{ display:false } },
      y:{ beginAtZero:true, ticks:{ precision:0 }, grid:{ color:'#f3f4f6' }, border:{ display:false } }
    }
  }
});
</script>
@endpush
@endsection
