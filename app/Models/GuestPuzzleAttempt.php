<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $puzzle_id
 * @property string $visitor_token_hash
 * @property string $game_session_id
 * @property Puzzle $puzzle
 * @property GameSession $gameSession
 */
class GuestPuzzleAttempt extends Model
{
    protected $fillable = [
        'puzzle_id',
        'visitor_token_hash',
        'game_session_id',
    ];

    /** @return BelongsTo<Puzzle, $this> */
    public function puzzle(): BelongsTo
    {
        return $this->belongsTo(Puzzle::class);
    }

    /** @return BelongsTo<GameSession, $this> */
    public function gameSession(): BelongsTo
    {
        return $this->belongsTo(GameSession::class, 'game_session_id');
    }
}
