<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Category;
use App\Models\SubCategory;
use Intervention\Image\ImageManager;
use App\Models\Course;
use App\Models\CourseLecture;
use App\Models\CourseSection;
use App\Models\Course_goal;
use App\Models\User;
use Intervention\Image\Laravel\Facades\Image;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;
use Gloudemans\Shoppingcart\Facades\Cart;
use Illuminate\Support\Facades\Session;
use App\Models\Order;
use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use App\Models\Question;
use App\Models\Quiz;
use App\Support\CourseAccess;

class OrderController extends Controller
{
    public function AdminPendingOrder()
    {
        $payment = Payment::where('status','pending')->orderBy('id','DESC')->get();
        return view('admin.backend.orders.pending_orders', compact('payment'));
    }

    public function AdminOrderDetails($payment_id)
    {
        $payment = Payment::where('id',$payment_id)->firstOrFail();
        $orderItem = Order::where('payment_id',$payment_id)->orderBy('id','DESC')->get();

        return view('admin.backend.orders.admin_order_details',compact('payment','orderItem'));
    }

    public function PendingToConfirm($payment_id)
    {
        Payment::findOrFail($payment_id)->update(['status' => 'confirm']);

        $notification = array(
            'message' => 'Order Confirm Successfully',
            'alert-type' => 'success'
         );

        return redirect()->route('admin.confirm.order')->with($notification);
    }

    public function AdminConfirmOrder()
    {
        $payment = Payment::where('status','confirm')->orderBy('id','DESC')->get();
        return view('admin.backend.orders.confirm_orders', compact('payment'));
    }

    public function InstructorAllOrder()
    {
        $id = Auth::user()->id;
        $latestOrderItem = Order::where('instructor_id',$id)->select('payment_id',DB::raw('MAX(id) as  max_id'))->groupBy('payment_id');

        $orderItem = Order::joinSub($latestOrderItem, 'latest_order', function($join) {
            $join->on('orders.id', '=', 'latest_order.max_id');
        })->orderBy('latest_order.max_id', 'DESC')->get();

        // The instructor's own share of each payment (a cart can hold other instructors' courses).
        $totals = Order::where('instructor_id', $id)
            ->groupBy('payment_id')
            ->selectRaw('payment_id, SUM(price) as total')
            ->pluck('total', 'payment_id');

        return view('instructor.orders.all_orders', compact('orderItem', 'totals'));
    }

    /** Payment that contains at least one order of a course owned by the logged-in instructor. */
    private function instructorPayment($payment_id): Payment
    {
        $payment = Payment::findOrFail($payment_id);

        abort_unless(
            Order::where('payment_id', $payment->id)->where('instructor_id', Auth::id())->exists(),
            403
        );

        return $payment;
    }

    public function InstructorOrderDetails($payment_id)
    {
        $payment = $this->instructorPayment($payment_id);
        // Only this instructor's items: the rest of the cart belongs to other instructors.
        $orderItem = Order::where('payment_id', $payment->id)
            ->where('instructor_id', Auth::id())
            ->orderBy('id','DESC')->get();

        return view('instructor.orders.instructor_order_details',compact('payment','orderItem'));
    }

    public function InstructorOrderInvoice($payment_id)
    {
        $payment = $this->instructorPayment($payment_id);
        $orderItem = Order::where('payment_id', $payment->id)
            ->where('instructor_id', Auth::id())
            ->orderBy('id','DESC')->get();

        $pdf = Pdf::loadView('instructor.orders.order_pdf', compact('payment', 'orderItem'))->setPaper('a4')->setOption([
            'tempDir' => public_path(),
            'chroot' => public_path(),
        ]);

        return $pdf->download('invoice.pdf');
    }

    /** Student: owned courses with their learning-path progress (F5). */
    public function MyCourse()
    {
        $user = Auth::user();
        $courses = \App\Http\Controllers\Frontend\LearnController::ownedCourses($user)
            ->map(fn ($course) => ['course' => $course, 'path' => \App\Services\LearningPath::for($course, $user)]);

        return view('learn.courses', compact('courses') + \App\Http\Controllers\Frontend\LearnController::panel($user));
    }
}
