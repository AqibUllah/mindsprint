<?php

namespace App\Filament\Resources\GuestPuzzleAttempts\Pages;

use App\Filament\Resources\GuestPuzzleAttempts\GuestPuzzleAttemptResource;
use Filament\Resources\Pages\ListRecords;

class ListGuestPuzzleAttempts extends ListRecords
{
    protected static string $resource = GuestPuzzleAttemptResource::class;
}
