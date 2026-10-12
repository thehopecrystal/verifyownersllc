<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\LoginDevice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(): View
    {
        return view('profile.show', ['user' => auth()->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = auth()->user();

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'min:3', 'max:30', 'regex:/^[a-z0-9_]+$/', 'unique:users,username,'.$user->id],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'state' => ['nullable', 'string', 'max:100'],
            'avatar' => ['nullable', 'image', 'max:2048', 'mimes:jpg,jpeg,png,gif,webp'],
        ]);

        $data = $request->only(['name', 'username', 'phone', 'address', 'state']);

        if ($request->hasFile('avatar')) {
            $path = $request->file('avatar')->store('avatars', 'public');
            $data['avatar'] = $path;
        }

        $user->update($data);

        AuditLog::record('profile_update', 'User updated profile');

        return back()->with('success', 'Profile updated successfully.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = auth()->user();

        $request->validate([
            'current_password' => ['required', function ($attr, $val, $fail) use ($user) {
                if (! Hash::check($val, $user->password)) {
                    $fail('Current password is incorrect.');
                }
            }],
            'password' => ['required', 'min:8', 'confirmed'],
        ]);

        $user->update(['password' => Hash::make($request->password)]);

        AuditLog::record('password_change', 'User changed password');

        return back()->with('success', 'Password changed successfully.');
    }

    public function devices(): View
    {
        $devices = auth()->user()->loginDevices()->latest('last_seen_at')->get();

        return view('profile.devices', compact('devices'));
    }

    public function trustDevice(LoginDevice $device): RedirectResponse
    {
        abort_unless($device->user_id === auth()->id(), 403);
        $device->update(['is_trusted' => ! $device->is_trusted]);

        return back()->with('success', $device->is_trusted ? 'Device marked as trusted.' : 'Device trust removed.');
    }

    public function removeDevice(LoginDevice $device): RedirectResponse
    {
        abort_unless($device->user_id === auth()->id(), 403);
        $device->delete();

        return back()->with('success', 'Device removed.');
    }
}
