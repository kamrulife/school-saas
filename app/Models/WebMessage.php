<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use App\Models\Concerns\HasWebSlug;
use Illuminate\Database\Eloquent\Model;

class WebMessage extends Model
{
    use BelongsToSchool;

    use HasWebSlug;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['show_on_home' => 'boolean', 'position' => 'integer'];
    }

    protected function slugSource(): string
    {
        return 'heading';
    }
}
