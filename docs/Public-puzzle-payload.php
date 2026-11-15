<?php

// Example safe fields to add to the public puzzle response.
// Do not serialize the entire Puzzle model: it contains encrypted private fields
// and may also expose internal administration data.

use App\Services\PuzzleEngineService;

return [
    'id' => $puzzle->id,
    'title' => $puzzle->title,
    'description' => $puzzle->description,
    'introduction' => $puzzle->introduction,
    'game_engine' => $puzzle->game_engine,
    'public_config' => app(PuzzleEngineService::class)->publicConfig($puzzle),
    'time_limit' => $puzzle->time_limit,
    'maximum_guesses' => $puzzle->maximum_guesses,
    // Include only other explicitly public fields.
    // NEVER include $puzzle->solution or $puzzle->solution_explanation.
];
