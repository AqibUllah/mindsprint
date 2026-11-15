<?php

namespace App\Filament\Resources\Players;

use App\Filament\Resources\Players\Pages\EditPlayer;
use App\Filament\Resources\Players\Pages\ListPlayers;
use App\Models\Badge;
use App\Models\Player;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class PlayerResource extends \Filament\Resources\Resource
{
    protected static ?string $model = Player::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static string|\UnitEnum|null $navigationGroup = 'Players & rankings';

    protected static ?string $navigationLabel = 'Players';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Public player profile')
                ->description('Guest players are created after they claim a winning result. The anonymous browser token is intentionally not editable or displayed.')
                ->schema([
                    TextInput::make('display_name')->required()->minLength(2)->maxLength(32),
                    FileUpload::make('avatar_path')
                        ->label('Avatar')
                        ->image()
                        ->disk('public')
                        ->directory('mindsprint/avatars')
                        ->visibility('public')
                        ->maxSize(2048)
                        ->imageEditor()
                        ->nullable(),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('avatar_path')->label('Avatar')->disk('public')->circular(),
                TextColumn::make('display_name')->label('Player')->searchable()->sortable(),
                TextColumn::make('total_score')->label('Leaderboard score')->numeric()->sortable(),
                TextColumn::make('puzzles_solved')->label('Puzzles solved')->numeric()->sortable(),
                TextColumn::make('game_sessions_count')->label('Entries')->counts('gameSessions')->sortable(),
                TextColumn::make('badges_count')->label('Badges')->counts('badges')->sortable(),
                TextColumn::make('created_at')->label('Joined')->dateTime('d M Y')->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('award_badge')
                    ->label('Award badge')
                    ->icon('heroicon-o-trophy')
                    ->color('success')
                    ->form([
                        Select::make('badge_id')
                            ->label('Badge')
                            ->options(fn (): array => Badge::query()->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()->required()->native(false),
                    ])
                    ->action(function (Player $record, array $data): void {
                        $badgeId = (int) $data['badge_id'];

                        if ($record->badges()->whereKey($badgeId)->exists()) {
                            return;
                        }

                        $record->badges()->attach($badgeId, [
                            'game_session_id' => null,
                            'awarded_at' => now(),
                        ]);
                    })
                    ->successNotificationTitle('Badge awarded to player'),
            ])
            ->defaultSort('total_score', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlayers::route('/'),
            'edit' => EditPlayer::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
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

        return parent::getEloquentQuery()
            ->leftJoinSub($totals, 'leaderboard_totals', 'leaderboard_totals.player_id', '=', 'players.id')
            ->select('players.*')
            ->selectRaw('COALESCE(leaderboard_totals.total_score, 0) AS total_score')
            ->selectRaw('COALESCE(leaderboard_totals.puzzles_solved, 0) AS puzzles_solved');
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
