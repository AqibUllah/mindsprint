<?php

namespace App\Filament\Resources\Puzzles;

use App\Filament\PuzzleEngineFields;
use App\Filament\Resources\Puzzles\Pages\CreatePuzzle;
use App\Filament\Resources\Puzzles\Pages\EditPuzzle;
use App\Filament\Resources\Puzzles\Pages\ListPuzzles;
use App\GameEngines\Contracts\GameEngine;
use App\GameEngines\GameEngineRegistry;
use App\Models\Puzzle;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class PuzzleResource extends \Filament\Resources\Resource
{
    protected static ?string $model = Puzzle::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-puzzle-piece';

    protected static string|\UnitEnum|null $navigationGroup = 'Game content';

    protected static ?string $navigationLabel = 'Puzzles';

    protected static ?string $modelLabel = 'puzzle';

    protected static ?string $pluralModelLabel = 'puzzles';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        $locked = fn (?Puzzle $record): bool => $record !== null && (bool) ($record->game_sessions_exists ?? false);

        return $schema->components([
            Section::make('Puzzle details')
                ->description('The title and instructions visitors see on the public website.')
                ->schema([
                    TextInput::make('title')->required()->maxLength(120),
                    TextInput::make('slug')
                        ->required()
                        ->maxLength(140)
                        ->unique(ignoreRecord: true)
                        ->helperText('Used in the puzzle URL. Use lowercase words separated by hyphens.'),
                    Textarea::make('description')
                        ->required()->rows(2)->maxLength(1000)->columnSpanFull(),
                    Select::make('game_engine')
                        ->label('Game engine')
                        ->options(fn (): array => app(GameEngineRegistry::class)->options())
                        ->default('crack_the_code')
                        ->required()
                        ->native(false)
                        ->live()
                        ->afterStateUpdated(fn (Set $set) => $set('engine_config', []))
                        ->disabled($locked)
                        ->helperText('Only fully implemented engines are listed. The configuration fields below change with the selected engine.'),
                    Select::make('difficulty')
                        ->options(['easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard', 'expert' => 'Expert'])
                        ->default('medium')->required()->native(false)
                        ->disabled($locked),
                    TextInput::make('time_limit_seconds')
                        ->label('Time limit (seconds)')->numeric()->integer()->minValue(30)->maxValue(3600)->default(180)->required()
                        ->disabled($locked),
                    TextInput::make('max_attempts')
                        ->label(fn (Get $get): string => static::engine($get('game_engine'))->attemptLabel())
                        ->helperText(fn (Get $get): string => static::engine($get('game_engine'))->attemptHelper())
                        ->numeric()->integer()->minValue(1)->maxValue(1000)->default(8)->required()
                        ->disabled($locked),
                ])->columns(2),

            Section::make('Game engine configuration')
                ->description('These fields come from the selected engine registry and are saved inside engine_config.')
                ->schema(fn (Get $get): array => PuzzleEngineFields::make($get('game_engine')))
                ->columns(2)
                ->key('game_engine_configuration')
                ->disabled($locked),

            Section::make('Puzzle content')
                ->description('These fields are stored in public_data and shown to players. Never put the answer or private explanation here.')
                ->schema([
                    Textarea::make('public_data.intro')
                        ->label('Introduction')->rows(2)->required()->columnSpanFull()
                        ->disabled($locked),
                    Repeater::make('public_data.clues')
                        ->label('Clues')
                        ->schema([
                            TextInput::make('code')->label('Clue code / pattern')->required()->maxLength(64),
                            Textarea::make('hint')->label('Clue explanation')->required()->rows(2)->maxLength(240),
                        ])
                        ->columns(2)->defaultItems(1)->minItems(1)->maxItems(12)
                        ->disabled($locked)
                        ->reorderable()->collapsible()
                        ->itemLabel(fn (array $state): string => filled($state['code'] ?? null) ? 'Clue: '.Str::limit($state['code'], 24) : 'New clue')
                        ->columnSpanFull(),
                    TagsInput::make('public_data.rules')
                        ->label('Rules')->placeholder('Type a rule and press Enter')->separator(',')->columnSpanFull()
                        ->disabled($locked),
                    TextInput::make('public_data.input_label')
                        ->label('Answer input label')
                        ->default('Enter your answer')
                        ->maxLength(100)->columnSpanFull()
                        ->visible(fn (Get $get): bool => static::engine($get('game_engine'))->solutionRequired())
                        ->disabled($locked),
                ]),

            Section::make('Answer & publishing')
                ->description('The answer is encrypted automatically by the Puzzle model before it is stored.')
                ->schema([
                    Textarea::make('solution')
                        ->label(fn (Get $get): string => static::engine($get('game_engine'))->solutionLabel())
                        ->rows(3)
                        ->helperText(fn (Get $get): string => static::engine($get('game_engine'))->solutionHelper())
                        ->required(fn (Get $get): bool => static::engine($get('game_engine'))->solutionRequired())
                        ->rules(fn (Get $get): array => static::engine($get('game_engine'))->solutionRules())
                        ->autocomplete('off')
                        ->disabled($locked),
                    Textarea::make('solution_explanation')
                        ->label('Private answer explanation')
                        ->rows(5)
                        ->maxLength(5000)
                        ->helperText('Optional solution walkthrough for admins. It is encrypted and never included in public game data.')
                        ->columnSpanFull()
                        ->disabled($locked),
                    Toggle::make('is_active')
                        ->label('Enable this puzzle')->default(false)
                        ->helperText('Turn off to keep this puzzle in Draft.'),
                    DateTimePicker::make('published_at')
                        ->label('Publish date & time')->timezone('Asia/Karachi')->seconds(false)->native(false)
                        ->helperText('Set a future date while enabled to schedule publication. Leave empty to publish immediately when enabled.'),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->searchable()->sortable()->description(fn (Puzzle $record): string => $record->slug),
                TextColumn::make('game_engine')
                    ->label('Game')
                    ->formatStateUsing(fn (string $state): string => static::engineLabel($state))
                    ->badge(),
                TextColumn::make('difficulty')->badge()->color(fn (string $state): string => match ($state) {
                    'easy' => 'success', 'medium' => 'info', 'hard' => 'warning', 'expert' => 'danger', default => 'gray',
                }),
                TextColumn::make('publishing_status')->label('Status')
                    ->state(fn (Puzzle $record): string => static::publishingStatus($record))->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Published' => 'success', 'Scheduled' => 'warning', default => 'gray',
                    }),
                TextColumn::make('game_sessions_count')->label('Entries')->counts('gameSessions')->sortable(),
                TextColumn::make('published_at')->label('Publish time')->dateTime('d M Y, H:i')->timezone('Asia/Karachi')
                    ->placeholder('Immediately when enabled')->sortable(),
                TextColumn::make('updated_at')->label('Last updated')->since()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('publishing_status')
                    ->label('Publishing status')
                    ->options([
                        'draft' => 'Draft',
                        'scheduled' => 'Scheduled',
                        'published' => 'Published',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'draft' => $query->where('is_active', false),
                            'scheduled' => $query->where('is_active', true)->where('published_at', '>', now()),
                            'published' => $query->where('is_active', true)
                                ->where(fn (Builder $nested): Builder => $nested
                                    ->whereNull('published_at')
                                    ->orWhere('published_at', '<=', now())),
                            default => $query,
                        };
                    }),
                SelectFilter::make('game_engine')
                    ->label('Game engine')
                    ->options(fn (): array => app(GameEngineRegistry::class)->options()),
                SelectFilter::make('difficulty')->options(['easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard', 'expert' => 'Expert']),
                SelectFilter::make('is_active')->label('Enabled')->options([1 => 'Enabled', 0 => 'Disabled']),
            ])
            ->recordActions([
                Action::make('publish_now')->label('Publish now')->icon('heroicon-o-rocket-launch')->color('success')
                    ->requiresConfirmation()
                    ->action(fn (Puzzle $record) => $record->update(['is_active' => true, 'published_at' => now()]))
                    ->visible(fn (Puzzle $record): bool => static::publishingStatus($record) !== 'Published'),
                Action::make('unpublish')->label('Move to draft')->icon('heroicon-o-eye-slash')->color('gray')
                    ->requiresConfirmation()->action(fn (Puzzle $record) => $record->update(['is_active' => false]))
                    ->visible(fn (Puzzle $record): bool => $record->is_active),
                EditAction::make(),
                DeleteAction::make()
                    ->visible(fn (Puzzle $record): bool => ! (bool) ($record->game_sessions_exists ?? false))
                    ->tooltip('Puzzles with game history cannot be deleted. Move them to draft instead.'),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPuzzles::route('/'),
            'create' => CreatePuzzle::route('/create'),
            'edit' => EditPuzzle::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withExists('gameSessions');
    }

    public static function publishingStatus(Puzzle $puzzle): string
    {
        if (! $puzzle->is_active) {
            return 'Draft';
        }

        return $puzzle->published_at?->isFuture() ? 'Scheduled' : 'Published';
    }

    public static function engine(?string $key): GameEngine
    {
        $registry = app(GameEngineRegistry::class);

        return $registry->has((string) $key) ? $registry->get((string) $key) : $registry->get('crack_the_code');
    }

    public static function engineLabel(string $key): string
    {
        $registry = app(GameEngineRegistry::class);

        return $registry->has($key) ? $registry->get($key)->label() : Str::headline(str_replace('_', ' ', $key));
    }
}
