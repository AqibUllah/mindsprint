<?php

namespace App\Filament\Resources\GuestPuzzleAttempts;

use App\Filament\Resources\GuestPuzzleAttempts\Pages\ListGuestPuzzleAttempts;
use App\Models\GuestPuzzleAttempt;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class GuestPuzzleAttemptResource extends \Filament\Resources\Resource
{
    protected static ?string $model = GuestPuzzleAttempt::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-finger-print';

    protected static string|\UnitEnum|null $navigationGroup = 'Game activity';

    protected static ?string $navigationLabel = 'Guest entries';

    protected static ?int $navigationSort = 3;

    public static function getPages(): array
    {
        return [
            'index' => ListGuestPuzzleAttempts::route('/'),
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
                TextColumn::make('puzzle.title')->label('Puzzle')->searchable()->sortable(),
                TextColumn::make('gameSession.status')->label('Entry status')->badge()->color(fn (?string $state): string => match ($state) {
                    'won' => 'success', 'playing' => 'info', 'lost' => 'danger', default => 'gray',
                }),
                TextColumn::make('gameSession.attempts_count')->label('Guesses used')->numeric(),
                TextColumn::make('gameSession.score')->label('Score')->numeric(),
                TextColumn::make('created_at')->label('Entry created')->dateTime('d M Y, H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('puzzle_id')->label('Puzzle')->relationship('puzzle', 'title'),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        // Never expose visitor_token_hash in the admin table.
        return parent::getEloquentQuery()->with(['puzzle', 'gameSession']);
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
