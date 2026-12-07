<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Creates the single settings rows (id = 1) that the site header/footer and the admin
 * "Site Setting" / "SMTP Setting" pages read and update. Without them a fresh install
 * shows errors on every page. Existing rows are left untouched.
 */
class SettingsTableSeeder extends Seeder
{
    public function run(): void
    {
        if (! DB::table('site_settings')->where('id', 1)->exists()) {
            DB::table('site_settings')->insert([
                'id' => 1,
                'logo' => null,
                'phone' => null,
                'email' => null,
                'address' => null,
                'facebook' => null,
                'twitter' => null,
                'copyright' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Empty SMTP row: AppServiceProvider then keeps using the MAIL_* values from .env.
        if (! DB::table('smtp_settings')->where('id', 1)->exists()) {
            DB::table('smtp_settings')->insert([
                'id' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
