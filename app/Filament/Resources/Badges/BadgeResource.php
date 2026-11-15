<?php

namespace App\Filament\Resources\Badges;

use App\Filament\Resources\Badges\Pages\CreateBadge;
use App\Filament\Resources\Badges\Pages\EditBadge;
use App\Filament\Resources\Badges\Pages\ListBadges;
use App\Models\Badge;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BadgeResource extends \Filament\Resources\Resource
{
    protected static ?string $model = Badge::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-trophy';

    protected static string|\UnitEnum|null $navigationGroup = 'Game content';

    protected static ?string $navigationLabel = 'Badges';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Badge details')->schema([
                TextInput::make('name')->required()->maxLength(60),
                TextInput::make('slug')->required()->maxLength(80)->unique(ignoreRecord: true)
                    ->disabled(fn (?Badge $record): bool => $record !== null)
                    ->helperText('Stable identifier used by the game award rules. Keep it unchanged after creation.'),
                TextInput::make('emoji')->label('Badge icon / emoji')->required()->default('🏅')->maxLength(12),
                Select::make('award_rule')
                    ->label('Automatic award rule')
                    ->options([
                        'on_win' => 'Every successful win',
                        'first_win' => 'Player’s first claimed win',
                        'win_under_time' => 'Win within a time limit',
                        'win_first_attempt' => 'Win on the first guess',
                        'on_loss' => 'Puzzle loss',
                        'manual' => 'Manual award only',
                    ])
                    ->default('manual')->required()->native(false)->live()
                    ->helperText('Choose when the game engine should award this badge.'),
                TextInput::make('threshold_seconds')
                    ->label('Time threshold (seconds)')
                    ->numeric()->integer()->minValue(1)->maxValue(3600)->nullable()
                    ->required(fn (Get $get): bool => $get('award_rule') === 'win_under_time')
                    ->visible(fn (Get $get): bool => $get('award_rule') === 'win_under_time')
                    ->helperText('Used only for “Win within a time limit”. The player must solve in this time or less.'),
                Textarea::make('description')->required()->rows(3)->maxLength(180)->columnSpanFull(),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('emoji')->label('Icon'),
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('slug')->searchable()->copyable(),
                TextColumn::make('award_rule')->label('Award rule')->badge()->formatStateUsing(fn (string $state): string => match ($state) {
                    'on_win' => 'Every win',
                    'first_win' => 'First claimed win',
                    'win_under_time' => 'Time challenge',
                    'win_first_attempt' => 'First guess',
                    'on_loss' => 'On loss',
                    default => 'Manual',
                }),
                TextColumn::make('threshold_seconds')->label('Time limit')->formatStateUsing(fn (?int $state): string => $state ? $state.' sec' : '—'),
                TextColumn::make('description')->limit(60)->wrap(),
                TextColumn::make('players_count')->label('Awards')->counts('players')->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->visible(fn (Badge $record): bool => ! $record->players()->exists()),
            ])
            ->defaultSort('name');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBadges::route('/'),
            'create' => CreateBadge::route('/create'),
            'edit' => EditBadge::route('/{record}/edit'),
        ];
    }
}
