<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PackageOrder extends Model
{
    protected $fillable = [
        'order_number',
        'package_id',
        'school_id',
        'school_name',
        'school_slug',
        'buyer_name',
        'buyer_email',
        'buyer_phone',
        'amount',
        'payment_method',
        'status',
        'gateway_ref',
        'admin_note',
        'meta',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'meta' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public static function generateOrderNumber(): string
    {
        do {
            $number = 'PKG-'.strtoupper(Str::random(8));
        } while (static::query()->where('order_number', $number)->exists());

        return $number;
    }
}
