<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One XP award. Unique per (user, source_type, source_id); written only by App\Services\Gamification. */
class XpEvent extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    protected $casts = [
        'awarded_on' => 'date',
        'revoked_at' => 'datetime',
        'xp' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeActive($query)
    {
        return $query->whereNull('revoked_at');
    }

    public function label(): string
    {
        return match ($this->source_type) {
            'lesson' => 'Pelajaran selesai',
            'unit_quiz' => 'Quiz unit lulus',
            'unit_quiz_perfect', 'final_quiz_perfect' => 'Bonus nilai sempurna',
            'final_quiz' => 'Quiz akhir lulus',
            'course' => 'Course tamat',
            default => $this->source_type,
        };
    }
}
