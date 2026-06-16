@extends('layouts.admin')
@section('title', 'Edit Asset — ' . $asset->asset_number)
@section('page-title', 'Edit Asset')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">

    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="font-semibold text-gray-900 dark:text-gray-100 text-sm">{{ $asset->title }}</h3>
                <p class="text-xs font-mono text-gray-500 mt-0.5">{{ $asset->asset_number }} · {{ $asset->asset_type_label }}</p>
            </div>
        </div>
        <form method="POST" action="{{ route('admin.assets.update', $asset) }}">
            @csrf
            @method('PUT')
            <div class="card-body space-y-5">

                <div>
                    <label class="form-label">Asset Title <span class="text-red-500">*</span></label>
                    <input type="text" name="title" value="{{ old('title', $asset->title) }}"
                           class="form-input w-full @error('title') border-red-400 @enderror" required>
                    @error('title')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="form-label">Description</label>
                    <textarea name="description" rows="4"
                              class="form-input w-full @error('description') border-red-400 @enderror">{{ old('description', $asset->description) }}</textarea>
                    @error('description')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Status <span class="text-red-500">*</span></label>
                        <select name="status" class="form-select w-full @error('status') border-red-400 @enderror" required>
                            @foreach(['draft' => 'Draft', 'pending' => 'Pending', 'in_review' => 'In Review', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $value => $label)
                            <option value="{{ $value }}" {{ old('status', $asset->status) === $value ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('status')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="form-label">Verification Score (0–100)</label>
                        <input type="number" name="verification_score" min="0" max="100"
                               value="{{ old('verification_score', $asset->verification_score) }}"
                               class="form-input w-full @error('verification_score') border-red-400 @enderror">
                        @error('verification_score')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <label class="form-label">Estimated Value ({{ $asset->currency }})</label>
                    <input type="number" name="estimated_value" step="0.01" min="0"
                           value="{{ old('estimated_value', $asset->estimated_value) }}"
                           class="form-input w-full @error('estimated_value') border-red-400 @enderror"
                           placeholder="e.g. 5000000">
                    @error('estimated_value')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="form-label">Location Address</label>
                    <input type="text" name="location_address"
                           value="{{ old('location_address', $asset->location_address) }}"
                           class="form-input w-full @error('location_address') border-red-400 @enderror"
                           placeholder="Street, area, city">
                    @error('location_address')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">State</label>
                        <input type="text" name="state"
                               value="{{ old('state', $asset->state) }}"
                               class="form-input w-full @error('state') border-red-400 @enderror"
                               placeholder="e.g. Lagos">
                        @error('state')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="form-label">LGA</label>
                        <input type="text" name="lga"
                               value="{{ old('lga', $asset->lga) }}"
                               class="form-input w-full @error('lga') border-red-400 @enderror"
                               placeholder="e.g. Ikeja">
                        @error('lga')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <label class="form-label">Rejection Reason</label>
                    <textarea name="rejection_reason" rows="3"
                              class="form-input w-full @error('rejection_reason') border-red-400 @enderror"
                              placeholder="Required only when setting status to Rejected">{{ old('rejection_reason', $asset->rejection_reason) }}</textarea>
                    @error('rejection_reason')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

            </div>
            <div class="card-body border-t border-gray-100 dark:border-slate-700 flex gap-3">
                <button type="submit" class="btn-primary">Save Changes</button>
                <a href="{{ route('admin.assets.show', $asset) }}" class="btn-secondary">Cancel</a>
            </div>
        </form>
    </div>

</div>
@endsection
