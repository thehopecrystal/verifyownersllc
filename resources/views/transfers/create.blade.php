@extends('layouts.app')
@section('title', 'Initiate Ownership Transfer')
@section('page-title', 'Initiate Ownership Transfer')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    {{-- Asset info banner --}}
    <div class="card border-blue-200 bg-blue-50">
        <div class="card-body">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 bg-blue-600 rounded-xl flex items-center justify-center flex-shrink-0">
                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                </div>
                <div>
                    <h3 class="font-bold text-blue-900">Initiating Transfer</h3>
                    <p class="text-blue-700 text-sm">{{ $asset->title }} — {{ $asset->asset_number }}</p>
                    <p class="text-blue-600 text-xs mt-0.5">{{ $asset->asset_type_label }} • {{ $asset->state }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Info box --}}
    <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 flex gap-3">
        <svg class="w-5 h-5 text-amber-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <div class="text-sm text-amber-800">
            <p class="font-semibold mb-1">How the transfer process works:</p>
            <ol class="list-decimal list-inside space-y-0.5 text-xs text-amber-700">
                <li>You submit the transfer request with the new owner's details</li>
                <li>The new owner receives an email to confirm the transfer</li>
                <li>Admin reviews and approves the transfer</li>
                <li>Ownership is officially transferred in the system</li>
            </ol>
        </div>
    </div>

    {{-- Transfer form --}}
    <form method="POST" action="{{ route('transfers.store', $asset) }}" class="space-y-6">
        @csrf

        {{-- New owner details --}}
        <div class="card">
            <div class="card-header">
                <h3 class="font-semibold text-gray-900">New Owner Information</h3>
                <p class="text-xs text-gray-500">Enter the contact details of the person receiving this asset</p>
            </div>
            <div class="card-body space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="md:col-span-2">
                        <label class="form-label">Full Name <span class="text-red-500">*</span></label>
                        <input type="text" name="new_owner_name" required value="{{ old('new_owner_name') }}"
                               class="form-input @error('new_owner_name') border-red-400 @enderror"
                               placeholder="New owner's full legal name">
                    </div>
                    <div>
                        <label class="form-label">Email Address <span class="text-red-500">*</span></label>
                        <input type="email" name="new_owner_email" required value="{{ old('new_owner_email') }}"
                               class="form-input @error('new_owner_email') border-red-400 @enderror"
                               placeholder="email@example.com">
                        <p class="text-xs text-gray-400 mt-1">A confirmation link will be sent to this email</p>
                    </div>
                    <div>
                        <label class="form-label">Phone Number <span class="text-red-500">*</span></label>
                        <input type="tel" name="new_owner_phone" required value="{{ old('new_owner_phone') }}"
                               class="form-input @error('new_owner_phone') border-red-400 @enderror"
                               placeholder="+234 800 000 0000">
                    </div>
                    <div class="md:col-span-2">
                        <label class="form-label">Address</label>
                        <textarea name="new_owner_address" rows="2" class="form-input"
                                  placeholder="New owner's full residential address">{{ old('new_owner_address') }}</textarea>
                    </div>
                    <div>
                        <label class="form-label">ID Type</label>
                        <select name="new_owner_id_type" class="form-select">
                            <option value="">Select ID type</option>
                            <option value="nin">National ID (NIN)</option>
                            <option value="bvn">BVN</option>
                            <option value="passport">International Passport</option>
                            <option value="drivers_license">Driver's License</option>
                            <option value="voters_card">Voter's Card</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">ID Number</label>
                        <input type="text" name="new_owner_id_number" value="{{ old('new_owner_id_number') }}"
                               class="form-input" placeholder="ID document number">
                    </div>
                </div>
            </div>
        </div>

        {{-- Transfer details --}}
        <div class="card">
            <div class="card-header">
                <h3 class="font-semibold text-gray-900">Transfer Details</h3>
            </div>
            <div class="card-body space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Transfer Type <span class="text-red-500">*</span></label>
                        <select name="transfer_type" required class="form-select @error('transfer_type') border-red-400 @enderror">
                            <option value="sale" {{ old('transfer_type') === 'sale' ? 'selected' : '' }}>Sale</option>
                            <option value="gift" {{ old('transfer_type') === 'gift' ? 'selected' : '' }}>Gift</option>
                            <option value="inheritance" {{ old('transfer_type') === 'inheritance' ? 'selected' : '' }}>Inheritance</option>
                            <option value="court_order" {{ old('transfer_type') === 'court_order' ? 'selected' : '' }}>Court Order</option>
                            <option value="divorce_settlement" {{ old('transfer_type') === 'divorce_settlement' ? 'selected' : '' }}>Divorce Settlement</option>
                            <option value="other" {{ old('transfer_type') === 'other' ? 'selected' : '' }}>Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Transfer Date</label>
                        <input type="date" name="transfer_date" value="{{ old('transfer_date', date('Y-m-d')) }}" class="form-input">
                    </div>
                    <div>
                        <label class="form-label">Sale Amount (₦) <span class="text-gray-400 font-normal text-xs">— for sale only</span></label>
                        <input type="number" name="transfer_amount" value="{{ old('transfer_amount') }}"
                               class="form-input" placeholder="0.00" step="0.01" min="0">
                    </div>
                </div>
                <div>
                    <label class="form-label">Transfer Reason / Notes</label>
                    <textarea name="transfer_reason" rows="3" class="form-input"
                              placeholder="Any additional information about this transfer...">{{ old('transfer_reason') }}</textarea>
                </div>
            </div>
        </div>

        {{-- Declaration --}}
        <div class="bg-gray-50 rounded-xl p-4 border border-gray-200">
            <div class="flex items-start gap-3">
                <input type="checkbox" name="declaration" id="declaration" required
                       class="w-4 h-4 text-blue-600 rounded border-gray-300 mt-1 flex-shrink-0">
                <label for="declaration" class="text-sm text-gray-600">
                    I declare that I am the rightful owner of this asset and have the legal right to transfer ownership.
                    I understand that providing false information may result in legal action and account termination.
                </label>
            </div>
        </div>

        <div class="flex gap-3">
            <button type="submit" class="btn-primary">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                Submit Transfer Request
            </button>
            <a href="{{ route('assets.show', $asset) }}" class="btn-secondary">Cancel</a>
        </div>
    </form>
</div>
@endsection
