<?php

namespace App\Services;

use App\Exceptions\IdempotencyConflictException;
use App\Exceptions\InvalidIdempotencyKeyException;
use App\Exceptions\RoutingBusyException;
use App\Support\RoutingResult;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;

class IdempotencyStore
{
    public function fingerprint(string $email, string $message): string
    {
        return hash('sha256', strtolower($email)."\0".$message);
    }

    public function cacheKey(string $header): string
    {
        $header = trim($header);

        if ($header === '' || strlen($header) > 128 || preg_match('/^[A-Za-z0-9._:-]+$/', $header) !== 1) {
            throw new InvalidIdempotencyKeyException;
        }

        $scope = hash('sha256', (string) config('routing.api_token'));

        return 'routing:idempotency:hdr:'.$scope.':'.$header;
    }

    public function ttl(): int
    {
        return max(0, (int) config('routing.idempotency_ttl'));
    }

    public function get(string $cacheKey, string $fingerprint): ?RoutingResult
    {
        $stored = Cache::get($cacheKey);

        if (! is_array($stored) || ! isset($stored['fingerprint'], $stored['result']) || ! is_array($stored['result'])) {
            return null;
        }

        if (! hash_equals((string) $stored['fingerprint'], $fingerprint)) {
            throw new IdempotencyConflictException;
        }

        return RoutingResult::fromArray($stored['result']);
    }

    public function put(string $cacheKey, string $fingerprint, int $ttl, RoutingResult $result): void
    {
        if ($ttl <= 0) {
            return;
        }

        Cache::put($cacheKey, [
            'fingerprint' => $fingerprint,
            'result' => $result->toArray(),
        ], $ttl);
    }

    public function remember(string $cacheKey, string $fingerprint, int $lockTtl, callable $callback): mixed
    {
        if ($cached = $this->get($cacheKey, $fingerprint)) {
            return $cached;
        }

        $lock = $this->acquireLock($cacheKey, $lockTtl);

        try {
            if ($cached = $this->get($cacheKey, $fingerprint)) {
                return $cached;
            }

            return $callback();
        } finally {
            $lock->release();
        }
    }

    private function acquireLock(string $cacheKey, int $ttl): Lock
    {
        $lock = Cache::lock('routing:idem:lock:'.$cacheKey, $ttl);

        try {
            $lock->block(5);

            return $lock;
        } catch (LockTimeoutException) {
            throw new RoutingBusyException(retryAfterSeconds: 5);
        }
    }
}