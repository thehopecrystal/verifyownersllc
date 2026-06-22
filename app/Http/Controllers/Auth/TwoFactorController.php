<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorController extends Controller
{
    public function showVerify(): View
    {
        return view('auth.two-factor');
    }

    public function verify(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'digits:6']]);

        $user      = auth()->user();
        $google2fa = new Google2FA();
        $valid     = $google2fa->verifyKey($user->two_factor_secret, $request->code);

        if (!$valid) {
            return back()->withErrors(['code' => 'The authentication code is invalid. Please try again.']);
        }

        // Regenerate session ID to prevent session fixation after 2FA promotion
        $request->session()->migrate(true);
        $request->session()->put('2fa_passed', true);

        return $user->isAdmin()
            ? redirect()->intended(route('admin.dashboard'))
            : redirect()->intended(route('dashboard'));
    }

    public function setup(Request $request): View
    {
        $google2fa = new Google2FA();
        $secret    = $request->session()->get('2fa_setup_secret') ?? $google2fa->generateSecretKey();

        $request->session()->put('2fa_setup_secret', $secret);
        $request->session()->put('2fa_setup_started_at', now()->timestamp);

        $qrCodeUrl = $google2fa->getQRCodeUrl(config('app.name'), auth()->user()->email, $secret);

        $renderer  = new ImageRenderer(new RendererStyle(200), new SvgImageBackEnd());
        $writer    = new Writer($renderer);
        $qrCodeSvg = base64_encode($writer->writeString($qrCodeUrl));

        return view('auth.two-factor-setup', compact('secret', 'qrCodeSvg'));
    }

    public function enable(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'digits:6']]);

        $secret    = $request->session()->get('2fa_setup_secret');
        $startedAt = $request->session()->get('2fa_setup_started_at', 0);

        if (!$secret) {
            return redirect()->route('two-factor.setup')
                ->with('error', 'Setup session expired. Please start again.');
        }

        // Expire setup after 15 minutes
        if (now()->timestamp - $startedAt > 900) {
            $request->session()->forget(['2fa_setup_secret', '2fa_setup_started_at']);
            return redirect()->route('two-factor.setup')
                ->with('error', 'Setup session expired (15 min). Please start again.');
        }

        $google2fa = new Google2FA();
        if (!$google2fa->verifyKey($secret, $request->code)) {
            return back()->withErrors(['code' => 'The verification code is incorrect. Please check your authenticator app.']);
        }

        \DB::table('users')->where('id', auth()->id())->update([
            'two_factor_secret'  => $secret,
            'two_factor_enabled' => true,
        ]);

        $request->session()->forget(['2fa_setup_secret', '2fa_setup_started_at']);
        $request->session()->migrate(true);
        $request->session()->put('2fa_passed', true);

        return redirect()->route('profile')->with('success', 'Two-factor authentication has been enabled.');
    }

    public function disable(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'string']]);

        $user = auth()->user();

        if (!Hash::check($request->password, $user->password)) {
            return back()->withErrors(['password' => 'The password you entered is incorrect.']);
        }

        \DB::table('users')->where('id', $user->id)->update([
            'two_factor_enabled' => false,
            'two_factor_secret'  => null,
        ]);

        $request->session()->forget('2fa_passed');

        return redirect()->route('profile')->with('success', 'Two-factor authentication has been disabled.');
    }
}
