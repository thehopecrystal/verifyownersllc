@extends('layouts.admin')
@section('title', 'User Management')
@section('page-title', 'User Management')

@section('content')
<div class="space-y-5">
    <div class="card">
        <div class="card-body">
            <form method="GET" class="flex flex-col sm:flex-row sm:flex-wrap gap-3 sm:items-end">
                <div>
                    <label class="form-label text-xs">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Name, username, email or phone..." class="form-input w-full sm:w-64">
                </div>
                <div>
                    <label class="form-label text-xs">Role</label>
                    <select name="role" class="form-select w-full sm:w-36">
                        <option value="">All Roles</option>
                        <option value="super_admin" {{ request('role') === 'super_admin' ? 'selected' : '' }}>Super Admin</option>
                        <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                        <option value="user" {{ request('role') === 'user' ? 'selected' : '' }}>User</option>
                    </select>
                </div>
                <div>
                    <label class="form-label text-xs">KYC Status</label>
                    <select name="kyc_status" class="form-select w-full sm:w-36">
                        <option value="">All KYC</option>
                        <option value="verified" {{ request('kyc_status') === 'verified' ? 'selected' : '' }}>Verified</option>
                        <option value="pending" {{ request('kyc_status') === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="unverified" {{ request('kyc_status') === 'unverified' ? 'selected' : '' }}>Unverified</option>
                    </select>
                </div>
                <button type="submit" class="btn-primary btn-sm">Filter</button>
                <a href="{{ route('admin.users.index') }}" class="btn-secondary btn-sm">Clear</a>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Phone</th>
                        <th>Role</th>
                        <th>KYC</th>
                        <th>Assets</th>
                        <th>Status</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $user)
                    <tr>
                        <td>
                            <div class="flex items-center gap-3">
                                <img src="{{ $user->avatar_url }}" class="w-9 h-9 rounded-full" alt="">
                                <div>
                                    <div class="font-medium text-gray-900">{{ $user->name }}</div>
                                    @if($user->username)
                                    <div class="text-xs text-blue-500 font-mono">{{ '@' . $user->username }}</div>
                                    @endif
                                    <div class="text-xs text-gray-400">{{ $user->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="text-sm text-gray-600">{{ $user->phone ?? '—' }}</td>
                        <td>
                            <span class="badge {{ $user->role === 'super_admin' ? 'bg-purple-100 text-purple-800' : ($user->role === 'admin' ? 'badge-blue' : 'badge-gray') }}">
                                {{ str_replace('_', ' ', ucfirst($user->role)) }}
                            </span>
                        </td>
                        <td>
                            <div class="flex items-center gap-2">
                                <span class="badge badge-{{ $user->kyc_status === 'verified' ? 'green' : ($user->kyc_status === 'pending' ? 'yellow' : 'gray') }}">
                                    {{ ucfirst($user->kyc_status) }}
                                </span>
                                @if($user->kyc_status !== 'verified')
                                <form method="POST" action="{{ route('admin.users.kyc.approve', $user) }}">
                                    @csrf
                                    <button type="submit" class="text-xs text-green-600 hover:underline">Verify</button>
                                </form>
                                @endif
                            </div>
                        </td>
                        <td class="text-sm text-gray-700">{{ $user->assets_count }}</td>
                        <td>
                            <span class="badge {{ $user->is_active ? 'badge-green' : 'badge-red' }}">{{ $user->is_active ? 'Active' : 'Suspended' }}</span>
                        </td>
                        <td class="text-xs text-gray-500">{{ $user->created_at->format('d M Y') }}</td>
                        <td>
                            <div class="flex gap-2">
                                <a href="{{ route('admin.users.show', $user) }}" class="btn-secondary btn-sm">View</a>
                                @if($user->id !== auth()->id())
                                <form method="POST" action="{{ route('admin.users.toggle-status', $user) }}">
                                    @csrf
                                    <button type="submit" onclick="return confirm('{{ $user->is_active ? 'Suspend' : 'Activate' }} this user?')"
                                            class="{{ $user->is_active ? 'btn-danger' : 'btn-success' }} btn-sm">
                                        {{ $user->is_active ? 'Suspend' : 'Activate' }}
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4">{{ $users->links() }}</div>
    </div>
</div>
@endsection
