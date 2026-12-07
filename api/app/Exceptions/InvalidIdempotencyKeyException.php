<?php

namespace App\Exceptions;

class InvalidIdempotencyKeyException extends RoutingException
{
    public function __construct()
    {
        parent::__construct('The Idempotency-Key header is invalid.');
    }

    public function status(): int
    {
        return 422;
    }
}
