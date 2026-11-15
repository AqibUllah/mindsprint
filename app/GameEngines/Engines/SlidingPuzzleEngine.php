<?php

namespace App\GameEngines\Engines;

use App\GameEngines\BaseGameEngine;
use App\GameEngines\DTO\EngineResult;
use App\Models\Puzzle;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

class SlidingPuzzleEngine extends BaseGameEngine
{
    public function key(): string
    {
        return 'sliding_puzzle';
    }

    public function label(): string
    {
        return 'Sliding Puzzle';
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
        return 'The target arrangement is configured below and the server validates every legal move.';
    }

    public function attemptLabel(): string
    {
        return 'Maximum moves';
    }

    public function attemptHelper(): string
    {
        return 'Each legal tile move consumes one attempt.';
    }

    /** @return array<int, mixed> */
    public function formSchema(): array
    {
        return [
            Select::make('engine_config.tile_mode')
                ->label('Tile mode')
                ->options(['numbers' => 'Numbers', 'image' => 'Image'])
                ->default('numbers')
                ->required()
                ->live(),
            FileUpload::make('engine_config.image')
                ->label('Image')
                ->image()
                ->disk('public')
                ->directory('puzzle-engines/sliding')
                ->visible(fn ($get): bool => $get('engine_config.tile_mode') === 'image'),
            TextInput::make('engine_config.rows')
                ->label('Board rows')
                ->numeric()->integer()->minValue(2)->maxValue(8)->default(3)->required(),
            TextInput::make('engine_config.columns')
                ->label('Board columns')
                ->numeric()->integer()->minValue(2)->maxValue(8)->default(3)->required(),
            TextInput::make('engine_config.initial_arrangement')
                ->label('Initial arrangement')
                ->helperText('Optional comma-separated tile numbers. Use 0 for the empty tile. Leave empty to scramble the target automatically.')
                ->columnSpanFull(),
            TextInput::make('engine_config.target_arrangement')
                ->label('Target arrangement')
                ->helperText('Optional comma-separated tile numbers. Use 0 for the empty tile. Leave empty for 1, 2, 3, …, 0.')
                ->columnSpanFull(),
            Toggle::make('engine_config.show_numbers')
                ->label('Show numbers over image tiles')
                ->default(false),
        ];
    }

    /** @return array<string, mixed> */
    public function publicConfig(Puzzle $puzzle): array
    {
        $config = $this->config($puzzle);
        $rows = max(2, $this->intConfig($config, 'rows', 3));
        $columns = max(2, $this->intConfig($config, 'columns', 3));
        $total = $rows * $columns;
        $target = $this->arrangement($config['target_arrangement'] ?? '', $total);

        if ($target === []) {
            $target = array_merge(range(1, $total - 1), [0]);
        }

        $initial = $this->arrangement($config['initial_arrangement'] ?? '', $total);

        if ($initial === []) {
            $initial = $this->scramble($target, $rows, $columns, (string) $puzzle->getKey());
        }

        return [
            'tile_mode' => $config['tile_mode'] ?? 'numbers',
            'image_url' => $this->publicUrl($config['image'] ?? null),
            'show_numbers' => $this->boolConfig($config, 'show_numbers'),
            'rows' => $rows,
            'columns' => $columns,
            'initial' => $initial,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $state
     */
    public function validate(Puzzle $puzzle, array $payload, array $state = []): EngineResult
    {
        $public = $this->publicConfig($puzzle);
        $target = $this->targetArrangement($puzzle, $public['rows'] * $public['columns']);
        $arrangement = $state['arrangement'] ?? $public['initial'];
        $move = $payload['move'] ?? null;

        if (! is_array($arrangement) || ! in_array(0, $arrangement, true)) {
            return EngineResult::reject('The board state is invalid.', $state, ['counts_as_attempt' => true]);
        }

        $arrangement = array_values($arrangement);
        $blankIndex = array_search(0, $arrangement, true);

        if ($blankIndex === false) {
            return EngineResult::reject('The board state is invalid.', $state, ['counts_as_attempt' => true]);
        }
        $blankRow = intdiv((int) $blankIndex, $public['columns']);
        $blankColumn = (int) $blankIndex % $public['columns'];
        $tileIndex = null;

        if (is_string($move) && in_array($move, ['up', 'down', 'left', 'right'], true)) {
            [$row, $column] = match ($move) {
                'up' => [$blankRow + 1, $blankColumn],
                'down' => [$blankRow - 1, $blankColumn],
                'left' => [$blankRow, $blankColumn + 1],
                default => [$blankRow, $blankColumn - 1],
            };

            if ($row < 0 || $row >= $public['rows'] || $column < 0 || $column >= $public['columns']) {
                return EngineResult::reject('That move leaves the board.', $state, ['counts_as_attempt' => true]);
            }

            $tileIndex = ($row * $public['columns']) + $column;
        } elseif (is_numeric($move)) {
            $tileValue = (int) $move;
            $tileIndex = array_search($tileValue, $arrangement, true);

            if ($tileIndex === false) {
                return EngineResult::reject('That tile is not on the board.', $state, ['counts_as_attempt' => true]);
            }
        } elseif (is_array($move) && isset($move['row'], $move['column'])) {
            $row = (int) $move['row'];
            $column = (int) $move['column'];

            if ($row < 0 || $row >= $public['rows'] || $column < 0 || $column >= $public['columns']) {
                return EngineResult::reject('That tile is outside the board.', $state, ['counts_as_attempt' => true]);
            }

            $tileIndex = ($row * $public['columns']) + $column;
        }

        if ($tileIndex === null) {
            return EngineResult::reject('Choose a tile to move.', $state, ['counts_as_attempt' => true]);
        }

        $tileIndex = (int) $tileIndex;
        $blankIndex = (int) $blankIndex;
        $tileRow = intdiv((int) $tileIndex, $public['columns']);
        $tileColumn = (int) $tileIndex % $public['columns'];

        if ((abs($tileRow - $blankRow) + abs($tileColumn - $blankColumn)) !== 1) {
            return EngineResult::reject('Only a tile adjacent to the empty space can move.', $state, [
                'counts_as_attempt' => true,
            ]);
        }

        [$arrangement[$tileIndex], $arrangement[$blankIndex]] = [$arrangement[$blankIndex], $arrangement[$tileIndex]];
        $completed = $arrangement === $target;
        $state = ['arrangement' => $arrangement];

        return EngineResult::accept(
            $completed ? 'The sliding puzzle is solved!' : 'Move accepted.',
            $state,
            $completed,
            ['is_correct' => $completed, 'counts_as_attempt' => true],
        );
    }

    /** @return list<int> */
    private function targetArrangement(Puzzle $puzzle, int $total): array
    {
        $target = $this->arrangement($this->config($puzzle)['target_arrangement'] ?? '', $total);

        return $target === [] ? array_merge(range(1, $total - 1), [0]) : $target;
    }

    /** @return list<int> */
    private function arrangement(mixed $value, int $total): array
    {
        $values = $this->normalizeList($value);

        if (count($values) !== $total) {
            return [];
        }

        $items = array_map(fn ($item) => (int) $item, $values);
        sort($items);

        if ($items !== range(0, $total - 1)) {
            return [];
        }

        return array_values(array_map(fn ($item) => (int) $item, $values));
    }

    /**
     * @param  list<int>  $target
     * @return list<int>
     */
    private function scramble(array $target, int $rows, int $columns, string $seed): array
    {
        $arrangement = $target;
        $blank = array_search(0, $arrangement, true);
        $steps = max(20, $rows * $columns * 6);

        for ($i = 0; $i < $steps; $i++) {
            $blankRow = intdiv((int) $blank, $columns);
            $blankColumn = (int) $blank % $columns;
            $candidates = [];

            foreach ([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$rowStep, $columnStep]) {
                $row = $blankRow + $rowStep;
                $column = $blankColumn + $columnStep;

                if ($row >= 0 && $row < $rows && $column >= 0 && $column < $columns) {
                    $candidates[] = ($row * $columns) + $column;
                }
            }

            $hash = hash('sha256', $seed.':'.$i);
            $tile = $candidates[(int) (hexdec(substr($hash, 0, 8)) % count($candidates))];
            [$arrangement[$blank], $arrangement[$tile]] = [$arrangement[$tile], $arrangement[$blank]];
            $blank = $tile;
        }

        return array_values($arrangement);
    }
}
