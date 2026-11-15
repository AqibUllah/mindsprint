<?php

namespace App\Services;

use App\GameEngines\DTO\EngineResult;
use App\GameEngines\GameEngineRegistry;
use App\Models\GameEngineState;
use App\Models\Puzzle;

class PuzzleEngineService
{
    public function __construct(private readonly GameEngineRegistry $registry) {}

    public function supports(Puzzle $puzzle): bool
    {
        return $this->registry->has((string) $puzzle->game_engine);
    }

    /** @return array<string, mixed> */
    public function publicConfig(Puzzle $puzzle): array
    {
        return $this->registry->get((string) $puzzle->game_engine)->publicConfig($puzzle);
    }

    public function label(Puzzle $puzzle): string
    {
        return $this->registry->get((string) $puzzle->game_engine)->label();
    }

    public function attemptLabel(Puzzle $puzzle): string
    {
        return $this->registry->get((string) $puzzle->game_engine)->attemptLabel();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function validate(Puzzle $puzzle, array $payload, ?string $gameSessionId = null): EngineResult
    {
        $stateRecord = null;

        if ($gameSessionId !== null && $gameSessionId !== '') {
            $stateRecord = GameEngineState::query()->where('game_session_id', $gameSessionId)->first();

            if ($stateRecord === null) {
                $stateRecord = new GameEngineState(['game_session_id' => $gameSessionId, 'state' => []]);
            }
        }

        $state = $stateRecord->state ?? [];
        $result = $this->registry->get((string) $puzzle->game_engine)->validate($puzzle, $payload, $state);

        if ($stateRecord !== null && $result->accepted) {
            $stateRecord->state = $result->state;
            $stateRecord->save();
        }

        return $result;
    }
}
