<?php

namespace App\Exceptions;

class RoutingBusyException extends RoutingException
{
    public function __construct(
        public readonly int $retryAfterSeconds = 15,
    ) {
        parent::__construct('The routing service is busy. Try again shortly.');
    }

    public function status(): int
    {
        return 503;
    }

    public function headers(): array
    {
        return ['Retry-After' => (string) $this->retryAfterSeconds];
    }
}
