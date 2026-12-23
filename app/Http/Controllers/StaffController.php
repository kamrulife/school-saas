<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Branch;
use App\Models\CustomRole;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Administrators create and manage staff and other administrators here. */
class StaffController extends Controller
{
    public function index(Request $request): Response
    {
        CustomRole::syncSystemRoles();

        $users = User::query()
            ->with(['customRole:id,name,slug', 'branch:id,name,code'])
            ->whereIn('role', User::STAFF_ROLES)
            ->orderByRaw('role = ? desc', [User::ROLE_ADMIN]) // admins first
            ->orderBy('name')
            ->get()
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'role' => $u->role,
                'custom_role_id' => $u->custom_role_id,
                'custom_role' => $u->customRole?->name,
                'branch_id' => $u->branch_id,
                'branch' => $u->branch?->name,
                'avatar_url' => $u->avatarUrl(),
                'created_at' => $u->created_at?->toIso8601String(),
                'is_you' => $u->is($request->user()),
            ]);

        return Inertia::render('Admin/Staff/Index', [
            'users' => $users,
            'roles' => User::STAFF_ROLES,
            'branches' => Branch::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'code']),
            'custom_roles' => CustomRole::query()
                ->where('is_system', false)
                ->orderBy('name')
                ->get(['id', 'name', 'slug']),
            'counts' => [
                'admin' => $users->where('role', User::ROLE_ADMIN)->count(),
                'teacher' => $users->where('role', User::ROLE_TEACHER)->count(),
                'accountant' => $users->where('role', User::ROLE_ACCOUNTANT)->count(),
                'staff' => $users->where('role', User::ROLE_STAFF)->count(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $user = User::create($data);

        Activity::record($request->user()->id, 'staff.created', "Created {$user->role} account for {$user->name}");

        return back()->with('success', ucfirst($user->role)." account created for {$user->name}.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validated($request, $user);

        if ($user->isAdmin() && $data['role'] !== User::ROLE_ADMIN) {
            $problem = $this->adminRemovalProblem($request, $user, 'You cannot change your own role.');

            if ($problem) {
                throw ValidationException::withMessages(['role' => $problem]);
            }
        }

        if (blank($data['password'] ?? null)) {
            unset($data['password']); // keep the current password
        }

        if (($data['role'] ?? null) === User::ROLE_ADMIN) {
            $data['custom_role_id'] = null;
            // Admins default to all-campus access unless a branch is chosen.
        }

        $user->update($data);

        Activity::record($request->user()->id, 'staff.updated', "Updated account for {$user->name}");

        return back()->with('success', 'Account updated.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        $problem = $user->isAdmin() ? $this->adminRemovalProblem($request, $user, '') : null;

        if ($problem) {
            return back()->with('error', $problem);
        }

        if ($user->avatar) {
            Storage::disk('avatars')->delete($user->avatar);
        }

        $name = $user->name;
        $user->delete();

        Activity::record($request->user()->id, 'staff.deleted', "Deleted account for {$name}");

        return back()->with('success', "{$name}'s account was deleted.");
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $request->merge([
            'custom_role_id' => $request->filled('custom_role_id') ? $request->input('custom_role_id') : null,
            'branch_id' => $request->filled('branch_id') ? $request->input('branch_id') : null,
        ]);

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                $user
                    ? Rule::unique('users', 'email')->ignore($user->id)
                    : 'unique:users,email',
            ],
            'role' => ['required', Rule::in(User::STAFF_ROLES)],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'custom_role_id' => [
                'nullable',
                Rule::exists('custom_roles', 'id')->where(fn ($q) => $q->where('is_system', false)),
            ],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::defaults()],
        ]);
    }

    /** Why this admin can't be demoted/deleted (no self-lockout, never zero admins), or null if fine. */
    private function adminRemovalProblem(Request $request, User $user, string $selfMessage): ?string
    {
        if ($user->is($request->user())) {
            return $selfMessage;
        }

        return User::where('role', User::ROLE_ADMIN)->count() <= 1 ? 'There must be at least one administrator.' : null;
    }
}
