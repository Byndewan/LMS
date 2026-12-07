<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseLecture;
use App\Models\LectureChecklist;
use App\Models\Order;
use App\Models\Question;
use App\Models\User;
use App\Services\Gamification;
use App\Services\LearningPath;
use App\Services\LessonProgress;
use App\Support\CourseAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Student learning area (F2): dashboard with the learning path, course path, lesson player.
 */
class LearnController extends Controller
{
    /** Courses the learner owns (confirmed payment), most recently bought first. */
    public static function ownedCourses(User $user)
    {
        $ids = Order::where('user_id', $user->id)
            ->whereHas('payment', fn ($q) => $q->where('status', 'confirm'))
            ->orderByDesc('id')->pluck('course_id')->unique()->values();

        return Course::with('category:id,category_name', 'user:id,name')
            ->whereIn('id', $ids)->get()
            ->sortBy(fn ($c) => $ids->search($c->id))->values();
    }

    /** Course the learner worked on last (latest lesson activity), else the newest purchase. */
    private function lastCourse(User $user, $courses): ?Course
    {
        $lastLecture = LectureChecklist::where('user_id', $user->id)
            ->orderByDesc('updated_at')->value('lecture_id');
        $courseId = $lastLecture ? CourseLecture::whereKey($lastLecture)->value('course_id') : null;

        return $courses->firstWhere('id', $courseId) ?? $courses->first();
    }

    /** Right-hand panel data shared by the student pages. */
    public static function panel(User $user, ?Course $course = null): array
    {
        $board = Gamification::leaderboard($user);

        return [
            'stats' => Gamification::summary($user),
            'board' => $board,
            'panelCourse' => $course,
        ];
    }

    public function dashboard(Request $request)
    {
        $user = Auth::user();
        $courses = self::ownedCourses($user);

        $course = $request->filled('course')
            ? $courses->firstWhere('id', (int) $request->query('course'))
            : $this->lastCourse($user, $courses);

        $path = $course ? LearningPath::for($course, $user) : null;

        return view('learn.dashboard', compact('courses', 'course', 'path') + self::panel($user, $course));
    }

    /** route('course.view'): the path of one course (also for admins/instructors previewing it). */
    public function course($course_id)
    {
        $user = Auth::user();
        $course = Course::with('category:id,category_name', 'user:id,name')->findOrFail($course_id);
        abort_unless(CourseAccess::canView($user, $course), 403);

        $courses = self::ownedCourses($user);
        $path = LearningPath::for($course, $user);

        return view('learn.dashboard', compact('courses', 'course', 'path') + self::panel($user, $course));
    }

    private function lessonFor($id): array
    {
        $lecture = CourseLecture::with('section')->findOrFail($id);
        $course = Course::findOrFail($lecture->course_id);
        abort_unless(CourseAccess::canView(Auth::user(), $course), 403);

        return [$lecture, $course, LearningPath::for($course, Auth::user())];
    }

    public function lesson($id)
    {
        [$lecture, $course, $path] = $this->lessonFor($id);
        $user = Auth::user();

        if (! $path->canOpenLesson($lecture->id)) {
            return redirect()->route('course.view', $course->id)->with([
                'message' => 'Selesaikan pelajaran sebelumnya dulu untuk membuka pelajaran ini.',
                'alert-type' => 'warning',
            ]);
        }

        // Opening the lesson starts the server-side clock.
        $progress = LessonProgress::ping($user, $lecture);

        $unit = $path->units->first(fn ($u) => $u['section']->id === $lecture->section_id);
        $position = $unit ? $unit['lessons']->search(fn ($l) => $l['lecture']->id === $lecture->id) : 0;
        $next = $path->nextAfter('lesson', $lecture->id);

        $questions = Question::with(['user:id,name,photo,role'])
            ->where('course_id', $course->id)->where('user_id', $user->id)->whereNull('parent_id')
            ->latest()->limit(10)->get();
        $replies = Question::with('user:id,name,photo,role')->whereIn('parent_id', $questions->pluck('id'))
            ->orderBy('id')->get()->groupBy('parent_id');

        return view('learn.lesson', compact('lecture', 'course', 'path', 'unit', 'position', 'next', 'progress', 'questions', 'replies'));
    }

    public function ping($id)
    {
        [$lecture, , $path] = $this->lessonFor($id);
        abort_unless($path->canOpenLesson($lecture->id), 403);

        return response()->json(LessonProgress::ping(Auth::user(), $lecture));
    }

    public function complete($id)
    {
        [$lecture, $course, $path] = $this->lessonFor($id);
        $user = Auth::user();
        abort_unless($path->canOpenLesson($lecture->id), 403);

        $result = LessonProgress::complete($user, $lecture);
        if (! $result['ok']) {
            $left = max(0, $result['state']['required'] - $result['state']['seconds']);

            return response()->json([
                'error' => "Pelajari dulu materinya. Tombol aktif sekitar {$left} detik lagi.",
                'state' => $result['state'],
            ], 422);
        }

        $awards = [];
        if (! $result['already']) {
            $awards[] = Gamification::award($user, 'lesson', $lecture->id, (int) config('gamification.xp.lesson'));
            $path = LearningPath::for($course, $user);
            if ($done = $path->awardCompletionIfDone()) {
                $awards[] = $done;
            }
        }

        $next = $path->nextAfter('lesson', $lecture->id);

        return response()->json([
            'success' => true,
            'xp' => array_sum(array_column($awards, 'xp')),
            'badges' => array_merge(...array_map(fn ($a) => $a['badges'], $awards ?: [['badges' => []]])),
            'stats' => Gamification::summary($user->fresh()),
            'next' => $next ? ['url' => $next['url'], 'type' => $next['type']] : null,
            'path_url' => route('course.view', $course->id),
            'course_complete' => $path->isComplete(),
        ]);
    }
}
