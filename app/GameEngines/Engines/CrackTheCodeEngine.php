<?php

namespace App\GameEngines\Engines;

use App\GameEngines\BaseGameEngine;
use App\GameEngines\DTO\EngineResult;
use App\Models\Puzzle;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

class CrackTheCodeEngine extends BaseGameEngine
{
    public function key(): string
    {
        return 'crack_the_code';
    }

    public function label(): string
    {
        return 'Crack the Code';
    }

    public function solutionLabel(): string
    {
        return 'Correct code';
    }

    public function solutionHelper(): string
    {
        return 'Enter the exact private code. Leading zeroes are preserved and the value is encrypted at rest.';
    }

    /** @return array<int, mixed> */
    public function formSchema(): array
    {
        return [
            Select::make('engine_config.character_set')
                ->label('Code type')
                ->options([
                    'numeric' => 'Numeric (0-9)',
                    'alphabetic' => 'Alphabetic (A-Z)',
                    'alphanumeric' => 'Alphanumeric (A-Z, 0-9)',
                ])
                ->default('numeric')
                ->required(),
            TextInput::make('engine_config.code_length')
                ->label('Code length')
                ->numeric()
                ->integer()
                ->minValue(2)
                ->maxValue(12)
                ->default(3)
                ->required(),
            Toggle::make('engine_config.allow_repeated_characters')
                ->label('Allow repeated characters')
                ->default(false),
            Toggle::make('engine_config.case_sensitive')
                ->label('Case-sensitive code')
                ->default(false),
        ];
    }

    /** @return array<string, mixed> */
    public function publicConfig(Puzzle $puzzle): array
    {
        $config = $this->config($puzzle);

        return [
            'character_set' => $config['character_set'] ?? 'numeric',
            'code_length' => $this->intConfig($config, 'code_length', max(2, mb_strlen($this->solution($puzzle)))),
            'allow_repeated_characters' => $this->boolConfig($config, 'allow_repeated_characters'),
            'case_sensitive' => $this->boolConfig($config, 'case_sensitive'),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $state
     */
    public function validate(Puzzle $puzzle, array $payload, array $state = []): EngineResult
    {
        $config = $this->config($puzzle);
        $solution = (string) ($puzzle->solution ?? '');
        $caseSensitive = $this->boolConfig($config, 'case_sensitive');
        $guess = (string) ($payload['answer'] ?? $payload['guess'] ?? '');
        $guess = $this->normalizeText($guess, $caseSensitive);
        $expected = $this->normalizeText($solution, $caseSensitive);
        $length = $this->intConfig($config, 'code_length', max(2, mb_strlen($expected)));
        $charset = $config['character_set'] ?? 'numeric';

        $pattern = match ($charset) {
            'alphabetic' => '/^[\pL]+$/u',
            'alphanumeric' => '/^[\pL\pN]+$/u',
            default => '/^\d+$/u',
        };

        if ($expected === '' || mb_strlen($guess) !== $length || ! preg_match($pattern, $guess)) {
            return EngineResult::reject(
                "Enter exactly {$length} valid ".match ($charset) {
                    'alphabetic' => 'letters',
                    'alphanumeric' => 'letters or numbers',
                    default => 'digits',
                }.'.',
                $state,
                ['is_correct' => false, 'counts_as_attempt' => true],
            );
        }

        if (! $this->boolConfig($config, 'allow_repeated_characters') && count(array_unique(mb_str_split($guess))) !== mb_strlen($guess)) {
            return EngineResult::reject('Repeated characters are not allowed.', $state, [
                'is_correct' => false,
                'counts_as_attempt' => true,
            ]);
        }

        $correct = hash_equals($expected, $guess);

        return new EngineResult(
            accepted: $correct,
            completed: $correct,
            state: $state,
            message: $correct ? 'Correct code!' : 'That code is not correct. Try again.',
            meta: ['is_correct' => $correct, 'counts_as_attempt' => true],
        );
    }
}
