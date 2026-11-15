<?php

namespace App\Filament\Widgets;

use App\Models\GameSession;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentSessions extends TableWidget
{
    protected static ?int $sort = 3;

    protected static ?string $heading = 'Recent game activity';

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(GameSession::query()->with(['puzzle', 'player'])->latest('started_at')->limit(10))
            ->columns([
                TextColumn::make('puzzle.title')->label('Puzzle')->searchable(),
                TextColumn::make('player.display_name')->label('Player')->placeholder('Guest / unclaimed'),
                TextColumn::make('status')->badge()->color(fn (string $state): string => match ($state) {
                    'won' => 'success',
                    'playing' => 'info',
                    'lost' => 'danger',
                    default => 'gray',
                }),
                TextColumn::make('attempts_count')->label('Guesses')->numeric(),
                TextColumn::make('score')->numeric(),
                TextColumn::make('started_at')->label('Started')->dateTime('d M Y, H:i')->sortable(),
            ])
            ->paginated(false);
    }
}
