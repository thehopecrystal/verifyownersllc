<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CorporateAccount;
use App\Models\CorporateAccountMember;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CorporateController extends Controller
{
    /**
     * Create a new corporate account (the creator becomes its admin).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'rc_number'   => ['required', 'string', 'max:50', 'unique:corporate_accounts,rc_number'],
            'description' => ['nullable', 'string', 'max:1000'],
            'address'     => ['nullable', 'string', 'max:500'],
            'email'       => ['nullable', 'email', 'max:255'],
            'phone'       => ['nullable', 'string', 'max:20'],
        ]);

        $user    = $request->user();
        $account = CorporateAccount::create([
            'name'        => $validated['name'],
            'slug'        => Str::slug($validated['name']) . '-' . strtolower(Str::random(5)),
            'rc_number'   => $validated['rc_number'],
            'description' => $validated['description'] ?? null,
            'address'     => $validated['address'] ?? null,
            'email'       => $validated['email'] ?? null,
            'phone'       => $validated['phone'] ?? null,
            'owner_id'    => $user->id,
            'status'      => 'active',
        ]);

        CorporateAccountMember::create([
            'corporate_account_id'   => $account->id,
            'user_id'                => $user->id,
            'role'                   => 'admin',
            'can_register_assets'    => true,
            'can_initiate_transfers' => true,
            'joined_at'              => now(),
        ]);

        return response()->json([
            'message' => 'Corporate account created successfully.',
            'data'    => $this->formatAccount($account),
        ], 201);
    }

    /**
     * Show a corporate account with its members and assets.
     */
    public function show(Request $request, CorporateAccount $account): JsonResponse
    {
        $this->authorizeMemberAccess($request, $account);

        $account->load(['owner', 'memberRecords.user']);

        $members = $account->memberRecords()->with('user')
            ->paginate(min((int) $request->input('per_page', 20), 100));
        $assets  = $account->assets()->latest()
            ->paginate(min((int) $request->input('assets_per_page', 10), 100));

        return response()->json([
            'data' => array_merge($this->formatAccount($account), [
                'members' => [
                    'data' => collect($members->items())->map(fn (CorporateAccountMember $member) => [
                        'id'                     => $member->id,
                        'user'                   => $member->user ? [
                            'id'    => $member->user->id,
                            'name'  => $member->user->name,
                            'email' => $member->user->email,
                        ] : null,
                        'role'                   => $member->role,
                        'can_register_assets'    => (bool) $member->can_register_assets,
                        'can_initiate_transfers' => (bool) $member->can_initiate_transfers,
                        'joined_at'              => $member->joined_at?->toISOString(),
                    ]),
                    'pagination' => [
                        'current_page' => $members->currentPage(),
                        'last_page'    => $members->lastPage(),
                        'total'        => $members->total(),
                    ],
                ],
                'assets' => [
                    'data' => collect($assets->items())->map(fn ($asset) => [
                        'asset_number' => $asset->asset_number,
                        'title'        => $asset->title,
                        'status'       => $asset->status,
                    ]),
                    'pagination' => [
                        'current_page' => $assets->currentPage(),
                        'last_page'    => $assets->lastPage(),
                        'total'        => $assets->total(),
                    ],
                ],
            ]),
        ]);
    }

    /**
     * Add a member to a corporate account (account admins only).
     */
    public function addMember(Request $request, CorporateAccount $account): JsonResponse
    {
        $this->authorizeAdminAccess($request, $account);

        $validated = $request->validate([
            'email'                  => ['required', 'email'],
            'role'                   => ['required', 'in:admin,member,viewer'],
            'can_register_assets'    => ['boolean'],
            'can_initiate_transfers' => ['boolean'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (!$user) {
            return response()->json(['message' => 'No user found with that email address.'], 422);
        }

        $existing = CorporateAccountMember::where('corporate_account_id', $account->id)
            ->where('user_id', $user->id)
            ->exists();

        if ($existing) {
            return response()->json(['message' => "{$user->name} is already a member of this account."], 409);
        }

        if ($account->member_limit) {
            $currentCount = $account->memberRecords()->count();
            if ($currentCount >= $account->member_limit) {
                return response()->json(['message' => 'Member limit reached for this corporate account.'], 403);
            }
        }

        $member = CorporateAccountMember::create([
            'corporate_account_id'   => $account->id,
            'user_id'                => $user->id,
            'role'                   => $validated['role'],
            'can_register_assets'    => $request->boolean('can_register_assets'),
            'can_initiate_transfers' => $request->boolean('can_initiate_transfers'),
            'joined_at'              => now(),
        ]);

        return response()->json([
            'message' => "{$user->name} has been added as a {$validated['role']}.",
            'data'    => ['member_id' => $member->id, 'role' => $member->role],
        ], 201);
    }

    /**
     * Remove a member (account admins only; the owner cannot be removed).
     */
    public function removeMember(Request $request, CorporateAccountMember $member, CorporateAccount $account): JsonResponse
    {
        $this->authorizeAdminAccess($request, $account);

        abort_unless($member->corporate_account_id === $account->id, 403);

        if ($member->user_id === $account->owner_id) {
            return response()->json(['message' => 'The account owner cannot be removed.'], 422);
        }

        $name = $member->user->name ?? 'Member';
        $member->delete();

        return response()->json(['message' => "{$name} has been removed from the corporate account."]);
    }

    private function formatAccount(CorporateAccount $account): array
    {
        return [
            'id'          => $account->id,
            'name'        => $account->name,
            'slug'        => $account->slug,
            'rc_number'   => $account->rc_number,
            'description' => $account->description,
            'status'      => $account->status,
            'owner'       => $account->owner ? [
                'id'    => $account->owner->id,
                'name'  => $account->owner->name,
                'email' => $account->owner->email,
            ] : null,
            'created_at'  => $account->created_at->toISOString(),
        ];
    }

    private function authorizeMemberAccess(Request $request, CorporateAccount $account): void
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return;
        }

        $isMember = CorporateAccountMember::where('corporate_account_id', $account->id)
            ->where('user_id', $user->id)
            ->exists();

        if (!$isMember && $account->owner_id !== $user->id) {
            abort(403);
        }
    }

    private function authorizeAdminAccess(Request $request, CorporateAccount $account): void
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return;
        }

        $isAccountAdmin = CorporateAccountMember::where('corporate_account_id', $account->id)
            ->where('user_id', $user->id)
            ->where('role', 'admin')
            ->exists();

        if (!$isAccountAdmin && $account->owner_id !== $user->id) {
            abort(403, 'Only account admins may manage members.');
        }
    }
}
