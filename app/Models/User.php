<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    /**
     * Mass-assignable columns. "role" and "status" are deliberately NOT here:
     * they decide admin access and account approval, so code must set them
     * explicitly (forceFill / property), never from request data.
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'photo',
        'phone',
        'address',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_activity_date' => 'date',
        'leaderboard_hidden' => 'boolean',
        'xp_total' => 'integer',
        'current_streak' => 'integer',
        'longest_streak' => 'integer',
        'daily_goal_xp' => 'integer',
    ];

    public function xpEvents()
    {
        return $this->hasMany(XpEvent::class);
    }

    public function badges()
    {
        return $this->belongsToMany(Badge::class, 'user_badges')->withPivot('awarded_at');
    }

    // User Active Now
    public function UserOnline(){
        return Cache::has('user-is-online' . $this->id);
    }

    public static function getpermissionGroups()
    {
        $permission_groups = DB::table('permissions')->select('group_name')->groupBy('group_name')->get();
        return $permission_groups;
    }

    public static function getpermissionByGroupName($group_name)
    {
        $permissions = DB::table('permissions')
                        ->select('name','id')
                        ->where('group_name',$group_name)
                        ->get();

        return $permissions;
    }

    /** True when the role has every permission in the list (used by the role edit page). */
    public static function roleHasPermission($role,$permissions)
    {
        foreach ($permissions as $permission) {
            if (!$role->hasPermissionTo($permission->name)) {
                return false;
            }
        }

        return true;
    }

    public function courses()
    {
        return $this->hasMany(Course::class, 'instructor_id');
    }

    public function enrolledCourses()
    {
        return $this->belongsToMany(Course::class, 'orders', 'user_id', 'course_id');
    }

    public function review()
    {
        return $this->hasMany(Review::class, 'instructor_id');
    }

    public function instructorDescription()
    {
        return $this->hasOne(InstructorDescription::class, 'instructor_id');
    }

    public function lectureChecklists()
    {
        return $this->hasMany(LectureChecklist::class);
    }

    /** Public URL of the profile photo, or null (views then show the initial). */
    public function avatarUrl(): ?string
    {
        if (empty($this->photo)) {
            return null;
        }
        $folder = ['admin' => 'admin_images', 'instructor' => 'instructor_images'][$this->role] ?? 'user_images';
        $path = 'upload/'.$folder.'/'.$this->photo;

        return is_file(public_path($path)) ? asset($path) : null;
    }

    /** Name shown on public lists (leaderboard, reviews): first name + initial of the last. */
    public function publicName(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name)) ?: [];
        if (count($parts) < 2) {
            return (string) ($parts[0] ?? 'Siswa');
        }

        return $parts[0].' '.mb_substr(end($parts), 0, 1).'.';
    }

}
