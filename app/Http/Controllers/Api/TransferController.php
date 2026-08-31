<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\OwnershipTransferRequest;
use App\Models\User;
use App\Notifications\TransferConfirmationLink;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class TransferController extends Controller
{
    /**
     * List transfers initiated by the authenticated user.
     */
    public function index(Request $request): JsonResponse
    {
        $transfers = OwnershipTransferRequest::where('current_owner_id', $request->user()->id)
            ->with('asset')
            ->latest()
            ->paginate(min((int) $request->input('per_page', 15), 100));

        return response()->json([
            'data' => collect($transfers->items())->map(fn ($t) => $this->format($t)),
            'pagination' => [
                'current_page' => $transfers->currentPage(),
                'last_page'    => $transfers->lastPage(),
                'per_page'     => $transfers->perPage(),
                'total'        => $transfers->total(),
            ],
        ]);
    }

    /**
     * Initiate an ownership transfer for an approved asset.
     */
    public function store(Request $request, Asset $asset): JsonResponse
    {
        $user = $request->user();

        abort_unless($asset->user_id === $user->id, 403, 'You do not own this asset.');

        if ($asset->status !== 'approved') {
            return response()->json(['message' => 'Only approved assets can be transferred.'], 422);
        }

        $validated = $request->validate([
            'new_owner_name'      => ['required', 'string', 'max:255'],
            'new_owner_email'     => ['required', 'email', 'max:255'],
            'new_owner_phone'     => ['required', 'string', 'max:20'],
            'new_owner_address'   => ['nullable', 'string', 'max:500'],
            'new_owner_id_type'   => ['nullable', 'string'],
            'new_owner_id_number' => ['nullable', 'string', 'max:100'],
            'transfer_type'       => ['required', 'in:sale,gift,inheritance,court_order,divorce_settlement,other'],
            'transfer_amount'     => ['nullable', 'numeric', 'min:0'],
            'transfer_currency'   => ['nullable', 'in:NGN,GHS,ZAR,USD'],
            'transfer_date'       => ['nullable', 'date'],
            'transfer_reason'     => ['nullable', 'string', 'max:1000'],
            'notes'               => ['nullable', 'string', 'max:2000'],
        ]);

        if (strtolower($validated['new_owner_email']) === strtolower($user->email)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'new_owner_email' => ['You cannot transfer an asset to yourself.'],
            ]);
        }

        // Race-condition-safe duplicate check
        $exists = DB::transaction(function () use ($asset) {
            return OwnershipTransferRequest::where('asset_id', $asset->id)
                ->whereNotIn('status', ['completed', 'rejected', 'cancelled'])
                ->lockForUpdate()
                ->exists();
        });

        if ($exists) {
            return response()->json(['message' => 'This asset already has an active transfer request.'], 409);
        }

        $newOwner = User::where('email', $validated['new_owner_email'])->first();

        $transfer = OwnershipTransferRequest::create([
            'asset_id'            => $asset->id,
            'current_owner_id'    => $user->id,
            'reference'           => 'TR-' . strtoupper(Str::random(8)),
            'new_owner_id'        => $newOwner?->id,
            'new_owner_name'      => $validated['new_owner_name'],
            'new_owner_email'     => $validated['new_owner_email'],
            'new_owner_phone'     => $validated['new_owner_phone'],
            'new_owner_address'   => $validated['new_owner_address'] ?? null,
            'new_owner_id_type'   => $validated['new_owner_id_type'] ?? null,
            'new_owner_id_number' => $validated['new_owner_id_number'] ?? null,
            'transfer_type'       => $validated['transfer_type'],
            'transfer_amount'     => $validated['transfer_amount'] ?? null,
            'transfer_currency'   => $validated['transfer_currency'] ?? 'NGN',
            'transfer_date'       => $validated['transfer_date'] ?? null,
            'transfer_reason'     => $validated['transfer_reason'] ?? null,
            'notes'               => $validated['notes'] ?? null,
            'status'              => 'pending_confirmation',
            'confirmation_token'  => hash_hmac('sha256', Str::random(40), config('app.key')),
        ]);

        AuditLog::record('transfer_initiated_api', "Ownership transfer initiated via API for: {$asset->asset_number}", $transfer);

        // Confirmation link goes to the new owner even if they have no account
        try {
            Notification::route('mail', $transfer->new_owner_email)
                ->notify(new TransferConfirmationLink($transfer));
        } catch (\Throwable) {
            // Never fail the transfer because of a notification issue
        }

        return response()->json([
            'message' => 'Transfer request submitted. A confirmation email has been sent to the new owner.',
            'data'    => $this->format($transfer->fresh()),
        ], 201);
    }

    /**
     * Show a single transfer request.
     */
    public function show(Request $request, OwnershipTransferRequest $transfer): JsonResponse
    {
        abort_unless(
            $transfer->current_owner_id === $request->user()->id ||
            $transfer->new_owner_id === $request->user()->id ||
            $request->user()->isAdmin(),
            403
        );

        $transfer->load(['asset', 'currentOwner', 'newOwner', 'reviewer']);

        return response()->json(['data' => $this->format($transfer, detailed: true)]);
    }

    /**
     * Cancel a pending transfer.
     */
    public function cancel(Request $request, OwnershipTransferRequest $transfer): JsonResponse
    {
        abort_unless($transfer->current_owner_id === $request->user()->id, 403);
        abort_unless(
            in_array($transfer->status, ['draft', 'pending_confirmation', 'new_owner_confirmed']),
            403,
            'This transfer can no longer be cancelled.'
        );

        $transfer->update(['status' => 'cancelled']);

        AuditLog::record('transfer_cancelled_api', "Transfer cancelled via API: {$transfer->reference}", $transfer);

        return response()->json(['message' => 'Transfer request cancelled.']);
    }

    /**
     * Confirm a transfer with the token from the confirmation email.
     * Only the intended new owner (matched by email) may confirm.
     */
    public function confirm(Request $request, string $token): JsonResponse
    {
        $transfer = OwnershipTransferRequest::where('confirmation_token', $token)
            ->where('status', 'pending_confirmation')
            ->where('created_at', '>=', now()->subHours(72)) // tokens expire after 72 hours
            ->first();

        if (!$transfer) {
            return response()->json(['message' => 'Invalid, expired or already-used confirmation link.'], 404);
        }

        abort_unless(
            strtolower($request->user()->email) === strtolower($transfer->new_owner_email),
            403,
            'You are not authorised to confirm this transfer.'
        );

        $transfer->update([
            'status'                 => 'new_owner_confirmed',
            'new_owner_id'           => $request->user()->id,
            'new_owner_confirmed_at' => now(),
            'confirmation_token'     => null,
        ]);

        AuditLog::record('transfer_confirmed_api', "New owner confirmed transfer via API: {$transfer->reference}", $transfer);

        return response()->json([
            'message' => 'Transfer confirmed. The request is now under admin review.',
            'data'    => $this->format($transfer->fresh()),
        ]);
    }

    private function format(OwnershipTransferRequest $t, bool $detailed = false): array
    {
        $data = [
            'id'              => $t->id,
            'reference'       => $t->reference,
            'status'          => $t->status,
            'status_label'    => $t->status_label,
            'transfer_type'   => $t->transfer_type,
            'transfer_amount' => $t->transfer_amount !== null ? (float) $t->transfer_amount : null,
            'asset'           => $t->asset ? [
                'asset_number' => $t->asset->asset_number,
                'title'        => $t->asset->title,
            ] : null,
            'created_at'      => $t->created_at->toISOString(),
        ];

        if ($detailed) {
            $data['new_owner_name']         = $t->new_owner_name;
            $data['new_owner_email']        = $t->new_owner_email;
            $data['current_owner']          = $t->currentOwner?->name;
            $data['new_owner']              = $t->newOwner?->name;
            $data['reviewer']               = $t->reviewer?->name;
            $data['new_owner_confirmed_at'] = $t->new_owner_confirmed_at?->toISOString();
            $data['reviewed_at']            = $t->reviewed_at?->toISOString();
            $data['completed_at']           = $t->completed_at?->toISOString();
            $data['notes']                  = $t->notes;
            $data['rejection_reason']       = $t->rejection_reason;
        }

        return $data;
    }
}
