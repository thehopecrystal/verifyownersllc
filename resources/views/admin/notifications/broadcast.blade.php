@extends('layouts.admin')
@section('title', 'Send Notifications')
@section('page-title', 'Send Notifications to Users')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <div class="grid grid-cols-1 lg:grid-cols-5 gap-6">

        {{-- ── Compose form ── --}}
        <div class="lg:col-span-2 space-y-4">
            <div class="card">
                <div class="card-header">
                    <h3 class="font-semibold text-gray-900">Compose Notification</h3>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.notifications.send') }}" class="space-y-4">
                        @csrf

                        <div>
                            <label class="form-label">Title <span class="text-red-500">*</span></label>
                            <input type="text" name="title" required value="{{ old('title') }}"
                                   class="form-input @error('title') border-red-400 @enderror"
                                   placeholder="e.g. Platform maintenance scheduled">
                        </div>

                        <div>
                            <label class="form-label">Message <span class="text-red-500">*</span></label>
                            <textarea name="message" required rows="4"
                                      class="form-input @error('message') border-red-400 @enderror"
                                      placeholder="Write your notification message here...">{{ old('message') }}</textarea>
                            <p class="text-xs text-gray-400 mt-1">Max 1000 characters</p>
                        </div>

                        <div>
                            <label class="form-label">Notification Type</label>
                            <div class="grid grid-cols-2 gap-2 mt-1">
                                @foreach([
                                    ['value' => 'info',    'label' => 'ℹ️ Info',    'color' => 'blue'],
                                    ['value' => 'success', 'label' => '✅ Success', 'color' => 'green'],
                                    ['value' => 'warning', 'label' => '⚠️ Warning', 'color' => 'amber'],
                                    ['value' => 'alert',   'label' => '🚨 Alert',   'color' => 'red'],
                                ] as $t)
                                <label class="relative cursor-pointer">
                                    <input type="radio" name="type" value="{{ $t['value'] }}"
                                           class="sr-only peer"
                                           {{ old('type', 'info') === $t['value'] ? 'checked' : '' }}>
                                    <div class="flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg border-2 border-gray-200
                                                peer-checked:border-{{ $t['color'] }}-500 peer-checked:bg-{{ $t['color'] }}-50
                                                hover:border-gray-300 transition-all text-sm font-medium text-gray-700">
                                        {{ $t['label'] }}
                                    </div>
                                </label>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <label class="form-label">Action URL <span class="text-gray-400 font-normal text-xs">optional</span></label>
                            <input type="url" name="url" value="{{ old('url') }}"
                                   class="form-input" placeholder="https://...">
                            <p class="text-xs text-gray-400 mt-1">Users can click to navigate to this URL</p>
                        </div>

                        <div>
                            <label class="form-label">Send To <span class="text-red-500">*</span></label>
                            <select name="target" id="target-select" required class="form-select" onchange="toggleTargetFields(this.value)">
                                <option value="all"      {{ old('target') === 'all'      ? 'selected' : '' }}>All Active Users</option>
                                <option value="verified" {{ old('target') === 'verified' ? 'selected' : '' }}>KYC Verified Users Only</option>
                                <option value="role"     {{ old('target') === 'role'     ? 'selected' : '' }}>Users with Specific Role</option>
                                <option value="specific" {{ old('target') === 'specific' ? 'selected' : '' }}>Specific User (by email)</option>
                            </select>
                        </div>

                        {{-- Role picker --}}
                        <div id="field-role" class="hidden">
                            <label class="form-label">Select Role</label>
                            <select name="role" class="form-select">
                                <option value="">Choose role...</option>
                                @foreach($roles as $role)
                                <option value="{{ $role->slug }}" {{ old('role') === $role->slug ? 'selected' : '' }}>
                                    {{ $role->name }}
                                </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Specific user picker --}}
                        <div id="field-email" class="hidden">
                            <label class="form-label">User Email</label>
                            <input type="email" name="email" value="{{ old('email') }}"
                                   class="form-input @error('email') border-red-400 @enderror"
                                   placeholder="user@example.com">
                        </div>

                        <button type="submit" class="btn-primary w-full justify-center"
                                onclick="return confirm('Send this notification?')">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                            Send Notification
                        </button>
                    </form>
                </div>
            </div>

            {{-- Quick stats --}}
            @php
                $userStats = [
                    'All Active'   => \App\Models\User::where('is_active', true)->count(),
                    'KYC Verified' => \App\Models\User::where('kyc_status', 'verified')->count(),
                    'Admins'       => \App\Models\User::whereIn('role', ['admin','super_admin'])->count(),
                ];
            @endphp
            <div class="card">
                <div class="card-header"><h3 class="font-semibold text-gray-900 text-sm">Audience Size</h3></div>
                <div class="card-body space-y-3">
                    @foreach($userStats as $label => $count)
                    <div class="flex justify-between items-center text-sm">
                        <span class="text-gray-600">{{ $label }}</span>
                        <span class="font-semibold text-gray-900 tabular-nums">{{ number_format($count) }}</span>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- ── Recent sends ── --}}
        <div class="lg:col-span-3">
            <div class="card h-full">
                <div class="card-header">
                    <h3 class="font-semibold text-gray-900">Recent Notifications Sent</h3>
                    <span class="text-xs text-gray-400">Last 20 entries</span>
                </div>
                @if($recent->count() > 0)
                <div class="divide-y divide-gray-50">
                    @foreach($recent as $item)
                    @php
                        $typeColors = ['info'=>'blue','success'=>'green','warning'=>'amber','alert'=>'red'];
                        $typeIcons  = ['info'=>'ℹ️','success'=>'✅','warning'=>'⚠️','alert'=>'🚨'];
                        $color = $typeColors[$item->type] ?? 'blue';
                        $icon  = $typeIcons[$item->type] ?? 'ℹ️';
                    @endphp
                    <div class="flex items-start gap-3 px-5 py-4">
                        <div class="w-9 h-9 rounded-lg bg-{{ $color }}-100 flex items-center justify-center flex-shrink-0 text-base">
                            {{ $icon }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="text-sm font-semibold text-gray-900">{{ $item->title }}</span>
                                @if($item->read_at)
                                <span class="badge badge-green text-xs">Read</span>
                                @else
                                <span class="badge badge-yellow text-xs">Unread</span>
                                @endif
                            </div>
                            <p class="text-xs text-gray-500 mt-0.5 line-clamp-2">{{ $item->message }}</p>
                            <div class="flex items-center gap-3 mt-1 text-xs text-gray-400">
                                <span>To: {{ $item->notifiable }}</span>
                                <span>By: {{ $item->sent_by }}</span>
                                <span>{{ \Carbon\Carbon::parse($item->created_at)->diffForHumans() }}</span>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
                @else
                <div class="card-body text-center py-12">
                    <div class="w-14 h-14 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-3">
                        <svg class="w-7 h-7 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                        </svg>
                    </div>
                    <p class="text-gray-500 text-sm font-medium">No notifications sent yet</p>
                    <p class="text-gray-400 text-xs mt-1">Use the form to send your first notification.</p>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function toggleTargetFields(value) {
    document.getElementById('field-role').classList.toggle('hidden',  value !== 'role');
    document.getElementById('field-email').classList.toggle('hidden', value !== 'specific');
}
toggleTargetFields('{{ old('target', 'all') }}');
</script>
@endpush
@endsection
