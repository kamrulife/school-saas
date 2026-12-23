<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class MobileLoginToken extends Model
{
    protected $fillable = [
        'user_id',
        'token_hash',
        'label',
        'expires_at',
        'used_at',
        'used_ip',
        'used_ua',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isValid(): bool
    {
        return $this->used_at === null && $this->expires_at->isFuture();
    }

    /**
     * Issue a fresh one-time QR login token for a staff user.
     *
     * @return array{plain: string, model: self}
     */
    public static function issue(User $user, int $ttlMinutes = 15, ?string $label = null): array
    {
        // Invalidate unused older tokens for this user (one active QR at a time).
        static::query()
            ->where('user_id', $user->id)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->update(['expires_at' => now()]);

        $plain = Str::random(48);

        $model = static::create([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $plain),
            'label' => $label,
            'expires_at' => now()->addMinutes($ttlMinutes),
        ]);

        return ['plain' => $plain, 'model' => $model];
    }

    public static function findValid(string $plain): ?self
    {
        /** @var self|null $token */
        $token = static::query()
            ->where('token_hash', hash('sha256', $plain))
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->first();

        return $token;
    }
}
