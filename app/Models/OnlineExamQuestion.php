<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OnlineExamQuestion extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['mark' => 'float'];
    }

    public function onlineExam(): BelongsTo
    {
        return $this->belongsTo(OnlineExam::class);
    }

    /** @return list<int> */
    public function correctOptions(): array
    {
        return array_values(array_filter(array_map('intval', explode(',', (string) $this->answer))));
    }

    /** @return list<array{n: int, text: string}> */
    public function options(): array
    {
        $options = [];
        foreach ([1 => 'option_1', 2 => 'option_2', 3 => 'option_3', 4 => 'option_4'] as $n => $field) {
            $text = trim((string) $this->{$field});
            if ($text !== '') {
                $options[] = ['n' => $n, 'text' => $text];
            }
        }

        return $options;
    }
}
