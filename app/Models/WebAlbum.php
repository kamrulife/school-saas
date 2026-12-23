<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use App\Models\Concerns\HasWebSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WebAlbum extends Model
{
    use BelongsToSchool;

    use HasWebSlug;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['position' => 'integer'];
    }

    public function photos(): HasMany
    {
        return $this->hasMany(WebPhoto::class)->orderBy('position')->orderBy('id');
    }
}
