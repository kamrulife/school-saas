<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;

class Theme2Item extends Model
{
    use BelongsToSchool;

    protected $table = 'theme2_items';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'new_tab' => 'boolean',
            'show_on_home' => 'boolean',
            'position' => 'integer',
        ];
    }
}
