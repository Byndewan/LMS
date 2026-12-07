<?php

namespace App\Services;

use App\Models\Badge;
use App\Models\User;
use App\Models\XpEvent;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * XP, streaks, daily goal, badges and the weekly leaderboard (F3).
 *
 * Anti-manipulation rules (docs/RENCANA-FULL-DINAMIS.md):
 *  - XP amounts come from config/gamification.php, never from the request;
 *  - each source (lesson, unit quiz, course...) pays once: unique key on xp_events;
 *  - at most daily_xp_cap XP per learner per day;
 *  - only students earn XP (admins and instructors preview courses for free);
 *  - admins can revoke events (XP monitor), which recomputes the learner's total.
 */
class Gamification
{
    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(config('gamification.timezone'));
    }

    public static function today(): CarbonImmutable
    {
        return self::now()->startOfDay();
    }

    public static function weekStart(): CarbonImmutable
    {
        return self::today()->startOfWeek(CarbonImmutable::MONDAY);
    }

    public static function earnsXp(User $user): bool
    {
        return $user->role === 'user';
    }

    /**
     * Award XP for a source. Returns what happened, for the "+10 XP" toast:
     * ['xp' => granted, 'total' => xp_total, 'streak' => days, 'badges' => [names], 'capped' => bool].
     */
    public static function award(User $user, string $sourceType, int $sourceId, int $xp): array
    {
        $none = ['xp' => 0, 'total' => (int) $user->xp_total, 'streak' => self::streak($user), 'badges' => [], 'capped' => false];

        if (! self::earnsXp($user) || $xp <= 0) {
            return $none;
        }

        try {
            return DB::transaction(function () use ($user, $sourceType, $sourceId, $xp) {
                // Serialise awards per learner (daily cap and streak are read-modify-write).
                $locked = User::whereKey($user->id)->lockForUpdate()->first();
                $today = self::today();

                if (XpEvent::where('user_id', $locked->id)->where('source_type', $sourceType)->where('source_id', $sourceId)->exists()) {
                    return ['xp' => 0, 'total' => (int) $locked->xp_total, 'streak' => self::streak($locked), 'badges' => [], 'capped' => false];
                }

                $earnedToday = (int) XpEvent::active()->where('user_id', $locked->id)->whereDate('awarded_on', $today->toDateString())->sum('xp');
                $granted = max(0, min($xp, (int) config('gamification.daily_xp_cap') - $earnedToday));

                XpEvent::create([
                    'user_id' => $locked->id,
                    'source_type' => $sourceType,
                    'source_id' => $sourceId,
                    'xp' => $granted,
                    'awarded_on' => $today->toDateString(),
                ]);

                // Streak: first activity of the day continues yesterday's run or starts a new one.
                $last = $locked->last_activity_date ? CarbonImmutable::parse($locked->last_activity_date->toDateString(), config('gamification.timezone')) : null;
                $streak = (int) $locked->current_streak;
                if (! $last || $last->lt($today)) {
                    $streak = $last && $last->eq($today->subDay()) ? $streak + 1 : 1;
                }

                $locked->forceFill([
                    'xp_total' => (int) $locked->xp_total + $granted,
                    'current_streak' => $streak,
                    'longest_streak' => max((int) $locked->longest_streak, $streak),
                    'last_activity_date' => $today->toDateString(),
                ])->save();

                $badges = self::checkBadges($locked, $sourceType);

                $user->setRawAttributes($locked->getAttributes(), true);

                return [
                    'xp' => $granted,
                    'total' => (int) $locked->xp_total,
                    'streak' => $streak,
                    'badges' => $badges,
                    'capped' => $granted < $xp,
                ];
            });
        } catch (QueryException $e) {
            // A parallel request recorded the same source first (unique key): nothing more to pay.
            if (str_contains($e->getMessage(), 'Duplicate') || $e->getCode() === '23000') {
                return $none;
            }
            throw $e;
        }
    }

    /** Badge for a perfect quiz (the caller decides when a score counts). */
    public static function grantBadge(User $user, string $code): ?string
    {
        if (! self::earnsXp($user)) {
            return null;
        }
        $badge = Badge::where('code', $code)->first();
        if (! $badge) {
            return null;
        }
        $inserted = DB::table('user_badges')->insertOrIgnore([
            'user_id' => $user->id, 'badge_id' => $badge->id, 'awarded_at' => now(),
        ]);

        return $inserted ? $badge->name : null;
    }

    /** @return string[] names of newly earned badges */
    private static function checkBadges(User $user, string $sourceType): array
    {
        $codes = [];
        $codes[] = match ($sourceType) {
            'lesson' => 'first_lesson',
            'unit_quiz' => 'first_unit',
            'course' => 'first_course',
            default => null,
        };
        foreach ([3, 7, 30] as $days) {
            if ($user->current_streak >= $days) {
                $codes[] = 'streak_'.$days;
            }
        }
        foreach ([500, 2000] as $xp) {
            if ($user->xp_total >= $xp) {
                $codes[] = 'xp_'.$xp;
            }
        }

        $new = [];
        foreach (array_filter($codes) as $code) {
            if ($name = self::grantBadge($user, $code)) {
                $new[] = $name;
            }
        }

        return $new;
    }

    /** Streak to show: 0 once a whole day was missed. */
    public static function streak(User $user): int
    {
        if (! $user->last_activity_date || ! $user->current_streak) {
            return 0;
        }
        $last = CarbonImmutable::parse($user->last_activity_date->toDateString(), config('gamification.timezone'));

        return $last->gte(self::today()->subDay()) ? (int) $user->current_streak : 0;
    }

    public static function activeToday(User $user): bool
    {
        return $user->last_activity_date && $user->last_activity_date->toDateString() === self::today()->toDateString();
    }

    public static function xpToday(User $user): int
    {
        return (int) XpEvent::active()->where('user_id', $user->id)->whereDate('awarded_on', self::today()->toDateString())->sum('xp');
    }

    public static function xpThisWeek(User $user): int
    {
        return (int) XpEvent::active()->where('user_id', $user->id)->whereDate('awarded_on', '>=', self::weekStart()->toDateString())->sum('xp');
    }

    /**
     * This week's ranking: XP earned since Monday (Asia/Jakarta), students only,
     * without learners who chose to hide. Ties: whoever reached the score first.
     *
     * @return array{rows: Collection, me: ?object, week_start: CarbonImmutable, week_end: CarbonImmutable}
     */
    public static function leaderboard(?User $me = null): array
    {
        $start = self::weekStart();

        $ranked = XpEvent::active()
            ->join('users', 'users.id', '=', 'xp_events.user_id')
            ->where('users.role', 'user')
            ->where('users.leaderboard_hidden', false)
            ->whereDate('xp_events.awarded_on', '>=', $start->toDateString())
            ->groupBy('xp_events.user_id', 'users.name', 'users.photo', 'users.role')
            ->havingRaw('SUM(xp_events.xp) > 0')
            ->orderByDesc('week_xp')->orderBy('last_at')
            ->get([
                'xp_events.user_id', 'users.name', 'users.photo', 'users.role',
                DB::raw('SUM(xp_events.xp) as week_xp'), DB::raw('MAX(xp_events.created_at) as last_at'),
            ])
            ->values()
            ->map(function ($row, $i) use ($me) {
                $row->rank = $i + 1;
                $row->is_me = $me && (int) $row->user_id === (int) $me->id;
                $row->user = (new User)->forceFill(['id' => $row->user_id, 'name' => $row->name, 'photo' => $row->photo, 'role' => $row->role]);

                return $row;
            });

        return [
            'rows' => $ranked->take((int) config('gamification.leaderboard_size')),
            'me' => $me ? $ranked->firstWhere('is_me', true) : null,
            'total' => $ranked->count(),
            'week_start' => $start,
            'week_end' => $start->addDays(6),
        ];
    }

    /** Admin action: take back an event and recompute the learner's total. */
    public static function revoke(XpEvent $event, User $admin): void
    {
        DB::transaction(function () use ($event, $admin) {
            $user = User::whereKey($event->user_id)->lockForUpdate()->first();
            if (! $event->revoked_at) {
                $event->forceFill(['revoked_at' => now(), 'revoked_by' => $admin->id])->save();
            }
            $user?->forceFill(['xp_total' => (int) XpEvent::active()->where('user_id', $user->id)->sum('xp')])->save();
        });
    }

    /** Everything the student panels show. */
    public static function summary(User $user): array
    {
        return [
            'xp_total' => (int) $user->xp_total,
            'streak' => self::streak($user),
            'active_today' => self::activeToday($user),
            'xp_today' => self::xpToday($user),
            'daily_goal' => (int) ($user->daily_goal_xp ?: 20),
        ];
    }
}
