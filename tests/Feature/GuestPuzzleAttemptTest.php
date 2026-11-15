<?php

namespace Tests\Feature;

use App\Models\GameSession;
use App\Models\Puzzle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestPuzzleAttemptTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_is_sent_back_to_the_same_game_session_when_starting_the_same_puzzle_again(): void
    {
        $puzzle = $this->makePuzzle();
        $guestSession = ['mindsprint' => ['visitor_token' => 'test-guest-token']];

        $firstResponse = $this->withSession($guestSession)->post(route('mindsprint.start', $puzzle->slug));
        $firstResponse->assertRedirect();
        $firstUrl = $firstResponse->headers->get('Location');

        $secondResponse = $this->withSession($guestSession)->post(route('mindsprint.start', $puzzle->slug));
        $secondResponse->assertRedirect($firstUrl);

        $this->assertDatabaseCount('game_sessions', 1);
        $this->assertDatabaseCount('guest_puzzle_attempts', 1);
        $this->assertDatabaseHas('guest_puzzle_attempts', [
            'puzzle_id' => $puzzle->id,
            'game_session_id' => basename((string) parse_url($firstUrl, PHP_URL_PATH)),
        ]);
    }

    public function test_a_completed_guest_attempt_cannot_be_restarted(): void
    {
        $puzzle = $this->makePuzzle();
        $guestSession = ['mindsprint' => ['visitor_token' => 'test-guest-token']];

        $firstResponse = $this->withSession($guestSession)->post(route('mindsprint.start', $puzzle->slug));
        $firstUrl = $firstResponse->headers->get('Location');
        $gameId = basename((string) parse_url($firstUrl, PHP_URL_PATH));

        GameSession::query()->findOrFail($gameId)->update([
            'status' => 'lost',
            'completed_at' => now(),
        ]);

        $secondResponse = $this->withSession($guestSession)->post(route('mindsprint.start', $puzzle->slug));
        $secondResponse->assertRedirect($firstUrl);

        $this->assertDatabaseCount('game_sessions', 1);
        $this->assertDatabaseHas('game_sessions', [
            'id' => $gameId,
            'status' => 'lost',
        ]);
    }

    private function makePuzzle(): Puzzle
    {
        return Puzzle::query()->create([
            'slug' => 'guest-attempt-test',
            'title' => 'Guest attempt test',
            'description' => 'A test puzzle.',
            'game_engine' => 'crack_the_code',
            'engine_config' => ['character_set' => 'numeric', 'code_length' => 3],
            'difficulty' => 'medium',
            'time_limit_seconds' => 180,
            'max_attempts' => 8,
            'public_data' => [
                'intro' => 'Test intro',
                'clues' => [],
                'rules' => [],
                'input_label' => 'Enter code',
            ],
            'solution' => '042',
            'is_active' => true,
        ]);
    }
}
