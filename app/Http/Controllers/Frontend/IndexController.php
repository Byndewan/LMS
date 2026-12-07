<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Category;
use Intervention\Image\ImageManager;
use App\Models\Course;
use App\Models\User;
use App\Models\Order;
use App\Models\Review;
use App\Models\Coupon;
use App\Models\CourseLecture;
use App\Models\CourseSection;
use App\Models\Course_goal;
use App\Models\InstructorDescription;
use Intervention\Image\Laravel\Facades\Image;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use App\Models\Quiz;
use App\Support\CourseAccess;
use App\Support\SiteMode;

class IndexController extends Controller
{
    public function CourseDetails($id, $slug)
    {
        $course = Course::with(['user.instructorDescription', 'category', 'sections.lectures'])
            ->withStudentCount()
            ->findOrFail($id);

        // Inactive (not yet approved) courses, and in single mode courses of another category,
        // are visible only to their instructor and admins. Buyers keep access via "My courses".
        if ((string) $course->status !== '1' || ! SiteMode::allowsCategory($course->category_id)) {
            $user = Auth::user();
            abort_unless($user && ($user->role === 'admin' || (int) $user->id === (int) $course->instructor_id), 404);
        }

        $goals = Course_goal::where('course_id', $course->id)->orderBy('id')->get();
        $lectureCount = $course->sections->sum(fn ($s) => $s->lectures->count());

        // Ratings: approved reviews only.
        $approved = Review::where('course_id', $course->id)->where('status', 1);
        $ratingCounts = (clone $approved)->selectRaw('rating, COUNT(*) as n')->groupBy('rating')->pluck('n', 'rating');
        $reviewTotal = (int) $ratingCounts->sum();
        $rating = [
            'average' => $reviewTotal ? round((clone $approved)->avg('rating'), 1) : 0,
            'total' => $reviewTotal,
            'bars' => collect([5, 4, 3, 2, 1])->mapWithKeys(fn ($star) => [
                $star => $reviewTotal ? (int) round(($ratingCounts[$star] ?? 0) / $reviewTotal * 100) : 0,
            ]),
        ];
        $reviews = (clone $approved)->with('user:id,name,photo,role')->latest()->limit(10)->get();

        $user = Auth::user();
        $isEnrolled = $user && CourseAccess::hasPurchased($user, $course->id);
        $hasReviewed = $user && Review::where('course_id', $course->id)->where('user_id', $user->id)->exists();
        $inCart = \Gloudemans\Shoppingcart\Facades\Cart::search(fn ($item) => (int) $item->id === (int) $course->id)->isNotEmpty();

        $courseCoupons = Coupon::where('course_id', $course->id)->where('status', 1)
            ->whereDate('coupon_validity', '>=', now())->get();

        $cardQuery = fn () => Course::visibleOnSite()
            ->with(['user:id,name', 'category:id,category_name'])
            ->withRatingSummary()->withStudentCount()->withCount('lectures')
            ->where('id', '!=', $course->id);
        $relatedCourses = $cardQuery()->where('category_id', $course->category_id)->latest('id')->limit(4)->get();
        $instructorCourses = $cardQuery()->where('instructor_id', $course->instructor_id)
            ->whereNotIn('id', $relatedCourses->pluck('id'))->latest('id')->limit(4)->get();

        $instructorStats = [
            'students' => $this->instructorStudents($course->instructor_id)->count(),
            'reviews' => Review::where('instructor_id', $course->instructor_id)->where('status', 1)->count(),
            'courses' => Course::visibleOnSite()->where('instructor_id', $course->instructor_id)->count(),
        ];

        return view('site.courses.show', compact(
            'course', 'goals', 'lectureCount', 'rating', 'reviews', 'isEnrolled', 'hasReviewed', 'inCart',
            'courseCoupons', 'relatedCourses', 'instructorCourses', 'instructorStats'
        ));
    }

    /** Distinct students who bought at least one of the instructor's courses (confirmed payment). */
    private function instructorStudents($instructorId)
    {
        return Order::where('instructor_id', $instructorId)
            ->whereHas('payment', fn ($q) => $q->where('status', 'confirm'))
            ->select('user_id')->distinct()->get();
    }

    public function CategoryCourse(Request $request, $id, $slug)
    {
        // Single mode: other categories do not exist on the public site.
        $category = Category::visibleOnSite()->whereKey($id)->firstOrFail();

        return $this->catalog($request, $category);
    }

    public function CategoryAll()
    {
        // Single mode has one category: go straight to its courses.
        if (SiteMode::isSingle()) {
            return redirect()->route('course.all');
        }

        $categories = Category::visibleOnSite()
            ->withCount(['courses' => fn ($q) => $q->where('status', 1)])
            ->orderBy('category_name')->get();

        return view('site.categories', compact('categories'));
    }

    public function CourseAll(Request $request)
    {
        $category = null;
        if (! SiteMode::isSingle() && $request->filled('category')) {
            $category = Category::find((int) $request->category);
        }

        return $this->catalog($request, $category);
    }

    /** Course list with search, level and sort filters (all from the query string). */
    private function catalog(Request $request, ?Category $category)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'level' => ['nullable', 'string', 'max:50'],
            'sort' => ['nullable', 'in:popular,newest,rating,price_asc,price_desc'],
        ]);
        $sort = $filters['sort'] ?? 'popular';
        $price = 'CASE WHEN discount_price IS NOT NULL AND discount_price < selling_price THEN discount_price ELSE selling_price END';

        $query = Course::visibleOnSite()
            ->with(['user:id,name', 'category:id,category_name'])
            ->withRatingSummary()
            ->withStudentCount()
            ->withCount('lectures')
            ->when($category, fn ($q) => $q->where('category_id', $category->id))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('course_name', 'like', '%'.$term.'%')
                ->orWhere('course_title', 'like', '%'.$term.'%')))
            ->when($filters['level'] ?? null, fn ($q, $level) => $q->where('label', $level));

        match ($sort) {
            'newest' => $query->latest('id'),
            'rating' => $query->orderByDesc('review_avg')->orderByDesc('review_count'),
            'price_asc' => $query->orderByRaw($price.' asc'),
            'price_desc' => $query->orderByRaw($price.' desc'),
            default => $query->orderByDesc('students_count')->latest('id'),
        };

        $courses = $query->paginate(12)->withQueryString();

        $categories = SiteMode::isSingle() ? collect() : Category::visibleOnSite()
            ->whereHas('courses', fn ($q) => $q->where('status', 1))
            ->orderBy('category_name')->get(['id', 'category_name', 'category_slug']);
        $levels = Course::visibleOnSite()->whereNotNull('label')->where('label', '!=', '')
            ->distinct()->orderBy('label')->pluck('label');

        return view('site.courses.index', compact('courses', 'category', 'categories', 'levels', 'filters', 'sort'));
    }

    public function InstructorDetails($id)
    {
        // Only approved instructors have a public profile.
        $instructor = User::with('instructorDescription')
            ->where('role', 'instructor')->where('status', '1')
            ->findOrFail($id);

        $courses = Course::visibleOnSite()->where('instructor_id', $instructor->id)
            ->with(['user:id,name', 'category:id,category_name'])
            ->withRatingSummary()->withStudentCount()->withCount('lectures')
            ->latest('id')->paginate(9);
        $student = $this->instructorStudents($instructor->id);
        $review = Review::where('instructor_id', $instructor->id)->where('status', 1)->get();
        $media = InstructorDescription::where('instructor_id', $instructor->id)
                ->whereNotNull('platform')
                ->whereNotNull('url')
                ->orderBy('id', 'asc')
                ->select('id','platform', 'url')
                ->get();
        return view('site.instructors.show', compact('instructor', 'courses', 'student', 'review', 'media'));
    }

    public function SearchCourse(Request $request)
    {
        $courses = Course::visibleOnSite()->where('course_name', 'LIKE', "%{$request->search}%")->get();

        if ($courses->isEmpty()) {
            return response()->json(['html' => '<p>No courses found.</p>']);
        }

        $output = '';

        return response()->json(['html' => $output]);
    }
}
