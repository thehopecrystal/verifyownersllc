<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SubscriptionPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PlanController extends Controller
{
    public function update(Request $request, SubscriptionPlan $plan): RedirectResponse
    {
        $request->validate([
            'name'                  => ['required', 'string', 'max:100'],
            'description'           => ['nullable', 'string', 'max:500'],
            'price'                 => ['required', 'numeric', 'min:0'],
            'duration_days'         => ['required', 'integer', 'min:1'],
            'asset_limit'           => ['required', 'integer', 'min:1'],
            'transfer_limit'        => ['required', 'integer', 'min:0'],
            'priority_verification' => ['nullable'],
            'is_active'             => ['nullable'],
            'features'              => ['nullable', 'string'],
        ]);

        $features = array_filter(array_map('trim', explode("\n", $request->input('features', ''))));

        $plan->update([
            'name'                  => $request->name,
            'description'           => $request->description,
            'price'                 => $request->price,
            'duration_days'         => $request->duration_days,
            'asset_limit'           => $request->asset_limit,
            'transfer_limit'        => $request->transfer_limit,
            'priority_verification' => $request->boolean('priority_verification'),
            'is_active'             => $request->boolean('is_active'),
            'features'              => array_values($features),
        ]);

        AuditLog::record('plan_updated', "Subscription plan '{$plan->name}' updated");

        return back()->with('success', "Plan '{$plan->name}' updated successfully.")->with('active_tab', 'pricing');
    }

    public function toggleActive(SubscriptionPlan $plan): RedirectResponse
    {
        $plan->update(['is_active' => !$plan->is_active]);
        $status = $plan->is_active ? 'activated' : 'deactivated';
        AuditLog::record('plan_toggled', "Plan '{$plan->name}' {$status}");
        return back()->with('success', "Plan {$status}.")->with('active_tab', 'pricing');
    }
}
