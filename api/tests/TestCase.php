<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Routing\Middleware\ThrottleRequests;

abstract class TestCase extends BaseTestCase
{
    /**
     * Most feature tests fire many POSTs from one IP; opt into throttle where needed.
     */
    protected bool $disableThrottle = true;

    protected function setUp(): void
    {
        parent::setUp();

        if (empty(config('app.key'))) {
            config(['app.key' => 'base64:2fl+KtvkdmxWIAUoVfjcQtbtX9Q5TB1nT1mYJ2+5v3E=']);
        }

        if ($this->disableThrottle) {
            $this->withoutMiddleware(ThrottleRequests::class);
        }
    }
}
