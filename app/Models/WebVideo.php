<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;

class WebVideo extends Model
{
    use BelongsToSchool;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['position' => 'integer'];
    }

    /** YouTube video id from any common link form (watch?v=, youtu.be/, embed/, shorts/). */
    public function youtubeId(): ?string
    {
        if (preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/))([A-Za-z0-9_-]{11})~', $this->url, $m)) {
            return $m[1];
        }

        return null;
    }
}
