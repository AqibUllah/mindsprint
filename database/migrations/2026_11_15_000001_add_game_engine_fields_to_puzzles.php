<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('puzzles', function (Blueprint $table) {
            if (! Schema::hasColumn('puzzles', 'game_engine')) {
                $table->string('game_engine', 50)->default('crack_the_code')->index();
            }
            if (! Schema::hasColumn('puzzles', 'engine_config')) {
                $table->json('engine_config')->nullable();
            }
        });

        Schema::create('game_engine_states', function (Blueprint $table) {
            $table->id();
            // Deliberately not a foreign key: connect this to your existing game-session table by ID.
            $table->unsignedBigInteger('game_session_id')->unique();
            $table->json('state')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_engine_states');

        Schema::table('puzzles', function (Blueprint $table) {
            if (Schema::hasColumn('puzzles', 'engine_config')) {
                $table->dropColumn('engine_config');
            }
            if (Schema::hasColumn('puzzles', 'game_engine')) {
                $table->dropColumn('game_engine');
            }
        });
    }
};
