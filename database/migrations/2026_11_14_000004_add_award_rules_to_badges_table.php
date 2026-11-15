<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('badges', function (Blueprint $table): void {
            $table->string('award_rule', 32)->default('manual')->after('emoji')->index();
            $table->unsignedSmallInteger('threshold_seconds')->nullable()->after('award_rule');
        });

        // Preserve the MVP's existing built-in badge behavior when upgrading
        // a database that already contains the original seeded badges.
        DB::table('badges')->where('slug', 'code-breaker')->update(['award_rule' => 'on_win']);
        DB::table('badges')->where('slug', 'first-victory')->update(['award_rule' => 'first_win']);
        DB::table('badges')->where('slug', 'speed-genius')->update([
            'award_rule' => 'win_under_time',
            'threshold_seconds' => 30,
        ]);
        DB::table('badges')->where('slug', 'flawless-mind')->update(['award_rule' => 'win_first_attempt']);
        DB::table('badges')->where('slug', 'never-give-up')->update(['award_rule' => 'on_loss']);
    }

    public function down(): void
    {
        Schema::table('badges', function (Blueprint $table): void {
            $table->dropIndex(['award_rule']);
            $table->dropColumn(['award_rule', 'threshold_seconds']);
        });
    }
};
