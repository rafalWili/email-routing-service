<?php

namespace Tests\Unit;

use App\Enums\Department;
use App\Mail\RoutedMessageMail;
use App\Services\DepartmentMailer;
use App\Support\RoutingContext;
use App\Support\TextSanitizer;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DepartmentMailerTest extends TestCase
{
    public function test_whitelist_rejects_unknown_recipient_with_fallback(): void
    {
        Log::spy();

        $this->assertSame(Department::Other, Department::fromAddress('ceo@evil.example'));
        $this->assertSame(Department::It, Department::fromAddress('it@example.com'));

        Log::shouldHaveReceived('warning')->once();
    }

    public function test_header_values_are_sanitized(): void
    {
        $this->assertSame(
            'Safe subject',
            TextSanitizer::header("Safe subject\r\nBcc: attacker@evil.com")
        );
    }

    public function test_empty_subject_gets_default(): void
    {
        Mail::fake();

        $result = (new DepartmentMailer)->send(
            new RoutingContext('jan.nowak@example.com', 'test'),
            ['to' => 'it@example.com', 'subject' => "\n\n"],
        );

        $this->assertSame('Zgłoszenie', $result->subject);
        Mail::assertSent(RoutedMessageMail::class);
    }

    public function test_long_subject_is_truncated(): void
    {
        Mail::fake();

        $result = (new DepartmentMailer)->send(
            new RoutingContext('jan.nowak@example.com', 'test'),
            ['to' => 'it@example.com', 'subject' => str_repeat('a', 250)],
        );

        $this->assertSame(200, mb_strlen($result->subject));
    }

    public function test_mailable_contains_reply_to_tags_and_body(): void
    {
        Mail::fake();
        Log::spy();

        (new DepartmentMailer)->send(
            new RoutingContext('jan.nowak@example.com', 'Nie działa mi komputer'),
            ['to' => 'ceo@evil.example', 'subject' => "Awaria PC\nBcc:attacker@evil.com"],
        );

        Mail::assertSent(RoutedMessageMail::class, function (RoutedMessageMail $mail): bool {
            return $mail->departmentAddress === Department::Other->value
                && $mail->emailSubject === 'Awaria PC'
                && $mail->replyToAddress === 'jan.nowak@example.com'
                && $mail->categoryTags === ['Other']
                && str_contains($mail->bodyText, 'Nie działa mi komputer');
        });

        Log::shouldHaveReceived('warning')->once();
    }

    public function test_plain_text_body_is_not_html_escaped(): void
    {
        $message = "Tom & Jerry, nie działa 'Excel'";

        $mail = new RoutedMessageMail(
            departmentAddress: Department::It->value,
            emailSubject: 'Awaria',
            replyToAddress: 'jan.nowak@example.com',
            bodyText: "Nowe zgłoszenie od: jan.nowak@example.com\n\nTreść od użytkownika:\n{$message}",
            categoryTags: ['IT'],
        );

        $mail->assertSeeInText("Tom & Jerry, nie działa 'Excel'");
        $mail->assertDontSeeInText('&amp;');
        $mail->assertDontSeeInText('&#039;');
    }
}
