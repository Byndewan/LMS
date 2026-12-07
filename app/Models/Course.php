<?php

namespace App\Models;

use App\Support\SiteMode;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Course extends Model
{
    use HasFactory;
    protected $guarded = [];

    protected $casts = [
        'sequential' => 'boolean',
        'pass_mark' => 'integer',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id', 'id');
    }
    public function subcategory()
    {
        return $this->belongsTo(SubCategory::class, 'subcategory_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'instructor_id', 'id');
    }

    public function instructorDescription()
    {
        return $this->hasOne(InstructorDescription::class, 'instructor_id');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class, 'course_id', 'id');
    }

    public function goals()
    {
        return $this->hasMany(Course_goal::class, 'course_id', 'id');
    }

    public function sections()
    {
        // Units of the learning path, in the instructor's order.
        return $this->hasMany(CourseSection::class, 'course_id')->orderBy('sort_order')->orderBy('id');
    }

    public function lectures()
    {
        return $this->hasMany(CourseLecture::class, 'course_id');
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'course_id');
    }

    /** Adds students_count: distinct buyers with a confirmed payment. */
    public function scopeWithStudentCount($query)
    {
        return $query->withCount(['orders as students_count' => fn ($q) => $q
            ->select(DB::raw('COUNT(DISTINCT orders.user_id)'))
            ->whereHas('payment', fn ($p) => $p->where('status', 'confirm'))]);
    }

    /** Price the student pays: the discount price when there is a valid one. */
    public function getPriceAttribute(): float
    {
        $discount = $this->discount_price;
        if ($discount !== null && $discount !== '' && (float) $discount >= 0 && (float) $discount < (float) $this->selling_price) {
            return (float) $discount;
        }

        return (float) $this->selling_price;
    }

    public function getHasDiscountAttribute(): bool
    {
        return $this->price < (float) $this->selling_price;
    }

    /** Price for display: "$300" or "$19.50"; "Gratis" when free. */
    public static function formatPrice($amount): string
    {
        $amount = (float) $amount;
        if ($amount <= 0) {
            return 'Gratis';
        }

        return '$'.(fmod($amount, 1.0) == 0.0 ? number_format($amount, 0, '.', ',') : number_format($amount, 2, '.', ','));
    }

    public function getUrlAttribute(): string
    {
        return url('course/details/'.$this->id.'/'.$this->course_name_slug);
    }

    /**
     * Adds review_count and review_avg (approved reviews only) in the same query,
     * instead of two extra queries per course card.
     */
    /**
     * Courses the public site may show and sell: approved, and in single mode only
     * those of the chosen category (see App\Support\SiteMode).
     */
    public function scopeVisibleOnSite($query)
    {
        $query->where('status', 1);
        if ($categoryId = SiteMode::categoryId()) {
            $query->where('category_id', $categoryId);
        }

        return $query;
    }

    public function scopeWithRatingSummary($query)
    {
        $approved = fn ($q) => $q->where('status', 1);

        return $query
            ->withCount(['reviews as review_count' => $approved])
            ->withAvg(['reviews as review_avg' => $approved], 'rating');
    }

    /** Discount in percent; 0 when there is no discount or no selling price (avoids division by zero). */
    public function getDiscountPercentAttribute(): float
    {
        if (empty($this->selling_price) || $this->discount_price === null) {
            return 0;
        }

        return (($this->selling_price - $this->discount_price) / $this->selling_price) * 100;
    }
}
