<?php

namespace App\Filament\Resources\GameGuesses;

use App\Filament\Resources\GameGuesses\Pages\ListGameGuesses;
use App\Models\GameGuess;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class GameGuessResource extends \Filament\Resources\Resource
{
    protected static ?string $model = GameGuess::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-list-bullet';

    protected static string|\UnitEnum|null $navigationGroup = 'Game activity';

    protected static ?string $navigationLabel = 'Guess history';

    protected static ?int $navigationSort = 2;

    public static function getPages(): array
    {
        return [
            'index' => ListGameGuesses::route('/'),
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
                TextColumn::make('gameSession.puzzle.title')->label('Puzzle')->searchable(),
                TextColumn::make('gameSession.player.display_name')->label('Player')->placeholder('Guest'),
                TextColumn::make('game_session_id')->label('Session ID')->limit(12)->copyable(),
                TextColumn::make('attempt_number')->label('Attempt #')->numeric()->sortable(),
                TextColumn::make('guess')->searchable()->copyable(),
                TextColumn::make('is_correct')->label('Result')->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Correct' : 'Incorrect')
                    ->color(fn (bool $state): string => $state ? 'success' : 'danger'),
                TextColumn::make('submitted_at')->dateTime('d M Y, H:i:s')->sortable(),
            ])
            ->filters([
                SelectFilter::make('is_correct')->label('Result')->options([1 => 'Correct', 0 => 'Incorrect']),
            ])
            ->defaultSort('submitted_at', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['gameSession.puzzle', 'gameSession.player']);
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
