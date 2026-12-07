<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Learning path (docs/RENCANA-FULL-DINAMIS.md, F2):
 *  - sections are units and lectures are lessons, both with an explicit order;
 *  - a quiz question can belong to a unit (section_id) or to the course's final quiz (null);
 *  - per course: lessons in order or free order, and the unit-quiz pass mark;
 *  - lecture_checklists records the time the server saw a learner on a lesson,
 *    so a lesson only counts as done after enough real time (anti-manipulation, F3).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_sections', function (Blueprint $table) {
            $table->unsignedInteger('sort_order')->default(0)->after('section_title');
            $table->string('level', 50)->nullable()->after('sort_order');
        });

        Schema::table('course_lectures', function (Blueprint $table) {
            $table->unsignedInteger('sort_order')->default(0)->after('lecture_title');
            $table->unsignedInteger('duration_seconds')->nullable()->after('url');
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->boolean('sequential')->default(true)->after('status');
            $table->unsignedTinyInteger('pass_mark')->default(75)->after('sequential');
        });

        Schema::table('quizzes', function (Blueprint $table) {
            $table->foreignId('section_id')->nullable()->after('course_id')
                ->constrained('course_sections')->nullOnDelete();
        });

        Schema::table('quiz_results', function (Blueprint $table) {
            $table->foreignId('section_id')->nullable()->after('course_id')
                ->constrained('course_sections')->cascadeOnDelete();
        });

        // One row per learner and lesson.
        $dupes = DB::table('lecture_checklists')
            ->select('user_id', 'lecture_id', DB::raw('MAX(id) as keep_id'))
            ->groupBy('user_id', 'lecture_id')->havingRaw('COUNT(*) > 1')->get();
        foreach ($dupes as $d) {
            DB::table('lecture_checklists')->where('user_id', $d->user_id)->where('lecture_id', $d->lecture_id)
                ->where('id', '!=', $d->keep_id)->delete();
        }

        Schema::table('lecture_checklists', function (Blueprint $table) {
            $table->unsignedInteger('seconds_spent')->default(0)->after('status');
            $table->timestamp('last_ping_at')->nullable()->after('seconds_spent');
            $table->timestamp('completed_at')->nullable()->after('last_ping_at');
            $table->unique(['user_id', 'lecture_id']);
        });
        DB::table('lecture_checklists')->where('status', 1)->update(['completed_at' => DB::raw('COALESCE(updated_at, created_at, NOW())')]);

        // Keep today's order (by id) as the starting order.
        foreach (DB::table('course_sections')->orderBy('course_id')->orderBy('id')->get()->groupBy('course_id') as $sections) {
            foreach ($sections->values() as $i => $s) {
                DB::table('course_sections')->where('id', $s->id)->update(['sort_order' => $i + 1]);
            }
        }
        foreach (DB::table('course_lectures')->orderBy('section_id')->orderBy('id')->get()->groupBy('section_id') as $lectures) {
            foreach ($lectures->values() as $i => $l) {
                DB::table('course_lectures')->where('id', $l->id)->update(['sort_order' => $i + 1]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('lecture_checklists', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'lecture_id']);
            $table->dropColumn(['seconds_spent', 'last_ping_at', 'completed_at']);
        });
        Schema::table('quiz_results', fn (Blueprint $table) => $table->dropConstrainedForeignId('section_id'));
        Schema::table('quizzes', fn (Blueprint $table) => $table->dropConstrainedForeignId('section_id'));
        Schema::table('courses', fn (Blueprint $table) => $table->dropColumn(['sequential', 'pass_mark']));
        Schema::table('course_lectures', fn (Blueprint $table) => $table->dropColumn(['sort_order', 'duration_seconds']));
        Schema::table('course_sections', fn (Blueprint $table) => $table->dropColumn(['sort_order', 'level']));
    }
};
