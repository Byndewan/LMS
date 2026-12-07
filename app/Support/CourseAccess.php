<?php

namespace App\Support;

use App\Models\Course;
use App\Models\Order;
use App\Models\User;

/**
 * Who may open a course's paid content (lectures, videos, quiz):
 * admins, the course's own instructor, and students with a confirmed payment.
 */
class CourseAccess
{
    public static function canView(?User $user, Course|int $course): bool
    {
        if (! $user) {
            return false;
        }

        $course = $course instanceof Course ? $course : Course::find($course);
        if (! $course) {
            return false;
        }

        if ($user->role === 'admin') {
            return true;
        }

        if ((int) $course->instructor_id === (int) $user->id) {
            return true;
        }

        return self::hasPurchased($user, $course->id);
    }

    /** True when the user has an order for the course whose payment is confirmed. */
    public static function hasPurchased(User $user, int $courseId): bool
    {
        return Order::where('user_id', $user->id)
            ->where('course_id', $courseId)
            ->whereHas('payment', fn ($q) => $q->where('status', 'confirm'))
            ->exists();
    }
}
