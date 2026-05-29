<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CorporateAccount;
use Illuminate\View\View;

class CorporateController extends Controller
{
    /**
     * List all corporate accounts.
     */
    public function index(): View
    {
        $accounts = CorporateAccount::with(['owner', 'plan'])
            ->withCount('memberRecords')
            ->latest()
            ->paginate(20);

        return view('admin.corporate.index', compact('accounts'));
    }

    /**
     * Admin view of a corporate account.
     */
    public function show(CorporateAccount $account): View
    {
        $account->load(['owner', 'plan', 'memberRecords.user']);

        $members = $account->memberRecords()->with('user')->paginate(20);
        $assets  = $account->assets()->with(['vehicle', 'electronics', 'landProperty'])->latest()->paginate(15);

        return view('admin.corporate.show', compact('account', 'members', 'assets'));
    }
}
