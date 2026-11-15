<?php

namespace App\GameEngines;

use App\GameEngines\Contracts\GameEngine;
use App\Models\Puzzle;
use Illuminate\Support\Facades\Storage;

abstract class BaseGameEngine implements GameEngine
{
    public function solutionRequired(): bool
    {
        return true;
    }

    public function solutionLabel(): string
    {
        return 'Correct answer';
    }

    public function solutionHelper(): string
    {
        return 'Stored encrypted and never sent to the public game page.';
    }

    /** @return array<int, mixed> */
    public function solutionRules(): array
    {
        return [];
    }

    public function attemptLabel(): string
    {
        return 'Maximum guesses';
    }

    public function attemptHelper(): string
    {
        return 'The number of submissions allowed before the attempt is lost.';
    }

    /** @return array<string, mixed> */
    protected function config(Puzzle $puzzle): array
    {
        return $puzzle->engine_config ?? [];
    }

    protected function solution(Puzzle $puzzle): string
    {
        return trim((string) ($puzzle->solution ?? ''));
    }

    /** @return array<int, string> */
    protected function solutionTokens(Puzzle $puzzle): array
    {
        $solution = $this->solution($puzzle);

        if ($solution === '') {
            return [];
        }

        if (str_starts_with($solution, '[') || str_starts_with($solution, '{')) {
            $decoded = json_decode($solution, true);

            if (is_array($decoded)) {
                return array_values(array_map(
                    fn ($value) => is_scalar($value) ? (string) $value : (json_encode($value) ?: ''),
                    $decoded,
                ));
            }
        }

        return array_values(array_filter(array_map(
            fn ($value) => trim((string) $value),
            preg_split('/[\r\n,;]+/u', $solution) ?: [],
        ), fn (string $value) => $value !== ''));
    }

    /** @return array<mixed> */
    protected function solutionJson(Puzzle $puzzle): array
    {
        $decoded = json_decode($this->solution($puzzle), true);

        return is_array($decoded) ? $decoded : [];
    }

    protected function normalizeText(string $value, bool $caseSensitive = false): string
    {
        $value = trim(preg_replace('/\s+/u', ' ', $value) ?? $value);

        return $caseSensitive ? $value : mb_strtoupper($value);
    }

    protected function normalizeKey(string $value): string
    {
        return mb_strtolower(trim($value));
    }

    /**
     * @param  array<int, mixed>  $items
     * @return array<int, mixed>
     */
    protected function seededShuffle(array $items, string $seed): array
    {
        $items = array_values($items);
        $count = count($items);

        for ($i = $count - 1; $i > 0; $i--) {
            $hash = hash('sha256', $seed.':'.$i);
            $j = (int) (hexdec(substr($hash, 0, 8)) % ($i + 1));
            [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
        }

        return $items;
    }

    /** @return array<int, array<int, string>> */
    protected function parseGridText(string $text, bool $keepSpaces = false): array
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($text)) ?: [];
        $grid = [];

        foreach ($lines as $line) {
            if (! $keepSpaces) {
                $line = preg_replace('/\s+/u', '', trim($line)) ?? '';
            } else {
                $line = rtrim($line);
            }

            if ($line === '') {
                continue;
            }

            $grid[] = preg_split('//u', $line, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        }

        return $grid;
    }

    /**
     * @param  array<int, array<int, string>>  $grid
     */
    protected function gridIsRectangular(array $grid): bool
    {
        if ($grid === []) {
            return false;
        }

        $width = count($grid[0]);

        if ($width === 0) {
            return false;
        }

        foreach ($grid as $row) {
            if (count($row) !== $width) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $config
     */
    protected function boolConfig(array $config, string $key, bool $default = false): bool
    {
        return array_key_exists($key, $config) ? (bool) $config[$key] : $default;
    }

    /**
     * @param  array<string, mixed>  $config
     */
    protected function intConfig(array $config, string $key, int $default): int
    {
        return isset($config[$key]) && is_numeric($config[$key]) ? (int) $config[$key] : $default;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function payloadValue(array $payload, string $key, mixed $default = null): mixed
    {
        return array_key_exists($key, $payload) ? $payload[$key] : $default;
    }

    /** @return array<int, mixed> */
    protected function normalizeList(mixed $value): array
    {
        if (is_array($value)) {
            return array_values($value);
        }

        if ($value === null || $value === '') {
            return [];
        }

        return array_values(array_filter(array_map(
            fn ($item) => trim((string) $item),
            preg_split('/[\r\n,;]+/u', (string) $value) ?: [],
        ), fn (string $item) => $item !== ''));
    }

    protected function jsonEncode(mixed $value): string
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
    }

    protected function publicUrl(?string $path): ?string
    {
        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    }
}
