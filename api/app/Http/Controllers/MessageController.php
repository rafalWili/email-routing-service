<?php

namespace App\Http\Controllers;

use App\Http\Requests\RouteMessageRequest;
use App\Http\Resources\RoutedMessageResource;
use App\Services\MessageRoutingService;
use Dedoc\Scramble\Attributes\HeaderParameter;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\JsonResponse;

class MessageController extends Controller
{
    /**
     * Route a free-text user message to the correct department mailbox.
     *
     * The Ollama agent classifies the message and must call the `send_email` tool
     * (function calling). PHP validates the destination whitelist and sends SMTP to Mailpit.
     * Reply-To is set to the request `email`.
     */
    #[HeaderParameter(
        'Idempotency-Key',
        description: 'Optional client key (1–128 chars: A–Z a–z 0–9 . _ : -). Same key + same body returns the cached result (24h). Same key + different body → 409. Invalid format → 422. When omitted, every request sends a new mail (no automatic idempotency).',
        required: false,
        type: 'string',
        example: '8f3c2a1b-4d5e-6789-abcd-ef0123456789',
    )]
    #[Response(status: 200, description: 'Message classified and emailed via the send_email tool (or replayed from idempotency cache).')]
    #[Response(status: 401, description: 'Missing or invalid API token.', type: 'array{message: string}')]
    #[Response(status: 409, description: 'Idempotency-Key reused with a different payload.', type: 'array{message: string}')]
    #[Response(status: 422, description: 'Client validation failed.', type: 'array{message: string, errors?: array<string, list<string>>}')]
    #[Response(status: 502, description: 'Upstream AI/agent failure.', type: 'array{message: string}')]
    #[Response(status: 503, description: 'Busy routing slot, mail/SMTP unavailable, or missing token outside local. May include Retry-After.', type: 'array{message: string}')]
    public function store(RouteMessageRequest $request, MessageRoutingService $routing): JsonResponse
    {
        $validated = $request->validated();

        return (new RoutedMessageResource($routing->route(
            email: $validated['email'],
            message: $validated['message'],
            idempotencyKeyHeader: $request->header('Idempotency-Key'),
        )))->response();
    }
}
