<?php

namespace App\GameEngines\Engines;

use App\GameEngines\BaseGameEngine;
use App\GameEngines\DTO\EngineResult;
use App\Models\Puzzle;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

class FlowPuzzleEngine extends BaseGameEngine
{
    public function key(): string
    {
        return 'flow_puzzle';
    }

    public function label(): string
    {
        return 'Flow Puzzle / Connect Pipes';
    }

    public function solutionRequired(): bool
    {
        return false;
    }

    public function solutionLabel(): string
    {
        return 'Optional answer note';
    }

    public function solutionHelper(): string
    {
        return 'The endpoint pairs are configured below. A winning path is never included in public game data.';
    }

    public function attemptLabel(): string
    {
        return 'Maximum wrong paths';
    }

    public function attemptHelper(): string
    {
        return 'Completing a valid connection does not consume an attempt. Invalid paths do.';
    }

    /** @return array<int, mixed> */
    public function formSchema(): array
    {
        return [
            TextInput::make('engine_config.rows')
                ->label('Grid rows')
                ->numeric()->integer()->minValue(3)->maxValue(16)->default(6)->required(),
            TextInput::make('engine_config.columns')
                ->label('Grid columns')
                ->numeric()->integer()->minValue(3)->maxValue(16)->default(6)->required(),
            Repeater::make('engine_config.pairs')
                ->label('Colored endpoint pairs')
                ->schema([
                    TextInput::make('color')->label('Color / name')->required()->maxLength(20)->placeholder('red'),
                    TextInput::make('start_row')->label('Start row')->numeric()->integer()->minValue(0)->required(),
                    TextInput::make('start_column')->label('Start column')->numeric()->integer()->minValue(0)->required(),
                    TextInput::make('end_row')->label('End row')->numeric()->integer()->minValue(0)->required(),
                    TextInput::make('end_column')->label('End column')->numeric()->integer()->minValue(0)->required(),
                ])
                ->columns(5)->minItems(2)->defaultItems(2)->required()->columnSpanFull(),
            TagsInput::make('engine_config.blocked_cells')
                ->label('Blocked cells')
                ->placeholder('row,column — for example 1,2')
                ->helperText('Optional cells that no path may enter.')
                ->columnSpanFull(),
            Toggle::make('engine_config.require_full_coverage')
                ->label('Require every unblocked cell to be filled')
                ->default(false),
        ];
    }

    /** @return array<string, mixed> */
    public function publicConfig(Puzzle $puzzle): array
    {
        $config = $this->config($puzzle);
        $pairs = [];

        foreach ((array) ($config['pairs'] ?? []) as $pair) {
            if (! is_array($pair)) {
                continue;
            }

            $pairs[] = [
                'color' => mb_strtolower(trim((string) ($pair['color'] ?? 'blue'))),
                'start' => [(int) ($pair['start_row'] ?? 0), (int) ($pair['start_column'] ?? 0)],
                'end' => [(int) ($pair['end_row'] ?? 0), (int) ($pair['end_column'] ?? 0)],
            ];
        }

        return [
            'rows' => max(3, $this->intConfig($config, 'rows', 6)),
            'columns' => max(3, $this->intConfig($config, 'columns', 6)),
            'pairs' => $pairs,
            'blocked_cells' => $this->blockedCells($config),
            'require_full_coverage' => $this->boolConfig($config, 'require_full_coverage'),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $state
     */
    public function validate(Puzzle $puzzle, array $payload, array $state = []): EngineResult
    {
        $config = $this->publicConfig($puzzle);
        $color = mb_strtolower(trim((string) ($payload['color'] ?? '')));
        $path = $payload['path'] ?? [];
        $pair = null;

        foreach ($config['pairs'] as $candidate) {
            if ($candidate['color'] === $color) {
                $pair = $candidate;
                break;
            }
        }

        if ($pair === null || ! is_array($path) || count($path) < 2) {
            return EngineResult::reject('Choose a valid color and draw its complete path.', $state, [
                'counts_as_attempt' => true,
            ]);
        }

        $normalized = [];
        $blocked = [];

        foreach ($config['blocked_cells'] as $cell) {
            $blocked[$cell[0].':'.$cell[1]] = true;
        }

        foreach ($path as $cell) {
            if (! is_array($cell) || count($cell) < 2) {
                return EngineResult::reject('Invalid path cell.', $state, ['counts_as_attempt' => true]);
            }

            $row = (int) $cell[0];
            $column = (int) $cell[1];

            if ($row < 0 || $row >= $config['rows'] || $column < 0 || $column >= $config['columns']) {
                return EngineResult::reject('Path leaves the grid.', $state, ['counts_as_attempt' => true]);
            }

            if (isset($blocked[$row.':'.$column])) {
                return EngineResult::reject('A path cannot enter a blocked cell.', $state, ['counts_as_attempt' => true]);
            }

            $normalized[] = [$row, $column];
        }

        if ($normalized[0] !== $pair['start'] || $normalized[array_key_last($normalized)] !== $pair['end']) {
            return EngineResult::reject('The path must connect the matching start and end dots.', $state, [
                'counts_as_attempt' => true,
            ]);
        }

        if (count(array_unique(array_map(fn ($cell) => $cell[0].':'.$cell[1], $normalized))) !== count($normalized)) {
            return EngineResult::reject('A path cannot visit the same cell twice.', $state, ['counts_as_attempt' => true]);
        }

        for ($i = 1; $i < count($normalized); $i++) {
            $distance = abs($normalized[$i][0] - $normalized[$i - 1][0]) + abs($normalized[$i][1] - $normalized[$i - 1][1]);

            if ($distance !== 1) {
                return EngineResult::reject('Path cells must be connected horizontally or vertically.', $state, [
                    'counts_as_attempt' => true,
                ]);
            }
        }

        foreach ($config['pairs'] as $otherPair) {
            if ($otherPair['color'] === $color) {
                continue;
            }

            foreach ($normalized as $cell) {
                if ($cell === $otherPair['start'] || $cell === $otherPair['end']) {
                    return EngineResult::reject('A path cannot pass through another color endpoint.', $state, [
                        'counts_as_attempt' => true,
                    ]);
                }
            }
        }

        $paths = $state['paths'] ?? [];

        if (isset($paths[$color])) {
            return EngineResult::reject('That color has already been connected.', $state, ['counts_as_attempt' => true]);
        }

        $occupied = [];

        foreach ($paths as $existingPath) {
            foreach ($existingPath as $cell) {
                $occupied[$cell[0].':'.$cell[1]] = true;
            }
        }

        foreach ($normalized as $cell) {
            $key = $cell[0].':'.$cell[1];

            if (isset($occupied[$key])) {
                return EngineResult::reject('Paths cannot overlap or cross.', $state, ['counts_as_attempt' => true]);
            }

            $occupied[$key] = true;
        }

        $paths[$color] = $normalized;
        $allPairsConnected = count($paths) === count($config['pairs']);
        $completed = $allPairsConnected;

        if ($completed && $config['require_full_coverage']) {
            $required = ($config['rows'] * $config['columns']) - count($blocked);
            $completed = count($occupied) >= $required;
        }

        $state = ['paths' => $paths];

        return EngineResult::accept(
            $completed ? 'Puzzle solved! All connections are complete.' : 'Connection saved. Connect the remaining colors.',
            $state,
            $completed,
            [
                'connected_pairs' => count($paths),
                'total_pairs' => count($config['pairs']),
                'counts_as_attempt' => false,
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $config
     * @return list<array{0: int, 1: int}>
     */
    private function blockedCells(array $config): array
    {
        $cells = [];

        foreach ($this->normalizeList($config['blocked_cells'] ?? []) as $value) {
            if (preg_match('/^\s*(\d+)\s*[,;: ]\s*(\d+)\s*$/', $value, $matches)) {
                $cells[] = [(int) $matches[1], (int) $matches[2]];
            }
        }

        return $cells;
    }
}
