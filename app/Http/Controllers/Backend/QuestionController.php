<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Question;
use App\Models\CourseSection;
use App\Models\Course;
use App\Support\CourseAccess;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class QuestionController extends Controller
{
    public function UserQuestion(Request $request)
    {
        $request->validate([
            'course_id' => ['required', 'integer'],
            'subject' => ['nullable', 'string', 'max:255'],
            'question' => ['required', 'string', 'max:5000'],
        ]);

        // Only people who can open the course may ask; the instructor comes from the course.
        $course = Course::findOrFail($request->course_id);
        abort_unless(CourseAccess::canView(Auth::user(), $course), 403);

        Question::insert([
            'course_id' => $course->id,
            'user_id' => Auth::id(),
            'instructor_id' => $course->instructor_id,
            'subject' => $request->subject,
            'question' => $request->question,
            'created_at' => Carbon::now(),
        ]);

        $notification = array(
            'message' => 'Message Send Successfully',
            'alert-type' => 'success'
         );

        return redirect()->back()->with($notification);
    }

    public function InstructorAllQuestion()
    {
        $id =  Auth::user()->id;
        $question =  Question::where('instructor_id',$id)->where('parent_id', null)->orderBy('id','desc')->get();

        return view('instructor.question.all_question', compact('question'));
    }

    /** Top-level question addressed to the logged-in instructor. */
    private function ownQuestion($id): Question
    {
        return Question::where('instructor_id', Auth::id())->whereNull('parent_id')->findOrFail($id);
    }

    public function QuestionDetails($id)
    {
        $question = $this->ownQuestion($id);
        $replay = Question::where('parent_id',$question->id)->orderBy('id','asc')->get();
        return view('instructor.question.question_details', compact('question','replay'));
    }

    public function InstructorReplay(Request $request)
    {
        $request->validate([
            'qid' => ['required', 'integer'],
            'question' => ['required', 'string', 'max:5000'],
        ]);

        // Student, course and instructor are taken from the original question, not the form.
        $question = $this->ownQuestion($request->qid);

        Question::insert([
            'course_id' => $question->course_id,
            'user_id' => $question->user_id,
            'instructor_id' => Auth::id(),
            'parent_id' => $question->id,
            'question' => $request->question,
            'created_at' => Carbon::now(),
        ]);

        return redirect()->back();
    }
}
