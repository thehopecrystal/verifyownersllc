<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\Certificate;
use App\Models\Electronics;
use App\Models\LandProperty;
use App\Models\OwnershipHistory;
use App\Models\StolenReport;
use App\Models\Vehicle;
use App\Models\VerificationRequest;
use App\Services\FraudDetectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AssetController extends Controller
{
    /**
     * Return a paginated list of the authenticated user's assets.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Asset::where('user_id', $user->id)
            ->with(['vehicle', 'electronics', 'landProperty', 'building', 'certificate']);

        // Optional filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('type')) {
            $query->where('asset_type', $request->type);
        }

        $assets = $query->latest()->paginate(15);

        return response()->json([
            'data' => $assets->map(fn ($asset) => $this->formatAsset($asset)),
            'pagination' => [
                'current_page' => $assets->currentPage(),
                'last_page' => $assets->lastPage(),
                'per_page' => $assets->perPage(),
                'total' => $assets->total(),
            ],
        ]);
    }

    /**
     * Return a single asset belonging to the authenticated user.
     */
    public function show(Request $request, Asset $asset): JsonResponse
    {
        if ($asset->user_id !== $request->user()->id) {
            abort(403, 'You do not have access to this asset.');
        }

        $asset->load(['vehicle', 'electronics', 'landProperty', 'building', 'certificate', 'owner']);

        return response()->json($this->formatAsset($asset, detailed: true));
    }

    /**
     * Public endpoint: verify an asset by its asset_number and return certificate info.
     * No authentication required.
     */
    public function verify(string $number): JsonResponse
    {
        $asset = Asset::where('asset_number', $number)
            ->where('status', 'approved')
            ->with(['owner', 'certificate', 'vehicle', 'electronics', 'landProperty', 'building'])
            ->first();

        if (! $asset) {
            return response()->json([
                'valid' => false,
                'message' => 'No approved asset found with this number.',
            ], 404);
        }

        $certificate = $asset->certificate;

        return response()->json([
            'valid' => true,
            'asset_number' => $asset->asset_number,
            'title' => $asset->title,
            'type' => $asset->asset_type_label,
            'status' => $asset->status,
            'owner_name' => $asset->owner->name,
            'certificate' => $certificate ? [
                'certificate_number' => $certificate->certificate_number,
                'issued_at' => $certificate->issued_at?->toISOString(),
                'expires_at' => $certificate->expires_at?->toISOString(),
                'is_valid' => $certificate->isValid(),
                'is_revoked' => $certificate->is_revoked,
            ] : null,
        ]);
    }

    /**
     * Format an asset for JSON output.
     */
    private function formatAsset(Asset $asset, bool $detailed = false): array
    {
        $data = [
            'id' => $asset->id,
            'asset_number' => $asset->asset_number,
            'asset_type' => $asset->asset_type,
            'type_label' => $asset->asset_type_label,
            'title' => $asset->title,
            'status' => $asset->status,
            'status_color' => $asset->status_color,
            'created_at' => $asset->created_at->toISOString(),
            'approved_at' => $asset->approved_at?->toISOString(),
        ];

        if ($detailed) {
            $data['description'] = $asset->description;
            $data['estimated_value'] = $asset->estimated_value;
            $data['currency'] = $asset->currency;
            $data['location_address'] = $asset->location_address;
            $data['state'] = $asset->state;
            $data['country'] = $asset->country;
            $data['tags'] = $asset->tags;

            // Type-specific details
            if ($asset->vehicle) {
                $data['vehicle'] = [
                    'make' => $asset->vehicle->make,
                    'model' => $asset->vehicle->model,
                    'year' => $asset->vehicle->year,
                    'color' => $asset->vehicle->color,
                    'plate_number' => $asset->vehicle->plate_number,
                    'vin_number' => $asset->vehicle->vin_number,
                ];
            }

            if ($asset->electronics) {
                $data['electronics'] = [
                    'brand' => $asset->electronics->brand,
                    'model' => $asset->electronics->model,
                    'imei' => $asset->electronics->imei,
                    'serial' => $asset->electronics->serial_number,
                ];
            }

            if ($asset->landProperty) {
                $data['land'] = [
                    'plot_number' => $asset->landProperty->plot_number,
                    'area' => $asset->landProperty->area,
                    'lga' => $asset->landProperty->lga,
                ];
            }

            if ($asset->certificate) {
                $data['certificate'] = [
                    'certificate_number' => $asset->certificate->certificate_number,
                    'issued_at' => $asset->certificate->issued_at?->toISOString(),
                    'expires_at' => $asset->certificate->expires_at?->toISOString(),
                    'is_valid' => $asset->certificate->isValid(),
                ];
            }
        }

        return $data;
    }

    /**
     * KYC gate for asset registration (mirrors the web controller).
     */
    private function requireKyc(Request $request): ?JsonResponse
    {
        if (!$request->user()->isKycVerified()) {
            return response()->json([
                'message' => 'KYC verification required. Please upload and get your identity documents approved before registering assets.',
                'code'    => 'kyc_required',
            ], 403);
        }

        return null;
    }

    /**
     * Register a land property.
     */
    public function storeLand(Request $request): JsonResponse
    {
        if ($error = $this->requireKyc($request)) {
            return $error;
        }

        $validated = $request->validate([
            'title'              => ['required', 'string', 'max:255'],
            'description'        => ['nullable', 'string'],
            'state'              => ['required', 'string'],
            'lga'                => ['nullable', 'string'],
            'location_address'   => ['required', 'string'],
            'estimated_value'    => ['nullable', 'numeric', 'min:0'],
            'plot_number'        => ['nullable', 'string'],
            'survey_plan_number' => ['nullable', 'string'],
            'size_sqm'           => ['nullable', 'numeric', 'min:0'],
            'land_use_type'      => ['required', 'in:residential,commercial,agricultural,industrial,mixed,other'],
            'title_type'         => ['nullable', 'in:c_of_o,deed_of_assignment,gazette,governors_consent,customary,leasehold,other'],
            'title_reference'    => ['nullable', 'string', 'max:100'],
        ]);

        $asset = Asset::create([
            'user_id'          => $request->user()->id,
            'asset_number'     => Asset::generateAssetNumber('land'),
            'asset_type'       => 'land',
            'title'            => $validated['title'],
            'description'      => $validated['description'] ?? null,
            'state'            => $validated['state'],
            'lga'              => $validated['lga'] ?? null,
            'location_address' => $validated['location_address'],
            'estimated_value'  => $validated['estimated_value'] ?? null,
            'status'           => 'draft',
        ]);

        LandProperty::create([
            'asset_id'           => $asset->id,
            'plot_number'        => $validated['plot_number'] ?? null,
            'survey_plan_number' => $validated['survey_plan_number'] ?? null,
            'size_sqm'           => $validated['size_sqm'] ?? null,
            'land_use_type'      => $validated['land_use_type'],
            'title_type'         => $validated['title_type'] ?? null,
            'title_reference'    => $validated['title_reference'] ?? null,
        ]);

        $this->recordInitialOwnership($asset);
        AuditLog::record('asset_created_api', "Land asset registered via API: {$asset->asset_number}", $asset);
        app(FraudDetectionService::class)->analyzeAsset($asset);

        return response()->json([
            'message' => 'Land property registered successfully.',
            'data'    => $this->formatAsset($asset->fresh(['landProperty']), detailed: true),
        ], 201);
    }

    /**
     * Register a vehicle.
     */
    public function storeVehicle(Request $request): JsonResponse
    {
        if ($error = $this->requireKyc($request)) {
            return $error;
        }

        $validated = $request->validate([
            'title'         => ['required', 'string', 'max:255'],
            'make'          => ['required', 'string'],
            'model'         => ['required', 'string'],
            'year'          => ['required', 'integer', 'min:1900', 'max:' . (date('Y') + 1)],
            'color'         => ['required', 'string'],
            'plate_number'  => ['nullable', 'string', 'unique:vehicles,plate_number'],
            'engine_number' => ['nullable', 'string'],
            'vin_number'    => ['nullable', 'string'],
            'vehicle_type'  => ['required', 'string'],
            'fuel_type'     => ['nullable', 'string'],
            'state'         => ['required', 'string'],
            'description'   => ['nullable', 'string'],
        ]);

        $asset = Asset::create([
            'user_id'      => $request->user()->id,
            'asset_number' => Asset::generateAssetNumber('vehicle'),
            'asset_type'   => 'vehicle',
            'title'        => $validated['title'] ?: "{$validated['year']} {$validated['make']} {$validated['model']}",
            'description'  => $validated['description'] ?? null,
            'state'        => $validated['state'],
            'status'       => 'draft',
        ]);

        Vehicle::create([
            'asset_id'      => $asset->id,
            'make'          => $validated['make'],
            'model'         => $validated['model'],
            'year'          => $validated['year'],
            'color'         => $validated['color'],
            'plate_number'  => $validated['plate_number'] ?? null,
            'engine_number' => $validated['engine_number'] ?? null,
            'vin_number'    => $validated['vin_number'] ?? null,
            'vehicle_type'  => $validated['vehicle_type'],
            'fuel_type'     => $validated['fuel_type'] ?? null,
        ]);

        $this->recordInitialOwnership($asset);
        AuditLog::record('asset_created_api', "Vehicle registered via API: {$asset->asset_number}", $asset);
        app(FraudDetectionService::class)->analyzeAsset($asset);

        return response()->json([
            'message' => 'Vehicle registered successfully.',
            'data'    => $this->formatAsset($asset->fresh(['vehicle']), detailed: true),
        ], 201);
    }

    /**
     * Register an electronic device.
     */
    public function storeElectronics(Request $request): JsonResponse
    {
        if ($error = $this->requireKyc($request)) {
            return $error;
        }

        $validated = $request->validate([
            'title'            => ['required', 'string', 'max:255'],
            'device_type'      => ['required', 'string'],
            'brand'            => ['required', 'string'],
            'model'            => ['required', 'string'],
            'serial_number'    => ['nullable', 'string'],
            'imei'             => ['nullable', 'string'],
            'color'            => ['nullable', 'string', 'max:50'],
            'storage_capacity' => ['nullable', 'string', 'max:50'],
            'purchase_date'    => ['nullable', 'date'],
            'warranty_expiry'  => ['nullable', 'date'],
            'purchase_price'   => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'description'      => ['nullable', 'string'],
        ]);

        $asset = Asset::create([
            'user_id'      => $request->user()->id,
            'asset_number' => Asset::generateAssetNumber('electronics'),
            'asset_type'   => 'electronics',
            'title'        => $validated['title'] ?: "{$validated['brand']} {$validated['model']}",
            'description'  => $validated['description'] ?? null,
            'status'       => 'draft',
        ]);

        Electronics::create([
            'asset_id'         => $asset->id,
            'device_type'      => $validated['device_type'],
            'brand'            => $validated['brand'],
            'model'            => $validated['model'],
            'serial_number'    => $validated['serial_number'] ?? null,
            'imei'             => $validated['imei'] ?? null,
            'color'            => $validated['color'] ?? null,
            'storage_capacity' => $validated['storage_capacity'] ?? null,
            'purchase_date'    => $validated['purchase_date'] ?? null,
            'warranty_expiry'  => $validated['warranty_expiry'] ?? null,
            'purchase_price'   => $validated['purchase_price'] ?? null,
        ]);

        $this->recordInitialOwnership($asset);
        AuditLog::record('asset_created_api', "Electronics registered via API: {$asset->asset_number}", $asset);
        app(FraudDetectionService::class)->analyzeAsset($asset);

        return response()->json([
            'message' => 'Electronics registered successfully.',
            'data'    => $this->formatAsset($asset->fresh(['electronics']), detailed: true),
        ], 201);
    }

    /**
     * Submit a draft asset for verification.
     */
    public function submitForVerification(Request $request, Asset $asset): JsonResponse
    {
        abort_unless($asset->user_id === $request->user()->id, 403, 'You do not own this asset.');

        if ($asset->status !== 'draft') {
            return response()->json(['message' => 'This asset cannot be submitted for verification.'], 422);
        }

        $alreadyPending = VerificationRequest::where('asset_id', $asset->id)
            ->whereNotIn('status', ['approved', 'rejected'])
            ->exists();

        if ($alreadyPending) {
            return response()->json(['message' => 'A verification request already exists for this asset.'], 409);
        }

        $asset->update(['status' => 'pending']);

        $verification = VerificationRequest::create([
            'asset_id'      => $asset->id,
            'requested_by'  => $request->user()->id,
            'reference'     => 'VER-' . strtoupper(Str::random(8)),
            'status'        => 'pending',
            'current_stage' => 'document_submission',
            'stage_order'   => 1,
            'submitted_at'  => now(),
        ]);

        AuditLog::record('verification_requested_api', "Verification submitted via API for asset: {$asset->asset_number}", $asset);

        return response()->json([
            'message' => 'Asset submitted for verification.',
            'verification' => [
                'reference' => $verification->reference,
                'status'    => $verification->status,
            ],
        ]);
    }

    /**
     * Report an asset as stolen.
     */
    public function reportStolen(Request $request, Asset $asset): JsonResponse
    {
        abort_unless($asset->user_id === $request->user()->id, 403, 'You do not own this asset.');

        if ($asset->stolenReports()->where('status', 'active')->exists()) {
            return response()->json(['message' => 'This asset is already reported as stolen.'], 409);
        }

        $validated = $request->validate([
            'description'          => ['required', 'string', 'min:20', 'max:1000'],
            'date_stolen'          => ['required', 'date', 'before_or_equal:today'],
            'last_seen_location'   => ['nullable', 'string', 'max:255'],
            'police_report_number' => ['nullable', 'string', 'max:100'],
        ]);

        StolenReport::create([
            'asset_id'             => $asset->id,
            'reported_by'          => $request->user()->id,
            'description'          => $validated['description'],
            'date_stolen'          => $validated['date_stolen'],
            'last_seen_location'   => $validated['last_seen_location'] ?? null,
            'police_report_number' => $validated['police_report_number'] ?? null,
            'status'               => 'active',
        ]);

        if ($asset->vehicle) {
            $asset->vehicle->update(['is_stolen' => true, 'stolen_reported_at' => now()]);
        }
        if ($asset->electronics) {
            $asset->electronics->update(['is_stolen' => true, 'stolen_reported_at' => now()]);
        }

        AuditLog::record('stolen_reported_api', "Asset {$asset->asset_number} reported stolen via API", $asset);

        return response()->json(['message' => 'Asset reported as stolen. Authorities have been notified on the platform.'], 201);
    }

    /**
     * Mark a stolen asset as found/recovered.
     */
    public function markFound(Request $request, Asset $asset): JsonResponse
    {
        abort_unless(
            $asset->user_id === $request->user()->id || $request->user()->isAdmin(),
            403
        );

        $report = $asset->stolenReports()->where('status', 'active')->first();

        if (!$report) {
            return response()->json(['message' => 'No active stolen report found for this asset.'], 404);
        }

        $report->update(['status' => 'recovered', 'recovered_at' => now()]);

        if ($asset->vehicle) {
            $asset->vehicle->update(['is_stolen' => false]);
        }
        if ($asset->electronics) {
            $asset->electronics->update(['is_stolen' => false]);
        }

        AuditLog::record('asset_recovered_api', "Asset {$asset->asset_number} marked as found via API", $asset);

        return response()->json(['message' => 'Asset marked as found/recovered.']);
    }

    /**
     * Record the initial ownership when an asset is first created.
     */
    private function recordInitialOwnership(Asset $asset): void
    {
        OwnershipHistory::create([
            'asset_id'      => $asset->id,
            'from_user_id'  => null,
            'to_user_id'    => $asset->user_id,
            'transfer_type' => 'initial',
            'transfer_date' => now()->toDateString(),
        ]);
    }
}
