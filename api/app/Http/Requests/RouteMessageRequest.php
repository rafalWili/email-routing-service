<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RouteMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'email' => [
                'required',
                'string',
                'max:255',
                'email:filter',
                'regex:/^[^\r\n]+$/',
            ],
            'message' => ['required', 'string', 'min:1', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function bodyParameters(): array
    {
        return [
            'email' => [
                'description' => 'Sender email address. Stored in the outgoing mail as Reply-To.',
                'example' => 'jan.nowak@example.com',
            ],
            'message' => [
                'description' => 'Free-text user request to classify and route to a department.',
                'example' => 'Nie działa mi komputer',
            ],
        ];
    }
}
