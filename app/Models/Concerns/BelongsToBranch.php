<?php

namespace App\Models\Concerns;

use App\Models\Branch;
use App\Services\BranchContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToBranch
{
    public static function bootBelongsToBranch(): void
    {
        static::addGlobalScope('branch', function (Builder $builder) {
            $id = app(BranchContext::class)->id();
            if ($id === null) {
                return;
            }

            $builder->where($builder->getModel()->getTable().'.branch_id', $id);
        });

        static::creating(function ($model) {
            if (! empty($model->branch_id)) {
                return;
            }

            $id = app(BranchContext::class)->id();
            $model->branch_id = $id ?: Branch::defaultId();
        });
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function scopeForBranch(Builder $query, ?int $branchId): Builder
    {
        if ($branchId === null) {
            return $query;
        }

        return $query->where($this->getTable().'.branch_id', $branchId);
    }

    public function scopeWithoutBranchScope(Builder $query): Builder
    {
        return $query->withoutGlobalScope('branch');
    }
}
