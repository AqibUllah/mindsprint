<?php

namespace App\Filament;

use App\GameEngines\GameEngineRegistry;

class PuzzleEngineFields
{
    /** @return array<int, mixed> */
    public static function make(?string $engine): array
    {
        if (! $engine) {
            return [];
        }

        try {
            return app(GameEngineRegistry::class)->get($engine)->formSchema();
        } catch (\InvalidArgumentException) {
            return [];
        }
    }
}
