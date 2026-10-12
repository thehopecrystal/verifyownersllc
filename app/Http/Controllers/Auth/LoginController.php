<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\LoginDevice;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function showForm(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required'],
        ]);

        $loginInput = $request->input('login');

        // Resolve username to email when the input isn't an email address
        if (filter_var($loginInput, FILTER_VALIDATE_EMAIL)) {
            $email = $loginInput;
        } else {
            $email = User::where('username', $loginInput)->value('email');
            if (! $email) {
                // Use generic error to prevent username enumeration
                throw ValidationException::withMessages([
                    'login' => __('auth.failed'),
                ]);
            }
        }

        if (! Auth::attempt(['email' => $email, 'password' => $request->password], $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'login' => __('auth.failed'),
            ]);
        }

        $user = Auth::user();

        if (! $user->is_active) {
            Auth::logout();
            throw ValidationException::withMessages([
                'login' => __('auth.failed'),
            ]);
        }

        // Update last login info using Eloquent model to respect fillable/casts
        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        $this->trackDevice($request, $user);

        AuditLog::record('login', 'User logged in');

        $request->session()->regenerate();

        if ($user->isAdmin()) {
            return redirect()->intended(route('admin.dashboard'));
        }

        return redirect()->intended(route('dashboard'));
    }

    protected function trackDevice(Request $request, $user): void
    {
        $hash = hash('sha256', $request->userAgent().$request->ip());

        $device = LoginDevice::firstOrNew([
            'user_id' => $user->id,
            'device_hash' => $hash,
        ]);

        $isNew = ! $device->exists;

        $device->fill([
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'last_seen_at' => now(),
            'first_seen_at' => $device->first_seen_at ?? now(),
        ]);

        if ($isNew) {
            $device->device_name = $this->parseDeviceName($request->userAgent());
        }

        $device->save();

        if ($isNew) {
            AuditLog::record('new_device_login', "New device login from IP {$request->ip()}");
        }
    }

    protected function parseDeviceName(?string $userAgent): string
    {
        if (! $userAgent) {
            return 'Unknown Device';
        }

        if (str_contains($userAgent, 'iPhone')) {
            return 'iPhone';
        }
        if (str_contains($userAgent, 'iPad')) {
            return 'iPad';
        }
        if (str_contains($userAgent, 'Android')) {
            return 'Android Device';
        }
        if (str_contains($userAgent, 'Windows')) {
            return 'Windows PC';
        }
        if (str_contains($userAgent, 'Macintosh')) {
            return 'Mac';
        }
        if (str_contains($userAgent, 'Linux')) {
            return 'Linux PC';
        }
        if (str_contains($userAgent, 'CrOS')) {
            return 'Chromebook';
        }

        return 'Unknown Device';
    }

    public function logout(Request $request): RedirectResponse
    {
        AuditLog::record('logout', 'User logged out');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
