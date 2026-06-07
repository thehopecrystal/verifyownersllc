@extends('layouts.admin')
@section('title', 'Bank Transfer Payments')
@section('page-title', 'Bank Transfer Payments')

@section('content')
<div class="space-y-5">

    {{-- Stats bar --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        @foreach([
            ['label'=>'Pending',  'value'=>$payments->where('status','pending')->count(),  'bg'=>'bg-amber-50',  'border'=>'border-amber-200', 'text'=>'text-amber-700',  'icon'=>'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
            ['label'=>'Approved', 'value'=>$payments->where('status','success')->count(),  'bg'=>'bg-green-50',  'border'=>'border-green-200', 'text'=>'text-green-700',  'icon'=>'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
            ['label'=>'Rejected', 'value'=>$payments->where('status','failed')->count(),   'bg'=>'bg-red-50',    'border'=>'border-red-200',   'text'=>'text-red-700',    'icon'=>'M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z'],
        ] as $s)
        <div class="{{ $s['bg'] }} border {{ $s['border'] }} rounded-xl px-5 py-4 flex items-center gap-4">
            <div class="w-10 h-10 {{ $s['bg'] }} rounded-lg border {{ $s['border'] }} flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5 {{ $s['text'] }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $s['icon'] }}"/></svg>
            </div>
            <div>
                <div class="text-2xl font-extrabold {{ $s['text'] }}">{{ $s['value'] }}</div>
                <div class="text-xs font-medium text-gray-500">{{ $s['label'] }}</div>
            </div>
        </div>
        @endforeach
    </div>

    {{-- Payments table --}}
    <div class="card">
        <div class="card-header">
            <h3 class="font-semibold text-gray-900">All Bank Transfer Submissions</h3>
            @if($pendingCount > 0)
            <span class="badge badge-yellow">{{ $pendingCount }} pending</span>
            @endif
        </div>

        @if($payments->isEmpty())
        <div class="card-body py-16 text-center">
            <div class="w-14 h-14 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-7 h-7 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                </svg>
            </div>
            <p class="text-gray-500 text-sm">No bank transfer submissions yet.</p>
        </div>
        @else
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>User</th>
                        <th>Amount</th>
                        <th>User Note</th>
                        <th>Proof</th>
                        <th>Submitted</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($payments as $payment)
                    @php $resp = $payment->gateway_response ?? []; @endphp
                    <tr class="{{ $payment->status === 'pending' ? 'bg-amber-50/40' : '' }}">
                        <td class="font-mono text-xs font-semibold text-gray-700">{{ $payment->reference }}</td>
                        <td>
                            <div class="text-sm font-medium text-gray-900">{{ $payment->user->name ?? 'N/A' }}</div>
                            <div class="text-xs text-gray-400">{{ $payment->user->email ?? '' }}</div>
                        </td>
                        <td class="font-bold text-gray-900">₦{{ number_format($payment->amount, 2) }}</td>
                        <td class="text-sm text-gray-700 max-w-xs">
                            <p class="truncate" title="{{ $resp['user_note'] ?? '' }}">
                                {{ $resp['user_note'] ?? '—' }}
                            </p>
                        </td>
                        <td>
                            @if(!empty($resp['proof_path']))
                            <a href="{{ route('admin.bank-transfers.proof', $payment) }}" target="_blank"
                               class="inline-flex items-center gap-1 text-blue-600 hover:underline text-xs font-medium">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                                View Proof
                            </a>
                            @else
                            <span class="text-gray-400 text-xs">No proof</span>
                            @endif
                        </td>
                        <td class="text-xs text-gray-500">{{ $payment->created_at->format('d M Y, g:i A') }}</td>
                        <td>
                            @if($payment->status === 'pending')
                                <span class="badge badge-yellow">Pending</span>
                            @elseif($payment->status === 'success')
                                <span class="badge badge-green">Approved</span>
                            @else
                                <span class="badge badge-red">Rejected</span>
                                @if(!empty($resp['rejection_reason']))
                                <div class="text-xs text-gray-400 mt-0.5">{{ $resp['rejection_reason'] }}</div>
                                @endif
                            @endif
                        </td>
                        <td>
                            @if($payment->status === 'pending')
                            <div class="flex items-center gap-2">
                                {{-- Approve --}}
                                <form method="POST" action="{{ route('admin.bank-transfers.approve', $payment) }}"
                                      onsubmit="return confirm('Approve this transfer and credit ₦{{ number_format($payment->amount,2) }} to the user\'s wallet?')">
                                    @csrf
                                    <button type="submit" class="btn-primary btn-sm">Approve</button>
                                </form>

                                {{-- Reject --}}
                                <button type="button" onclick="document.getElementById('reject-modal-{{ $payment->id }}').classList.remove('hidden')"
                                        class="btn-secondary btn-sm text-red-600 border-red-200 hover:bg-red-50">
                                    Reject
                                </button>
                            </div>

                            {{-- Reject modal (inline) --}}
                            <div id="reject-modal-{{ $payment->id }}" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
                                <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6">
                                    <h4 class="font-semibold text-gray-900 mb-1">Reject Transfer</h4>
                                    <p class="text-sm text-gray-500 mb-4">Ref: <span class="font-mono">{{ $payment->reference }}</span> — ₦{{ number_format($payment->amount, 2) }}</p>
                                    <form method="POST" action="{{ route('admin.bank-transfers.reject', $payment) }}">
                                        @csrf
                                        <div class="mb-4">
                                            <label class="form-label">Reason (optional)</label>
                                            <textarea name="reason" rows="3" class="form-input" placeholder="e.g. Amount mismatch, unverified sender..."></textarea>
                                        </div>
                                        <div class="flex gap-3 justify-end">
                                            <button type="button"
                                                    onclick="document.getElementById('reject-modal-{{ $payment->id }}').classList.add('hidden')"
                                                    class="btn-secondary btn-sm">Cancel</button>
                                            <button type="submit" class="btn-primary btn-sm bg-red-600 hover:bg-red-700 border-red-600">Confirm Reject</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            @else
                            <span class="text-gray-400 text-xs">—</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4">{{ $payments->links() }}</div>
        @endif
    </div>
</div>
@endsection
