<?php

namespace App\GameEngines\Engines;

use App\GameEngines\BaseGameEngine;
use App\GameEngines\DTO\EngineResult;
use App\Models\Puzzle;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

class WordScrambleEngine extends BaseGameEngine
{
    public function key(): string
    {
        return 'word_scramble';
    }

    public function label(): string
    {
        return 'Word Scramble';
    }

    public function solutionLabel(): string
    {
        return 'Original word or phrase';
    }

    public function solutionHelper(): string
    {
        return 'The letters are scrambled automatically. Any length is supported. This value is encrypted and never sent to the browser.';
    }

    /** @return array<int, mixed> */
    public function formSchema(): array
    {
        return [
            Select::make('engine_config.character_set')
                ->label('Answer type')
                ->options([
                    'alphabetic' => 'Alphabetic',
                    'numeric' => 'Numeric',
                    'alphanumeric' => 'Alphanumeric',
                ])
                ->default('alphabetic')
                ->required(),
            Toggle::make('engine_config.allow_spaces')
                ->label('Allow spaces in the answer')
                ->default(false),
            Toggle::make('engine_config.case_sensitive')
                ->label('Case-sensitive answer')
                ->default(false),
            Toggle::make('engine_config.shuffle_on_each_load')
                ->label('Shuffle differently on each page load')
                ->default(false),
            TextInput::make('engine_config.manual_scramble')
                ->label('Manual scrambled letters')
                ->maxLength(255)
                ->helperText('Optional. Leave empty to generate the scramble from the original answer.'),
            TagsInput::make('engine_config.acceptable_answers')
                ->label('Other acceptable answers')
                ->placeholder('Type an answer and press Enter')
                ->helperText('Optional alternative spellings or translations accepted as correct.'),
        ];
    }

    /** @return array<string, mixed> */
    public function publicConfig(Puzzle $puzzle): array
    {
        $config = $this->config($puzzle);
        $answer = (string) ($puzzle->solution ?? '');
        $allowSpaces = $this->boolConfig($config, 'allow_spaces');
        $manual = trim((string) ($config['manual_scramble'] ?? ''));

        if ($manual !== '') {
            $letters = preg_split('//u', preg_replace('/[\s\-_]+/u', '', $manual) ?? '', -1, PREG_SPLIT_NO_EMPTY) ?: [];
        } else {
            $letters = preg_split('//u', $answer, -1, PREG_SPLIT_NO_EMPTY) ?: [];

            if (! $allowSpaces) {
                $letters = array_values(array_filter($letters, fn ($char) => ! preg_match('/\s/u', $char)));
            }
        }

        if (count($letters) > 1) {
            $letters = $this->boolConfig($config, 'shuffle_on_each_load')
                ? $this->shuffleRandom($letters)
                : $this->seededShuffle($letters, $puzzle->getKey().':'.$answer);

            if (implode('', $letters) === $answer && count($letters) > 2) {
                $letters = array_merge(array_slice($letters, 1), [$letters[0]]);
            }
        }

        return [
            'scrambled_letters' => implode(' ', $letters),
            'character_set' => $config['character_set'] ?? 'alphabetic',
            'allow_spaces' => $allowSpaces,
            'case_sensitive' => $this->boolConfig($config, 'case_sensitive'),
            'length' => count($letters),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $state
     */
    public function validate(Puzzle $puzzle, array $payload, array $state = []): EngineResult
    {
        $config = $this->config($puzzle);
        $caseSensitive = $this->boolConfig($config, 'case_sensitive');
        $allowSpaces = $this->boolConfig($config, 'allow_spaces');
        $guess = (string) ($payload['answer'] ?? $payload['guess'] ?? '');
        $guess = $this->normalizeText($guess, $caseSensitive);

        $answers = array_merge([(string) ($puzzle->solution ?? '')], $this->normalizeList($config['acceptable_answers'] ?? []));
        $answers = array_values(array_filter(array_map(function (string $answer) use ($caseSensitive, $allowSpaces): string {
            $answer = $this->normalizeText($answer, $caseSensitive);

            return $allowSpaces ? $answer : (preg_replace('/\s+/u', '', $answer) ?? $answer);
        }, $answers), fn (string $answer) => $answer !== ''));

        if ($allowSpaces) {
            $guess = preg_replace('/\s+/u', ' ', $guess) ?? $guess;
        } else {
            $guess = preg_replace('/\s+/u', '', $guess) ?? $guess;
        }

        $characterSet = $config['character_set'] ?? 'alphabetic';
        $pattern = match ($characterSet) {
            'numeric' => $allowSpaces ? '/^[\pN\s]+$/u' : '/^[\pN]+$/u',
            'alphanumeric' => $allowSpaces ? '/^[\pL\pN\s]+$/u' : '/^[\pL\pN]+$/u',
            default => $allowSpaces ? '/^[\pL\s]+$/u' : '/^[\pL]+$/u',
        };

        if ($guess === '' || $answers === [] || ! preg_match($pattern, $guess)) {
            return EngineResult::reject('Enter a valid answer.', $state, [
                'is_correct' => false,
                'counts_as_attempt' => true,
            ]);
        }

        $correct = in_array($guess, $answers, true);

        return new EngineResult(
            accepted: $correct,
            completed: $correct,
            state: $state,
            message: $correct ? 'You unscrambled the word!' : 'Not quite. Try again.',
            meta: ['is_correct' => $correct, 'counts_as_attempt' => true],
        );
    }

    /**
     * @param  list<string>  $letters
     * @return list<string>
     */
    private function shuffleRandom(array $letters): array
    {
        shuffle($letters);

        return $letters;
    }
}
