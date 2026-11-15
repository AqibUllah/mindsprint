<?php

namespace App\GameEngines\Engines;

use App\GameEngines\BaseGameEngine;
use App\GameEngines\DTO\EngineResult;
use App\Models\Puzzle;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

class WordSearchEngine extends BaseGameEngine
{
    public function key(): string
    {
        return 'word_search';
    }

    public function label(): string
    {
        return 'Word Search';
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
        return 'The words to find are stored in the engine configuration and never expose their winning paths.';
    }

    public function attemptLabel(): string
    {
        return 'Maximum wrong selections';
    }

    public function attemptHelper(): string
    {
        return 'Correctly finding a word does not consume an attempt. Wrong selections do.';
    }

    /** @return array<int, mixed> */
    public function formSchema(): array
    {
        return [
            TextInput::make('engine_config.rows')
                ->label('Grid rows')
                ->numeric()->integer()->minValue(4)->maxValue(30)->default(10)->required(),
            TextInput::make('engine_config.columns')
                ->label('Grid columns')
                ->numeric()->integer()->minValue(4)->maxValue(30)->default(10)->required(),
            Repeater::make('engine_config.words')
                ->label('Words to find')
                ->schema([
                    TextInput::make('word')->label('Word')->required()->maxLength(30),
                ])
                ->minItems(1)->defaultItems(5)->columns(1)->required()->columnSpanFull(),
            CheckboxList::make('engine_config.directions')
                ->label('Allowed directions')
                ->options([
                    'horizontal' => 'Horizontal',
                    'vertical' => 'Vertical',
                    'diagonal' => 'Diagonal',
                ])
                ->default(['horizontal', 'vertical', 'diagonal'])
                ->columns(3)->required(),
            Toggle::make('engine_config.allow_reverse')
                ->label('Allow reversed words')
                ->default(true),
            Toggle::make('engine_config.use_custom_grid')
                ->label('Use a custom letter grid')
                ->default(false)
                ->live(),
            Textarea::make('engine_config.grid_text')
                ->label('Custom letter grid')
                ->rows(10)
                ->helperText('Optional. One row per line with no spaces. Leave empty to generate the grid automatically from the word list.')
                ->visible(fn ($get): bool => (bool) $get('engine_config.use_custom_grid'))
                ->columnSpanFull(),
        ];
    }

    /** @return array<string, mixed> */
    public function publicConfig(Puzzle $puzzle): array
    {
        $config = $this->config($puzzle);
        $rows = max(4, $this->intConfig($config, 'rows', 10));
        $columns = max(4, $this->intConfig($config, 'columns', 10));
        $directions = array_values(array_intersect(
            (array) ($config['directions'] ?? ['horizontal', 'vertical', 'diagonal']),
            ['horizontal', 'vertical', 'diagonal'],
        ));
        $directions = $directions === [] ? ['horizontal', 'vertical', 'diagonal'] : $directions;
        $allowReverse = $this->boolConfig($config, 'allow_reverse', true);
        $words = $this->wordsFromConfig($config);

        $grid = [];
        if ($this->boolConfig($config, 'use_custom_grid') && trim((string) ($config['grid_text'] ?? '')) !== '') {
            $grid = $this->parseGridText((string) $config['grid_text']);
            $grid = $this->gridIsRectangular($grid) ? $grid : [];
        }

        if ($grid === []) {
            $grid = $this->generateGrid($rows, $columns, $words, $directions, $allowReverse, (string) $puzzle->getKey());
        }

        $placedWords = array_values(array_filter($words, fn (string $word) => $this->wordExistsInGrid($word, $grid, $directions, $allowReverse)));

        return [
            'rows' => count($grid),
            'columns' => count($grid[0] ?? []),
            'grid' => $grid,
            'words' => $placedWords === [] ? $words : $placedWords,
            'directions' => $directions,
            'allow_reverse' => $allowReverse,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $state
     */
    public function validate(Puzzle $puzzle, array $payload, array $state = []): EngineResult
    {
        $public = $this->publicConfig($puzzle);
        $grid = $public['grid'];
        $coordinates = $payload['coordinates'] ?? $payload['path'] ?? [];

        if (! is_array($coordinates) || count($coordinates) < 2 || $grid === []) {
            return EngineResult::reject('Select a straight line of letters.', $state, [
                'counts_as_attempt' => true,
            ]);
        }

        $normalized = [];
        $letters = '';

        foreach ($coordinates as $coordinate) {
            if (! is_array($coordinate) || ! array_key_exists('row', $coordinate) || ! array_key_exists('column', $coordinate)) {
                return EngineResult::reject('Invalid selection coordinates.', $state, ['counts_as_attempt' => true]);
            }

            $row = (int) $coordinate['row'];
            $column = (int) $coordinate['column'];

            if (! isset($grid[$row][$column])) {
                return EngineResult::reject('Selection is outside the grid.', $state, ['counts_as_attempt' => true]);
            }

            $normalized[] = [$row, $column];
            $letters .= $grid[$row][$column];
        }

        if (! $this->isStraightLine($normalized, $public['directions'])) {
            return EngineResult::reject('Words must be selected in an allowed straight direction.', $state, [
                'counts_as_attempt' => true,
            ]);
        }

        $candidate = mb_strtoupper($letters);
        $reverse = $this->reverseString($candidate);
        $matched = null;

        foreach ($public['words'] as $word) {
            if ($candidate === $word || ($public['allow_reverse'] && $reverse === $word)) {
                $matched = $word;
                break;
            }
        }

        if ($matched === null) {
            return EngineResult::reject('That selection is not one of the hidden words.', $state, [
                'counts_as_attempt' => true,
            ]);
        }

        $found = array_values(array_unique($state['found_words'] ?? []));

        if (in_array($matched, $found, true)) {
            return EngineResult::reject('You already found that word.', $state, [
                'counts_as_attempt' => true,
                'word' => $matched,
            ]);
        }

        $found[] = $matched;
        $state = ['found_words' => $found];
        $completed = count($found) >= count($public['words']);

        return EngineResult::accept(
            $completed ? 'All hidden words found!' : "You found: {$matched}",
            $state,
            $completed,
            [
                'word' => $matched,
                'found_count' => count($found),
                'total_words' => count($public['words']),
                'counts_as_attempt' => false,
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $config
     * @return list<string>
     */
    private function wordsFromConfig(array $config): array
    {
        $words = [];

        foreach ((array) ($config['words'] ?? []) as $item) {
            $word = is_array($item) ? ($item['word'] ?? '') : $item;
            $word = mb_strtoupper(preg_replace('/\s+/u', '', trim((string) $word)) ?? '');

            if ($word !== '') {
                $words[] = $word;
            }
        }

        return array_values(array_unique($words));
    }

    /**
     * @param  list<string>  $words
     * @param  list<string>  $directions
     * @return array<int, array<int, string>>
     */
    private function generateGrid(int $rows, int $columns, array $words, array $directions, bool $allowReverse, string $seed): array
    {
        $grid = array_fill(0, $rows, array_fill(0, $columns, ''));
        $vectors = $this->directionVectors($directions, $allowReverse);

        foreach ($words as $word) {
            $letters = preg_split('//u', $word, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $length = count($letters);

            if ($length === 0 || $length > max($rows, $columns)) {
                continue;
            }

            $placed = false;
            $attempts = 0;

            while (! $placed && $attempts < 600) {
                $attempts++;
                $vector = $vectors[$attempts % count($vectors)];
                $startRow = (int) (hexdec(substr(hash('sha256', $seed.':'.$word.':r:'.$attempts), 0, 8)) % $rows);
                $startColumn = (int) (hexdec(substr(hash('sha256', $seed.':'.$word.':c:'.$attempts), 0, 8)) % $columns);
                $endRow = $startRow + ($vector[0] * ($length - 1));
                $endColumn = $startColumn + ($vector[1] * ($length - 1));

                if ($endRow < 0 || $endRow >= $rows || $endColumn < 0 || $endColumn >= $columns) {
                    continue;
                }

                $fits = true;
                foreach ($letters as $index => $letter) {
                    $row = $startRow + ($vector[0] * $index);
                    $column = $startColumn + ($vector[1] * $index);
                    $cell = $grid[$row][$column];

                    if ($cell !== '' && $cell !== $letter) {
                        $fits = false;
                        break;
                    }
                }

                if (! $fits) {
                    continue;
                }

                foreach ($letters as $index => $letter) {
                    $grid[$startRow + ($vector[0] * $index)][$startColumn + ($vector[1] * $index)] = $letter;
                }

                $placed = true;
            }
        }

        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';

        foreach ($grid as $row => $cells) {
            foreach ($cells as $column => $cell) {
                if ($cell === '') {
                    $index = (int) (hexdec(substr(hash('sha256', $seed.':'.$row.':'.$column), 0, 8)) % 26);
                    $grid[$row][$column] = $alphabet[$index];
                }
            }
        }

        return $grid;
    }

    /**
     * @param  list<string>  $directions
     * @return list<array{0: int, 1: int}>
     */
    private function directionVectors(array $directions, bool $allowReverse): array
    {
        $positive = [];

        if (in_array('horizontal', $directions, true)) {
            $positive[] = [0, 1];
        }
        if (in_array('vertical', $directions, true)) {
            $positive[] = [1, 0];
        }
        if (in_array('diagonal', $directions, true)) {
            $positive[] = [1, 1];
        }

        $vectors = $positive;

        if ($allowReverse) {
            foreach ($positive as $vector) {
                $vectors[] = [-$vector[0], -$vector[1]];
            }
        }

        return $vectors === [] ? [[0, 1], [1, 0]] : $vectors;
    }

    /**
     * @param  array<int, array<int, string>>  $grid
     * @param  list<string>  $directions
     */
    private function wordExistsInGrid(string $word, array $grid, array $directions, bool $allowReverse): bool
    {
        $letters = mb_str_split($word);

        foreach ($grid as $row => $cells) {
            foreach ($cells as $column => $cell) {
                foreach ($this->directionVectors($directions, true) as [$rowStep, $columnStep]) {
                    $found = '';

                    for ($index = 0; $index < count($letters); $index++) {
                        $r = $row + ($rowStep * $index);
                        $c = $column + ($columnStep * $index);

                        if (! isset($grid[$r][$c])) {
                            continue 2;
                        }

                        $found .= $grid[$r][$c];
                    }

                    if ($found === $word || ($allowReverse && $this->reverseString($found) === $word)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /**
     * @param  array<int, array{0: int, 1: int}>  $coordinates
     * @param  list<string>  $directions
     */
    private function isStraightLine(array $coordinates, array $directions): bool
    {
        $lastKey = array_key_last($coordinates);

        if ($lastKey === null) {
            return false;
        }

        $first = $coordinates[0];
        $last = $coordinates[$lastKey];
        $rowDelta = $last[0] - $first[0];
        $columnDelta = $last[1] - $first[1];
        $steps = count($coordinates) - 1;

        if ($steps < 1) {
            return false;
        }

        if ($rowDelta !== 0 && $columnDelta !== 0 && abs($rowDelta) !== abs($columnDelta)) {
            return false;
        }

        if (abs($rowDelta) > $steps || abs($columnDelta) > $steps) {
            return false;
        }

        $rowStep = $rowDelta === 0 ? 0 : ($rowDelta > 0 ? 1 : -1);
        $columnStep = $columnDelta === 0 ? 0 : ($columnDelta > 0 ? 1 : -1);
        $direction = $rowStep === 0 ? 'horizontal' : ($columnStep === 0 ? 'vertical' : 'diagonal');

        if (! in_array($direction, $directions, true)) {
            return false;
        }

        foreach ($coordinates as $index => $coordinate) {
            if ($coordinate !== [$first[0] + ($rowStep * $index), $first[1] + ($columnStep * $index)]) {
                return false;
            }
        }

        return true;
    }

    private function reverseString(string $value): string
    {
        return implode('', array_reverse(mb_str_split($value)));
    }
}
