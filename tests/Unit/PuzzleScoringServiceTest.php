<?php

namespace Tests\Unit;

use App\Services\PuzzleScoringService;
use PHPUnit\Framework\TestCase;

class PuzzleScoringServiceTest extends TestCase
{
    public function test_a_fast_first_try_receives_a_high_score(): void
    {
        $this->assertSame(950, (new PuzzleScoringService)->score(0, 28));
    }

    public function test_wrong_guesses_and_time_reduce_the_score(): void
    {
        $this->assertSame(810, (new PuzzleScoringService)->score(1, 45));
    }

    public function test_score_has_a_floor(): void
    {
        $this->assertSame(100, (new PuzzleScoringService)->score(20, 600));
    }
}
