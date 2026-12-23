<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class Serial
{
    public static function next(string $table, string $column, string $prefix, int $width = 4): string
    {
        $last = DB::table($table)->where($column, 'like', $prefix.'%')->orderByDesc('id')->value($column);
        $n = 1;

        if (is_string($last) && preg_match('/(\d+)$/', $last, $m)) {
            $n = ((int) $m[1]) + 1;
        }

        return $prefix.str_pad((string) $n, $width, '0', STR_PAD_LEFT);
    }
}
