<?php

namespace Tests\Feature;

use App\Ai\Agents\MessageRouterAgent;
use App\Mail\RoutedMessageMail;
use Illuminate\Support\Facades\Mail;
use Laravel\Ai\Responses\Data\ToolCall;
use Tests\TestCase;

class MessageRoutingValidationTest extends TestCase
{
    public function test_message_endpoint_requires_email_and_message(): void
    {
        $this->postJson('/api/v1/messages', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'message']);
    }

    public function test_message_endpoint_rejects_invalid_email(): void
    {
        $this->postJson('/api/v1/messages', [
            'email' => 'not-an-email',
            'message' => 'Nie działa mi komputer',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_message_endpoint_rejects_header_injection_in_email(): void
    {
        $this->postJson('/api/v1/messages', [
            'email' => "jan.nowak@example.com\nBcc:attacker@evil.com",
            'message' => 'Nie działa mi komputer',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_message_endpoint_accepts_apostrophe_in_local_part(): void
    {
        Mail::fake();

        MessageRouterAgent::fake([
            new ToolCall('call_1', 'send_email', [
                'to' => 'other@example.com',
                'subject' => 'Test',
            ]),
            'ok',
        ])->preventStrayPrompts();

        $this->postJson('/api/v1/messages', [
            'email' => "o'brien@firma.pl",
            'message' => 'test',
        ])
            ->assertOk()
            ->assertJsonPath('reply_to', "o'brien@firma.pl");

        Mail::assertSent(RoutedMessageMail::class);
    }
}
