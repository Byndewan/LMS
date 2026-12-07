<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\XpEvent;
use App\Services\Gamification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Admin "XP monitor" (F3): this week's earners with simple warning signs, the events
 * behind a learner's XP, and revoking them (the leaderboard updates at once).
 */
class XpMonitorController extends Controller
{
    public function index()
    {
        $start = Gamification::weekStart()->toDateString();
        $cap = (int) config('gamification.daily_xp_cap');

        $rows = XpEvent::active()
            ->join('users', 'users.id', '=', 'xp_events.user_id')
            ->whereDate('awarded_on', '>=', $start)
            ->groupBy('xp_events.user_id', 'users.name', 'users.email')
            ->orderByDesc('week_xp')
            ->limit(100)
            ->get(['xp_events.user_id', 'users.name', 'users.email', DB::raw('SUM(xp) as week_xp'), DB::raw('COUNT(*) as events')]);

        $ids = $rows->pluck('user_id');

        // Days this week on which the learner reached the daily cap.
        $capDays = XpEvent::active()->whereIn('user_id', $ids)->whereDate('awarded_on', '>=', $start)
            ->groupBy('user_id', 'awarded_on')->havingRaw('SUM(xp) >= ?', [$cap])
            ->get(['user_id', 'awarded_on'])->countBy('user_id');

        // Most events in one clock hour.
        $burst = XpEvent::whereIn('user_id', $ids)->whereDate('awarded_on', '>=', $start)
            ->groupBy('user_id', DB::raw('DATE_FORMAT(created_at, "%Y-%m-%d %H")'))
            ->get(['user_id', DB::raw('COUNT(*) as n')])
            ->groupBy('user_id')->map(fn ($g) => (int) $g->max('n'));

        $rows->each(function ($row) use ($capDays, $burst) {
            $row->cap_days = (int) ($capDays[$row->user_id] ?? 0);
            $row->burst = (int) ($burst[$row->user_id] ?? 0);
            $row->flagged = $row->cap_days >= config('gamification.monitor.cap_days')
                || $row->burst > config('gamification.monitor.burst_events');
        });

        return view('admin.backend.xp.index', [
            'rows' => $rows,
            'weekStart' => Gamification::weekStart(),
            'cap' => $cap,
        ]);
    }

    public function user($id)
    {
        $user = User::findOrFail($id);
        $events = XpEvent::where('user_id', $user->id)->latest('id')->paginate(50);

        return view('admin.backend.xp.user', compact('user', 'events'));
    }

    public function revoke($id)
    {
        $event = XpEvent::findOrFail($id);
        Gamification::revoke($event, Auth::user());

        return back()->with(['message' => 'XP dibatalkan.', 'alert-type' => 'success']);
    }

    /** Revoke all of a learner's XP this week. */
    public function revokeWeek($userId)
    {
        $user = User::findOrFail($userId);
        XpEvent::active()->where('user_id', $user->id)
            ->whereDate('awarded_on', '>=', Gamification::weekStart()->toDateString())
            ->get()->each(fn ($e) => Gamification::revoke($e, Auth::user()));

        return back()->with(['message' => 'Semua XP minggu ini untuk '.$user->name.' dibatalkan.', 'alert-type' => 'success']);
    }
}
