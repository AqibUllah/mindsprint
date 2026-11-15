<?php

namespace App\GameEngines\Contracts;

use App\GameEngines\DTO\EngineResult;
use App\Models\Puzzle;

interface GameEngine
{
    public function key(): string;

    public function label(): string;

    /** @return array<int, mixed> */
    public function formSchema(): array;

    /** @return array<string, mixed> */
    public function publicConfig(Puzzle $puzzle): array;

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $state
     */
    public function validate(Puzzle $puzzle, array $payload, array $state = []): EngineResult;

    public function solutionRequired(): bool;

    public function solutionLabel(): string;

    public function solutionHelper(): string;

    /** @return array<int, mixed> */
    public function solutionRules(): array;

    public function attemptLabel(): string;

    public function attemptHelper(): string;
}
