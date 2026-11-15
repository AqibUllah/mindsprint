<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('puzzles', 'game_type')) {
            foreach (DB::table('puzzles')->select(['id', 'game_type', 'game_engine'])->get() as $puzzle) {
                $legacy = trim((string) ($puzzle->game_type ?? ''));
                $current = trim((string) ($puzzle->game_engine ?? ''));

                $engine = $legacy !== ''
                    ? str_replace('-', '_', $legacy)
                    : str_replace('-', '_', $current);

                if ($engine === '') {
                    $engine = 'crack_the_code';
                }

                DB::table('puzzles')->where('id', $puzzle->id)->update(['game_engine' => $engine]);
            }

            Schema::table('puzzles', function (Blueprint $table): void {
                $table->dropColumn('game_type');
            });
        }

        if (Schema::hasTable('game_engine_states')) {
            $existing = DB::table('game_engine_states')->get();

            Schema::drop('game_engine_states');

            Schema::create('game_engine_states', function (Blueprint $table): void {
                $table->id();
                $table->uuid('game_session_id')->unique();
                $table->json('state')->nullable();
                $table->timestamps();
                $table->foreign('game_session_id')->references('id')->on('game_sessions')->cascadeOnDelete();
            });

            foreach ($existing as $row) {
                if (! DB::table('game_sessions')->where('id', $row->game_session_id)->exists()) {
                    continue;
                }

                DB::table('game_engine_states')->insert([
                    'game_session_id' => $row->game_session_id,
                    'state' => $row->state,
                    'created_at' => $row->created_at ?? now(),
                    'updated_at' => $row->updated_at ?? now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('puzzles', 'game_type')) {
            Schema::table('puzzles', function (Blueprint $table): void {
                $table->string('game_type', 40)->nullable()->after('description');
            });

            foreach (DB::table('puzzles')->select(['id', 'game_engine'])->get() as $puzzle) {
                DB::table('puzzles')->where('id', $puzzle->id)->update([
                    'game_type' => str_replace('_', '-', (string) $puzzle->game_engine),
                ]);
            }
        }

        Schema::dropIfExists('game_engine_states');

        Schema::create('game_engine_states', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('game_session_id')->unique();
            $table->json('state')->nullable();
            $table->timestamps();
        });
    }
};
