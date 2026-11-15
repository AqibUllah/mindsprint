<?php

// Add this inside your EXISTING guess/submit action after you have:
// 1) authenticated/resolved the player or guest,
// 2) checked the one-entry-per-player-per-puzzle rule,
// 3) resolved the active Puzzle and its active game session,
// 4) validated the request payload shape.
// Do not create a second parallel attempt/session system.

use App\Services\PuzzleEngineService;

$result = app(PuzzleEngineService::class)->validate(
    puzzle: $puzzle,
    payload: $request->validate([
        // Word/code engines use answer; Word Search uses coordinates;
        // Flow Puzzle uses color + path. Validate per selected engine in your request.
    ]),
    gameSessionId: $gameSession->getKey(), // Use your existing active session model/id.
);

// Continue using your existing guess-history and game-session persistence.
// Store $result->message and $result->meta in your existing history format.
// Increment the existing guess/attempt counter according to your current rules.
// If $result->completed is true, run your existing win/scoring/badge logic.
// If $result->accepted is false, treat this as an incorrect/invalid action
// according to your existing game rules; do not trust a client-supplied result.

return response()->json([
    'accepted' => $result->accepted,
    'completed' => $result->completed,
    'message' => $result->message,
    'meta' => $result->meta,
    'state' => $result->state, // Send back to Vue as puzzle.engine_state for multi-step games.
]);
