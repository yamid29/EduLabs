<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TicketAssistantSuggestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:10000'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Escribe el título del ticket antes de pedir sugerencias.',
            'title.string' => 'El título del ticket debe ser texto.',
            'title.max' => 'El título no puede superar 255 caracteres.',
            'description.required' => 'Escribe la descripción del ticket antes de pedir sugerencias.',
            'description.string' => 'La descripción debe ser texto.',
            'description.max' => 'La descripción no puede superar 10.000 caracteres.',
        ];
    }
}
