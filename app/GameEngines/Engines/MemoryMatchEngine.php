<?php

namespace App\GameEngines\Engines;

use App\GameEngines\BaseGameEngine;
use App\GameEngines\DTO\EngineResult;
use App\Models\Puzzle;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

class MemoryMatchEngine extends BaseGameEngine
{
    public function key(): string
    {
        return 'memory_match';
    }

    public function label(): string
    {
        return 'Memory Match';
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
        return 'Card pairs are configured below. The server tracks every accepted match.';
    }

    public function attemptLabel(): string
    {
        return 'Maximum wrong matches';
    }

    public function attemptHelper(): string
    {
        return 'A correct pair does not consume an attempt. A wrong pair does.';
    }

    /** @return array<int, mixed> */
    public function formSchema(): array
    {
        return [
            Select::make('engine_config.card_type')
                ->label('Card type')
                ->options(['text' => 'Text', 'image' => 'Image', 'mixed' => 'Text and image'])
                ->default('text')
                ->required(),
            TextInput::make('engine_config.columns')
                ->label('Grid columns')
                ->numeric()->integer()->minValue(2)->maxValue(8)->default(4)->required(),
            Toggle::make('engine_config.shuffle_on_each_load')
                ->label('Shuffle differently on each page load')
                ->default(false),
            Repeater::make('engine_config.pairs')
                ->label('Card pairs')
                ->schema([
                    TextInput::make('label')->label('Text / pair name')->required()->maxLength(60),
                    FileUpload::make('image')
                        ->label('Image (optional)')
                        ->image()
                        ->disk('public')
                        ->directory('puzzle-engines/memory'),
                ])
                ->columns(2)->minItems(2)->defaultItems(4)->required()->columnSpanFull(),
        ];
    }

    /** @return array<string, mixed> */
    public function publicConfig(Puzzle $puzzle): array
    {
        $config = $this->config($puzzle);
        $cards = [];

        foreach ((array) ($config['pairs'] ?? []) as $index => $pair) {
            if (! is_array($pair)) {
                continue;
            }

            $label = trim((string) ($pair['label'] ?? ''));

            if ($label === '') {
                continue;
            }

            $card = [
                'key' => mb_strtolower($label),
                'label' => $label,
                'image_url' => $this->publicUrl($pair['image'] ?? null),
            ];

            $cards[] = $card;
            $cards[] = $card;
        }

        $cards = $this->boolConfig($config, 'shuffle_on_each_load')
            ? $this->shuffleRandom($cards)
            : $this->seededShuffle($cards, (string) $puzzle->getKey());

        return [
            'card_type' => $config['card_type'] ?? 'text',
            'columns' => max(2, $this->intConfig($config, 'columns', 4)),
            'cards' => $cards,
            'total_pairs' => intdiv(count($cards), 2),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $state
     */
    public function validate(Puzzle $puzzle, array $payload, array $state = []): EngineResult
    {
        $public = $this->publicConfig($puzzle);
        $cards = $public['cards'];
        $selection = $payload['cards'] ?? $payload['selection'] ?? [];

        if (! is_array($selection) || count($selection) !== 2) {
            return EngineResult::reject('Select two cards.', $state, ['counts_as_attempt' => true]);
        }

        $first = (int) ($selection[0] ?? -1);
        $second = (int) ($selection[1] ?? -1);

        if ($first === $second || ! isset($cards[$first], $cards[$second])) {
            return EngineResult::reject('Select two different cards.', $state, ['counts_as_attempt' => true]);
        }

        $matched = array_values(array_unique(array_map('intval', $state['matched'] ?? [])));

        if (in_array($first, $matched, true) || in_array($second, $matched, true)) {
            return EngineResult::reject('Those cards are already matched.', $state, ['counts_as_attempt' => true]);
        }

        if ($cards[$first]['key'] !== $cards[$second]['key']) {
            return EngineResult::reject('Those cards do not match.', $state, [
                'is_correct' => false,
                'counts_as_attempt' => true,
            ]);
        }

        $matched[] = $first;
        $matched[] = $second;
        $matched = array_values(array_unique($matched));
        $completed = count($matched) >= count($cards);
        $state = ['matched' => $matched];

        return EngineResult::accept(
            $completed ? 'Every pair is matched!' : 'Pair matched.',
            $state,
            $completed,
            [
                'is_correct' => true,
                'matched_count' => count($matched),
                'total_cards' => count($cards),
                'counts_as_attempt' => false,
            ],
        );
    }

    /**
     * @param  list<array<string, mixed>>  $cards
     * @return list<array<string, mixed>>
     */
    private function shuffleRandom(array $cards): array
    {
        shuffle($cards);

        return $cards;
    }
}
