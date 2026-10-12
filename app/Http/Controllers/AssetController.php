<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\Electronics;
use App\Models\LandProperty;
use App\Models\OwnershipHistory;
use App\Models\Vehicle;
use App\Models\VerificationRequest;
use App\Services\FraudDetectionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AssetController extends Controller
{
    public function index(Request $request): View
    {
        $query = Asset::where('user_id', auth()->id())
            ->with(['vehicle', 'electronics', 'landProperty', 'building', 'certificate']);

        if ($request->filled('type')) {
            $query->where('asset_type', $request->type);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', "%{$request->search}%")
                    ->orWhere('asset_number', 'like', "%{$request->search}%");
            });
        }

        $assets = $query->latest()->paginate(12);

        return view('assets.index', compact('assets'));
    }

    public function create(): View|RedirectResponse
    {
        if (! auth()->user()->isKycVerified()) {
            return redirect()->route('kyc.index')
                ->with('error', 'You must complete KYC verification before registering assets. Please upload your identity documents.');
        }

        return view('assets.create');
    }

    private function requireKyc(): ?RedirectResponse
    {
        if (! auth()->user()->isKycVerified()) {
            return redirect()->route('kyc.index')
                ->with('error', 'KYC verification required. Please upload and get your identity documents approved before registering assets.');
        }

        return null;
    }

    public function storeLand(Request $request): RedirectResponse
    {
        if ($redirect = $this->requireKyc()) {
            return $redirect;
        }
        $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'state' => ['required', 'string'],
            'lga' => ['nullable', 'string'],
            'location_address' => ['required', 'string'],
            'estimated_value' => ['nullable', 'numeric', 'min:0'],
            'plot_number' => ['nullable', 'string'],
            'survey_plan_number' => ['nullable', 'string'],
            'size_sqm' => ['nullable', 'numeric', 'min:0'],
            'land_use_type' => ['required', 'in:residential,commercial,agricultural,industrial,mixed,other'],
            'title_type' => ['nullable', 'in:c_of_o,deed_of_assignment,gazette,governors_consent,customary,leasehold,other'],
            'title_reference' => ['nullable', 'string', 'max:100'],
        ]);

        $asset = Asset::create([
            'user_id' => auth()->id(),
            'asset_number' => Asset::generateAssetNumber('land'),
            'asset_type' => 'land',
            'title' => $request->title,
            'description' => $request->description,
            'state' => $request->state,
            'lga' => $request->lga,
            'location_address' => $request->location_address,
            'estimated_value' => $request->estimated_value,
            'status' => 'draft',
        ]);

        LandProperty::create([
            'asset_id' => $asset->id,
            'plot_number' => $request->plot_number,
            'survey_plan_number' => $request->survey_plan_number,
            'size_sqm' => $request->size_sqm,
            'land_use_type' => $request->land_use_type,
            'title_type' => $request->title_type,
            'title_reference' => $request->title_reference,
        ]);

        $this->recordInitialOwnership($asset);
        AuditLog::record('asset_created', "Land asset registered: {$asset->asset_number}", $asset);
        app(FraudDetectionService::class)->analyzeAsset($asset);

        return redirect()->route('assets.show', $asset)->with('success', 'Land property registered successfully.');
    }

    public function storeVehicle(Request $request): RedirectResponse
    {
        if ($redirect = $this->requireKyc()) {
            return $redirect;
        }
        $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'make' => ['required', 'string'],
            'model' => ['required', 'string'],
            'year' => ['required', 'integer', 'min:1900', 'max:'.(date('Y') + 1)],
            'color' => ['required', 'string'],
            'plate_number' => ['nullable', 'string', 'unique:vehicles,plate_number'],
            'engine_number' => ['nullable', 'string'],
            'vin_number' => ['nullable', 'string'],
            'vehicle_type' => ['required', 'string'],
            'state' => ['required', 'string'],
        ]);

        $asset = Asset::create([
            'user_id' => auth()->id(),
            'asset_number' => Asset::generateAssetNumber('vehicle'),
            'asset_type' => 'vehicle',
            'title' => $request->title ?: "{$request->year} {$request->make} {$request->model}",
            'description' => $request->description,
            'state' => $request->state,
            'status' => 'draft',
        ]);

        Vehicle::create([
            'asset_id' => $asset->id,
            'make' => $request->make,
            'model' => $request->model,
            'year' => $request->year,
            'color' => $request->color,
            'plate_number' => $request->plate_number,
            'engine_number' => $request->engine_number,
            'vin_number' => $request->vin_number,
            'vehicle_type' => $request->vehicle_type,
            'fuel_type' => $request->fuel_type,
        ]);

        $this->recordInitialOwnership($asset);
        AuditLog::record('asset_created', "Vehicle registered: {$asset->asset_number}", $asset);
        app(FraudDetectionService::class)->analyzeAsset($asset);

        return redirect()->route('assets.show', $asset)->with('success', 'Vehicle registered successfully.');
    }

    public function storeElectronics(Request $request): RedirectResponse
    {
        if ($redirect = $this->requireKyc()) {
            return $redirect;
        }
        $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'device_type' => ['required', 'string'],
            'brand' => ['required', 'string'],
            'model' => ['required', 'string'],
            'serial_number' => ['nullable', 'string'],
            'imei' => ['nullable', 'string'],
            'color' => ['nullable', 'string', 'max:50'],
            'storage_capacity' => ['nullable', 'string', 'max:50'],
            'purchase_date' => ['nullable', 'date'],
            'warranty_expiry' => ['nullable', 'date'],
            'purchase_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
        ]);

        $asset = Asset::create([
            'user_id' => auth()->id(),
            'asset_number' => Asset::generateAssetNumber('electronics'),
            'asset_type' => 'electronics',
            'title' => $request->title ?: "{$request->brand} {$request->model}",
            'description' => $request->description,
            'status' => 'draft',
        ]);

        Electronics::create([
            'asset_id' => $asset->id,
            'device_type' => $request->device_type,
            'brand' => $request->brand,
            'model' => $request->model,
            'serial_number' => $request->serial_number,
            'imei' => $request->imei,
            'color' => $request->color,
            'storage_capacity' => $request->storage_capacity,
            'purchase_date' => $request->purchase_date,
            'warranty_expiry' => $request->warranty_expiry,
            'purchase_price' => $request->purchase_price,
        ]);

        $this->recordInitialOwnership($asset);
        AuditLog::record('asset_created', "Electronics registered: {$asset->asset_number}", $asset);
        app(FraudDetectionService::class)->analyzeAsset($asset);

        return redirect()->route('assets.show', $asset)->with('success', 'Electronics registered successfully.');
    }

    public function show(Asset $asset): View
    {
        abort_unless($asset->user_id === auth()->id() || auth()->user()->isAdmin(), 403);

        if (auth()->user()->isAdmin() && $asset->user_id !== auth()->id()) {
            AuditLog::record('admin_asset_view', "Admin viewed asset: {$asset->asset_number}", $asset);
        }

        $asset->load([
            'vehicle', 'electronics', 'landProperty', 'building',
            'documents', 'certificates',
            'verificationRequests' => fn ($q) => $q->latest(),
            'transferRequests' => fn ($q) => $q->latest(),
            'ownershipHistory.fromUser', 'ownershipHistory.toUser',
            'stolenReports' => fn ($q) => $q->latest(),
        ]);

        return view('assets.show', compact('asset'));
    }

    public function submitForVerification(Asset $asset): RedirectResponse
    {
        abort_unless($asset->user_id === auth()->id(), 403);

        if ($asset->status !== 'draft') {
            return back()->with('error', 'This asset cannot be submitted for verification.');
        }

        // Guard against double-submit (race condition safe)
        $alreadyPending = VerificationRequest::where('asset_id', $asset->id)
            ->whereNotIn('status', ['approved', 'rejected'])
            ->exists();

        if ($alreadyPending) {
            return back()->with('error', 'A verification request already exists for this asset.');
        }

        $asset->update(['status' => 'pending']);

        VerificationRequest::create([
            'asset_id' => $asset->id,
            'requested_by' => auth()->id(),
            'reference' => 'VER-'.strtoupper(Str::random(8)),
            'status' => 'pending',
            'current_stage' => 'document_submission',
            'stage_order' => 1,
            'submitted_at' => now(),
        ]);

        AuditLog::record('verification_requested', "Verification submitted for asset: {$asset->asset_number}", $asset);

        return redirect()->route('assets.show', $asset)->with('success', 'Asset submitted for verification.');
    }

    /** Record the initial ownership when an asset is first created */
    private function recordInitialOwnership(Asset $asset): void
    {
        OwnershipHistory::create([
            'asset_id' => $asset->id,
            'from_user_id' => null,
            'to_user_id' => $asset->user_id,
            'transfer_type' => 'initial',
            'transfer_date' => now()->toDateString(),
        ]);
    }
}
