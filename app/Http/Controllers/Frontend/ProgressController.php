<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Badge;
use App\Services\Gamification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/** Leaderboard, daily goal and badges (F3). */
class ProgressController extends Controller
{
    public function leaderboard()
    {
        $user = Auth::user();

        return view('learn.leaderboard', LearnController::panel($user) + [
            'xpWeek' => Gamification::xpThisWeek($user),
        ]);
    }

    public function goals()
    {
        $user = Auth::user();
        $earned = $user->badges()->get()->keyBy('id');
        $badges = Badge::orderBy('sort_order')->get()->map(function ($b) use ($earned) {
            $b->earned_at = $earned->get($b->id)?->pivot->awarded_at;

            return $b;
        });
        $events = $user->xpEvents()->latest('id')->limit(15)->get();

        return view('learn.goals', LearnController::panel($user) + compact('badges', 'events') + [
            'goals' => config('gamification.daily_goals'),
            'longest' => (int) $user->longest_streak,
        ]);
    }

    public function updateGoals(Request $request)
    {
        $data = $request->validate([
            'daily_goal_xp' => ['required', 'integer', Rule::in(config('gamification.daily_goals'))],
            'leaderboard_hidden' => ['nullable', 'boolean'],
        ]);

        Auth::user()->forceFill([
            'daily_goal_xp' => (int) $data['daily_goal_xp'],
            'leaderboard_hidden' => $request->boolean('leaderboard_hidden'),
        ])->save();

        return back()->with(['message' => 'Pengaturan target disimpan.', 'alert-type' => 'success']);
    }
}
