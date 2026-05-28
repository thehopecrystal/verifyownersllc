@extends('layouts.app')
@section('title', $asset->title)
@section('page-title', $asset->title)

@section('content')
@php
$activeStolen = $asset->stolenReports->where('status','active')->first();
$isOwner      = $asset->user_id === auth()->id();
@endphp

<div class="max-w-4xl mx-auto space-y-6">

    {{-- ── Header card ── --}}
    <div class="card">
        <div class="card-body">
            <div class="flex items-start justify-between gap-4">
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 rounded-xl flex items-center justify-center flex-shrink-0 text-2xl
                        {{ $asset->asset_type === 'land' ? 'bg-green-100' : ($asset->asset_type === 'vehicle' ? 'bg-blue-100' : 'bg-purple-100') }}">
                        {{ $asset->asset_type === 'vehicle' ? '🚗' : ($asset->asset_type === 'electronics' ? '📱' : ($asset->asset_type === 'building' ? '🏢' : '🏡')) }}
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h2 class="text-xl font-bold text-gray-900">{{ $asset->title }}</h2>
                            <span class="badge badge-{{ $asset->status_color }}">{{ ucfirst($asset->status) }}</span>
                            @if($activeStolen)
                            <span class="badge bg-red-600 text-white animate-pulse">⚠ STOLEN</span>
                            @endif
                        </div>
                        <div class="flex items-center gap-2 mt-1 text-sm text-gray-500">
                            <span class="font-mono">{{ $asset->asset_number }}</span>
                            <span>•</span>
                            <span>{{ $asset->asset_type_label }}</span>
                        </div>
                    </div>
                </div>

                {{-- Action buttons --}}
                @if($isOwner)
                <div class="flex flex-wrap gap-2 flex-shrink-0">
                    @if($asset->status === 'draft')
                    <form method="POST" action="{{ route('assets.submit', $asset) }}">
                        @csrf
                        <button type="submit" class="btn-primary btn-sm"
                            onclick="return confirm('Submit for verification?')">Submit for Verification</button>
                    </form>
                    @endif
                    @if($asset->status === 'approved' && !$activeStolen)
                    <a href="{{ route('transfers.create', $asset) }}" class="btn-secondary btn-sm">Transfer Ownership</a>
                    @endif
                    @if(!$activeStolen)
                    <button type="button" onclick="openStolenModal()" class="btn-danger btn-sm">Report Stolen</button>
                    @else
                    <form method="POST" action="{{ route('assets.mark-found', $asset) }}"
                          onsubmit="return confirm('Mark this asset as found/recovered?')">
                        @csrf
                        <button type="submit" class="btn-success btn-sm">Mark as Found</button>
                    </form>
                    @endif
                </div>
                @endif
            </div>
        </div>
    </div>

    {{-- ── Stolen alert banner ── --}}
    @if($activeStolen)
    <div class="bg-red-50 border border-red-300 rounded-xl p-4">
        <div class="flex items-start gap-3">
            <div class="w-10 h-10 bg-red-600 rounded-full flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div class="flex-1">
                <h4 class="font-bold text-red-900">This asset has been reported stolen</h4>
                <p class="text-sm text-red-700 mt-1">{{ $activeStolen->description }}</p>
                <div class="flex flex-wrap gap-4 mt-2 text-xs text-red-600">
                    <span>📅 Stolen on: {{ $activeStolen->date_stolen->format('d M Y') }}</span>
                    @if($activeStolen->last_seen_location)
                    <span>📍 Last seen: {{ $activeStolen->last_seen_location }}</span>
                    @endif
                    @if($activeStolen->police_report_number)
                    <span>🚔 Police report: {{ $activeStolen->police_report_number }}</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- ── Left column: details + documents ── --}}
        <div class="lg:col-span-2 space-y-5">

            {{-- General info --}}
            <div class="card">
                <div class="card-header"><h3 class="font-semibold text-gray-900">Asset Details</h3></div>
                <div class="card-body">
                    <dl class="grid grid-cols-2 gap-x-6 gap-y-3 text-sm">
                        <div><dt class="text-gray-500">Asset Number</dt><dd class="font-mono font-medium text-gray-900">{{ $asset->asset_number }}</dd></div>
                        <div><dt class="text-gray-500">Type</dt><dd class="font-medium text-gray-900">{{ $asset->asset_type_label }}</dd></div>
                        <div class="col-span-2"><dt class="text-gray-500">Location</dt><dd class="font-medium text-gray-900">{{ $asset->location_address }}@if($asset->state), {{ $asset->state }}@endif</dd></div>
                        @if($asset->estimated_value)
                        <div><dt class="text-gray-500">Estimated Value</dt><dd class="font-medium text-gray-900">₦{{ number_format($asset->estimated_value, 2) }}</dd></div>
                        @endif
                        <div><dt class="text-gray-500">Registered</dt><dd class="text-gray-700">{{ $asset->created_at->format('d M Y') }}</dd></div>
                        @if($asset->approved_at)
                        <div><dt class="text-gray-500">Verified</dt><dd class="font-medium text-green-700">{{ $asset->approved_at->format('d M Y') }}</dd></div>
                        @endif
                    </dl>
                    @if($asset->description)
                    <div class="mt-4 pt-4 border-t border-gray-100 text-sm text-gray-700">{{ $asset->description }}</div>
                    @endif
                </div>
            </div>

            {{-- Vehicle details --}}
            @if($asset->vehicle)
            <div class="card">
                <div class="card-header"><h3 class="font-semibold text-gray-900">Vehicle Information</h3></div>
                <div class="card-body">
                    <dl class="grid grid-cols-2 gap-x-6 gap-y-3 text-sm">
                        <div><dt class="text-gray-500">Make & Model</dt><dd class="font-medium text-gray-900">{{ $asset->vehicle->make }} {{ $asset->vehicle->model }}</dd></div>
                        <div><dt class="text-gray-500">Year</dt><dd class="font-medium text-gray-900">{{ $asset->vehicle->year }}</dd></div>
                        <div><dt class="text-gray-500">Color</dt><dd class="font-medium text-gray-900">{{ $asset->vehicle->color }}</dd></div>
                        <div><dt class="text-gray-500">Type</dt><dd class="font-medium text-gray-900">{{ ucfirst($asset->vehicle->vehicle_type) }}</dd></div>
                        @if($asset->vehicle->plate_number)
                        <div><dt class="text-gray-500">Plate Number</dt><dd class="font-mono font-bold text-gray-900 tracking-widest">{{ $asset->vehicle->plate_number }}</dd></div>
                        @endif
                        @if($asset->vehicle->vin_number)
                        <div><dt class="text-gray-500">VIN</dt><dd class="font-mono text-xs text-gray-900">{{ $asset->vehicle->vin_number }}</dd></div>
                        @endif
                        @if($asset->vehicle->engine_number)
                        <div><dt class="text-gray-500">Engine No.</dt><dd class="font-mono text-xs text-gray-900">{{ $asset->vehicle->engine_number }}</dd></div>
                        @endif
                        <div><dt class="text-gray-500">Insurance</dt>
                            <dd><span class="badge badge-{{ $asset->vehicle->insurance_status === 'valid' ? 'green' : 'red' }}">{{ ucfirst($asset->vehicle->insurance_status) }}</span></dd>
                        </div>
                    </dl>
                </div>
            </div>
            @endif

            {{-- Electronics details --}}
            @if($asset->electronics)
            <div class="card">
                <div class="card-header"><h3 class="font-semibold text-gray-900">Device Information</h3></div>
                <div class="card-body">
                    <dl class="grid grid-cols-2 gap-x-6 gap-y-3 text-sm">
                        <div><dt class="text-gray-500">Type</dt><dd class="font-medium text-gray-900">{{ ucfirst($asset->electronics->device_type) }}</dd></div>
                        <div><dt class="text-gray-500">Brand & Model</dt><dd class="font-medium text-gray-900">{{ $asset->electronics->brand }} {{ $asset->electronics->model }}</dd></div>
                        @if($asset->electronics->serial_number)
                        <div><dt class="text-gray-500">Serial Number</dt><dd class="font-mono text-xs text-gray-900">{{ $asset->electronics->serial_number }}</dd></div>
                        @endif
                        @if($asset->electronics->imei)
                        <div><dt class="text-gray-500">IMEI</dt><dd class="font-mono text-xs text-gray-900">{{ $asset->electronics->imei }}</dd></div>
                        @endif
                        @if($asset->electronics->storage_capacity)
                        <div><dt class="text-gray-500">Storage</dt><dd class="font-medium text-gray-900">{{ $asset->electronics->storage_capacity }}</dd></div>
                        @endif
                        @if($asset->electronics->warranty_expiry)
                        <div><dt class="text-gray-500">Warranty</dt>
                            <dd class="{{ $asset->electronics->warranty_expiry->isPast() ? 'text-red-600' : 'text-green-700' }} font-medium">
                                {{ $asset->electronics->warranty_expiry->format('d M Y') }}
                                {{ $asset->electronics->warranty_expiry->isPast() ? '(Expired)' : '' }}
                            </dd>
                        </div>
                        @endif
                        @if($asset->electronics->purchase_date)
                        <div><dt class="text-gray-500">Purchase Date</dt><dd class="text-gray-700">{{ $asset->electronics->purchase_date->format('d M Y') }}</dd></div>
                        @endif
                    </dl>
                </div>
            </div>
            @endif

            {{-- Land details --}}
            @if($asset->landProperty)
            <div class="card">
                <div class="card-header"><h3 class="font-semibold text-gray-900">Land Details</h3></div>
                <div class="card-body">
                    <dl class="grid grid-cols-2 gap-x-6 gap-y-3 text-sm">
                        @if($asset->landProperty->plot_number)
                        <div><dt class="text-gray-500">Plot Number</dt><dd class="font-medium text-gray-900">{{ $asset->landProperty->plot_number }}</dd></div>
                        @endif
                        @if($asset->landProperty->size_sqm)
                        <div><dt class="text-gray-500">Size</dt><dd class="font-medium text-gray-900">{{ number_format($asset->landProperty->size_sqm) }} sqm</dd></div>
                        @endif
                        <div><dt class="text-gray-500">Land Use</dt><dd class="font-medium text-gray-900">{{ ucfirst($asset->landProperty->land_use_type) }}</dd></div>
                        @if($asset->landProperty->title_type)
                        <div><dt class="text-gray-500">Title</dt><dd class="font-medium text-gray-900">{{ str_replace('_',' ',strtoupper($asset->landProperty->title_type)) }}</dd></div>
                        @endif
                    </dl>
                </div>
            </div>
            @endif

            {{-- Documents --}}
            <div class="card">
                <div class="card-header">
                    <h3 class="font-semibold text-gray-900">Documents</h3>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('documents.upload') }}" enctype="multipart/form-data"
                          class="mb-4 p-4 bg-gray-50 rounded-xl border border-dashed border-gray-300">
                        @csrf
                        <input type="hidden" name="documentable_type" value="asset">
                        <input type="hidden" name="documentable_id" value="{{ $asset->id }}">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <div>
                                <label class="form-label text-xs">Document Name</label>
                                <input type="text" name="name" required class="form-input" placeholder="e.g. Title Deed">
                            </div>
                            <div>
                                <label class="form-label text-xs">Type</label>
                                <select name="document_type" required class="form-select">
                                    <option value="title_deed">Title Deed</option>
                                    <option value="survey_plan">Survey Plan</option>
                                    <option value="certificate_of_occupancy">C of O</option>
                                    <option value="vehicle_license">Vehicle License</option>
                                    <option value="proof_of_purchase">Proof of Purchase</option>
                                    <option value="insurance_certificate">Insurance</option>
                                    <option value="id_card">ID Card</option>
                                    <option value="receipt">Receipt</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            <div>
                                <label class="form-label text-xs">File (PDF/Image ≤ 10 MB)</label>
                                <input type="file" name="file" required class="form-input text-xs"
                                       accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                            </div>
                        </div>
                        <button type="submit" class="btn-secondary btn-sm mt-3">Upload Document</button>
                    </form>

                    @if($asset->documents->count() > 0)
                    <div class="divide-y divide-gray-100">
                        @foreach($asset->documents as $doc)
                        <div class="flex items-center justify-between py-3">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 bg-gray-100 rounded-lg flex items-center justify-center flex-shrink-0">
                                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                </div>
                                <div>
                                    <div class="text-sm font-medium text-gray-900">{{ $doc->name }}</div>
                                    <div class="text-xs text-gray-400">{{ $doc->file_size_human }} • {{ $doc->created_at->diffForHumans() }}</div>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                @if($doc->is_verified)<span class="badge badge-green text-xs">Verified</span>@endif
                                <a href="{{ route('documents.download', $doc) }}" class="btn-secondary btn-sm">↓</a>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @else
                    <p class="text-sm text-gray-400 text-center py-4">No documents uploaded yet.</p>
                    @endif
                </div>
            </div>
        </div>

        {{-- ── Right column ── --}}
        <div class="space-y-5">

            {{-- Certificate --}}
            @if($asset->certificate && $asset->certificate->isValid())
            <div class="card border-green-200 bg-gradient-to-br from-green-50 to-emerald-50">
                <div class="card-body text-center">
                    <div class="w-12 h-12 bg-green-600 rounded-full flex items-center justify-center mx-auto mb-3">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    </div>
                    <h4 class="font-bold text-green-900 text-sm">Verified Certificate</h4>
                    <p class="font-mono text-xs text-green-700 mt-1">{{ $asset->certificate->certificate_number }}</p>
                    <p class="text-xs text-green-600 mt-1">Issued {{ $asset->certificate->issued_at->format('d M Y') }}</p>
                    <a href="{{ route('certificates.verify', $asset->certificate->certificate_number) }}"
                       target="_blank" class="mt-3 btn-success btn-sm inline-flex">View Public Certificate</a>
                </div>
            </div>
            @endif

            {{-- Verification status --}}
            @if($asset->verificationRequests->count() > 0)
            @php $verification = $asset->verificationRequests->first(); @endphp
            <div class="card">
                <div class="card-header"><h3 class="font-semibold text-gray-900 text-sm">Verification</h3></div>
                <div class="card-body">
                    <div class="flex items-center justify-between mb-3">
                        <span class="badge badge-{{ $verification->status_color }}">{{ $verification->status_label }}</span>
                        <span class="text-xs text-gray-400 font-mono">{{ $verification->reference }}</span>
                    </div>
                    <div class="text-xs text-gray-500 mb-2">Stage: <span class="font-medium text-gray-700">{{ $verification->stage_label }}</span></div>
                    <div class="w-full bg-gray-100 rounded-full h-1.5">
                        <div class="bg-blue-600 h-1.5 rounded-full" style="width: {{ ($verification->stage_order / 5) * 100 }}%"></div>
                    </div>
                    <a href="{{ route('verifications.show', $verification) }}" class="btn-secondary btn-sm mt-4 w-full justify-center">Track Progress</a>
                </div>
            </div>
            @endif

            {{-- Stolen report history --}}
            @if($asset->stolenReports->count() > 0)
            <div class="card {{ $activeStolen ? 'border-red-200' : '' }}">
                <div class="card-header">
                    <h3 class="font-semibold text-gray-900 text-sm">Stolen Report History</h3>
                    @if($activeStolen)<span class="badge bg-red-600 text-white text-xs">Active</span>@endif
                </div>
                <div class="divide-y divide-gray-50">
                    @foreach($asset->stolenReports as $report)
                    <div class="px-4 py-3">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-xs font-semibold {{ $report->status === 'active' ? 'text-red-700' : 'text-green-700' }}">
                                {{ $report->status === 'active' ? '🔴 Active' : '🟢 Recovered' }}
                            </span>
                            <span class="text-xs text-gray-400">{{ $report->date_stolen->format('d M Y') }}</span>
                        </div>
                        <p class="text-xs text-gray-600">{{ Str::limit($report->description, 100) }}</p>
                        @if($report->recovered_at)
                        <p class="text-xs text-green-600 mt-1">Recovered: {{ $report->recovered_at->format('d M Y') }}</p>
                        @endif
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            {{-- Ownership history --}}
            <div class="card">
                <div class="card-header"><h3 class="font-semibold text-gray-900 text-sm">Ownership History</h3></div>
                <div class="card-body">
                    @if($asset->ownershipHistory->count() > 0)
                    <div class="space-y-3">
                        @foreach($asset->ownershipHistory as $history)
                        <div class="flex gap-3 text-xs">
                            <div class="w-2 h-2 rounded-full bg-blue-500 mt-1 flex-shrink-0"></div>
                            <div>
                                <div class="font-medium text-gray-700">
                                    @if($history->fromUser) {{ $history->fromUser->name }} → {{ $history->toUser->name }}
                                    @else Initial registration by {{ $history->toUser->name }}
                                    @endif
                                </div>
                                <div class="text-gray-400">{{ $history->transfer_date->format('d M Y') }}</div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @else
                    <p class="text-xs text-gray-400">No transfers yet.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ── Report Stolen Modal ── --}}
<div id="stolen-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/60">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg">
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
            <div class="flex items-center gap-2">
                <span class="text-red-600 text-lg">🚨</span>
                <h3 class="font-bold text-gray-900">Report Asset as Stolen</h3>
            </div>
            <button type="button" onclick="closeStolenModal()" class="text-gray-400 hover:text-gray-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form method="POST" action="{{ route('assets.report-stolen', $asset) }}" class="p-6 space-y-4">
            @csrf
            <div class="bg-red-50 border border-red-200 rounded-lg p-3 text-xs text-red-700">
                This will flag <strong>{{ $asset->title }}</strong> as stolen on the platform and alert all users. Only report if genuinely stolen.
            </div>

            <div>
                <label class="form-label">Date Stolen <span class="text-red-500">*</span></label>
                <input type="date" name="date_stolen" required max="{{ date('Y-m-d') }}" class="form-input">
            </div>

            <div>
                <label class="form-label">Description <span class="text-red-500">*</span>
                    <span class="font-normal text-gray-400 text-xs">(min. 20 characters)</span>
                </label>
                <textarea name="description" required minlength="20" rows="3" class="form-input"
                          placeholder="Describe what happened, any identifying details, circumstances of theft..."></textarea>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">Last Seen Location</label>
                    <input type="text" name="last_seen_location" class="form-input" placeholder="e.g. Ikeja, Lagos">
                </div>
                <div>
                    <label class="form-label">Police Report Number</label>
                    <input type="text" name="police_report_number" class="form-input" placeholder="PR/2026/12345">
                </div>
            </div>

            <div class="flex gap-3 pt-2">
                <button type="submit" class="btn-danger flex-1 justify-center">🚨 Submit Stolen Report</button>
                <button type="button" onclick="closeStolenModal()" class="btn-secondary">Cancel</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
function openStolenModal()  { document.getElementById('stolen-modal').classList.replace('hidden','flex'); }
function closeStolenModal() { document.getElementById('stolen-modal').classList.replace('flex','hidden'); }
document.getElementById('stolen-modal').addEventListener('click', function(e) {
    if (e.target === this) closeStolenModal();
});
</script>
@endpush
@endsection
