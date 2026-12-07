<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Quiz;
use App\Models\QuizResult;
use App\Services\Gamification;
use App\Services\LearningPath;
use App\Support\CourseAccess;
use App\Support\QuizGrader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Old course-quiz endpoints (final quiz only: questions without a unit).
 * The page now opens the new quiz player (LearnQuizController); the JSON endpoints
 * stay for compatibility and follow the same rules: answer key never sent, graded
 * here, and locked until the learning path opens the final quiz.
 */
class QuizController extends Controller
{
    private function course($id): Course
    {
        $course = Course::findOrFail($id);
        abort_unless(CourseAccess::canView(Auth::user(), $course), 403);

        return $course;
    }

    private function questionsFor(Course $course)
    {
        return Quiz::where('course_id', $course->id)->whereNull('section_id')
            ->get()
            ->sortBy(fn ($q) => [array_search($q->type, QuizGrader::TYPE_ORDER), $q->id])
            ->values();
    }

    private function ensureOpen(Course $course): void
    {
        abort_unless(LearningPath::for($course, Auth::user())->canTakeQuiz(null), 403, 'Selesaikan semua unit dulu.');
    }

    public function show($id)
    {
        $course = $this->course($id);

        return redirect()->route('learn.quiz', ['course' => $course->id]);
    }

    public function questions($id)
    {
        $course = $this->course($id);
        $this->ensureOpen($course);

        return response()->json($this->questionsFor($course)->map(fn (Quiz $q) => [
            'id' => $q->id,
            'type' => $q->type,
            'question' => $q->question,
            'options' => $q->optionList(),
            'audio_path' => $q->audioUrl(),
        ]));
    }

    public function submit(Request $request, $id)
    {
        $course = $this->course($id);
        $this->ensureOpen($course);

        $request->validate([
            'answers' => ['nullable', 'array'],
            'answers.*' => ['nullable', 'string', 'max:2000'],
        ]);

        $questions = $this->questionsFor($course);
        abort_if($questions->isEmpty(), 422, 'This course has no quiz.');

        $graded = QuizGrader::grade($questions, $request->input('answers', []));

        $result = QuizResult::create([
            'user_id' => Auth::id(),
            'course_id' => $course->id,
            'correct_answers' => $graded['correct'],
            'wrong_answers' => $graded['wrong'],
            'score' => $graded['score'],
            'correct_answer_data' => json_encode($graded['correct_data']),
            'wrong_answer_data' => json_encode($graded['wrong_data']),
        ]);

        if ($graded['score'] >= (int) ($course->pass_mark ?: 75)) {
            Gamification::award(Auth::user(), 'final_quiz', $course->id, (int) config('gamification.xp.final_quiz'));
            LearningPath::for($course, Auth::user())->awardCompletionIfDone();
        }

        return response()->json([
            'message' => 'Quiz result saved successfully!',
            'redirect' => route('quiz.result', $result->id),
        ]);
    }

    public function result($result)
    {
        $result = QuizResult::where('user_id', Auth::id())->findOrFail($result);
        $course = Course::findOrFail($result->course_id);

        return view('learn.quiz-result', [
            'course' => $course,
            'score' => $result->score,
            'total' => Quiz::where('course_id', $course->id)->where('section_id', $result->section_id)->count(),
            'correct' => (float) $result->correct_answers,
            'wrong' => (int) $result->wrong_answers,
        ]);
    }
}
