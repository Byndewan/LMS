<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Old quiz rows stored options JSON-encoded twice ("\"[\\\"a\\\",\\\"b\\\"]\"") and
 * audio_path as a full URL with the dev host (http://127.0.0.1:8000/quizzes_audio/x.mp3).
 * Store options as a plain JSON array and audio_path as "quizzes_audio/x.mp3".
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('quizzes')->orderBy('id')->lazyById()->each(function ($row) {
            $changes = [];

            if ($row->options !== null) {
                $decoded = json_decode($row->options, true);
                if (is_string($decoded)) {
                    $decoded = json_decode($decoded, true);
                }
                $normalized = is_array($decoded) ? json_encode(array_values($decoded)) : null;
                if ($normalized !== $row->options) {
                    $changes['options'] = $normalized;
                }
            }

            if ($row->audio_path && ! str_starts_with($row->audio_path, 'quizzes_audio/')) {
                $path = parse_url($row->audio_path, PHP_URL_PATH) ?: $row->audio_path;
                $changes['audio_path'] = 'quizzes_audio/'.basename($path);
            }

            if ($changes) {
                DB::table('quizzes')->where('id', $row->id)->update($changes);
            }
        });
    }

    public function down(): void
    {
        // Data clean-up only; the new format is read correctly by all code.
    }
};
