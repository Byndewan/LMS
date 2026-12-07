<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuizResult extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    /** Unit of a unit-quiz result; null = final quiz. */
    public function section()
    {
        return $this->belongsTo(CourseSection::class, 'section_id');
    }
}
