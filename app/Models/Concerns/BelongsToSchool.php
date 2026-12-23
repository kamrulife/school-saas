<?php

namespace App\Models\Concerns;

use App\Models\School;
use App\Services\SchoolContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToSchool
{
    public static function bootBelongsToSchool(): void
    {
        static::addGlobalScope('school', function (Builder $builder) {
            $ctx = app(SchoolContext::class);
            if ($ctx->isPlatform() || $ctx->id() === null) {
                return;
            }

            $builder->where($builder->getModel()->getTable().'.school_id', $ctx->id());
        });

        static::creating(function ($model) {
            if (! empty($model->school_id)) {
                return;
            }

            $id = app(SchoolContext::class)->id();
            if ($id) {
                $model->school_id = $id;
            }
        });
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function scopeForSchool(Builder $query, ?int $schoolId): Builder
    {
        if ($schoolId === null) {
            return $query;
        }

        return $query->where($this->getTable().'.school_id', $schoolId);
    }

    public function scopeWithoutSchoolScope(Builder $query): Builder
    {
        return $query->withoutGlobalScope('school');
    }
}
