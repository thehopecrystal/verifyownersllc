@extends('layouts.app')
@section('title', 'My Certificate Access')
@section('page-title', 'My Certificate Accesses')

@section('content')
<div class="space-y-5">
    <div class="card">
        <div class="card-header">
            <h3 class="font-semibold text-gray-900">Certificates You Have Access To</h3>
            <a href="{{ route('certificates.access.search') }}" class="btn-primary btn-sm">Search More</a>
        </div>

        @if($accesses->count() > 0)
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Certificate</th>
                        <th>Asset</th>
                        <th>Fee Paid</th>
                        <th>Purchased</th>
                        <th>Expires</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($accesses as $access)
                    <tr>
                        <td class="font-mono text-xs font-semibold text-blue-700">
                            {{ $access->certificate->certificate_number }}
                        </td>
                        <td>
                            <div class="text-sm font-medium text-gray-900">
                                {{ $access->certificate->asset->title ?? 'N/A' }}
                            </div>
                            <div class="text-xs text-gray-400">
                                {{ $access->certificate->asset->asset_number ?? '' }}
                            </div>
                        </td>
                        <td class="text-sm text-gray-700">
                            @if($access->fee_paid > 0)
                                ₦{{ number_format($access->fee_paid, 2) }}
                            @else
                                <span class="badge badge-green">Free (Owner)</span>
                            @endif
                        </td>
                        <td class="text-xs text-gray-500">{{ $access->created_at->format('d M Y') }}</td>
                        <td>
                            @if($access->expires_at === null)
                                <span class="badge badge-green">No expiry</span>
                            @elseif($access->expires_at->isFuture())
                                <span class="badge badge-yellow">{{ $access->expires_at->format('d M Y') }}</span>
                                <div class="text-xs text-gray-400 mt-0.5">{{ $access->expires_at->diffForHumans() }}</div>
                            @else
                                <span class="badge badge-red">Expired {{ $access->expires_at->format('d M Y') }}</span>
                            @endif
                        </td>
                        <td>
                            <div class="flex gap-2">
                                <a href="{{ route('certificates.access.view', $access->certificate) }}"
                                   class="btn-secondary btn-sm">View</a>
                                @if($access->expires_at === null || $access->expires_at->isFuture())
                                <a href="{{ route('certificates.access.download', $access->certificate) }}"
                                   class="btn-primary btn-sm inline-flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                    </svg>
                                    PDF
                                </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4">{{ $accesses->links() }}</div>
        @else
        <div class="card-body text-center py-12">
            <div class="w-14 h-14 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-3">
                <svg class="w-7 h-7 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
            </div>
            <p class="text-gray-500 text-sm font-medium">No certificate accesses yet</p>
            <p class="text-gray-400 text-xs mt-1">Search for and purchase access to asset certificates.</p>
            <a href="{{ route('certificates.access.search') }}" class="btn-primary inline-flex mt-4">Search Certificates</a>
        </div>
        @endif
    </div>
</div>
@endsection
