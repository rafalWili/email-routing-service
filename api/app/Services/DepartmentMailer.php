<?php

namespace App\Services;

use App\Enums\Department;
use App\Exceptions\MailDeliveryException;
use App\Mail\RoutedMessageMail;
use App\Support\RoutingContext;
use App\Support\RoutingResult;
use App\Support\TextSanitizer;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class DepartmentMailer
{
    /**
     * @param  array{to?: mixed, subject?: mixed}  $input
     */
    public function send(RoutingContext $context, array $input): RoutingResult
    {
        $to = isset($input['to']) && is_string($input['to']) ? $input['to'] : '';
        $subjectRaw = isset($input['subject']) && is_string($input['subject']) ? $input['subject'] : '';

        $department = $to === ''
            ? Department::Other
            : Department::fromAddress(TextSanitizer::header($to));

        $subject = mb_substr(TextSanitizer::header($subjectRaw), 0, 200);
        if ($subject === '') {
            $subject = 'Zgłoszenie';
        }

        $tags = [$department->tag()];
        $body = $this->buildBody($context);

        try {
            Mail::send(new RoutedMessageMail(
                departmentAddress: $department->value,
                emailSubject: $subject,
                replyToAddress: $context->replyTo,
                bodyText: $body,
                categoryTags: $tags,
            ));
        } catch (Throwable $exception) {
            report($exception);

            throw new MailDeliveryException(
                previous: $exception,
            );
        }

        $result = new RoutingResult(
            routedTo: $department->value,
            subject: $subject,
            replyTo: $context->replyTo,
            tags: $tags,
            toolCalled: 'send_email',
            agentText: "Email successfully sent to {$department->value}.",
        );

        Log::info('Routed message via send_email', [
            'to' => $department->value,
            'tags' => $tags,
        ]);

        return $result;
    }

    private function buildBody(RoutingContext $context): string
    {
        $original = TextSanitizer::body($context->originalMessage);

        return <<<BODY
Nowe zgłoszenie od: {$context->replyTo}

Treść od użytkownika:
{$original}
BODY;
    }
}
