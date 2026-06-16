@extends('layouts.admin')
@section('title', 'KYC Submissions')
@section('page-title', 'KYC Submissions')

@section('content')
<div class="space-y-5">

    {{-- Filter bar --}}
    <div class="card">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.kyc.index') }}" class="flex flex-col sm:flex-row sm:flex-wrap gap-3 sm:items-end">
                <div>
                    <label class="form-label text-xs">Search user</label>
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Name or email..." class="form-input w-full sm:w-56">
                </div>
                <div>
                    <label class="form-label text-xs">Document Type</label>
                    <select name="document_type" class="form-select w-full sm:w-44">
                        <option value="">All Types</option>
                        <option value="nin"             {{ request('document_type') === 'nin' ? 'selected' : '' }}>NIN</option>
                        <option value="bvn"             {{ request('document_type') === 'bvn' ? 'selected' : '' }}>BVN</option>
                        <option value="passport"        {{ request('document_type') === 'passport' ? 'selected' : '' }}>Passport</option>
                        <option value="drivers_license" {{ request('document_type') === 'drivers_license' ? 'selected' : '' }}>Driver's License</option>
                        <option value="voters_card"     {{ request('document_type') === 'voters_card' ? 'selected' : '' }}>Voter's Card</option>
                        <option value="utility_bill"    {{ request('document_type') === 'utility_bill' ? 'selected' : '' }}>Utility Bill</option>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="btn-primary btn-sm">Filter</button>
                    <a href="{{ route('admin.kyc.index') }}" class="btn-secondary btn-sm">Clear</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Status tabs --}}
    <div class="flex gap-2 flex-wrap">
        @foreach([
            ['key' => '',         'label' => 'All',      'count_key' => 'all'],
            ['key' => 'pending',  'label' => 'Pending',  'count_key' => 'pending'],
            ['key' => 'approved', 'label' => 'Approved', 'count_key' => 'approved'],
            ['key' => 'rejected', 'label' => 'Rejected', 'count_key' => 'rejected'],
        ] as $tab)
        <a href="{{ route('admin.kyc.index', array_merge(request()->except('status', 'page'), ['status' => $tab['key']])) }}"
           class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium transition-colors
               {{ request('status', '') === $tab['key']
                   ? 'bg-blue-600 text-white'
                   : 'bg-white text-gray-600 hover:bg-gray-50 border border-gray-200' }}">
            {{ $tab['label'] }}
            <span class="text-xs {{ request('status', '') === $tab['key'] ? 'bg-blue-500 text-white' : 'bg-gray-100 text-gray-600' }} px-1.5 py-0.5 rounded-full">
                {{ $counts[$tab['count_key']] ?? 0 }}
            </span>
        </a>
        @endforeach
    </div>

    {{-- Table --}}
    <div class="card">
        @if($docs->count() > 0)
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Document Type</th>
                        <th>File</th>
                        <th>Submitted</th>
                        <th>Status</th>
                        <th>Reviewed By</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($docs as $doc)
                    <tr>
                        <td>
                            <div class="flex items-center gap-2">
                                <img src="{{ $doc->user->avatar_url }}" class="w-7 h-7 rounded-full flex-shrink-0" alt="">
                                <div>
                                    <div class="text-sm font-medium text-gray-900">{{ $doc->user->name }}</div>
                                    <div class="text-xs text-gray-400">{{ $doc->user->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge badge-gray text-xs">
                                {{ match($doc->document_type) {
                                    'nin'             => 'NIN',
                                    'bvn'             => 'BVN',
                                    'passport'        => 'Passport',
                                    'drivers_license' => "Driver's License",
                                    'voters_card'     => "Voter's Card",
                                    'utility_bill'    => 'Utility Bill',
                                    default           => ucfirst($doc->document_type),
                                } }}
                            </span>
                        </td>
                        <td>
                            <div class="text-xs text-gray-700 max-w-[140px] truncate">{{ $doc->original_name }}</div>
                            <div class="text-xs text-gray-400">{{ number_format($doc->file_size / 1024, 1) }} KB</div>
                        </td>
                        <td class="text-xs text-gray-500">{{ $doc->created_at->format('d M Y, H:i') }}</td>
                        <td>
                            <span class="badge badge-{{ $doc->status_color }}">{{ ucfirst($doc->status) }}</span>
                            @if($doc->status === 'rejected' && $doc->rejection_reason)
                            <p class="text-xs text-red-500 mt-0.5 max-w-[120px] truncate" title="{{ $doc->rejection_reason }}">{{ $doc->rejection_reason }}</p>
                            @endif
                        </td>
                        <td>
                            @if($doc->reviewer)
                            <div class="text-xs text-gray-700">{{ $doc->reviewer->name }}</div>
                            <div class="text-xs text-gray-400">{{ $doc->reviewed_at?->format('d M Y') }}</div>
                            @else
                            <span class="text-xs text-gray-400 italic">—</span>
                            @endif
                        </td>
                        <td>
                            <div class="flex flex-wrap items-center gap-2">
                                {{-- Approve --}}
                                @if($doc->status !== 'approved')
                                <form method="POST" action="{{ route('admin.kyc.approve', $doc) }}">
                                    @csrf
                                    <button type="submit" class="btn-success btn-sm"
                                            onclick="return confirm('Approve this document?')">Approve</button>
                                </form>
                                @endif

                                {{-- Set Pending --}}
                                @if($doc->status !== 'pending')
                                <form method="POST" action="{{ route('admin.kyc.set-status', $doc) }}">
                                    @csrf
                                    <input type="hidden" name="status" value="pending">
                                    <button type="submit" class="btn-secondary btn-sm"
                                            onclick="return confirm('Reset to pending?')">Pending</button>
                                </form>
                                @endif

                                {{-- Reject toggle --}}
                                @if($doc->status !== 'rejected')
                                <button type="button" class="btn-danger btn-sm"
                                        onclick="document.getElementById('reject-{{ $doc->id }}').classList.toggle('hidden')">
                                    Reject
                                </button>
                                @endif

                                <a href="{{ route('admin.kyc.review', $doc) }}" class="btn-secondary btn-sm">Review</a>
                                <a href="{{ route('admin.kyc.admin.download', $doc) }}" class="text-xs text-blue-600 hover:underline">View File</a>
                            </div>

                            {{-- Inline reject form --}}
                            <div id="reject-{{ $doc->id }}" class="hidden mt-2">
                                <form method="POST" action="{{ route('admin.kyc.reject', $doc) }}" class="space-y-2">
                                    @csrf
                                    <textarea name="reason" rows="2" required class="form-input text-xs w-full"
                                              placeholder="Rejection reason (required)..."></textarea>
                                    <button type="submit" class="btn-danger btn-sm w-full text-center justify-center">
                                        Confirm Rejection
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4">{{ $docs->links() }}</div>
        @else
        <div class="card-body text-center py-12 text-gray-400">
            <svg class="w-12 h-12 mx-auto mb-3 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            No KYC submissions found.
        </div>
        @endif
    </div>
</div>
@endsection
