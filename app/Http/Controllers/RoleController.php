<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\CustomRole;
use App\Support\Permissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    public function index(): Response
    {
        CustomRole::syncSystemRoles();

        return Inertia::render('Admin/Roles/Index', [
            'roles' => CustomRole::query()->orderByDesc('is_system')->orderBy('name')->get()->map(fn (CustomRole $r) => [
                'id' => $r->id,
                'name' => $r->name,
                'slug' => $r->slug,
                'is_system' => (bool) $r->is_system,
                'permissions' => $r->permissionKeys(),
            ]),
            'groups' => Permissions::groups(),
            'all_keys' => Permissions::keys(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, null);

        CustomRole::create([
            'name' => $data['name'],
            'slug' => strtolower($data['slug']),
            'is_system' => false,
            'permissions' => $data['permissions'],
        ]);

        Activity::record($request->user()->id, 'role.created', 'Created role '.$data['name']);

        return back()->with('success', 'Role created.');
    }

    public function update(Request $request, CustomRole $role): RedirectResponse
    {
        $data = $this->validated($request, $role);

        $payload = [
            'name' => $data['name'],
            'permissions' => $data['permissions'],
        ];

        if (! $role->is_system) {
            $payload['slug'] = strtolower($data['slug']);
        }

        // Admin system role always keeps every permission.
        if ($role->is_system && $role->slug === 'admin') {
            $payload['permissions'] = Permissions::keys();
        }

        $role->update($payload);

        return back()->with('success', 'Role updated.');
    }

    public function destroy(CustomRole $role): RedirectResponse
    {
        if ($role->is_system) {
            throw ValidationException::withMessages(['role' => 'System roles cannot be deleted.']);
        }

        $role->delete();

        return back()->with('success', 'Role deleted.');
    }

    private function validated(Request $request, ?CustomRole $role): array
    {
        $allowed = Permissions::keys();

        $rules = [
            'name' => ['required', 'string', 'max:60'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in($allowed)],
        ];

        if (! $role?->is_system) {
            $rules['slug'] = [
                'required',
                'string',
                'max:40',
                'alpha_dash',
                Rule::unique('custom_roles', 'slug')->ignore($role?->id),
                Rule::notIn(['admin', 'teacher', 'accountant', 'staff', 'student', 'parent', 'temp_student']),
            ];
        }

        $data = $request->validate($rules);
        $data['permissions'] = array_values(array_intersect($data['permissions'] ?? [], $allowed));

        return $data;
    }
}
