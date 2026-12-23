<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Concerns\BelongsToSchool;
use App\Support\Permissions;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use BelongsToSchool, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'username',
        'role',
        'custom_role_id',
        'school_id',
        'branch_id',
        'password',
        'portal_password',
    ];

    protected static function booted(): void
    {
        // The admin-viewable copy is only valid until the user picks their own password.
        static::updating(function (User $user) {
            if ($user->isDirty('password') && ! $user->isDirty('portal_password')) {
                $user->portal_password = null;
            }
        });
    }

    public const ROLE_SUPER_ADMIN = 'super_admin';

    public const ROLE_ADMIN = 'admin';

    public const ROLE_TEACHER = 'teacher';

    public const ROLE_ACCOUNTANT = 'accountant';

    public const ROLE_STAFF = 'staff';

    public const ROLE_STUDENT = 'student';

    public const ROLE_PARENT = 'parent';

    public const ROLE_TEMP = 'temp_student';

    /** Roles of people who work at the school (admin = school principal / admin). */
    public const STAFF_ROLES = [self::ROLE_ADMIN, self::ROLE_TEACHER, self::ROLE_ACCOUNTANT, self::ROLE_STAFF];

    /** Student, parent and temporary admission logins only see the portal. */
    public const PORTAL_ROLES = [self::ROLE_STUDENT, self::ROLE_PARENT, self::ROLE_TEMP];

    public const ROLES = [...self::STAFF_ROLES, ...self::PORTAL_ROLES];

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function isPortal(): bool
    {
        return in_array($this->role, self::PORTAL_ROLES, true);
    }

    public function isStaff(): bool
    {
        return in_array($this->role, self::STAFF_ROLES, true);
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function customRole(): BelongsTo
    {
        return $this->belongsTo(CustomRole::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** Null branch_id means the user may work across campuses (typically admins). */
    public function canSwitchBranch(): bool
    {
        return $this->isAdmin() || ($this->isStaff() && ! $this->branch_id);
    }

    /** Module permission keys this user may access. */
    public function permissionKeys(): array
    {
        if ($this->isPortal()) {
            return [];
        }

        if ($this->isAdmin()) {
            return Permissions::keys();
        }

        if ($this->custom_role_id) {
            $custom = $this->relationLoaded('customRole')
                ? $this->customRole
                : $this->customRole()->first();
            if ($custom) {
                return $custom->permissionKeys();
            }
        }

        $system = CustomRole::query()->where('slug', $this->role)->where('is_system', true)->first();
        if ($system) {
            return $system->permissionKeys();
        }

        return Permissions::defaultsFor((string) $this->role);
    }

    public function canAccess(string $permission): bool
    {
        if ($permission === '' || $permission === 'dashboard') {
            return $this->isStaff() || $this->isAdmin();
        }

        return in_array($permission, $this->permissionKeys(), true);
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'portal_password',
        'remember_token',
    ];

    /** Public URL of the profile photo, or null when none was uploaded. */
    public function avatarUrl(): ?string
    {
        return $this->avatar ? Storage::disk('avatars')->url($this->avatar) : null;
    }

    public function entries(): HasMany
    {
        return $this->hasMany(Entry::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'portal_password' => 'encrypted',
        ];
    }
}
