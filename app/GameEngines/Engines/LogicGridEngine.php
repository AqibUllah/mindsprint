<?php

namespace App\GameEngines\Engines;

use App\GameEngines\BaseGameEngine;
use App\GameEngines\DTO\EngineResult;
use App\Models\Puzzle;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;

class LogicGridEngine extends BaseGameEngine
{
    public function key(): string
    {
        return 'logic_grid';
    }

    public function label(): string
    {
        return 'Logic Grid';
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
        return 'The correct row-to-column mapping is configured below and is never included in public game data.';
    }

    /** @return array<int, mixed> */
    public function formSchema(): array
    {
        return [
            Repeater::make('engine_config.rows')
                ->label('Rows / entities')
                ->schema([
                    TextInput::make('label')->label('Row label')->required()->maxLength(80),
                ])
                ->minItems(2)->defaultItems(3)->required()->columnSpanFull(),
            Repeater::make('engine_config.columns')
                ->label('Columns / options')
                ->schema([
                    TextInput::make('label')->label('Column label')->required()->maxLength(80),
                ])
                ->minItems(2)->defaultItems(3)->required()->columnSpanFull(),
            TagsInput::make('engine_config.clues')
                ->label('Clues')
                ->placeholder('Type a clue and press Enter')
                ->columnSpanFull(),
            Repeater::make('engine_config.solution_mapping')
                ->label('Correct row-to-column mapping')
                ->schema([
                    TextInput::make('row')->label('Row label')->required()->maxLength(80),
                    TextInput::make('column')->label('Correct column label')->required()->maxLength(80),
                ])
                ->columns(2)->minItems(1)->defaultItems(2)->required()->columnSpanFull(),
        ];
    }

    /** @return array<string, mixed> */
    public function publicConfig(Puzzle $puzzle): array
    {
        $config = $this->config($puzzle);
        $rows = $this->labels($config['rows'] ?? []);
        $columns = $this->labels($config['columns'] ?? []);

        return [
            'rows' => $rows,
            'columns' => $columns,
            'clues' => array_values(array_filter(array_map(
                fn ($clue) => trim((string) (is_array($clue) ? ($clue['text'] ?? '') : $clue)),
                (array) ($config['clues'] ?? []),
            ))),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $state
     */
    public function validate(Puzzle $puzzle, array $payload, array $state = []): EngineResult
    {
        $config = $this->config($puzzle);
        $expected = [];

        foreach ((array) ($config['solution_mapping'] ?? []) as $mapping) {
            if (! is_array($mapping)) {
                continue;
            }

            $row = $this->normalizeKey((string) ($mapping['row'] ?? ''));
            $column = $this->normalizeKey((string) ($mapping['column'] ?? ''));

            if ($row !== '' && $column !== '') {
                $expected[$row] = $column;
            }
        }

        $given = $this->normalizeAssignment($payload['assignment'] ?? $payload['answer'] ?? []);

        if ($expected === [] || $given === []) {
            return EngineResult::reject('Assign a column to every row before submitting.', $state, [
                'counts_as_attempt' => true,
            ]);
        }

        foreach ($expected as $row => $column) {
            if (($given[$row] ?? null) !== $column) {
                return EngineResult::reject('The logic grid is not solved yet.', $state, [
                    'is_correct' => false,
                    'counts_as_attempt' => true,
                ]);
            }
        }

        return EngineResult::accept('The logic grid is solved!', $state, true, [
            'is_correct' => true,
            'counts_as_attempt' => true,
        ]);
    }

    /** @return list<string> */
    private function labels(mixed $items): array
    {
        $labels = [];

        foreach ((array) $items as $item) {
            $label = is_array($item) ? ($item['label'] ?? '') : $item;
            $label = trim((string) $label);

            if ($label !== '') {
                $labels[] = $label;
            }
        }

        return array_values(array_unique($labels));
    }

    /** @return array<string, string> */
    private function normalizeAssignment(mixed $assignment): array
    {
        $normalized = [];

        if (! is_array($assignment)) {
            return $normalized;
        }

        if (! array_is_list($assignment)) {
            foreach ($assignment as $row => $column) {
                $normalized[$this->normalizeKey((string) $row)] = $this->normalizeKey((string) $column);
            }

            return $normalized;
        }

        foreach ($assignment as $item) {
            if (! is_array($item)) {
                continue;
            }

            $row = $this->normalizeKey((string) ($item['row'] ?? ''));
            $column = $this->normalizeKey((string) ($item['column'] ?? ''));

            if ($row !== '' && $column !== '') {
                $normalized[$row] = $column;
            }
        }

        return $normalized;
    }
}
