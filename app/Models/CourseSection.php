<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** A unit of the learning path. */
class CourseSection extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    /** Lessons of the unit, in order. */
    public function lectures()
    {
        return $this->hasMany(CourseLecture::class, 'section_id')->orderBy('sort_order')->orderBy('id');
    }

    /** Questions of the unit quiz (quizzes.section_id). */
    public function quizzes()
    {
        return $this->hasMany(Quiz::class, 'section_id');
    }
}
