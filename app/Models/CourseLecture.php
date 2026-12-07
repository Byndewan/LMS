<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** A lesson: one node of the learning path. */
class CourseLecture extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'duration_seconds' => 'integer',
        'sort_order' => 'integer',
    ];

    public function checklists()
    {
        return $this->hasMany(LectureChecklist::class, 'lecture_id');
    }

    public function section()
    {
        return $this->belongsTo(CourseSection::class, 'section_id');
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function hasVideo(): bool
    {
        return (bool) ($this->video || $this->embedUrl());
    }

    /**
     * Embeddable https URL for the "url" lesson type. YouTube and Vimeo page links are
     * turned into their player URLs; anything that is not https is refused.
     */
    public function embedUrl(): ?string
    {
        $url = trim((string) $this->url);
        if ($url === '' || ! str_starts_with(strtolower($url), 'https://')) {
            return null;
        }
        if (preg_match('~(?:youtube\.com/watch\?(?:.*&)?v=|youtu\.be/|youtube\.com/shorts/)([A-Za-z0-9_-]{6,})~', $url, $m)) {
            return 'https://www.youtube-nocookie.com/embed/'.$m[1];
        }
        if (! str_contains($url, 'player.vimeo.com') && preg_match('~vimeo\.com/(\d+)~', $url, $m)) {
            return 'https://player.vimeo.com/video/'.$m[1];
        }

        return $url;
    }

    /** Text content: sanitised HTML when it holds tags, otherwise plain text with line breaks. */
    public function contentHtml(): string
    {
        $content = (string) $this->content;
        if ($content === '') {
            return '';
        }
        if ($content !== strip_tags($content)) {
            return \App\Support\Html::clean($content);
        }

        return nl2br(e($content));
    }

    /**
     * Seconds the server must see the learner on the lesson before it can be
     * marked done (config/gamification.php, "lesson").
     */
    public function requiredSeconds(): int
    {
        $cfg = config('gamification.lesson');

        if ($this->hasVideo()) {
            $needed = $this->duration_seconds
                ? (int) ceil($this->duration_seconds * $cfg['watch_ratio'])
                : $cfg['min_seconds_video'];
        } else {
            $needed = $cfg['min_seconds_text'];
        }

        return max(0, min($needed, $cfg['max_required_seconds']));
    }
}
