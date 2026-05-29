<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Message;
use App\Models\MessageThread;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MessageController extends Controller
{
    /**
     * List user's message threads, most recent first, with unread count per thread.
     */
    public function index(): View
    {
        $user = auth()->user();

        $threads = $user->messageThreads()
            ->with([
                'messages' => fn ($q) => $q->latest()->limit(1),
                'participants',
            ])
            ->orderByDesc('last_message_at')
            ->get()
            ->map(function (MessageThread $thread) use ($user) {
                $lastRead = $thread->pivot->last_read_at;
                $thread->unread_count = $thread->messages()
                    ->where('sender_id', '!=', $user->id)
                    ->when($lastRead, fn ($q) => $q->where('created_at', '>', $lastRead))
                    ->count();
                $thread->latest_message = $thread->messages->first();
                $thread->other_participant = $thread->participants
                    ->firstWhere('id', '!=', $user->id);
                return $thread;
            });

        return view('messages.index', compact('threads'));
    }

    /**
     * Show a single thread with all messages. Mark as read.
     */
    public function show(MessageThread $thread): View
    {
        $user = auth()->user();
        abort_unless($thread->participants->contains($user->id), 403);

        // Mark as read — update the pivot last_read_at
        $thread->participants()->updateExistingPivot($user->id, [
            'last_read_at' => now(),
        ]);

        $thread->load([
            'messages.sender',
            'participants',
            'threadable',
        ]);

        $threads = $user->messageThreads()
            ->with([
                'messages' => fn ($q) => $q->latest()->limit(1),
                'participants',
            ])
            ->orderByDesc('last_message_at')
            ->get()
            ->map(function (MessageThread $t) use ($user) {
                $lastRead = $t->pivot->last_read_at;
                $t->unread_count = $t->messages()
                    ->where('sender_id', '!=', $user->id)
                    ->when($lastRead, fn ($q) => $q->where('created_at', '>', $lastRead))
                    ->count();
                $t->latest_message = $t->messages->first();
                $t->other_participant = $t->participants->firstWhere('id', '!=', $user->id);
                return $t;
            });

        return view('messages.show', compact('thread', 'threads'));
    }

    /**
     * Create a new thread.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'subject'          => ['required', 'string', 'max:255'],
            'recipient_email'  => ['required', 'email', 'exists:users,email'],
            'body'             => ['required', 'string', 'min:5'],
        ]);

        $recipient = User::where('email', $validated['recipient_email'])->firstOrFail();

        if ($recipient->id === auth()->id()) {
            return back()->withErrors(['recipient_email' => 'You cannot send a message to yourself.'])->withInput();
        }

        $thread = MessageThread::create([
            'subject'         => $validated['subject'],
            'last_message_at' => now(),
        ]);

        // Attach both participants
        $thread->participants()->attach([
            auth()->id()   => ['last_read_at' => now()],
            $recipient->id => ['last_read_at' => null],
        ]);

        Message::create([
            'thread_id' => $thread->id,
            'sender_id' => auth()->id(),
            'body'      => $validated['body'],
        ]);

        return redirect()->route('messages.show', $thread)
            ->with('success', 'Message sent successfully.');
    }

    /**
     * Reply to an existing thread.
     */
    public function reply(Request $request, MessageThread $thread): RedirectResponse
    {
        $user = auth()->user();
        abort_unless($thread->participants->contains($user->id), 403);

        $validated = $request->validate([
            'body' => ['required', 'string', 'min:1'],
        ]);

        Message::create([
            'thread_id' => $thread->id,
            'sender_id' => $user->id,
            'body'      => $validated['body'],
        ]);

        $thread->update(['last_message_at' => now()]);

        // Mark sender's pivot as read
        $thread->participants()->updateExistingPivot($user->id, [
            'last_read_at' => now(),
        ]);

        return redirect()->route('messages.show', $thread)
            ->with('success', 'Reply sent.');
    }

    /**
     * Start a new thread linked to a specific asset (threadable morph).
     */
    public function startWithAsset(Request $request, Asset $asset): RedirectResponse
    {
        $validated = $request->validate([
            'subject'         => ['required', 'string', 'max:255'],
            'recipient_email' => ['required', 'email', 'exists:users,email'],
            'body'            => ['required', 'string', 'min:5'],
        ]);

        $recipient = User::where('email', $validated['recipient_email'])->firstOrFail();

        if ($recipient->id === auth()->id()) {
            return back()->withErrors(['recipient_email' => 'You cannot send a message to yourself.'])->withInput();
        }

        $thread = MessageThread::create([
            'subject'          => $validated['subject'],
            'threadable_type'  => Asset::class,
            'threadable_id'    => $asset->id,
            'last_message_at'  => now(),
        ]);

        $thread->participants()->attach([
            auth()->id()   => ['last_read_at' => now()],
            $recipient->id => ['last_read_at' => null],
        ]);

        Message::create([
            'thread_id' => $thread->id,
            'sender_id' => auth()->id(),
            'body'      => $validated['body'],
        ]);

        return redirect()->route('messages.show', $thread)
            ->with('success', 'Message about asset sent successfully.');
    }
}
