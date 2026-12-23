<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\School;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SchoolController extends Controller
{
    public function index(Request $request): Response
    {
        $q = School::query()->with('package:id,name')->latest('id');

        if ($search = trim((string) $request->input('q'))) {
            $q->where(function ($w) use ($search) {
                $w->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('custom_domain', 'like', "%{$search}%");
            });
        }

        return Inertia::render('Platform/Schools/Index', [
            'schools' => $q->paginate(20)->withQueryString(),
            'filters' => ['q' => $search ?? ''],
        ]);
    }

    public function updateStatus(Request $request, School $school): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:active,trial,suspended'],
        ]);
        $school->update($data);

        return back()->with('success', 'School status updated.');
    }
}
