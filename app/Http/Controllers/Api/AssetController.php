<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\Certificate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AssetController extends Controller
{
    /**
     * Return a paginated list of the authenticated user's assets.
     */
    public function index(Request $request): JsonResponse
    {
        $user   = $request->user();
        $query  = Asset::where('user_id', $user->id)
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
            'data'       => $assets->map(fn ($asset) => $this->formatAsset($asset)),
            'pagination' => [
                'current_page' => $assets->currentPage(),
                'last_page'    => $assets->lastPage(),
                'per_page'     => $assets->perPage(),
                'total'        => $assets->total(),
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

        if (!$asset) {
            return response()->json([
                'valid'    => false,
                'message'  => 'No approved asset found with this number.',
            ], 404);
        }

        $certificate = $asset->certificate;

        return response()->json([
            'valid'        => true,
            'asset_number' => $asset->asset_number,
            'title'        => $asset->title,
            'type'         => $asset->asset_type_label,
            'status'       => $asset->status,
            'owner_name'   => $asset->owner->name,
            'certificate'  => $certificate ? [
                'certificate_number' => $certificate->certificate_number,
                'issued_at'          => $certificate->issued_at?->toISOString(),
                'expires_at'         => $certificate->expires_at?->toISOString(),
                'is_valid'           => $certificate->isValid(),
                'is_revoked'         => $certificate->is_revoked,
            ] : null,
        ]);
    }

    /**
     * Format an asset for JSON output.
     */
    private function formatAsset(Asset $asset, bool $detailed = false): array
    {
        $data = [
            'id'           => $asset->id,
            'asset_number' => $asset->asset_number,
            'asset_type'   => $asset->asset_type,
            'type_label'   => $asset->asset_type_label,
            'title'        => $asset->title,
            'status'       => $asset->status,
            'status_color' => $asset->status_color,
            'created_at'   => $asset->created_at->toISOString(),
            'approved_at'  => $asset->approved_at?->toISOString(),
        ];

        if ($detailed) {
            $data['description']      = $asset->description;
            $data['estimated_value']  = $asset->estimated_value;
            $data['currency']         = $asset->currency;
            $data['location_address'] = $asset->location_address;
            $data['state']            = $asset->state;
            $data['country']          = $asset->country;
            $data['tags']             = $asset->tags;

            // Type-specific details
            if ($asset->vehicle) {
                $data['vehicle'] = [
                    'make'         => $asset->vehicle->make,
                    'model'        => $asset->vehicle->model,
                    'year'         => $asset->vehicle->year,
                    'color'        => $asset->vehicle->color,
                    'plate_number' => $asset->vehicle->plate_number,
                    'vin'          => $asset->vehicle->vin,
                ];
            }

            if ($asset->electronics) {
                $data['electronics'] = [
                    'brand'  => $asset->electronics->brand,
                    'model'  => $asset->electronics->model,
                    'imei'   => $asset->electronics->imei,
                    'serial' => $asset->electronics->serial_number,
                ];
            }

            if ($asset->landProperty) {
                $data['land'] = [
                    'plot_number' => $asset->landProperty->plot_number,
                    'area'        => $asset->landProperty->area,
                    'lga'         => $asset->landProperty->lga,
                ];
            }

            if ($asset->certificate) {
                $data['certificate'] = [
                    'certificate_number' => $asset->certificate->certificate_number,
                    'issued_at'          => $asset->certificate->issued_at?->toISOString(),
                    'expires_at'         => $asset->certificate->expires_at?->toISOString(),
                    'is_valid'           => $asset->certificate->isValid(),
                ];
            }
        }

        return $data;
    }
}
