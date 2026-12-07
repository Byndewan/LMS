<?php

namespace App\Models;

use App\Support\SiteMode;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function courses()
    {
        return $this->hasMany(Course::class, 'category_id', 'id');
    }

    /** Categories the public site shows: all in multi mode, only the chosen one in single mode. */
    public function scopeVisibleOnSite($query)
    {
        if ($categoryId = SiteMode::categoryId()) {
            $query->whereKey($categoryId);
        }

        return $query;
    }
}
