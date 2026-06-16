<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Referral;
use App\Models\User;
use App\Notifications\WelcomeNotification;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function showForm(Request $request): View
    {
        $referralCode = $request->query('ref');
        $referrer = $referralCode
            ? User::where('referral_code', $referralCode)->first()
            : null;

        return view('auth.register', compact('referralCode', 'referrer'));
    }

    public function register(Request $request): RedirectResponse
    {
        $request->validate([
            'name'          => ['required', 'string', 'max:255'],
            'username'      => ['required', 'string', 'min:3', 'max:30', 'unique:users,username', 'regex:/^[a-z0-9_]+$/'],
            'email'         => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'phone'         => ['required', 'string', 'max:20'],
            'password'      => ['required', 'string', 'min:8', 'confirmed'],
            'terms'         => ['required', 'accepted'],
            'referral_code' => ['nullable', 'string', 'exists:users,referral_code'],
        ]);

        // Resolve referrer — guard against using a code linked to the same email (self-referral)
        $referrer = null;
        if ($request->filled('referral_code')) {
            $referrer = User::where('referral_code', $request->referral_code)
                ->where('email', '!=', $request->email)   // prevent self-referral
                ->first();
        }

        $user = new User([
            'name'     => $request->name,
            'username' => $request->username,
            'email'    => $request->email,
            'phone'    => $request->phone,
            'password' => $request->password,
        ]);
        $user->referred_by = $referrer?->id;
        $user->save();

        // Record referral
        if ($referrer) {
            Referral::create([
                'referrer_id' => $referrer->id,
                'referred_id' => $user->id,
                'code'        => $request->referral_code,
                'status'      => 'pending',
            ]);
            $referrer->increment('referral_count');
        }

        event(new Registered($user));
        Auth::login($user);
        AuditLog::record('register', 'New user registered' . ($referrer ? " via referral from {$referrer->name}" : ''));

        try { $user->notify(new WelcomeNotification()); } catch (\Exception) {}

        return redirect()->route('verification.notice');
    }
}
