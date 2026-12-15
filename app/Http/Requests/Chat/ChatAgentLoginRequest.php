<?php

namespace App\Http\Requests\Chat;

use Illuminate\Foundation\Http\FormRequest;

class ChatAgentLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'agent_name' => ['required', 'string', 'max:100'],
            'access_key' => ['required', 'string', 'max:255'],
        ];
    }
}
