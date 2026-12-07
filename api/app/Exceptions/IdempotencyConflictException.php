<?php

namespace App\Exceptions;

class IdempotencyConflictException extends RoutingException
{
    public function __construct()
    {
        parent::__construct('Idempotency-Key was reused with a different request payload.');
    }

    public function status(): int
    {
        return 409;
    }
}
