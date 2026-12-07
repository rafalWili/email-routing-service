<?php

namespace App\Support;

/**
 * Successful routing outcome (mail sent via the send_email tool or PHP fallback).
 */
readonly class RoutingResult
{
    public const STATUS_OK = 'ok';

    public const ROUTING_AGENT = 'agent';

    public const ROUTING_FALLBACK = 'fallback';

    /**
     * @param  list<string>  $tags
     * @param  self::ROUTING_*  $routing
     */
    public function __construct(
        public string $routedTo,
        public string $subject,
        public string $replyTo,
        public array $tags,
        public ?string $toolCalled = 'send_email',
        public string $agentText = '',
        public string $routing = self::ROUTING_AGENT,
    ) {}

    public function withAgentText(string $agentText): self
    {
        return new self(
            routedTo: $this->routedTo,
            subject: $this->subject,
            replyTo: $this->replyTo,
            tags: $this->tags,
            toolCalled: $this->toolCalled,
            agentText: $agentText,
            routing: $this->routing,
        );
    }

    /**
     * Mark as PHP fallback (no agent tool call) — do not claim tool_called.
     */
    public function asFallback(): self
    {
        return new self(
            routedTo: $this->routedTo,
            subject: $this->subject,
            replyTo: $this->replyTo,
            tags: $this->tags,
            toolCalled: null,
            agentText: $this->agentText,
            routing: self::ROUTING_FALLBACK,
        );
    }

    /**
     * API / cache payload shape (single place for status and field names).
     *
     * @return array{
     *     status: string,
     *     routed_to: string,
     *     subject: string,
     *     reply_to: string,
     *     tags: list<string>,
     *     tool_called: ?string,
     *     agent_text: string,
     *     routing: string
     * }
     */
    public function toArray(): array
    {
        return [
            'status' => self::STATUS_OK,
            'routed_to' => $this->routedTo,
            'subject' => $this->subject,
            'reply_to' => $this->replyTo,
            'tags' => $this->tags,
            'tool_called' => $this->toolCalled,
            'agent_text' => $this->agentText,
            'routing' => $this->routing,
        ];
    }

    /**
     * Rebuild from cache payload (status key ignored if present).
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        /** @var list<string> $tags */
        $tags = is_array($data['tags'] ?? null) ? array_values($data['tags']) : [];

        // Keep explicit null (fallback); only default when the key is absent.
        if (array_key_exists('tool_called', $data)) {
            $raw = $data['tool_called'];
            $toolCalled = is_string($raw) && $raw !== '' ? $raw : null;
        } else {
            $toolCalled = 'send_email';
        }

        $routing = (string) ($data['routing'] ?? self::ROUTING_AGENT);
        if ($routing !== self::ROUTING_FALLBACK) {
            $routing = self::ROUTING_AGENT;
        }

        return new self(
            routedTo: (string) ($data['routed_to'] ?? ''),
            subject: (string) ($data['subject'] ?? ''),
            replyTo: (string) ($data['reply_to'] ?? ''),
            tags: $tags,
            toolCalled: $toolCalled,
            agentText: (string) ($data['agent_text'] ?? ''),
            routing: $routing,
        );
    }
}
