<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Package;
use App\Models\School;
use App\Models\User;
use App\Services\DemoSchoolService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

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

        $schools = $q->paginate(20)->withQueryString();

        $schoolIds = $schools->getCollection()->pluck('id')->all();
        $studentCounts = empty($schoolIds)
            ? collect()
            : DB::table('students')
                ->whereIn('school_id', $schoolIds)
                ->selectRaw('school_id, COUNT(*) as total')
                ->groupBy('school_id')
                ->pluck('total', 'school_id');

        $schools->getCollection()->transform(function (School $school) use ($studentCounts) {
            $school->setAttribute('students_count', (int) ($studentCounts[$school->id] ?? 0));

            return $school;
        });

        return Inertia::render('Platform/Schools/Index', [
            'schools' => $schools,
            'packages' => Package::query()->orderBy('sort_order')->orderBy('price')->get(['id', 'name']),
            'filters' => ['q' => $search ?? ''],
            'showDemoLogin' => \App\Services\SettingPlatform::get('show_demo_login', '1') === '1',
        ]);
    }

    public function toggleDemoLogin(): RedirectResponse
    {
        $current = \App\Services\SettingPlatform::get('show_demo_login', '1') === '1';
        \App\Services\SettingPlatform::set([
            'show_demo_login' => $current ? '0' : '1',
        ]);

        return back();
    }

    public function update(Request $request, School $school): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:120', 'regex:/^[A-Za-z0-9\-]+$/', Rule::unique('schools', 'slug')->ignore($school->id)],
            'custom_domain' => ['nullable', 'string', 'max:255', Rule::unique('schools', 'custom_domain')->ignore($school->id)],
            'package_id' => ['nullable', 'exists:packages,id'],
            'status' => ['required', 'in:active,trial,suspended'],
        ]);

        $school->update($data);

        return back()->with('success', 'School updated.');
    }

    public function updateStatus(Request $request, School $school): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:active,trial,suspended'],
        ]);
        $school->update($data);

        return back()->with('success', 'School status updated.');
    }

    public function bulkStatus(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:schools,id'],
            'status' => ['required', 'in:active,trial,suspended'],
        ]);

        School::query()->whereIn('id', $data['ids'])->update(['status' => $data['status']]);

        return back()->with('success', 'Selected schools updated.');
    }

    public function bulkDemo(Request $request, DemoSchoolService $demoSchoolService): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:schools,id'],
        ]);

        $demoSchoolService->markAsDemo($data['ids']);

        return back()->with('success', 'Selected school(s) marked as Demo.');
    }

    public function impersonate(Request $request, School $school): HttpResponse|RedirectResponse
    {
        $admin = $school->owner;
        if (! $admin || $admin->school_id !== $school->id) {
            $admin = User::query()
                ->where('school_id', $school->id)
                ->where('role', User::ROLE_ADMIN)
                ->orderBy('id')
                ->first();
        }

        if (! $admin) {
            return back()->with('error', 'No admin user found for this school.');
        }

        Auth::login($admin);
        $request->session()->regenerate();

        $branchId = $admin->branch_id
            ?: Branch::query()->where('school_id', $school->id)->orderByDesc('is_default')->orderBy('id')->value('id');
        if ($branchId) {
            $request->session()->put('current_branch_id', $branchId);
        }

        $target = config('saas.path_tenancy', true)
            ? url('/dashboard')
            : rtrim($school->url(), '/').'/dashboard';

        return Inertia::location($target);
    }
}
