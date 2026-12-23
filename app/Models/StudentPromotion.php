<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;

class StudentPromotion extends Model
{
    use BelongsToBranch, BelongsToSchool;

    protected $guarded = [];
}
