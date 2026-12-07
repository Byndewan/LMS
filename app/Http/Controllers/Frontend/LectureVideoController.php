<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\CourseLecture;
use App\Support\CourseAccess;
use App\Support\Uploads;
use Illuminate\Support\Facades\Auth;

/**
 * Streams an uploaded lecture video only to people allowed to open the course
 * (buyer with a confirmed payment, the course's instructor, or an admin).
 * Supports HTTP Range requests, so seeking in the player works.
 */
class LectureVideoController extends Controller
{
    public function show($id)
    {
        $lecture = CourseLecture::findOrFail($id);

        abort_unless(CourseAccess::canView(Auth::user(), (int) $lecture->course_id), 403);

        $path = Uploads::absolutePath($lecture->video);
        abort_unless($path && is_file($path), 404);

        return response()->file($path, [
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
