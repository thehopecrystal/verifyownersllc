@extends('layouts.admin')
@section('title', $role ? 'Edit Role' : 'Create Role')
@section('page-title', $role ? 'Edit Role: '.$role->name : 'Create Role')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="card">
        <div class="card-header">
            <h3 class="font-semibold text-gray-900">{{ $role ? 'Edit' : 'New' }} Role</h3>
            <a href="{{ route('admin.settings.index') }}?tab=roles" class="btn-secondary btn-sm">← Back</a>
        </div>
        <div class="card-body">
            <form method="POST"
                  action="{{ $role ? route('admin.roles.update', $role) : route('admin.roles.store') }}"
                  class="space-y-5">
                @csrf
                @if($role) @method('PUT') @endif

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Role Name <span class="text-red-500">*</span></label>
                        <input type="text" name="name" required
                               value="{{ old('name', $role->name ?? '') }}"
                               class="form-input @error('name') border-red-400 @enderror"
                               placeholder="e.g. Compliance Officer">
                    </div>
                    <div>
                        <label class="form-label">Description</label>
                        <input type="text" name="description"
                               value="{{ old('description', $role->description ?? '') }}"
                               class="form-input" placeholder="Brief description">
                    </div>
                </div>

                <div>
                    <label class="form-label">Permissions</label>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 mt-2 p-4 bg-gray-50 rounded-xl">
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
                        @php $checked = in_array($value, old('permissions', $role->permissions ?? [])); @endphp
                        <label class="flex items-center gap-2.5 cursor-pointer group">
                            <input type="checkbox" name="permissions[]" value="{{ $value }}"
                                   class="w-4 h-4 text-blue-600 rounded border-gray-300"
                                   {{ $checked ? 'checked' : '' }}>
                            <span class="text-sm text-gray-700 group-hover:text-gray-900">{{ $label }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="submit" class="btn-primary">
                        {{ $role ? 'Update Role' : 'Create Role' }}
                    </button>
                    <a href="{{ route('admin.settings.index') }}" class="btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
