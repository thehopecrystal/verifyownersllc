@extends('layouts.app')
@section('title', 'Agent Portal')
@section('page-title', 'Agent Portal')

@section('content')
<div class="space-y-6">

    {{-- ── Stats Cards ─────────────────────────────────────────────────────── --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
            <div class="flex items-center justify-between mb-3">
                <p class="text-sm text-gray-500 font-medium">Total Clients</p>
                <div class="w-9 h-9 bg-blue-50 rounded-xl flex items-center justify-center">
                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                </div>
            </div>
            <p class="text-3xl font-black text-gray-900">{{ $stats['clientCount'] }}</p>
            <p class="text-xs text-gray-400 mt-1">Active clients</p>
        </div>

        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
            <div class="flex items-center justify-between mb-3">
                <p class="text-sm text-gray-500 font-medium">Assets Managed</p>
                <div class="w-9 h-9 bg-emerald-50 rounded-xl flex items-center justify-center">
                    <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                    </svg>
                </div>
            </div>
            <p class="text-3xl font-black text-gray-900">{{ $stats['totalAssets'] }}</p>
            <p class="text-xs text-gray-400 mt-1">Across all clients</p>
        </div>

        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
            <div class="flex items-center justify-between mb-3">
                <p class="text-sm text-gray-500 font-medium">Commissions</p>
                <div class="w-9 h-9 bg-amber-50 rounded-xl flex items-center justify-center">
                    <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <p class="text-3xl font-black text-gray-900">₦{{ number_format($stats['pendingCommissions'], 2) }}</p>
            <p class="text-xs text-gray-400 mt-1">Total earned</p>
        </div>
    </div>

    {{-- ── Add Client Form + Client List ──────────────────────────────────── --}}
    <div class="grid lg:grid-cols-3 gap-6">

        {{-- Add Client --}}
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <h3 class="font-semibold text-gray-900 mb-4">Add Client</h3>
            <form method="POST" action="{{ route('agent.clients.add') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">
                        Client Email Address
                    </label>
                    <input type="email" name="email" value="{{ old('email') }}" required
                           placeholder="client@example.com"
                           class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    @error('email')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">
                        Commission Rate (%)
                    </label>
                    <input type="number" name="commission_rate" value="{{ old('commission_rate', 0) }}"
                           min="0" max="100" step="0.01" placeholder="e.g. 5"
                           class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">
                        Notes (optional)
                    </label>
                    <textarea name="notes" rows="2" placeholder="Internal notes..."
                              class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none">{{ old('notes') }}</textarea>
                </div>
                <button type="submit"
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2.5 px-4 rounded-xl text-sm transition-colors">
                    Add Client
                </button>
            </form>
        </div>

        {{-- Client List --}}
        <div class="lg:col-span-2 bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100">
                <h3 class="font-semibold text-gray-900">My Clients</h3>
                <p class="text-gray-400 text-xs mt-0.5">{{ $clients->total() }} {{ Str::plural('client', $clients->total()) }} total</p>
            </div>

            @if($clients->isEmpty())
            <div class="py-12 text-center">
                <p class="text-gray-400 text-sm">No clients yet. Add your first client above.</p>
            </div>
            @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 border-b border-gray-100">
                        <tr>
                            <th class="text-left text-xs font-semibold text-gray-400 uppercase tracking-wider px-6 py-3">Client</th>
                            <th class="text-center text-xs font-semibold text-gray-400 uppercase tracking-wider px-4 py-3">Assets</th>
                            <th class="text-center text-xs font-semibold text-gray-400 uppercase tracking-wider px-4 py-3">Rate</th>
                            <th class="text-left text-xs font-semibold text-gray-400 uppercase tracking-wider px-4 py-3">Status</th>
                            <th class="text-right text-xs font-semibold text-gray-400 uppercase tracking-wider px-6 py-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @foreach($clients as $relation)
                        <tr class="hover:bg-gray-50/50">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <img src="{{ $relation->client->avatar_url }}" alt=""
                                         class="w-8 h-8 rounded-full object-cover flex-shrink-0">
                                    <div>
                                        <p class="font-semibold text-gray-900">{{ $relation->client->name }}</p>
                                        <p class="text-gray-400 text-xs">{{ $relation->client->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-4 text-center">
                                <span class="font-semibold text-gray-900">{{ $relation->client->assets->count() }}</span>
                            </td>
                            <td class="px-4 py-4 text-center text-gray-600 font-mono text-sm">
                                {{ $relation->commission_rate }}%
                            </td>
                            <td class="px-4 py-4">
                                <span class="inline-flex items-center gap-1 text-xs font-semibold px-2.5 py-1 rounded-full
                                    {{ $relation->status === 'active' ? 'text-emerald-700 bg-emerald-50 border border-emerald-200' : 'text-gray-500 bg-gray-100 border border-gray-200' }}">
                                    {{ ucfirst($relation->status) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <form method="POST" action="{{ route('agent.clients.remove', $relation) }}"
                                      onsubmit="return confirm('Remove this client?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-500 hover:text-red-700 text-xs font-semibold transition-colors">
                                        Remove
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($clients->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">
                {{ $clients->links() }}
            </div>
            @endif
            @endif
        </div>
    </div>
</div>
@endsection
