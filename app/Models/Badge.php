<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string $description
 * @property string $emoji
 * @property string $award_rule
 * @property int|null $threshold_seconds
 * @property Collection<int, Player> $players
 */
class Badge extends Model
{
    protected $fillable = ['slug', 'name', 'description', 'emoji', 'award_rule', 'threshold_seconds'];

    /** @return BelongsToMany<Player, $this> */
    public function players(): BelongsToMany
    {
        return $this->belongsToMany(Player::class, 'player_badges')
            ->withPivot(['game_session_id', 'awarded_at'])
            ->withTimestamps();
    }
}
