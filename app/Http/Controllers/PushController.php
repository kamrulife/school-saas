<?php

namespace App\Http\Controllers;

use App\Models\NotificationNote;
use App\Models\User;
use App\Notifications\SystemNotice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PushController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Push/Index', [
            'notes' => NotificationNote::query()->where('is_active', true)->latest()->get(['id', 'title', 'body', 'audience']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:2000'],
            'audience' => ['required', 'in:staff,students,parents,all'],
        ]);

        $roles = match ($data['audience']) {
            'staff' => User::STAFF_ROLES,
            'students' => [User::ROLE_STUDENT],
            'parents' => [User::ROLE_PARENT],
            default => User::ROLES,
        };

        $sent = 0;

        User::query()->whereIn('role', $roles)->orderBy('id')->each(function (User $user) use ($data, &$sent) {
            $user->notify(new SystemNotice($data['title'], $data['body'], 'info'));
            $sent++;
        });

        return back()->with('success', "{$sent} notification(s) saved. Devices pick them up on the next visit.");
    }
}
