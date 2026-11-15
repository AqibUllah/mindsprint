<?php

namespace App\GameEngines\Engines;

use App\GameEngines\BaseGameEngine;
use App\GameEngines\DTO\EngineResult;
use App\Models\Puzzle;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;

class NumberSequenceEngine extends BaseGameEngine
{
    public function key(): string
    {
        return 'number_sequence';
    }

    public function label(): string
    {
        return 'Number Sequence';
    }

    public function solutionLabel(): string
    {
        return 'Missing value(s)';
    }

    public function solutionHelper(): string
    {
        return 'Separate multiple missing values with commas. The values are encrypted and never sent to the browser.';
    }

    /** @return array<int, mixed> */
    public function formSchema(): array
    {
        return [
            Select::make('engine_config.sequence_type')
                ->label('Sequence type')
                ->options([
                    'numeric' => 'Numeric',
                    'alphabetic' => 'Alphabetic',
                    'alphanumeric' => 'Alphanumeric',
                ])
                ->default('numeric')
                ->required(),
            Textarea::make('engine_config.sequence')
                ->label('Sequence')
                ->rows(3)
                ->required()
                ->helperText('Use a question mark for each missing value, for example: 2, 4, 6, 8, ?')
                ->columnSpanFull(),
        ];
    }

    /** @return array<string, mixed> */
    public function publicConfig(Puzzle $puzzle): array
    {
        $config = $this->config($puzzle);
        $tokens = $this->sequenceTokens((string) ($config['sequence'] ?? ''));
        $missing = [];

        foreach ($tokens as $index => $token) {
            if ($this->isMissingToken($token)) {
                $missing[] = $index;
            }
        }

        return [
            'sequence_type' => $config['sequence_type'] ?? 'numeric',
            'sequence' => $tokens,
            'missing_positions' => $missing,
            'missing_count' => count($missing),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $state
     */
    public function validate(Puzzle $puzzle, array $payload, array $state = []): EngineResult
    {
        $expected = array_values(array_map(
            fn (string $value) => $this->normalizeAnswer($value),
            $this->solutionTokens($puzzle),
        ));
        $given = $this->normalizeList($payload['answers'] ?? $payload['answer'] ?? []);
        $given = array_values(array_map(fn (string $value) => $this->normalizeAnswer($value), $given));

        if ($expected === []) {
            return EngineResult::reject('This sequence has no configured answer.', $state, ['counts_as_attempt' => true]);
        }

        $correct = $given === $expected;

        return new EngineResult(
            accepted: $correct,
            completed: $correct,
            state: $state,
            message: $correct ? 'The sequence is complete!' : 'One or more missing values are incorrect.',
            meta: ['is_correct' => $correct, 'counts_as_attempt' => true],
        );
    }

    /** @return list<string> */
    private function sequenceTokens(string $sequence): array
    {
        return array_values(array_filter(
            preg_split('/\s*,\s*|\s+/u', trim($sequence)) ?: [],
            fn (string $token) => $token !== '',
        ));
    }

    private function isMissingToken(string $token): bool
    {
        return in_array(trim($token), ['?', '_', '...', '…'], true) || trim($token) === '';
    }

    private function normalizeAnswer(string $value): string
    {
        $value = trim($value);

        return is_numeric($value) ? (string) (0 + $value) : mb_strtoupper($value);
    }
}
