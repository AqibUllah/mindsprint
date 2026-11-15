<?php

namespace App\GameEngines\Engines;

use App\GameEngines\BaseGameEngine;
use App\GameEngines\DTO\EngineResult;
use App\Models\Puzzle;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;

class SpotTheDifferenceEngine extends BaseGameEngine
{
    public function key(): string
    {
        return 'spot_the_difference';
    }

    public function label(): string
    {
        return 'Spot the Difference';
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
        return 'Difference coordinates are private. Only the number of differences is included in public game data.';
    }

    public function attemptLabel(): string
    {
        return 'Maximum wrong clicks';
    }

    public function attemptHelper(): string
    {
        return 'Finding a difference does not consume an attempt. Wrong clicks do.';
    }

    /** @return array<int, mixed> */
    public function formSchema(): array
    {
        return [
            FileUpload::make('engine_config.original_image')
                ->label('Original image')
                ->image()
                ->disk('public')
                ->directory('puzzle-engines/spot-difference')
                ->required(),
            FileUpload::make('engine_config.modified_image')
                ->label('Modified image')
                ->image()
                ->disk('public')
                ->directory('puzzle-engines/spot-difference')
                ->required(),
            Repeater::make('engine_config.differences')
                ->label('Difference regions')
                ->schema([
                    TextInput::make('x')->label('X (%)')->numeric()->minValue(0)->maxValue(100)->required(),
                    TextInput::make('y')->label('Y (%)')->numeric()->minValue(0)->maxValue(100)->required(),
                    TextInput::make('radius')->label('Radius (%)')->numeric()->minValue(1)->maxValue(30)->default(5)->required(),
                ])
                ->columns(3)->minItems(1)->defaultItems(3)->required()->columnSpanFull(),
        ];
    }

    /** @return array<string, mixed> */
    public function publicConfig(Puzzle $puzzle): array
    {
        $config = $this->config($puzzle);

        return [
            'original_url' => $this->publicUrl($config['original_image'] ?? null),
            'modified_url' => $this->publicUrl($config['modified_image'] ?? null),
            'difference_count' => count((array) ($config['differences'] ?? [])),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $state
     */
    public function validate(Puzzle $puzzle, array $payload, array $state = []): EngineResult
    {
        $config = $this->config($puzzle);
        $differences = array_values(array_filter((array) ($config['differences'] ?? []), 'is_array'));
        $point = $payload['point'] ?? $payload['selection'] ?? [];

        if ($differences === []) {
            return EngineResult::reject('This spot-the-difference puzzle has no configured differences.', $state, [
                'counts_as_attempt' => true,
            ]);
        }

        if (is_array($point) && isset($point['x'], $point['y'])) {
            $x = (float) $point['x'];
            $y = (float) $point['y'];
        } elseif (is_array($point) && isset($point[0], $point[1])) {
            $x = (float) $point[0];
            $y = (float) $point[1];
        } else {
            $x = (float) ($payload['x'] ?? -1);
            $y = (float) ($payload['y'] ?? -1);
        }

        if ($x < 0 || $x > 100 || $y < 0 || $y > 100) {
            return EngineResult::reject('Click inside the image.', $state, ['counts_as_attempt' => true]);
        }

        $found = array_values(array_unique(array_map('intval', $state['found'] ?? [])));

        foreach ($differences as $index => $difference) {
            if (in_array($index, $found, true)) {
                continue;
            }

            $dx = $x - (float) ($difference['x'] ?? 0);
            $dy = $y - (float) ($difference['y'] ?? 0);
            $radius = max(1.0, (float) ($difference['radius'] ?? 5));

            if (sqrt(($dx * $dx) + ($dy * $dy)) <= $radius) {
                $found[] = $index;
                $completed = count($found) >= count($differences);
                $state = ['found' => $found];

                return EngineResult::accept(
                    $completed ? 'All differences found!' : 'Difference found.',
                    $state,
                    $completed,
                    [
                        'difference' => $index,
                        'found_count' => count($found),
                        'total_differences' => count($differences),
                        'counts_as_attempt' => false,
                    ],
                );
            }
        }

        return EngineResult::reject('No difference at that spot.', $state, [
            'is_correct' => false,
            'counts_as_attempt' => true,
        ]);
    }
}
