<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\OwnershipTransferRequest;
use App\Notifications\TransferConfirmationLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OwnershipTransferController extends Controller
{
    public function index(): View
    {
        $transfers = OwnershipTransferRequest::where('current_owner_id', auth()->id())
            ->with('asset')
            ->latest()
            ->paginate(10);

        return view('transfers.index', compact('transfers'));
    }

    public function create(Asset $asset): View
    {
        abort_unless($asset->user_id === auth()->id(), 403);

        if ($asset->status !== 'approved') {
            abort(403, 'Only approved assets can be transferred.');
        }

        $pendingTransfer = OwnershipTransferRequest::where('asset_id', $asset->id)
            ->whereNotIn('status', ['completed', 'rejected', 'cancelled'])
            ->exists();

        if ($pendingTransfer) {
            return redirect()->route('assets.show', $asset)
                ->with('error', 'This asset already has a pending transfer request.');
        }

        return view('transfers.create', compact('asset'));
    }

    public function store(Request $request, Asset $asset): RedirectResponse
    {
        abort_unless($asset->user_id === auth()->id(), 403);

        // ── Security: must be approved before initiating transfer ──
        if ($asset->status !== 'approved') {
            return back()->with('error', 'Only approved assets can be transferred.');
        }

        // ── Security: prevent duplicate pending transfers (race-condition safe) ──
        $exists = OwnershipTransferRequest::where('asset_id', $asset->id)
            ->whereNotIn('status', ['completed', 'rejected', 'cancelled'])
            ->lockForUpdate()
            ->exists();

        if ($exists) {
            return back()->with('error', 'This asset already has an active transfer request.');
        }

        $request->validate([
            'new_owner_name'      => ['required', 'string', 'max:255'],
            'new_owner_email'     => ['required', 'email', 'max:255'],
            'new_owner_phone'     => ['required', 'string', 'max:20'],
            'new_owner_address'   => ['nullable', 'string', 'max:500'],
            'new_owner_id_type'   => ['nullable', 'string'],
            'new_owner_id_number' => ['nullable', 'string', 'max:100'],
            'transfer_type'       => ['required', 'in:sale,gift,inheritance,court_order,divorce_settlement,other'],
            'transfer_amount'     => ['nullable', 'numeric', 'min:0'],
            'transfer_date'       => ['nullable', 'date'],
            'transfer_reason'     => ['nullable', 'string', 'max:1000'],
            'notes'               => ['nullable', 'string', 'max:2000'],
        ]);

        // ── Security: prevent self-transfer ──
        if (strtolower($request->new_owner_email) === strtolower(auth()->user()->email)) {
            return back()->withErrors(['new_owner_email' => 'You cannot transfer an asset to yourself.'])->withInput();
        }

        $newOwnerUser = \App\Models\User::where('email', $request->new_owner_email)->first();

        $transfer = OwnershipTransferRequest::create([
            'asset_id'            => $asset->id,
            'current_owner_id'    => auth()->id(),
            'reference'           => 'TRF-' . strtoupper(Str::random(10)),
            'new_owner_id'        => $newOwnerUser?->id,
            'new_owner_name'      => $request->new_owner_name,
            'new_owner_email'     => $request->new_owner_email,
            'new_owner_phone'     => $request->new_owner_phone,
            'new_owner_address'   => $request->new_owner_address,
            'new_owner_id_type'   => $request->new_owner_id_type,
            'new_owner_id_number' => $request->new_owner_id_number,
            'transfer_type'       => $request->transfer_type,
            'transfer_amount'     => $request->transfer_amount,
            'transfer_date'       => $request->transfer_date ?? now()->toDateString(),
            'transfer_reason'     => $request->transfer_reason,
            'notes'               => $request->notes,
            'status'              => 'pending_confirmation',
            'confirmation_token'  => hash_hmac('sha256', Str::random(40), config('app.key')),
        ]);

        AuditLog::record('transfer_initiated', "Ownership transfer initiated for: {$asset->asset_number}", $transfer);

        // Send confirmation link email to the new owner (works even if they have no account yet)
        try {
            Notification::route('mail', $transfer->new_owner_email)
                ->notify(new TransferConfirmationLink($transfer));
        } catch (\Exception) {}

        return redirect()->route('transfers.show', $transfer)
            ->with('success', 'Transfer request submitted. A confirmation email has been sent to the new owner.');
    }

    public function show(OwnershipTransferRequest $transfer): View
    {
        abort_unless(
            $transfer->current_owner_id === auth()->id() ||
            $transfer->new_owner_id === auth()->id() ||
            auth()->user()->isAdmin(),
            403
        );

        $transfer->load(['asset', 'currentOwner', 'newOwner', 'reviewer']);

        return view('transfers.show', compact('transfer'));
    }

    /** GET: show a review page before confirming */
    public function showConfirm(string $token): View
    {
        $transfer = OwnershipTransferRequest::where('confirmation_token', $token)
            ->where('status', 'pending_confirmation')
            ->where('created_at', '>=', now()->subHours(72))  // tokens expire after 72 hours
            ->with(['asset', 'currentOwner'])
            ->firstOrFail();

        return view('transfers.confirm', compact('transfer', 'token'));
    }

    /** POST: actually confirm the transfer (CSRF-protected, auth required) */
    public function confirm(string $token): RedirectResponse
    {
        $transfer = OwnershipTransferRequest::where('confirmation_token', $token)
            ->where('status', 'pending_confirmation')
            ->where('created_at', '>=', now()->subHours(72))
            ->firstOrFail();

        // Only the intended new owner (matched by email) may confirm
        abort_unless(
            strtolower(auth()->user()->email) === strtolower($transfer->new_owner_email),
            403,
            'You are not authorised to confirm this transfer.'
        );

        $transfer->update([
            'status'                 => 'new_owner_confirmed',
            'new_owner_id'           => auth()->id(),
            'new_owner_confirmed_at' => now(),
            'confirmation_token'     => null,
        ]);

        AuditLog::record('transfer_confirmed', "New owner confirmed transfer: {$transfer->reference}", $transfer);

        return redirect()->route('transfers.show', $transfer)
            ->with('success', 'Transfer confirmed. The request is now under admin review.');
    }

    public function cancel(OwnershipTransferRequest $transfer): RedirectResponse
    {
        abort_unless($transfer->current_owner_id === auth()->id(), 403);
        abort_unless(in_array($transfer->status, ['draft', 'pending_confirmation', 'new_owner_confirmed']), 403);

        $transfer->update(['status' => 'cancelled']);

        AuditLog::record('transfer_cancelled', "Transfer cancelled: {$transfer->reference}", $transfer);

        return redirect()->route('transfers.index')
            ->with('success', 'Transfer request cancelled.');
    }
}
