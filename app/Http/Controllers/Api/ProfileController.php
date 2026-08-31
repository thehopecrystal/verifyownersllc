<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\LoginDevice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    /**
     * Update the authenticated user's profile.
     */
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'min:3', 'max:30', 'regex:/^[a-z0-9_]+$/', 'unique:users,username,' . $user->id],
            'phone'    => ['nullable', 'string', 'max:20'],
            'address'  => ['nullable', 'string', 'max:500'],
            'state'    => ['nullable', 'string', 'max:100'],
            'avatar'   => ['nullable', 'image', 'max:2048', 'mimes:jpg,jpeg,png,gif,webp'],
        ]);

        $data = $request->only(['name', 'username', 'phone', 'address', 'state']);

        if ($request->hasFile('avatar')) {
            $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }

        $user->update($data);

        AuditLog::record('profile_update_api', 'User updated profile via API');

        return response()->json([
            'message' => 'Profile updated successfully.',
            'user'    => $user->only(['id', 'name', 'username', 'email', 'phone', 'address', 'state', 'avatar_url']),
        ]);
    }

    /**
     * Change the account password.
     */
    public function updatePassword(Request $request): JsonResponse
    {
        $user = $request->user();

        $request->validate([
            'current_password' => ['required', function ($attr, $val, $fail) use ($user) {
                if (!Hash::check($val, $user->password)) {
                    $fail('Current password is incorrect.');
                }
            }],
            'password' => ['required', 'min:8', 'confirmed'],
        ]);

        $user->update(['password' => Hash::make($request->password)]);

        AuditLog::record('password_change_api', 'User changed password via API');

        return response()->json(['message' => 'Password changed successfully.']);
    }

    /**
     * List the devices the account has been used from.
     */
    public function devices(Request $request): JsonResponse
    {
        $devices = $request->user()->loginDevices()
            ->latest('last_seen_at')
            ->get()
            ->map(fn (LoginDevice $device) => [
                'id'           => $device->id,
                'device_name'  => $device->device_name,
                'ip_address'   => $device->ip_address,
                'country'      => $device->country,
                'city'         => $device->city,
                'is_trusted'   => (bool) $device->is_trusted,
                'last_seen_at' => $device->last_seen_at?->toISOString(),
                'first_seen_at' => $device->first_seen_at?->toISOString(),
            ]);

        return response()->json(['data' => $devices]);
    }

    /**
     * Toggle trust for a device.
     */
    public function trustDevice(Request $request, LoginDevice $device): JsonResponse
    {
        abort_unless($device->user_id === $request->user()->id, 403);

        $device->update(['is_trusted' => !$device->is_trusted]);

        return response()->json([
            'message'    => $device->is_trusted ? 'Device marked as trusted.' : 'Device trust removed.',
            'is_trusted' => (bool) $device->is_trusted,
        ]);
    }

    /**
     * Remove a device from the account.
     */
    public function removeDevice(Request $request, LoginDevice $device): JsonResponse
    {
        abort_unless($device->user_id === $request->user()->id, 403);

        $device->delete();

        return response()->json(['message' => 'Device removed.']);
    }
}
