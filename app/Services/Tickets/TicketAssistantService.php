<?php

namespace App\Services\Tickets;

use App\Models\Ticket;
use App\Services\AI\GeminiClient;
use App\Services\AI\GeminiException;

class TicketAssistantService
{
    public function __construct(private readonly GeminiClient $gemini)
    {
    }

    public function suggest(string $title, string $description): array
    {
        $schema = [
            'type' => 'object',
            'properties' => [
                'category' => ['type' => 'string'],
                'priority' => ['type' => 'string', 'enum' => ['Baja', 'Media', 'Alta']],
                'improved_title' => ['type' => 'string'],
                'improved_description' => ['type' => 'string'],
            ],
            'required' => ['category', 'priority', 'improved_title', 'improved_description'],
            'propertyOrdering' => ['category', 'priority', 'improved_title', 'improved_description'],
        ];

        $prompt = "Analiza un ticket de soporte y devuelve categoría breve, prioridad y una versión mejorada del título y la descripción. No agregues hechos que no aparezcan en el texto. Si el texto está bien redactado, puedes conservarlo.\n\nTítulo:\n{$title}\n\nDescripción:\n{$description}";
        $result = $this->gemini->generateJson($prompt, $schema);

        if (! $this->hasText($result, ['category', 'improved_title', 'improved_description'])
            || ! in_array($result['priority'] ?? null, ['Baja', 'Media', 'Alta'], true)) {
            throw new GeminiException('Gemini devolvió sugerencias incompletas. Intenta nuevamente.', 502, 'invalid_response');
        }

        return [
            'category' => mb_substr(trim($result['category']), 0, 255),
            'priority' => $result['priority'],
            'improved_title' => mb_substr(trim($result['improved_title']), 0, 255),
            'improved_description' => mb_substr(trim($result['improved_description']), 0, 10000),
        ];
    }

    public function analyze(Ticket $ticket): array
    {
        $schema = [
            'type' => 'object',
            'properties' => [
                'sentiment' => ['type' => 'string', 'enum' => ['Frustrado', 'Neutral', 'Urgente']],
                'tone' => ['type' => 'string'],
                'solution' => ['type' => 'string'],
            ],
            'required' => ['sentiment', 'tone', 'solution'],
            'propertyOrdering' => ['sentiment', 'tone', 'solution'],
        ];

        $prompt = "Analiza este ticket. Clasifica el sentimiento como Frustrado, Neutral o Urgente; recomienda el tono adecuado para que un agente responda y ofrece una solución inicial prudente, relacionada con la información disponible. No asegures causas ni acciones no confirmadas.\n\nTítulo:\n{$ticket->title}\n\nDescripción:\n{$ticket->description}";
        $result = $this->gemini->generateJson($prompt, $schema);

        if (! in_array($result['sentiment'] ?? null, ['Frustrado', 'Neutral', 'Urgente'], true)
            || ! $this->hasText($result, ['tone', 'solution'])) {
            throw new GeminiException('Gemini devolvió un análisis incompleto. Intenta nuevamente.', 502, 'invalid_response');
        }

        return [
            'sentiment' => $result['sentiment'],
            'tone' => mb_substr(trim($result['tone']), 0, 2000),
            'solution' => mb_substr(trim($result['solution']), 0, 5000),
        ];
    }

    public function answer(Ticket $ticket, string $question): string
    {
        $prompt = "Responde la pregunta del agente usando exclusivamente el título, la descripción y los datos de este ticket. Si el ticket no contiene la información necesaria, indícalo con claridad. No inventes datos ni afirmes que se realizó una acción.\n\nTítulo: {$ticket->title}\nDescripción: {$ticket->description}\nCategoría: {$ticket->category}\nEstado: {$ticket->status}\nPrioridad: {$ticket->priority}\nResponsable: ".($ticket->assigned_to ?: 'Sin asignar')."\n\nPregunta del agente:\n{$question}";
        $answer = trim($this->gemini->generateText($prompt));

        if ($answer === '') {
            throw new GeminiException('Gemini devolvió una respuesta vacía. Intenta nuevamente.', 502, 'invalid_response');
        }

        return mb_substr($answer, 0, 5000);
    }

    private function hasText(array $data, array $fields): bool
    {
        foreach ($fields as $field) {
            if (! isset($data[$field]) || ! is_string($data[$field]) || trim($data[$field]) === '') {
                return false;
            }
        }

        return true;
    }
}
