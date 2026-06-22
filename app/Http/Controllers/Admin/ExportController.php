<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\VerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function index(): \Illuminate\View\View
    {
        return view('admin.exports.index');
    }

    public function exportUsers(Request $request): StreamedResponse
    {
        $request->validate([
            'date_from'  => ['nullable', 'date'],
            'date_to'    => ['nullable', 'date', 'after_or_equal:date_from'],
            'role'       => ['nullable', 'string'],
            'kyc_status' => ['nullable', 'string'],
        ]);

        $query = User::withCount('assets')
            ->when($request->date_from, fn ($q) => $q->whereDate('created_at', '>=', $request->date_from))
            ->when($request->date_to,   fn ($q) => $q->whereDate('created_at', '<=', $request->date_to))
            ->when($request->role,       fn ($q) => $q->where('role', $request->role))
            ->when($request->kyc_status, fn ($q) => $q->where('kyc_status', $request->kyc_status))
            ->orderByDesc('created_at');

        $rowCount = $query->count();
        AuditLog::record('data_export', "Exported users CSV: {$rowCount} rows");

        $filename = 'users_export_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');

            // BOM for Excel UTF-8 compatibility
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['Name', 'Email', 'Phone', 'Role', 'KYC Status', 'Assets Count', 'Registered At']);

            $query->chunk(500, function ($users) use ($handle) {
                foreach ($users as $user) {
                    fputcsv($handle, [
                        $user->name,
                        $user->email,
                        $user->phone ?? '',
                        ucfirst(str_replace('_', ' ', $user->role)),
                        ucfirst($user->kyc_status),
                        $user->assets_count,
                        $user->created_at->format('Y-m-d H:i:s'),
                    ]);
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportAssets(Request $request): StreamedResponse
    {
        $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to'   => ['nullable', 'date', 'after_or_equal:date_from'],
            'status'    => ['nullable', 'string'],
            'type'      => ['nullable', 'string'],
        ]);

        $query = Asset::with('owner')
            ->when($request->date_from, fn ($q) => $q->whereDate('created_at', '>=', $request->date_from))
            ->when($request->date_to,   fn ($q) => $q->whereDate('created_at', '<=', $request->date_to))
            ->when($request->status,    fn ($q) => $q->where('status', $request->status))
            ->when($request->type,      fn ($q) => $q->where('asset_type', $request->type))
            ->orderByDesc('created_at');

        $rowCount = $query->count();
        AuditLog::record('data_export', "Exported assets CSV: {$rowCount} rows");

        $filename = 'assets_export_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['Asset Number', 'Title', 'Type', 'Status', 'Owner Name', 'Owner Email', 'State', 'Registered At', 'Approved At']);

            $query->chunk(500, function ($assets) use ($handle) {
                foreach ($assets as $asset) {
                    fputcsv($handle, [
                        $asset->asset_number,
                        $asset->title,
                        $asset->asset_type_label,
                        ucfirst($asset->status),
                        $asset->owner?->name ?? '',
                        $asset->owner?->email ?? '',
                        $asset->state ?? '',
                        $asset->created_at->format('Y-m-d H:i:s'),
                        $asset->approved_at?->format('Y-m-d H:i:s') ?? '',
                    ]);
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportVerifications(Request $request): StreamedResponse
    {
        $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to'   => ['nullable', 'date', 'after_or_equal:date_from'],
            'status'    => ['nullable', 'string'],
        ]);

        $query = VerificationRequest::with(['asset', 'requester'])
            ->when($request->date_from, fn ($q) => $q->whereDate('created_at', '>=', $request->date_from))
            ->when($request->date_to,   fn ($q) => $q->whereDate('created_at', '<=', $request->date_to))
            ->when($request->status,    fn ($q) => $q->where('status', $request->status))
            ->orderByDesc('created_at');

        $rowCount = $query->count();
        AuditLog::record('data_export', "Exported verifications CSV: {$rowCount} rows");

        $filename = 'verifications_export_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['Reference', 'Asset Title', 'Status', 'Current Stage', 'Requester Name', 'Requester Email', 'Submitted At', 'Approved At']);

            $query->chunk(500, function ($verifications) use ($handle) {
                foreach ($verifications as $v) {
                    fputcsv($handle, [
                        $v->reference,
                        $v->asset?->title ?? '',
                        $v->status_label,
                        $v->stage_label,
                        $v->requester?->name ?? '',
                        $v->requester?->email ?? '',
                        $v->submitted_at?->format('Y-m-d H:i:s') ?? $v->created_at->format('Y-m-d H:i:s'),
                        $v->approved_at?->format('Y-m-d H:i:s') ?? '',
                    ]);
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
