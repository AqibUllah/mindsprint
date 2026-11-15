<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class LeaderboardService
{
    /**
     * Sum each player's best score per puzzle, preventing repeated farming of one puzzle.
     *
     * @return list<array{id: int, name: string, avatar_url: string|null, score: int, puzzles_solved: int}>
     */
    public function topPlayers(int $limit = 3): array
    {
        return $this->rankedPlayers($limit);
    }

    public function rankForPlayer(?int $playerId): ?int
    {
        if (! $playerId) {
            return null;
        }

        foreach ($this->rankedPlayers() as $index => $player) {
            if ((int) $player['id'] === $playerId) {
                return $index + 1;
            }
        }

        return null;
    }

    /** @return list<array{id: int, name: string, avatar_url: string|null, score: int, puzzles_solved: int}> */
    private function rankedPlayers(int $limit = 10000): array
    {
        $bestPerPuzzle = DB::table('game_sessions')
            ->select('player_id', 'puzzle_id')
            ->selectRaw('MAX(score) AS best_score')
            ->whereNotNull('player_id')
            ->where('status', 'won')
            ->groupBy('player_id', 'puzzle_id');

        $players = DB::query()
            ->fromSub($bestPerPuzzle, 'best_scores')
            ->join('players', 'players.id', '=', 'best_scores.player_id')
            ->select('players.id', 'players.display_name', 'players.avatar_path')
            ->selectRaw('SUM(best_scores.best_score) AS total_score')
            ->selectRaw('COUNT(*) AS puzzles_solved')
            ->groupBy('players.id', 'players.display_name', 'players.avatar_path')
            ->orderByDesc('total_score')
            ->orderBy('players.id')
            ->limit($limit)
            ->get()
            ->map(fn ($player) => [
                'id' => (int) $player->id,
                'name' => (string) $player->display_name,
                'avatar_url' => $player->avatar_path ? Storage::disk('public')->url($player->avatar_path) : null,
                'score' => (int) $player->total_score,
                'puzzles_solved' => (int) $player->puzzles_solved,
            ])->all();

        return array_values($players);
    }
}
