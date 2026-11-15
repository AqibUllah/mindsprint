<?php

namespace App\GameEngines\Engines;

use App\GameEngines\BaseGameEngine;
use App\GameEngines\DTO\EngineResult;
use App\Models\Puzzle;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;

class SudokuEngine extends BaseGameEngine
{
    public function key(): string
    {
        return 'sudoku';
    }

    public function label(): string
    {
        return 'Sudoku';
    }

    public function solutionLabel(): string
    {
        return 'Correct solution';
    }

    public function solutionHelper(): string
    {
        return 'Enter rows separated by newlines. Use 0 or . for empty cells. This value is encrypted and never sent to the browser.';
    }

    /** @return array<int, mixed> */
    public function formSchema(): array
    {
        return [
            Select::make('engine_config.size')
                ->label('Grid size')
                ->options([4 => '4 x 4', 6 => '6 x 6', 9 => '9 x 9'])
                ->default(9)
                ->required()
                ->live(),
            Select::make('engine_config.difficulty')
                ->label('Sudoku difficulty')
                ->options(['easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard', 'expert' => 'Expert'])
                ->default('medium')
                ->required(),
            Textarea::make('engine_config.initial_grid')
                ->label('Initial puzzle')
                ->rows(9)
                ->required()
                ->helperText('One row per line. Use 0 or . for empty cells.')
                ->columnSpanFull(),
        ];
    }

    /** @return array<string, mixed> */
    public function publicConfig(Puzzle $puzzle): array
    {
        $config = $this->config($puzzle);
        $size = in_array((int) ($config['size'] ?? 9), [4, 6, 9], true) ? (int) $config['size'] : 9;
        $grid = $this->normalizeGrid((string) ($config['initial_grid'] ?? ''), $size);

        return [
            'size' => $size,
            'box_rows' => $size === 6 ? 2 : ($size === 4 ? 2 : 3),
            'box_columns' => $size === 6 ? 3 : ($size === 4 ? 2 : 3),
            'difficulty' => $config['difficulty'] ?? 'medium',
            'initial_grid' => $grid,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $state
     */
    public function validate(Puzzle $puzzle, array $payload, array $state = []): EngineResult
    {
        $public = $this->publicConfig($puzzle);
        $size = $public['size'];
        $solution = $this->normalizeGrid($this->solution($puzzle), $size);
        $submitted = $this->normalizeSubmittedGrid($payload['grid'] ?? $payload['answer'] ?? [], $size);

        if ($solution === [] || $submitted === []) {
            return EngineResult::reject('Submit a complete Sudoku grid.', $state, ['counts_as_attempt' => true]);
        }

        foreach ($public['initial_grid'] as $row => $cells) {
            foreach ($cells as $column => $value) {
                if ($value !== 0 && $submitted[$row][$column] !== $value) {
                    return EngineResult::reject('The given numbers cannot be changed.', $state, [
                        'counts_as_attempt' => true,
                    ]);
                }
            }
        }

        if (! $this->isValidSolution($submitted, $size, $public['box_rows'], $public['box_columns'])) {
            return EngineResult::reject('The Sudoku grid contains duplicate or invalid numbers.', $state, [
                'is_correct' => false,
                'counts_as_attempt' => true,
            ]);
        }

        $correct = $submitted === $solution;

        return new EngineResult(
            accepted: $correct,
            completed: $correct,
            state: $state,
            message: $correct ? 'Sudoku solved!' : 'The grid does not match the solution.',
            meta: ['is_correct' => $correct, 'counts_as_attempt' => true],
        );
    }

    /** @return list<list<int>> */
    private function normalizeGrid(string $text, int $size): array
    {
        $rows = preg_split('/\r\n|\r|\n/', trim($text)) ?: [];
        $grid = [];

        foreach ($rows as $row) {
            $row = trim($row);

            if ($row === '') {
                continue;
            }

            $cells = preg_split('/[\s,]+/u', $row) ?: [];

            if (count($cells) === 1 && mb_strlen($row) === $size) {
                $cells = mb_str_split($row);
            }

            $values = [];

            foreach ($cells as $cell) {
                $cell = trim($cell);
                $values[] = in_array($cell, ['', '.', '0', '_'], true) ? 0 : (int) $cell;
            }

            if (count($values) === $size) {
                $grid[] = $values;
            }
        }

        return count($grid) === $size ? $grid : [];
    }

    /** @return list<list<int>> */
    private function normalizeSubmittedGrid(mixed $value, int $size): array
    {
        if (is_string($value)) {
            return $this->normalizeGrid($value, $size);
        }

        if (! is_array($value) || count($value) !== $size) {
            return [];
        }

        $grid = [];

        foreach ($value as $row) {
            if (is_string($row)) {
                $row = preg_split('/[\s,]+/u', trim($row)) ?: [];
            }

            if (! is_array($row) || count($row) !== $size) {
                return [];
            }

            $grid[] = array_values(array_map(fn ($cell) => in_array(trim((string) $cell), ['', '.', '0', '_'], true) ? 0 : (int) $cell, $row));
        }

        return $grid;
    }

    /**
     * @param  list<list<int>>  $grid
     */
    private function isValidSolution(array $grid, int $size, int $boxRows, int $boxColumns): bool
    {
        $expected = range(1, $size);

        foreach ($grid as $row) {
            $values = $row;
            sort($values);

            if ($values !== $expected) {
                return false;
            }
        }

        for ($column = 0; $column < $size; $column++) {
            $values = [];

            for ($row = 0; $row < $size; $row++) {
                $values[] = $grid[$row][$column];
            }

            sort($values);

            if ($values !== $expected) {
                return false;
            }
        }

        for ($boxRow = 0; $boxRow < $size; $boxRow += $boxRows) {
            for ($boxColumn = 0; $boxColumn < $size; $boxColumn += $boxColumns) {
                $values = [];

                for ($row = $boxRow; $row < $boxRow + $boxRows; $row++) {
                    for ($column = $boxColumn; $column < $boxColumn + $boxColumns; $column++) {
                        $values[] = $grid[$row][$column];
                    }
                }

                sort($values);

                if ($values !== $expected) {
                    return false;
                }
            }
        }

        return true;
    }
}
