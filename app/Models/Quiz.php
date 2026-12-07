<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Quiz extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'options' => 'array',
    ];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    /** Unit of the question; null = final quiz of the course. */
    public function section()
    {
        return $this->belongsTo(CourseSection::class, 'section_id');
    }

    public static function getQuestionCountByCourse()
    {
        return self::select('course_id', DB::raw('COUNT(*) as total_questions'))
            ->groupBy('course_id')
            ->get();
    }

    /**
     * Answer choices as a plain list. Older rows were JSON-encoded twice
     * (a JSON string inside the JSON column), so decode once more if needed.
     */
    public function optionList(): array
    {
        $options = $this->options;
        if (is_string($options)) {
            $options = json_decode($options, true);
        }

        return is_array($options) ? array_values(array_map('strval', $options)) : [];
    }

    /** Stored path relative to public/ ("quizzes_audio/x.mp3"); old rows hold a full URL. */
    public function audioRelativePath(): ?string
    {
        if (! $this->audio_path) {
            return null;
        }

        return 'quizzes_audio/'.basename(parse_url($this->audio_path, PHP_URL_PATH) ?: $this->audio_path);
    }

    public function audioUrl(): ?string
    {
        $path = $this->audioRelativePath();

        return $path ? asset($path) : null;
    }
}
