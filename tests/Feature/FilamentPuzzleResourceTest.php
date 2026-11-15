<?php

namespace Tests\Feature;

use App\Filament\Resources\Puzzles\Pages\CreatePuzzle;
use App\Models\Puzzle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FilamentPuzzleResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_create_a_word_scramble_puzzle_from_the_dynamic_engine_form(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CreatePuzzle::class)
            ->fillForm([
                'title' => 'Unscramble the city',
                'slug' => 'unscramble-the-city',
                'description' => 'Find the hidden city name.',
                'game_engine' => 'word_scramble',
                'difficulty' => 'easy',
                'time_limit_seconds' => 120,
                'max_attempts' => 5,
                'public_data' => [
                    'intro' => 'Rearrange the letters.',
                    'clues' => [['code' => 'Letters', 'hint' => 'It is a capital city.']],
                    'rules' => ['Use every letter once.'],
                    'input_label' => 'Your answer',
                ],
                'solution' => 'LARAVEL',
                'is_active' => true,
            ])
            ->fillForm([
                'engine_config' => [
                    'character_set' => 'alphabetic',
                    'allow_spaces' => false,
                    'case_sensitive' => false,
                    'shuffle_on_each_load' => false,
                    'manual_scramble' => null,
                    'acceptable_answers' => [],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $puzzle = Puzzle::query()->where('slug', 'unscramble-the-city')->firstOrFail();

        $this->assertSame('word_scramble', $puzzle->game_engine);
        $this->assertSame('LARAVEL', $puzzle->solution);
        $this->assertSame('alphabetic', $puzzle->engine_config['character_set']);
    }

    public function test_an_admin_can_create_a_word_search_without_a_solution_column_value(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CreatePuzzle::class)
            ->fillForm([
                'title' => 'Find the framework words',
                'slug' => 'find-the-framework-words',
                'description' => 'Find every hidden word.',
                'game_engine' => 'word_search',
                'difficulty' => 'medium',
                'time_limit_seconds' => 180,
                'max_attempts' => 20,
                'public_data' => [
                    'intro' => 'Find two words in the grid.',
                    'clues' => [['code' => 'Words', 'hint' => 'They are PHP frameworks.']],
                    'rules' => ['Words can run in any direction.'],
                ],
                'solution' => null,
                'is_active' => true,
            ])
            ->fillForm([
                'engine_config' => [
                    'rows' => 10,
                    'columns' => 10,
                    'words' => [['word' => 'LARAVEL'], ['word' => 'SYMFONY']],
                    'directions' => ['horizontal', 'vertical', 'diagonal'],
                    'allow_reverse' => true,
                    'use_custom_grid' => false,
                    'grid_text' => null,
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $puzzle = Puzzle::query()->where('slug', 'find-the-framework-words')->firstOrFail();

        $this->assertSame('word_search', $puzzle->game_engine);
        $this->assertNull($puzzle->solution);
        $this->assertSame([['word' => 'LARAVEL'], ['word' => 'SYMFONY']], $puzzle->engine_config['words']);
    }
}
