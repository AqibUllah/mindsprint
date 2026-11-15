<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('puzzles', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->text('description');
            $table->string('game_type', 40);
            $table->string('difficulty', 20)->default('medium');
            $table->unsignedSmallInteger('time_limit_seconds')->default(180);
            $table->unsignedSmallInteger('max_attempts')->default(8);
            $table->json('public_data');
            // The model encrypts this attribute before it reaches the database.
            $table->longText('solution');
            $table->boolean('is_active')->default(false)->index();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('players', function (Blueprint $table) {
            $table->id();
            $table->string('display_name', 32);
            $table->char('visitor_token_hash', 64)->unique();
            $table->string('avatar_path')->nullable();
            $table->timestamps();
        });

        Schema::create('badges', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name', 60);
            $table->string('description', 180);
            $table->string('emoji', 12)->default('🏅');
            $table->timestamps();
        });

        Schema::create('game_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('puzzle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('player_id')->nullable()->constrained()->nullOnDelete();
            $table->char('visitor_token_hash', 64)->index();
            $table->string('status', 20)->default('playing')->index();
            $table->unsignedSmallInteger('attempts_count')->default(0);
            $table->unsignedInteger('score')->default(0);
            $table->unsignedInteger('elapsed_seconds')->default(0);
            $table->json('awarded_badges')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('claimed_at')->nullable();
            $table->timestamps();
            $table->index(['puzzle_id', 'status', 'score']);
            $table->index(['player_id', 'puzzle_id', 'status']);
        });

        Schema::create('game_guesses', function (Blueprint $table) {
            $table->id();
            $table->uuid('game_session_id');
            $table->foreign('game_session_id')->references('id')->on('game_sessions')->cascadeOnDelete();
            $table->string('guess', 64);
            $table->boolean('is_correct');
            $table->unsignedSmallInteger('attempt_number');
            $table->timestamp('submitted_at');
            $table->timestamps();
            $table->index(['game_session_id', 'attempt_number']);
        });

        Schema::create('player_badges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('player_id')->constrained()->cascadeOnDelete();
            $table->foreignId('badge_id')->constrained()->cascadeOnDelete();
            $table->uuid('game_session_id')->nullable();
            $table->foreign('game_session_id')->references('id')->on('game_sessions')->nullOnDelete();
            $table->timestamp('awarded_at');
            $table->timestamps();
            $table->unique(['player_id', 'badge_id', 'game_session_id'], 'player_badges_unique_award');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('player_badges');
        Schema::dropIfExists('game_guesses');
        Schema::dropIfExists('game_sessions');
        Schema::dropIfExists('badges');
        Schema::dropIfExists('players');
        Schema::dropIfExists('puzzles');
    }
};
