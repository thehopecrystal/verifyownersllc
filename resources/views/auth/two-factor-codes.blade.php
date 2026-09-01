@extends('layouts.auth')
@section('title', 'Your Recovery Codes')
@section('auth-title', 'Save Your Recovery Codes')
@section('auth-subtitle', 'These one-time codes let you sign in if you lose your authenticator device')

@section('content')
<div class="space-y-6">
    <div class="p-4 bg-amber-50/80 dark:bg-amber-900/20 border border-amber-200/50 dark:border-amber-800/30 rounded-xl flex items-start gap-3">
        <svg class="w-5 h-5 text-amber-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
        </svg>
        <div>
            <p class="text-amber-900 dark:text-amber-300 text-sm font-medium">Shown only once</p>
            <p class="text-amber-700 dark:text-amber-400 text-xs mt-0.5">Store these somewhere safe (password manager, printed paper). Each code works exactly once and replaces your authenticator app. Generating new codes invalidates these.</p>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-3" id="codes-grid">
        @foreach($codes as $code)
            <code class="px-3 py-2.5 text-center font-mono text-sm font-semibold tracking-wider bg-gray-50/80 dark:bg-slate-700/40 border border-gray-200/60 dark:border-slate-600 rounded-lg text-gray-800 dark:text-gray-200 select-all">{{ $code }}</code>
        @endforeach
    </div>

    <button type="button" onclick="copyAllCodes()"
            class="w-full py-2.5 text-sm font-medium text-blue-600 border border-blue-200 rounded-lg hover:bg-blue-50 transition">
        Copy all codes
    </button>

    <a href="{{ route('profile') }}" class="btn-primary w-full justify-center py-3 block text-center">
        I've saved my codes — Continue
    </a>

    <p class="text-center text-xs text-gray-400">
        You can regenerate codes anytime from <strong>Profile → Two-Factor Authentication</strong>.
    </p>
</div>

@push('scripts')
<script>
function copyAllCodes() {
    const codes = @json($codes);
    navigator.clipboard.writeText(codes.join('\n')).then(() => {
        const btn = event.currentTarget;
        const original = btn.textContent;
        btn.textContent = 'Copied ✓';
        setTimeout(() => { btn.textContent = original; }, 2000);
    });
}
</script>
@endpush
@endsection