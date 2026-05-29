@extends('layouts.admin')
@section('title', 'Corporate Accounts')
@section('page-title', 'Corporate Accounts')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-lg font-semibold text-gray-900">All Corporate Accounts</h2>
            <p class="text-gray-500 text-sm mt-0.5">{{ $accounts->total() }} {{ Str::plural('account', $accounts->total()) }} registered</p>
        </div>
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        @if($accounts->isEmpty())
        <div class="py-16 text-center">
            <p class="text-gray-400 text-sm">No corporate accounts registered yet.</p>
        </div>
        @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="text-left text-xs font-semibold text-gray-400 uppercase tracking-wider px-6 py-3">Company</th>
                        <th class="text-left text-xs font-semibold text-gray-400 uppercase tracking-wider px-4 py-3">Owner</th>
                        <th class="text-left text-xs font-semibold text-gray-400 uppercase tracking-wider px-4 py-3">RC Number</th>
                        <th class="text-center text-xs font-semibold text-gray-400 uppercase tracking-wider px-4 py-3">Members</th>
                        <th class="text-left text-xs font-semibold text-gray-400 uppercase tracking-wider px-4 py-3">Plan</th>
                        <th class="text-left text-xs font-semibold text-gray-400 uppercase tracking-wider px-4 py-3">Status</th>
                        <th class="text-left text-xs font-semibold text-gray-400 uppercase tracking-wider px-4 py-3">Created</th>
                        <th class="text-right text-xs font-semibold text-gray-400 uppercase tracking-wider px-6 py-3">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach($accounts as $account)
                    <tr class="hover:bg-gray-50/50 transition-colors">
                        <td class="px-6 py-4">
                            <p class="font-semibold text-gray-900">{{ $account->name }}</p>
                            @if($account->email)
                            <p class="text-gray-400 text-xs">{{ $account->email }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-4">
                            <p class="text-gray-700 font-medium">{{ $account->owner->name }}</p>
                            <p class="text-gray-400 text-xs">{{ $account->owner->email }}</p>
                        </td>
                        <td class="px-4 py-4 text-gray-600 font-mono text-xs">{{ $account->rc_number }}</td>
                        <td class="px-4 py-4 text-center">
                            <span class="font-semibold text-gray-900">{{ $account->member_records_count }}</span>
                            @if($account->member_limit)
                            <span class="text-gray-400 text-xs"> / {{ $account->member_limit }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-4 text-gray-500 text-xs">{{ $account->plan?->name ?? '—' }}</td>
                        <td class="px-4 py-4">
                            @php $sc = $account->status === 'active' ? 'emerald' : 'gray'; @endphp
                            <span class="inline-flex items-center gap-1 text-xs font-bold px-2.5 py-1 rounded-full text-{{ $sc }}-700 bg-{{ $sc }}-50 border border-{{ $sc }}-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-{{ $sc }}-400"></span>
                                {{ ucfirst($account->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-4 text-gray-400 text-xs">{{ $account->created_at->format('d M Y') }}</td>
                        <td class="px-6 py-4 text-right">
                            <a href="{{ route('admin.corporate.show', $account) }}"
                               class="text-blue-600 hover:text-blue-800 text-xs font-semibold transition-colors">
                                View
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($accounts->hasPages())
        <div class="px-6 py-4 border-t border-gray-100">
            {{ $accounts->links() }}
        </div>
        @endif
        @endif
    </div>
</div>
@endsection
