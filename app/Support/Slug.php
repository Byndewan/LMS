<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * URL slugs: Str::slug() (drops ":" "?" etc.) plus a numeric suffix when the
 * slug is already taken in that table ("english-course", "english-course-2").
 */
class Slug
{
    public static function unique(string $table, string $column, ?string $text, $ignoreId = null): string
    {
        $base = Str::slug((string) $text) ?: 'item';
        $slug = $base;
        $i = 2;

        while (DB::table($table)
            ->where($column, $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
