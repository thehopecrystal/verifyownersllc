@extends('layouts.app')
@section('title', 'KYC Verification')
@section('page-title', 'KYC Verification')

@section('content')
@php
    $kycStatus    = auth()->user()->kyc_status ?? 'unverified';
    $primaryTypes = ['nin', 'bvn', 'passport', 'drivers_license', 'voters_card'];

    // Build a map of the latest document per type
    $byType = [];
    foreach ($documents as $doc) {
        if (!isset($byType[$doc->document_type]) || $doc->created_at > $byType[$doc->document_type]->created_at) {
            $byType[$doc->document_type] = $doc;
        }
    }

    $hasPrimaryApproved = collect($byType)
        ->filter(fn($d) => in_array($d->document_type, $primaryTypes) && $d->status === 'approved')
        ->isNotEmpty();

    $typeLabels = [
        'nin'             => 'National ID (NIN)',
        'bvn'             => 'Bank Verification (BVN)',
        'passport'        => 'International Passport',
        'drivers_license' => "Driver's License",
        'voters_card'     => "Voter's Card",
        'utility_bill'    => 'Utility Bill (Proof of Address)',
    ];
@endphp

<div class="max-w-3xl mx-auto space-y-6">

    {{-- ── Status banner ─────────────────────────────────────────────────────── --}}
    @if($kycStatus === 'verified')
    <div class="rounded-2xl bg-gradient-to-r from-green-500 to-emerald-600 p-6 text-white shadow-lg">
        <div class="flex items-center gap-4">
            <div class="w-14 h-14 bg-white/20 rounded-xl flex items-center justify-center flex-shrink-0">
                <svg class="w-8 h-8 text-white" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
            </div>
            <div>
                <h2 class="text-xl font-bold">Identity Verified</h2>
                <p class="text-green-100 text-sm mt-0.5">Your KYC verification is complete. You have full access to all platform features.</p>
            </div>
        </div>
    </div>

    @elseif($kycStatus === 'pending')
    <div class="rounded-2xl bg-gradient-to-r from-amber-500 to-yellow-500 p-6 text-white shadow-lg">
        <div class="flex items-center gap-4">
            <div class="w-14 h-14 bg-white/20 rounded-xl flex items-center justify-center flex-shrink-0">
                <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <h2 class="text-xl font-bold">Under Review</h2>
                <p class="text-amber-100 text-sm mt-0.5">Your documents are being reviewed by our team. This usually takes 1–3 business days. We'll notify you by email when done.</p>
            </div>
        </div>
    </div>

    @elseif($kycStatus === 'rejected')
    <div class="rounded-2xl bg-gradient-to-r from-red-500 to-rose-600 p-6 text-white shadow-lg">
        <div class="flex items-center gap-4">
            <div class="w-14 h-14 bg-white/20 rounded-xl flex items-center justify-center flex-shrink-0">
                <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </div>
            <div>
                <h2 class="text-xl font-bold">Verification Rejected</h2>
                <p class="text-red-100 text-sm mt-0.5">One or more documents were rejected. Please check the reason below and re-upload the corrected document.</p>
            </div>
        </div>
    </div>

    @else
    <div class="rounded-2xl bg-gradient-to-r from-blue-600 to-indigo-700 p-6 text-white shadow-lg">
        <div class="flex items-center gap-4">
            <div class="w-14 h-14 bg-white/20 rounded-xl flex items-center justify-center flex-shrink-0">
                <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/>
                </svg>
            </div>
            <div>
                <h2 class="text-xl font-bold">Complete Your KYC</h2>
                <p class="text-blue-100 text-sm mt-0.5">Verify your identity to unlock asset registration, ownership transfers, and full platform access.</p>
            </div>
        </div>
    </div>
    @endif

    {{-- ── What you need ───────────────────────────────────────────────────────── --}}
    @if($kycStatus !== 'verified')
    <div class="card">
        <div class="card-header">
            <h3 class="font-semibold text-gray-900 dark:text-gray-100 text-sm">Verification Requirements</h3>
        </div>
        <div class="card-body space-y-4">

            {{-- Step 1: Primary ID --}}
            <div class="flex items-start gap-4 p-4 rounded-xl {{ $hasPrimaryApproved ? 'bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800' : 'bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700' }}">
                <div class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0 {{ $hasPrimaryApproved ? 'bg-green-500' : 'bg-gray-300 dark:bg-slate-600' }}">
                    @if($hasPrimaryApproved)
                    <svg class="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                    @else
                    <span class="text-white text-xs font-bold">1</span>
                    @endif
                </div>
                <div class="flex-1">
                    <p class="text-sm font-semibold {{ $hasPrimaryApproved ? 'text-green-800 dark:text-green-300' : 'text-gray-800 dark:text-gray-200' }}">
                        Primary Identity Document <span class="font-normal text-xs">(required)</span>
                    </p>
                    <p class="text-xs {{ $hasPrimaryApproved ? 'text-green-600 dark:text-green-400' : 'text-gray-500 dark:text-gray-400' }} mt-1">
                        Upload <strong>one</strong> of: NIN, BVN, International Passport, Driver's License, or Voter's Card.
                    </p>
                    {{-- Status per primary type --}}
                    <div class="flex flex-wrap gap-2 mt-2">
                        @foreach($primaryTypes as $pt)
                        @if(isset($byType[$pt]))
                        @php $d = $byType[$pt]; @endphp
                        <span class="inline-flex items-center gap-1 text-xs px-2 py-0.5 rounded-full
                            {{ $d->status === 'approved' ? 'bg-green-100 text-green-700' : ($d->status === 'rejected' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700') }}">
                            @if($d->status === 'approved')
                            <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                            @elseif($d->status === 'rejected')
                            <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                            @else
                            <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"/></svg>
                            @endif
                            {{ $typeLabels[$pt] }}
                        </span>
                        @endif
                        @endforeach
                    </div>
                </div>
            </div>

        </div>
    </div>
    @endif

    {{-- ── Upload form ─────────────────────────────────────────────────────────── --}}
    @if($kycStatus !== 'verified')
    <div class="card">
        <div class="card-header">
            <h3 class="font-semibold text-gray-900 dark:text-gray-100 text-sm">Upload Document</h3>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('kyc.upload') }}" enctype="multipart/form-data" class="space-y-5" id="kyc-form">
                @csrf

                <div>
                    <label class="form-label">Document Type <span class="text-red-500">*</span></label>
                    <select name="document_type" required class="form-select w-full @error('document_type') border-red-400 @enderror">
                        <option value="">Select document type…</option>
                        <optgroup label="Primary Identity (Required for verification)">
                            <option value="nin"             {{ old('document_type') === 'nin'             ? 'selected' : '' }}>National Identity Number (NIN)</option>
                            <option value="bvn"             {{ old('document_type') === 'bvn'             ? 'selected' : '' }}>Bank Verification Number (BVN)</option>
                            <option value="passport"        {{ old('document_type') === 'passport'        ? 'selected' : '' }}>International Passport</option>
                            <option value="drivers_license" {{ old('document_type') === 'drivers_license' ? 'selected' : '' }}>Driver's License</option>
                            <option value="voters_card"     {{ old('document_type') === 'voters_card'     ? 'selected' : '' }}>Voter's Card</option>
                        </optgroup>
                        <optgroup label="Supporting Document">
                            <option value="utility_bill"    {{ old('document_type') === 'utility_bill'    ? 'selected' : '' }}>Utility Bill (Proof of Address)</option>
                        </optgroup>
                    </select>
                    @error('document_type')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="form-label">Document File <span class="text-red-500">*</span></label>
                    <label id="drop-zone"
                           class="flex flex-col items-center justify-center w-full px-6 py-10 border-2 border-dashed border-gray-300 dark:border-slate-600 rounded-xl cursor-pointer hover:border-blue-400 dark:hover:border-blue-500 transition-colors bg-gray-50 dark:bg-slate-800">
                        <div id="drop-default" class="text-center">
                            <svg class="mx-auto h-12 w-12 text-gray-400 dark:text-slate-500 mb-3" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <p class="text-sm text-gray-600 dark:text-slate-400">
                                <span class="font-semibold text-blue-600 dark:text-blue-400">Click to upload</span> or drag and drop
                            </p>
                            <p class="text-xs text-gray-400 dark:text-slate-500 mt-1">PDF, JPG, JPEG, PNG — max 5 MB</p>
                        </div>
                        <div id="drop-selected" class="hidden text-center">
                            <svg class="mx-auto h-10 w-10 text-blue-500 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            <p id="file-name" class="text-sm font-semibold text-gray-900 dark:text-gray-100 break-all"></p>
                            <p id="file-size" class="text-xs text-gray-400 dark:text-slate-500 mt-0.5"></p>
                            <p class="text-xs text-blue-500 mt-2">Click to change file</p>
                        </div>
                        <input id="file-input" type="file" name="file" accept=".pdf,.jpg,.jpeg,.png" class="sr-only @error('file') border-red-400 @enderror">
                    </label>
                    @error('file')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="p-4 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-xl text-xs text-amber-800 dark:text-amber-300 space-y-1">
                    <p class="font-semibold">Tips for a successful submission:</p>
                    <ul class="list-disc list-inside space-y-0.5">
                        <li>Document must be clear, fully visible, and not cropped</li>
                        <li>Your name and photo must be legible</li>
                        <li>Document must not be expired</li>
                        <li>File size must not exceed 5 MB</li>
                    </ul>
                </div>

                <div class="flex gap-3">
                    <button type="submit" class="btn-primary">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                        </svg>
                        Upload Document
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- ── Submitted documents ─────────────────────────────────────────────────── --}}
    @if($documents->count() > 0)
    <div class="card">
        <div class="card-header">
            <h3 class="font-semibold text-gray-900 dark:text-gray-100 text-sm">Submitted Documents</h3>
            <span class="text-xs text-gray-400">{{ $documents->count() }} {{ Str::plural('document', $documents->count()) }}</span>
        </div>
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Type</th>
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
                            <span class="font-medium text-gray-900 dark:text-gray-100 text-sm">{{ $typeLabels[$doc->document_type] ?? ucfirst($doc->document_type) }}</span>
                        </td>
                        <td>
                            <div class="text-sm text-gray-700 dark:text-gray-300 truncate max-w-[160px]" title="{{ $doc->original_name }}">{{ $doc->original_name }}</div>
                            <div class="text-xs text-gray-400">{{ number_format($doc->file_size / 1024, 1) }} KB</div>
                        </td>
                        <td class="text-sm text-gray-500 dark:text-gray-400 whitespace-nowrap">{{ $doc->created_at->format('d M Y') }}</td>
                        <td>
                            <span class="badge badge-{{ $doc->status_color }}">{{ ucfirst($doc->status) }}</span>
                            @if($doc->status === 'rejected' && $doc->rejection_reason)
                            <p class="text-xs text-red-600 dark:text-red-400 mt-1 max-w-[180px]">{{ $doc->rejection_reason }}</p>
                            @endif
                        </td>
                        <td>
                            <div class="flex items-center gap-2">
                                {{-- Inline preview (images only) --}}
                                @php $ext = strtolower(pathinfo($doc->original_name, PATHINFO_EXTENSION)); @endphp
                                @if(in_array($ext, ['jpg','jpeg','png']))
                                <button type="button"
                                        onclick="document.getElementById('preview-{{ $doc->id }}').classList.toggle('hidden')"
                                        class="text-xs text-blue-600 hover:underline">Preview</button>
                                @endif
                                <a href="{{ route('kyc.download', $doc) }}" class="text-xs text-gray-500 hover:underline">Download</a>
                            </div>
                            {{-- Image preview panel --}}
                            @if(in_array($ext, ['jpg','jpeg','png']))
                            <div id="preview-{{ $doc->id }}" class="hidden mt-2">
                                <img src="{{ route('kyc.view', $doc) }}"
                                     class="max-w-full max-h-48 rounded-lg border border-gray-200 object-contain"
                                     alt="Document preview"
                                     loading="lazy">
                            </div>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @else
    @if($kycStatus !== 'verified')
    <div class="card">
        <div class="card-body text-center py-10">
            <svg class="w-10 h-10 mx-auto mb-3 text-gray-300 dark:text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            <p class="text-sm text-gray-400 dark:text-slate-500">No documents uploaded yet. Upload a primary ID above to get started.</p>
        </div>
    </div>
    @endif
    @endif

</div>

@push('scripts')
<script>
(function () {
    const input    = document.getElementById('file-input');
    const def      = document.getElementById('drop-default');
    const selected = document.getElementById('drop-selected');
    const nameEl   = document.getElementById('file-name');
    const sizeEl   = document.getElementById('file-size');
    const zone     = document.getElementById('drop-zone');

    function formatBytes(bytes) {
        if (bytes < 1024)      return bytes + ' B';
        if (bytes < 1048576)   return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / 1048576).toFixed(1) + ' MB';
    }

    function showFile(file) {
        nameEl.textContent = file.name;
        sizeEl.textContent = formatBytes(file.size);
        def.classList.add('hidden');
        selected.classList.remove('hidden');
    }

    input?.addEventListener('change', () => {
        if (input.files[0]) showFile(input.files[0]);
    });

    // Drag-and-drop
    zone?.addEventListener('dragover', (e) => {
        e.preventDefault();
        zone.classList.add('border-blue-400', 'bg-blue-50');
    });
    zone?.addEventListener('dragleave', () => {
        zone.classList.remove('border-blue-400', 'bg-blue-50');
    });
    zone?.addEventListener('drop', (e) => {
        e.preventDefault();
        zone.classList.remove('border-blue-400', 'bg-blue-50');
        const file = e.dataTransfer.files[0];
        if (file) {
            const dt   = new DataTransfer();
            dt.items.add(file);
            input.files = dt.files;
            showFile(file);
        }
    });
})();
</script>
@endpush
@endsection
