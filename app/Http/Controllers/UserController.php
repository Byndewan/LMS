<?php

namespace App\Http\Controllers;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Request;
use App\Support\Uploads;
use App\Models\User;
use App\Models\QuizResult;
use App\Models\Quiz;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Http\Controllers\Frontend\LearnController;
use App\Models\Payment;

class UserController extends Controller
{
    public function UserProfile()
    {
        $profileData = User::findOrFail(Auth::id());

        return view('learn.profile', compact('profileData') + LearnController::panel($profileData));
    }

    public function UserProfileUpdate(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:255', 'alpha_dash', Rule::unique('users', 'username')->ignore(Auth::id())],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore(Auth::id())],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $id = Auth::user()->id;
        $data = User::findOrFail($id);

        $data->name = $request->name;
        $data->username = $request->username;
        $data->email = $request->email;
        $data->phone = $request->phone;
        $data->address = $request->address;

        if($request->file('photo')) {
            // Random name + extension detected from the content (never the client's file name).
            if ($data->photo) {
                Uploads::delete('upload/user_images/'.$data->photo);
            }
            $data->photo = Uploads::storePublicName($request->file('photo'), 'user_images');
        }

        $data->save();

        $notification = array(
           'message' => 'User Profile Updated Successfully!',
           'alert-type' => 'success'
        );

        return redirect()->back()->with($notification);
    }

    public function UserLogout(Request $request)
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        $notification = array(
            'message' => 'Logout Successfully!',
            'alert-type' => 'info'
        );

        return redirect('/login')->with($notification);
    }

    public function UserChangePassword()
    {
        $profileData = User::findOrFail(Auth::id());

        return view('learn.password', compact('profileData') + LearnController::panel($profileData));

    }

    public function UserPasswordUpdate(Request $request)
    {
        // Validation
        $request->validate([
            'old_password' => 'required',
            'new_password' => 'required|string|min:8|confirmed'
        ]);

        if (!Hash::check($request->old_password, Auth::user()->password)) {
            $notification = array(
                'message' => 'Old Password Does not Match!',
                'alert-type' => 'error'
             );

             return back()->with($notification);
        }

        // Update The new Password
        User::whereId(Auth::user()->id)->update([
            'password' => Hash::make($request->new_password)
        ]);

        $notification = array(
            'message' => 'Password Change Successfully!',
            'alert-type' => 'success'
         );

         return back()->with($notification);
    }

    public function LiveChat()
    {
        // People the student can start a chat with: the instructors of their courses.
        $instructors = User::whereIn('id', LearnController::ownedCourses(Auth::user())->pluck('instructor_id')->unique())
            ->where('role', 'instructor')->get(['id', 'name', 'photo', 'role']);

        return view('learn.chat', compact('instructors'));
    }

    public function QuizAttempt()
    {
        $results = QuizResult::with(['course:id,course_name,pass_mark', 'section:id,section_title'])
            ->where('user_id', Auth::id())->latest()->paginate(15);

        return view('learn.quiz-history', compact('results') + LearnController::panel(Auth::user()));
    }

    /** Student purchase history (F5): own payments and the courses in them. */
    public function Orders()
    {
        $payments = Payment::whereHas('orders', fn ($q) => $q->where('user_id', Auth::id()))
            ->with(['orders' => fn ($q) => $q->where('user_id', Auth::id())->with('course:id,course_name,course_name_slug')])
            ->latest('id')->paginate(10);

        return view('learn.orders', compact('payments') + LearnController::panel(Auth::user()));
    }
}
