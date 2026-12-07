<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Support\Uploads;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;
use App\Models\Course;
use App\Models\Coupon;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Reply;
use App\Models\Review;
use App\Models\Testimonial;
use App\Models\BlogPost;
use App\Models\InstructorProfile;
use App\Models\Payment;
use App\Models\BlogCategory;
use Carbon\Carbon;
use App\Mail\ApprovedMail;
use App\Mail\RejectedMail;
use Illuminate\Support\Facades\Mail;
class AdminController extends Controller
{
    public function AdminDashboard()
    {
        $category = Category::get();
        $course = Course::where('status', '1')->get();
        $courses = Course::where('status', '0')->get();
        $coupon = Coupon::where('coupon_validity', '>', Carbon::today())->get();
        $coupons = Coupon::where('coupon_validity', '<', Carbon::today())->get();
        $pendingOrder = Payment::where('status', 'pending')->get();
        $activeOrder = Payment::where('status', 'confirm')->get();
        $pendingReview = Review::where('status', '0')->get();
        $activeReview = Review::where('status', '1')->get();
        $pendingTestimonial = Testimonial::where('status', '0')->get();
        $activeTestimonial = Testimonial::where('status', '1')->get();
        $users = User::where('role','user')->latest()->get();
        $instructors = User::where('role','instructor')->latest()->get();
        $Blog = BlogPost::get();
        $BlogCategory = BlogCategory::get();
        $pendingComment = Comment::where('status', '0')->get();
        $activeComment = Comment::where('status', '1')->get();
        $pendingReply = Reply::where('status', '0')->get();
        $activeReply = Reply::where('status', '1')->get();
        return view('admin.index', compact('coupons','category','course','courses','coupon','pendingReview','activeReview','pendingTestimonial','activeTestimonial','users','Blog','BlogCategory','activeOrder','pendingOrder','instructors','pendingComment','activeComment','pendingReply','activeReply'));
    }

    public function AdminLogout(Request $request)
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        $notification = array(
            'message' => 'Logout Successfully!',
            'alert-type' => 'info'
        );

        return redirect('/admin/login')->with($notification);
    }

    public function AdminLogin()
    {
        return view('admin.admin_login');
    }

    public function AdminProfile()
    {
        $id = Auth::user()->id;
        $profileData = User::findOrFail($id);
        return view('admin.admin_profile_view', compact('profileData'));
    }

    public function AdminProfileStore(Request $request)
    {
        $request->validate([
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
                Uploads::delete('upload/admin_images/'.$data->photo);
            }
            $data->photo = Uploads::storePublicName($request->file('photo'), 'admin_images');
        }

        $data->save();

        $notification = array(
           'message' => 'Admin Profile Updated Successfully!',
           'alert-type' => 'success'
        );

        return redirect()->back()->with($notification);
    }

    public function AdminChangePassword()
    {
        $id = Auth::user()->id;
        $profileData = User::findOrFail($id);

        return view('admin.admin_change_password', compact('profileData'));

    }

    public function AdminPasswordUpdate(Request $request)
    {
        // Validation
        $request->validate([
            'old_password' => 'required',
            'new_password' => 'required|confirmed'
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

    public function BecomeInstructor()
    {
        return view('site.instructor.register');
    }

    /** Old second registration page: the flow is now become.instructor -> education.background. */
    public function InstructorRegistration()
    {
        return redirect()->route('become.instructor');
    }

    public function EducationBackground()
    {
        if (! session('instructor_id')) {
            return redirect()->route('become.instructor');
        }
        $categories = Category::visibleOnSite()->orderBy('category_name')->get();

        return view('site.instructor.education', compact('categories'));
    }

    public function StoreEducationBackground(Request $request)
    {
        $request->validate([
            'degree' => 'required|string|max:255',
            'field_of_study' => 'required|string|max:255',
            'university_name' => 'required|string|max:255',
            'graduation_year' => 'required|integer|min:1900|max:'.((int) date('Y') + 1),
            'organization_name' => 'nullable|string|max:255',
            'position' => 'nullable|string|max:255',
            'subject_taught' => 'nullable|string|max:255',
            'years_experience' => 'nullable|integer|min:0|max:80',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'description' => 'nullable|string|max:5000',
            'language' => 'nullable|integer|exists:categories,id',
            'curriculum_vitae' => 'required|mimes:pdf|max:2048'
        ]);

        // Only the instructor who just registered in this session may attach a profile.
        $instructorId = session('instructor_id');
        abort_unless($instructorId && User::where('id', $instructorId)->where('role', 'instructor')->exists(), 403);

        // Random file name with the detected extension (a PDF renamed to .php used to be saved as .php).
        // CVs hold personal data: keep them out of public/ (served by InstructorCv for admins).
        $save_pdf = Uploads::storePrivate($request->file('curriculum_vitae'), 'cv');

        InstructorProfile::insert([
            'instructor_id' => $instructorId,
            'degree' => $request->degree,
            'field_of_study' => $request->field_of_study,
            'university_name' => $request->university_name,
            'graduation_year' => $request->graduation_year,
            'organization_name' => $request->organization_name,
            'position' => $request->position,
            'subject_taught' => $request->subject_taught,
            'years_experience' => $request->years_experience,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'description' => $request->description,
            'language' => $request->language,
            'curriculum_vitae' => $save_pdf,
        ]);

        session()->forget('instructor_id');

        $notification = array(
            'message' => 'Wait until admin send you an email!',
            'alert-type' => 'success'
        );

        return redirect()->route('index')->with($notification);
    }

    public function InstructorRegister(Request $request)
    {
        $request->validate([
            'name' => ['required','string','max:255'],
            'email' => ['required','string','email','max:255','unique:users'],
            'password' => ['required','string','min:8'],
        ]);

        // role/status are not mass assignable (User::$fillable), so they are set explicitly.
        $instructor = new User([
            'name' => $request->name,
            'username' => $request->username,
            'email' => $request->email,
            'phone' => $request->phone,
            'address' => $request->address,
            'password' => Hash::make($request->password),
        ]);
        $instructor->forceFill(['role' => 'instructor', 'status' => '0'])->save();

        session(['instructor_id' => $instructor->id]);
        // $instructorId = User::latest()->first()->id;
        // session(['instructor_id' => $instructorId]);

        // $notification = array(
        //     'message' => 'Instructor Registered Successfully!',
        //     'alert-type' => 'success'
        // );

         return redirect()->route('education.background');
    }

    public function AllInstructor()
    {
        $allInstructor = User::where('role', 'instructor')->latest()->get();

        return view('admin.backend.instructor.all_instructor', compact('allinstructor'));
    }

    public function PendingInstructor()
    {
        $allinstructor = User::where('role', 'instructor')->where('status','0')->latest()->get();

        return view('admin.backend.instructor.pending_instructor', compact('allinstructor'));
    }

    public function InstructorDetailsPage($user_id)
    {
        $user = User::findOrFail($user_id);
        $instructor = InstructorProfile::with('languageCategory')->where('instructor_id', $user_id)->first();

        return view('admin.backend.instructor.instructor_details', compact('instructor','user'));
    }

    public function InstructorApproved(Request $request, $user_id)
    {
        $instructor = User::where('role', 'instructor')->findOrFail($user_id);

        $instructor->forceFill(['status' => '1'])->save();

        try {
            Mail::to($instructor->email)->send(new ApprovedMail($instructor));
        } catch (\Throwable $e) {
            report($e);
        }

        $notification = array(
            'message' => 'Instructor approved successfully!',
            'alert-type' => 'success'
        );

        return redirect()->route('all.instructor')->with($notification);

    }

    public function InstructorRejected(Request $request, $user_id){
        // Only a pending instructor application can be rejected (and deleted).
        $instructor = User::where('role', 'instructor')->where('status', '0')->findOrFail($user_id);

        try {
            // Plain data, not the model: the account is deleted right after, before the queued mail runs.
            Mail::to($instructor->email)->send(new RejectedMail((object) ['name' => $instructor->name]));
        } catch (\Throwable $e) {
            report($e);
        }

        $instructor->delete();

        $notification = array(
            'message' => 'Instructor Rejected successfully!',
            'alert-type' => 'info'
        );

        return redirect()->route('pending.instructor')->with($notification);

    }


    /** Admin download of an instructor applicant's CV (stored privately). */
    public function InstructorCv($id)
    {
        $profile = InstructorProfile::findOrFail($id);
        $path = Uploads::absolutePath($profile->curriculum_vitae);
        abort_unless($path && is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function UpdateUserStatus(Request $request)
    {
        $request->validate([
            'user_id' => ['required', 'integer'],
            'is_checked' => ['nullable', 'in:0,1'],
        ]);

        // Only students and instructors; admins are managed on the admin pages.
        $user = User::whereIn('role', ['user', 'instructor'])->find($request->input('user_id'));
        if($user) {
            $user->status = (string) $request->input('is_checked', '0');
            $user->save();
        }

        return response()->json(['message' => 'User Status Updated Successfully']);
    }

    public function AdminAllCourse()
    {
        $course = Course::latest()->get();
        return view('admin.backend.courses.all_course', compact('course'));
    }

    public function UpdateCourseStatus(Request $request)
    {
        $data = $request->validate([
            'course_id' => ['required', 'integer'],
            'is_checked' => ['required', 'in:0,1'],
        ]);

        $course = Course::findOrFail($data['course_id']);
        $course->status = (int) $data['is_checked'];
        $course->save();

        return response()->json(['message' => 'Course Status Updated Successfully']);
    }

    public function AdminCourseDetails($id)
    {
        $course = Course::findOrFail($id);
        return view('admin.backend.courses.course_details', compact('course'));
    }

    public function AllAdmin()
    {
        $alladmin = User::where('role', 'admin')->get();
        return view('admin.backend.pages.admin.all_admin',compact('alladmin'));
    }

    public function AddAdmin()
    {
        $roles = Role::all();
        return view('admin.backend.pages.admin.add_admin',compact('roles'));
    }

    private function adminRules(?int $ignoreId = null): array
    {
        return [
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($ignoreId)],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'roles' => ['required', 'integer', 'exists:roles,id'],
        ];
    }

    /** Admin account (role=admin); other users are managed elsewhere. */
    private function adminUser($id): User
    {
        return User::where('role', 'admin')->findOrFail($id);
    }

    public function StoreAdmin(Request $request)
    {
        $request->validate($this->adminRules() + ['password' => ['required', 'string', 'min:8']]);
        $role = Role::findById($request->roles);

        $user = new User();
        $user->username = $request->username;
        $user->name = $request->name;
        $user->email = $request->email;
        $user->phone = $request->phone;
        $user->address = $request->address;
        $user->password = Hash::make($request->password);
        $user->role = 'admin';
        $user->status = '1';
        $user->save();

        $user->assignRole($role);

        $notification = array(
            'message' => 'New Admin Inserted Successfully!',
            'alert-type' => 'success'
        );

         return redirect()->route('all.admin')->with($notification);
    }

    public function EditAdmin($id)
    {
        $user = $this->adminUser($id);
        $roles = Role::all();
        return view('admin.backend.pages.admin.edit_admin', compact('user','roles'));
    }

    public function UpdateAdmin(Request $request, $id)
    {
        $user = $this->adminUser($id);
        $request->validate($this->adminRules($user->id));
        $role = Role::findById($request->roles);

        $user->username = $request->username;
        $user->name = $request->name;
        $user->email = $request->email;
        $user->phone = $request->phone;
        $user->address = $request->address;
        $user->role = 'admin';
        $user->status = '1';
        $user->save();

        $user->roles()->detach();
        $user->assignRole($role);

        $notification = array(
            'message' => 'Admin Updated Successfully!',
            'alert-type' => 'success'
        );

        return redirect()->route('all.admin')->with($notification);
    }

    public function DeleteAdmin($id)
    {
        $user = $this->adminUser($id);

        if ((int) $user->id === (int) Auth::id()) {
            return redirect()->back()->with(['message' => 'You cannot delete your own account.', 'alert-type' => 'error']);
        }
        if (\App\Models\Order::where('user_id', $user->id)->exists() || Course::where('instructor_id', $user->id)->exists()) {
            return redirect()->back()->with(['message' => 'This account has orders or courses and cannot be deleted.', 'alert-type' => 'error']);
        }
        if ($user->hasRole('Super Admin') && User::role('Super Admin')->count() <= 1) {
            return redirect()->back()->with(['message' => 'The last Super Admin cannot be deleted.', 'alert-type' => 'error']);
        }

        $user->delete();

        $notification = array(
            'message' => 'Admin Deleted Successfully!',
            'alert-type' => 'success'
        );

        return redirect()->back()->with($notification);
    }
}
