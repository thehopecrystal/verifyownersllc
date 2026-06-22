<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\Referral;
use App\Models\Setting;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserSubscription;
use App\Notifications\WelcomeNotification;
use App\Services\CaptchaService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function showForm(Request $request): View
    {
        $referralCode = $request->query('ref');
        $referrer = $referralCode
            ? User::where('referral_code', $referralCode)->first()
            : null;

        $plans           = SubscriptionPlan::where('is_active', true)->orderBy('sort_order')->get();
        $selectedPlanId  = $request->query('plan');
        $captcha         = new CaptchaService();
        $paystackEnabled = (bool) Setting::get('paystack_enabled');

        return view('auth.register', compact('referralCode', 'referrer', 'plans', 'selectedPlanId', 'captcha', 'paystackEnabled'));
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
            'plan_id'       => ['nullable', 'integer', 'exists:subscription_plans,id'],
        ]);

        // Verify captcha if enabled
        $captcha = new CaptchaService();
        if ($captcha->isEnabled() && !$captcha->verify($request)) {
            return back()
                ->withErrors(['captcha' => 'Captcha verification failed. Please try again.'])
                ->withInput($request->except('password', 'password_confirmation'));
        }

        // Resolve referrer — guard against self-referral
        $referrer = null;
        if ($request->filled('referral_code')) {
            $referrer = User::where('referral_code', $request->referral_code)
                ->where('email', '!=', $request->email)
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

        // Resolve chosen plan
        $plan = $request->filled('plan_id')
            ? SubscriptionPlan::where('id', $request->plan_id)->where('is_active', true)->first()
            : null;

        // Default to the lowest-priced free plan if none selected
        if (!$plan) {
            $plan = SubscriptionPlan::where('is_active', true)
                ->where('price', 0)
                ->orderBy('sort_order')
                ->first();
        }

        // If a paid plan was somehow selected but Paystack is disabled, fall back to free plan
        if ($plan && (float) $plan->price > 0 && !Setting::get('paystack_enabled')) {
            $plan = SubscriptionPlan::where('is_active', true)
                ->where('price', 0)
                ->orderBy('sort_order')
                ->first();
        }

        // Free plan — activate immediately
        if ($plan && (float) $plan->price === 0.0) {
            UserSubscription::create([
                'user_id'   => $user->id,
                'plan_id'   => $plan->id,
                'status'    => 'active',
                'starts_at' => now(),
                'ends_at'   => now()->addDays($plan->duration_days),
            ]);
            return redirect()->route('verification.notice');
        }

        // Paid plan — create pending subscription and redirect to Paystack
        if ($plan && (float) $plan->price > 0) {
            $subscription = UserSubscription::create([
                'user_id'   => $user->id,
                'plan_id'   => $plan->id,
                'status'    => 'pending',
                'starts_at' => null,
                'ends_at'   => null,
            ]);

            $reference = 'VO-SUB-' . strtoupper(Str::random(10));

            Payment::create([
                'user_id'      => $user->id,
                'reference'    => $reference,
                'amount'       => $plan->price,
                'currency'     => 'NGN',
                'status'       => 'pending',
                'gateway'      => 'paystack',
                'description'  => "Subscription: {$plan->name} Plan",
                'payable_type' => UserSubscription::class,
                'payable_id'   => $subscription->id,
            ]);

            $paystackResponse = Http::withToken(config('services.paystack.secret'))
                ->post(config('services.paystack.url') . '/transaction/initialize', [
                    'email'        => $user->email,
                    'amount'       => (int) ($plan->price * 100),
                    'reference'    => $reference,
                    'callback_url' => route('subscription.callback'),
                    'metadata'     => [
                        'user_id'         => $user->id,
                        'subscription_id' => $subscription->id,
                        'plan_name'       => $plan->name,
                        'type'            => 'subscription',
                    ],
                ]);

            if ($paystackResponse->successful() && $paystackResponse->json('status')) {
                return redirect()->away($paystackResponse->json('data.authorization_url'));
            }

            // Gateway unreachable — account created, subscription pending
            return redirect()->route('verification.notice')
                ->with('warning', "Your account was created! However, the payment gateway could not be reached. Your subscription is pending — please contact support with reference: {$reference}");
        }

        return redirect()->route('verification.notice');
    }
}
