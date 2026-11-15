<?php

namespace App\Services;

class PuzzleScoringService
{
    /** Score accuracy first, then speed. The first correct guess starts at 1,000 points. */
    public function score(int $wrongGuesses, int $elapsedSeconds): int
    {
        return max(100, 1000 - (100 * $wrongGuesses) - (10 * intdiv(max(0, $elapsedSeconds), 5)));
    }
}
