@extends('layouts.app')
@section('title', $account->name)
@section('page-title', $account->name)

@section('content')
@php
    $user            = auth()->user();
    $isOwner         = $account->owner_id === $user->id;
    $isAccountAdmin  = $isOwner || $account->memberRecords()
                            ->where('user_id', $user->id)
                            ->where('role', 'admin')
                            ->exists();
@endphp

<div class="space-y-6">

    {{-- ── Account Info Card ─────────────────────────────────────────────── --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="bg-gradient-to-r from-slate-800 to-slate-700 px-6 py-5 flex items-start justify-between">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 bg-white/10 border border-white/20 rounded-2xl flex items-center justify-center text-2xl font-black text-white">
                    {{ strtoupper(substr($account->name, 0, 2)) }}
                </div>
                <div>
                    <h2 class="text-white font-bold text-xl">{{ $account->name }}</h2>
                    @if($account->rc_number)
                    <p class="text-slate-300 text-sm">RC: {{ $account->rc_number }}</p>
                    @endif
                </div>
            </div>
            <span class="inline-flex items-center gap-1.5 text-xs font-bold px-3 py-1.5 rounded-full
                         {{ $account->status === 'active' ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'bg-gray-500/20 text-gray-300 border border-gray-500/30' }}">
                <span class="w-1.5 h-1.5 rounded-full {{ $account->status === 'active' ? 'bg-emerald-400' : 'bg-gray-400' }}"></span>
                {{ ucfirst($account->status) }}
            </span>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-gray-100 px-0">
            @foreach([
                ['label' => 'Owner', 'value' => $account->owner->name],
                ['label' => 'Email', 'value' => $account->email ?? '—'],
                ['label' => 'Phone', 'value' => $account->phone ?? '—'],
                ['label' => 'Members', 'value' => $members->total()],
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
            <p class="text-gray-400 text-xs flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                {{ $account->address }}
            </p>
            @endif
        </div>
        @endif
    </div>

    <div class="grid lg:grid-cols-3 gap-6">

        {{-- ── Add Member Form (admin only) ────────────────────────────────── --}}
        @if($isAccountAdmin)
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <h3 class="font-semibold text-gray-900 mb-4">Add Member</h3>
            <form method="POST" action="{{ route('corporate.members.add', $account) }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">
                        User Email
                    </label>
                    <input type="email" name="email" value="{{ old('email') }}" required
                           placeholder="member@example.com"
                           class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    @error('email')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">
                        Role
                    </label>
                    <select name="role" class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="member" {{ old('role') === 'member' ? 'selected' : '' }}>Member</option>
                        <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                        <option value="viewer" {{ old('role') === 'viewer' ? 'selected' : '' }}>Viewer</option>
                    </select>
                </div>
                <div class="space-y-2">
                    <label class="flex items-center gap-2.5 cursor-pointer">
                        <input type="checkbox" name="can_register_assets" value="1" {{ old('can_register_assets') ? 'checked' : '' }}
                               class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                        <span class="text-sm text-gray-700">Can register assets</span>
                    </label>
                    <label class="flex items-center gap-2.5 cursor-pointer">
                        <input type="checkbox" name="can_initiate_transfers" value="1" {{ old('can_initiate_transfers') ? 'checked' : '' }}
                               class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                        <span class="text-sm text-gray-700">Can initiate transfers</span>
                    </label>
                </div>
                <button type="submit"
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2.5 px-4 rounded-xl text-sm transition-colors">
                    Add Member
                </button>
            </form>
        </div>
        @endif

        {{-- ── Member Table ─────────────────────────────────────────────────── --}}
        <div class="{{ $isAccountAdmin ? 'lg:col-span-2' : 'lg:col-span-3' }} bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100">
                <h3 class="font-semibold text-gray-900">Members ({{ $members->total() }})</h3>
            </div>

            @if($members->isEmpty())
            <div class="py-12 text-center">
                <p class="text-gray-400 text-sm">No members yet.</p>
            </div>
            @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 border-b border-gray-100">
                        <tr>
                            <th class="text-left text-xs font-semibold text-gray-400 uppercase tracking-wider px-6 py-3">Member</th>
                            <th class="text-center text-xs font-semibold text-gray-400 uppercase tracking-wider px-4 py-3">Role</th>
                            <th class="text-center text-xs font-semibold text-gray-400 uppercase tracking-wider px-4 py-3">Permissions</th>
                            <th class="text-left text-xs font-semibold text-gray-400 uppercase tracking-wider px-4 py-3">Joined</th>
                            @if($isAccountAdmin)
                            <th class="text-right text-xs font-semibold text-gray-400 uppercase tracking-wider px-6 py-3">Actions</th>
                            @endif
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
                                @php
                                    $roleColors = ['admin' => 'purple', 'member' => 'blue', 'viewer' => 'gray'];
                                    $rc = $roleColors[$member->role] ?? 'gray';
                                @endphp
                                <span class="text-xs font-bold px-2.5 py-1 rounded-full text-{{ $rc }}-700 bg-{{ $rc }}-50 border border-{{ $rc }}-200">
                                    {{ ucfirst($member->role) }}
                                </span>
                            </td>
                            <td class="px-4 py-4 text-center">
                                <div class="flex justify-center gap-1.5">
                                    <span title="Register assets"
                                          class="inline-flex items-center justify-center w-6 h-6 rounded-full text-xs
                                                 {{ $member->can_register_assets ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-300' }}">
                                        R
                                    </span>
                                    <span title="Initiate transfers"
                                          class="inline-flex items-center justify-center w-6 h-6 rounded-full text-xs
                                                 {{ $member->can_initiate_transfers ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-300' }}">
                                        T
                                    </span>
                                </div>
                            </td>
                            <td class="px-4 py-4 text-gray-400 text-xs">
                                {{ $member->joined_at?->format('d M Y') ?? '—' }}
                            </td>
                            @if($isAccountAdmin)
                            <td class="px-6 py-4 text-right">
                                @if($member->user_id !== $account->owner_id)
                                <form method="POST" action="{{ route('corporate.members.remove', [$member, $account]) }}"
                                      onsubmit="return confirm('Remove this member?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-500 hover:text-red-700 text-xs font-semibold transition-colors">
                                        Remove
                                    </button>
                                </form>
                                @else
                                <span class="text-xs text-gray-300">Owner</span>
                                @endif
                            </td>
                            @endif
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
    </div>

    {{-- ── Shared Assets ─────────────────────────────────────────────────── --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100">
            <h3 class="font-semibold text-gray-900">Shared Assets ({{ $assets->total() }})</h3>
            <p class="text-gray-400 text-xs mt-0.5">Assets registered by members of this account</p>
        </div>

        @if($assets->isEmpty())
        <div class="py-12 text-center">
            <p class="text-gray-400 text-sm">No assets registered under this account yet.</p>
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
