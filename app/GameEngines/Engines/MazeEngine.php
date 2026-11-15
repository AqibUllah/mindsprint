<?php

namespace App\GameEngines\Engines;

use App\GameEngines\BaseGameEngine;
use App\GameEngines\DTO\EngineResult;
use App\Models\Puzzle;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

class MazeEngine extends BaseGameEngine
{
    public function key(): string
    {
        return 'maze';
    }

    public function label(): string
    {
        return 'Maze';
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
        return 'The maze map is configured below. The winning path is validated server-side and never sent to the browser.';
    }

    /** @return array<int, mixed> */
    public function formSchema(): array
    {
        return [
            Textarea::make('engine_config.grid_text')
                ->label('Maze map')
                ->rows(10)
                ->required()
                ->helperText('One row per line. Use # for walls, . for paths, S for the start and E for the exit.')
                ->columnSpanFull(),
            TextInput::make('engine_config.start_row')->label('Start row override')->numeric()->integer()->minValue(0),
            TextInput::make('engine_config.start_column')->label('Start column override')->numeric()->integer()->minValue(0),
            TextInput::make('engine_config.end_row')->label('Exit row override')->numeric()->integer()->minValue(0),
            TextInput::make('engine_config.end_column')->label('Exit column override')->numeric()->integer()->minValue(0),
            Toggle::make('engine_config.allow_diagonal')
                ->label('Allow diagonal movement')
                ->default(false),
        ];
    }

    /** @return array<string, mixed> */
    public function publicConfig(Puzzle $puzzle): array
    {
        $config = $this->config($puzzle);
        $grid = $this->parseGridText((string) ($config['grid_text'] ?? ''));
        $start = null;
        $end = null;

        foreach ($grid as $row => $cells) {
            foreach ($cells as $column => $cell) {
                if (mb_strtoupper($cell) === 'S') {
                    $start = [$row, $column];
                }
                if (mb_strtoupper($cell) === 'E') {
                    $end = [$row, $column];
                }
            }
        }

        if (isset($config['start_row'], $config['start_column'])) {
            $start = [(int) $config['start_row'], (int) $config['start_column']];
        }

        if (isset($config['end_row'], $config['end_column'])) {
            $end = [(int) $config['end_row'], (int) $config['end_column']];
        }

        $walls = [];

        foreach ($grid as $row => $cells) {
            foreach ($cells as $column => $cell) {
                $walls[$row][$column] = $cell === '#';
            }
        }

        return [
            'rows' => count($grid),
            'columns' => count($grid[0] ?? []),
            'grid' => $grid,
            'walls' => $walls,
            'start' => $start,
            'end' => $end,
            'allow_diagonal' => $this->boolConfig($config, 'allow_diagonal'),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $state
     */
    public function validate(Puzzle $puzzle, array $payload, array $state = []): EngineResult
    {
        $public = $this->publicConfig($puzzle);
        $path = $payload['path'] ?? $payload['coordinates'] ?? [];

        if ($public['start'] === null || $public['end'] === null || $public['rows'] === 0) {
            return EngineResult::reject('This maze is not configured correctly.', $state, ['counts_as_attempt' => true]);
        }

        if (! is_array($path) || count($path) < 2) {
            return EngineResult::reject('Draw a path from the start to the exit.', $state, ['counts_as_attempt' => true]);
        }

        $normalized = [];

        foreach ($path as $cell) {
            if (! is_array($cell) || (! isset($cell[0], $cell[1]) && ! isset($cell['row'], $cell['column']))) {
                return EngineResult::reject('Invalid path coordinates.', $state, ['counts_as_attempt' => true]);
            }

            $row = isset($cell['row']) ? (int) $cell['row'] : (int) $cell[0];
            $column = isset($cell['column']) ? (int) $cell['column'] : (int) $cell[1];

            if ($row < 0 || $row >= $public['rows'] || $column < 0 || $column >= $public['columns']) {
                return EngineResult::reject('The path leaves the maze.', $state, ['counts_as_attempt' => true]);
            }

            if ($public['walls'][$row][$column] ?? false) {
                return EngineResult::reject('The path cannot pass through a wall.', $state, ['counts_as_attempt' => true]);
            }

            $normalized[] = [$row, $column];
        }

        if ($normalized[0] !== $public['start'] || $normalized[array_key_last($normalized)] !== $public['end']) {
            return EngineResult::reject('The path must begin at the start and finish at the exit.', $state, [
                'counts_as_attempt' => true,
            ]);
        }

        if (count(array_unique(array_map(fn ($cell) => $cell[0].':'.$cell[1], $normalized))) !== count($normalized)) {
            return EngineResult::reject('The path cannot visit the same cell twice.', $state, ['counts_as_attempt' => true]);
        }

        for ($i = 1; $i < count($normalized); $i++) {
            $rowDistance = abs($normalized[$i][0] - $normalized[$i - 1][0]);
            $columnDistance = abs($normalized[$i][1] - $normalized[$i - 1][1]);
            $distance = $rowDistance + $columnDistance;

            if ($distance !== 1 && ! ($public['allow_diagonal'] && $rowDistance === 1 && $columnDistance === 1)) {
                return EngineResult::reject('Path cells must be adjacent.', $state, ['counts_as_attempt' => true]);
            }
        }

        return EngineResult::accept('You escaped the maze!', ['path' => $normalized], true, [
            'is_correct' => true,
            'counts_as_attempt' => true,
        ]);
    }
}
