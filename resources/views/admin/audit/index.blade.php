@extends('layouts.admin')
@section('title', 'Audit Trail')
@section('page-title', 'Audit Trail')

@section('content')
<div class="space-y-5">

    {{-- ── Filters ── --}}
    <div class="card">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.audit.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                <div>
                    <label class="form-label">Search user</label>
                    <input type="text" name="search" class="form-input" placeholder="Name or email…"
                           value="{{ request('search') }}">
                </div>
                <div>
                    <label class="form-label">Action</label>
                    <select name="action" class="form-input">
                        <option value="">All actions</option>
                        @foreach($actions as $action)
                        <option value="{{ $action }}" {{ request('action') === $action ? 'selected' : '' }}>
                            {{ ucwords(str_replace('_', ' ', $action)) }}
                        </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Date from</label>
                    <input type="date" name="date_from" class="form-input" value="{{ request('date_from') }}">
                </div>
                <div>
                    <label class="form-label">Date to</label>
                    <input type="date" name="date_to" class="form-input" value="{{ request('date_to') }}">
                </div>
                <div class="sm:col-span-2 lg:col-span-4 flex gap-3">
                    <button type="submit" class="btn-primary">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2a1 1 0 01-.293.707L13 13.414V19a1 1 0 01-.553.894l-4 2A1 1 0 017 21v-7.586L3.293 6.707A1 1 0 013 6V4z"/>
                        </svg>
                        Apply filters
                    </button>
                    @if(request()->hasAny(['search','action','date_from','date_to']))
                    <a href="{{ route('admin.audit.index') }}" class="btn-secondary">Clear</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- ── Results ── --}}
    <div class="card">
        <div class="card-header">
            <h3 class="font-semibold text-gray-900">Activity Log</h3>
            <span class="text-sm text-gray-400">{{ number_format($logs->total()) }} records</span>
        </div>

        @if($logs->count() > 0)
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Timestamp</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Description</th>
                        <th>Model</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($logs as $log)
                    <tr>
                        <td class="text-xs text-gray-500 whitespace-nowrap">
                            <div>{{ $log->created_at->format('d M Y') }}</div>
                            <div class="text-gray-400">{{ $log->created_at->format('H:i:s') }}</div>
                        </td>
                        <td>
                            @if($log->user)
                            <div class="flex items-center gap-2">
                                <img src="{{ $log->user->avatar_url }}" class="w-7 h-7 rounded-full flex-shrink-0" alt="">
                                <div>
                                    <div class="text-sm font-medium text-gray-900">{{ $log->user->name }}</div>
                                    <div class="text-xs text-gray-400 truncate max-w-[140px]">{{ $log->user->email }}</div>
                                </div>
                            </div>
                            @else
                            <span class="text-xs text-gray-400 italic">System</span>
                            @endif
                        </td>
                        <td>
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium
                                {{ str_starts_with($log->action, 'create') ? 'bg-green-100 text-green-700' :
                                   (str_starts_with($log->action, 'delete') ? 'bg-red-100 text-red-700' :
                                   (str_starts_with($log->action, 'update') ? 'bg-blue-100 text-blue-700' :
                                   'bg-gray-100 text-gray-600')) }}">
                                {{ ucwords(str_replace('_', ' ', $log->action)) }}
                            </span>
                        </td>
                        <td class="text-sm text-gray-700 max-w-xs">
                            <span title="{{ $log->description }}">
                                {{ Str::limit($log->description, 80) }}
                            </span>
                        </td>
                        <td class="text-xs text-gray-500">
                            @if($log->model_type)
                            <div class="font-mono">{{ class_basename($log->model_type) }}</div>
                            @if($log->model_id)
                            <div class="text-gray-400">#{{ $log->model_id }}</div>
                            @endif
                            @else
                            <span class="text-gray-300">&mdash;</span>
                            @endif
                        </td>
                        <td class="font-mono text-xs text-gray-400">
                            {{ $log->ip_address ?? '—' }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="px-6 py-4 border-t border-gray-100">
            {{ $logs->links() }}
        </div>

        @else
        <div class="card-body py-16 text-center">
            <div class="w-14 h-14 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-7 h-7 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
            </div>
            <h3 class="text-base font-semibold text-gray-900 mb-1">No audit records found</h3>
            <p class="text-sm text-gray-500">
                @if(request()->hasAny(['search','action','date_from','date_to']))
                Try adjusting your filters.
                @else
                Activity will be logged here as users interact with the platform.
                @endif
            </p>
        </div>
        @endif
    </div>

</div>
@endsection
