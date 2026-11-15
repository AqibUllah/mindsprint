<?php

namespace App\Filament\Resources\Puzzles\Pages;

use App\Filament\Resources\Puzzles\PuzzleResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPuzzle extends EditRecord
{
    protected static string $resource = PuzzleResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()->visible(fn (): bool => ! (bool) ($this->record->game_sessions_exists ?? false))];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $public = $data['public_data'] ?? [];

        if (is_array($public) && isset($public['rules']) && is_string($public['rules'])) {
            $public['rules'] = array_values(array_filter(array_map(
                'trim',
                preg_split('/[\r\n,]+/', $public['rules']) ?: [],
            ), fn (string $rule) => $rule !== ''));
        }

        if (isset($data['engine_config']) && ! is_array($data['engine_config'])) {
            $data['engine_config'] = [];
        }

        $data['public_data'] = $public;

        return $data;
    }
}
