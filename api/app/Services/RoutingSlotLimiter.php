<?php

namespace App\Services;

use App\Exceptions\RoutingBusyException;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Support\Facades\Cache;

class RoutingSlotLimiter
{
    public function run(int $lockTtl, callable $callback): mixed
    {
        $lock = $this->acquire($lockTtl);

        try {
            return $callback();
        } finally {
            $lock->release();
        }
    }

    private function acquire(int $ttl): Lock
    {
        $slots = max(1, (int) config('routing.max_concurrent'));

        for ($slot = 0; $slot < $slots; $slot++) {
            $lock = Cache::lock("message-routing-{$slot}", $ttl);
            if ($lock->get()) {
                return $lock;
            }
        }

        throw new RoutingBusyException(retryAfterSeconds: 15);
    }
}