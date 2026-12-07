<?php

namespace Tests\Unit;

use App\Support\RoutingBudget;
use Tests\TestCase;

class RoutingBudgetConfigTest extends TestCase
{
    public function test_lock_ttl_is_timeout_plus_grace(): void
    {
        config([
            'routing.timeout' => 90,
            'routing.lock_grace_seconds' => 30,
        ]);

        $budget = RoutingBudget::fromConfig();

        $this->assertSame(90, $budget->ollamaTimeout());
        $this->assertSame(120, $budget->lockTtlSeconds());
    }
}
