<?php

namespace App\Http\Requests\Chat;

use Illuminate\Foundation\Http\FormRequest;

class SendChatMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['message' => ['required', 'string', 'max:5000']];
    }

    public function messages(): array
    {
        return [
            'message.required' => 'Escribe un mensaje antes de enviarlo.',
            'message.max' => 'El mensaje no puede superar los 5.000 caracteres.',
        ];
    }
}
