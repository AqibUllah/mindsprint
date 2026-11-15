<?php

namespace Tests\Feature;

use App\GameEngines\GameEngineRegistry;
use App\Models\Puzzle;
use Database\Seeders\MindSprintSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MindSprintSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_seeder_creates_a_published_puzzle_for_every_engine(): void
    {
        $this->seed(MindSprintSeeder::class);
        $this->seed(MindSprintSeeder::class);

        $registry = app(GameEngineRegistry::class);
        $expectedKeys = $registry->keys();
        sort($expectedKeys);

        $this->assertCount(14, Puzzle::query()->get());
        $this->assertSame(
            $expectedKeys,
            Puzzle::query()->distinct()->orderBy('game_engine')->pluck('game_engine')->all(),
        );

        foreach ($registry->keys() as $engineKey) {
            $puzzle = Puzzle::query()
                ->where('game_engine', $engineKey)
                ->where('is_active', true)
                ->first();

            $this->assertNotNull($puzzle, "No published puzzle was seeded for {$engineKey}.");
            $this->assertNotEmpty($puzzle->public_data['clues'] ?? [], "{$engineKey} has no public clues.");
            $this->assertNotEmpty(
                $registry->get($engineKey)->publicConfig($puzzle),
                "{$engineKey} returned an empty public config.",
            );
        }
    }
}
