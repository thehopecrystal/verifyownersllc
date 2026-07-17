@extends('layouts.public')
@section('title', 'Contact Us')
@section('meta-description', 'Get in touch with the VerifyOwners team. We\'re here to help with questions about asset verification, transfers, or your account.')

@section('content')
<section class="bg-slate-900 pt-28 pb-16">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <div class="section-tag bg-blue-600/20 text-blue-300 border border-blue-500/30 mb-5">Get In Touch</div>
        <h1 class="text-4xl sm:text-5xl font-black text-white mb-5">Contact Us</h1>
        <p class="text-slate-400 text-lg max-w-xl mx-auto">We're here to help. Reach out and we'll respond within 24 hours on business days.</p>
    </div>
</section>

<section class="py-20 bg-white">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-12">

            {{-- Contact channels --}}
            <div class="space-y-6">
                <h2 class="text-xl font-bold text-gray-900">How to Reach Us</h2>

                @foreach([
                    ['icon'=>'📧','title'=>'Email Support',    'value'=>'support@verifyowners.com','sub'=>'We reply within 24 hours'],
                    ['icon'=>'📞','title'=>'Phone',            'value'=>'+1 (314) 246-1297',        'sub'=>'Mon–Fri, 8am–6pm WAT'],
                    ['icon'=>'📍','title'=>'Head Office',      'value'=>'76, Godwin Abbe Way, Gio & Gee Hotel Business Complex, Benin City, Edo State, Nigeria',            'sub'=>'By appointment only'],
                ] as $ch)
                <div class="flex gap-4">
                    <div class="w-11 h-11 bg-blue-50 rounded-xl flex items-center justify-center text-xl flex-shrink-0">{{ $ch['icon'] }}</div>
                    <div>
                        <div class="font-semibold text-gray-900 text-sm">{{ $ch['title'] }}</div>
                        <div class="text-gray-700 text-sm mt-0.5">{{ $ch['value'] }}</div>
                        <div class="text-gray-400 text-xs mt-0.5">{{ $ch['sub'] }}</div>
                    </div>
                </div>
                @endforeach

                <div class="mt-8 pt-6 border-t border-gray-100">
                    <div class="text-sm font-semibold text-gray-900 mb-3">Business Hours</div>
                    <div class="space-y-1.5 text-sm text-gray-600">
                        <div class="flex justify-between"><span>Monday – Friday</span><span class="font-medium">8:00am – 6:00pm</span></div>
                        <div class="flex justify-between"><span>Saturday</span><span class="font-medium">10:00am – 2:00pm</span></div>
                        <div class="flex justify-between"><span>Sunday & Holidays</span><span class="text-gray-400">Closed</span></div>
                    </div>
                </div>

                <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-sm text-amber-800">
                    <div class="font-semibold mb-1">⚡ Quick Response</div>
                    For urgent issues about active verifications, include your verification reference in the subject line.
                </div>
            </div>

            {{-- Contact form --}}
            <div class="lg:col-span-2">
                @if(session('success'))
                <div class="mb-6 p-4 bg-green-50 border border-green-200 rounded-xl flex items-center gap-3">
                    <svg class="w-5 h-5 text-green-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <p class="text-green-800 font-medium">{{ session('success') }}</p>
                </div>
                @endif

                <form method="POST" action="{{ route('contact.submit') }}" class="bg-white border border-gray-200 rounded-2xl p-8 shadow-sm">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 mb-5">
                        <div>
                            <label class="form-label">Your Name <span class="text-red-500">*</span></label>
                            <input type="text" name="name" required value="{{ old('name') }}"
                                   class="form-input @error('name') border-red-400 @enderror"
                                   placeholder="Adebayo Okafor">
                            @error('name')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="form-label">Email Address <span class="text-red-500">*</span></label>
                            <input type="email" name="email" required value="{{ old('email') }}"
                                   class="form-input @error('email') border-red-400 @enderror"
                                   placeholder="you@example.com">
                            @error('email')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="mb-5">
                        <label class="form-label">Subject <span class="text-red-500">*</span></label>
                        <select name="subject" class="form-select @error('subject') border-red-400 @enderror">
                            <option value="">Select a topic</option>
                            @foreach(['General Enquiry','Asset Registration Help','Verification Status','Ownership Transfer','Billing & Payments','Technical Issue','Partnership','Other'] as $opt)
                            <option value="{{ $opt }}" {{ old('subject') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-6">
                        <label class="form-label">Message <span class="text-red-500">*</span></label>
                        <textarea name="message" required rows="5" minlength="20"
                                  class="form-input resize-none @error('message') border-red-400 @enderror"
                                  placeholder="Tell us how we can help you…">{{ old('message') }}</textarea>
                        @error('message')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <button type="submit" class="btn-primary w-full justify-center py-3 text-base">
                        Send Message
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                    </button>

                    <p class="text-center text-xs text-gray-400 mt-4">
                        By submitting, you agree to our
                        <a href="{{ route('legal.privacy') }}" class="text-blue-600 hover:underline">Privacy Policy</a>.
                    </p>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
