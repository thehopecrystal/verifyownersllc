<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class SensitiveOpController extends Controller
{
    public function showVerify(): View
    {
        return view('auth.sensitive-op-verify');
    }

    public function verify(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'string']]);

        $user = auth()->user();

        if (! Hash::check($request->password, $user->password)) {
            return back()->withErrors(['password' => 'The password you entered is incorrect.']);
        }

        $request->session()->put('sensitive_op_verified', true);

        $intended = $request->session()->get('intended', route('dashboard'));
        $request->session()->forget('intended');

        return redirect($intended);
    }
}
