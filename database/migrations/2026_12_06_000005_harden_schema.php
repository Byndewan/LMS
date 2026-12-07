<?php

use App\Support\Uploads;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Schema clean-up from docs/ANALISIS.md section 3:
 *  - relation columns become BIGINT UNSIGNED (same type as the ids) with foreign keys and indexes;
 *  - dates stored as text become real date/timestamp columns;
 *  - payments get a currency (Midtrans = IDR) and order prices are always USD;
 *  - the SMTP password is stored encrypted;
 *  - a user can wishlist a course only once.
 */
return new class extends Migration
{
    /**
     * [table, column, referenced table, on delete, nullable]
     * "restrict" keeps money/history rows (orders, courses) from losing their parent.
     */
    private const FOREIGN_KEYS = [
        ['blog_posts', 'blogcat_id', 'blog_categories', 'restrict', false],
        ['chat_messages', 'sender_id', 'users', 'cascade', true],
        ['chat_messages', 'receiver_id', 'users', 'cascade', true],
        ['coupons', 'course_id', 'courses', 'cascade', true],
        ['coupons', 'instructor_id', 'users', 'cascade', true],
        ['courses', 'category_id', 'categories', 'restrict', false],
        ['courses', 'instructor_id', 'users', 'restrict', false],
        ['course_goals', 'course_id', 'courses', 'cascade', false],
        ['course_lectures', 'course_id', 'courses', 'cascade', true],
        ['course_lectures', 'section_id', 'course_sections', 'cascade', false],
        ['course_sections', 'course_id', 'courses', 'cascade', false],
        ['instructor_descriptions', 'instructor_id', 'users', 'cascade', false],
        ['instructor_profiles', 'instructor_id', 'users', 'cascade', false],
        ['orders', 'payment_id', 'payments', 'restrict', false],
        ['orders', 'user_id', 'users', 'restrict', true],
        ['orders', 'course_id', 'courses', 'restrict', true],
        ['orders', 'instructor_id', 'users', 'restrict', true],
        ['questions', 'course_id', 'courses', 'cascade', true],
        ['questions', 'user_id', 'users', 'cascade', true],
        ['questions', 'instructor_id', 'users', 'cascade', true],
        ['questions', 'parent_id', 'questions', 'cascade', true],
        ['reviews', 'instructor_id', 'users', 'cascade', true],
        ['sub_categories', 'category_id', 'categories', 'cascade', false],
        ['wishlists', 'course_id', 'courses', 'cascade', false],
        ['wishlists', 'user_id', 'users', 'cascade', false],
    ];

    /** Rate the old checkout used to turn USD course prices into IDR order prices. */
    private const OLD_MIDTRANS_RATE = 16850;

    public function up(): void
    {
        $this->removeOrphans();

        // 1. Relation columns: same type as the referenced id, then a foreign key (which adds an index).
        foreach (self::FOREIGN_KEYS as [$table, $column, , , $nullable]) {
            Schema::table($table, function (Blueprint $t) use ($column, $nullable) {
                $col = $t->unsignedBigInteger($column);
                $nullable ? $col->nullable()->change() : $col->change();
            });
        }
        foreach (self::FOREIGN_KEYS as [$table, $column, $references, $onDelete]) {
            Schema::table($table, function (Blueprint $t) use ($column, $references, $onDelete) {
                $t->foreign($column)->references('id')->on($references)->onDelete($onDelete);
            });
        }

        Schema::table('orders', fn (Blueprint $t) => $t->index(['user_id', 'course_id']));
        Schema::table('wishlists', fn (Blueprint $t) => $t->unique(['user_id', 'course_id']));

        // 2. Dates stored as text.
        DB::table('users')->where('last_seen', '')->update(['last_seen' => null]);
        Schema::table('users', fn (Blueprint $t) => $t->timestamp('last_seen')->nullable()->change());
        Schema::table('coupons', fn (Blueprint $t) => $t->date('coupon_validity')->change());

        // 3. Currency: Midtrans payments are in IDR; order lines are always USD.
        Schema::table('payments', function (Blueprint $t) {
            $t->string('currency', 3)->default('USD')->after('total_amount');
        });
        DB::table('payments')->where('payment_type', 'Midtrans')->update(['currency' => 'IDR']);
        DB::table('orders')
            ->whereIn('payment_id', DB::table('payments')->where('payment_type', 'Midtrans')->select('id'))
            ->where('price', '>=', self::OLD_MIDTRANS_RATE)
            ->update(['price' => DB::raw('ROUND(price / '.self::OLD_MIDTRANS_RATE.')')]);
        Schema::table('payments', function (Blueprint $t) {
            $t->decimal('total_amount', 15, 2)->nullable()->change();
            $t->index('created_at');
        });

        // 4. SMTP password: encrypted with APP_KEY (see SmtpSetting::password()).
        Schema::table('smtp_settings', fn (Blueprint $t) => $t->text('password')->nullable()->change());
        foreach (DB::table('smtp_settings')->whereNotNull('password')->where('password', '!=', '')->get() as $row) {
            try {
                Crypt::decryptString($row->password); // already encrypted

                continue;
            } catch (\Throwable $e) {
                DB::table('smtp_settings')->where('id', $row->id)->update(['password' => Crypt::encryptString($row->password)]);
            }
        }
    }

    /** Rows whose parent is gone would make the foreign keys fail. */
    private function removeOrphans(): void
    {
        // Profiles (and CV files) of rejected instructors whose account was deleted.
        $profiles = DB::table('instructor_profiles')
            ->whereNotIn('instructor_id', DB::table('users')->select('id'))
            ->get(['id', 'curriculum_vitae']);
        foreach ($profiles as $profile) {
            Uploads::delete($profile->curriculum_vitae);
        }
        DB::table('instructor_profiles')->whereIn('id', $profiles->pluck('id'))->delete();

        // Duplicate wishlist rows (keep the oldest) before the unique index.
        $keep = DB::table('wishlists')->selectRaw('MIN(id)')->groupBy('user_id', 'course_id');
        DB::table('wishlists')->whereNotIn('id', $keep)->delete();

        foreach (self::FOREIGN_KEYS as [$table, $column, $references, , $nullable]) {
            $orphans = DB::table($table)
                ->whereNotNull($column)
                ->whereNotIn($column, DB::table($references)->select('id'));
            $nullable ? $orphans->update([$column => null]) : $orphans->delete();
        }
    }

    public function down(): void
    {
        // Foreign keys first: MySQL may be using the composite indexes below for them.
        foreach (self::FOREIGN_KEYS as [$table, $column]) {
            Schema::table($table, fn (Blueprint $t) => $t->dropForeign([$column]));
        }

        Schema::table('smtp_settings', fn (Blueprint $t) => $t->string('password')->nullable()->change());

        Schema::table('payments', function (Blueprint $t) {
            $t->dropIndex(['created_at']);
            $t->string('total_amount')->nullable()->change();
        });
        DB::table('orders')
            ->whereIn('payment_id', DB::table('payments')->where('currency', 'IDR')->select('id'))
            ->update(['price' => DB::raw('price * '.self::OLD_MIDTRANS_RATE)]);
        Schema::table('payments', fn (Blueprint $t) => $t->dropColumn('currency'));

        Schema::table('coupons', fn (Blueprint $t) => $t->string('coupon_validity')->change());
        Schema::table('users', fn (Blueprint $t) => $t->string('last_seen')->nullable()->change());

        Schema::table('wishlists', fn (Blueprint $t) => $t->dropUnique(['user_id', 'course_id']));
        Schema::table('orders', fn (Blueprint $t) => $t->dropIndex(['user_id', 'course_id']));

        // Column types stay BIGINT UNSIGNED: widening is harmless and narrowing could lose data.
    }
};
