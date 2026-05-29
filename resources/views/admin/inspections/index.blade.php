@extends('layouts.admin')
@section('title', 'Inspections')
@section('page-title', 'Inspection Schedules')

@section('content')
<div class="space-y-5">

    {{-- ── Status filter bar ── --}}
    <div class="flex flex-wrap gap-2">
        @php
        $statuses = ['' => 'All', 'scheduled' => 'Scheduled', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];
        @endphp
        @foreach($statuses as $value => $label)
        <a href="{{ route('admin.inspections.index', array_filter(['status' => $value])) }}"
           class="px-3 py-1.5 rounded-full text-sm font-medium transition-colors
                  {{ request('status', '') === $value
                     ? 'bg-blue-600 text-white'
                     : 'bg-white border border-gray-200 text-gray-600 hover:bg-gray-50' }}">
            {{ $label }}
        </a>
        @endforeach
    </div>

    {{-- ── Table ── --}}
    <div class="card">
        <div class="card-header">
            <h3 class="font-semibold text-gray-900">All Inspections</h3>
            <span class="text-sm text-gray-400">{{ number_format($inspections->total()) }} total</span>
        </div>

        @if($inspections->count() > 0)
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Asset</th>
                        <th>Verification</th>
                        <th>Inspector</th>
                        <th>Scheduled At</th>
                        <th>Location</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($inspections as $schedule)
                    @php
                        $statusColor = match($schedule->status) {
                            'scheduled' => 'yellow',
                            'completed' => 'green',
                            'cancelled' => 'red',
                            default     => 'gray',
                        };
                    @endphp
                    <tr>
                        <td>
                            @if($schedule->verificationRequest?->asset)
                            <div class="font-medium text-sm text-gray-900 max-w-[150px] truncate">
                                {{ $schedule->verificationRequest->asset->title }}
                            </div>
                            <div class="text-xs text-gray-400">
                                {{ $schedule->verificationRequest->asset->asset_type_label }}
                            </div>
                            @else
                            <span class="text-gray-400 text-xs">—</span>
                            @endif
                        </td>
                        <td>
                            @if($schedule->verificationRequest)
                            <a href="{{ route('admin.verifications.show', $schedule->verificationRequest) }}"
                               class="font-mono text-xs text-blue-600 hover:underline">
                                {{ $schedule->verificationRequest->reference }}
                            </a>
                            @else
                            <span class="text-gray-400 text-xs">—</span>
                            @endif
                        </td>
                        <td>
                            @if($schedule->inspector)
                            <div class="flex items-center gap-2">
                                <img src="{{ $schedule->inspector->avatar_url }}" class="w-6 h-6 rounded-full" alt="">
                                <span class="text-sm text-gray-900">{{ $schedule->inspector->name }}</span>
                            </div>
                            @else
                            <span class="text-gray-400 text-xs">Unassigned</span>
                            @endif
                        </td>
                        <td class="text-sm text-gray-700 whitespace-nowrap">
                            {{ $schedule->scheduled_at->format('d M Y') }}<br>
                            <span class="text-xs text-gray-400">{{ $schedule->scheduled_at->format('H:i') }}</span>
                        </td>
                        <td class="text-sm text-gray-600 max-w-[160px]">
                            <span class="truncate block" title="{{ $schedule->location }}">
                                {{ Str::limit($schedule->location, 40) }}
                            </span>
                        </td>
                        <td><span class="badge badge-{{ $statusColor }}">{{ ucfirst($schedule->status) }}</span></td>
                        <td>
                            <div class="flex items-center gap-2">
                                <a href="{{ route('admin.inspections.show', $schedule) }}"
                                   class="btn-secondary btn-sm">View</a>
                                @if($schedule->status !== 'completed' && $schedule->verificationRequest)
                                <button type="button"
                                        data-verification-id="{{ $schedule->verificationRequest->id }}"
                                        data-verification-ref="{{ $schedule->verificationRequest->reference }}"
                                        onclick="openScheduleModal(this)"
                                        class="btn-primary btn-sm">
                                    Reschedule
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4 border-t border-gray-100">
            {{ $inspections->links() }}
        </div>
        @else
        <div class="card-body py-16 text-center">
            <div class="w-14 h-14 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-7 h-7 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
            </div>
            <h3 class="text-base font-semibold text-gray-900 mb-1">No inspections found</h3>
            <p class="text-sm text-gray-500">
                @if(request('status'))
                No {{ request('status') }} inspections. <a href="{{ route('admin.inspections.index') }}" class="text-blue-600 hover:underline">View all</a>
                @else
                Inspections will appear here once scheduled from a verification request.
                @endif
            </p>
        </div>
        @endif
    </div>

</div>

{{-- ── Schedule / Reschedule Modal ── --}}
<div id="schedule-modal"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-lg">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <h2 class="font-semibold text-gray-900">Schedule Inspection</h2>
            <button type="button" onclick="closeScheduleModal()" class="text-gray-400 hover:text-gray-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
        <form id="schedule-form" method="POST" action="">
            @csrf
            <div class="px-6 py-5 space-y-4">
                <div>
                    <label class="form-label">Verification Reference</label>
                    <input type="text" id="modal-verification-ref" class="form-input bg-gray-50" readonly>
                </div>
                <div>
                    <label class="form-label">Inspector <span class="text-red-500">*</span></label>
                    <select name="inspector_id" class="form-input" required>
                        <option value="">Select inspector…</option>
                        @php
                            $inspectors = \App\Models\User::whereIn('role', ['admin', 'super_admin'])
                                ->orWhereJsonContains('sub_roles', 'inspector')
                                ->orderBy('name')
                                ->get();
                        @endphp
                        @foreach($inspectors as $inspector)
                        <option value="{{ $inspector->id }}">{{ $inspector->name }} — {{ $inspector->email }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Scheduled Date & Time <span class="text-red-500">*</span></label>
                    <input type="datetime-local" name="scheduled_at" class="form-input" required
                           min="{{ now()->addHour()->format('Y-m-d\TH:i') }}">
                </div>
                <div>
                    <label class="form-label">Location <span class="text-red-500">*</span></label>
                    <input type="text" name="location" class="form-input" required
                           placeholder="Full address or landmark of the inspection site">
                </div>
                <div>
                    <label class="form-label">Notes <span class="text-gray-400 font-normal">(optional)</span></label>
                    <textarea name="notes" rows="3" class="form-input"
                              placeholder="Additional instructions for the inspector…"></textarea>
                </div>
            </div>
            <div class="px-6 py-4 border-t border-gray-100 flex justify-end gap-3">
                <button type="button" onclick="closeScheduleModal()" class="btn-secondary">Cancel</button>
                <button type="submit" class="btn-primary">Schedule Inspection</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function openScheduleModal(btn) {
    const verificationId  = btn.dataset.verificationId;
    const verificationRef = btn.dataset.verificationRef;

    document.getElementById('modal-verification-ref').value = verificationRef;
    document.getElementById('schedule-form').action =
        '/admin/inspections/' + verificationId + '/schedule';

    const modal = document.getElementById('schedule-modal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeScheduleModal() {
    const modal = document.getElementById('schedule-modal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

// Close on backdrop click
document.getElementById('schedule-modal').addEventListener('click', function (e) {
    if (e.target === this) closeScheduleModal();
});
</script>
@endpush
