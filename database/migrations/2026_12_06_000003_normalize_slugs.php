<?php

use App\Support\Slug;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Slugs used to be made with strtolower(str_replace(' ', '-', ...)), which kept
 * ":", "&", "?" and "!" ("beginner?s-guide" even breaks the URL). Rebuild every
 * slug that is not plain [a-z0-9-] with the same helper the controllers use now.
 */
return new class extends Migration
{
    private const TABLES = [
        ['courses', 'course_name_slug', 'course_name'],
        ['categories', 'category_slug', 'category_name'],
        ['sub_categories', 'subcategory_slug', 'subcategory_name'],
        ['blog_categories', 'category_slug', 'category_name'],
        ['blog_posts', 'post_slug', 'post_title'],
    ];

    public function up(): void
    {
        foreach (self::TABLES as [$table, $slugColumn, $sourceColumn]) {
            DB::table($table)->orderBy('id')->get(['id', $slugColumn, $sourceColumn])
                ->each(function ($row) use ($table, $slugColumn, $sourceColumn) {
                    $current = (string) $row->{$slugColumn};
                    if ($current !== '' && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $current)) {
                        return;
                    }
                    DB::table($table)->where('id', $row->id)->update([
                        $slugColumn => Slug::unique($table, $slugColumn, $row->{$sourceColumn} ?: $current, $row->id),
                    ]);
                });
        }
    }

    public function down(): void
    {
        // Old slugs were malformed; nothing to restore.
    }
};
