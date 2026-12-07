<?php

namespace App\Services;

use App\Ai\Agents\MessageRouterAgent;
use App\Enums\Department;
use App\Exceptions\MailDeliveryException;
use App\Exceptions\RoutingFailedException;
use App\Support\PromptBuilder;
use App\Support\RoutingBudget;
use App\Support\RoutingContext;
use App\Support\RoutingResult;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\Exceptions\ProviderConnectionException;
use Throwable;

/**
 * Coordinates optional Idempotency-Key, concurrency, and the tool-calling agent.
 */
class MessageRoutingService
{
    public function __construct(
        private readonly IdempotencyStore $idempotency = new IdempotencyStore,
        private readonly RoutingSlotLimiter $slots = new RoutingSlotLimiter,
        private readonly PromptBuilder $prompts = new PromptBuilder,
        private readonly DepartmentMailer $mailer = new DepartmentMailer,
    ) {}

    public function route(string $email, string $message, ?string $idempotencyKeyHeader): RoutingResult
    {
        $budget = RoutingBudget::fromConfig();
        $lockTtl = $budget->lockTtlSeconds();
        $hasIdempotencyKey = trim($idempotencyKeyHeader ?? '') !== '';

        // Without Idempotency-Key every request is a new ticket (DoD: new mail each time).
        if (! $hasIdempotencyKey) {
            return $this->slots->run(
                $lockTtl,
                fn (): RoutingResult => $this->execute($email, $message, $budget),
            );
        }

        $fingerprint = $this->idempotency->fingerprint($email, $message);
        $cacheKey = $this->idempotency->cacheKey((string) $idempotencyKeyHeader);
        $ttl = $this->idempotency->ttl();

        /** @var RoutingResult */
        return $this->idempotency->remember($cacheKey, $fingerprint, $lockTtl, function () use (
            $email,
            $message,
            $cacheKey,
            $fingerprint,
            $ttl,
            $budget,
            $lockTtl,
        ) {
            return $this->slots->run($lockTtl, function () use (
                $email,
                $message,
                $cacheKey,
                $fingerprint,
                $ttl,
                $budget,
            ) {
                if ($cached = $this->idempotency->get($cacheKey, $fingerprint)) {
                    return $cached;
                }

                $routed = $this->execute($email, $message, $budget);
                $this->idempotency->put($cacheKey, $fingerprint, $ttl, $routed);

                return $routed;
            });
        });
    }

    private function execute(string $email, string $message, RoutingBudget $budget): RoutingResult
    {
        $timeout = $budget->ollamaTimeout();
        set_time_limit(max(120, $timeout * 3));

        $context = new RoutingContext(replyTo: $email, originalMessage: $message);
        $model = (string) config('routing.model');

        $responseText = $this->promptAgent(
            $context,
            $this->prompts->forUserMessage($message),
            $model,
            $timeout,
        );
        $this->throwIfMailFailed($context);

        if ($context->result === null) {
            Log::warning('Agent did not call send_email; retrying once with a stricter prompt');
            $responseText = $this->promptAgent(
                $context,
                $this->prompts->forUserMessageStrict($message),
                $model,
                $timeout,
            );
            $this->throwIfMailFailed($context);
        }

        if ($context->result === null) {
            Log::warning('Agent still did not call send_email; falling back to other@example.com');

            return $this->mailer->send($context, [
                'to' => Department::Other->value,
                'subject' => 'Zgłoszenie (fallback)',
            ])
                ->asFallback()
                ->withAgentText('Routed to other@example.com (fallback: agent did not call send_email).');
        }

        $agentText = trim((string) $responseText);

        return $context->result->withAgentText(
            $agentText !== '' ? $agentText : $context->result->agentText
        );
    }

    private function throwIfMailFailed(RoutingContext $context): void
    {
        if ($context->mailFailure !== null) {
            throw $context->mailFailure;
        }
    }

    private function promptAgent(
        RoutingContext $context,
        string $prompt,
        string $model,
        int $timeout,
    ): string {
        try {
            $response = MessageRouterAgent::make(context: $context)
                ->prompt($prompt, model: $model, timeout: $timeout);

            return (string) $response;
        } catch (MailDeliveryException $exception) {
            throw $exception;
        } catch (ProviderConnectionException $exception) {
            report($exception);

            if ($context->result !== null) {
                return $context->result->agentText;
            }

            throw new RoutingFailedException('The AI provider is unavailable.');
        } catch (Throwable $exception) {
            report($exception);

            if ($context->result !== null) {
                return $context->result->agentText;
            }

            throw new RoutingFailedException('The AI agent failed to route the message.');
        }
    }
}
