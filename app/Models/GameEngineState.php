<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $game_session_id
 * @property array<string, mixed>|null $state
 * @property GameSession $gameSession
 */
class GameEngineState extends Model
{
    protected $fillable = ['game_session_id', 'state'];

    protected function casts(): array
    {
        return ['state' => 'array'];
    }

    /** @return BelongsTo<GameSession, $this> */
    public function gameSession(): BelongsTo
    {
        return $this->belongsTo(GameSession::class, 'game_session_id');
    }
}
