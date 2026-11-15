<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guest_puzzle_attempts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('puzzle_id')->index();
            $table->char('visitor_token_hash', 64);
            $table->uuid('game_session_id')->unique();
            $table->timestamps();

            // One guest identity can start a particular puzzle only once.
            // The unique key is also the concurrency guard for simultaneous requests.
            $table->unique(
                ['puzzle_id', 'visitor_token_hash'],
                'guest_puzzle_attempts_puzzle_visitor_unique',
            );

            $table->foreign('game_session_id')
                ->references('id')
                ->on('game_sessions')
                ->cascadeOnDelete();
        });

        // Backfill sessions created before this protection was installed. Prefer
        // the best historical win, then an active run, then the earliest loss.
        $seen = [];
        DB::table('game_sessions')
            ->select(['id', 'puzzle_id', 'visitor_token_hash'])
            ->selectRaw("CASE WHEN status = 'won' THEN 0 WHEN status = 'playing' THEN 1 ELSE 2 END AS status_priority")
            ->orderBy('puzzle_id')
            ->orderBy('visitor_token_hash')
            ->orderBy('status_priority')
            ->orderByDesc('score')
            ->orderBy('created_at')
            ->orderBy('id')
            ->chunk(500, function ($sessions) use (&$seen): void {
                foreach ($sessions as $session) {
                    $key = $session->puzzle_id.':'.$session->visitor_token_hash;
                    if (isset($seen[$key])) {
                        continue;
                    }

                    DB::table('guest_puzzle_attempts')->insert([
                        'puzzle_id' => $session->puzzle_id,
                        'visitor_token_hash' => $session->visitor_token_hash,
                        'game_session_id' => $session->id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $seen[$key] = true;
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('guest_puzzle_attempts');
    }
};
