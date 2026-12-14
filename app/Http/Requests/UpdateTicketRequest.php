<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTicketRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'required', 'string'],
            'category' => ['sometimes', 'required', 'string', 'max:255'],
            'requester_name' => ['sometimes', 'required', 'string', 'max:255'],
            'assigned_to' => ['sometimes', 'nullable', 'string', 'max:255'],
            'priority' => ['sometimes', 'string', 'in:Baja,Media,Alta'],
            'status' => ['sometimes', 'string', 'in:Abierto,En Progreso,Resuelto,Cerrado'],
        ];
    }
}
