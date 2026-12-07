<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permissions used by the admin sidebar and the "permission:" route middleware,
 * plus a "Super Admin" role (passes every check, see AuthServiceProvider) given
 * to the seeded admin account. Safe to run more than once.
 */
class PermissionSeeder extends Seeder
{
    private const PERMISSIONS = [
        'Category' => ['category.menu', 'category.all', 'category.add', 'category.edit', 'category.delete'],
        'Instructor' => ['instructor.menu', 'all.instructor', 'pending.instructor'],
        'Course' => ['course.menu'],
        'Coupon' => ['coupon.menu', 'coupon.all', 'coupon.add', 'coupon.edit', 'coupon.delete'],
        'Setting' => ['setting.menu'],
        'Orders' => ['order.menu'],
        'Report' => ['report.menu'],
        'Review' => ['review.menu'],
        'Comment' => ['comment.menu'],
        'Testimonial' => ['testimonial.menu'],
        'All User' => ['all.user.menu'],
        'Blog' => ['blog.menu', 'blog.add', 'blog.edit', 'blog.delete'],
        'Role and Permission' => ['role.permission.menu'],
        'Admin' => ['admin.menu'],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $group => $names) {
            foreach ($names as $name) {
                $permission = Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
                if ($permission->group_name !== $group) {
                    $permission->forceFill(['group_name' => $group])->save();
                }
            }
        }

        $superAdmin = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        $superAdmin->syncPermissions(Permission::all());

        $admin = User::where('email', 'admin@gmail.com')->where('role', 'admin')->first();
        if ($admin && ! $admin->hasRole('Super Admin')) {
            $admin->assignRole($superAdmin);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
