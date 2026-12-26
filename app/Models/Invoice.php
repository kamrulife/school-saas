<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model
{
    use BelongsToBranch, BelongsToSchool, SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['amount' => 'float', 'discount' => 'float', 'paid' => 'float', 'due_on' => 'date:Y-m-d'];
    }

    /** What is still owed after the discount and payments so far. */
    public function due(): float
    {
        return max(0, round($this->amount - $this->discount - $this->paid, 2));
    }

    /** Recompute `paid` and `status` from the payments table. */
    public function refreshTotals(): void
    {
        $paid = round((float) $this->payments()->sum('amount'), 2);
        $net = round($this->amount - $this->discount, 2);

        $this->forceFill([
            'paid' => $paid,
            'status' => $net <= 0 || $paid >= $net ? 'paid' : ($paid <= 0 ? 'unpaid' : 'partial'),
        ])->save();
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function feeHead(): BelongsTo
    {
        return $this->belongsTo(FeeHead::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
