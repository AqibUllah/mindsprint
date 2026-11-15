<?php

// MERGE these imports into your existing PuzzleResource.php.
use App\Enums\GameEngineType;
use App\Filament\PuzzleEngineFields;
use App\GameEngines\GameEngineRegistry;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

// Merge the returned components into your existing form schema array.
// Keep your title, slug, description, introduction, clues, solution,
// solution_explanation, publishing and scheduling fields as they are.

return [
    Select::make('game_engine')
        ->label('Game engine')
        ->options(app(GameEngineRegistry::class)->options())
        ->default(GameEngineType::CrackTheCode->value)
        ->required()
        ->live()
        ->afterStateUpdated(fn (Set $set) => $set('engine_config', [])),

    Section::make('Game engine configuration')
        ->description('The available settings change according to the selected game engine.')
        ->schema(fn (Get $get): array => PuzzleEngineFields::make($get('game_engine')))
        ->columns(2)
        ->key('dynamicGameEngineFields'),
];
