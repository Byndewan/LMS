<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One sitting of a quiz (F4). The first answer to each question is locked. */
class QuizAttempt extends Model
{
    protected $guarded = [];

    protected $casts = [
        'question_ids' => 'array',
        'answers' => 'array',
        'submitted_at' => 'datetime',
    ];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function section()
    {
        return $this->belongsTo(CourseSection::class, 'section_id');
    }
}
