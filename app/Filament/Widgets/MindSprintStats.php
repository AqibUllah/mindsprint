<?php

namespace App\Filament\Widgets;

use App\Models\GameSession;
use App\Models\Player;
use App\Models\Puzzle;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class MindSprintStats extends BaseWidget
{
    protected static ?int $sort = 1;

    protected ?string $heading = 'MindSprint overview';

    protected function getStats(): array
    {
        $sessions = GameSession::query();
        $totalSessions = (clone $sessions)->count();
        $wins = (clone $sessions)->where('status', 'won')->count();
        $winRate = $totalSessions > 0 ? round(($wins / $totalSessions) * 100) : 0;

        return [
            Stat::make('Live puzzles', Puzzle::published()->count())
                ->description('Currently available to visitors')
                ->descriptionIcon('heroicon-m-puzzle-piece')
                ->color('success'),
            Stat::make('Scheduled puzzles', Puzzle::query()
                ->where('is_active', true)
                ->where('published_at', '>', now())
                ->count())
                ->description('Waiting for their publish time')
                ->descriptionIcon('heroicon-m-calendar-days')
                ->color('warning'),
            Stat::make('Players', Player::query()->count())
                ->description('Players who claimed a winning result')
                ->descriptionIcon('heroicon-m-users')
                ->color('primary'),
            Stat::make('Game entries', $totalSessions)
                ->description('Win rate: '.$winRate.'%')
                ->descriptionIcon('heroicon-m-chart-bar')
                ->color('info'),
        ];
    }
}
