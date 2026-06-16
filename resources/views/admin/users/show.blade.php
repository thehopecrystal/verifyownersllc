@extends('layouts.admin')
@section('title', $user->name)
@section('page-title', 'User Details')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="card">
        <div class="card-body">
            <div class="flex items-center gap-4">
                <img src="{{ $user->avatar_url }}" class="w-16 h-16 rounded-full" alt="">
                <div class="flex-1">
                    <h2 class="text-xl font-bold text-gray-900">{{ $user->name }}</h2>
                    @if($user->username)
                    <p class="text-sm text-blue-600 font-mono">{{ '@' . $user->username }}</p>
                    @endif
                    <p class="text-gray-500">{{ $user->email }}</p>
                    <div class="flex gap-2 mt-2">
                        <span class="badge badge-{{ $user->role === 'super_admin' ? 'purple' : ($user->role === 'admin' ? 'blue' : 'gray') }}">
                            {{ str_replace('_', ' ', ucfirst($user->role)) }}
                        </span>
                        <span class="badge badge-{{ $user->kyc_status === 'verified' ? 'green' : 'yellow' }}">{{ ucfirst($user->kyc_status) }}</span>
                        <span class="badge {{ $user->is_active ? 'badge-green' : 'badge-red' }}">{{ $user->is_active ? 'Active' : 'Suspended' }}</span>
                    </div>
                </div>
                <div class="flex gap-2">
                    @if($user->id !== auth()->id())
                    <form method="POST" action="{{ route('admin.users.toggle-status', $user) }}">
                        @csrf
                        <button type="submit" class="{{ $user->is_active ? 'btn-danger' : 'btn-success' }} btn-sm"
                                onclick="return confirm('{{ $user->is_active ? 'Suspend' : 'Activate' }} this user?')">
                            {{ $user->is_active ? 'Suspend' : 'Activate' }}
                        </button>
                    </form>
                    @if(auth()->user()->isSuperAdmin() && !in_array($user->role, ['super_admin']))
                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}"
                          data-name="{{ $user->name }}"
                          onsubmit="return confirm('Permanently delete ' + this.dataset.name + '? This cannot be undone.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-danger btn-sm">Delete</button>
                    </form>
                    @endif
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="stat-card text-center">
            <div class="text-2xl font-bold text-gray-900">{{ $user->assets->count() }}</div>
            <div class="text-sm text-gray-500 mt-1">Total Assets</div>
        </div>
        <div class="stat-card text-center">
            <div class="text-2xl font-bold text-gray-900">{{ $user->verificationRequests->count() }}</div>
            <div class="text-sm text-gray-500 mt-1">Verifications</div>
        </div>
        <div class="stat-card text-center">
            <div class="text-2xl font-bold text-gray-900">{{ $user->transferRequests->count() }}</div>
            <div class="text-sm text-gray-500 mt-1">Transfers</div>
        </div>
    </div>

    {{-- Role management --}}
    @if($user->id !== auth()->id())
    <div class="card">
        <div class="card-header"><h3 class="font-semibold text-gray-900 text-sm">Role Management</h3></div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.users.role', $user) }}" class="flex gap-3 items-end">
                @csrf
                <div class="flex-1">
                    <label class="form-label text-xs">Assign Role</label>
                    <select name="role" class="form-select">
                        <option value="user" {{ $user->role === 'user' ? 'selected' : '' }}>User</option>
                        <option value="admin" {{ $user->role === 'admin' ? 'selected' : '' }}>Admin</option>
                        @if(auth()->user()->isSuperAdmin())
                        <option value="super_admin" {{ $user->role === 'super_admin' ? 'selected' : '' }}>Super Admin</option>
                        @endif
                    </select>
                </div>
                <button type="submit" class="btn-primary btn-sm" onclick="return confirm('Update this user\'s role?')">Update Role</button>
            </form>
        </div>
    </div>
    @endif

    {{-- Recent assets --}}
    @if($user->assets->count() > 0)
    <div class="card">
        <div class="card-header"><h3 class="font-semibold text-gray-900 text-sm">Registered Assets</h3></div>
        <div class="table-container">
            <table class="table">
                <thead><tr><th>Asset</th><th>Type</th><th>Status</th><th>Registered</th></tr></thead>
                <tbody>
                    @foreach($user->assets->take(10) as $asset)
                    <tr>
                        <td>
                            <div class="font-medium text-sm text-gray-900">{{ $asset->title }}</div>
                            <div class="text-xs text-gray-400">{{ $asset->asset_number }}</div>
                        </td>
                        <td><span class="badge badge-gray text-xs">{{ $asset->asset_type_label }}</span></td>
                        <td><span class="badge badge-{{ $asset->status_color }}">{{ ucfirst($asset->status) }}</span></td>
                        <td class="text-xs text-gray-500">{{ $asset->created_at->format('d M Y') }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif
</div>
@endsection
