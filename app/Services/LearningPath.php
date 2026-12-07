<?php

namespace App\Services;

use App\Models\Course;
use App\Models\CourseLecture;
use App\Models\LectureChecklist;
use App\Models\Quiz;
use App\Models\QuizResult;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * The learning path of one course for one learner (F2).
 *
 * Units are sections, lessons are lectures, both in their sort_order. With "sequential"
 * on (the default) a lesson opens when everything before it is done, and the next
 * unit opens when the unit quiz is passed (score >= course pass_mark, default 75).
 * The final quiz (questions without a unit) opens when every unit is done.
 * Admins, the course's instructor, and courses in free order are never locked.
 *
 * Node states: done | current | open | locked. "current" is the first open node.
 */
class LearningPath
{
    /** @var Collection<int, array> */
    public Collection $units;

    public ?array $finalQuiz = null;

    public bool $free;

    public int $lessonsTotal = 0;

    public int $lessonsDone = 0;

    private array $lessonIndex = [];

    private array $order = [];

    public function __construct(public Course $course, public User $user)
    {
        $this->free = ! $course->sequential
            || $user->role === 'admin'
            || (int) $course->instructor_id === (int) $user->id;

        $this->build();
    }

    public static function for(Course $course, User $user): self
    {
        return new self($course, $user);
    }

    private function build(): void
    {
        $sections = $this->course->sections()->with('lectures')->get();
        $lectureIds = $sections->flatMap(fn ($s) => $s->lectures->pluck('id'));

        $done = LectureChecklist::where('user_id', $this->user->id)
            ->whereIn('lecture_id', $lectureIds)->where('status', 1)
            ->pluck('lecture_id')->flip();

        $questionCounts = Quiz::where('course_id', $this->course->id)
            ->selectRaw('section_id, COUNT(*) as n')->groupBy('section_id')
            ->pluck('n', 'section_id');

        $best = QuizResult::where('user_id', $this->user->id)->where('course_id', $this->course->id)
            ->selectRaw('section_id, MAX(score) as best')->groupBy('section_id')
            ->pluck('best', 'section_id');

        $passMark = (int) ($this->course->pass_mark ?: 75);
        $gate = true;

        $this->units = $sections->values()->map(function ($section, $i) use (&$gate, $done, $questionCounts, $best, $passMark) {
            $unitOpen = $this->free || $gate;
            $lessons = $section->lectures->values()->map(function (CourseLecture $lecture) use (&$gate, $done) {
                $isDone = $done->has($lecture->id);
                $state = $isDone ? 'done' : (($this->free || $gate) ? 'open' : 'locked');
                if (! $isDone) {
                    $gate = false;
                }
                $this->lessonsTotal++;
                $this->lessonsDone += $isDone ? 1 : 0;

                return ['lecture' => $lecture, 'state' => $state];
            });

            $quiz = null;
            $count = (int) ($questionCounts[$section->id] ?? 0);
            if ($count > 0) {
                $score = isset($best[$section->id]) ? (int) $best[$section->id] : null;
                $passed = $score !== null && $score >= $passMark;
                $quiz = [
                    'count' => $count,
                    'best' => $score,
                    'state' => $passed ? 'done' : (($this->free || $gate) ? 'open' : 'locked'),
                ];
                if (! $passed) {
                    $gate = false;
                }
            }

            $unitDone = $lessons->every(fn ($l) => $l['state'] === 'done') && (! $quiz || $quiz['state'] === 'done');

            return [
                'section' => $section,
                'number' => $i + 1,
                'lessons' => $lessons,
                'quiz' => $quiz,
                'done' => $unitDone,
                'open' => $unitOpen,
                'lessons_done' => $lessons->where('state', 'done')->count(),
            ];
        });

        $finalCount = (int) ($questionCounts[''] ?? $questionCounts[null] ?? 0);
        if ($finalCount > 0) {
            $score = isset($best['']) ? (int) $best[''] : null;
            $passed = $score !== null && $score >= $passMark;
            $this->finalQuiz = [
                'count' => $finalCount,
                'best' => $score,
                'state' => $passed ? 'done' : (($this->free || $gate) ? 'open' : 'locked'),
            ];
        }

        $this->markCurrent();
    }

    /** First open node becomes "current"; also builds the flat order used by next(). */
    private function markCurrent(): void
    {
        $found = false;
        $this->units = $this->units->map(function ($unit) use (&$found) {
            $unit['lessons'] = $unit['lessons']->map(function ($lesson) use (&$found) {
                if (! $found && $lesson['state'] === 'open') {
                    $lesson['state'] = 'current';
                    $found = true;
                }
                $this->lessonIndex[$lesson['lecture']->id] = $lesson['state'];
                $this->order[] = ['type' => 'lesson', 'id' => $lesson['lecture']->id, 'state' => $lesson['state']];

                return $lesson;
            });
            if ($unit['quiz']) {
                if (! $found && $unit['quiz']['state'] === 'open') {
                    $unit['quiz']['state'] = 'current';
                    $found = true;
                }
                $this->order[] = ['type' => 'quiz', 'id' => $unit['section']->id, 'state' => $unit['quiz']['state']];
            }

            return $unit;
        });

        if ($this->finalQuiz) {
            if (! $found && $this->finalQuiz['state'] === 'open') {
                $this->finalQuiz['state'] = 'current';
            }
            $this->order[] = ['type' => 'quiz', 'id' => null, 'state' => $this->finalQuiz['state']];
        }
    }

    public function lessonState(int $lectureId): ?string
    {
        return $this->lessonIndex[$lectureId] ?? null;
    }

    public function canOpenLesson(int $lectureId): bool
    {
        $state = $this->lessonState($lectureId);

        return $state !== null && $state !== 'locked';
    }

    /** Unit quiz ($sectionId) or final quiz (null). */
    public function quizState(?int $sectionId): ?string
    {
        if ($sectionId === null) {
            return $this->finalQuiz['state'] ?? null;
        }
        $unit = $this->units->first(fn ($u) => $u['section']->id === $sectionId);

        return $unit['quiz']['state'] ?? null;
    }

    public function canTakeQuiz(?int $sectionId): bool
    {
        $state = $this->quizState($sectionId);

        return $state !== null && $state !== 'locked';
    }

    /** The node to continue with: ['type' => lesson|quiz, 'id' => ?int, 'url' => string] or null when finished. */
    public function current(): ?array
    {
        foreach ($this->order as $node) {
            if ($node['state'] === 'current' || ($this->free && $node['state'] === 'open')) {
                return $node + ['url' => $this->url($node)];
            }
        }

        return null;
    }

    /** Node after a lesson or quiz, whatever its state, for the "Lanjut" button. */
    public function nextAfter(string $type, ?int $id): ?array
    {
        $seen = false;
        foreach ($this->order as $node) {
            if ($seen) {
                return $node + ['url' => $this->url($node)];
            }
            if ($node['type'] === $type && $node['id'] === $id) {
                $seen = true;
            }
        }

        return null;
    }

    public function url(array $node): string
    {
        return $node['type'] === 'lesson'
            ? route('learn.lesson', $node['id'])
            : route('learn.quiz', ['course' => $this->course->id, 'section' => $node['id']]);
    }

    public function isComplete(): bool
    {
        return $this->lessonsTotal > 0
            && collect($this->order)->every(fn ($n) => $n['state'] === 'done');
    }

    public function percent(): int
    {
        $total = count($this->order);

        return $total ? (int) round(collect($this->order)->where('state', 'done')->count() / $total * 100) : 0;
    }

    /** Award the course XP once everything is done. Returns the award (or null). */
    public function awardCompletionIfDone(): ?array
    {
        if (! $this->isComplete()) {
            return null;
        }

        return Gamification::award($this->user, 'course', $this->course->id, (int) config('gamification.xp.course'));
    }
}
