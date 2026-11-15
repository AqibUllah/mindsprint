<?php

namespace App\Http\Controllers;

use App\GameEngines\DTO\EngineResult;
use App\GameEngines\GameEngineRegistry;
use App\Models\Badge;
use App\Models\GameGuess;
use App\Models\GameSession;
use App\Models\Player;
use App\Models\Puzzle;
use App\Services\GuestIdentity;
use App\Services\LeaderboardService;
use App\Services\PuzzleEngineService;
use App\Services\PuzzleScoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class GameSessionController extends Controller
{
    public function start(Puzzle $puzzle, GuestIdentity $identity, GameEngineRegistry $registry): RedirectResponse
    {
        abort_unless($puzzle->is_active && (! $puzzle->published_at || $puzzle->published_at->isPast()), 404);
        abort_unless($registry->has((string) $puzzle->game_engine), 422, 'This game engine is not available.');

        $tokenHash = $identity->tokenHash();
        $player = Player::query()->where('visitor_token_hash', $tokenHash)->first();

        $game = DB::transaction(function () use ($puzzle, $tokenHash, $player) {
            $existingAttempt = DB::table('guest_puzzle_attempts')
                ->where('puzzle_id', $puzzle->id)
                ->where('visitor_token_hash', $tokenHash)
                ->first();

            if ($existingAttempt) {
                return GameSession::query()->findOrFail($existingAttempt->game_session_id);
            }

            $candidate = GameSession::create([
                'id' => (string) Str::uuid(),
                'puzzle_id' => $puzzle->id,
                'player_id' => $player?->id,
                'visitor_token_hash' => $tokenHash,
                'status' => 'playing',
                'started_at' => now(),
                'claimed_at' => $player ? now() : null,
            ]);

            $inserted = DB::table('guest_puzzle_attempts')->insertOrIgnore([
                'puzzle_id' => $puzzle->id,
                'visitor_token_hash' => $tokenHash,
                'game_session_id' => $candidate->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($inserted === 1) {
                return $candidate;
            }

            $candidate->delete();

            $existingAttempt = DB::table('guest_puzzle_attempts')
                ->where('puzzle_id', $puzzle->id)
                ->where('visitor_token_hash', $tokenHash)
                ->first();

            abort_if($existingAttempt === null, 409, 'Your puzzle attempt could not be created. Please reload and try again.');

            return GameSession::query()->findOrFail($existingAttempt->game_session_id);
        });

        return redirect()->route('mindsprint.play', $game);
    }

    public function show(
        GameSession $gameSession,
        GuestIdentity $identity,
        LeaderboardService $leaderboard,
        PuzzleEngineService $engines,
    ): InertiaResponse {
        $this->authorizeVisitor($gameSession, $identity);

        $gameSession->load('puzzle');
        $this->expireIfNeeded($gameSession);
        $gameSession->refresh()->load(['puzzle', 'guesses', 'engineState']);

        $elapsed = max(0, (int) now()->timestamp - (int) $gameSession->started_at->timestamp);
        $remaining = max(0, $gameSession->puzzle->time_limit_seconds - $elapsed);
        $engineState = $gameSession->engineState->state ?? [];
        $publicConfig = [];

        if ($engines->supports($gameSession->puzzle)) {
            $publicConfig = $engines->publicConfig($gameSession->puzzle);
        }

        return Inertia::render('mindsprint/Play', [
            'game' => [
                'id' => $gameSession->id,
                'status' => $gameSession->status,
                'attempts_count' => $gameSession->attempts_count,
                'score' => $gameSession->score,
                'elapsed_seconds' => $gameSession->elapsed_seconds,
                'remaining_seconds' => $gameSession->status === 'playing' ? $remaining : 0,
                'awarded_badges' => $this->badgeDetails($gameSession->awarded_badges ?? []),
                'claimed' => (bool) $gameSession->claimed_at,
                'player_name' => $gameSession->player?->display_name,
                'player_rank' => $leaderboard->rankForPlayer($gameSession->player_id),
                'guesses' => $gameSession->guesses->sortBy('attempt_number')->values()->map(fn (GameGuess $guess) => [
                    'id' => $guess->id,
                    'guess' => $guess->guess,
                    'is_correct' => $guess->is_correct,
                    'attempt_number' => $guess->attempt_number,
                ]),
            ],
            'puzzle' => [
                'slug' => $gameSession->puzzle->slug,
                'title' => $gameSession->puzzle->title,
                'description' => $gameSession->puzzle->description,
                'difficulty' => $gameSession->puzzle->difficulty,
                'time_limit_seconds' => $gameSession->puzzle->time_limit_seconds,
                'max_attempts' => $gameSession->puzzle->max_attempts,
                'game_engine' => $gameSession->puzzle->game_engine,
                'engine_label' => $engines->supports($gameSession->puzzle) ? $engines->label($gameSession->puzzle) : 'Puzzle',
                'attempt_label' => $engines->supports($gameSession->puzzle) ? $engines->attemptLabel($gameSession->puzzle) : 'Attempts',
                'engine_state' => $engineState,
                'public_config' => $publicConfig,
                'public_data' => $gameSession->puzzle->public_data,
            ],
        ]);
    }

    public function guess(
        Request $request,
        GameSession $gameSession,
        GuestIdentity $identity,
        PuzzleScoringService $scoring,
        PuzzleEngineService $engines,
    ): RedirectResponse|JsonResponse {
        $this->authorizeVisitor($gameSession, $identity);

        $validated = $request->validate([
            'guess' => ['nullable', 'string', 'max:255'],
            'answer' => ['nullable'],
            'answers' => ['nullable'],
            'coordinates' => ['nullable', 'array', 'max:250'],
            'path' => ['nullable', 'array', 'max:500'],
            'color' => ['nullable', 'string', 'max:32'],
            'move' => ['nullable'],
            'cards' => ['nullable', 'array', 'max:2'],
            'selection' => ['nullable', 'array', 'max:2'],
            'grid' => ['nullable'],
            'assignment' => ['nullable', 'array', 'max:100'],
            'point' => ['nullable', 'array'],
            'x' => ['nullable', 'numeric'],
            'y' => ['nullable', 'numeric'],
            'objects' => ['nullable', 'array', 'max:100'],
            'positions' => ['nullable', 'array', 'max:100'],
            'arrangement' => ['nullable', 'array', 'max:200'],
            'answer_index' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        $payload = array_filter($validated, fn ($value): bool => $value !== null);

        [$updatedSession, $result] = DB::transaction(function () use ($gameSession, $payload, $scoring, $engines) {
            $session = GameSession::query()
                ->with('puzzle')
                ->whereKey($gameSession->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($session->status !== 'playing') {
                return [$session, null];
            }

            if (! $engines->supports($session->puzzle)) {
                return [$session, null];
            }

            $elapsed = max(0, (int) now()->timestamp - (int) $session->started_at->timestamp);
            if ($elapsed >= $session->puzzle->time_limit_seconds) {
                $session->status = 'lost';
                $session->elapsed_seconds = $elapsed;
                $session->completed_at = now();
                $session->awarded_badges = $this->badgeSlugsFor(false, $elapsed, $session->attempts_count);
                $session->save();

                return [$session, null];
            }

            $result = $engines->validate($session->puzzle, $payload, $session->id);
            $countsAsAttempt = (bool) ($result->meta['counts_as_attempt'] ?? true);
            $previousAttempts = $session->attempts_count;
            $attemptNumber = $previousAttempts;

            if ($countsAsAttempt) {
                $attemptNumber = $previousAttempts + 1;
                $session->attempts_count = $attemptNumber;
            }

            GameGuess::create([
                'game_session_id' => $session->id,
                'guess' => $this->actionSummary($payload, $result),
                'is_correct' => $result->accepted,
                'attempt_number' => $attemptNumber,
                'submitted_at' => now(),
            ]);

            if ($result->completed) {
                $wrongAttempts = $countsAsAttempt ? max(0, $session->attempts_count - 1) : $session->attempts_count;
                $session->status = 'won';
                $session->score = $scoring->score($wrongAttempts, $elapsed);
                $session->elapsed_seconds = $elapsed;
                $session->completed_at = now();
                $session->awarded_badges = $this->badgeSlugsFor(true, $elapsed, max(1, $attemptNumber));
            } elseif ($countsAsAttempt && $session->attempts_count >= $session->puzzle->max_attempts) {
                $session->status = 'lost';
                $session->elapsed_seconds = $elapsed;
                $session->completed_at = now();
                $session->awarded_badges = $this->badgeSlugsFor(false, $elapsed, $attemptNumber);
            }

            $session->save();

            return [$session, $result];
        });

        if ($updatedSession->player_id && $updatedSession->awarded_badges) {
            $this->persistPlayerBadges($updatedSession);
        }

        $feedback = [
            'accepted' => (bool) ($result->accepted ?? false),
            'completed' => (bool) ($result->completed ?? false),
            'message' => $result->message ?? ($updatedSession->status === 'lost' ? 'This attempt has ended.' : 'This attempt is no longer active.'),
            'meta' => $result->meta ?? [],
            'state' => $result->state ?? ($updatedSession->engineState->state ?? []),
        ];

        if ($request->expectsJson()) {
            return response()->json($feedback);
        }

        return back()->with('engine_result', $feedback);
    }

    public function expire(GameSession $gameSession, GuestIdentity $identity): RedirectResponse
    {
        $this->authorizeVisitor($gameSession, $identity);
        $gameSession->load('puzzle');
        $this->expireIfNeeded($gameSession);

        return back();
    }

    public function claim(Request $request, GameSession $gameSession, GuestIdentity $identity): RedirectResponse
    {
        $this->authorizeVisitor($gameSession, $identity);
        abort_unless($gameSession->status === 'won', 422, 'Only a winning result can be added to the leaderboard.');
        abort_if($gameSession->claimed_at !== null, 422, 'This result has already been claimed.');

        $validated = $request->validate([
            'display_name' => ['required', 'string', 'min:2', 'max:32'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $tokenHash = $identity->tokenHash();
        $player = Player::query()->where('visitor_token_hash', $tokenHash)->first();
        $priorWins = $player
            ? GameSession::query()->where('player_id', $player->id)->where('status', 'won')->count()
            : 0;

        $player ??= new Player(['visitor_token_hash' => $tokenHash]);
        $player->display_name = trim($validated['display_name']);

        if ($request->hasFile('avatar')) {
            if ($player->avatar_path) {
                Storage::disk('public')->delete($player->avatar_path);
            }
            $path = $request->file('avatar')->store('mindsprint/avatars', 'public');

            if ($path !== false) {
                $player->avatar_path = $path;
            }
        }

        $player->save();

        GameSession::query()
            ->where('visitor_token_hash', $tokenHash)
            ->whereNull('player_id')
            ->update(['player_id' => $player->id]);

        $gameSession->refresh();
        $gameSession->claimed_at = now();
        $badges = $gameSession->awarded_badges ?? [];

        if ($priorWins === 0) {
            $badges[] = 'first-victory';
        }

        $gameSession->awarded_badges = array_values(array_unique($badges));
        $gameSession->save();
        $this->persistPlayerBadges($gameSession);

        return redirect()->route('mindsprint.play', $gameSession)->with('status', 'result_claimed');
    }

    private function authorizeVisitor(GameSession $gameSession, GuestIdentity $identity): void
    {
        abort_unless(hash_equals($gameSession->visitor_token_hash, $identity->tokenHash()), 404);
    }

    private function expireIfNeeded(GameSession $gameSession): bool
    {
        return DB::transaction(function () use ($gameSession) {
            $session = GameSession::query()
                ->with('puzzle')
                ->whereKey($gameSession->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($session->status !== 'playing') {
                return false;
            }

            $elapsed = max(0, (int) now()->timestamp - (int) $session->started_at->timestamp);
            if ($elapsed < $session->puzzle->time_limit_seconds) {
                return false;
            }

            $session->status = 'lost';
            $session->elapsed_seconds = $elapsed;
            $session->completed_at = now();
            $session->awarded_badges = $this->badgeSlugsFor(false, $elapsed, $session->attempts_count);
            $session->save();

            if ($session->player_id) {
                $this->persistPlayerBadges($session);
            }

            return true;
        });
    }

    /** @return array<int, string> */
    private function badgeSlugsFor(bool $won, int $elapsed, int $attemptNumber): array
    {
        $slugs = [];

        foreach (Badge::query()->where('award_rule', '!=', 'manual')->get() as $badge) {
            $matches = match ($badge->award_rule) {
                'on_win' => $won,
                'win_under_time' => $won && $elapsed <= (int) ($badge->threshold_seconds ?? 30),
                'win_first_attempt' => $won && $attemptNumber === 1,
                'on_loss' => ! $won,
                default => false,
            };

            if ($matches) {
                $slugs[] = $badge->slug;
            }
        }

        $legacy = $won
            ? array_merge(['code-breaker'], $elapsed <= 30 ? ['speed-genius'] : [], $attemptNumber === 1 ? ['flawless-mind'] : [])
            : ['never-give-up'];

        foreach ($legacy as $slug) {
            if (Badge::query()->where('slug', $slug)->exists()) {
                $slugs[] = $slug;
            }
        }

        return array_values(array_unique($slugs));
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function actionSummary(array $payload, EngineResult $result): string
    {
        $summary = match (true) {
            isset($payload['guess']) => (string) $payload['guess'],
            isset($payload['answer']) && is_scalar($payload['answer']) => (string) $payload['answer'],
            isset($payload['answers']) => json_encode($payload['answers']) ?: 'answers',
            isset($payload['coordinates']) => 'selection: '.count($payload['coordinates']).' cells',
            isset($payload['path']) => 'path: '.count($payload['path']).' cells',
            isset($payload['move']) => 'move: '.(is_scalar($payload['move']) ? (string) $payload['move'] : 'tile'),
            isset($payload['cards']) => 'cards: '.implode('-', (array) $payload['cards']),
            isset($payload['selection']) => 'selection: '.json_encode($payload['selection']),
            isset($payload['assignment']) => 'assignment: '.count($payload['assignment']).' rows',
            isset($payload['grid']) => 'grid submission',
            isset($payload['point']) => 'click: '.json_encode($payload['point']),
            isset($payload['arrangement']) => 'arrangement: '.count($payload['arrangement']).' pieces',
            isset($payload['objects']) => '3d scene: '.count($payload['objects']).' objects',
            default => $result->message !== '' ? $result->message : 'action',
        };

        return Str::limit(trim(strip_tags($summary)), 64, '');
    }

    /**
     * @param  array<int, string>  $slugs
     * @return array<int, array{slug: string, name: string, description: string, emoji: string}>
     */
    private function badgeDetails(array $slugs): array
    {
        return Badge::query()->whereIn('slug', $slugs)->get(['slug', 'name', 'description', 'emoji'])
            ->map(fn (Badge $badge) => [
                'slug' => $badge->slug,
                'name' => $badge->name,
                'description' => $badge->description,
                'emoji' => $badge->emoji,
            ])->all();
    }

    private function persistPlayerBadges(GameSession $gameSession): void
    {
        if (! $gameSession->player_id) {
            return;
        }

        $badges = Badge::query()->whereIn('slug', $gameSession->awarded_badges ?? [])->get();

        foreach ($badges as $badge) {
            DB::table('player_badges')->updateOrInsert(
                [
                    'player_id' => $gameSession->player_id,
                    'badge_id' => $badge->id,
                    'game_session_id' => $gameSession->id,
                ],
                ['awarded_at' => now(), 'created_at' => now(), 'updated_at' => now()],
            );
        }
    }
}
