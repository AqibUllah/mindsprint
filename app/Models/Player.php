<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $display_name
 * @property string $visitor_token_hash
 * @property string|null $avatar_path
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property Collection<int, GameSession> $gameSessions
 * @property Collection<int, Badge> $badges
 */
class Player extends Model
{
    protected $fillable = ['display_name', 'visitor_token_hash', 'avatar_path'];

    /** @return HasMany<GameSession, $this> */
    public function gameSessions(): HasMany
    {
        return $this->hasMany(GameSession::class);
    }

    /** @return BelongsToMany<Badge, $this> */
    public function badges(): BelongsToMany
    {
        return $this->belongsToMany(Badge::class, 'player_badges')
            ->withPivot(['game_session_id', 'awarded_at'])
            ->withTimestamps();
    }
}
