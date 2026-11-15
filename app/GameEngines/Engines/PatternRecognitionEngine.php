<?php

namespace App\GameEngines\Engines;

use App\GameEngines\BaseGameEngine;
use App\GameEngines\DTO\EngineResult;
use App\Models\Puzzle;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;

class PatternRecognitionEngine extends BaseGameEngine
{
    public function key(): string
    {
        return 'pattern_recognition';
    }

    public function label(): string
    {
        return 'Pattern Recognition';
    }

    public function solutionLabel(): string
    {
        return 'Correct missing value';
    }

    public function solutionHelper(): string
    {
        return 'The correct value is encrypted and never included in public game data.';
    }

    /** @return array<int, mixed> */
    public function formSchema(): array
    {
        return [
            Select::make('engine_config.pattern_type')
                ->label('Pattern type')
                ->options([
                    'numeric' => 'Numeric',
                    'alphabetic' => 'Alphabetic',
                    'visual' => 'Visual',
                ])
                ->default('numeric')
                ->required(),
            Select::make('engine_config.answer_mode')
                ->label('Answer mode')
                ->options([
                    'text' => 'Text input',
                    'multiple_choice' => 'Multiple choice',
                ])
                ->default('text')
                ->required()
                ->live(),
            Textarea::make('engine_config.pattern')
                ->label('Pattern')
                ->rows(3)
                ->required()
                ->helperText('Use a question mark for the missing value, for example: 2, 4, 8, 16, ?')
                ->columnSpanFull(),
            TagsInput::make('engine_config.options')
                ->label('Multiple-choice options')
                ->placeholder('Type an option and press Enter')
                ->visible(fn ($get): bool => $get('engine_config.answer_mode') === 'multiple_choice')
                ->columnSpanFull(),
        ];
    }

    /** @return array<string, mixed> */
    public function publicConfig(Puzzle $puzzle): array
    {
        $config = $this->config($puzzle);

        return [
            'pattern_type' => $config['pattern_type'] ?? 'numeric',
            'answer_mode' => $config['answer_mode'] ?? 'text',
            'pattern' => array_values(array_filter(
                preg_split('/\s*,\s*|\s+/u', trim((string) ($config['pattern'] ?? ''))) ?: [],
                fn (string $token) => $token !== '',
            )),
            'options' => $this->normalizeList($config['options'] ?? []),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $state
     */
    public function validate(Puzzle $puzzle, array $payload, array $state = []): EngineResult
    {
        $public = $this->publicConfig($puzzle);
        $expected = $this->normalizeText($this->solution($puzzle));
        $answer = $payload['answer'] ?? null;

        if (is_array($answer)) {
            $answer = reset($answer);
        }

        if (isset($payload['answer_index']) && is_numeric($payload['answer_index'])) {
            $index = (int) $payload['answer_index'];
            $answer = $public['options'][$index] ?? null;
        }

        if ($expected === '' || $answer === null || ! is_scalar($answer)) {
            return EngineResult::reject('Choose or enter an answer.', $state, ['counts_as_attempt' => true]);
        }

        if ($public['answer_mode'] === 'multiple_choice') {
            $options = array_map(fn ($option) => $this->normalizeText((string) $option), $public['options']);
            $given = $this->normalizeText((string) $answer);

            if (! in_array($given, $options, true)) {
                return EngineResult::reject('Choose one of the available options.', $state, [
                    'counts_as_attempt' => true,
                ]);
            }
        }

        $correct = hash_equals($expected, $this->normalizeText((string) $answer));

        return new EngineResult(
            accepted: $correct,
            completed: $correct,
            state: $state,
            message: $correct ? 'Pattern solved!' : 'That is not the missing value.',
            meta: ['is_correct' => $correct, 'counts_as_attempt' => true],
        );
    }
}
