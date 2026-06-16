<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use App\Notifications\AdminBroadcastNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationBroadcastController extends Controller
{
    public function index(): View
    {
        $roles = Role::orderBy('name')->get();

        // Recent broadcasts — pick from the DB notifications table
        $recent = \DB::table('notifications')
            ->orderByDesc('created_at')
            ->limit(20)
            ->get()
            ->map(function ($n) {
                $data = json_decode($n->data, true);
                return (object) [
                    'id'         => $n->id,
                    'title'      => $data['title'] ?? '—',
                    'message'    => $data['message'] ?? '',
                    'type'       => $data['type'] ?? 'info',
                    'sent_by'    => $data['sent_by'] ?? 'Admin',
                    'notifiable' => $n->notifiable_type === 'App\Models\User' ? 'User #'.$n->notifiable_id : 'All',
                    'read_at'    => $n->read_at,
                    'created_at' => $n->created_at,
                ];
            });

        return view('admin.notifications.broadcast', compact('roles', 'recent'));
    }

    public function send(Request $request): RedirectResponse
    {
        $request->validate([
            'title'   => ['required', 'string', 'max:120'],
            'message' => ['required', 'string', 'max:1000'],
            'type'    => ['required', 'in:info,success,warning,alert'],
            'target'  => ['required', 'in:all,specific,role,verified'],
            'email'   => ['required_if:target,specific', 'nullable', 'email', 'exists:users,email'],
            'role'    => ['required_if:target,role', 'nullable', 'exists:roles,slug'],
            'url'     => ['nullable', 'url', 'starts_with:https://,http://', 'max:255'],
        ]);

        $sender  = auth()->user()->name;
        $notif   = new AdminBroadcastNotification(
            title:   strip_tags($request->title),
            message: strip_tags($request->message),
            type:    $request->type,
            url:     $request->url ?: null,
            sentBy:  $sender,
        );

        $recipients = match ($request->target) {
            'all'      => User::where('is_active', true)->get(),
            'verified' => User::where('kyc_status', 'verified')->get(),
            'specific' => User::where('email', $request->email)->get(),
            'role'     => User::whereHas('roles', fn($q) => $q->where('slug', $request->role))->get(),
            default    => collect(),
        };

        // Notify in chunks to avoid memory issues on large user bases
        $count = 0;
        foreach ($recipients->chunk(100) as $chunk) {
            foreach ($chunk as $user) {
                $user->notify($notif);
                $count++;
            }
        }

        AuditLog::record('notification_broadcast', "Admin sent notification \"{$request->title}\" to {$count} user(s)");

        return back()->with('success', "Notification sent to {$count} user(s) successfully.");
    }
}
