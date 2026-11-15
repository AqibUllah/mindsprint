<?php

namespace App\Enums;

enum GameEngineType: string
{
    case CrackTheCode = 'crack_the_code';
    case WordScramble = 'word_scramble';
    case WordSearch = 'word_search';
    case NumberSequence = 'number_sequence';
    case LogicGrid = 'logic_grid';
    case FlowPuzzle = 'flow_puzzle';
    case SlidingPuzzle = 'sliding_puzzle';
    case MemoryMatch = 'memory_match';
    case Sudoku = 'sudoku';
    case Maze = 'maze';
    case SpotTheDifference = 'spot_the_difference';
    case PatternRecognition = 'pattern_recognition';
    case JigsawPuzzle = 'jigsaw_puzzle';
    case ThreeDPuzzle = '3d_puzzle';

    public function label(): string
    {
        return match ($this) {
            self::CrackTheCode => 'Crack the Code',
            self::WordScramble => 'Word Scramble',
            self::WordSearch => 'Word Search',
            self::NumberSequence => 'Number Sequence',
            self::LogicGrid => 'Logic Grid',
            self::FlowPuzzle => 'Flow Puzzle / Connect Pipes',
            self::SlidingPuzzle => 'Sliding Puzzle',
            self::MemoryMatch => 'Memory Match',
            self::Sudoku => 'Sudoku',
            self::Maze => 'Maze',
            self::SpotTheDifference => 'Spot the Difference',
            self::PatternRecognition => 'Pattern Recognition',
            self::JigsawPuzzle => 'Jigsaw Puzzle',
            self::ThreeDPuzzle => '3D Puzzle',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
