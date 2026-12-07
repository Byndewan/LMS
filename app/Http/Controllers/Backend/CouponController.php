<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\SubCategory;
use Intervention\Image\ImageManager;
use Intervention\Image\Laravel\Facades\Image;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class CouponController extends Controller
{
    public function AdminAllCoupon()
    {
        $coupon = Coupon::latest()->get();
        return view('admin.backend.coupon.coupon_all', compact('coupon'));
    }

    public function AdminAddCoupon()
    {
        return view('admin.backend.coupon.coupon_add');   
    }

    /** Shared rules: a discount is a percentage between 1 and 100. */
    private function couponRules(?int $ignoreId = null): array
    {
        return [
            'coupon_name' => ['required', 'string', 'max:50', 'unique:coupons,coupon_name'.($ignoreId ? ','.$ignoreId : '')],
            'coupon_discount' => ['required', 'numeric', 'min:1', 'max:100'],
            'coupon_validity' => ['required', 'date'],
        ];
    }

    public function AdminStoreCoupon(Request $request)
    {
        $request->merge(['coupon_name' => strtoupper((string) $request->coupon_name)]);
        $request->validate($this->couponRules());

        Coupon::insert([
            'coupon_name' => strtoupper($request->coupon_name),
            'coupon_discount' => $request->coupon_discount,
            'coupon_validity' => $request->coupon_validity,
            'coupon_title' => $request->coupon_title,
            'coupon_announcement' => $request->coupon_announcement,
            'created_at' => Carbon::now(),
        ]);

        $notification = array(
            'message' => 'Coupon Inserted Successfully!',
            'alert-type' => 'success'
        );

        return redirect()->route('admin.all.coupon')->with($notification);
    }

    public function AdminEditCoupon($id)
    {
        $coupon = Coupon::findOrFail($id);
        return view('admin.backend.coupon.coupon_edit', compact('coupon'));   
    }

    public function AdminUpdateCoupon(Request $request){
        $coupon_id = (int) $request->id;
        $request->merge(['coupon_name' => strtoupper((string) $request->coupon_name)]);
        $request->validate($this->couponRules($coupon_id));

        Coupon::findOrFail($coupon_id)->update([
            'coupon_name' => strtoupper($request->coupon_name),
            'coupon_discount' => $request->coupon_discount,
            'coupon_validity' => $request->coupon_validity,
            'coupon_title' => $request->coupon_title,
            'coupon_announcement' => $request->coupon_announcement,
            'created_at' => Carbon::now(),
        ]);

        $notification = array(
            'message' => 'Coupon Updated Successfully!',
            'alert-type' => 'success'
        );

        return redirect()->route('admin.all.coupon')->with($notification);
    }

    public function AdminDeleteCoupon($id)
    {
        Coupon::findOrFail($id)->delete();

        $notification = array(
            'message' => 'Coupon Deleted Successfully!',
            'alert-type' => 'success'
        );

        return redirect()->back()->with($notification);
    }

    //////////////// Instructor All Coupon Method
    public function InstructorAllCoupon()
    {
        $id = Auth::user()->id;
        $coupon = Coupon::where('instructor_id',$id)->latest()->get();
        return view('instructor.coupon.coupon_all',compact('coupon'));
    }

    public function InstructorAddCoupon()
    {
        $id = Auth::user()->id;
        $courses = Course::where('instructor_id',$id)->get();
        return view('instructor.coupon.coupon_add', compact('courses'));   
    }

    /** Coupon owned by the logged-in instructor. */
    private function ownCoupon($id): Coupon
    {
        return Coupon::where('instructor_id', Auth::id())->findOrFail($id);
    }

    /** Instructor coupons always target one of the instructor's own courses. */
    private function instructorCouponRules(?int $ignoreId = null): array
    {
        return $this->couponRules($ignoreId) + [
            'course_id' => ['required', 'integer', Rule::exists('courses', 'id')->where('instructor_id', Auth::id())],
        ];
    }

    public function InstructorStoreCoupon(Request $request)
    {
        $request->merge(['coupon_name' => strtoupper((string) $request->coupon_name)]);
        $request->validate($this->instructorCouponRules());

        Coupon::insert([
            'coupon_name' => $request->coupon_name,
            'coupon_discount' => $request->coupon_discount,
            'coupon_validity' => $request->coupon_validity,
            'instructor_id' => Auth::id(),
            'course_id' => $request->course_id,
            'created_at' => Carbon::now(),
        ]);

        $notification = array(
            'message' => 'Coupon Inserted Successfully!',
            'alert-type' => 'success'
        );

        return redirect()->route('instructor.all.coupon')->with($notification);
    }

    public function InstructorEditCoupon($id)
    {
        $coupon = $this->ownCoupon($id);
        $courses = Course::where('instructor_id', Auth::id())->get();

        return view('instructor.coupon.coupon_edit', compact('coupon','courses'));
    }

    public function InstructorUpdateCoupon(Request $request)
    {
        $coupon = $this->ownCoupon($request->coupon_id);
        $request->merge(['coupon_name' => strtoupper((string) $request->coupon_name)]);
        $request->validate($this->instructorCouponRules($coupon->id));

        $coupon->update([
            'coupon_name' => $request->coupon_name,
            'coupon_discount' => $request->coupon_discount,
            'coupon_validity' => $request->coupon_validity,
            'course_id' => $request->course_id,
        ]);

        $notification = array(
            'message' => 'Coupon Updated Successfully!',
            'alert-type' => 'success'
        );

        return redirect()->route('instructor.all.coupon')->with($notification);
    }

    public function InstructorDeleteCoupon($id)
    {
        $this->ownCoupon($id)->delete();

        $notification = array(
            'message' => 'Coupon Deleted Successfully!',
            'alert-type' => 'success'
        );

        return redirect()->back()->with($notification);
    }

    public function AdminAddCouponAnnouncement()
    {
        // An announcement is attached to an existing, still valid coupon.
        $coupons = Coupon::whereNotNull('coupon_name')
            ->whereDate('coupon_validity', '>=', now())
            ->orderBy('coupon_name')
            ->get();

        return view('admin.backend.coupon.coupon_announcement', compact('coupons'));
    }

    public function AdminStoreCouponAnnouncement(Request $request)
    {
        $request->validate([
            'coupon_id' => ['required', 'integer', 'exists:coupons,id'],
            'coupon_title' => ['required', 'string', 'max:255'],
            'coupon_announcement' => ['required', 'string', 'max:2000'],
        ]);

        Coupon::findOrFail($request->coupon_id)->update([
            'coupon_title' => $request->coupon_title,
            'coupon_announcement' => $request->coupon_announcement,
        ]);

        $notification = array(
            'message' => 'Coupon Announcement Saved Successfully!',
            'alert-type' => 'success'
        );

        return redirect()->route('admin.all.coupon')->with($notification);
    }
}
