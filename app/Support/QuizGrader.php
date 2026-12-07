<?php

namespace App\Support;

use App\Models\Quiz;
use Illuminate\Support\Collection;

/**
 * Server-side quiz grading (K12/K13), shared by the old quiz page and the new player (F4).
 *  - multiple choice: exact match with the correct answer;
 *  - essay: share of the model answer's words found in the answer
 *    (>= 80% full mark, >= 40% half mark).
 */
class QuizGrader
{
    public const TYPE_ORDER = ['pg_text', 'pg_audio', 'essay_text', 'essay_audio'];

    public static function isEssay(Quiz $q): bool
    {
        return str_starts_with((string) $q->type, 'essay');
    }

    /** Points for one answer: 1, 0.5 or 0. */
    public static function points(Quiz $q, ?string $given): float
    {
        $given = trim((string) $given);
        $expected = trim((string) $q->correct_answer);

        if (self::isEssay($q)) {
            $similarity = self::similarity($given, $expected);

            return $similarity >= 0.8 ? 1.0 : ($similarity >= 0.4 ? 0.5 : 0.0);
        }

        return $given !== '' && $given === $expected ? 1.0 : 0.0;
    }

    /**
     * Instant feedback for the player. Multiple choice reveals the right answer (the first
     * answer is already locked); essays are only marked at the end, so nothing is revealed.
     */
    public static function feedback(Quiz $q, ?string $given): array
    {
        if (self::isEssay($q)) {
            return ['type' => 'essay', 'saved' => true];
        }
        $points = self::points($q, $given);

        return [
            'type' => 'choice',
            'correct' => $points >= 1,
            'answer' => (string) $q->correct_answer,
        ];
    }

    /**
     * @param  Collection<int, Quiz>  $questions
     * @param  array<int|string, string|null>  $answers  keyed by question id
     */
    public static function grade(Collection $questions, array $answers): array
    {
        $correct = 0.0;
        $wrong = 0;
        $correctData = [];
        $wrongData = [];

        foreach ($questions as $q) {
            $given = trim((string) ($answers[$q->id] ?? $answers[(string) $q->id] ?? ''));
            $points = self::points($q, $given);
            $row = ['question' => $q->question, 'selected' => $given, 'correct' => trim((string) $q->correct_answer)];

            if ($points >= 1) {
                $correct += 1;
                $correctData[] = $row;
            } elseif ($points > 0) {
                $correct += $points;
                $correctData[] = $row + ['partial' => true];
            } else {
                $wrong++;
                $wrongData[] = $row;
            }
        }

        $total = max(1, $questions->count());

        return [
            'correct' => $correct,
            'wrong' => $wrong,
            'score' => (int) round($correct / $total * 100),
            'correct_data' => $correctData,
            'wrong_data' => $wrongData,
        ];
    }

    /** Fraction of the expected answer's words found in the given answer. */
    public static function similarity(string $given, string $expected): float
    {
        $expectedWords = preg_split('/\s+/u', mb_strtolower($expected), -1, PREG_SPLIT_NO_EMPTY);
        if (! $expectedWords) {
            return 0.0;
        }
        $givenWords = preg_split('/\s+/u', mb_strtolower($given), -1, PREG_SPLIT_NO_EMPTY);

        $matches = count(array_filter($expectedWords, fn ($w) => in_array($w, $givenWords, true)));

        return $matches / count($expectedWords);
    }
}
