@extends('layouts.app')
@section('title', 'KYC Document Upload')
@section('page-title', 'KYC Verification')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">

    {{-- Status banner --}}
    @php
        $statusColor = match(auth()->user()->kyc_status) {
            'verified' => 'green',
            'pending'  => 'yellow',
            'rejected' => 'red',
            default    => 'gray',
        };
    @endphp
    <div class="card">
        <div class="card-body">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-base font-semibold text-gray-900">KYC Verification Status</h2>
                    <p class="text-sm text-gray-500 mt-0.5">Submit government-issued documents to verify your identity.</p>
                </div>
                <span class="badge badge-{{ $statusColor }} text-sm px-3 py-1">
                    {{ ucfirst(auth()->user()->kyc_status ?? 'unverified') }}
                </span>
            </div>
        </div>
    </div>

    {{-- Upload form --}}
    @if(auth()->user()->kyc_status !== 'verified')
    <div class="card">
        <div class="card-header">
            <h3 class="font-semibold text-gray-900">Upload Document</h3>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('kyc.upload') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="form-label">Document Type</label>
                    <select name="document_type" required class="form-select @error('document_type') border-red-400 @enderror">
                        <option value="">Select document type</option>
                        <option value="nin"             {{ old('document_type') === 'nin' ? 'selected' : '' }}>National Identity Number (NIN)</option>
                        <option value="bvn"             {{ old('document_type') === 'bvn' ? 'selected' : '' }}>Bank Verification Number (BVN)</option>
                        <option value="passport"        {{ old('document_type') === 'passport' ? 'selected' : '' }}>International Passport</option>
                        <option value="drivers_license" {{ old('document_type') === 'drivers_license' ? 'selected' : '' }}>Driver's License</option>
                        <option value="voters_card"     {{ old('document_type') === 'voters_card' ? 'selected' : '' }}>Voter's Card</option>
                        <option value="utility_bill"    {{ old('document_type') === 'utility_bill' ? 'selected' : '' }}>Utility Bill (Proof of Address)</option>
                    </select>
                    @error('document_type')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="form-label">File</label>
                    <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-dashed border-gray-300 rounded-lg hover:border-blue-400 transition-colors">
                        <div class="space-y-1 text-center">
                            <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <div class="flex text-sm text-gray-600 justify-center">
                                <label class="relative cursor-pointer text-blue-600 font-medium hover:text-blue-500">
                                    <span>Upload a file</span>
                                    <input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png" class="sr-only @error('file') border-red-400 @enderror">
                                </label>
                                <p class="pl-1">or drag and drop</p>
                            </div>
                            <p class="text-xs text-gray-400">PDF, JPG, JPEG, PNG up to 5MB</p>
                        </div>
                    </div>
                    @error('file')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="p-3 bg-amber-50 border border-amber-200 rounded-lg text-xs text-amber-800">
                    <strong>Important:</strong> Ensure the document is clear, not expired, and shows your full name and photo. Blurry or partial documents will be rejected.
                </div>

                <button type="submit" class="btn-primary">Upload Document</button>
            </form>
        </div>
    </div>
    @endif

    {{-- Existing documents --}}
    @if($documents->count() > 0)
    <div class="card">
        <div class="card-header">
            <h3 class="font-semibold text-gray-900">Submitted Documents</h3>
        </div>
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Document Type</th>
                        <th>File</th>
                        <th>Submitted</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($documents as $doc)
                    <tr>
                        <td>
                            <span class="font-medium text-gray-900 text-sm">
                                {{ match($doc->document_type) {
                                    'nin'             => 'NIN',
                                    'bvn'             => 'BVN',
                                    'passport'        => 'International Passport',
                                    'drivers_license' => "Driver's License",
                                    'voters_card'     => "Voter's Card",
                                    'utility_bill'    => 'Utility Bill',
                                    default           => ucfirst($doc->document_type),
                                } }}
                            </span>
                        </td>
                        <td>
                            <div class="text-sm text-gray-700 truncate max-w-[160px]">{{ $doc->original_name }}</div>
                            <div class="text-xs text-gray-400">{{ number_format($doc->file_size / 1024, 1) }} KB</div>
                        </td>
                        <td class="text-sm text-gray-500">{{ $doc->created_at->format('d M Y') }}</td>
                        <td>
                            <span class="badge badge-{{ $doc->status_color }}">{{ ucfirst($doc->status) }}</span>
                            @if($doc->status === 'rejected' && $doc->rejection_reason)
                            <p class="text-xs text-red-600 mt-1 max-w-[180px]">{{ $doc->rejection_reason }}</p>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('kyc.download', $doc) }}" class="text-xs text-blue-600 hover:underline">
                                Download
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @else
    <div class="card">
        <div class="card-body text-center py-10 text-gray-400">
            <svg class="w-10 h-10 mx-auto mb-3 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            <p class="text-sm">No documents uploaded yet.</p>
        </div>
    </div>
    @endif
</div>
@endsection
