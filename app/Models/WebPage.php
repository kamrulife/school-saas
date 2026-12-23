<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use App\Models\Concerns\HasWebSlug;
use Illuminate\Database\Eloquent\Model;

class WebPage extends Model
{
    use BelongsToSchool;

    use HasWebSlug;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'position' => 'integer'];
    }
}
