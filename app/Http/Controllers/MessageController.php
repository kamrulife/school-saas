<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MessageController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $inbox = Message::with('sender:id,name')
            ->where('recipient_id', $user->id)
            ->latest()
            ->limit(50)
            ->get()
            ->map(fn (Message $m) => $this->row($m, 'in'));

        $sent = Message::with('recipient:id,name')
            ->where('sender_id', $user->id)
            ->latest()
            ->limit(50)
            ->get()
            ->map(fn (Message $m) => $this->row($m, 'out'));

        $people = User::whereKeyNot($user->id)->orderBy('name')->get(['id', 'name', 'role'])
            ->map(fn (User $u) => ['id' => $u->id, 'label' => "{$u->name} ({$u->role})"]);

        return Inertia::render('Admin/Messages/Index', [
            'inbox' => $inbox,
            'sent' => $sent,
            'people' => $people,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'recipient_id' => ['required', 'exists:users,id'],
            'subject' => ['nullable', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        if ((int) $data['recipient_id'] === $request->user()->id) {
            return back()->withErrors(['recipient_id' => 'You cannot message yourself.']);
        }

        Message::create([
            'sender_id' => $request->user()->id,
            'recipient_id' => $data['recipient_id'],
            'subject' => $data['subject'] ?? null,
            'body' => $data['body'],
        ]);

        return back()->with('success', 'Message sent.');
    }

    public function read(Request $request, Message $message): RedirectResponse
    {
        abort_unless($message->recipient_id === $request->user()->id, 403);

        if (! $message->read_at) {
            $message->update(['read_at' => now()]);
        }

        return back();
    }

    private function row(Message $m, string $dir): array
    {
        return [
            'id' => $m->id,
            'subject' => $m->subject ?: '(no subject)',
            'body' => $m->body,
            'from' => $m->sender?->name,
            'to' => $m->recipient?->name,
            'read_at' => $m->read_at?->toIso8601String(),
            'created_at' => $m->created_at?->toIso8601String(),
            'dir' => $dir,
        ];
    }
}
