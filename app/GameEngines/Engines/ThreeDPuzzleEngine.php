<?php

namespace App\GameEngines\Engines;

use App\GameEngines\BaseGameEngine;
use App\GameEngines\DTO\EngineResult;
use App\Models\Puzzle;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

class ThreeDPuzzleEngine extends BaseGameEngine
{
    public function key(): string
    {
        return '3d_puzzle';
    }

    public function label(): string
    {
        return '3D Puzzle';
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
        return 'Target positions and rotations are configured below. The server validates the final scene state.';
    }

    public function attemptLabel(): string
    {
        return 'Maximum submissions';
    }

    public function attemptHelper(): string
    {
        return 'Each submitted 3D arrangement consumes one attempt.';
    }

    /** @return array<int, mixed> */
    public function formSchema(): array
    {
        return [
            Repeater::make('engine_config.objects')
                ->label('3D objects')
                ->schema([
                    TextInput::make('id')->label('Unique ID')->required()->maxLength(40),
                    TextInput::make('label')->label('Label')->required()->maxLength(60),
                    TextInput::make('color')->label('Color')->default('#38bdf8')->maxLength(20),
                    TextInput::make('start_x')->label('Start X')->numeric()->default(0)->required(),
                    TextInput::make('start_y')->label('Start Y')->numeric()->default(0)->required(),
                    TextInput::make('start_z')->label('Start Z')->numeric()->default(0)->required(),
                    TextInput::make('target_x')->label('Target X')->numeric()->default(0)->required(),
                    TextInput::make('target_y')->label('Target Y')->numeric()->default(0)->required(),
                    TextInput::make('target_z')->label('Target Z')->numeric()->default(0)->required(),
                    TextInput::make('target_rotation_y')->label('Target Y rotation')->numeric()->default(0),
                ])
                ->columns(4)->minItems(1)->defaultItems(2)->required()->columnSpanFull(),
            TextInput::make('engine_config.camera_x')->label('Camera X')->numeric()->default(6),
            TextInput::make('engine_config.camera_y')->label('Camera Y')->numeric()->default(5),
            TextInput::make('engine_config.camera_z')->label('Camera Z')->numeric()->default(8),
            TextInput::make('engine_config.look_at_x')->label('Look-at X')->numeric()->default(0),
            TextInput::make('engine_config.look_at_y')->label('Look-at Y')->numeric()->default(0),
            TextInput::make('engine_config.look_at_z')->label('Look-at Z')->numeric()->default(0),
            TextInput::make('engine_config.movement_step')->label('Movement step')->numeric()->minValue(0.1)->default(1),
            TextInput::make('engine_config.tolerance')->label('Completion tolerance')->numeric()->minValue(0.05)->default(0.4),
            Toggle::make('engine_config.require_rotation')->label('Require target Y rotation')->default(false),
        ];
    }

    /** @return array<string, mixed> */
    public function publicConfig(Puzzle $puzzle): array
    {
        $config = $this->config($puzzle);
        $objects = [];

        foreach ((array) ($config['objects'] ?? []) as $index => $object) {
            if (! is_array($object)) {
                continue;
            }

            $id = trim((string) ($object['id'] ?? ''));

            if ($id === '') {
                $id = 'object-'.$index;
            }

            $objects[] = [
                'id' => $id,
                'label' => (string) ($object['label'] ?? $id),
                'color' => (string) ($object['color'] ?? '#38bdf8'),
                'start' => [
                    (float) ($object['start_x'] ?? 0),
                    (float) ($object['start_y'] ?? 0),
                    (float) ($object['start_z'] ?? 0),
                ],
            ];
        }

        return [
            'objects' => $objects,
            'camera' => [
                'position' => [
                    (float) ($config['camera_x'] ?? 6),
                    (float) ($config['camera_y'] ?? 5),
                    (float) ($config['camera_z'] ?? 8),
                ],
                'look_at' => [
                    (float) ($config['look_at_x'] ?? 0),
                    (float) ($config['look_at_y'] ?? 0),
                    (float) ($config['look_at_z'] ?? 0),
                ],
            ],
            'movement_step' => (float) ($config['movement_step'] ?? 1),
            'tolerance' => (float) ($config['tolerance'] ?? 0.4),
            'require_rotation' => $this->boolConfig($config, 'require_rotation'),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $state
     */
    public function validate(Puzzle $puzzle, array $payload, array $state = []): EngineResult
    {
        $public = $this->publicConfig($puzzle);
        $targets = $this->targets($puzzle);
        $submitted = $payload['objects'] ?? $payload['positions'] ?? [];

        if ($targets === [] || ! is_array($submitted)) {
            return EngineResult::reject('Submit the positions of every object.', $state, ['counts_as_attempt' => true]);
        }

        $byId = [];

        if (! array_is_list($submitted)) {
            foreach ($submitted as $id => $object) {
                $byId[(string) $id] = $object;
            }
        } else {
            foreach ($submitted as $object) {
                if (is_array($object) && isset($object['id'])) {
                    $byId[(string) $object['id']] = $object;
                }
            }
        }

        $tolerance = max(0.05, (float) $public['tolerance']);

        foreach ($targets as $id => $expected) {
            $object = $byId[$id] ?? null;

            if (! is_array($object)) {
                return EngineResult::reject('Every object must be included in the final scene.', $state, [
                    'counts_as_attempt' => true,
                ]);
            }

            $position = $object['position'] ?? $object;

            if (! is_array($position)) {
                return EngineResult::reject('Every object must include its position.', $state, [
                    'counts_as_attempt' => true,
                ]);
            }

            $x = (float) ($position['x'] ?? $position[0] ?? 0);
            $y = (float) ($position['y'] ?? $position[1] ?? 0);
            $z = (float) ($position['z'] ?? $position[2] ?? 0);

            $distance = sqrt(
                (($x - $expected['position'][0]) ** 2)
                + (($y - $expected['position'][1]) ** 2)
                + (($z - $expected['position'][2]) ** 2),
            );

            if ($distance > $tolerance) {
                return EngineResult::reject('Not every object is in its target position.', $state, [
                    'is_correct' => false,
                    'counts_as_attempt' => true,
                ]);
            }

            if ($public['require_rotation']) {
                $rotation = (float) ($object['rotation_y'] ?? $object['rotation']['y'] ?? 0);
                $difference = abs($rotation - $expected['rotation_y']);

                if ($difference > max(1.0, $tolerance * 10)) {
                    return EngineResult::reject('An object has not reached its target rotation.', $state, [
                        'is_correct' => false,
                        'counts_as_attempt' => true,
                    ]);
                }
            }
        }

        return EngineResult::accept('The 3D scene is complete!', ['objects' => $byId], true, [
            'is_correct' => true,
            'counts_as_attempt' => true,
        ]);
    }

    /**
     * @return array<string, array{position: array{0: float, 1: float, 2: float}, rotation_y: float}>
     */
    private function targets(Puzzle $puzzle): array
    {
        $targets = [];

        foreach ((array) ($this->config($puzzle)['objects'] ?? []) as $index => $object) {
            if (! is_array($object)) {
                continue;
            }

            $id = trim((string) ($object['id'] ?? ''));

            if ($id === '') {
                $id = 'object-'.$index;
            }

            $targets[$id] = [
                'position' => [
                    (float) ($object['target_x'] ?? 0),
                    (float) ($object['target_y'] ?? 0),
                    (float) ($object['target_z'] ?? 0),
                ],
                'rotation_y' => (float) ($object['target_rotation_y'] ?? 0),
            ];
        }

        return $targets;
    }
}
