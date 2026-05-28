@extends('layouts.public')
@section('title', 'Privacy Policy')

@section('content')
<section class="bg-slate-900 pt-28 pb-12">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="section-tag bg-blue-600/20 text-blue-300 border border-blue-500/30 mb-5">Legal</div>
        <h1 class="text-3xl sm:text-4xl font-black text-white mb-3">Privacy Policy</h1>
        <p class="text-slate-400 text-sm">Last updated: {{ date('d F Y') }} &nbsp;·&nbsp; Effective: 1 January 2025</p>
    </div>
</section>

<section class="py-16 bg-white">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-10">
            {{-- Sticky contents --}}
            <div class="hidden lg:block">
                <div class="sticky top-24 bg-gray-50 rounded-xl p-4 text-sm">
                    <div class="font-semibold text-gray-900 mb-3">Contents</div>
                    <ul class="space-y-1.5">
                        @foreach(['Information We Collect','How We Use Information','Data Sharing','Data Security','Your Rights','Cookies','Children\'s Privacy','Changes to Policy','Contact'] as $i => $section)
                        <li><a href="#section-{{ $i+1 }}" class="text-gray-500 hover:text-blue-600 transition-colors">{{ $section }}</a></li>
                        @endforeach
                    </ul>
                </div>
            </div>

            {{-- Content --}}
            <div class="lg:col-span-3 legal-prose">
                <p>VerifyOwners ("we," "us," "our") is committed to protecting your personal information. This Privacy Policy explains how we collect, use, share, and protect data when you use our platform at verifyowners.com and related services.</p>
                <p>By using VerifyOwners, you consent to the practices described in this Policy.</p>

                <h2 id="section-1">1. Information We Collect</h2>
                <h3>Account Information</h3>
                <p>When you register, we collect your name, email address, phone number, and password hash. You may optionally provide a profile photo and address.</p>
                <h3>Identity Verification (KYC)</h3>
                <p>For KYC purposes, we may collect your National Identification Number (NIN), BVN, or government-issued ID details. This information is encrypted at rest and never shared without your consent.</p>
                <h3>Asset Data</h3>
                <p>When you register an asset, we collect all relevant asset details including title numbers, VINs, IMEIs, location coordinates, and estimated values. We also store documents you upload.</p>
                <h3>Usage Data</h3>
                <p>We automatically collect log data including IP addresses, browser type, pages visited, and time of access for security and analytics purposes.</p>
                <h3>Payment Information</h3>
                <p>Payment card details are processed by our payment providers (Paystack, Flutterwave, Stripe) and are never stored on our servers. We only store transaction references and amounts.</p>

                <h2 id="section-2">2. How We Use Your Information</h2>
                <ul>
                    <li>To provide, maintain, and improve our services</li>
                    <li>To verify your identity and the assets you register</li>
                    <li>To process payments and manage subscriptions</li>
                    <li>To send you service notifications, verification updates, and alerts</li>
                    <li>To detect and prevent fraud, abuse, and illegal activity</li>
                    <li>To comply with legal obligations and respond to lawful requests</li>
                    <li>To conduct analytics to improve platform performance</li>
                </ul>
                <p>We will not use your data for unsolicited marketing without your explicit consent.</p>

                <h2 id="section-3">3. Data Sharing</h2>
                <p>We do not sell your personal data. We share information only in the following circumstances:</p>
                <ul>
                    <li><strong>With your consent:</strong> When you initiate an ownership transfer, we share relevant details with the new owner.</li>
                    <li><strong>Verification partners:</strong> We work with licensed surveyors, inspectors, and government agencies who must sign confidentiality agreements.</li>
                    <li><strong>Service providers:</strong> Payment processors, cloud storage, and email providers acting as data processors under NDPR-compliant agreements.</li>
                    <li><strong>Legal requirements:</strong> When required by Nigerian law, court order, or to cooperate with law enforcement in fraud investigations.</li>
                </ul>

                <h2 id="section-4">4. Data Security</h2>
                <p>We implement industry-standard security measures including:</p>
                <ul>
                    <li>256-bit AES encryption for data at rest</li>
                    <li>TLS 1.3 encryption for all data in transit</li>
                    <li>Role-based access controls limiting internal data access</li>
                    <li>Regular security audits and penetration testing</li>
                    <li>Automatic session expiry and anomaly detection</li>
                </ul>
                <p>While we implement rigorous security measures, no system is 100% secure. In the event of a data breach, we will notify affected users within 72 hours as required by the NDPA 2023.</p>

                <h2 id="section-5">5. Your Rights</h2>
                <p>Under the Nigeria Data Protection Act 2023 (NDPA), you have the right to:</p>
                <ul>
                    <li><strong>Access:</strong> Request a copy of all personal data we hold about you</li>
                    <li><strong>Rectification:</strong> Correct inaccurate or incomplete data</li>
                    <li><strong>Erasure:</strong> Request deletion of your account and personal data (subject to legal retention requirements)</li>
                    <li><strong>Portability:</strong> Receive your data in a structured, machine-readable format</li>
                    <li><strong>Objection:</strong> Object to specific uses of your data</li>
                    <li><strong>Restriction:</strong> Request that we limit how we process your data</li>
                </ul>
                <p>To exercise any of these rights, contact us at <a href="mailto:privacy@verifyowners.com">privacy@verifyowners.com</a>. We respond within 30 days.</p>

                <h2 id="section-6">6. Cookies</h2>
                <p>We use essential cookies for session management and security. We use analytics cookies (such as Google Analytics) to understand how users interact with our platform. You can disable non-essential cookies in your browser settings without affecting core functionality.</p>

                <h2 id="section-7">7. Children's Privacy</h2>
                <p>VerifyOwners is not intended for users under 18. We do not knowingly collect data from minors. If you believe a minor has created an account, contact us immediately.</p>

                <h2 id="section-8">8. Changes to this Policy</h2>
                <p>We may update this Privacy Policy periodically. We will notify registered users by email at least 14 days before any material changes take effect. Continued use of the platform after changes constitutes acceptance of the updated policy.</p>

                <h2 id="section-9">9. Contact</h2>
                <p>For privacy concerns, contact our Data Protection Officer:</p>
                <ul>
                    <li>Email: <a href="mailto:privacy@verifyowners.com">privacy@verifyowners.com</a></li>
                    <li>Address: VerifyOwners DPO, Lagos, Nigeria</li>
                </ul>
                <p>You also have the right to lodge a complaint with the Nigeria Data Protection Commission (NDPC) at <a href="https://ndpb.gov.ng" target="_blank">ndpb.gov.ng</a>.</p>
            </div>
        </div>
    </div>
</section>
@endsection
