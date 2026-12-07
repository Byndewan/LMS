<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The old inline /quiz/result/store route saved the values into the wrong columns:
 *   correct_answers <- score, wrong_answers <- correct, score <- wrong.
 * Rotate every row written before this fix back into place. Results written by the
 * new QuizController already use the right columns, and they do not exist yet when
 * this migration runs (it ships in the same release).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('quiz_results')->orderBy('id')->lazyById()->each(function ($row) {
            DB::table('quiz_results')->where('id', $row->id)->update([
                'correct_answers' => $row->wrong_answers,
                'wrong_answers' => $row->score,
                'score' => (int) round((float) $row->correct_answers),
            ]);
        });
    }

    public function down(): void
    {
        DB::table('quiz_results')->orderBy('id')->lazyById()->each(function ($row) {
            DB::table('quiz_results')->where('id', $row->id)->update([
                'correct_answers' => $row->score,
                'wrong_answers' => $row->correct_answers,
                'score' => (int) round((float) $row->wrong_answers),
            ]);
        });
    }
};
