@extends('layouts.app')
@section('title', 'Register Asset')
@section('page-title', 'Register New Asset')

@section('content')
<div class="max-w-3xl mx-auto">
    {{-- Asset type selection --}}
    <div class="card mb-6">
        <div class="card-header">
            <h3 class="text-base font-semibold text-gray-900">Select Asset Type</h3>
        </div>
        <div class="card-body">
            <div class="grid grid-cols-2 md:grid-cols-3 gap-3" id="type-selector">
                @foreach([
                    ['id' => 'land', 'label' => 'Land Property', 'color' => 'green', 'icon' => 'M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064'],
                    ['id' => 'vehicle', 'label' => 'Vehicle', 'color' => 'blue', 'icon' => 'M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z'],
                    ['id' => 'electronics', 'label' => 'Electronics', 'color' => 'purple', 'icon' => 'M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z'],
                    ['id' => 'building', 'label' => 'Building', 'color' => 'orange', 'icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4'],
                    ['id' => 'agricultural', 'label' => 'Agricultural', 'color' => 'lime', 'icon' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253'],
                    ['id' => 'corporate', 'label' => 'Corporate Asset', 'color' => 'gray', 'icon' => 'M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
                ] as $type)
                <button type="button" onclick="selectType('{{ $type['id'] }}')"
                    id="type-btn-{{ $type['id'] }}"
                    class="type-btn flex flex-col items-center p-4 rounded-lg border-2 border-gray-200 hover:border-blue-400 transition-all cursor-pointer
                        {{ request()->is('*#' . $type['id']) ? 'border-blue-500 bg-blue-50' : '' }}">
                    <div class="w-10 h-10 bg-{{ $type['color'] }}-100 rounded-lg flex items-center justify-center mb-2">
                        <svg class="w-5 h-5 text-{{ $type['color'] }}-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $type['icon'] }}"/>
                        </svg>
                    </div>
                    <span class="text-sm font-medium text-gray-700">{{ $type['label'] }}</span>
                </button>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Land Form --}}
    <div id="form-land" class="asset-form hidden">
        <div class="card">
            <div class="card-header"><h3 class="font-semibold text-gray-900">Land Property Registration</h3></div>
            <div class="card-body">
                <form method="POST" action="{{ route('assets.store.land') }}" class="space-y-4">
                    @csrf
                    @include('assets.partials.common-fields')
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="form-label">Plot Number</label>
                            <input type="text" name="plot_number" class="form-input" placeholder="e.g. Plot 12">
                        </div>
                        <div>
                            <label class="form-label">Survey Plan Number</label>
                            <input type="text" name="survey_plan_number" class="form-input" placeholder="Survey plan ref">
                        </div>
                        <div>
                            <label class="form-label">Size (sqm)</label>
                            <input type="number" name="size_sqm" class="form-input" placeholder="e.g. 500">
                        </div>
                        <div>
                            <label class="form-label">Land Use Type <span class="text-red-500">*</span></label>
                            <select name="land_use_type" required class="form-select">
                                <option value="residential">Residential</option>
                                <option value="commercial">Commercial</option>
                                <option value="agricultural">Agricultural</option>
                                <option value="industrial">Industrial</option>
                                <option value="mixed">Mixed Use</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label">Title Type</label>
                            <select name="title_type" class="form-select">
                                <option value="">Select title type</option>
                                <option value="c_of_o">Certificate of Occupancy (C of O)</option>
                                <option value="deed_of_assignment">Deed of Assignment</option>
                                <option value="gazette">Gazette</option>
                                <option value="governors_consent">Governor's Consent</option>
                                <option value="customary">Customary Right</option>
                                <option value="leasehold">Leasehold</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label">Title Reference Number</label>
                            <input type="text" name="title_reference" class="form-input" placeholder="Reference number">
                        </div>
                    </div>
                    <button type="submit" class="btn-primary">Register Land Property</button>
                </form>
            </div>
        </div>
    </div>

    {{-- Vehicle Form --}}
    <div id="form-vehicle" class="asset-form hidden">
        <div class="card">
            <div class="card-header"><h3 class="font-semibold text-gray-900">Vehicle Registration</h3></div>
            <div class="card-body">
                <form method="POST" action="{{ route('assets.store.vehicle') }}" class="space-y-4">
                    @csrf
                    @include('assets.partials.common-fields')
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="form-label">Make <span class="text-red-500">*</span></label>
                            <input type="text" name="make" required class="form-input" placeholder="e.g. Toyota">
                        </div>
                        <div>
                            <label class="form-label">Model <span class="text-red-500">*</span></label>
                            <input type="text" name="model" required class="form-input" placeholder="e.g. Camry">
                        </div>
                        <div>
                            <label class="form-label">Year <span class="text-red-500">*</span></label>
                            <input type="number" name="year" required class="form-input" min="1900" max="{{ date('Y') + 1 }}" placeholder="{{ date('Y') }}">
                        </div>
                        <div>
                            <label class="form-label">Color <span class="text-red-500">*</span></label>
                            <input type="text" name="color" required class="form-input" placeholder="e.g. Silver">
                        </div>
                        <div>
                            <label class="form-label">Vehicle Type <span class="text-red-500">*</span></label>
                            <select name="vehicle_type" required class="form-select">
                                <option value="car">Car</option>
                                <option value="truck">Truck</option>
                                <option value="motorcycle">Motorcycle</option>
                                <option value="bus">Bus</option>
                                <option value="van">Van</option>
                                <option value="boat">Boat</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label">Fuel Type</label>
                            <select name="fuel_type" class="form-select">
                                <option value="">Select fuel type</option>
                                <option value="petrol">Petrol</option>
                                <option value="diesel">Diesel</option>
                                <option value="electric">Electric</option>
                                <option value="hybrid">Hybrid</option>
                                <option value="gas">Gas (CNG/LPG)</option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label">Plate Number</label>
                            <input type="text" name="plate_number" class="form-input" placeholder="e.g. ABC-123-DE">
                        </div>
                        <div>
                            <label class="form-label">Engine Number</label>
                            <input type="text" name="engine_number" class="form-input" placeholder="Engine number">
                        </div>
                        <div class="md:col-span-2">
                            <label class="form-label">VIN / Chassis Number</label>
                            <input type="text" name="vin_number" class="form-input" placeholder="17-character VIN">
                        </div>
                    </div>
                    <button type="submit" class="btn-primary">Register Vehicle</button>
                </form>
            </div>
        </div>
    </div>

    {{-- Electronics Form --}}
    <div id="form-electronics" class="asset-form hidden">
        <div class="card">
            <div class="card-header"><h3 class="font-semibold text-gray-900">Electronics Registration</h3></div>
            <div class="card-body">
                <form method="POST" action="{{ route('assets.store.electronics') }}" class="space-y-4">
                    @csrf
                    @include('assets.partials.common-fields')
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="form-label">Device Type <span class="text-red-500">*</span></label>
                            <select name="device_type" required class="form-select">
                                <option value="smartphone">Smartphone</option>
                                <option value="laptop">Laptop</option>
                                <option value="tablet">Tablet</option>
                                <option value="desktop">Desktop</option>
                                <option value="tv">Smart TV</option>
                                <option value="camera">Camera</option>
                                <option value="generator">Generator</option>
                                <option value="appliance">Appliance</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label">Brand <span class="text-red-500">*</span></label>
                            <input type="text" name="brand" required class="form-input" placeholder="e.g. Samsung">
                        </div>
                        <div>
                            <label class="form-label">Model <span class="text-red-500">*</span></label>
                            <input type="text" name="model" required class="form-input" placeholder="e.g. Galaxy S24">
                        </div>
                        <div>
                            <label class="form-label">Color</label>
                            <input type="text" name="color" class="form-input" placeholder="e.g. Black">
                        </div>
                        <div>
                            <label class="form-label">Serial Number</label>
                            <input type="text" name="serial_number" class="form-input" placeholder="Serial number">
                        </div>
                        <div>
                            <label class="form-label">IMEI (for phones/tablets)</label>
                            <input type="text" name="imei" class="form-input" placeholder="15-digit IMEI">
                        </div>
                        <div>
                            <label class="form-label">Storage Capacity</label>
                            <input type="text" name="storage_capacity" class="form-input" placeholder="e.g. 256GB">
                        </div>
                        <div>
                            <label class="form-label">RAM</label>
                            <input type="text" name="ram" class="form-input" placeholder="e.g. 8GB">
                        </div>
                        <div>
                            <label class="form-label">Purchase Date</label>
                            <input type="date" name="purchase_date" class="form-input">
                        </div>
                        <div>
                            <label class="form-label">Warranty Expires</label>
                            <input type="date" name="warranty_expiry" class="form-input">
                        </div>
                        <div>
                            <label class="form-label">Purchase Price (₦)</label>
                            <input type="number" name="purchase_price" class="form-input" placeholder="0.00" step="0.01">
                        </div>
                    </div>
                    <button type="submit" class="btn-primary">Register Electronics</button>
                </form>
            </div>
        </div>
    </div>

    {{-- Building/Other placeholder --}}
    <div id="form-building" class="asset-form hidden">
        <div class="card"><div class="card-body text-center py-10 text-gray-500">Building registration form — coming soon</div></div>
    </div>
    <div id="form-agricultural" class="asset-form hidden">
        <div class="card"><div class="card-body text-center py-10 text-gray-500">Agricultural property registration — coming soon</div></div>
    </div>
    <div id="form-corporate" class="asset-form hidden">
        <div class="card"><div class="card-body text-center py-10 text-gray-500">Corporate asset registration — coming soon</div></div>
    </div>
</div>

@push('scripts')
<script>
function selectType(type) {
    document.querySelectorAll('.asset-form').forEach(f => f.classList.add('hidden'));
    document.querySelectorAll('.type-btn').forEach(b => {
        b.classList.remove('border-blue-500', 'bg-blue-50');
        b.classList.add('border-gray-200');
    });
    const form = document.getElementById('form-' + type);
    const btn = document.getElementById('type-btn-' + type);
    if (form) form.classList.remove('hidden');
    if (btn) { btn.classList.add('border-blue-500', 'bg-blue-50'); btn.classList.remove('border-gray-200'); }
    form?.scrollIntoView({behavior: 'smooth', block: 'start'});
}

// Auto-select based on hash
const hash = window.location.hash?.replace('#', '');
if (hash) selectType(hash);
</script>
@endpush
@endsection
