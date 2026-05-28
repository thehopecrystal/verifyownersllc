@extends('layouts.public')
@section('title', 'FAQ')
@section('meta-description', 'Frequently asked questions about VerifyOwners — asset registration, verification, transfers, and pricing.')

@section('content')
<section class="bg-slate-900 pt-28 pb-16">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <div class="section-tag bg-blue-600/20 text-blue-300 border border-blue-500/30 mb-5">FAQ</div>
        <h1 class="text-4xl sm:text-5xl font-black text-white mb-5">Frequently Asked Questions</h1>
        <p class="text-slate-400 text-lg">Find answers to the most common questions about our platform.</p>
    </div>
</section>

<section class="py-20 bg-white">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        @php
        $faqs = [
            'Getting Started' => [
                ['q'=>'Is VerifyOwners free to use?','a'=>'Yes! Our Free plan lets you register up to 3 assets at no cost. You can verify, get a certificate, and use the platform fully. Upgrade to Standard or Business for higher limits and priority support.'],
                ['q'=>'Do I need to be a Nigerian citizen to use VerifyOwners?','a'=>'VerifyOwners is currently focused on Nigeria and accepts users from all 36 states and the FCT. We plan to expand to other African countries in 2025.'],
                ['q'=>'How long does verification take?','a'=>'Most assets are verified within 3–5 business days. Standard plan users get priority queue access. Assets requiring field inspection may take up to 7 business days.'],
                ['q'=>'What documents do I need?','a'=>'It depends on your asset type. For land: title deed, survey plan, C-of-O or deed of assignment. For vehicles: vehicle licence, proof of purchase. For electronics: receipt and IMEI. Full document guides are available in the dashboard after registration.'],
            ],
            'Verification & Certificates' => [
                ['q'=>'Is my certificate legally valid?','a'=>'VerifyOwners certificates serve as strong supporting evidence of ownership. While they are not a replacement for formal government title documents, they are accepted by many institutions, buyers, and legal practitioners as a verified ownership record.'],
                ['q'=>'How long is a certificate valid?','a'=>'Certificates are valid for 2 years and can be renewed. If the asset changes ownership, the certificate is automatically linked to the new owner after a verified transfer.'],
                ['q'=>'How does QR code verification work?','a'=>'Every certificate has a unique QR code. Anyone — buyer, lawyer, bank — can scan it with any smartphone to instantly see the verified details of the asset and its owner on our public portal. No account needed.'],
                ['q'=>'Can my certificate be revoked?','a'=>'Yes. If fraud is detected or a legal dispute arises, certificates can be revoked by our compliance team pending investigation. Certificate status (valid/revoked) is always visible on the public verification portal.'],
            ],
            'Ownership Transfers' => [
                ['q'=>'How do I transfer ownership of my asset?','a'=>'Go to your asset\'s page, click "Transfer Ownership", fill in the new owner\'s details (name, email, phone), choose the transfer type (sale, gift, etc.), and submit. The new owner gets an email to confirm, then our team reviews and approves the transfer.'],
                ['q'=>'Can I transfer to someone who isn\'t on VerifyOwners?','a'=>'Yes. You enter their contact details and we send them a confirmation link. If they don\'t have an account, one is created for them automatically when the transfer is approved.'],
                ['q'=>'How long does a transfer take?','a'=>'After the new owner confirms via email, admin review typically takes 1-3 business days. Once approved, ownership is updated immediately.'],
            ],
            'Security & Privacy' => [
                ['q'=>'How secure is my data?','a'=>'We use 256-bit AES encryption for stored data and TLS 1.3 for data in transit. Documents are stored in encrypted vaults. We never sell your personal data. Read our Privacy Policy for full details.'],
                ['q'=>'Who can see my asset details?','a'=>'You control visibility. Your personal details are private. Certificate verification on the public portal shows only the asset type, verified owner name, and certificate status — not your address or ID numbers.'],
                ['q'=>'Can I delete my account?','a'=>'Yes. Contact support to request account deletion. Note that certificate records may be retained for legal compliance purposes even after deletion.'],
            ],
            'Billing & Payments' => [
                ['q'=>'What payment methods do you accept?','a'=>'We accept debit/credit cards via Paystack and Flutterwave, bank transfers, and USSD payments. All transactions are secured by PCI-DSS compliant payment processors.'],
                ['q'=>'Can I get a refund?','a'=>'See our Refund Policy for full details. Generally, subscription fees are non-refundable but we offer credits for service outages and failed verifications.'],
                ['q'=>'Can I cancel my subscription anytime?','a'=>'Yes. Cancel from your account settings at any time. You\'ll retain access until the end of your billing period.'],
            ],
        ];
        @endphp

        <div class="space-y-10">
            @foreach($faqs as $category => $items)
            <div>
                <h2 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                    <div class="w-1 h-5 bg-blue-600 rounded-full"></div>
                    {{ $category }}
                </h2>
                <div class="space-y-3">
                    @foreach($items as $faq)
                    <details class="group border border-gray-200 rounded-xl overflow-hidden">
                        <summary class="flex items-center justify-between px-5 py-4 cursor-pointer list-none hover:bg-gray-50 transition-colors">
                            <span class="font-medium text-gray-900 text-sm">{{ $faq['q'] }}</span>
                            <svg class="w-4 h-4 text-gray-400 flex-shrink-0 transition-transform group-open:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </summary>
                        <div class="px-5 pb-4 text-gray-600 text-sm leading-relaxed border-t border-gray-100 pt-3">
                            {{ $faq['a'] }}
                        </div>
                    </details>
                    @endforeach
                </div>
            </div>
            @endforeach
        </div>

        <div class="mt-12 bg-blue-50 rounded-2xl p-6 text-center border border-blue-100">
            <h3 class="font-bold text-gray-900 mb-2">Still have questions?</h3>
            <p class="text-gray-600 text-sm mb-4">Our support team is available Monday–Friday, 8am–6pm WAT.</p>
            <a href="{{ route('contact') }}" class="btn-primary">Contact Support</a>
        </div>
    </div>
</section>
@endsection
