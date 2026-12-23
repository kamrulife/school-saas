<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use App\Models\Concerns\HasWebSlug;
use Illuminate\Database\Eloquent\Model;

class WebEvent extends Model
{
    use BelongsToSchool;

    use HasWebSlug;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['event_date' => 'date:Y-m-d'];
    }
}
