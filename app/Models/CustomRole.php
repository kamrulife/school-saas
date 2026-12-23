<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use App\Support\Permissions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomRole extends Model
{
    use BelongsToSchool;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'permissions' => 'array',
            'is_system' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** Ensure built-in staff roles exist with default module permissions. */
    public static function syncSystemRoles(): void
    {
        foreach ([User::ROLE_ADMIN, User::ROLE_TEACHER, User::ROLE_ACCOUNTANT, User::ROLE_STAFF] as $slug) {
            $role = static::query()->firstOrNew(['slug' => $slug]);
            $role->name = ucfirst($slug);
            $role->is_system = true;
            if (! $role->exists || $role->permissions === null) {
                $role->permissions = Permissions::defaultsFor($slug);
            } else {
                $role->is_system = true;
            }
            $role->save();
        }
    }

    /** @return list<string> */
    public function permissionKeys(): array
    {
        $allowed = Permissions::keys();

        return array_values(array_intersect(array_values($this->permissions ?? []), $allowed));
    }
}
