@extends('layouts.admin')
@section('title', 'Bulk Export')
@section('page-title', 'Bulk Export')

@section('content')
<div class="space-y-6">

    <p class="text-sm text-gray-500">Download CSV exports of platform data. Apply optional filters before downloading.</p>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- ── Users Export ── --}}
        <div class="card">
            <div class="card-header">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 bg-blue-100 rounded-lg flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-900">Users</h3>
                        <p class="text-xs text-gray-400">Name, email, phone, role, KYC status, asset count</p>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <form method="GET" action="{{ route('admin.exports.users') }}">
                    <div class="space-y-3">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="form-label">From</label>
                                <input type="date" name="date_from" class="form-input" value="{{ request('date_from') }}">
                            </div>
                            <div>
                                <label class="form-label">To</label>
                                <input type="date" name="date_to" class="form-input" value="{{ request('date_to') }}">
                            </div>
                        </div>
                        <div>
                            <label class="form-label">Role</label>
                            <select name="role" class="form-input">
                                <option value="">All roles</option>
                                <option value="user">User</option>
                                <option value="admin">Admin</option>
                                <option value="super_admin">Super Admin</option>
                                <option value="inspector">Inspector</option>
                                <option value="agent">Agent</option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label">KYC Status</label>
                            <select name="kyc_status" class="form-input">
                                <option value="">All statuses</option>
                                <option value="unverified">Unverified</option>
                                <option value="pending">Pending</option>
                                <option value="verified">Verified</option>
                                <option value="rejected">Rejected</option>
                            </select>
                        </div>
                        <button type="submit" class="btn-primary w-full justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                            </svg>
                            Download Users CSV
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ── Assets Export ── --}}
        <div class="card">
            <div class="card-header">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 bg-green-100 rounded-lg flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-900">Assets</h3>
                        <p class="text-xs text-gray-400">Asset number, title, type, owner, status</p>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <form method="GET" action="{{ route('admin.exports.assets') }}">
                    <div class="space-y-3">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="form-label">From</label>
                                <input type="date" name="date_from" class="form-input" value="{{ request('date_from') }}">
                            </div>
                            <div>
                                <label class="form-label">To</label>
                                <input type="date" name="date_to" class="form-input" value="{{ request('date_to') }}">
                            </div>
                        </div>
                        <div>
                            <label class="form-label">Asset Type</label>
                            <select name="type" class="form-input">
                                <option value="">All types</option>
                                <option value="land">Land</option>
                                <option value="building">Building</option>
                                <option value="vehicle">Vehicle</option>
                                <option value="electronics">Electronics</option>
                                <option value="commercial_equipment">Commercial Equipment</option>
                                <option value="agricultural">Agricultural</option>
                                <option value="corporate">Corporate</option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label">Status</label>
                            <select name="status" class="form-input">
                                <option value="">All statuses</option>
                                <option value="draft">Draft</option>
                                <option value="pending">Pending</option>
                                <option value="in_review">In Review</option>
                                <option value="approved">Approved</option>
                                <option value="rejected">Rejected</option>
                            </select>
                        </div>
                        <button type="submit" class="btn-primary w-full justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                            </svg>
                            Download Assets CSV
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ── Verifications Export ── --}}
        <div class="card">
            <div class="card-header">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 bg-purple-100 rounded-lg flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-900">Verifications</h3>
                        <p class="text-xs text-gray-400">Reference, asset, status, requester, dates</p>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <form method="GET" action="{{ route('admin.exports.verifications') }}">
                    <div class="space-y-3">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="form-label">From</label>
                                <input type="date" name="date_from" class="form-input" value="{{ request('date_from') }}">
                            </div>
                            <div>
                                <label class="form-label">To</label>
                                <input type="date" name="date_to" class="form-input" value="{{ request('date_to') }}">
                            </div>
                        </div>
                        <div>
                            <label class="form-label">Status</label>
                            <select name="status" class="form-input">
                                <option value="">All statuses</option>
                                <option value="draft">Draft</option>
                                <option value="pending">Pending</option>
                                <option value="in_review">In Review</option>
                                <option value="inspection_scheduled">Inspection Scheduled</option>
                                <option value="government_review">Government Review</option>
                                <option value="approved">Approved</option>
                                <option value="rejected">Rejected</option>
                            </select>
                        </div>
                        {{-- Spacer to align buttons --}}
                        <div class="h-[38px]"></div>
                        <button type="submit" class="btn-primary w-full justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                            </svg>
                            Download Verifications CSV
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>

    {{-- Info note --}}
    <div class="p-4 bg-blue-50 border border-blue-200 rounded-lg flex items-start gap-3">
        <svg class="w-5 h-5 text-blue-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <p class="text-sm text-blue-700">
            Exports are generated in real-time and streamed as CSV files. Large datasets may take a few moments.
            Files include a UTF-8 BOM for correct display in Microsoft Excel.
        </p>
    </div>

</div>
@endsection
