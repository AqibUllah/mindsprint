<?php

namespace App\GameEngines;

use App\GameEngines\Contracts\GameEngine;
use App\GameEngines\Engines\CrackTheCodeEngine;
use App\GameEngines\Engines\FlowPuzzleEngine;
use App\GameEngines\Engines\JigsawPuzzleEngine;
use App\GameEngines\Engines\LogicGridEngine;
use App\GameEngines\Engines\MazeEngine;
use App\GameEngines\Engines\MemoryMatchEngine;
use App\GameEngines\Engines\NumberSequenceEngine;
use App\GameEngines\Engines\PatternRecognitionEngine;
use App\GameEngines\Engines\SlidingPuzzleEngine;
use App\GameEngines\Engines\SpotTheDifferenceEngine;
use App\GameEngines\Engines\SudokuEngine;
use App\GameEngines\Engines\ThreeDPuzzleEngine;
use App\GameEngines\Engines\WordScrambleEngine;
use App\GameEngines\Engines\WordSearchEngine;
use InvalidArgumentException;

class GameEngineRegistry
{
    /** @var array<string, class-string<GameEngine>> */
    private array $engines = [
        'crack_the_code' => CrackTheCodeEngine::class,
        'word_scramble' => WordScrambleEngine::class,
        'word_search' => WordSearchEngine::class,
        'number_sequence' => NumberSequenceEngine::class,
        'logic_grid' => LogicGridEngine::class,
        'flow_puzzle' => FlowPuzzleEngine::class,
        'sliding_puzzle' => SlidingPuzzleEngine::class,
        'memory_match' => MemoryMatchEngine::class,
        'sudoku' => SudokuEngine::class,
        'maze' => MazeEngine::class,
        'spot_the_difference' => SpotTheDifferenceEngine::class,
        'pattern_recognition' => PatternRecognitionEngine::class,
        'jigsaw_puzzle' => JigsawPuzzleEngine::class,
        '3d_puzzle' => ThreeDPuzzleEngine::class,
    ];

    public function get(string $key): GameEngine
    {
        $class = $this->engines[$key] ?? null;

        if ($class === null) {
            throw new InvalidArgumentException("Unsupported game engine [{$key}].");
        }

        return app($class);
    }

    public function has(string $key): bool
    {
        return isset($this->engines[$key]);
    }

    /** @return array<string, string> */
    public function options(): array
    {
        $options = [];

        foreach ($this->engines as $key => $class) {
            $options[$key] = app($class)->label();
        }

        return $options;
    }

    /** @return list<string> */
    public function keys(): array
    {
        return array_keys($this->engines);
    }

    /** @return array<string, class-string<GameEngine>> */
    public function classes(): array
    {
        return $this->engines;
    }
}
