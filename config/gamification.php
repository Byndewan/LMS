<?php

/*
| Learning path and gamification rules (docs/RENCANA-FULL-DINAMIS.md, F2/F3).
| XP is only ever awarded by the server (App\Services\Gamification), once per source.
*/

return [
    // Learners' "day" (streaks, daily goal, daily cap, leaderboard week).
    'timezone' => 'Asia/Jakarta',

    'xp' => [
        'lesson' => 10,        // lesson done
        'unit_quiz' => 20,     // unit quiz passed
        'final_quiz' => 20,    // final course quiz passed
        'perfect_bonus' => 10, // 100% on the first attempt of a quiz
        'course' => 50,        // every lesson and quiz of the course done
    ],

    // Most XP one learner can earn per day; anything above is recorded with 0 XP.
    'daily_xp_cap' => 300,

    'daily_goals' => [10, 20, 30, 50],

    'lesson' => [
        // The page reports every ping_interval seconds; each report is credited with
        // the real time since the previous one, at most max_ping_credit seconds.
        'ping_interval' => 10,
        'max_ping_credit' => 15,
        // Video lessons: share of duration_seconds that must be watched; without a duration,
        // min_seconds_video. Text lessons: min_seconds_text. Never more than max_required_seconds.
        'watch_ratio' => 0.8,
        'min_seconds_video' => 30,
        'min_seconds_text' => 10,
        'max_required_seconds' => 900,
    ],

    'leaderboard_size' => 10,

    // Admin "XP monitor": a week is flagged when a learner hit the daily cap on this many
    // days, or earned more than burst_events events within one hour.
    'monitor' => [
        'cap_days' => 2,
        'burst_events' => 20,
    ],
];
