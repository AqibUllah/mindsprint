<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $game_session_id
 * @property string $guess
 * @property bool $is_correct
 * @property int $attempt_number
 * @property CarbonInterface $submitted_at
 * @property GameSession $gameSession
 */
class GameGuess extends Model
{
    protected $fillable = ['game_session_id', 'guess', 'is_correct', 'attempt_number', 'submitted_at'];

    protected function casts(): array
    {
        return ['is_correct' => 'boolean', 'submitted_at' => 'datetime'];
    }

    /** @return BelongsTo<GameSession, $this> */
    public function gameSession(): BelongsTo
    {
        return $this->belongsTo(GameSession::class);
    }
}
