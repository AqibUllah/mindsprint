<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property string $description
 * @property string $game_engine
 * @property array<string, mixed>|null $engine_config
 * @property string $difficulty
 * @property int $time_limit_seconds
 * @property int $max_attempts
 * @property array<string, mixed>|null $public_data
 * @property string|null $solution
 * @property string|null $solution_explanation
 * @property bool $is_active
 * @property CarbonInterface|null $published_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property bool|null $game_sessions_exists
 */
class Puzzle extends Model
{
    protected $fillable = [
        'slug', 'title', 'description', 'game_engine', 'engine_config', 'difficulty',
        'time_limit_seconds', 'max_attempts', 'public_data', 'solution', 'solution_explanation',
        'is_active', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'engine_config' => 'array',
            'public_data' => 'array',
            'solution' => 'encrypted',
            'solution_explanation' => 'encrypted',
            'is_active' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    /** @return HasMany<GameSession, $this> */
    public function gameSessions(): HasMany
    {
        return $this->hasMany(GameSession::class);
    }
}
