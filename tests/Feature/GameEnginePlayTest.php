<?php

namespace Tests\Feature;

use App\Models\Badge;
use App\Models\GameSession;
use App\Models\Puzzle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GameEnginePlayTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_can_win_a_word_scramble_through_the_engine_controller(): void
    {
        Badge::query()->create([
            'slug' => 'code-breaker',
            'name' => 'Code Breaker',
            'description' => 'Solved a puzzle.',
            'emoji' => '🔐',
            'award_rule' => 'on_win',
        ]);

        $puzzle = $this->puzzle('word_scramble', [
            'character_set' => 'alphabetic',
            'allow_spaces' => false,
            'case_sensitive' => false,
        ], 'LARAVEL');
        $guest = ['mindsprint' => ['visitor_token' => 'engine-play-guest']];

        $start = $this->withSession($guest)->post(route('mindsprint.start', $puzzle->slug));
        $start->assertRedirect();
        $gameId = basename((string) parse_url((string) $start->headers->get('Location'), PHP_URL_PATH));

        $this->withSession($guest)
            ->post(route('mindsprint.guess', $gameId), ['answer' => 'laravel'])
            ->assertRedirect();

        $this->assertDatabaseHas('game_sessions', [
            'id' => $gameId,
            'status' => 'won',
            'attempts_count' => 1,
        ]);
        $this->assertDatabaseHas('game_guesses', [
            'game_session_id' => $gameId,
            'is_correct' => true,
            'attempt_number' => 1,
        ]);

        $session = GameSession::query()->findOrFail($gameId);
        $this->assertContains('code-breaker', $session->awarded_badges);
        $this->assertGreaterThan(0, $session->score);

        $this->withSession($guest)
            ->get(route('mindsprint.play', $gameId))
            ->assertOk()
            ->assertDontSee('LARAVEL');
    }

    public function test_a_successful_flow_connection_does_not_use_an_attempt_but_a_wrong_path_does(): void
    {
        $puzzle = $this->puzzle('flow_puzzle', [
            'rows' => 3,
            'columns' => 3,
            'pairs' => [
                ['color' => 'red', 'start_row' => 0, 'start_column' => 0, 'end_row' => 0, 'end_column' => 2],
                ['color' => 'blue', 'start_row' => 2, 'start_column' => 0, 'end_row' => 2, 'end_column' => 2],
            ],
            'require_full_coverage' => false,
        ], null);
        $guest = ['mindsprint' => ['visitor_token' => 'flow-play-guest']];

        $start = $this->withSession($guest)->post(route('mindsprint.start', $puzzle->slug));
        $gameId = basename((string) parse_url((string) $start->headers->get('Location'), PHP_URL_PATH));

        $this->withSession($guest)->post(route('mindsprint.guess', $gameId), [
            'color' => 'red',
            'path' => [[0, 0], [0, 1], [0, 2]],
        ])->assertRedirect();

        $this->assertDatabaseHas('game_sessions', [
            'id' => $gameId,
            'status' => 'playing',
            'attempts_count' => 0,
        ]);
        $this->assertDatabaseHas('game_engine_states', ['game_session_id' => $gameId]);

        $this->withSession($guest)->post(route('mindsprint.guess', $gameId), [
            'color' => 'blue',
            'path' => [[2, 0], [1, 1], [2, 2]],
        ])->assertRedirect();

        $this->assertDatabaseHas('game_sessions', [
            'id' => $gameId,
            'status' => 'playing',
            'attempts_count' => 1,
        ]);
    }

    public function test_an_admin_can_open_the_create_puzzle_page_with_the_engine_form(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/puzzles/create')
            ->assertOk()
            ->assertSee('Game engine');
    }

    private function puzzle(string $engine, array $config, ?string $solution): Puzzle
    {
        return Puzzle::query()->create([
            'slug' => 'engine-play-test',
            'title' => 'Engine play test',
            'description' => 'A test puzzle.',
            'game_engine' => $engine,
            'engine_config' => $config,
            'difficulty' => 'medium',
            'time_limit_seconds' => 180,
            'max_attempts' => 8,
            'public_data' => [
                'intro' => 'Test intro',
                'clues' => [],
                'rules' => [],
                'input_label' => 'Answer',
            ],
            'solution' => $solution,
            'is_active' => true,
        ]);
    }
}
