<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Branch;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BranchController extends Controller
{
    public function index(): Response
    {
        $branches = Branch::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(function (Branch $b) {
                return [
                    'id' => $b->id,
                    'name' => $b->name,
                    'code' => $b->code,
                    'address' => $b->address,
                    'phone' => $b->phone,
                    'email' => $b->email,
                    'is_active' => (bool) $b->is_active,
                    'is_default' => (bool) $b->is_default,
                    'sort_order' => (int) $b->sort_order,
                    'students_count' => Student::query()->withoutGlobalScope('branch')->where('branch_id', $b->id)->count(),
                    'staff_count' => User::query()->whereIn('role', User::STAFF_ROLES)->where('branch_id', $b->id)->count(),
                ];
            });

        $accounts = User::query()
            ->whereIn('role', User::STAFF_ROLES)
            ->orderBy('name')
            ->get(['id', 'name', 'role', 'branch_id'])
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'role' => $u->role,
                'branch_id' => $u->branch_id,
            ]);

        return Inertia::render('Admin/Branches/Index', [
            'branches' => $branches,
            'accounts' => $accounts,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $branch = Branch::create($data);

        if (! empty($data['is_default'])) {
            $branch->markDefault();
        }

        Activity::record($request->user()->id, 'branch.created', 'Created branch '.$branch->name);

        return back()->with('success', 'Branch created.');
    }

    public function update(Request $request, Branch $branch): RedirectResponse
    {
        $data = $this->validated($request, $branch);
        $branch->update($data);

        if (! empty($data['is_default'])) {
            $branch->markDefault();
        }

        Activity::record($request->user()->id, 'branch.updated', 'Updated branch '.$branch->name);

        return back()->with('success', 'Branch updated.');
    }

    public function destroy(Request $request, Branch $branch): RedirectResponse
    {
        if ($branch->is_default) {
            throw ValidationException::withMessages(['branch' => 'The default branch cannot be deleted.']);
        }

        $students = Student::query()->withoutGlobalScope('branch')->where('branch_id', $branch->id)->count();
        if ($students > 0) {
            throw ValidationException::withMessages(['branch' => 'Move or reassign students before deleting this branch.']);
        }

        $name = $branch->name;
        $branch->delete();

        Activity::record($request->user()->id, 'branch.deleted', 'Deleted branch '.$name);

        return back()->with('success', 'Branch deleted.');
    }

    public function switch(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'branch_id' => ['nullable'],
        ]);

        $raw = $data['branch_id'] ?? null;

        if ($raw === 'all' || $raw === null || $raw === '') {
            if (! $request->user()?->isAdmin() && ! $request->user()?->canAccess('branches')) {
                throw ValidationException::withMessages(['branch_id' => 'You cannot view all branches.']);
            }
            $request->session()->put('current_branch_id', 'all');

            return redirect()->route('dashboard')->with('success', 'Showing all branches.');
        }

        $branch = Branch::query()->where('is_active', true)->findOrFail((int) $raw);

        if ($request->user()?->branch_id && (int) $request->user()->branch_id !== (int) $branch->id) {
            throw ValidationException::withMessages(['branch_id' => 'You are assigned to another branch.']);
        }

        $request->session()->put('current_branch_id', $branch->id);

        return redirect()->route('dashboard')->with('success', 'Switched to '.$branch->name.'.');
    }

    public function assign(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
        ]);

        $account = User::query()->whereIn('role', User::STAFF_ROLES)->findOrFail($data['user_id']);
        $account->branch_id = $data['branch_id'] ?: null;
        $account->save();

        $campus = $account->branch_id
            ? Branch::query()->whereKey($account->branch_id)->value('name')
            : 'all campuses';

        Activity::record($request->user()->id, 'branch.assigned', "Assigned {$account->name} to {$campus}");

        return back()->with('success', $account->name.' is now assigned to '.$campus.'.');
    }

    private function validated(Request $request, ?Branch $branch = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:32',
                'alpha_dash',
                Rule::unique('branches', 'code')->ignore($branch?->id),
            ],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'is_default' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $data['code'] = strtoupper($data['code']);
        $data['is_active'] = (bool) ($data['is_active'] ?? true);
        $data['is_default'] = (bool) ($data['is_default'] ?? false);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }
}
