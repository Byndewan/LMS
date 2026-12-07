<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\Testimonial;
use App\Support\SiteMode;

/**
 * Home page (docs/RENCANA-FULL-DINAMIS.md, F1). Multi-category mode shows the categories
 * first; single-category mode goes straight to the courses of the one category.
 */
class HomeController extends Controller
{
    public function __invoke()
    {
        $single = SiteMode::isSingle();
        $category = SiteMode::category();

        $courseQuery = fn () => Course::visibleOnSite()
            ->with(['user:id,name', 'category:id,category_name'])
            ->withRatingSummary()
            ->withStudentCount()
            ->withCount('lectures');

        $categories = $single ? collect() : Category::visibleOnSite()
            ->withCount(['courses' => fn ($q) => $q->where('status', 1)])
            ->orderByDesc('courses_count')->orderBy('category_name')
            ->limit(11)->get();

        // Single mode: every course of the category ("which one do you want to learn?").
        $categoryCourses = $single ? $courseQuery()->orderBy('course_name')->limit(12)->get() : collect();

        $popular = $courseQuery()->orderByDesc('students_count')->latest('id')->limit(8)->get();

        $offers = Coupon::with('course:id,course_name,course_name_slug,category_id,status')
            ->where('status', 1)
            ->whereDate('coupon_validity', '>=', now())
            ->whereNotNull('coupon_announcement')->where('coupon_announcement', '!=', '')
            ->where(fn ($q) => $q->whereNull('course_id')
                ->orWhereIn('course_id', Course::visibleOnSite()->select('id')))
            ->latest()->limit(3)->get();

        $testimonials = Testimonial::with('user:id,name,photo,role')->where('status', 1)->latest()->limit(3)->get();
        $posts = BlogPost::latest()->limit(3)->get();

        return view('site.home', compact('single', 'category', 'categories', 'categoryCourses', 'popular', 'offers', 'testimonials', 'posts'));
    }
}
