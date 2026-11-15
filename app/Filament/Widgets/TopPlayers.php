<?php

namespace App\Filament\Widgets;

use App\Models\Player;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Facades\DB;

class TopPlayers extends TableWidget
{
    protected static ?int $sort = 2;

    protected static ?string $heading = 'Leaderboard leaders';

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $bestPerPuzzle = DB::table('game_sessions')
            ->select('player_id', 'puzzle_id')
            ->selectRaw('MAX(score) AS best_score')
            ->whereNotNull('player_id')
            ->where('status', 'won')
            ->groupBy('player_id', 'puzzle_id');

        $totals = DB::query()
            ->fromSub($bestPerPuzzle, 'best_scores')
            ->select('player_id')
            ->selectRaw('SUM(best_score) AS total_score')
            ->selectRaw('COUNT(*) AS puzzles_solved')
            ->groupBy('player_id');

        $players = Player::query()
            ->joinSub($totals, 'leaderboard_totals', 'leaderboard_totals.player_id', '=', 'players.id')
            ->select('players.*')
            ->selectRaw('leaderboard_totals.total_score AS total_score')
            ->selectRaw('leaderboard_totals.puzzles_solved AS puzzles_solved')
            ->orderByDesc('leaderboard_totals.total_score')
            ->limit(10);

        return $table
            ->query($players)
            ->columns([
                ImageColumn::make('avatar_path')
                    ->label('Avatar')
                    ->disk('public')
                    ->circular(),
                TextColumn::make('display_name')
                    ->label('Player')
                    ->searchable(),
                TextColumn::make('total_score')
                    ->label('Total score')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('puzzles_solved')
                    ->label('Puzzles solved')
                    ->numeric(),
            ])
            ->paginated(false);
    }
}
