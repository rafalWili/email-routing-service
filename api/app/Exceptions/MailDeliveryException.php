<?php

namespace App\Exceptions;

/**
 * SMTP / mailer failure (e.g. Mailpit down) — not an AI agent error.
 */
class MailDeliveryException extends RoutingException
{
    public function __construct(
        string $message = 'The mail service is unavailable. Try again shortly.',
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public function status(): int
    {
        return 503;
    }
}
