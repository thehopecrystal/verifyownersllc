<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\OwnershipHistory;
use App\Models\OwnershipTransferRequest;
use App\Models\User;
use App\Notifications\TransferCompleted;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TransferController extends Controller
{
    public function index(Request $request): View
    {
        $query = OwnershipTransferRequest::with(['asset', 'currentOwner', 'newOwner']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('reference', 'like', "%{$request->search}%")
                    ->orWhere('new_owner_email', 'like', "%{$request->search}%")
                    ->orWhere('new_owner_name', 'like', "%{$request->search}%");
            });
        }

        $transfers = $query->latest()->paginate(15)->withQueryString();

        return view('admin.transfers.index', compact('transfers'));
    }

    public function show(OwnershipTransferRequest $transfer): View
    {
        $transfer->load(['asset.owner', 'currentOwner', 'newOwner', 'reviewer']);

        return view('admin.transfers.show', compact('transfer'));
    }

    public function approve(OwnershipTransferRequest $transfer): RedirectResponse
    {
        abort_unless(in_array($transfer->status, ['new_owner_confirmed', 'in_review']), 422);

        DB::transaction(function () use ($transfer) {
            // Determine new owner: find or create user
            $newOwner = User::where('email', $transfer->new_owner_email)->first();

            if (! $newOwner) {
                $newOwner = User::create([
                    'name' => $transfer->new_owner_name,
                    'email' => $transfer->new_owner_email,
                    'phone' => $transfer->new_owner_phone,
                    'password' => Hash::make(Str::random(32)),
                ]);
                // Send password-setup email so new owner can access their account
                Password::sendResetLink(['email' => $newOwner->email]);
                AuditLog::record('user_created_on_transfer', "Account created for new owner {$newOwner->email} during transfer approval");
            }

            $asset = $transfer->asset;
            $oldOwnerId = $asset->user_id;

            // Prevent transferring to the current owner (data integrity guard)
            if ($newOwner->id === $oldOwnerId) {
                throw new \RuntimeException('Cannot transfer asset to the current owner.');
            }

            $asset->update(['user_id' => $newOwner->id]);

            $transfer->update([
                'status' => 'completed',
                'new_owner_id' => $newOwner->id,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'completed_at' => now(),
            ]);

            OwnershipHistory::create([
                'asset_id' => $asset->id,
                'from_user_id' => $oldOwnerId,
                'to_user_id' => $newOwner->id,
                'transfer_request_id' => $transfer->id,
                'transfer_type' => $transfer->transfer_type,
                'transfer_date' => $transfer->transfer_date ?? now()->toDateString(),
                'transfer_amount' => $transfer->transfer_amount,
            ]);

            AuditLog::record('transfer_approved', "Transfer {$transfer->reference} approved and completed", $transfer);

            // Notify both parties
            $fresh = $transfer->fresh();
            try {
                $newOwner->notify(new TransferCompleted($fresh));
            } catch (\Exception) {
            }
            try {
                User::find($oldOwnerId)?->notify(new TransferCompleted($fresh));
            } catch (\Exception) {
            }
        });

        return back()->with('success', 'Ownership transfer approved and completed.');
    }

    public function reject(Request $request, OwnershipTransferRequest $transfer): RedirectResponse
    {
        $request->validate(['rejection_reason' => ['required', 'string', 'min:10']]);

        $transfer->update([
            'status' => 'rejected',
            'rejection_reason' => $request->rejection_reason,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        AuditLog::record('transfer_rejected', "Transfer {$transfer->reference} rejected", $transfer);

        return back()->with('success', 'Transfer request rejected.');
    }
}
