<?php

namespace App\GameEngines\Engines;

use App\GameEngines\BaseGameEngine;
use App\GameEngines\DTO\EngineResult;
use App\Models\Puzzle;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

class JigsawPuzzleEngine extends BaseGameEngine
{
    public function key(): string
    {
        return 'jigsaw_puzzle';
    }

    public function label(): string
    {
        return 'Jigsaw Puzzle';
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
        return 'The target piece order is configured below and validated on the server.';
    }

    /** @return array<int, mixed> */
    public function formSchema(): array
    {
        return [
            FileUpload::make('engine_config.image')
                ->label('Puzzle image')
                ->image()
                ->disk('public')
                ->directory('puzzle-engines/jigsaw')
                ->required(),
            TextInput::make('engine_config.rows')
                ->label('Piece rows')
                ->numeric()->integer()->minValue(2)->maxValue(8)->default(3)->required(),
            TextInput::make('engine_config.columns')
                ->label('Piece columns')
                ->numeric()->integer()->minValue(2)->maxValue(8)->default(3)->required(),
            TextInput::make('engine_config.initial_arrangement')
                ->label('Initial arrangement')
                ->helperText('Optional comma-separated piece indexes. Leave empty to shuffle automatically.')
                ->columnSpanFull(),
            TextInput::make('engine_config.target_arrangement')
                ->label('Target arrangement')
                ->helperText('Optional comma-separated piece indexes. Leave empty for 0, 1, 2, …')
                ->columnSpanFull(),
            Toggle::make('engine_config.show_numbers')
                ->label('Show piece numbers')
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
            $target = range(0, $total - 1);
        }

        $initial = $this->arrangement($config['initial_arrangement'] ?? '', $total);

        if ($initial === []) {
            $initial = $this->seededShuffle($target, (string) $puzzle->getKey());
        }

        return [
            'image_url' => $this->publicUrl($config['image'] ?? null),
            'show_numbers' => $this->boolConfig($config, 'show_numbers'),
            'rows' => $rows,
            'columns' => $columns,
            'total' => $total,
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
        $arrangement = $this->arrangement($payload['arrangement'] ?? [], $public['total']);

        if ($arrangement === []) {
            return EngineResult::reject('The piece arrangement is invalid.', $state, ['counts_as_attempt' => true]);
        }

        $correct = $arrangement === $this->targetArrangement($puzzle, $public['total']);

        return new EngineResult(
            accepted: $correct,
            completed: $correct,
            state: ['arrangement' => $arrangement],
            message: $correct ? 'The jigsaw is complete!' : 'The pieces are not in the right order yet.',
            meta: ['is_correct' => $correct, 'counts_as_attempt' => true],
        );
    }

    /** @return list<int> */
    private function targetArrangement(Puzzle $puzzle, int $total): array
    {
        $target = $this->arrangement($this->config($puzzle)['target_arrangement'] ?? '', $total);

        return $target === [] ? range(0, $total - 1) : $target;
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
}
