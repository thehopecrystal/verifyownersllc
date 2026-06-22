<?php

namespace App\Http\Controllers;

use App\Models\CorporateAccount;
use App\Models\CorporateAccountMember;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CorporateController extends Controller
{
    /**
     * Show the form to create a new corporate account.
     */
    public function create(): View
    {
        return view('corporate.create');
    }

    /**
     * Store a new corporate account.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'rc_number'   => ['required', 'string', 'max:50', 'unique:corporate_accounts,rc_number'],
            'description' => ['nullable', 'string', 'max:1000'],
            'address'     => ['nullable', 'string', 'max:500'],
            'email'       => ['nullable', 'email', 'max:255'],
            'phone'       => ['nullable', 'string', 'max:20'],
        ]);

        $user = auth()->user();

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

        // Add owner as admin member
        CorporateAccountMember::create([
            'corporate_account_id'   => $account->id,
            'user_id'                => $user->id,
            'role'                   => 'admin',
            'can_register_assets'    => true,
            'can_initiate_transfers' => true,
            'joined_at'              => now(),
        ]);

        return redirect()->route('corporate.show', $account)
            ->with('success', 'Corporate account created successfully.');
    }

    /**
     * Show the corporate account dashboard.
     */
    public function show(CorporateAccount $account): View
    {
        $this->authorizeMemberAccess($account);

        $account->load(['owner', 'memberRecords.user', 'plan']);
        $members = $account->memberRecords()->with('user')->paginate(20);
        $assets  = $account->assets()->with(['vehicle', 'electronics', 'landProperty'])->latest()->paginate(10);

        return view('corporate.show', compact('account', 'members', 'assets'));
    }

    /**
     * Find a user by email and add them as a member.
     */
    public function addMember(Request $request, CorporateAccount $account): RedirectResponse
    {
        $this->authorizeAdminAccess($account);

        $validated = $request->validate([
            'email'                  => ['required', 'email'],
            'role'                   => ['required', 'in:admin,member,viewer'],
            'can_register_assets'    => ['boolean'],
            'can_initiate_transfers' => ['boolean'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (!$user) {
            return back()->withErrors(['email' => 'No user found with that email address.']);
        }

        $existing = CorporateAccountMember::where('corporate_account_id', $account->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing) {
            return back()->with('error', "{$user->name} is already a member of this account.");
        }

        // Check member limit
        if ($account->member_limit) {
            $currentCount = $account->memberRecords()->count();
            if ($currentCount >= $account->member_limit) {
                return back()->with('error', 'Member limit reached for this corporate account.');
            }
        }

        CorporateAccountMember::create([
            'corporate_account_id'   => $account->id,
            'user_id'                => $user->id,
            'role'                   => $validated['role'],
            'can_register_assets'    => $request->boolean('can_register_assets'),
            'can_initiate_transfers' => $request->boolean('can_initiate_transfers'),
            'joined_at'              => now(),
        ]);

        return back()->with('success', "{$user->name} has been added as a {$validated['role']}.");
    }

    /**
     * Remove a member from the corporate account.
     */
    public function removeMember(CorporateAccountMember $member, CorporateAccount $account): RedirectResponse
    {
        $this->authorizeAdminAccess($account);

        abort_unless($member->corporate_account_id === $account->id, 403);

        // Cannot remove the account owner
        if ($member->user_id === $account->owner_id) {
            return back()->with('error', 'The account owner cannot be removed.');
        }

        $name = $member->user->name ?? 'Member';
        $member->delete();

        return back()->with('success', "{$name} has been removed from the corporate account.");
    }

    /**
     * Ensure the authenticated user is a member (any role) of the account.
     */
    private function authorizeMemberAccess(CorporateAccount $account): void
    {
        $user = auth()->user();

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

    /**
     * Ensure the authenticated user is an admin of the account (or site admin).
     */
    private function authorizeAdminAccess(CorporateAccount $account): void
    {
        $user = auth()->user();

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
