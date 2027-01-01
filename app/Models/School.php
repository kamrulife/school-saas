<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class School extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'custom_domain',
        'domain_verified_at',
        'domain_verify_token',
        'package_id',
        'status',
        'is_demo',
        'demo_selected_at',
        'owner_user_id',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'domain_verified_at' => 'datetime',
            'is_demo' => 'boolean',
            'demo_selected_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    public function isActive(): bool
    {
        return in_array($this->status, ['active', 'trial'], true);
    }

    public function regenerateDomainToken(): string
    {
        $token = Str::lower(Str::random(40));
        $this->forceFill(['domain_verify_token' => $token])->save();

        return $token;
    }

    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'school';
        $slug = $base;
        $i = 1;
        while (static::query()
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where('slug', $slug)
            ->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public function url(): string
    {
        if ($this->custom_domain && $this->domain_verified_at) {
            $scheme = request()?->getScheme() ?: 'https';

            return $scheme.'://'.$this->custom_domain;
        }

        // Local / path tenancy: /s/{slug} (works on XAMPP without wildcard DNS)
        if (config('saas.path_tenancy', true)) {
            return url('/s/'.$this->slug);
        }

        $central = collect(config('saas.central_domains', []))
            ->reject(fn ($d) => in_array($d, ['localhost', '127.0.0.1', '::1'], true))
            ->first()
            ?: 'school.xeneex.com';
        $scheme = parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'http';

        return $scheme.'://'.$this->slug.'.'.$central;
    }

    public function adminUrl(): string
    {
        return rtrim($this->url(), '/').'/admin';
    }
}

