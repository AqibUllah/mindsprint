<?php

namespace Database\Seeders;

use App\Models\Badge;
use App\Models\Puzzle;
use Illuminate\Database\Seeder;

class MindSprintSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['slug' => 'code-breaker', 'name' => 'Code Breaker', 'description' => 'Cracked a secret code.', 'emoji' => '🔐', 'award_rule' => 'on_win', 'threshold_seconds' => null],
            ['slug' => 'first-victory', 'name' => 'First Victory', 'description' => 'Claimed your first winning result.', 'emoji' => '🏆', 'award_rule' => 'first_win', 'threshold_seconds' => null],
            ['slug' => 'speed-genius', 'name' => 'Speed Genius', 'description' => 'Solved a puzzle in 30 seconds or less.', 'emoji' => '⚡', 'award_rule' => 'win_under_time', 'threshold_seconds' => 30],
            ['slug' => 'flawless-mind', 'name' => 'Flawless Mind', 'description' => 'Solved a puzzle on the first attempt.', 'emoji' => '💎', 'award_rule' => 'win_first_attempt', 'threshold_seconds' => null],
            ['slug' => 'never-give-up', 'name' => 'Never Give Up', 'description' => 'Kept going until the very end.', 'emoji' => '🛡️', 'award_rule' => 'on_loss', 'threshold_seconds' => null],
        ] as $badge) {
            Badge::updateOrCreate(['slug' => $badge['slug']], $badge);
        }

        foreach ($this->puzzles() as $puzzle) {
            Puzzle::updateOrCreate(['slug' => $puzzle['slug']], $puzzle);
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function puzzles(): array
    {
        return [
            [
                'slug' => 'crack-the-code-042',
                'title' => 'Crack the Code',
                'description' => 'Five clues. One secret three-digit code. Can you find it?',
                'game_engine' => 'crack_the_code',
                'engine_config' => [
                    'character_set' => 'numeric',
                    'code_length' => 3,
                    'allow_repeated_characters' => false,
                    'case_sensitive' => false,
                ],
                'difficulty' => 'medium',
                'time_limit_seconds' => 180,
                'max_attempts' => 8,
                'public_data' => [
                    'intro' => 'A secret three-digit code is hidden. Use all five clues to crack it.',
                    'clues' => [
                        ['code' => '682', 'hint' => 'One digit is correct and in the right position.'],
                        ['code' => '614', 'hint' => 'One digit is correct but in the wrong position.'],
                        ['code' => '206', 'hint' => 'Two digits are correct but both are in the wrong positions.'],
                        ['code' => '738', 'hint' => 'Nothing is correct.'],
                        ['code' => '780', 'hint' => 'One digit is correct but in the wrong position.'],
                    ],
                    'rules' => [
                        'All three digits are different.',
                        'The code can start with zero.',
                        'Every clue is exact.',
                    ],
                    'input_label' => 'Enter your 3-digit code',
                ],
                'solution' => '042',
                'solution_explanation' => "1. Clue 738 eliminates 7, 3, and 8.\n2. Clue 780 means 0 is in the code, but not third.\n3. Clue 206 means 0 and one of 2 or 6 are correct and misplaced. Since 0 cannot be second or third, it must be first.\n4. Clue 682 then places 2 in the third position; 6 is excluded.\n5. Clue 614 leaves 4 as the correct digit in the wrong position, so it belongs second.",
                'is_active' => true,
                'published_at' => now(),
            ],
            [
                'slug' => 'unscramble-the-focus',
                'title' => 'Focus, Unscrambled',
                'description' => 'Five scrambled letters hide a single word about concentration.',
                'game_engine' => 'word_scramble',
                'engine_config' => [
                    'character_set' => 'alphabetic',
                    'allow_spaces' => false,
                    'case_sensitive' => false,
                    'shuffle_on_each_load' => false,
                    'manual_scramble' => 'CSUOF',
                    'acceptable_answers' => [],
                ],
                'difficulty' => 'easy',
                'time_limit_seconds' => 120,
                'max_attempts' => 8,
                'public_data' => [
                    'intro' => 'Rearrange every letter to reveal the hidden five-letter word.',
                    'clues' => [
                        ['code' => 'C S U O F', 'hint' => 'It describes concentrated attention.'],
                    ],
                    'rules' => [
                        'Use every letter exactly once.',
                        'The answer is one word.',
                    ],
                    'input_label' => 'Enter the unscrambled word',
                ],
                'solution' => 'FOCUS',
                'solution_explanation' => 'CSUOF unscrambles to FOCUS.',
                'is_active' => true,
                'published_at' => now(),
            ],
            [
                'slug' => 'mind-sprint-word-search',
                'title' => 'MindSprint Word Search',
                'description' => 'Find four mind and movement words hidden in the letter grid.',
                'game_engine' => 'word_search',
                'engine_config' => [
                    'rows' => 8,
                    'columns' => 8,
                    'words' => [
                        ['word' => 'MIND'],
                        ['word' => 'SPRINT'],
                        ['word' => 'LOGIC'],
                        ['word' => 'FOCUS'],
                    ],
                    'directions' => ['horizontal'],
                    'allow_reverse' => true,
                    'use_custom_grid' => true,
                    'grid_text' => "MINDARTY\nASPRINTZ\nLOGICXYZ\nEFGHIJKL\nFOCUSXYZ\nMNBVCXZL\nQWERTYUI\nASDFGHJK",
                ],
                'difficulty' => 'easy',
                'time_limit_seconds' => 240,
                'max_attempts' => 12,
                'public_data' => [
                    'intro' => 'Four words are hidden horizontally. Select the first and last letter of each word.',
                    'clues' => [
                        ['code' => 'MIND • SPRINT • LOGIC • FOCUS', 'hint' => 'Every word runs left to right or right to left.'],
                    ],
                    'rules' => [
                        'Select two or more letters in a straight line.',
                        'Wrong selections use an attempt.',
                    ],
                    'input_label' => 'Select a word',
                ],
                'solution' => null,
                'solution_explanation' => null,
                'is_active' => true,
                'published_at' => now(),
            ],
            [
                'slug' => 'double-the-sequence',
                'title' => 'Double Trouble',
                'description' => 'The numbers are growing quickly. What comes next?',
                'game_engine' => 'number_sequence',
                'engine_config' => [
                    'sequence_type' => 'numeric',
                    'sequence' => '3, 6, 12, 24, ?',
                ],
                'difficulty' => 'easy',
                'time_limit_seconds' => 90,
                'max_attempts' => 5,
                'public_data' => [
                    'intro' => 'Study the sequence and supply the missing value.',
                    'clues' => [
                        ['code' => '3, 6, 12, 24, ?', 'hint' => 'Compare each number with the one before it.'],
                    ],
                    'rules' => [
                        'Enter a single numeric value.',
                    ],
                    'input_label' => 'Enter the missing number',
                ],
                'solution' => '48',
                'solution_explanation' => 'Each number doubles: 3, 6, 12, 24, 48.',
                'is_active' => true,
                'published_at' => now(),
            ],
            [
                'slug' => 'desk-colors-logic',
                'title' => 'Desk Colors',
                'description' => 'Match three teammates to their favorite desk colors.',
                'game_engine' => 'logic_grid',
                'engine_config' => [
                    'rows' => [
                        ['label' => 'Ava'],
                        ['label' => 'Noah'],
                        ['label' => 'Mia'],
                    ],
                    'columns' => [
                        ['label' => 'Blue'],
                        ['label' => 'Green'],
                        ['label' => 'Red'],
                    ],
                    'clues' => [
                        'Noah chose Blue.',
                        'Mia chose Red.',
                        'Ava did not choose Blue.',
                    ],
                    'solution_mapping' => [
                        ['row' => 'Ava', 'column' => 'Green'],
                        ['row' => 'Noah', 'column' => 'Blue'],
                        ['row' => 'Mia', 'column' => 'Red'],
                    ],
                ],
                'difficulty' => 'easy',
                'time_limit_seconds' => 180,
                'max_attempts' => 5,
                'public_data' => [
                    'intro' => 'Use the clues to assign one color to each teammate.',
                    'clues' => [
                        ['code' => 'Three teammates', 'hint' => 'Noah chose Blue and Mia chose Red.'],
                    ],
                    'rules' => [
                        'Every row needs one option.',
                        'Each option is used once.',
                    ],
                    'input_label' => 'Choose a color for each teammate',
                ],
                'solution' => null,
                'solution_explanation' => 'Noah is Blue, Mia is Red, so Ava must be Green.',
                'is_active' => true,
                'published_at' => now(),
            ],
            [
                'slug' => 'connect-the-currents',
                'title' => 'Connect the Currents',
                'description' => 'Draw three non-crossing paths between matching color endpoints.',
                'game_engine' => 'flow_puzzle',
                'engine_config' => [
                    'rows' => 4,
                    'columns' => 4,
                    'pairs' => [
                        ['color' => 'red', 'start_row' => 0, 'start_column' => 0, 'end_row' => 0, 'end_column' => 3],
                        ['color' => 'blue', 'start_row' => 1, 'start_column' => 0, 'end_row' => 3, 'end_column' => 0],
                        ['color' => 'green', 'start_row' => 3, 'start_column' => 1, 'end_row' => 3, 'end_column' => 3],
                    ],
                    'blocked_cells' => [],
                    'require_full_coverage' => false,
                ],
                'difficulty' => 'medium',
                'time_limit_seconds' => 240,
                'max_attempts' => 12,
                'public_data' => [
                    'intro' => 'Connect the red, blue, and green dots without crossing any paths.',
                    'clues' => [
                        ['code' => 'Three colors', 'hint' => 'Start on one dot and finish on its matching dot.'],
                    ],
                    'rules' => [
                        'Paths move horizontally or vertically.',
                        'Paths cannot overlap or pass through another endpoint.',
                    ],
                    'input_label' => 'Draw a path',
                ],
                'solution' => null,
                'solution_explanation' => null,
                'is_active' => true,
                'published_at' => now(),
            ],
            [
                'slug' => 'slide-to-order',
                'title' => 'Slide to Order',
                'description' => 'Two moves separate this board from a perfect sequence.',
                'game_engine' => 'sliding_puzzle',
                'engine_config' => [
                    'tile_mode' => 'numbers',
                    'rows' => 3,
                    'columns' => 3,
                    'initial_arrangement' => '1,2,3,4,5,6,0,7,8',
                    'target_arrangement' => '1,2,3,4,5,6,7,8,0',
                    'show_numbers' => true,
                ],
                'difficulty' => 'easy',
                'time_limit_seconds' => 180,
                'max_attempts' => 12,
                'public_data' => [
                    'intro' => 'Slide the tiles into the empty space until they read 1 through 8.',
                    'clues' => [
                        ['code' => 'Start at 1', 'hint' => 'The empty square belongs in the bottom-right corner.'],
                    ],
                    'rules' => [
                        'Only a tile next to the empty space can move.',
                        'Each move uses one attempt.',
                    ],
                    'input_label' => 'Choose a tile',
                ],
                'solution' => null,
                'solution_explanation' => null,
                'is_active' => true,
                'published_at' => now(),
            ],
            [
                'slug' => 'memory-match-cosmos',
                'title' => 'Cosmic Pairs',
                'description' => 'Flip the cards and match every cosmic pair.',
                'game_engine' => 'memory_match',
                'engine_config' => [
                    'card_type' => 'text',
                    'columns' => 4,
                    'shuffle_on_each_load' => false,
                    'pairs' => [
                        ['label' => 'Rocket 🚀'],
                        ['label' => 'Planet 🪐'],
                        ['label' => 'Star ⭐'],
                        ['label' => 'Comet ☄️'],
                    ],
                ],
                'difficulty' => 'easy',
                'time_limit_seconds' => 180,
                'max_attempts' => 10,
                'public_data' => [
                    'intro' => 'Turn over two cards at a time and find all four matching pairs.',
                    'clues' => [
                        ['code' => 'Eight cards', 'hint' => 'Rocket, planet, star, and comet each appear twice.'],
                    ],
                    'rules' => [
                        'A correct pair does not use an attempt.',
                        'A wrong pair uses an attempt.',
                    ],
                    'input_label' => 'Choose two cards',
                ],
                'solution' => null,
                'solution_explanation' => null,
                'is_active' => true,
                'published_at' => now(),
            ],
            [
                'slug' => 'mini-sudoku-starter',
                'title' => 'Mini Sudoku',
                'description' => 'A friendly 4 x 4 Sudoku to warm up your logical mind.',
                'game_engine' => 'sudoku',
                'engine_config' => [
                    'size' => 4,
                    'difficulty' => 'easy',
                    'initial_grid' => "1 0 0 4\n0 4 0 2\n0 1 4 0\n4 0 0 1",
                ],
                'difficulty' => 'easy',
                'time_limit_seconds' => 240,
                'max_attempts' => 5,
                'public_data' => [
                    'intro' => 'Fill every row, column, and 2 x 2 box with the numbers 1 through 4.',
                    'clues' => [
                        ['code' => '4 x 4 grid', 'hint' => 'Each row, column, and box uses 1, 2, 3, and 4 exactly once.'],
                    ],
                    'rules' => [
                        'The given numbers cannot be changed.',
                        'Complete the whole grid before submitting.',
                    ],
                    'input_label' => 'Complete the grid',
                ],
                'solution' => "1 2 3 4\n3 4 1 2\n2 1 4 3\n4 3 2 1",
                'solution_explanation' => 'Each row, column, and 2 x 2 box contains 1, 2, 3, and 4 exactly once.',
                'is_active' => true,
                'published_at' => now(),
            ],
            [
                'slug' => 'garden-maze',
                'title' => 'Garden Escape',
                'description' => 'Trace a safe route through the hedges from S to E.',
                'game_engine' => 'maze',
                'engine_config' => [
                    'grid_text' => "S....\n.##..\n.....\n.#.#.\n....E",
                    'allow_diagonal' => false,
                ],
                'difficulty' => 'easy',
                'time_limit_seconds' => 180,
                'max_attempts' => 6,
                'public_data' => [
                    'intro' => 'Start at S and reach E without stepping on a hedge.',
                    'clues' => [
                        ['code' => 'S → E', 'hint' => 'The long way around the left side is safe.'],
                    ],
                    'rules' => [
                        'Move one adjacent cell at a time.',
                        'You cannot walk through a hedge.',
                    ],
                    'input_label' => 'Draw your route',
                ],
                'solution' => null,
                'solution_explanation' => null,
                'is_active' => true,
                'published_at' => now(),
            ],
            [
                'slug' => 'spot-the-difference-garden',
                'title' => 'Garden Watch',
                'description' => 'Three details changed between these two garden scenes.',
                'game_engine' => 'spot_the_difference',
                'engine_config' => [
                    'original_image' => '/puzzle-assets/spot-original.svg',
                    'modified_image' => '/puzzle-assets/spot-modified.svg',
                    'differences' => [
                        ['x' => 17, 'y' => 20, 'radius' => 9],
                        ['x' => 50, 'y' => 75, 'radius' => 6],
                        ['x' => 76, 'y' => 53, 'radius' => 12],
                    ],
                ],
                'difficulty' => 'medium',
                'time_limit_seconds' => 180,
                'max_attempts' => 8,
                'public_data' => [
                    'intro' => 'Compare the two scenes and click each detail that changed.',
                    'clues' => [
                        ['code' => 'Three changes', 'hint' => 'Look at the sky, the house, and the tree.'],
                    ],
                    'rules' => [
                        'Finding a difference does not use an attempt.',
                        'Wrong clicks use an attempt.',
                    ],
                    'input_label' => 'Click a difference',
                ],
                'solution' => null,
                'solution_explanation' => null,
                'is_active' => true,
                'published_at' => now(),
            ],
            [
                'slug' => 'fibonacci-next',
                'title' => 'The Fibonacci Step',
                'description' => 'One number completes this famous pattern.',
                'game_engine' => 'pattern_recognition',
                'engine_config' => [
                    'pattern_type' => 'numeric',
                    'answer_mode' => 'text',
                    'pattern' => '1, 1, 2, 3, 5, ?',
                    'options' => [],
                ],
                'difficulty' => 'easy',
                'time_limit_seconds' => 90,
                'max_attempts' => 5,
                'public_data' => [
                    'intro' => 'Work out the rule and enter the next number.',
                    'clues' => [
                        ['code' => '1, 1, 2, 3, 5, ?', 'hint' => 'Each term is built from the two before it.'],
                    ],
                    'rules' => [
                        'Enter one numeric value.',
                    ],
                    'input_label' => 'What comes next?',
                ],
                'solution' => '8',
                'solution_explanation' => 'Each number is the sum of the previous two: 5 + 3 = 8.',
                'is_active' => true,
                'published_at' => now(),
            ],
            [
                'slug' => 'mosaic-jigsaw',
                'title' => 'Color Mosaic',
                'description' => 'Swap the pieces to rebuild a nine-tile color mosaic.',
                'game_engine' => 'jigsaw_puzzle',
                'engine_config' => [
                    'image' => '/puzzle-assets/jigsaw.svg',
                    'rows' => 3,
                    'columns' => 3,
                    'initial_arrangement' => '1,2,0,3,4,5,6,7,8',
                    'target_arrangement' => '0,1,2,3,4,5,6,7,8',
                    'show_numbers' => true,
                ],
                'difficulty' => 'medium',
                'time_limit_seconds' => 240,
                'max_attempts' => 12,
                'public_data' => [
                    'intro' => 'Click two pieces to swap them and restore the original picture.',
                    'clues' => [
                        ['code' => 'Nine pieces', 'hint' => 'The numbers show each piece target position.'],
                    ],
                    'rules' => [
                        'Any two pieces can be swapped.',
                        'Submit only when the whole picture is rebuilt.',
                    ],
                    'input_label' => 'Swap two pieces',
                ],
                'solution' => null,
                'solution_explanation' => null,
                'is_active' => true,
                'published_at' => now(),
            ],
            [
                'slug' => 'align-the-cubes',
                'title' => 'Align the Cubes',
                'description' => 'Move two floating cubes onto their target markers.',
                'game_engine' => '3d_puzzle',
                'engine_config' => [
                    'objects' => [
                        [
                            'id' => 'cube-a',
                            'label' => 'Sky Cube',
                            'color' => '#38bdf8',
                            'start_x' => 0,
                            'start_y' => 0,
                            'start_z' => 0,
                            'target_x' => 2,
                            'target_y' => 0,
                            'target_z' => 0,
                            'target_rotation_y' => 0,
                        ],
                        [
                            'id' => 'cube-b',
                            'label' => 'Amber Cube',
                            'color' => '#f59e0b',
                            'start_x' => 0,
                            'start_y' => 0,
                            'start_z' => 1,
                            'target_x' => 0,
                            'target_y' => 1,
                            'target_z' => -2,
                            'target_rotation_y' => 0,
                        ],
                    ],
                    'camera_x' => 6,
                    'camera_y' => 5,
                    'camera_z' => 8,
                    'look_at_x' => 0,
                    'look_at_y' => 0,
                    'look_at_z' => 0,
                    'movement_step' => 1,
                    'tolerance' => 0.35,
                    'require_rotation' => false,
                ],
                'difficulty' => 'medium',
                'time_limit_seconds' => 240,
                'max_attempts' => 10,
                'public_data' => [
                    'intro' => 'Select a cube, move it with the arrow keys, and submit when both cubes reach their targets.',
                    'clues' => [
                        ['code' => 'Two cubes', 'hint' => 'Page Up and Page Down change the height.'],
                    ],
                    'rules' => [
                        'Click a cube before moving it.',
                        'Each submitted arrangement uses one attempt.',
                    ],
                    'input_label' => 'Arrange the scene',
                ],
                'solution' => null,
                'solution_explanation' => null,
                'is_active' => true,
                'published_at' => now(),
            ],
        ];
    }
}
