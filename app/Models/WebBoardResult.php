<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;

class WebBoardResult extends Model
{
    use BelongsToSchool;

    protected $guarded = [];

    protected function casts(): array
    {
        return collect(['year', 'examinees', 'passed', 'a_plus', 'a', 'a_minus', 'b', 'c', 'd', 'f'])->mapWithKeys(fn ($c) => [$c => 'integer'])->all();
    }

    public function passRate(): string
    {
        return $this->examinees > 0 ? rtrim(rtrim(number_format($this->passed * 100 / $this->examinees, 2), '0'), '.').'%' : '—';
    }
}
