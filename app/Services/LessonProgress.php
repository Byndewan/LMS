<?php

namespace App\Services;

use App\Models\CourseLecture;
use App\Models\LectureChecklist;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Time on a lesson, measured by the server (F2/F3 anti-manipulation).
 *
 * The lesson page reports every few seconds while it is visible (and the video plays).
 * Each report is credited with the real time since the learner's previous report on any
 * lesson, at most max_ping_credit seconds, so sending reports faster, or from several
 * tabs, does not make time pass faster. A lesson can only be completed once
 * seconds_spent reaches CourseLecture::requiredSeconds().
 */
class LessonProgress
{
    public static function row(User $user, CourseLecture $lecture): LectureChecklist
    {
        return LectureChecklist::firstOrCreate(
            ['user_id' => $user->id, 'lecture_id' => $lecture->id],
            ['status' => 0, 'seconds_spent' => 0]
        );
    }

    /** Record a report; returns the progress after crediting it. */
    public static function ping(User $user, CourseLecture $lecture): array
    {
        self::row($user, $lecture);

        return DB::transaction(function () use ($user, $lecture) {
            $row = LectureChecklist::where('user_id', $user->id)->where('lecture_id', $lecture->id)->lockForUpdate()->first();
            $now = now();
            $cap = (int) config('gamification.lesson.max_ping_credit');

            // The first report only starts the clock; a report long after the previous one
            // (tab hidden, video paused) starts a new stretch without credit.
            $credit = 0;
            if ($row->last_ping_at && $now->getTimestamp() - $row->last_ping_at->getTimestamp() <= $cap * 2) {
                // One clock per learner: time since the latest report on ANY lesson.
                $lastAny = LectureChecklist::where('user_id', $user->id)->max('last_ping_at');
                $credit = (int) min($cap, max(0, $now->getTimestamp() - strtotime($lastAny)));
            }

            if ((int) $row->status !== 1) {
                $row->seconds_spent = (int) $row->seconds_spent + $credit;
            }
            $row->last_ping_at = $now;
            $row->save();

            return self::state($row, $lecture);
        });
    }

    public static function state(LectureChecklist $row, CourseLecture $lecture): array
    {
        $required = $lecture->requiredSeconds();

        return [
            'done' => (int) $row->status === 1,
            'seconds' => (int) $row->seconds_spent,
            'required' => $required,
            'ready' => (int) $row->status === 1 || (int) $row->seconds_spent >= $required,
        ];
    }

    /**
     * Mark the lesson done if enough time was recorded. Returns
     * ['ok' => bool, 'already' => bool, 'state' => array].
     */
    public static function complete(User $user, CourseLecture $lecture): array
    {
        self::row($user, $lecture);

        return DB::transaction(function () use ($user, $lecture) {
            $row = LectureChecklist::where('user_id', $user->id)->where('lecture_id', $lecture->id)->lockForUpdate()->first();
            $state = self::state($row, $lecture);

            if ($state['done']) {
                return ['ok' => true, 'already' => true, 'state' => $state];
            }
            if (! $state['ready']) {
                return ['ok' => false, 'already' => false, 'state' => $state];
            }

            $row->forceFill(['status' => 1, 'completed_at' => now()])->save();

            return ['ok' => true, 'already' => false, 'state' => self::state($row, $lecture)];
        });
    }
}
