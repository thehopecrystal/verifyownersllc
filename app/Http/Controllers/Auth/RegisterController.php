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
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RegisterController extends Controller
{
    /**
     * Return the first payment gateway enabled by the admin, or null if none.
     * Priority: Paystack → Flutterwave → Stripe.
     */
    private function resolveActiveGateway(): ?string
    {
        if (Setting::get('paystack_enabled'))    return 'paystack';
        if (Setting::get('flutterwave_enabled')) return 'flutterwave';
        if (Setting::get('stripe_enabled'))      return 'stripe';
        if (Setting::get('bank_transfer_enabled')) return 'bank_transfer';
        return null;
    }

    public function showForm(Request $request): View
    {
        $referralCode = $request->query('ref');
        $referrer = $referralCode
            ? User::where('referral_code', $referralCode)->first()
            : null;

        $plans          = SubscriptionPlan::where('is_active', true)->orderBy('sort_order')->get();
        $selectedPlanId = $request->query('plan');
        $captcha        = new CaptchaService();
        $paymentEnabled = $this->resolveActiveGateway() !== null;

        return view('auth.register', compact('referralCode', 'referrer', 'plans', 'selectedPlanId', 'captcha', 'paymentEnabled'));
    }

    public function register(Request $request): RedirectResponse
    {
        $request->validate([
            'name'          => ['required', 'string', 'max:255'],
            'username'      => ['required', 'string', 'min:3', 'max:30', 'unique:users,username', 'regex:/^[a-z0-9_]+$/'],
            'email'         => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'phone'         => ['required', 'string', 'max:20', 'regex:/^[\+]?[\d\s\-\(\)]{7,20}$/'],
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

        // Determine which gateway the admin has enabled
        $gateway = $this->resolveActiveGateway();

        // If a paid plan was selected but no payment gateway is enabled, fall back to free plan
        if ($plan && (float) $plan->price > 0 && !$gateway) {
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

        // Paid plan — create pending subscription and route through the active gateway
        if ($plan && (float) $plan->price > 0 && $gateway) {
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
                'gateway'      => $gateway,
                'description'  => "Subscription: {$plan->name} Plan",
                'payable_type' => UserSubscription::class,
                'payable_id'   => $subscription->id,
            ]);

            return match ($gateway) {
                'paystack'    => $this->initiatePaystackPayment($user, $plan, $reference, $subscription),
                'flutterwave' => $this->initiateFlutterwavePayment($user, $plan, $reference, $subscription),
                'stripe'      => $this->initiateStripePayment($user, $plan, $reference),
                'bank_transfer' => redirect()->route('bank-transfer.instructions', $reference)
                                    ->with('info', "Please complete your bank transfer to activate your {$plan->name} plan."),
            };
        }

        return redirect()->route('verification.notice');
    }

    // ── Gateway initiators ────────────────────────────────────────────────────

    private function initiatePaystackPayment(User $user, SubscriptionPlan $plan, string $reference, UserSubscription $subscription): RedirectResponse
    {
        $response = Http::withToken(config('services.paystack.secret'))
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

        if ($response->successful() && $response->json('status')) {
            return redirect()->away($response->json('data.authorization_url'));
        }

        Log::error('Paystack subscription init failed', $response->json() ?? []);
        return redirect()->route('verification.notice')
            ->with('warning', "Account created! Payment gateway unreachable. Contact support with ref: {$reference}");
    }

    private function initiateFlutterwavePayment(User $user, SubscriptionPlan $plan, string $reference, UserSubscription $subscription): RedirectResponse
    {
        $secret = Setting::getEncrypted('flutterwave_secret_key');

        $response = Http::withToken($secret)
            ->post('https://api.flutterwave.com/v3/payments', [
                'tx_ref'       => $reference,
                'amount'       => (float) $plan->price,
                'currency'     => 'NGN',
                'redirect_url' => route('subscription.callback'),
                'customer'     => ['email' => $user->email, 'name' => $user->name],
                'customizations' => [
                    'title'       => 'VerifyOwners Subscription',
                    'description' => "{$plan->name} Plan",
                ],
                'meta' => [
                    'user_id'         => $user->id,
                    'subscription_id' => $subscription->id,
                ],
            ]);

        if ($response->successful() && $response->json('status') === 'success') {
            return redirect()->away($response->json('data.link'));
        }

        Log::error('Flutterwave subscription init failed', $response->json() ?? []);
        return redirect()->route('verification.notice')
            ->with('warning', "Account created! Payment gateway unreachable. Contact support with ref: {$reference}");
    }

    private function initiateStripePayment(User $user, SubscriptionPlan $plan, string $reference): RedirectResponse
    {
        $secret = Setting::getEncrypted('stripe_secret');

        // Stripe expects amount in smallest currency unit (kobo for NGN)
        $response = Http::withBasicAuth($secret, '')
            ->asForm()
            ->post('https://api.stripe.com/v1/checkout/sessions', [
                'mode'                    => 'payment',
                'client_reference_id'     => $reference,
                'customer_email'          => $user->email,
                'success_url'             => route('subscription.callback') . '?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url'              => route('verification.notice'),
                'line_items[0][quantity]' => 1,
                'line_items[0][price_data][currency]'                  => 'ngn',
                'line_items[0][price_data][unit_amount]'               => (int) ($plan->price * 100),
                'line_items[0][price_data][product_data][name]'        => "{$plan->name} Subscription Plan",
                'line_items[0][price_data][product_data][description]' => $plan->description ?? '',
                'metadata[reference]'                                  => $reference,
            ]);

        if ($response->successful() && $response->json('url')) {
            return redirect()->away($response->json('url'));
        }

        Log::error('Stripe subscription init failed', $response->json() ?? []);
        return redirect()->route('verification.notice')
            ->with('warning', "Account created! Payment gateway unreachable. Contact support with ref: {$reference}");
    }
}
