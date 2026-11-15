<?php

namespace App\Filament\Resources\GameSessions;

use App\Filament\Resources\GameSessions\Pages\ListGameSessions;
use App\Models\GameSession;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class GameSessionResource extends \Filament\Resources\Resource
{
    protected static ?string $model = GameSession::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-play-circle';

    protected static string|\UnitEnum|null $navigationGroup = 'Game activity';

    protected static ?string $navigationLabel = 'Game sessions';

    protected static ?int $navigationSort = 1;

    public static function getPages(): array
    {
        return [
            'index' => ListGameSessions::route('/'),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('Session')->copyable()->limit(12)->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('puzzle.title')->label('Puzzle')->searchable()->sortable(),
                TextColumn::make('player.display_name')->label('Player')->placeholder('Guest / unclaimed')->searchable(),
                TextColumn::make('status')->badge()->color(fn (string $state): string => match ($state) {
                    'won' => 'success', 'playing' => 'info', 'lost' => 'danger', default => 'gray',
                }),
                TextColumn::make('attempts_count')->label('Guesses')->numeric()->sortable(),
                TextColumn::make('score')->numeric()->sortable(),
                TextColumn::make('elapsed_seconds')->label('Time')->formatStateUsing(fn (?int $state): string => $state === null ? '—' : gmdate('i:s', $state)),
                TextColumn::make('started_at')->label('Started')->dateTime('d M Y, H:i')->sortable(),
                TextColumn::make('completed_at')->label('Completed')->dateTime('d M Y, H:i')->placeholder('In progress'),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'playing' => 'Playing', 'won' => 'Won', 'lost' => 'Lost',
                ]),
                SelectFilter::make('puzzle_id')->label('Puzzle')->relationship('puzzle', 'title'),
            ])
            ->defaultSort('started_at', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['puzzle', 'player']);
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
