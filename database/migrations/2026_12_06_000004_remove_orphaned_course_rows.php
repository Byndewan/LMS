<?php

use App\Support\Uploads;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The old DeleteCourse only removed the course row, leaving its sections,
 * lectures (and video files) and goals behind. Remove those leftovers.
 */
return new class extends Migration
{
    public function up(): void
    {
        $courseIds = DB::table('courses')->pluck('id');

        $orphanSections = DB::table('course_sections')->whereNotIn('course_id', $courseIds)->pluck('id');
        $orphanLectures = DB::table('course_lectures')
            ->where(fn ($q) => $q->whereIn('section_id', $orphanSections)->orWhereNotIn('course_id', $courseIds))
            ->get(['id', 'video']);

        foreach ($orphanLectures as $lecture) {
            Uploads::delete($lecture->video);
        }

        DB::table('lecture_checklists')->whereIn('lecture_id', $orphanLectures->pluck('id'))->delete();
        DB::table('course_lectures')->whereIn('id', $orphanLectures->pluck('id'))->delete();
        DB::table('course_sections')->whereIn('id', $orphanSections)->delete();
        DB::table('course_goals')->whereNotIn('course_id', $courseIds)->delete();
        DB::table('wishlists')->whereNotIn('course_id', $courseIds)->delete();
    }

    public function down(): void
    {
        // Deleted leftovers belonged to courses that no longer exist.
    }
};
