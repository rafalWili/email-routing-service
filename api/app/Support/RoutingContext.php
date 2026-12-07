<?php

namespace App\Support;

use App\Exceptions\MailDeliveryException;

/**
 * Request data shared with the agent tool. Result is set when send_email runs.
 */
class RoutingContext
{
    public ?RoutingResult $result = null;

    /**
     * SMTP failure inside the tool (SDK swallows tool exceptions; we rethrow after prompt).
     */
    public ?MailDeliveryException $mailFailure = null;

    public function __construct(
        public readonly string $replyTo,
        public readonly string $originalMessage,
    ) {}
}
