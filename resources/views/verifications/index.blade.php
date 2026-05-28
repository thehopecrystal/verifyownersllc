@extends('layouts.app')
@section('title', 'My Verifications')
@section('page-title', 'Verification Requests')

@section('content')
<div class="space-y-5">
    <div class="card">
        @if($verifications->count() > 0)
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Asset</th>
                        <th>Stage</th>
                        <th>Status</th>
                        <th>Submitted</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($verifications as $verification)
                    <tr>
                        <td class="font-mono text-xs">{{ $verification->reference }}</td>
                        <td>
                            <div class="font-medium text-sm text-gray-900">{{ $verification->asset->title }}</div>
                            <div class="text-xs text-gray-400">{{ $verification->asset->asset_number }} • {{ $verification->asset->asset_type_label }}</div>
                        </td>
                        <td>
                            <div class="text-xs font-medium text-gray-700">{{ $verification->stage_label }}</div>
                            <div class="w-24 bg-gray-200 rounded-full h-1 mt-1">
                                <div class="bg-blue-500 h-1 rounded-full" style="width: {{ ($verification->stage_order / 5) * 100 }}%"></div>
                            </div>
                        </td>
                        <td><span class="badge badge-{{ $verification->status_color }}">{{ $verification->status_label }}</span></td>
                        <td class="text-xs text-gray-500">{{ $verification->created_at->format('d M Y') }}</td>
                        <td><a href="{{ route('verifications.show', $verification) }}" class="btn-secondary btn-sm">Track</a></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $verifications->links() }}</div>
        @else
        <div class="card-body text-center py-12">
            <p class="text-gray-400 text-sm">No verification requests. Submit an asset for verification from the asset page.</p>
            <a href="{{ route('assets.index') }}" class="btn-primary inline-flex mt-4">View My Assets</a>
        </div>
        @endif
    </div>
</div>
@endsection
