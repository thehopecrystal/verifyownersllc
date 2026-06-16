<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\OwnershipHistory;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssetController extends Controller
{
    public function index(Request $request): View
    {
        $query = Asset::with('owner');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('asset_number', 'like', "%{$search}%")
                  ->orWhereHas('owner', function ($u) use ($search) {
                      $u->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('type')) {
            $query->where('asset_type', $request->type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $assets = $query->latest()->paginate(25)->withQueryString();

        return view('admin.assets.index', compact('assets'));
    }

    private function authorizeEdit(Asset $asset): void
    {
        if (
            $asset->owner &&
            $asset->owner->isSuperAdmin() &&
            !auth()->user()->isSuperAdmin()
        ) {
            abort(403, 'You do not have permission to modify assets owned by super admins.');
        }
    }

    public function show(Asset $asset): View
    {
        $asset->load([
            'owner', 'vehicle', 'landProperty', 'building', 'electronics',
            'ownershipHistory.fromUser', 'ownershipHistory.toUser',
            'verificationRequests', 'stolenReports',
        ]);

        return view('admin.assets.show', compact('asset'));
    }

    public function edit(Asset $asset): View
    {
        $asset->load('owner');
        $this->authorizeEdit($asset);
        return view('admin.assets.edit', compact('asset'));
    }

    public function update(Request $request, Asset $asset): RedirectResponse
    {
        $asset->load('owner');
        $this->authorizeEdit($asset);

        $validated = $request->validate([
            'title'              => ['required', 'string', 'max:255'],
            'description'        => ['nullable', 'string'],
            'status'             => ['required', 'in:draft,pending,in_review,approved,rejected'],
            'estimated_value'    => ['nullable', 'numeric', 'min:0'],
            'location_address'   => ['nullable', 'string', 'max:500'],
            'state'              => ['nullable', 'string', 'max:100'],
            'lga'                => ['nullable', 'string', 'max:100'],
            'rejection_reason'   => ['nullable', 'string'],
            'verification_score' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        if ($validated['status'] === 'approved' && !$asset->approved_at) {
            $validated['approved_at'] = now();
            $validated['approved_by'] = auth()->id();
        } elseif ($validated['status'] !== 'approved') {
            $validated['approved_at'] = null;
            $validated['approved_by'] = null;
        }

        $asset->update($validated);

        AuditLog::record('asset_updated', "Admin updated asset {$asset->asset_number}: {$asset->title}");

        return redirect()->route('admin.assets.show', $asset)
            ->with('success', 'Asset updated successfully.');
    }

    public function destroy(Asset $asset): RedirectResponse
    {
        $assetNumber = $asset->asset_number;
        $title       = $asset->title;

        $asset->delete();

        AuditLog::record('asset_deleted', "Admin deleted asset {$assetNumber}: {$title}");

        return redirect()->route('admin.assets.index')
            ->with('success', "Asset {$assetNumber} has been deleted.");
    }

    public function transferOwner(Request $request, Asset $asset): RedirectResponse
    {
        $request->validate([
            'new_owner_email' => ['required', 'email', 'exists:users,email'],
            'reason'          => ['required', 'string', 'max:500'],
        ]);

        $newOwner = User::where('email', $request->new_owner_email)->firstOrFail();

        if ($newOwner->id === $asset->user_id) {
            return back()->with('error', 'This user is already the owner of this asset.');
        }

        $previousOwnerId = $asset->user_id;

        OwnershipHistory::create([
            'asset_id'      => $asset->id,
            'from_user_id'  => $previousOwnerId,
            'to_user_id'    => $newOwner->id,
            'transfer_type' => 'admin',
            'transfer_date' => now(),
            'notes'         => "Admin transfer: {$request->reason}",
        ]);

        $asset->update(['user_id' => $newOwner->id]);

        AuditLog::record(
            'asset_ownership_transferred',
            "Admin transferred asset {$asset->asset_number} from user #{$previousOwnerId} to {$newOwner->email}. Reason: {$request->reason}"
        );

        return back()->with('success', "Asset ownership transferred to {$newOwner->name} ({$newOwner->email}).");
    }
}
