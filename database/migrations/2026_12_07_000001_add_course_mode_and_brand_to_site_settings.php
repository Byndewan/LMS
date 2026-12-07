<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Site-wide course mode (docs/RENCANA-FULL-DINAMIS.md, F0):
 *  - multi: every category is shown (current behaviour);
 *  - single: only the courses of one category are shown on the public site.
 * Plus the brand colour the admin can change.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $t) {
            $t->string('course_mode', 10)->default('multi')->after('copyright');
            // restrict: the category used by single mode cannot be deleted (CategoryController also says why).
            $t->foreignId('single_category_id')->nullable()->after('course_mode')
                ->constrained('categories')->restrictOnDelete();
            $t->string('brand_color', 7)->default('#5B3FD9')->after('single_category_id');
        });

        // The app always reads row 1; make sure it exists.
        if (! DB::table('site_settings')->exists()) {
            DB::table('site_settings')->insert(['id' => 1, 'course_mode' => 'multi', 'brand_color' => '#5B3FD9']);
        }
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $t) {
            $t->dropForeign(['single_category_id']);
            $t->dropColumn(['course_mode', 'single_category_id', 'brand_color']);
        });
    }
};
