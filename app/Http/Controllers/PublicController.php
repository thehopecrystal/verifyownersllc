<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function home(): View
    {
        $plans = SubscriptionPlan::where('is_active', true)->orderBy('sort_order')->get();
        return view('pages.home', compact('plans'));
    }

    public function about(): View       { return view('pages.about'); }
    public function howItWorks(): View  { return view('pages.how-it-works'); }
    public function faq(): View         { return view('pages.faq'); }
    public function privacy(): View     { return view('legal.privacy'); }
    public function terms(): View       { return view('legal.terms'); }
    public function refund(): View      { return view('legal.refund'); }

    public function pricing(): View
    {
        $plans = SubscriptionPlan::where('is_active', true)->orderBy('sort_order')->get();
        return view('pages.pricing', compact('plans'));
    }

    public function contact(): View { return view('pages.contact'); }

    public function contactSubmit(Request $request): RedirectResponse
    {
        $request->validate([
            'name'    => ['required', 'string', 'max:255'],
            'email'   => ['required', 'email'],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'min:20', 'max:2000'],
        ]);

        // Log for now — swap for Mail::send when SMTP is configured
        \Illuminate\Support\Facades\Log::info('Contact form submission', $request->only('name','email','subject','message'));

        return back()->with('success', 'Thanks for reaching out! We\'ll get back to you within 24 hours.');
    }
}
