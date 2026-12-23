<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;

class SeoPage extends Model
{
    use BelongsToSchool;

    protected $guarded = [];
}
