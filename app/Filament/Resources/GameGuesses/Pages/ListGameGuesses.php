<?php

namespace App\Filament\Resources\GameGuesses\Pages;

use App\Filament\Resources\GameGuesses\GameGuessResource;
use Filament\Resources\Pages\ListRecords;

class ListGameGuesses extends ListRecords
{
    protected static string $resource = GameGuessResource::class;
}
