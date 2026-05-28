<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        $roles = Role::withCount('users')->latest()->get();
        return view('admin.roles.index', compact('roles'));
    }

    public function create(): View
    {
        return view('admin.roles.form', ['role' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name'        => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'permissions' => ['nullable', 'array'],
        ]);

        $slug = \Illuminate\Support\Str::slug($request->name);

        if (Role::where('slug', $slug)->exists()) {
            return back()->withErrors(['name' => 'A role with this name already exists.'])->withInput();
        }

        Role::create([
            'name'        => $request->name,
            'slug'        => $slug,
            'description' => $request->description,
            'permissions' => $request->permissions ?? [],
            'created_by'  => auth()->id(),
            'is_system'   => false,
        ]);

        AuditLog::record('role_created', "Role '{$request->name}' created");

        return redirect()->route('admin.roles.index')->with('success', "Role '{$request->name}' created successfully.");
    }

    public function edit(Role $role): View
    {
        return view('admin.roles.form', compact('role'));
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        if ($role->is_system) {
            return back()->with('error', 'System roles cannot be edited.');
        }

        $request->validate([
            'name'        => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'permissions' => ['nullable', 'array'],
        ]);

        $role->update([
            'name'        => $request->name,
            'description' => $request->description,
            'permissions' => $request->permissions ?? [],
        ]);

        AuditLog::record('role_updated', "Role '{$role->name}' updated");

        return redirect()->route('admin.roles.index')->with('success', "Role updated successfully.");
    }

    public function destroy(Role $role): RedirectResponse
    {
        if ($role->is_system) {
            return back()->with('error', 'System roles cannot be deleted.');
        }

        $role->delete();

        AuditLog::record('role_deleted', "Role '{$role->name}' deleted");

        return back()->with('success', "Role deleted.");
    }
}
