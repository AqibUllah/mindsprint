<?php

namespace App\GameEngines\DTO;

final readonly class EngineResult
{
    /**
     * @param  array<string, mixed>  $state
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public bool $accepted,
        public bool $completed,
        public array $state = [],
        public string $message = '',
        public array $meta = [],
    ) {}

    /**
     * @param  array<string, mixed>  $state
     * @param  array<string, mixed>  $meta
     */
    public static function reject(string $message, array $state = [], array $meta = []): self
    {
        return new self(false, false, $state, $message, $meta);
    }

    /**
     * @param  array<string, mixed>  $state
     * @param  array<string, mixed>  $meta
     */
    public static function accept(
        string $message,
        array $state = [],
        bool $completed = false,
        array $meta = [],
    ): self {
        return new self(true, $completed, $state, $message, $meta);
    }
}
