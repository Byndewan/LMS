<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Review;
use App\Support\CourseAccess;
use App\Models\Course;
use Intervention\Image\Laravel\Facades\Image;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class ReviewController extends Controller
{
    public function StoreReview(Request $request)
    {
        $request->validate([
            'course_id' => ['required', 'integer'],
            'comment' => ['required', 'string', 'max:2000'],
            'rate' => ['required', 'integer', 'between:1,5'],
        ]);

        $course = Course::findOrFail($request->course_id);

        // Only students who bought the course may review it.
        if (! CourseAccess::hasPurchased(Auth::user(), $course->id)) {
            return redirect()->back()->with([
                'message' => 'Only students who bought this course can review it.',
                'alert-type' => 'error',
            ]);
        }

        Review::insert([
            'course_id' => $course->id,
            'user_id' => Auth::id(),
            'comment' => $request->comment,
            'rating' => (int) $request->rate,
            'instructor_id' => $course->instructor_id,
            'created_at' => Carbon::now(),
        ]);

        $notification = array(
            'message' => 'Review Will Approved By Admin',
            'alert-type' => 'success'
        );

        return redirect()->back()->with($notification);
    }

    public function AdminPendingReview()
    {
        $review = Review::where('status',0)->orderBy('id','DESC')->get();
        return view('admin.backend.review.pending_review', compact('review'));
    }

    public function UpdateReviewStatus(Request $request)
    {
        $data = $request->validate([
            'review_id' => ['required', 'integer'],
            'is_checked' => ['required', 'in:0,1'],
        ]);

        $review = Review::findOrFail($data['review_id']);
        $review->status = (int) $data['is_checked'];
        $review->save();

        return response()->json(['message' => 'Review Status Updated Successfully']);
    }

    public function AdminActiveReview()
    {
        $review = Review::where('status',1)->orderBy('id','DESC')->get();
        return view('admin.backend.review.active_review', compact('review'));
    }

    public function InstructorAllReview()
    {
        $id = Auth::user()->id;
        $review = Review::where('instructor_id',$id)->where('status',1)->orderBy('id','DESC')->get();

        return view('instructor.review.active_review', compact('review'));
    }
}
