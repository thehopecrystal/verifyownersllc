@extends('layouts.admin')
@section('title', 'Review KYC Document')
@section('page-title', 'Review KYC Document')

@section('content')
<div class="max-w-4xl mx-auto space-y-5">

    {{-- Header --}}
    <div class="card">
        <div class="card-body">
            <div class="flex items-start justify-between">
                <div class="flex items-center gap-4">
                    <img src="{{ $doc->user->avatar_url }}" class="w-12 h-12 rounded-full" alt="">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">{{ $doc->user->name }}</h2>
                        <p class="text-sm text-gray-500">{{ $doc->user->email }}</p>
                    </div>
                </div>
                <a href="{{ route('admin.kyc.index') }}" class="btn-secondary btn-sm">← Back to KYC List</a>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

        {{-- Document details --}}
        <div class="lg:col-span-2 space-y-4">
            {{-- Document info --}}
            <div class="card">
                <div class="card-header">
                    <h3 class="font-semibold text-gray-900">Document Details</h3>
                    <span class="badge badge-{{ $doc->status_color }} text-sm">{{ ucfirst($doc->status) }}</span>
                </div>
                <div class="card-body">
                    <dl class="grid grid-cols-2 gap-x-6 gap-y-3 text-sm">
                        <div>
                            <dt class="text-gray-500">Document Type</dt>
                            <dd class="font-semibold text-gray-900">
                                {{ match($doc->document_type) {
                                    'nin' => 'National Identity Number (NIN)',
                                    'bvn' => 'Bank Verification Number (BVN)',
                                    'passport' => 'International Passport',
                                    'drivers_license' => "Driver's License",
                                    'voters_card' => "Voter's Card",
                                    'utility_bill' => 'Utility Bill',
                                    default => ucfirst($doc->document_type),
                                } }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">File</dt>
                            <dd class="font-medium text-gray-900 truncate">{{ $doc->original_name }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Size</dt>
                            <dd class="text-gray-700">{{ number_format($doc->file_size / 1024, 1) }} KB</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Submitted</dt>
                            <dd class="text-gray-700">{{ $doc->created_at->format('d M Y, H:i') }}</dd>
                        </div>
                        @if($doc->reviewer)
                        <div>
                            <dt class="text-gray-500">Reviewed by</dt>
                            <dd class="text-gray-700">{{ $doc->reviewer->name }} on {{ $doc->reviewed_at?->format('d M Y') }}</dd>
                        </div>
                        @endif
                        @if($doc->rejection_reason)
                        <div class="col-span-2">
                            <dt class="text-gray-500 mb-1">Rejection Reason</dt>
                            <dd class="text-red-700 bg-red-50 px-3 py-2 rounded-lg text-sm">{{ $doc->rejection_reason }}</dd>
                        </div>
                        @endif
                    </dl>

                    <div class="mt-4 pt-4 border-t border-gray-100 dark:border-slate-700">
                        {{-- Inline preview --}}
                        @php
                            $ext     = strtolower(pathinfo($doc->original_name, PATHINFO_EXTENSION));
                            $isImage = in_array($ext, ['jpg', 'jpeg', 'png']);
                            $isPdf   = $ext === 'pdf';
                        @endphp
                        @if($isImage)
                        <div class="mb-4">
                            <p class="text-xs text-gray-500 dark:text-slate-400 mb-2 font-medium uppercase tracking-wide">Document Preview</p>
                            <img src="{{ route('admin.kyc.admin.view', $doc) }}"
                                 class="max-w-full rounded-xl border border-gray-200 dark:border-slate-700 shadow-sm object-contain max-h-96"
                                 alt="Document"
                                 loading="lazy">
                        </div>
                        @elseif($isPdf)
                        <div class="mb-4">
                            <p class="text-xs text-gray-500 dark:text-slate-400 mb-2 font-medium uppercase tracking-wide">Document Preview</p>
                            <iframe src="{{ route('admin.kyc.admin.view', $doc) }}"
                                    class="w-full h-96 rounded-xl border border-gray-200 dark:border-slate-700"
                                    title="Document PDF"></iframe>
                        </div>
                        @endif
                        <div class="flex gap-3">
                            <a href="{{ route('admin.kyc.admin.view', $doc) }}"
                               class="btn-primary btn-sm inline-flex" target="_blank">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                                View Document
                            </a>
                            <a href="{{ route('admin.kyc.admin.download', $doc) }}"
                               class="btn-secondary btn-sm inline-flex">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                </svg>
                                Download
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            {{-- All documents for this user --}}
            <div class="card">
                <div class="card-header">
                    <h3 class="font-semibold text-gray-900">All Documents for This User</h3>
                    <span class="badge badge-{{ $doc->user->kyc_status === 'verified' ? 'green' : ($doc->user->kyc_status === 'pending' ? 'yellow' : 'red') }}">
                        User KYC: {{ ucfirst($doc->user->kyc_status ?? 'unverified') }}
                    </span>
                </div>
                <div class="table-container">
                    <table class="table">
                        <thead><tr><th>Type</th><th>Status</th><th>Submitted</th><th>Action</th></tr></thead>
                        <tbody>
                            @foreach($doc->user->kycDocuments->sortByDesc('created_at') as $d)
                            <tr class="{{ $d->id === $doc->id ? 'bg-blue-50' : '' }}">
                                <td>
                                    <span class="{{ $d->id === $doc->id ? 'font-bold text-blue-700' : 'text-gray-900' }} text-sm">
                                        {{ match($d->document_type) {
                                            'nin' => 'NIN', 'bvn' => 'BVN', 'passport' => 'Passport',
                                            'drivers_license' => "Driver's Lic.", 'voters_card' => "Voter's Card",
                                            'utility_bill' => 'Utility Bill', default => ucfirst($d->document_type),
                                        } }}
                                    </span>
                                </td>
                                <td><span class="badge badge-{{ $d->status_color }}">{{ ucfirst($d->status) }}</span></td>
                                <td class="text-xs text-gray-500">{{ $d->created_at->format('d M Y') }}</td>
                                <td>
                                    @if($d->id !== $doc->id)
                                    <a href="{{ route('admin.kyc.review', $d) }}" class="text-xs text-blue-600 hover:underline">Review</a>
                                    @else
                                    <span class="text-xs text-blue-600 font-semibold">← Current</span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Right panel: status controls --}}
        <div class="space-y-4">

            {{-- Quick action buttons --}}
            <div class="card">
                <div class="card-header"><h3 class="font-semibold text-gray-900 text-sm">Change Document Status</h3></div>
                <div class="card-body space-y-3">

                    {{-- Approve --}}
                    @if($doc->status !== 'approved')
                    <form method="POST" action="{{ route('admin.kyc.approve', $doc) }}"
                          onsubmit="return confirm('Approve this document?')">
                        @csrf
                        <button type="submit" class="btn-success w-full justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                            Approve Document
                        </button>
                    </form>
                    @endif

                    {{-- Set to Pending --}}
                    @if($doc->status !== 'pending')
                    <form method="POST" action="{{ route('admin.kyc.set-status', $doc) }}"
                          onsubmit="return confirm('Reset this document to pending?')">
                        @csrf
                        <input type="hidden" name="status" value="pending">
                        <button type="submit" class="btn-secondary w-full justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            Set to Pending
                        </button>
                    </form>
                    @endif

                    {{-- Reject --}}
                    @if($doc->status !== 'rejected')
                    <div>
                        <button type="button" class="btn-danger w-full justify-center"
                                onclick="document.getElementById('reject-form').classList.toggle('hidden')">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                            Reject Document
                        </button>
                        <div id="reject-form" class="hidden mt-3">
                            <form method="POST" action="{{ route('admin.kyc.reject', $doc) }}">
                                @csrf
                                <label class="form-label text-xs">Rejection reason <span class="text-red-500">*</span></label>
                                <textarea name="reason" required rows="3" class="form-input text-sm mb-2"
                                          placeholder="Explain why this document is being rejected..."></textarea>
                                <button type="submit" class="btn-danger btn-sm w-full justify-center">
                                    Confirm Rejection
                                </button>
                            </form>
                        </div>
                    </div>
                    @endif
                </div>
            </div>

            {{-- Override user KYC status --}}
            <div class="card border-amber-200">
                <div class="card-header bg-amber-50">
                    <h3 class="font-semibold text-amber-900 text-sm">Override User KYC Status</h3>
                </div>
                <div class="card-body">
                    <p class="text-xs text-gray-500 mb-3">
                        This bypasses document checks and directly sets the user's overall KYC status.
                        Use only when necessary.
                    </p>
                    <form method="POST" action="{{ route('admin.kyc.user.status', $doc->user) }}"
                          onsubmit="return confirm('Override this user\'s KYC status?')">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label text-xs">New Status</label>
                            <select name="kyc_status" required class="form-select">
                                @foreach(['unverified' => 'Unverified', 'pending' => 'Pending', 'verified' => 'Verified', 'rejected' => 'Rejected'] as $val => $label)
                                <option value="{{ $val }}" {{ $doc->user->kyc_status === $val ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn-primary btn-sm w-full justify-center">Update User Status</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
