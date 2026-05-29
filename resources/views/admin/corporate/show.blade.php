@extends('layouts.admin')
@section('title', $account->name . ' — Admin')
@section('page-title', $account->name)

@section('content')
<div class="space-y-6">

    {{-- Breadcrumb --}}
    <div class="flex items-center gap-2 text-sm text-gray-400">
        <a href="{{ route('admin.corporate.index') }}" class="hover:text-gray-700 transition-colors">Corporate Accounts</a>
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
        </svg>
        <span class="text-gray-700 font-medium">{{ $account->name }}</span>
    </div>

    {{-- Account Info Card --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="bg-gradient-to-r from-slate-800 to-slate-700 px-6 py-5 flex items-start justify-between">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 bg-white/10 border border-white/20 rounded-2xl flex items-center justify-center text-2xl font-black text-white">
                    {{ strtoupper(substr($account->name, 0, 2)) }}
                </div>
                <div>
                    <h2 class="text-white font-bold text-xl">{{ $account->name }}</h2>
                    <p class="text-slate-300 text-sm">RC: {{ $account->rc_number }}</p>
                </div>
            </div>
            <span class="inline-flex items-center gap-1.5 text-xs font-bold px-3 py-1.5 rounded-full
                         {{ $account->status === 'active' ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'bg-red-500/20 text-red-300 border border-red-500/30' }}">
                <span class="w-1.5 h-1.5 rounded-full {{ $account->status === 'active' ? 'bg-emerald-400' : 'bg-red-400' }}"></span>
                {{ ucfirst($account->status) }}
            </span>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-gray-100">
            @foreach([
                ['label' => 'Owner', 'value' => $account->owner->name . ' (' . $account->owner->email . ')'],
                ['label' => 'Email', 'value' => $account->email ?? '—'],
                ['label' => 'Phone', 'value' => $account->phone ?? '—'],
                ['label' => 'Plan', 'value' => $account->plan?->name ?? 'No Plan'],
            ] as $info)
            <div class="px-6 py-4">
                <p class="text-xs text-gray-400 font-semibold uppercase tracking-wider mb-1">{{ $info['label'] }}</p>
                <p class="text-gray-900 font-semibold text-sm">{{ $info['value'] }}</p>
            </div>
            @endforeach
        </div>

        @if($account->description || $account->address)
        <div class="px-6 pb-5 border-t border-gray-100 pt-4">
            @if($account->description)
            <p class="text-gray-600 text-sm leading-relaxed mb-2">{{ $account->description }}</p>
            @endif
            @if($account->address)
            <p class="text-gray-400 text-xs">{{ $account->address }}</p>
            @endif
        </div>
        @endif
    </div>

    {{-- Stats Row --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach([
            ['label' => 'Total Members', 'value' => $members->total(), 'color' => 'blue'],
            ['label' => 'Member Limit', 'value' => $account->member_limit ?? 'Unlimited', 'color' => 'slate'],
            ['label' => 'Asset Limit', 'value' => $account->asset_limit ?? 'Unlimited', 'color' => 'slate'],
            ['label' => 'Created', 'value' => $account->created_at->format('d M Y'), 'color' => 'slate'],
        ] as $stat)
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm px-4 py-3">
            <p class="text-xs text-gray-400 font-medium uppercase tracking-wider mb-1">{{ $stat['label'] }}</p>
            <p class="font-bold text-gray-900">{{ $stat['value'] }}</p>
        </div>
        @endforeach
    </div>

    {{-- Members Table --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100">
            <h3 class="font-semibold text-gray-900">Members ({{ $members->total() }})</h3>
        </div>

        @if($members->isEmpty())
        <div class="py-12 text-center">
            <p class="text-gray-400 text-sm">No members in this account.</p>
        </div>
        @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="text-left text-xs font-semibold text-gray-400 uppercase tracking-wider px-6 py-3">Member</th>
                        <th class="text-center text-xs font-semibold text-gray-400 uppercase tracking-wider px-4 py-3">Role</th>
                        <th class="text-center text-xs font-semibold text-gray-400 uppercase tracking-wider px-4 py-3">Can Register</th>
                        <th class="text-center text-xs font-semibold text-gray-400 uppercase tracking-wider px-4 py-3">Can Transfer</th>
                        <th class="text-left text-xs font-semibold text-gray-400 uppercase tracking-wider px-4 py-3">Joined</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach($members as $member)
                    <tr class="hover:bg-gray-50/50">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <img src="{{ $member->user->avatar_url }}" alt=""
                                     class="w-8 h-8 rounded-full object-cover flex-shrink-0">
                                <div>
                                    <p class="font-semibold text-gray-900">{{ $member->user->name }}</p>
                                    <p class="text-gray-400 text-xs">{{ $member->user->email }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-4 text-center">
                            @php $roleColors = ['admin'=>'purple','member'=>'blue','viewer'=>'gray']; $rc = $roleColors[$member->role] ?? 'gray'; @endphp
                            <span class="text-xs font-bold px-2.5 py-1 rounded-full text-{{ $rc }}-700 bg-{{ $rc }}-50 border border-{{ $rc }}-200">
                                {{ ucfirst($member->role) }}
                            </span>
                        </td>
                        <td class="px-4 py-4 text-center">
                            @if($member->can_register_assets)
                            <svg class="w-4 h-4 text-emerald-500 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                            </svg>
                            @else
                            <svg class="w-4 h-4 text-gray-300 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                            @endif
                        </td>
                        <td class="px-4 py-4 text-center">
                            @if($member->can_initiate_transfers)
                            <svg class="w-4 h-4 text-emerald-500 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                            </svg>
                            @else
                            <svg class="w-4 h-4 text-gray-300 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                            @endif
                        </td>
                        <td class="px-4 py-4 text-gray-400 text-xs">
                            {{ $member->joined_at?->format('d M Y') ?? '—' }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($members->hasPages())
        <div class="px-6 py-4 border-t border-gray-100">
            {{ $members->links() }}
        </div>
        @endif
        @endif
    </div>

    {{-- Assets Table --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100">
            <h3 class="font-semibold text-gray-900">Assets ({{ $assets->total() }})</h3>
        </div>

        @if($assets->isEmpty())
        <div class="py-12 text-center">
            <p class="text-gray-400 text-sm">No assets associated with this account.</p>
        </div>
        @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="text-left text-xs font-semibold text-gray-400 uppercase tracking-wider px-6 py-3">Asset</th>
                        <th class="text-left text-xs font-semibold text-gray-400 uppercase tracking-wider px-4 py-3">Type</th>
                        <th class="text-left text-xs font-semibold text-gray-400 uppercase tracking-wider px-4 py-3">Status</th>
                        <th class="text-left text-xs font-semibold text-gray-400 uppercase tracking-wider px-4 py-3">Owner</th>
                        <th class="text-left text-xs font-semibold text-gray-400 uppercase tracking-wider px-4 py-3">Registered</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach($assets as $asset)
                    <tr class="hover:bg-gray-50/50">
                        <td class="px-6 py-4">
                            <p class="font-semibold text-gray-900">{{ $asset->title }}</p>
                            <p class="text-gray-400 text-xs font-mono">{{ $asset->asset_number }}</p>
                        </td>
                        <td class="px-4 py-4 text-gray-500">{{ $asset->asset_type_label }}</td>
                        <td class="px-4 py-4">
                            <span class="inline-flex text-xs font-semibold px-2.5 py-1 rounded-full
                                text-{{ $asset->status_color }}-700 bg-{{ $asset->status_color }}-50 border border-{{ $asset->status_color }}-200">
                                {{ ucfirst($asset->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-4 text-gray-600">{{ $asset->owner->name }}</td>
                        <td class="px-4 py-4 text-gray-400 text-xs">{{ $asset->created_at->format('d M Y') }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($assets->hasPages())
        <div class="px-6 py-4 border-t border-gray-100">
            {{ $assets->links() }}
        </div>
        @endif
        @endif
    </div>
</div>
@endsection
