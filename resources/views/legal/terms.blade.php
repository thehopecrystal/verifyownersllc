@extends('layouts.public')
@section('title', 'Terms of Service')

@section('content')
<section class="bg-slate-900 pt-28 pb-12">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="section-tag bg-blue-600/20 text-blue-300 border border-blue-500/30 mb-5">Legal</div>
        <h1 class="text-3xl sm:text-4xl font-black text-white mb-3">Terms of Service</h1>
        <p class="text-slate-400 text-sm">Last updated: {{ date('d F Y') }} &nbsp;·&nbsp; Effective: 1 January 2025</p>
    </div>
</section>

<section class="py-16 bg-white">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-10">
            <div class="hidden lg:block">
                <div class="sticky top-24 bg-gray-50 rounded-xl p-4 text-sm">
                    <div class="font-semibold text-gray-900 mb-3">Contents</div>
                    <ul class="space-y-1.5">
                        @foreach(['Acceptance','Account Registration','Permitted Use','Asset Registration','Verification','Ownership Transfers','Payment','Intellectual Property','Limitation of Liability','Termination','Governing Law','Contact'] as $i => $s)
                        <li><a href="#t{{ $i+1 }}" class="text-gray-500 hover:text-blue-600 transition-colors">{{ $s }}</a></li>
                        @endforeach
                    </ul>
                </div>
            </div>

            <div class="lg:col-span-3 legal-prose">
                <p>These Terms of Service ("Terms") govern your use of VerifyOwners platform and services operated by VerifyOwners Limited ("Company," "we," "us"). By creating an account or using our platform, you agree to be bound by these Terms.</p>

                <h2 id="t1">1. Acceptance of Terms</h2>
                <p>You must be at least 18 years old and legally capable of entering into contracts to use VerifyOwners. By accessing or using our platform, you confirm that you meet these requirements and agree to these Terms and our Privacy Policy.</p>

                <h2 id="t2">2. Account Registration</h2>
                <p>You agree to provide accurate, current, and complete information when creating your account. You are responsible for maintaining the confidentiality of your password and for all activity under your account. Notify us immediately at security@verifyowners.com of any unauthorized access.</p>
                <p>We reserve the right to terminate accounts that contain false information, violate these Terms, or engage in fraudulent activity.</p>

                <h2 id="t3">3. Permitted Use</h2>
                <p>You may use VerifyOwners only for lawful purposes and in accordance with these Terms. You must NOT:</p>
                <ul>
                    <li>Submit false, fabricated, or misleading asset information</li>
                    <li>Upload fraudulent or altered documents</li>
                    <li>Attempt to circumvent our verification processes</li>
                    <li>Use the platform to launder money or facilitate illegal transactions</li>
                    <li>Harass other users or our staff</li>
                    <li>Attempt to hack, reverse-engineer, or disrupt our systems</li>
                    <li>Scrape or use our data for commercial purposes without written permission</li>
                </ul>
                <p>Violations will result in immediate account suspension and may be reported to law enforcement.</p>

                <h2 id="t4">4. Asset Registration</h2>
                <p>When you register an asset, you declare that you are the rightful owner or an authorised representative of the owner. By submitting, you warrant that all information and documents are genuine and accurate.</p>
                <p>We reserve the right to reject registrations that we believe are fraudulent or incomplete. Registering an asset you do not own is a violation of Nigerian law and these Terms.</p>

                <h2 id="t5">5. Verification Services</h2>
                <p>Our verification services involve review by trained professionals using the documents and information you provide. Our certificates are representations of ownership based on the evidence submitted — they do not constitute a legal title deed or replace official government records.</p>
                <p>We exercise reasonable care in our verification process. However, we cannot guarantee the authenticity of every underlying government record and are not liable for errors in public registries beyond our control.</p>
                <p>Verification outcomes (approval, rejection) are at our sole discretion based on evidence reviewed. You may appeal a rejection by contacting support within 30 days.</p>

                <h2 id="t6">6. Ownership Transfers</h2>
                <p>You may only initiate a transfer for assets you currently own on the platform. By initiating a transfer, you confirm that the transaction is genuine, legal, and that the receiving party has agreed to receive the asset.</p>
                <p>VerifyOwners facilitates the documentation of transfers but is not a party to the underlying transaction. Disputes between buyers and sellers are the responsibility of the parties involved.</p>

                <h2 id="t7">7. Payment & Subscriptions</h2>
                <p>Paid plans are billed monthly. Subscription fees are due in advance. We use Paystack, Flutterwave, and Stripe as payment processors — their terms also apply to transactions.</p>
                <p>Prices are listed in Nigerian Naira (₦) and are subject to change with 30 days' notice. Continued use after a price change constitutes acceptance of the new price. See our Refund Policy for refund terms.</p>

                <h2 id="t8">8. Intellectual Property</h2>
                <p>All platform content — including code, design, trademarks, and certificates — is the property of VerifyOwners Limited. You may not copy, reproduce, or use our IP without written permission.</p>
                <p>By uploading documents, you grant us a limited licence to use them solely for the purpose of providing our verification services.</p>

                <h2 id="t9">9. Limitation of Liability</h2>
                <p>TO THE MAXIMUM EXTENT PERMITTED BY NIGERIAN LAW, VERIFYOWNERS IS NOT LIABLE FOR ANY INDIRECT, INCIDENTAL, SPECIAL, OR CONSEQUENTIAL DAMAGES ARISING FROM YOUR USE OF THE PLATFORM, INCLUDING FINANCIAL LOSS FROM FRAUDULENT TRANSACTIONS THAT INVOLVED ASSETS REGISTERED ON OUR PLATFORM.</p>
                <p>Our total aggregate liability for any claim shall not exceed the amount you paid us in the 12 months preceding the claim.</p>

                <h2 id="t10">10. Termination</h2>
                <p>You may close your account at any time by contacting support. We may suspend or terminate your account immediately if you breach these Terms or engage in fraudulent activity. Upon termination, your right to use the platform ceases, but certificate records may be retained for legal purposes.</p>

                <h2 id="t11">11. Governing Law</h2>
                <p>These Terms are governed by the laws of the Federal Republic of Nigeria. Any disputes will be subject to the exclusive jurisdiction of the courts of Lagos State, Nigeria. You agree to submit to personal jurisdiction in Lagos for any legal proceedings.</p>

                <h2 id="t12">12. Contact</h2>
                <p>For questions about these Terms:</p>
                <ul>
                    <li>Email: <a href="mailto:legal@verifyowners.com">legal@verifyowners.com</a></li>
                    <li>Postal: VerifyOwners Limited, Lagos, Nigeria</li>
                </ul>
            </div>
        </div>
    </div>
</section>
@endsection
