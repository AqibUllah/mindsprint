<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class CrackTheCodeUniquenessTest extends TestCase
{
    public function test_the_seeded_crack_the_code_clues_have_one_solution(): void
    {
        $clues = [
            ['682', 1, 0],
            ['614', 0, 1],
            ['206', 0, 2],
            ['738', 0, 0],
            ['780', 0, 1],
        ];

        $solutions = [];
        foreach (range(0, 9) as $first) {
            foreach (range(0, 9) as $second) {
                foreach (range(0, 9) as $third) {
                    $digits = [(string) $first, (string) $second, (string) $third];
                    if (count(array_unique($digits)) !== 3) {
                        continue;
                    }

                    $candidate = implode('', $digits);
                    $matches = true;

                    foreach ($clues as [$clue, $rightPosition, $wrongPosition]) {
                        $clueDigits = str_split($clue);
                        $right = 0;
                        $present = 0;

                        foreach ($clueDigits as $index => $digit) {
                            if ($digits[$index] === $digit) {
                                $right++;
                            }
                            if (in_array($digit, $digits, true)) {
                                $present++;
                            }
                        }

                        $wrong = $present - $right;
                        if ($right !== $rightPosition || $wrong !== $wrongPosition) {
                            $matches = false;
                            break;
                        }
                    }

                    if ($matches) {
                        $solutions[] = $candidate;
                    }
                }
            }
        }

        $this->assertSame(['042'], $solutions);
    }
}
