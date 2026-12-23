<?php

namespace App\Http\Controllers;

use App\Models\Visitor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VisitorPublicController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Public/Visit');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            'purpose' => ['required', 'string', 'max:160'],
            'to_meet' => ['nullable', 'string', 'max:120'],
        ]);

        Visitor::create([
            ...$data,
            'visited_on' => now()->toDateString(),
            'in_time' => now()->format('H:i'),
        ]);

        return back()->with('success', 'Visit recorded. Please wait at the office.');
    }
}
