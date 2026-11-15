<?php

namespace App\Http\Controllers;

use App\GameEngines\GameEngineRegistry;
use App\Models\GameSession;
use App\Models\GuestPuzzleAttempt;
use App\Models\Player;
use App\Models\Puzzle;
use App\Services\GuestIdentity;
use App\Services\LeaderboardService;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(GuestIdentity $identity, LeaderboardService $leaderboard, GameEngineRegistry $engines): Response
    {
        $attempts = GuestPuzzleAttempt::query()
            ->with('gameSession:id,status')
            ->where('visitor_token_hash', $identity->tokenHash())
            ->get()
            ->keyBy('puzzle_id');

        $puzzles = Puzzle::published()
            ->orderBy('created_at')
            ->get([
                'id', 'slug', 'title', 'description', 'game_engine',
                'difficulty', 'time_limit_seconds', 'max_attempts',
            ])
            ->map(function (Puzzle $puzzle) use ($attempts, $engines) {
                $attempt = $attempts->get($puzzle->id);

                return [
                    'id' => $puzzle->id,
                    'slug' => $puzzle->slug,
                    'title' => $puzzle->title,
                    'description' => $puzzle->description,
                    'game_engine' => $puzzle->game_engine,
                    'engine_label' => $engines->has((string) $puzzle->game_engine)
                        ? $engines->get((string) $puzzle->game_engine)->label()
                        : ucwords(str_replace('_', ' ', (string) $puzzle->game_engine)),
                    'difficulty' => $puzzle->difficulty,
                    'time_limit_seconds' => $puzzle->time_limit_seconds,
                    'max_attempts' => $puzzle->max_attempts,
                    'play_url' => route('mindsprint.start', $puzzle->slug),
                    'attempt_status' => $attempt?->gameSession?->status,
                    'attempt_url' => $attempt?->gameSession
                        ? route('mindsprint.play', $attempt->game_session_id)
                        : null,
                ];
            });

        return Inertia::render('mindsprint/Home', [
            'puzzles' => $puzzles,
            'topPlayers' => $leaderboard->topPlayers(3),
            'stats' => [
                'active_puzzles' => $puzzles->count(),
                'players' => Player::query()->count(),
                'solves' => GameSession::query()->where('status', 'won')->count(),
            ],
        ]);
    }
}
