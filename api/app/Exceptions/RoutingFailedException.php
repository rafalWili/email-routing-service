<?php

namespace App\Exceptions;

class RoutingFailedException extends RoutingException
{
    public function __construct(string $message = 'The AI agent failed to route the message.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 502;
    }
}
