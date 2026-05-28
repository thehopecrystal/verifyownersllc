@extends('layouts.public')
@section('title', 'Refund Policy')

@section('content')
<section class="bg-slate-900 pt-28 pb-12">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="section-tag bg-blue-600/20 text-blue-300 border border-blue-500/30 mb-5">Legal</div>
        <h1 class="text-3xl sm:text-4xl font-black text-white mb-3">Refund Policy</h1>
        <p class="text-slate-400 text-sm">Last updated: {{ date('d F Y') }} &nbsp;·&nbsp; Effective: 1 January 2025</p>
    </div>
</section>

<section class="py-16 bg-white">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 legal-prose">
        <p>At VerifyOwners, we want you to be completely satisfied with our services. This Refund Policy explains when and how you may request a refund.</p>

        <h2>1. Subscription Fees</h2>
        <h3>General Rule</h3>
        <p>Monthly subscription fees are generally <strong>non-refundable</strong> once a billing period has started. When you subscribe to Standard or Business plans, you gain immediate access to all plan features, and the fee covers that access period.</p>
        <h3>Exceptions — Refunds May Be Granted</h3>
        <ul>
            <li>Your account was charged in error due to a billing system fault</li>
            <li>You were charged twice for the same period (duplicate transaction)</li>
            <li>The platform experienced extended downtime (>24 hours) that materially prevented you from using key features</li>
            <li>You cancelled within 48 hours of subscribing and have not used any premium features during that window</li>
        </ul>

        <h2>2. Verification Fees</h2>
        <p>One-time verification fees are <strong>non-refundable</strong> once a verification review has been initiated by our team, regardless of the outcome. This covers the cost of document review, field inspection coordination, and government liaison services already performed.</p>
        <p>If your verification is rejected and we determine the rejection was due to an internal error on our part, we will re-process the verification at no additional charge.</p>

        <h2>3. Service Credits</h2>
        <p>In circumstances where a full refund is not applicable but a service failure occurred, we may issue <strong>account credits</strong> equivalent to the affected period or service value. Credits are applied to future subscription charges and do not expire for 12 months.</p>

        <h2>4. How to Request a Refund</h2>
        <p>To request a refund, email <a href="mailto:billing@verifyowners.com">billing@verifyowners.com</a> within <strong>14 days</strong> of the transaction with:</p>
        <ul>
            <li>Your registered email address</li>
            <li>Transaction reference or receipt number</li>
            <li>Reason for the refund request</li>
            <li>Any supporting evidence (e.g. screenshots of error)</li>
        </ul>
        <p>We process refund requests within <strong>5–10 business days</strong>. Approved refunds are returned to the original payment method and may take an additional 3–7 business days to appear depending on your bank or card issuer.</p>

        <h2>5. Chargebacks</h2>
        <p>We encourage you to contact us before initiating a chargeback with your bank. Chargebacks incur significant processing fees that we may recover from your account. Accounts with unresolved chargebacks may be suspended pending resolution.</p>

        <h2>6. Cancellations</h2>
        <p>You can cancel your subscription at any time from your account settings. Cancellation takes effect at the end of your current billing period — you retain full access until then. No partial refunds are issued for unused days remaining in a billing period.</p>

        <h2>7. Contact</h2>
        <p>For billing questions or refund requests:</p>
        <ul>
            <li>Email: <a href="mailto:billing@verifyowners.com">billing@verifyowners.com</a></li>
            <li>Response time: 1–2 business days</li>
        </ul>

        <div class="mt-8 bg-blue-50 border border-blue-100 rounded-xl p-5">
            <div class="font-semibold text-blue-900 mb-2">Need help right now?</div>
            <p class="text-blue-800 text-sm mb-3">Our support team can often resolve billing issues faster than a formal refund process.</p>
            <a href="{{ route('contact') }}" class="btn-primary btn-sm">Contact Support</a>
        </div>
    </div>
</section>
@endsection
