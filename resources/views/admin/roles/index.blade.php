@extends('layouts.admin')
@section('title', 'User Roles')
@section('page-title', 'User Roles')

@section('content')
<div class="max-w-4xl mx-auto space-y-5">
    {{-- Create form --}}
    <div class="card">
        <div class="card-header">
            <h3 class="font-semibold text-gray-900">Create New Role</h3>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.roles.store') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Role Name <span class="text-red-500">*</span></label>
                        <input type="text" name="name" required value="{{ old('name') }}"
                               class="form-input @error('name') border-red-400 @enderror"
                               placeholder="e.g. Compliance Officer">
                        @error('name')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="form-label">Description</label>
                        <input type="text" name="description" value="{{ old('description') }}"
                               class="form-input" placeholder="What this role can do">
                    </div>
                </div>
                <div>
                    <label class="form-label">Permissions</label>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 mt-1.5 p-4 bg-gray-50 rounded-xl border border-gray-200">
                        @foreach([
                            'view_assets'       => 'View Assets',
                            'manage_assets'     => 'Manage Assets',
                            'verify_assets'     => 'Verify Assets',
                            'view_users'        => 'View Users',
                            'manage_users'      => 'Manage Users',
                            'view_transfers'    => 'View Transfers',
                            'approve_transfers' => 'Approve Transfers',
                            'view_reports'      => 'View Reports',
                            'manage_settings'   => 'Manage Settings',
                        ] as $value => $label)
                        <label class="flex items-center gap-2 cursor-pointer group">
                            <input type="checkbox" name="permissions[]" value="{{ $value }}"
                                   class="w-4 h-4 text-blue-600 rounded border-gray-300"
                                   {{ in_array($value, old('permissions', [])) ? 'checked' : '' }}>
                            <span class="text-sm text-gray-700 group-hover:text-gray-900">{{ $label }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>
                <button type="submit" class="btn-primary btn-sm">Create Role</button>
            </form>
        </div>
    </div>

    {{-- Roles table --}}
    <div class="card">
        <div class="card-header">
            <h3 class="font-semibold text-gray-900">All Roles</h3>
            <span class="text-sm text-gray-400">{{ $roles->count() }} roles</span>
        </div>
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Role</th>
                        <th>Permissions</th>
                        <th>Users assigned</th>
                        <th>Type</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($roles as $role)
                    <tr>
                        <td>
                            <div class="font-medium text-gray-900">{{ $role->name }}</div>
                            @if($role->description)
                            <div class="text-xs text-gray-400 mt-0.5">{{ $role->description }}</div>
                            @endif
                        </td>
                        <td>
                            @if($role->permissions && count($role->permissions))
                            <div class="flex flex-wrap gap-1">
                                @foreach(array_slice($role->permissions, 0, 3) as $perm)
                                <span class="badge badge-blue text-xs">{{ str_replace('_',' ',ucfirst($perm)) }}</span>
                                @endforeach
                                @if(count($role->permissions) > 3)
                                <span class="badge badge-gray text-xs" title="{{ implode(', ', array_slice($role->permissions, 3)) }}">
                                    +{{ count($role->permissions) - 3 }} more
                                </span>
                                @endif
                            </div>
                            @else
                            <span class="text-xs text-gray-400 italic">No permissions</span>
                            @endif
                        </td>
                        <td>
                            <span class="text-sm font-medium text-gray-700">{{ $role->users_count }}</span>
                        </td>
                        <td>
                            <span class="badge {{ $role->is_system ? 'bg-blue-100 text-blue-800' : 'badge-gray' }}">
                                {{ $role->is_system ? 'System' : 'Custom' }}
                            </span>
                        </td>
                        <td>
                            @if(!$role->is_system)
                            <div class="flex gap-2">
                                <a href="{{ route('admin.roles.edit', $role) }}" class="btn-secondary btn-sm">Edit</a>
                                <form method="POST" action="{{ route('admin.roles.destroy', $role) }}"
                                      onsubmit="return confirm('Delete the {{ $role->name }} role? Users with this role will lose it.')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-danger btn-sm">Delete</button>
                                </form>
                            </div>
                            @else
                            <span class="text-xs text-gray-400 italic">Protected</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="text-center py-8 text-gray-400">No roles defined yet.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
