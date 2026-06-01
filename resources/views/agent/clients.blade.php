@extends('layouts.app')
@section('title', 'My Clients')
@section('page-title', 'My Clients')

@section('content')
<div class="max-w-4xl mx-auto space-y-5">

    {{-- Add client form --}}
    <div class="card">
        <div class="card-header">
            <h3 class="font-semibold text-gray-900">Add a Client</h3>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('agent.clients.add') }}" class="flex flex-wrap gap-3 items-end">
                @csrf
                <div class="flex-1 min-w-56">
                    <label class="form-label text-xs">Client Email Address</label>
                    <input type="email" name="email" required placeholder="client@example.com" class="form-input @error('email') border-red-400 @enderror">
                    @error('email')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="btn-primary btn-sm">Add Client</button>
            </form>
        </div>
    </div>

    {{-- Client list --}}
    <div class="card">
        <div class="card-header">
            <h3 class="font-semibold text-gray-900">My Clients</h3>
            <span class="text-sm text-gray-400">{{ $clients->count() }} client(s)</span>
        </div>

        @if($clients->count() > 0)
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Client</th>
                        <th>KYC Status</th>
                        <th>Assets</th>
                        <th>Joined</th>
                        <th>Added</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($clients as $relation)
                    @php $client = $relation->client; @endphp
                    <tr>
                        <td>
                            <div class="flex items-center gap-3">
                                <img src="{{ $client->avatar_url }}" class="w-8 h-8 rounded-full" alt="">
                                <div>
                                    <div class="text-sm font-medium text-gray-900">{{ $client->name }}</div>
                                    <div class="text-xs text-gray-400">{{ $client->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge badge-{{ $client->kyc_status === 'verified' ? 'green' : ($client->kyc_status === 'pending' ? 'yellow' : 'gray') }}">
                                {{ ucfirst($client->kyc_status ?? 'unverified') }}
                            </span>
                        </td>
                        <td class="text-sm text-gray-700">{{ $client->assets()->count() }}</td>
                        <td class="text-xs text-gray-500">{{ $client->created_at->format('d M Y') }}</td>
                        <td class="text-xs text-gray-500">{{ $relation->created_at->format('d M Y') }}</td>
                        <td>
                            <form method="POST" action="{{ route('agent.clients.remove', $relation) }}"
                                  onsubmit="return confirm('Remove {{ $client->name }} from your clients?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn-danger btn-sm">Remove</button>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @else
        <div class="card-body text-center py-10">
            <div class="w-14 h-14 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-3">
                <svg class="w-7 h-7 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </div>
            <p class="text-gray-500 text-sm font-medium">No clients yet</p>
            <p class="text-gray-400 text-xs mt-1">Add clients by their email address above.</p>
        </div>
        @endif
    </div>
</div>
@endsection
