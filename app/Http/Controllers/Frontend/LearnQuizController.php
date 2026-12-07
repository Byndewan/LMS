<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseSection;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizResult;
use App\Services\Gamification;
use App\Services\LearningPath;
use App\Support\CourseAccess;
use App\Support\QuizGrader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Quiz player (F4): one question per screen with instant feedback.
 *
 *  - start:  creates an attempt holding the question list (no answer key is sent);
 *  - answer: grades ONE question and locks that first answer in the attempt;
 *  - submit: grades the locked answers on the server and stores the result.
 * The perfect-score bonus is only paid on the learner's first attempt of a quiz,
 * so retrying after seeing the feedback does not pay twice.
 */
class LearnQuizController extends Controller
{
    private function context($courseId, $sectionId = null): array
    {
        $course = Course::findOrFail($courseId);
        $user = Auth::user();
        abort_unless(CourseAccess::canView($user, $course), 403);

        $section = null;
        if ($sectionId !== null) {
            $section = CourseSection::where('course_id', $course->id)->findOrFail($sectionId);
        }

        return [$course, $section, LearningPath::for($course, $user)];
    }

    private function questions(Course $course, ?CourseSection $section)
    {
        return Quiz::where('course_id', $course->id)
            ->when($section, fn ($q) => $q->where('section_id', $section->id), fn ($q) => $q->whereNull('section_id'))
            ->get()
            ->sortBy(fn ($q) => [array_search($q->type, QuizGrader::TYPE_ORDER), $q->id])
            ->values();
    }

    public function show($course, $section = null)
    {
        [$course, $section, $path] = $this->context($course, $section);
        $count = $this->questions($course, $section)->count();
        abort_if($count === 0, 404);

        if (! $path->canTakeQuiz($section?->id)) {
            return redirect()->route('course.view', $course->id)->with([
                'message' => $section ? 'Selesaikan semua pelajaran unit ini dulu.' : 'Selesaikan semua unit dulu untuk membuka quiz akhir.',
                'alert-type' => 'warning',
            ]);
        }

        return view('learn.quiz', [
            'course' => $course,
            'section' => $section,
            'count' => $count,
            'passMark' => (int) ($course->pass_mark ?: 75),
            'best' => $path->units->first(fn ($u) => $u['section']->id === $section?->id)['quiz']['best'] ?? ($section ? null : ($path->finalQuiz['best'] ?? null)),
            'startUrl' => $section
                ? route('learn.quiz.start', ['course' => $course->id, 'section' => $section->id])
                : route('learn.quiz.start.final', ['course' => $course->id]),
            'pathUrl' => route('course.view', $course->id),
        ]);
    }

    public function start($course, $section = null)
    {
        [$course, $section, $path] = $this->context($course, $section);
        abort_unless($path->canTakeQuiz($section?->id), 403);

        $questions = $this->questions($course, $section);
        abort_if($questions->isEmpty(), 404);

        $attempt = QuizAttempt::create([
            'user_id' => Auth::id(),
            'course_id' => $course->id,
            'section_id' => $section?->id,
            'question_ids' => $questions->pluck('id')->all(),
            'answers' => [],
        ]);

        return response()->json([
            'attempt' => $attempt->id,
            'answer_url' => route('learn.quiz.answer', $attempt->id),
            'submit_url' => route('learn.quiz.submit', $attempt->id),
            'questions' => $questions->map(fn (Quiz $q) => [
                'id' => $q->id,
                'type' => $q->type,
                'question' => $q->question,
                'options' => $q->optionList(),
                'audio' => $q->audioUrl(),
            ]),
        ]);
    }

    public function answer(Request $request, $id)
    {
        $request->validate([
            'question_id' => ['required', 'integer'],
            'answer' => ['nullable', 'string', 'max:2000'],
        ]);

        $result = DB::transaction(function () use ($request, $id) {
            $attempt = QuizAttempt::where('user_id', Auth::id())->lockForUpdate()->findOrFail($id);
            abort_if($attempt->submitted_at, 409, 'Quiz ini sudah dikumpulkan.');

            $qid = (int) $request->question_id;
            abort_unless(in_array($qid, $attempt->question_ids, true), 422);
            $question = Quiz::findOrFail($qid);

            $answers = $attempt->answers ?? [];
            // The first answer is final.
            if (! array_key_exists((string) $qid, $answers)) {
                $answers[(string) $qid] = trim((string) $request->input('answer', ''));
                $attempt->answers = $answers;
                $attempt->save();
            }

            return QuizGrader::feedback($question, $answers[(string) $qid]);
        });

        return response()->json($result);
    }

    public function submit($id)
    {
        $user = Auth::user();

        $attempt = DB::transaction(function () use ($id) {
            $attempt = QuizAttempt::where('user_id', Auth::id())->lockForUpdate()->findOrFail($id);
            abort_if($attempt->submitted_at, 409, 'Quiz ini sudah dikumpulkan.');
            $attempt->submitted_at = now();
            $attempt->save();

            return $attempt;
        });

        $course = Course::findOrFail($attempt->course_id);
        abort_unless(CourseAccess::canView($user, $course), 403);

        $questions = Quiz::whereIn('id', $attempt->question_ids)->get()->keyBy('id');
        $graded = QuizGrader::grade(
            collect($attempt->question_ids)->map(fn ($qid) => $questions->get($qid))->filter()->values(),
            $attempt->answers ?? []
        );

        $result = QuizResult::create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'section_id' => $attempt->section_id,
            'correct_answers' => $graded['correct'],
            'wrong_answers' => $graded['wrong'],
            'score' => $graded['score'],
            'correct_answer_data' => json_encode($graded['correct_data']),
            'wrong_answer_data' => json_encode($graded['wrong_data']),
        ]);
        $attempt->forceFill(['quiz_result_id' => $result->id])->save();

        $passMark = (int) ($course->pass_mark ?: 75);
        $passed = $graded['score'] >= $passMark;
        $awards = [];

        if ($passed) {
            $unit = $attempt->section_id !== null;
            $awards[] = Gamification::award($user, $unit ? 'unit_quiz' : 'final_quiz', $unit ? $attempt->section_id : $course->id,
                (int) config('gamification.xp.'.($unit ? 'unit_quiz' : 'final_quiz')));

            if ($graded['score'] === 100) {
                $firstAttempt = ! QuizAttempt::where('user_id', $user->id)->where('course_id', $course->id)
                    ->where('section_id', $attempt->section_id)->where('id', '<', $attempt->id)->exists();
                if ($firstAttempt) {
                    $awards[] = Gamification::award($user, $unit ? 'unit_quiz_perfect' : 'final_quiz_perfect',
                        $unit ? $attempt->section_id : $course->id, (int) config('gamification.xp.perfect_bonus'));
                }
                if ($badge = Gamification::grantBadge($user, 'perfect_quiz')) {
                    $awards[] = ['xp' => 0, 'badges' => [$badge]];
                }
            }

            $path = LearningPath::for($course, $user);
            if ($done = $path->awardCompletionIfDone()) {
                $awards[] = $done;
            }
        } else {
            $path = LearningPath::for($course, $user);
        }

        $next = $passed ? $path->nextAfter('quiz', $attempt->section_id) : null;

        return response()->json([
            'score' => $graded['score'],
            'pass_mark' => $passMark,
            'passed' => $passed,
            'correct' => $graded['correct'],
            'total' => count($attempt->question_ids),
            'xp' => array_sum(array_map(fn ($a) => $a['xp'] ?? 0, $awards)),
            'badges' => array_values(array_merge([], ...array_map(fn ($a) => $a['badges'] ?? [], $awards))),
            'course_complete' => $path->isComplete(),
            'next' => $next ? ['url' => $next['url'], 'type' => $next['type']] : null,
            'path_url' => route('course.view', $course->id),
        ]);
    }
}
