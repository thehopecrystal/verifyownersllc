<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div class="md:col-span-2">
        <label class="form-label">Asset Title <span class="text-red-500">*</span></label>
        <input type="text" name="title" required value="{{ old('title') }}"
               class="form-input" placeholder="Descriptive name for this asset">
    </div>
    <div class="md:col-span-2">
        <label class="form-label">Description</label>
        <textarea name="description" rows="2" class="form-input" placeholder="Optional description">{{ old('description') }}</textarea>
    </div>
    <div>
        <label class="form-label">State <span class="text-red-500">*</span></label>
        <select name="state" required class="form-select">
            <option value="">Select state</option>
            @foreach(['Abia','Adamawa','Akwa Ibom','Anambra','Bauchi','Bayelsa','Benue','Borno','Cross River','Delta','Ebonyi','Edo','Ekiti','Enugu','FCT','Gombe','Imo','Jigawa','Kaduna','Kano','Katsina','Kebbi','Kogi','Kwara','Lagos','Nasarawa','Niger','Ogun','Ondo','Osun','Oyo','Plateau','Rivers','Sokoto','Taraba','Yobe','Zamfara'] as $state)
            <option value="{{ $state }}" {{ old('state') == $state ? 'selected' : '' }}>{{ $state }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="form-label">LGA</label>
        <input type="text" name="lga" value="{{ old('lga') }}" class="form-input" placeholder="Local Government Area">
    </div>
    <div>
        <label class="form-label">Location Address <span class="text-red-500">*</span></label>
        <input type="text" name="location_address" required value="{{ old('location_address') }}"
               class="form-input" placeholder="Full address">
    </div>
    <div>
        <label class="form-label">Estimated Value (₦)</label>
        <input type="number" name="estimated_value" value="{{ old('estimated_value') }}"
               class="form-input" placeholder="0.00" step="0.01" min="0">
    </div>
</div>
