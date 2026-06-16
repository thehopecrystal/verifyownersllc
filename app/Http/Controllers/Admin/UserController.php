<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::query();

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }
        if ($request->filled('kyc_status')) {
            $query->where('kyc_status', $request->kyc_status);
        }
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('username', 'like', "%{$request->search}%")
                  ->orWhere('email', 'like', "%{$request->search}%")
                  ->orWhere('phone', 'like', "%{$request->search}%");
            });
        }

        $users = $query->withCount(['assets', 'verificationRequests'])
            ->latest()->paginate(20)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function show(User $user): View
    {
        $user->load(['assets', 'verificationRequests', 'transferRequests']);
        return view('admin.users.show', compact('user'));
    }

    public function toggleStatus(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        \DB::table('users')->where('id', $user->id)->update(['is_active' => !$user->is_active]);
        $user->refresh();
        $status = $user->is_active ? 'activated' : 'suspended';

        AuditLog::record('user_status_changed', "User {$user->email} {$status}");

        return back()->with('success', "User account {$status}.");
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot change your own role.');
        }

        $request->validate(['role' => ['required', 'in:super_admin,admin,user']]);

        if ($request->role === 'super_admin' && !auth()->user()->isSuperAdmin()) {
            return back()->with('error', 'Only super admins can assign super admin roles.');
        }

        \DB::table('users')->where('id', $user->id)->update(['role' => $request->role]);

        AuditLog::record('user_role_changed', "User {$user->email} role changed to {$request->role}");

        return back()->with('success', 'User role updated.');
    }

    public function approveKyc(User $user): RedirectResponse
    {
        \DB::table('users')->where('id', $user->id)->update(['kyc_status' => 'verified', 'kyc_verified_at' => now()]);
        AuditLog::record('kyc_approved', "KYC approved for user {$user->email}");
        return back()->with('success', 'KYC verification approved.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        // Only super admins can delete other admins
        if (in_array($user->role, ['admin', 'super_admin']) && !auth()->user()->isSuperAdmin()) {
            return back()->with('error', 'Only super admins can delete admin accounts.');
        }

        $email = $user->email;
        $name  = $user->name;

        $user->delete(); // soft delete — preserves audit trail and asset records

        AuditLog::record('user_deleted', "User account deleted: {$name} ({$email})");

        return redirect()->route('admin.users.index')
            ->with('success', "User account for {$name} has been deleted.");
    }
}
