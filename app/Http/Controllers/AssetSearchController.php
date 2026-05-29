<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Electronics;
use App\Models\LandProperty;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class AssetSearchController extends Controller
{
    /**
     * Show the public asset search page.
     */
    public function index(): View
    {
        return view('pages.search');
    }

    /**
     * Search approved assets by various identifiers.
     */
    public function search(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        $term = trim($validated['q']);

        // Collect candidate asset IDs from type-specific tables
        $assetIds = collect();

        // Search vehicles by plate_number or VIN
        $vehicleIds = Vehicle::where('plate_number', 'like', "%{$term}%")
            ->orWhere('vin', 'like', "%{$term}%")
            ->pluck('asset_id');
        $assetIds = $assetIds->merge($vehicleIds);

        // Search electronics by IMEI
        $electronicsIds = Electronics::where('imei', 'like', "%{$term}%")
            ->pluck('asset_id');
        $assetIds = $assetIds->merge($electronicsIds);

        // Search land by plot_number
        $landIds = LandProperty::where('plot_number', 'like', "%{$term}%")
            ->pluck('asset_id');
        $assetIds = $assetIds->merge($landIds);

        // Search assets table by asset_number or title
        $directIds = Asset::where('status', 'approved')
            ->where(function ($q) use ($term) {
                $q->where('asset_number', 'like', "%{$term}%")
                  ->orWhere('title', 'like', "%{$term}%");
            })
            ->pluck('id');
        $assetIds = $assetIds->merge($directIds)->unique();

        // Fetch only APPROVED assets from the collected IDs
        $results = Asset::whereIn('id', $assetIds->toArray())
            ->where('status', 'approved')
            ->with(['owner', 'vehicle', 'electronics', 'landProperty', 'building', 'certificate', 'stolenReports'])
            ->latest('approved_at')
            ->paginate(12)
            ->withQueryString();

        return view('pages.search', compact('results', 'term'));
    }
}
