<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property string $id
 * @property int $puzzle_id
 * @property int|null $player_id
 * @property string $visitor_token_hash
 * @property string $status
 * @property int $attempts_count
 * @property int $score
 * @property int $elapsed_seconds
 * @property array<int, string>|null $awarded_badges
 * @property CarbonInterface $started_at
 * @property CarbonInterface|null $completed_at
 * @property CarbonInterface|null $claimed_at
 * @property Puzzle $puzzle
 * @property Player|null $player
 * @property Collection<int, GameGuess> $guesses
 * @property GameEngineState|null $engineState
 */
class GameSession extends Model
{
    use HasUuids;

    protected $fillable = [
        'puzzle_id', 'player_id', 'visitor_token_hash', 'status',
        'attempts_count', 'score', 'elapsed_seconds', 'awarded_badges',
        'started_at', 'completed_at', 'claimed_at',
    ];

    protected function casts(): array
    {
        return [
            'awarded_badges' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'claimed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Puzzle, $this> */
    public function puzzle(): BelongsTo
    {
        return $this->belongsTo(Puzzle::class);
    }

    /** @return BelongsTo<Player, $this> */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    /** @return HasMany<GameGuess, $this> */
    public function guesses(): HasMany
    {
        return $this->hasMany(GameGuess::class);
    }

    /** @return HasOne<GameEngineState, $this> */
    public function engineState(): HasOne
    {
        return $this->hasOne(GameEngineState::class, 'game_session_id');
    }
}
