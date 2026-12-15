<?php

namespace Tests\Feature;

use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TicketAssistantTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.gemini.api_key' => 'test-gemini-key']);
        config(['services.gemini.model' => 'gemini-3.5-flash-lite']);
        config(['services.chat.agent_access_key' => 'test-agent-key']);

        $this->post(route('chat.agent.login.store'), [
            'agent_name' => 'Agente de pruebas',
            'access_key' => 'test-agent-key',
        ])->assertRedirect(route('chat.agent.index'));
    }

    public function test_gemini_generates_ticket_category_priority_and_improved_text(): void
    {
        Http::fake(['*' => $this->geminiResponse([
            'category' => 'Acceso',
            'priority' => 'Alta',
            'improved_title' => 'No puedo iniciar sesión',
            'improved_description' => 'No puedo acceder a mi cuenta con mi contraseña actual.',
        ])]);

        $this->postJson(route('tickets.assistant.suggestions'), [
            'title' => 'No puedo entrar',
            'description' => 'No acepta mi clave',
        ])
            ->assertOk()
            ->assertJsonPath('provider', 'Gemini')
            ->assertJsonPath('model', 'gemini-3.5-flash-lite')
            ->assertJsonPath('result.category', 'Acceso')
            ->assertJsonPath('result.priority', 'Alta')
            ->assertJsonPath('result.improved_title', 'No puedo iniciar sesión')
            ->assertDontSee('test-gemini-key');

        Http::assertSent(fn ($request) => $request->hasHeader('x-goog-api-key', 'test-gemini-key')
            && str_contains($request->url(), '/models/gemini-3.5-flash-lite:generateContent')
            && str_contains($request['contents'][0]['parts'][0]['text'], "Título:\nNo puedo entrar")
            && str_contains($request['contents'][0]['parts'][0]['text'], "Descripción:\nNo acepta mi clave")
            && $request['generationConfig']['responseMimeType'] === 'application/json'
            && $request['generationConfig']['responseJsonSchema']['properties']['priority']['enum'] === ['Baja', 'Media', 'Alta']);

        $this->get(route('tickets.create'))
            ->assertOk()
            ->assertSee('Las sugerencias se generan con Gemini en el servidor.')
            ->assertSee('id="title" name="title"', false)
            ->assertSee('id="description" name="description"', false)
            ->assertDontSee('reglas locales');
    }

    public function test_gemini_analyzes_ticket_sentiment_tone_and_solution(): void
    {
        $ticket = $this->makeTicket();
        Http::fake(['*' => $this->geminiResponse([
            'sentiment' => 'Frustrado',
            'tone' => 'Responder con empatía y reconocer el impacto reportado.',
            'solution' => 'Revisar el registro de error antes de modificar la cuenta.',
        ])]);

        $this->getJson(route('tickets.assistant.analyze', $ticket))
            ->assertOk()
            ->assertJsonPath('provider', 'Gemini')
            ->assertJsonPath('result.sentiment', 'Frustrado')
            ->assertJsonPath('result.tone', 'Responder con empatía y reconocer el impacto reportado.')
            ->assertJsonPath('result.solution', 'Revisar el registro de error antes de modificar la cuenta.');

        $this->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('El análisis y las respuestas se generan con Gemini en el servidor.')
            ->assertSee('Historial de estados');
    }

    public function test_agent_question_uses_ticket_context_and_returns_gemini_answer(): void
    {
        $ticket = $this->makeTicket();
        Http::fake(['*' => $this->geminiResponse('Según la descripción, el error aparece al iniciar sesión.')]);

        $this->postJson(route('tickets.assistant.questions', $ticket), ['question' => '¿Cuándo aparece el problema?'])
            ->assertOk()
            ->assertJsonPath('provider', 'Gemini')
            ->assertJsonPath('result.answer', 'Según la descripción, el error aparece al iniciar sesión.');

        Http::assertSent(fn ($request) => str_contains($request['contents'][0]['parts'][0]['text'], '¿Cuándo aparece el problema?')
            && str_contains($request['contents'][0]['parts'][0]['text'], $ticket->description));
    }

    public function test_invalid_provider_response_is_rejected(): void
    {
        Http::fake(['*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => '{no es json']]]]]], 200)]);

        $this->postJson(route('tickets.assistant.suggestions'), [
            'title' => 'Error',
            'description' => 'La aplicación muestra un error.',
        ])
            ->assertStatus(502)
            ->assertJsonPath('code', 'invalid_response');

        Http::fake(['*' => $this->geminiResponse([
            'sentiment' => 'Desconocido',
            'tone' => 'Empático',
            'solution' => 'Revisar.',
        ])]);

        $this->getJson(route('tickets.assistant.analyze', $this->makeTicket()))
            ->assertStatus(502)
            ->assertJsonPath('code', 'invalid_response');
    }

    public function test_missing_key_is_reported_without_sending_a_request(): void
    {
        config(['services.gemini.api_key' => null]);
        Http::fake();

        $this->postJson(route('tickets.assistant.suggestions'), ['title' => 'Error', 'description' => 'No funciona'])
            ->assertStatus(503)
            ->assertJsonPath('code', 'missing_api_key')
            ->assertJsonPath('message', 'El servicio de IA no está configurado. Agrega GEMINI_API_KEY al entorno del servidor.');
        Http::assertNothingSent();
    }

    public function test_connection_failure_is_reported(): void
    {
        Http::fake(fn () => throw new ConnectionException('offline'));

        $this->postJson(route('tickets.assistant.suggestions'), ['title' => 'Error', 'description' => 'No funciona'])
            ->assertStatus(503)
            ->assertJsonPath('code', 'connection_error');
    }

    public function test_tls_certificate_failure_is_reported_without_exposing_transport_details(): void
    {
        Http::fake(fn () => throw new ConnectionException(
            'cURL error 60: SSL peer certificate or SSH remote key was not OK'
        ));

        $this->postJson(route('tickets.assistant.suggestions'), ['title' => 'Error', 'description' => 'No funciona'])
            ->assertStatus(503)
            ->assertJsonPath('code', 'tls_certificate_error')
            ->assertJsonPath('message', 'PHP no pudo validar el certificado TLS de Gemini. Configura un bundle CA válido para cURL y OpenSSL.')
            ->assertDontSee('test-gemini-key')
            ->assertDontSee('cURL error 60');
    }

    public function test_provider_rate_limit_is_reported_clearly(): void
    {
        Http::fake(['*' => Http::response(['error' => ['message' => 'quota exceeded']], 429)]);

        $this->postJson(route('tickets.assistant.suggestions'), ['title' => 'Error', 'description' => 'No funciona'])
            ->assertStatus(429)
            ->assertJsonPath('code', 'rate_limit')
            ->assertJsonPath('message', 'Gemini alcanzó el límite de uso disponible. Espera un momento o revisa la cuota del proyecto.');
    }

    public function test_assistant_validates_inputs_and_handles_missing_ticket(): void
    {
        Http::fake();

        $this->postJson(route('tickets.assistant.suggestions'), ['title' => '', 'description' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'description'])
            ->assertJsonPath('errors.title.0', 'Escribe el título del ticket antes de pedir sugerencias.')
            ->assertJsonPath('errors.description.0', 'Escribe la descripción del ticket antes de pedir sugerencias.');
        Http::assertNothingSent();

        $this->getJson(route('tickets.assistant.analyze', 999))->assertNotFound();

        $this->postJson(route('tickets.assistant.questions', 999), ['question' => '¿Qué pasó?'])
            ->assertNotFound();

        $this->postJson(route('tickets.assistant.questions', $this->makeTicket()), ['question' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('question');
    }

    private function geminiResponse(array|string $content)
    {
        $text = is_array($content) ? json_encode($content, JSON_UNESCAPED_UNICODE) : $content;

        return Http::response([
            'candidates' => [[
                'content' => ['parts' => [['text' => $text]]],
                'finishReason' => 'STOP',
            ]],
        ], 200);
    }

    private function makeTicket(): Ticket
    {
        return Ticket::query()->create([
            'title' => 'No puedo iniciar sesión',
            'description' => 'La aplicación muestra un error al acceder con mi cuenta.',
            'category' => 'Acceso',
            'requester_name' => 'Ana Pérez',
            'assigned_to' => 'Equipo de soporte',
            'status' => 'En Progreso',
            'priority' => 'Media',
        ]);
    }
}
