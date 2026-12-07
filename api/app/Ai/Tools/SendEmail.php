<?php

namespace App\Ai\Tools;

use App\Enums\Department;
use App\Exceptions\MailDeliveryException;
use App\Services\DepartmentMailer;
use App\Support\RoutingContext;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

/**
 * Agent tool: delegates send to DepartmentMailer (whitelist + SMTP).
 */
class SendEmail implements Tool
{
    public function __construct(
        private readonly RoutingContext $context,
        private readonly DepartmentMailer $mailer = new DepartmentMailer,
    ) {}

    public function name(): string
    {
        return 'send_email';
    }

    public function description(): Stringable|string
    {
        return 'Send the classified user request to exactly one allowed department mailbox.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'to' => $schema->string()
                ->description('Department email. One of: '.implode(', ', Department::addresses()))
                ->enum(Department::addresses())
                ->required(),
            'subject' => $schema->string()
                ->description('Short Polish subject summarizing the user message. Latin alphabet only (Polish diacritics ąćęłńóśźż OK). Never Russian/Ukrainian Cyrillic.')
                ->required(),
        ];
    }

    public function handle(Request $request): Stringable|string
    {
        if ($this->context->result !== null) {
            return $this->context->result->agentText !== ''
                ? $this->context->result->agentText
                : 'Already sent.';
        }

        try {
            $result = $this->mailer->send($this->context, [
                'to' => $request['to'] ?? null,
                'subject' => $request['subject'] ?? null,
            ]);
        } catch (MailDeliveryException $exception) {
            // laravel/ai turns tool throwables into "The tool call failed…" for the model;
            // remember the real cause so MessageRoutingService can return 503, not 502.
            $this->context->mailFailure = $exception;

            throw $exception;
        }

        $this->context->result = $result;

        return $result->agentText;
    }
}
