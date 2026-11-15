<?php

namespace Tests\Feature;

use App\GameEngines\GameEngineRegistry;
use App\Models\Puzzle;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GameEngineValidationTest extends TestCase
{
    public function test_the_registry_contains_every_supported_engine_with_admin_fields(): void
    {
        $registry = app(GameEngineRegistry::class);

        $expected = [
            'crack_the_code', 'word_scramble', 'word_search', 'number_sequence', 'logic_grid',
            'flow_puzzle', 'sliding_puzzle', 'memory_match', 'sudoku', 'maze',
            'spot_the_difference', 'pattern_recognition', 'jigsaw_puzzle', '3d_puzzle',
        ];

        $this->assertSame($expected, $registry->keys());
        $this->assertCount(14, $registry->options());

        foreach ($expected as $key) {
            $engine = $registry->get($key);
            $this->assertSame($key, $engine->key());
            $this->assertNotSame('', $engine->label());
            $this->assertNotEmpty($engine->formSchema(), "{$key} has no admin fields.");
            $this->assertNotSame('', $engine->attemptLabel());
            $this->assertNotSame('', $engine->solutionLabel());
        }
    }

    #[DataProvider('engineCases')]
    public function test_each_engine_accepts_a_valid_completion(
        string $engineKey,
        array $config,
        ?string $solution,
        array $payload,
    ): void {
        $puzzle = $this->puzzle($engineKey, $config, $solution);
        $result = app(GameEngineRegistry::class)->get($engineKey)->validate($puzzle, $payload);

        $this->assertTrue($result->accepted, "{$engineKey} rejected a valid completion: {$result->message}");
        $this->assertTrue($result->completed, "{$engineKey} did not mark the puzzle complete.");
    }

    public static function engineCases(): array
    {
        return [
            'crack the code' => [
                'crack_the_code',
                ['character_set' => 'numeric', 'code_length' => 3, 'allow_repeated_characters' => false],
                '042',
                ['answer' => '042'],
            ],
            'word scramble' => [
                'word_scramble',
                ['character_set' => 'alphabetic', 'allow_spaces' => false],
                'LARAVEL',
                ['answer' => 'laravel'],
            ],
            'word search' => [
                'word_search',
                [
                    'rows' => 4,
                    'columns' => 4,
                    'words' => [['word' => 'CATS']],
                    'directions' => ['horizontal'],
                    'allow_reverse' => false,
                    'use_custom_grid' => true,
                    'grid_text' => "CATS\nXXXX\nXXXX\nXXXX",
                ],
                null,
                ['coordinates' => [
                    ['row' => 0, 'column' => 0],
                    ['row' => 0, 'column' => 1],
                    ['row' => 0, 'column' => 2],
                    ['row' => 0, 'column' => 3],
                ]],
            ],
            'number sequence' => [
                'number_sequence',
                ['sequence_type' => 'numeric', 'sequence' => '2, 4, 6, ?'],
                '8',
                ['answers' => ['8']],
            ],
            'logic grid' => [
                'logic_grid',
                [
                    'rows' => [['label' => 'Alice'], ['label' => 'Bob']],
                    'columns' => [['label' => 'Red'], ['label' => 'Blue']],
                    'solution_mapping' => [
                        ['row' => 'Alice', 'column' => 'Red'],
                        ['row' => 'Bob', 'column' => 'Blue'],
                    ],
                ],
                null,
                ['assignment' => ['Alice' => 'Red', 'Bob' => 'Blue']],
            ],
            'flow puzzle' => [
                'flow_puzzle',
                [
                    'rows' => 3, 'columns' => 3,
                    'pairs' => [[
                        'color' => 'red',
                        'start_row' => 0, 'start_column' => 0,
                        'end_row' => 2, 'end_column' => 2,
                    ]],
                    'require_full_coverage' => false,
                ],
                null,
                ['color' => 'red', 'path' => [[0, 0], [0, 1], [0, 2], [1, 2], [2, 2]]],
            ],
            'sliding puzzle' => [
                'sliding_puzzle',
                [
                    'tile_mode' => 'numbers', 'rows' => 2, 'columns' => 2,
                    'initial_arrangement' => '1,2,0,3',
                    'target_arrangement' => '1,2,3,0',
                ],
                null,
                ['move' => 3],
            ],
            'sudoku' => [
                'sudoku',
                [
                    'size' => 4,
                    'difficulty' => 'easy',
                    'initial_grid' => "1 0 0 4\n0 4 0 2\n0 1 4 0\n4 0 0 1",
                ],
                "1 2 3 4\n3 4 1 2\n2 1 4 3\n4 3 2 1",
                ['grid' => [
                    [1, 2, 3, 4],
                    [3, 4, 1, 2],
                    [2, 1, 4, 3],
                    [4, 3, 2, 1],
                ]],
            ],
            'maze' => [
                'maze',
                [
                    'grid_text' => "S..\n.#.\n..E",
                    'allow_diagonal' => false,
                ],
                null,
                ['path' => [[0, 0], [0, 1], [0, 2], [1, 2], [2, 2]]],
            ],
            'spot the difference' => [
                'spot_the_difference',
                [
                    'original_image' => 'puzzle-engines/spot-difference/original.jpg',
                    'modified_image' => 'puzzle-engines/spot-difference/modified.jpg',
                    'differences' => [['x' => 50, 'y' => 50, 'radius' => 5]],
                ],
                null,
                ['point' => ['x' => 50, 'y' => 50]],
            ],
            'pattern recognition' => [
                'pattern_recognition',
                ['pattern_type' => 'numeric', 'answer_mode' => 'text', 'pattern' => '2, 4, 8, ?'],
                '16',
                ['answer' => '16'],
            ],
            'jigsaw puzzle' => [
                'jigsaw_puzzle',
                [
                    'image' => 'puzzle-engines/jigsaw/image.jpg',
                    'rows' => 2, 'columns' => 2,
                    'initial_arrangement' => '1,0,2,3',
                    'target_arrangement' => '0,1,2,3',
                ],
                null,
                ['arrangement' => [0, 1, 2, 3]],
            ],
            '3d puzzle' => [
                '3d_puzzle',
                [
                    'objects' => [[
                        'id' => 'cube-a', 'label' => 'Cube A', 'color' => '#38bdf8',
                        'start_x' => 0, 'start_y' => 0, 'start_z' => 0,
                        'target_x' => 1, 'target_y' => 0, 'target_z' => 2,
                        'target_rotation_y' => 0,
                    ]],
                    'tolerance' => 0.4,
                    'require_rotation' => false,
                ],
                null,
                ['objects' => [[
                    'id' => 'cube-a',
                    'position' => ['x' => 1, 'y' => 0, 'z' => 2],
                ]]],
            ],
        ];
    }

    public function test_memory_match_can_complete_by_matching_the_public_cards(): void
    {
        $puzzle = $this->puzzle('memory_match', [
            'card_type' => 'text',
            'columns' => 2,
            'pairs' => [['label' => 'Moon']],
        ], null);
        $engine = app(GameEngineRegistry::class)->get('memory_match');
        $cards = $engine->publicConfig($puzzle)['cards'];
        $matching = [];

        foreach ($cards as $index => $card) {
            foreach ($cards as $otherIndex => $otherCard) {
                if ($index !== $otherIndex && $card['key'] === $otherCard['key']) {
                    $matching = [$index, $otherIndex];
                    break 2;
                }
            }
        }

        $result = $engine->validate($puzzle, ['cards' => $matching]);

        $this->assertTrue($result->accepted);
        $this->assertTrue($result->completed);
    }

    public function test_sliding_jigsaw_and_3d_public_configs_do_not_leak_the_target_solution(): void
    {
        $registry = app(GameEngineRegistry::class);

        $sliding = $registry->get('sliding_puzzle')->publicConfig($this->puzzle('sliding_puzzle', [
            'rows' => 3, 'columns' => 3, 'target_arrangement' => '1,2,3,4,5,6,7,8,0',
        ], null));
        $jigsaw = $registry->get('jigsaw_puzzle')->publicConfig($this->puzzle('jigsaw_puzzle', [
            'rows' => 2, 'columns' => 2, 'target_arrangement' => '0,1,2,3',
        ], null));
        $threeD = $registry->get('3d_puzzle')->publicConfig($this->puzzle('3d_puzzle', [
            'objects' => [[
                'id' => 'one', 'label' => 'One', 'start_x' => 0, 'start_y' => 0, 'start_z' => 0,
                'target_x' => 3, 'target_y' => 3, 'target_z' => 3,
            ]],
        ], null));

        $this->assertArrayNotHasKey('target', $sliding);
        $this->assertArrayNotHasKey('target', $jigsaw);
        $this->assertArrayNotHasKey('target', $threeD['objects'][0]);
        $this->assertArrayNotHasKey('target_rotation_y', $threeD['objects'][0]);
    }

    public function test_an_incorrect_answer_does_not_complete_the_puzzle(): void
    {
        $puzzle = $this->puzzle('crack_the_code', [
            'character_set' => 'numeric',
            'code_length' => 3,
        ], '042');

        $result = app(GameEngineRegistry::class)->get('crack_the_code')->validate($puzzle, ['answer' => '123']);

        $this->assertFalse($result->accepted);
        $this->assertFalse($result->completed);
    }

    private function puzzle(string $engine, array $config, ?string $solution): Puzzle
    {
        return new Puzzle([
            'slug' => 'engine-test',
            'title' => 'Engine test',
            'description' => 'Testing an engine.',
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
