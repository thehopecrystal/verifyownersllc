@extends('layouts.admin')
@section('title', 'Review Verification')
@section('page-title', 'Review Verification Request')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    {{-- Header --}}
    <div class="card">
        <div class="card-body">
            <div class="flex items-start justify-between">
                <div>
                    <div class="flex items-center gap-3 mb-1">
                        <span class="font-mono text-sm text-gray-500">{{ $verification->reference }}</span>
                        <span class="badge badge-{{ $verification->status_color }} text-sm">{{ $verification->status_label }}</span>
                    </div>
                    <h2 class="text-xl font-bold text-gray-900">{{ $verification->asset->title }}</h2>
                    <p class="text-sm text-gray-500 mt-1">{{ $verification->asset->asset_type_label }} • {{ $verification->asset->asset_number }}</p>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('admin.verifications.index') }}" class="btn-secondary btn-sm">← Back</a>
                </div>
            </div>

            {{-- Stage progress --}}
            <div class="mt-5 pt-5 border-t border-gray-100">
                <div class="flex items-center gap-0">
                    @foreach(\App\Models\VerificationRequest::$stages as $key => $stage)
                    @php
                    $isDone = $stage['order'] < $verification->stage_order;
                    $isActive = $key === $verification->current_stage;
                    @endphp
                    <div class="flex-1 flex items-center">
                        <div class="flex flex-col items-center">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold
                                {{ $isDone ? 'bg-green-500 text-white' : ($isActive ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-500') }}">
                                @if($isDone)✓@else{{ $stage['order'] }}@endif
                            </div>
                            <div class="text-xs mt-1 text-center max-w-20 {{ $isActive ? 'text-blue-700 font-semibold' : ($isDone ? 'text-green-700' : 'text-gray-400') }}">
                                {{ $stage['label'] }}
                            </div>
                        </div>
                        @if(!$loop->last)
                        <div class="flex-1 h-0.5 mx-1 {{ $isDone ? 'bg-green-500' : 'bg-gray-200' }}"></div>
                        @endif
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Left: Asset info + Documents --}}
        <div class="lg:col-span-2 space-y-5">
            {{-- Asset details --}}
            <div class="card">
                <div class="card-header"><h3 class="font-semibold text-gray-900 text-sm">Asset Information</h3></div>
                <div class="card-body">
                    <dl class="grid grid-cols-2 gap-x-6 gap-y-3 text-sm">
                        <div><dt class="text-gray-500">Owner</dt><dd class="font-medium text-gray-900">{{ $verification->asset->owner->name }}</dd></div>
                        <div><dt class="text-gray-500">Email</dt><dd class="text-gray-700">{{ $verification->asset->owner->email }}</dd></div>
                        <div><dt class="text-gray-500">Asset Type</dt><dd class="font-medium text-gray-900">{{ $verification->asset->asset_type_label }}</dd></div>
                        <div><dt class="text-gray-500">Location</dt><dd class="text-gray-700">{{ $verification->asset->location_address }}, {{ $verification->asset->state }}</dd></div>
                        @if($verification->asset->estimated_value)
                        <div><dt class="text-gray-500">Estimated Value</dt><dd class="font-medium text-gray-900">₦{{ number_format($verification->asset->estimated_value, 2) }}</dd></div>
                        @endif
                        <div><dt class="text-gray-500">KYC Status</dt>
                            <dd><span class="badge badge-{{ $verification->asset->owner->kyc_status === 'verified' ? 'green' : 'yellow' }}">{{ ucfirst($verification->asset->owner->kyc_status) }}</span></dd>
                        </div>
                    </dl>

                    {{-- Vehicle details --}}
                    @if($verification->asset->vehicle)
                    <div class="mt-4 pt-4 border-t border-gray-100">
                        <h4 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Vehicle Details</h4>
                        <dl class="grid grid-cols-2 gap-x-6 gap-y-2 text-sm">
                            <div><dt class="text-gray-400 text-xs">Make/Model</dt><dd class="font-medium">{{ $verification->asset->vehicle->make }} {{ $verification->asset->vehicle->model }} ({{ $verification->asset->vehicle->year }})</dd></div>
                            <div><dt class="text-gray-400 text-xs">Plate No.</dt><dd class="font-mono">{{ $verification->asset->vehicle->plate_number }}</dd></div>
                            <div><dt class="text-gray-400 text-xs">VIN</dt><dd class="font-mono text-xs">{{ $verification->asset->vehicle->vin_number }}</dd></div>
                            <div><dt class="text-gray-400 text-xs">Engine No.</dt><dd class="font-mono text-xs">{{ $verification->asset->vehicle->engine_number }}</dd></div>
                        </dl>
                    </div>
                    @endif

                    {{-- Electronics details --}}
                    @if($verification->asset->electronics)
                    <div class="mt-4 pt-4 border-t border-gray-100">
                        <h4 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Device Details</h4>
                        <dl class="grid grid-cols-2 gap-x-6 gap-y-2 text-sm">
                            <div><dt class="text-gray-400 text-xs">Brand/Model</dt><dd class="font-medium">{{ $verification->asset->electronics->brand }} {{ $verification->asset->electronics->model }}</dd></div>
                            <div><dt class="text-gray-400 text-xs">Serial No.</dt><dd class="font-mono text-xs">{{ $verification->asset->electronics->serial_number }}</dd></div>
                            <div><dt class="text-gray-400 text-xs">IMEI</dt><dd class="font-mono text-xs">{{ $verification->asset->electronics->imei }}</dd></div>
                        </dl>
                    </div>
                    @endif
                </div>
            </div>

            {{-- Documents --}}
            <div class="card">
                <div class="card-header"><h3 class="font-semibold text-gray-900 text-sm">Submitted Documents</h3></div>
                <div class="card-body">
                    @if($verification->asset->documents->count() > 0)
                    <div class="space-y-3">
                        @foreach($verification->asset->documents as $doc)
                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 bg-white border border-gray-200 rounded-lg flex items-center justify-center">
                                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                </div>
                                <div>
                                    <div class="text-sm font-medium text-gray-900">{{ $doc->name }}</div>
                                    <div class="text-xs text-gray-500">{{ str_replace('_', ' ', ucfirst($doc->document_type)) }} • {{ $doc->file_size_human }}</div>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                @if($doc->is_verified)
                                <span class="badge badge-green text-xs">Verified</span>
                                @else
                                <span class="badge badge-yellow text-xs">Unverified</span>
                                @endif
                                <a href="{{ route('documents.download', $doc) }}" class="btn-secondary btn-sm">Download</a>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @else
                    <p class="text-sm text-gray-400 text-center py-4">No documents submitted.</p>
                    @endif
                </div>
            </div>

            {{-- Activity log --}}
            @if($verification->stageLogs->count() > 0)
            <div class="card">
                <div class="card-header"><h3 class="font-semibold text-gray-900 text-sm">Activity Log</h3></div>
                <div class="card-body">
                    <div class="space-y-4">
                        @foreach($verification->stageLogs as $log)
                        <div class="flex gap-3">
                            <div class="flex flex-col items-center">
                                <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center flex-shrink-0">
                                    <img src="{{ $log->user->avatar_url }}" class="w-8 h-8 rounded-full" alt="">
                                </div>
                                @if(!$loop->last)<div class="w-0.5 flex-1 bg-gray-200 my-1"></div>@endif
                            </div>
                            <div class="pb-4">
                                <div class="text-sm font-medium text-gray-900">{{ $log->user->name }}</div>
                                <div class="text-sm text-gray-600">{{ $log->action }}</div>
                                @if($log->notes)
                                <div class="text-xs text-gray-500 mt-1 italic">"{{ $log->notes }}"</div>
                                @endif
                                <div class="text-xs text-gray-400 mt-1">{{ $log->created_at->format('d M Y H:i') }}</div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif
        </div>

        {{-- Right: Actions --}}
        <div class="space-y-5">
            {{-- Quick actions --}}
            <div class="card">
                <div class="card-header"><h3 class="font-semibold text-gray-900 text-sm">Quick Actions</h3></div>
                <div class="card-body space-y-3">
                    {{-- Assign --}}
                    <form method="POST" action="{{ route('admin.verifications.assign', $verification) }}">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label text-xs">Assign to Admin</label>
                            <select name="assigned_to" class="form-select">
                                <option value="">Select admin...</option>
                                @foreach($admins as $admin)
                                <option value="{{ $admin->id }}" {{ $verification->assigned_to == $admin->id ? 'selected' : '' }}>{{ $admin->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn-secondary btn-sm w-full justify-center">Assign</button>
                    </form>
                </div>
            </div>

            {{-- Update status --}}
            <div class="card">
                <div class="card-header"><h3 class="font-semibold text-gray-900 text-sm">Update Status</h3></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.verifications.status', $verification) }}" class="space-y-3" id="status-form">
                        @csrf
                        <div>
                            <label class="form-label text-xs">New Status</label>
                            <select name="status" id="status-select" class="form-select" onchange="toggleRejectionField(this.value)">
                                @foreach(\App\Models\VerificationRequest::$statuses as $key => $info)
                                <option value="{{ $key }}" {{ $verification->status === $key ? 'selected' : '' }}>{{ $info['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label text-xs">Advance to Stage</label>
                            <select name="stage" class="form-select">
                                <option value="">Keep current stage</option>
                                @foreach(\App\Models\VerificationRequest::$stages as $key => $stage)
                                <option value="{{ $key }}" {{ $verification->current_stage === $key ? 'selected' : '' }}>{{ $stage['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label text-xs">Notes</label>
                            <textarea name="notes" rows="2" class="form-input text-xs" placeholder="Admin notes...">{{ $verification->notes }}</textarea>
                        </div>
                        <div id="rejection-field" class="hidden">
                            <label class="form-label text-xs">Rejection Reason <span class="text-red-500">*</span></label>
                            <textarea name="rejection_reason" rows="2" class="form-input border-red-300 text-xs" placeholder="Why is this being rejected?">{{ $verification->rejection_reason }}</textarea>
                        </div>
                        <div class="flex gap-2">
                            <button type="submit" name="confirm_approve" value="1"
                                    onclick="return confirm('Are you sure you want to update this verification?')"
                                    class="btn-primary btn-sm flex-1 justify-center">Update Status</button>
                        </div>
                        <button type="submit" id="approve-btn"
                                onclick="document.querySelector('[name=status]').value='approved'; return confirm('Approve this asset and generate certificate?')"
                                class="btn-success btn-sm w-full justify-center">
                            ✓ Approve & Generate Certificate
                        </button>
                    </form>
                </div>
            </div>

            {{-- Requester info --}}
            <div class="card">
                <div class="card-header"><h3 class="font-semibold text-gray-900 text-sm">Requester</h3></div>
                <div class="card-body">
                    <div class="flex items-center gap-3 mb-3">
                        <img src="{{ $verification->requester->avatar_url }}" class="w-10 h-10 rounded-full" alt="">
                        <div>
                            <div class="font-medium text-gray-900">{{ $verification->requester->name }}</div>
                            <div class="text-xs text-gray-500">{{ $verification->requester->email }}</div>
                        </div>
                    </div>
                    <dl class="text-xs space-y-1">
                        <div class="flex justify-between"><dt class="text-gray-500">KYC</dt><dd><span class="badge badge-{{ $verification->requester->kyc_status === 'verified' ? 'green' : 'yellow' }}">{{ ucfirst($verification->requester->kyc_status) }}</span></dd></div>
                        <div class="flex justify-between"><dt class="text-gray-500">Member since</dt><dd class="text-gray-700">{{ $verification->requester->created_at->format('M Y') }}</dd></div>
                        <div class="flex justify-between"><dt class="text-gray-500">Total assets</dt><dd class="text-gray-700">{{ $verification->requester->assets()->count() }}</dd></div>
                    </dl>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function toggleRejectionField(status) {
    const field = document.getElementById('rejection-field');
    field.classList.toggle('hidden', status !== 'rejected');
    if (status === 'rejected') {
        field.querySelector('textarea').required = true;
    } else {
        field.querySelector('textarea').required = false;
    }
}
toggleRejectionField('{{ $verification->status }}');
</script>
@endpush
@endsection
