<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** A learner's progress on one lesson (status 1 = done). See App\Services\LessonProgress. */
class LectureChecklist extends Model
{
    use HasFactory;

    protected $table = 'lecture_checklists';

    protected $fillable = ['user_id', 'lecture_id', 'status', 'seconds_spent'];

    protected $casts = [
        'last_ping_at' => 'datetime',
        'completed_at' => 'datetime',
        'seconds_spent' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function lecture()
    {
        return $this->belongsTo(CourseLecture::class, 'lecture_id');
    }
}
