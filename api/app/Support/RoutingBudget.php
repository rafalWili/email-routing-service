<?php

namespace App\Support;

/**
 * Wall-clock timeout for Ollama + lock grace for concurrency / idempotency locks.
 */
final class RoutingBudget
{
    public function __construct(
        public readonly int $timeout,
        public readonly int $lockGrace,
    ) {}

    public static function fromConfig(): self
    {
        return new self(
            timeout: (int) config('routing.timeout'),
            lockGrace: (int) config('routing.lock_grace_seconds'),
        );
    }

    public function ollamaTimeout(): int
    {
        return max(1, $this->timeout);
    }

    public function lockTtlSeconds(): int
    {
        return max(30, $this->timeout + max(0, $this->lockGrace));
    }
}
