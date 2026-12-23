<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;

class Visitor extends Model
{
    use BelongsToBranch, BelongsToSchool;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['visited_on' => 'date:Y-m-d'];
    }
}
