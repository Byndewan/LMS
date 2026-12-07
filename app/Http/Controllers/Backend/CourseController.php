<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Course;
use App\Models\Course_goal;
use App\Models\CourseLecture;
use App\Models\CourseSection;
use App\Models\LectureChecklist;
use App\Models\Quiz;
use Illuminate\Support\Facades\DB;
use App\Models\Question;
use App\Models\Coupon;
use App\Models\Wishlist;
use App\Models\Order;
use App\Support\CourseAccess;
use App\Support\Uploads;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\File;
use Intervention\Image\Laravel\Facades\Image;

/**
 * Instructor course management.
 *
 * Every method that takes a course / section / lecture / quiz id loads it through the
 * own*() helpers below, so an instructor can only ever touch their own courses
 * (before, any instructor could edit or delete anyone's course by changing the id).
 */
class CourseController extends Controller
{
    /** Course of the logged-in instructor, or 404. */
    private function ownCourse($id): Course
    {
        return Course::where('instructor_id', Auth::id())->findOrFail($id);
    }

    private function ownSection($id): CourseSection
    {
        return CourseSection::whereIn('course_id', $this->ownCourseIds())->findOrFail($id);
    }

    private function ownLecture($id): CourseLecture
    {
        return CourseLecture::whereIn('course_id', $this->ownCourseIds())->findOrFail($id);
    }

    private function ownQuiz($id): Quiz
    {
        return Quiz::whereIn('course_id', $this->ownCourseIds())->findOrFail($id);
    }

    private function ownCourseIds()
    {
        return Course::where('instructor_id', Auth::id())->select('id');
    }

    /** Thumbnail: validated image, re-encoded at 370x246, random name. */
    private function storeThumbnail($image): string
    {
        $name_gen = hexdec(uniqid()).'.'.$image->extension();
        Image::read($image)->resize(370, 246)->save(public_path('upload/course/thambnail/'.$name_gen));

        return 'upload/course/thambnail/'.$name_gen;
    }

    private function saveGoals(int $courseId, $goals): void
    {
        foreach (array_filter((array) $goals, fn ($g) => trim((string) $g) !== '') as $goal) {
            Course_goal::create(['course_id' => $courseId, 'goal_name' => $goal]);
        }
    }

    public function AllCourse()
    {
        $id = Auth::user()->id;
        $courses = Course::where('instructor_id',$id)->orderBy('id','asc')->get();

        return view('instructor.courses.all_course',compact('courses'));
    }

    /** Subcategories of a category, for the add/edit course form (AJAX). */
    public function GetSubCategory($category_id)
    {
        return response()->json(
            \App\Models\SubCategory::where('category_id', $category_id)->orderBy('subcategory_name', 'ASC')->get()
        );
    }

    /**
     * Categories an instructor may file a course under: in single mode only the site's
     * category (plus the course's current one when editing, so old courses stay editable).
     */
    private function allowedCategories(?int $currentId = null)
    {
        return Category::visibleOnSite()
            ->when($currentId, fn ($q) => $q->orWhere('id', $currentId))
            ->latest()->get();
    }

    public function AddCourse()
    {
        $categories = $this->allowedCategories();

        return view('instructor.courses.add_course',compact('categories'));
    }

    public function StoreCourse(Request $request)
    {
        $request->validate([
            'category_id' => ['required', Rule::in($this->allowedCategories()->pluck('id')->all())],
            'course_name' => 'required|string|max:255',
            'course_image' => 'required|image|mimes:jpg,jpeg,png,webp|max:4096',
            'video' => 'required|mimes:mp4|max:10000',
            'selling_price' => 'nullable|integer|min:0',
            'discount_price' => 'nullable|integer|min:0',
        ]);

        $save_url = $this->storeThumbnail($request->file('course_image'));
        // Intro video is a public preview; stored under a random name with the detected extension.
        $save_video = Uploads::storePublic($request->file('video'), 'course/video');

        $course_id = Course::insertGetId([
            'category_id' => $request->category_id,
            'instructor_id' => Auth::user()->id,
            'course_image' => $save_url,
            'course_title' => $request->course_title,
            'course_name' => $request->course_name,
            'course_name_slug' => \App\Support\Slug::unique('courses', 'course_name_slug', $request->course_name),
            'description' => $request->description,
            'video' => $save_video,
            'label' => $request->label,
            'duration' => $request->duration,
            'resources' => $request->resources,
            'certificate' => $request->certificate,
            'selling_price' => $request->selling_price,
            'discount_price' => $request->discount_price,
            'prerequisite' => $request->prerequisite,
            'bestseller' => $request->bestseller,
            'featured' => $request->featured,
            'highestrated' => $request->highestrated,
            // New courses wait for an admin to activate them (Admin > All Course).
            'status' => 0,
            'created_at' => Carbon::now(),
        ]);

        $this->saveGoals($course_id, $request->course_goals);

        $notification = array(
            'message' => 'Course submitted. It will be visible once an admin approves it.',
            'alert-type' => 'success'
        );

        return redirect()->route('all.course')->with($notification);
    }

    public function EditCourse($id)
    {
        $course = $this->ownCourse($id);
        $goals = Course_goal::where('course_id',$id)->get();
        $categories = $this->allowedCategories($course->category_id);
        $course_goals = $goals;

        return view('instructor.courses.edit_course',compact('course','categories','course_goals','goals'));
    }

    public function UpdateCourse(Request $request)
    {
        $current = $this->ownCourse($request->id);
        $request->validate([
            'id' => 'required|integer',
            'category_id' => ['required', Rule::in($this->allowedCategories($current->category_id)->pluck('id')->all())],
            'course_name' => 'required|string|max:255',
            'selling_price' => 'nullable|integer|min:0',
            'discount_price' => 'nullable|integer|min:0',
            'sequential' => 'nullable|boolean',
            'pass_mark' => 'nullable|integer|min:1|max:100',
        ]);

        $this->ownCourse($request->id)->update([
            'category_id' => $request->category_id,
            'course_title' => $request->course_title,
            'course_name' => $request->course_name,
            'course_name_slug' => \App\Support\Slug::unique('courses', 'course_name_slug', $request->course_name, $request->id),
            'description' => $request->description,
            'label' => $request->label,
            'duration' => $request->duration,
            'resources' => $request->resources,
            'certificate' => $request->certificate,
            'selling_price' => $request->selling_price,
            'discount_price' => $request->discount_price,
            'prerequisite' => $request->prerequisite,
            'bestseller' => $request->bestseller,
            'featured' => $request->featured,
            'highestrated' => $request->highestrated,
            'sequential' => $request->has('sequential') ? $request->boolean('sequential') : $current->sequential,
            'pass_mark' => $request->filled('pass_mark') ? (int) $request->pass_mark : $current->pass_mark,
        ]);

        $notification = array(
            'message' => 'Course Updated Successfully!',
            'alert-type' => 'success'
        );

        return redirect()->route('all.course')->with($notification);
    }

    public function UpdateCourseImage(Request $request)
    {
        $request->validate([
            'id' => 'required|integer',
            'course_image' => 'required|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        $course = $this->ownCourse($request->id);
        $oldImage = $course->course_image; // from the database, never from the form (old_img)

        $course->update([
            'course_image' => $this->storeThumbnail($request->file('course_image')),
            'updated_at' => Carbon::now(),
        ]);
        Uploads::delete($oldImage);

        $notification = array(
            'message' => 'Course Image Updated Successfully!',
            'alert-type' => 'success'
        );

        return redirect()->back()->with($notification);
    }

    public function UpdateCourseVideo(Request $request)
    {
        $request->validate([
            'id' => 'required|integer',
            'video' => 'required|mimes:mp4|max:10000',
        ]);

        $course = $this->ownCourse($request->id);
        $oldVideo = $course->video; // from the database, never from the form (old_vid)

        $course->update([
            'video' => Uploads::storePublic($request->file('video'), 'course/video'),
            'updated_at' => Carbon::now(),
        ]);
        Uploads::delete($oldVideo);

        $notification = array(
            'message' => 'Course Video Updated Successfully!',
            'alert-type' => 'success'
        );

        return redirect()->back()->with($notification);
    }

    public function UpdateCourseGoal(Request $request)
    {
        $request->validate([
            'id' => ['required', 'integer'],
            'course_goals' => ['nullable', 'array', 'max:50'],
            'course_goals.*' => ['nullable', 'string', 'max:255'],
        ]);
        $course = $this->ownCourse($request->id);

        if ($request->course_goals == NULL) {
            return redirect()->back();
        }

        Course_goal::where('course_id', $course->id)->delete();
        $this->saveGoals($course->id, $request->course_goals);

        $notification = array(
            'message' => 'Course Goals Updated Successfully!',
            'alert-type' => 'success'
        );

        return redirect()->back()->with($notification);
    }

    public function DeleteCourse($id)
    {
        $course = $this->ownCourse($id);

        // A course someone has paid for must stay: buyers keep access and orders keep their course.
        if (Order::where('course_id', $course->id)->exists()) {
            return redirect()->back()->with([
                'message' => 'This course has orders and cannot be deleted. Deactivate it instead.',
                'alert-type' => 'error',
            ]);
        }

        $lectures = CourseLecture::where('course_id', $course->id)->get();
        $quizzes = Quiz::where('course_id', $course->id)->get();

        DB::transaction(function () use ($course, $lectures) {
            // lecture_checklists, quizzes, quiz_results and reviews cascade in the database.
            LectureChecklist::whereIn('lecture_id', $lectures->pluck('id'))->delete();
            CourseLecture::where('course_id', $course->id)->delete();
            CourseSection::where('course_id', $course->id)->delete();
            Course_goal::where('course_id', $course->id)->delete();
            Wishlist::where('course_id', $course->id)->delete();
            Coupon::where('course_id', $course->id)->delete();
            Question::where('course_id', $course->id)->delete();
            Quiz::where('course_id', $course->id)->delete();
            $course->delete();
        });

        // Files last, once the rows are gone.
        foreach ($lectures as $lecture) {
            Uploads::delete($lecture->video);
        }
        foreach ($quizzes as $quiz) {
            $this->deleteQuizAudio($quiz);
        }
        Uploads::delete($course->course_image);
        Uploads::delete($course->video);

        $notification = array(
            'message' => 'Course Deleted Successfully!',
            'alert-type' => 'success'
        );

        return redirect()->back()->with($notification);
    }

    public function AddCourseLecture($id)
    {
        $course = $this->ownCourse($id);

        $section = $course->sections()->with('lectures')->get();

        return view('instructor.courses.section.add_course_lecture',compact('course', 'section'));
    }

    public function AddCourseSection(Request $request)
    {
        $request->validate(['section_title' => 'required|string|max:255']);
        $course = $this->ownCourse($request->id);

        CourseSection::insert([
            'course_id' => $course->id,
            'section_title' => $request->section_title,
            'sort_order' => (int) CourseSection::where('course_id', $course->id)->max('sort_order') + 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $notification = array(
            'message' => 'Course Section Added Successfully!',
            'alert-type' => 'success'
        );

        return redirect()->back()->with($notification);
    }

    public function SaveLecture(Request $request)
    {
        $request->validate([
            'lecture_title' => 'required|string|max:255',
            'lecture_url' => 'nullable|url',
            'lecture_video' => 'nullable|file|mimes:mp4,webm|max:102400',
            'duration' => ['nullable', 'regex:/^\d{1,3}(:[0-5]?\d)?$/'],
        ]);

        // The section must belong to one of the instructor's courses; the course id comes from it.
        $section = $this->ownSection($request->section_id);

        $lecture = new CourseLecture();
        $lecture->course_id = $section->course_id;
        $lecture->section_id = $section->id;
        $lecture->lecture_title = $request->lecture_title;
        $lecture->url = $request->lecture_url;
        $lecture->content = $request->content;
        $lecture->duration_seconds = self::durationSeconds($request->duration);
        $lecture->sort_order = (int) CourseLecture::where('section_id', $section->id)->max('sort_order') + 1;

        if ($request->hasFile('lecture_video')) {
            // Paid content: kept outside public/, streamed by LectureVideoController after an access check.
            $lecture->video = Uploads::storePrivate($request->file('lecture_video'), 'lecture_videos');
        }

        $lecture->save();

        return response()->json(['success' => 'Lecture saved successfully']);
    }

    public function EditLecture($id)
    {
        $clecture = $this->ownLecture($id);
        return view('instructor.courses.lecture.edit_course_lecture',compact('clecture'));
    }

    public function UpdateCourseLecture(Request $request)
    {
        $request->validate([
            'lecture_title' => 'required|string|max:255',
            'video_type' => 'required|in:url,file',
            'video' => 'nullable|file|mimes:mp4,webm|max:102400',
            'url' => 'nullable|url',
            'duration' => ['nullable', 'regex:/^\d{1,3}(:[0-5]?\d)?$/'],
        ]);

        $lecture = $this->ownLecture($request->id);

        if ($request->video_type === 'file') {
            $lecture->url = null;

            if ($request->hasFile('video')) {
                Uploads::delete($lecture->video);
                $lecture->video = Uploads::storePrivate($request->file('video'), 'lecture_videos');
            }
        } elseif ($request->video_type === 'url') {
            Uploads::delete($lecture->video);
            $lecture->video = null;
            $lecture->url = $request->url;
        }

        $lecture->lecture_title = $request->lecture_title;
        $lecture->content = $request->content;
        $lecture->duration_seconds = self::durationSeconds($request->duration);
        $lecture->save();

        $notification = array(
            'message' => 'Course Lecture Updated Successfully!',
            'alert-type' => 'success'
        );

        return redirect()->back()->with($notification);
    }

    /** "m:ss" or plain minutes ("12") to seconds; empty means unknown. */
    public static function durationSeconds(?string $value): ?int
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        [$min, $sec] = array_pad(explode(':', $value, 2), 2, 0);

        return ((int) $min * 60 + (int) $sec) ?: null;
    }

    /** Unit title and level label (learning path, F2). */
    public function UpdateSection(Request $request, $id)
    {
        $section = $this->ownSection($id);
        $data = $request->validate([
            'section_title' => 'required|string|max:255',
            'level' => 'nullable|string|max:50',
        ]);
        $section->update($data);

        return back()->with(['message' => 'Unit diperbarui.', 'alert-type' => 'success']);
    }

    /** Move a unit up or down in the learning path. */
    public function MoveSection($id, $direction)
    {
        $section = $this->ownSection($id);
        $this->swapOrder(CourseSection::where('course_id', $section->course_id), $section->id, $direction);

        return back()->with(['message' => 'Urutan unit diperbarui.', 'alert-type' => 'success']);
    }

    /** Move a lesson up or down inside its unit. */
    public function MoveLecture($id, $direction)
    {
        $lecture = $this->ownLecture($id);
        $this->swapOrder(CourseLecture::where('section_id', $lecture->section_id), $lecture->id, $direction);

        return back()->with(['message' => 'Urutan pelajaran diperbarui.', 'alert-type' => 'success']);
    }

    /** Renumber the rows 1..n in their current order, then swap one with its neighbour. */
    private function swapOrder($query, int $id, string $direction): void
    {
        abort_unless(in_array($direction, ['up', 'down'], true), 404);

        DB::transaction(function () use ($query, $id, $direction) {
            $rows = $query->orderBy('sort_order')->orderBy('id')->lockForUpdate()->get();
            $ids = $rows->pluck('id')->values()->all();
            $pos = array_search($id, $ids, true);
            $swap = $direction === 'up' ? $pos - 1 : $pos + 1;
            if ($pos !== false && isset($ids[$swap])) {
                [$ids[$pos], $ids[$swap]] = [$ids[$swap], $ids[$pos]];
            }
            foreach ($ids as $i => $rowId) {
                $rows->firstWhere('id', $rowId)->forceFill(['sort_order' => $i + 1])->save();
            }
        });
    }

    public function DeleteLecture($id)
    {
        $lecture = $this->ownLecture($id);
        Uploads::delete($lecture->video);
        $lecture->delete();

        $notification = array(
            'message' => 'Course Lecture Deleted Successfully!',
            'alert-type' => 'success'
        );

        return redirect()->back()->with($notification);
    }

    /** Student marks a lecture as done; only for courses the student can open. */
    public function UpdateLectureStatus(Request $request)
    {
        $request->validate(['lecture_id' => ['required', 'integer']]);
        $lecture = CourseLecture::findOrFail($request->lecture_id);
        $course = Course::findOrFail($lecture->course_id);
        abort_unless(CourseAccess::canView(Auth::user(), $course), 403);

        // Old endpoint: same rules as the lesson player (order, time on the lesson, XP once).
        $path = \App\Services\LearningPath::for($course, Auth::user());
        abort_unless($path->canOpenLesson($lecture->id), 403);
        $result = \App\Services\LessonProgress::complete(Auth::user(), $lecture);
        if (! $result['ok']) {
            return response()->json(['success' => false, 'state' => $result['state']], 422);
        }
        if (! $result['already']) {
            \App\Services\Gamification::award(Auth::user(), 'lesson', $lecture->id, (int) config('gamification.xp.lesson'));
            \App\Services\LearningPath::for($course, Auth::user())->awardCompletionIfDone();
        }

        return response()->json(['success' => true]);
    }

    public function DeleteSection($id)
    {
        $section = $this->ownSection($id);

        foreach ($section->lectures as $lecture) {
            Uploads::delete($lecture->video);
        }
        $section->lectures()->delete();
        $section->delete();

        $notification = array(
            'message' => 'Course Section Deleted Successfully!',
            'alert-type' => 'success'
        );

        return redirect()->back()->with($notification);
    }

    public function AllQuiz($id)
    {
        $course = $this->ownCourse($id);
        $quizzes = Quiz::with('section:id,section_title')->where('course_id', $course->id)->orderBy('section_id')->orderBy('id', 'asc')->get();

        return view('instructor.courses.quiz.all_quiz', compact('course','quizzes'));
    }

    public function AddQuiz($id)
    {
        $course = $this->ownCourse($id);
        $sections = $course->sections()->get(['id', 'course_id', 'section_title', 'sort_order']);

        return view('instructor.courses.quiz.add_quiz', compact('course', 'sections'));
    }

    public function StoreQuiz(Request $request)
    {
        $request->merge([
            'question' => $request->input('question_text'),
            'type' => $request->input('question_type'),
            'correct_answer' => $request->input('answer')
        ]);

        $request->merge(['options' => $this->cleanOptions($request->input('options'))]);
        $request->validate($this->quizRules($request, true) + [
            'course_id' => 'required|exists:courses,id',
        ]);

        $course = $this->ownCourse($request->course_id);
        $sectionId = $this->quizSectionId($request, $course->id);
        $isChoice = str_starts_with($request->type, 'pg');
        $isAudio = str_ends_with($request->type, 'audio');

        Quiz::create([
            'course_id' => $course->id,
            'section_id' => $sectionId,
            'question' => $request->question,
            'type' => $request->type,
            // The model casts options to JSON; pass the array as-is (no double encoding).
            'options' => $isChoice ? $request->options : null,
            'correct_answer' => $request->correct_answer,
            'audio_path' => $isAudio && $request->hasFile('audio') ? $this->storeQuizAudio($request->file('audio')) : null,
        ]);

        $notification = array(
            'message' => 'Quiz added successfully!',
            'alert-type' => 'success'
        );

        return redirect()->back()->with($notification);
    }

    /** Unit of a quiz question: a section of the same course, or null for the final quiz. */
    private function quizSectionId(Request $request, int $courseId): ?int
    {
        $request->validate([
            'section_id' => ['nullable', 'integer', Rule::exists('course_sections', 'id')->where('course_id', $courseId)],
        ]);

        return $request->filled('section_id') ? (int) $request->section_id : null;
    }

    /** Trimmed, non-empty answer choices. */
    private function cleanOptions($options): ?array
    {
        if (! is_array($options)) {
            return null;
        }
        $options = array_values(array_filter(array_map(fn ($o) => trim((string) $o), $options), fn ($o) => $o !== ''));

        return $options ?: null;
    }

    private function quizRules(Request $request, bool $audioRequired): array
    {
        $type = (string) $request->input('type');
        $isChoice = str_starts_with($type, 'pg');
        $isAudio = str_ends_with($type, 'audio');

        return [
            'type' => 'required|in:pg_text,essay_text,pg_audio,essay_audio',
            'question' => [$isAudio ? 'nullable' : 'required', 'string', 'max:255'],
            'options' => [$isChoice ? 'required' : 'nullable', 'array', $isChoice ? 'min:2' : 'min:0'],
            'options.*' => ['string', 'max:255'],
            // A multiple-choice answer must be one of the choices.
            'correct_answer' => array_filter(['required', 'string', 'max:255', $isChoice ? Rule::in($request->input('options', [])) : null]),
            'audio' => [$isAudio && $audioRequired ? 'required' : 'nullable', 'file', 'mimes:mp3,wav', 'max:10240'],
        ];
    }

    /** Saves the file in public/quizzes_audio and returns the relative path. */
    private function storeQuizAudio($file): string
    {
        $name = $file->hashName();
        $file->move(public_path('quizzes_audio'), $name);

        return 'quizzes_audio/'.$name;
    }

    private function deleteQuizAudio(Quiz $quiz): void
    {
        Uploads::delete($quiz->audioRelativePath());
    }

    public function EditQuiz($id)
    {
        $quiz = $this->ownQuiz($id);
        $sections = CourseSection::where('course_id', $quiz->course_id)->orderBy('sort_order')->orderBy('id')->get(['id', 'section_title', 'sort_order']);

        return view('instructor.courses.quiz.edit_quiz', compact('quiz', 'sections'));
    }

    public function UpdateQuiz(Request $request, $id)
    {
        $quiz = $this->ownQuiz($id);

        $request->merge(['options' => $this->cleanOptions($request->input('options'))]);
        $request->validate($this->quizRules($request, ! $quiz->audio_path));

        $isChoice = str_starts_with($request->type, 'pg');
        $isAudio = str_ends_with($request->type, 'audio');

        $audioPath = $quiz->audio_path;
        if ($isAudio && $request->hasFile('audio')) {
            $this->deleteQuizAudio($quiz);
            $audioPath = $this->storeQuizAudio($request->file('audio'));
        } elseif (! $isAudio && $quiz->audio_path) {
            // Changed to a text question: the old audio is no longer used.
            $this->deleteQuizAudio($quiz);
            $audioPath = null;
        }

        $quiz->update([
            'section_id' => $this->quizSectionId($request, (int) $quiz->course_id),
            'question' => $request->question,
            'type' => $request->type,
            'correct_answer' => $request->correct_answer,
            'options' => $isChoice ? $request->options : null,
            'audio_path' => $audioPath,
        ]);

        $notification = array(
            'message' => 'Quiz updated successfully!',
            'alert-type' => 'info'
        );

        return redirect()->route('all.quiz', $quiz->course_id)->with($notification);
    }

    public function DeleteQuiz($id)
    {
        $quiz = $this->ownQuiz($id);
        $this->deleteQuizAudio($quiz);
        $quiz->delete();

        return redirect()->back()->with('message', 'Quiz deleted successfully!');
    }

    public function SearchCourse(Request $request)
    {
        $query = (string) $request->get('search');
        $courses = Course::visibleOnSite() // published, and in single mode only the site's category
            ->where(function ($q) use ($query) {
                $q->where('course_name', 'LIKE', "%{$query}%")
                  ->orWhere('description', 'LIKE', "%{$query}%");
            })
            ->with('user')
            ->get();

        return response()->json([
            'html' => view('site.partials.search-results', compact('courses'))->render()
        ]);
    }

}
