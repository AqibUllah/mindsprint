<?php

namespace App\Filament\Resources\Puzzles\Pages;

use App\Filament\Resources\Puzzles\PuzzleResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePuzzle extends CreateRecord
{
    protected static string $resource = PuzzleResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['engine_config'] = is_array($data['engine_config'] ?? null) ? $data['engine_config'] : [];

        return $data;
    }
}
