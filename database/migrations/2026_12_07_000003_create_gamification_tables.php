<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Gamification (docs/RENCANA-FULL-DINAMIS.md, F3). XP is only ever written by the server
 * (App\Services\Gamification), once per source: the unique key on xp_events makes
 * repeating a lesson or a quiz worth nothing.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('xp_total')->default(0)->after('status');
            $table->unsignedInteger('current_streak')->default(0)->after('xp_total');
            $table->unsignedInteger('longest_streak')->default(0)->after('current_streak');
            $table->date('last_activity_date')->nullable()->after('longest_streak');
            $table->unsignedSmallInteger('daily_goal_xp')->default(20)->after('last_activity_date');
            $table->boolean('leaderboard_hidden')->default(false)->after('daily_goal_xp');
        });

        Schema::create('xp_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('source_type', 40);
            $table->unsignedBigInteger('source_id');
            $table->unsignedSmallInteger('xp');
            $table->date('awarded_on'); // learner's day (Asia/Jakarta)
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unique(['user_id', 'source_type', 'source_id']);
            $table->index(['awarded_on', 'user_id']);
        });

        Schema::create('badges', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name');
            $table->string('description');
            $table->string('icon', 20)->default('medal');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('user_badges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('badge_id')->constrained()->cascadeOnDelete();
            $table->timestamp('awarded_at')->useCurrent();
            $table->unique(['user_id', 'badge_id']);
        });

        $now = now();
        $badges = [
            ['first_lesson', 'Langkah pertama', 'Menyelesaikan pelajaran pertama.', 'play'],
            ['first_unit', 'Unit pertama', 'Lulus quiz unit pertama.', 'check'],
            ['perfect_quiz', 'Sempurna', 'Mendapat nilai 100 di sebuah quiz.', 'star'],
            ['first_course', 'Course tamat', 'Menyelesaikan seluruh course.', 'trophy'],
            ['streak_3', 'Streak 3 hari', 'Belajar 3 hari berturut-turut.', 'flame'],
            ['streak_7', 'Streak 7 hari', 'Belajar 7 hari berturut-turut.', 'flame'],
            ['streak_30', 'Streak 30 hari', 'Belajar 30 hari berturut-turut.', 'flame'],
            ['xp_500', '500 XP', 'Mengumpulkan 500 XP.', 'bolt'],
            ['xp_2000', '2.000 XP', 'Mengumpulkan 2.000 XP.', 'bolt'],
        ];
        foreach ($badges as $i => [$code, $name, $description, $icon]) {
            DB::table('badges')->insert(compact('code', 'name', 'description', 'icon') + [
                'sort_order' => $i + 1, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_badges');
        Schema::dropIfExists('badges');
        Schema::dropIfExists('xp_events');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn([
            'xp_total', 'current_streak', 'longest_streak', 'last_activity_date', 'daily_goal_xp', 'leaderboard_hidden',
        ]));
    }
};
