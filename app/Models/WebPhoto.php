<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebPhoto extends Model
{
    use BelongsToSchool;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['position' => 'integer'];
    }

    public function album(): BelongsTo
    {
        return $this->belongsTo(WebAlbum::class, 'web_album_id');
    }
}
