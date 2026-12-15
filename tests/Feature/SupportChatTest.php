<?php

namespace Tests\Feature;

use App\Models\Chat\ChatMessage;
use App\Models\Chat\Conversation;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SupportChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_starting_a_conversation_saves_the_user_message_and_gemini_reply(): void
    {
        config(['services.gemini.api_key' => 'test-key']);
        Http::fake(['*' => $this->geminiResponse('Hola. Para ayudarte, indícame el mensaje de error que ves.')]);

        $this->withSession(['chat_owner_token' => 'owner-one'])
            ->post(route('chat.conversations.store'), ['message' => 'No puedo acceder a mi cuenta.'])
            ->assertRedirect();

        $conversation = Conversation::query()->firstOrFail();
        $this->assertSame(hash('sha256', 'owner-one'), $conversation->owner_token_hash);
        $this->assertSame('ai', $conversation->handling_mode);
        $this->assertDatabaseCount('chat_messages', 2);
        $this->assertDatabaseHas('chat_messages', [
            'conversation_id' => $conversation->id,
            'sender_type' => 'user',
            'body' => 'No puedo acceder a mi cuenta.',
        ]);
        $this->assertDatabaseHas('chat_messages', [
            'conversation_id' => $conversation->id,
            'sender_type' => 'ai',
            'sender_name' => 'Gemini',
        ]);

        Http::assertSent(fn ($request) => $request->hasHeader('x-goog-api-key', 'test-key')
            && str_contains($request['contents'][0]['parts'][0]['text'], 'No puedo acceder a mi cuenta.'));
    }

    public function test_user_messages_are_persisted_and_polling_returns_only_new_messages(): void
    {
        config(['services.gemini.api_key' => null]);
        $this->withSession(['chat_owner_token' => 'owner-one'])
            ->post(route('chat.conversations.store'), ['message' => 'Necesito ayuda.'])
            ->assertRedirect();

        $conversation = Conversation::query()->firstOrFail();
        $firstMessageId = ChatMessage::query()->value('id');

        $this->postJson(route('chat.conversations.messages.store', $conversation), ['message' => 'Agrego otro detalle.'])
            ->assertCreated()
            ->assertJsonPath('handling_mode', 'ai')
            ->assertJsonPath('messages.0.sender_type', 'user')
            ->assertJsonPath('ai_error', 'El servicio de IA no está configurado. Agrega GEMINI_API_KEY al entorno del servidor.');

        $this->assertDatabaseCount('chat_messages', 2);
        $this->getJson(route('chat.conversations.messages', [$conversation, 'after_id' => $firstMessageId]))
            ->assertOk()
            ->assertJsonCount(1, 'messages')
            ->assertJsonPath('messages.0.body', 'Agrego otro detalle.');
    }

    public function test_user_history_and_conversations_are_private_to_the_session_owner(): void
    {
        config(['services.gemini.api_key' => null]);
        $this->withSession(['chat_owner_token' => 'owner-one'])
            ->post(route('chat.conversations.store'), ['message' => 'Consulta privada.'])
            ->assertRedirect();

        $conversation = Conversation::query()->firstOrFail();
        $this->withSession(['chat_owner_token' => 'owner-one'])
            ->get(route('chat.index'))
            ->assertOk()
            ->assertSee('Consulta privada.');

        $this->withSession(['chat_owner_token' => 'owner-two'])
            ->get(route('chat.conversations.show', $conversation))
            ->assertNotFound();
        $this->withSession(['chat_owner_token' => 'owner-two'])
            ->postJson(route('chat.conversations.messages.store', $conversation), ['message' => 'Intento ajeno'])
            ->assertNotFound();
        $this->withSession(['chat_owner_token' => 'owner-two'])
            ->getJson(route('chat.conversations.messages', $conversation))
            ->assertNotFound();
    }

    public function test_agent_can_take_over_and_continue_without_automatic_ai_replies(): void
    {
        config(['services.gemini.api_key' => null]);
        config(['services.chat.agent_access_key' => 'agent-secret']);
        Http::fake();

        $this->withSession(['chat_owner_token' => 'owner-one'])
            ->post(route('chat.conversations.store'), ['message' => 'Mi acceso está bloqueado.'])
            ->assertRedirect();
        $conversation = Conversation::query()->firstOrFail();

        $this->post(route('chat.agent.login.store'), [
            'agent_name' => 'Camila',
            'access_key' => 'agent-secret',
        ])->assertRedirect(route('chat.agent.index'));

        $this->get(route('chat.agent.index'))
            ->assertOk()
            ->assertSee('Conversaciones activas')
            ->assertSee('Mi acceso está bloqueado.');

        $this->postJson(route('chat.agent.conversations.take-over', $conversation))
            ->assertOk()
            ->assertJsonPath('handling_mode', 'agent')
            ->assertJsonPath('agent_name', 'Camila');

        $this->getJson(route('chat.conversations.messages', [
            $conversation,
            'after_id' => ChatMessage::query()->min('id'),
        ]))
            ->assertOk()
            ->assertJsonPath('handling_mode', 'agent')
            ->assertJsonPath('agent_name', 'Camila');

        $this->postJson(route('chat.agent.conversations.messages.store', $conversation), ['message' => 'Estoy revisando el caso.'])
            ->assertCreated()
            ->assertJsonPath('message.sender_type', 'agent');

        $this->postJson(route('chat.conversations.messages.store', $conversation), ['message' => 'Gracias, agrego información.'])
            ->assertCreated()
            ->assertJsonPath('handling_mode', 'agent')
            ->assertJsonPath('messages.0.sender_type', 'user')
            ->assertJsonPath('messages.1', null);

        $this->assertSame('agent', $conversation->fresh()->handling_mode);
        $this->assertDatabaseHas('chat_messages', [
            'conversation_id' => $conversation->id,
            'sender_type' => 'agent',
            'sender_name' => 'Camila',
            'body' => 'Estoy revisando el caso.',
        ]);
        Http::assertNothingSent();
    }

    public function test_available_agent_is_assigned_and_prevents_automatic_gemini_replies(): void
    {
        config(['services.chat.agent_access_key' => 'agent-secret']);
        config(['services.gemini.api_key' => 'test-key']);
        Http::fake();

        $this->post(route('chat.agent.login.store'), [
            'agent_name' => 'Camila',
            'access_key' => 'agent-secret',
        ])->assertRedirect(route('chat.agent.index'));

        $this->withSession(['chat_owner_token' => 'owner-one'])
            ->post(route('chat.conversations.store'), ['message' => 'Necesito ayuda con mi acceso.'])
            ->assertRedirect();

        $conversation = Conversation::query()->firstOrFail();
        $this->assertSame('agent', $conversation->handling_mode);
        $this->assertSame('Camila', $conversation->agent_name);
        $this->assertDatabaseCount('chat_messages', 1);
        Http::assertNothingSent();

        $this->postJson(route('chat.conversations.messages.store', $conversation), ['message' => '¿Hay alguien disponible?'])
            ->assertCreated()
            ->assertJsonPath('handling_mode', 'agent')
            ->assertJsonPath('agent_name', 'Camila')
            ->assertJsonPath('messages.1', null);

        Http::assertNothingSent();
    }

    public function test_agent_heartbeat_keeps_presence_alive_while_the_panel_is_used(): void
    {
        config(['services.chat.agent_access_key' => 'agent-secret']);
        config(['services.gemini.api_key' => null]);
        Http::fake();

        $this->post(route('chat.agent.login.store'), [
            'agent_name' => 'Camila',
            'access_key' => 'agent-secret',
        ])->assertRedirect(route('chat.agent.index'));

        $this->get(route('chat.agent.index'))->assertOk();

        $this->travel(50)->seconds();
        $this->postJson(route('chat.agent.availability'))
            ->assertOk()
            ->assertJsonPath('available', true)
            ->assertJsonCount(0, 'conversations');

        $this->travel(50)->seconds();
        $this->withSession(['chat_owner_token' => 'owner-one'])
            ->post(route('chat.conversations.store'), ['message' => 'Hay un agente conectado.'])
            ->assertRedirect();

        $conversation = Conversation::query()->firstOrFail();
        $this->assertSame('agent', $conversation->handling_mode);
        $this->assertSame('Camila', $conversation->agent_name);

        $this->postJson(route('chat.agent.availability'))
            ->assertOk()
            ->assertJsonPath('conversations.0.id', $conversation->id)
            ->assertJsonPath('conversations.0.subject', 'Hay un agente conectado.')
            ->assertJsonPath('conversations.0.handling_mode', 'agent')
            ->assertJsonCount(1, 'conversations');

        $this->postJson(route('chat.agent.conversations.close', $conversation))->assertOk();
        $this->postJson(route('chat.agent.availability'))
            ->assertOk()
            ->assertJsonCount(0, 'conversations');
        Http::assertNothingSent();
    }

    public function test_expired_agent_presence_returns_conversation_to_gemini(): void
    {
        config(['services.chat.agent_access_key' => 'agent-secret']);
        config(['services.gemini.api_key' => null]);

        $this->post(route('chat.agent.login.store'), [
            'agent_name' => 'Camila',
            'access_key' => 'agent-secret',
        ])->assertRedirect(route('chat.agent.index'));

        $this->withSession(['chat_owner_token' => 'owner-one'])
            ->post(route('chat.conversations.store'), ['message' => 'No puedo acceder.'])
            ->assertRedirect();
        $conversation = Conversation::query()->firstOrFail();
        $this->assertSame('agent', $conversation->fresh()->handling_mode);

        $this->travel(61)->seconds();
        $this->getJson(route('chat.conversations.messages', $conversation))
            ->assertOk()
            ->assertJsonPath('handling_mode', 'ai')
            ->assertJsonPath('agent_name', null);
        $this->assertSame('ai', $conversation->fresh()->handling_mode);

        config(['services.gemini.api_key' => 'test-key']);
        Http::fake(['*' => $this->geminiResponse('Puedo ayudarte. Comparte el mensaje de error que aparece.')]);

        $this->postJson(route('chat.conversations.messages.store', $conversation), ['message' => 'Sigo necesitando ayuda.'])
            ->assertCreated()
            ->assertJsonPath('ai_error', null)
            ->assertJsonPath('handling_mode', 'ai')
            ->assertJsonPath('messages.1.sender_type', 'ai');

        $this->assertSame('ai', $conversation->fresh()->handling_mode);
        $this->assertDatabaseHas('chat_messages', [
            'conversation_id' => $conversation->id,
            'sender_type' => 'ai',
            'body' => 'Puedo ayudarte. Comparte el mensaje de error que aparece.',
        ]);
        Http::assertSent(fn ($request) => str_contains($request['contents'][0]['parts'][0]['text'], 'Sigo necesitando ayuda.'));
    }

    public function test_closing_conversation_preserves_history_and_blocks_new_messages(): void
    {
        config(['services.chat.agent_access_key' => 'agent-secret']);
        config(['services.gemini.api_key' => 'test-key']);
        Http::fake(['*' => $this->geminiResponse('Respuesta inicial de Gemini.')]);

        $this->withSession(['chat_owner_token' => 'owner-one'])
            ->post(route('chat.conversations.store'), ['message' => 'Necesito soporte.'])
            ->assertRedirect();
        $conversation = Conversation::query()->firstOrFail();

        $this->post(route('chat.agent.login.store'), [
            'agent_name' => 'Camila',
            'access_key' => 'agent-secret',
        ])->assertRedirect(route('chat.agent.index'));

        $this->postJson(route('chat.agent.conversations.take-over', $conversation))
            ->assertOk()
            ->assertJsonPath('handling_mode', 'agent');
        $this->postJson(route('chat.agent.conversations.messages.store', $conversation), ['message' => 'Respuesta del agente.'])
            ->assertCreated()
            ->assertJsonPath('message.sender_type', 'agent');

        $this->postJson(route('chat.agent.conversations.close', $conversation))
            ->assertOk()
            ->assertJsonPath('status', 'closed');

        $this->assertDatabaseHas('chat_conversations', [
            'id' => $conversation->id,
            'status' => 'closed',
        ]);
        $this->assertDatabaseCount('chat_messages', 3);

        $this->get(route('chat.conversations.show', $conversation))
            ->assertOk()
            ->assertSee('Esta conversación finalizó. El historial se conserva.')
            ->assertSee('Necesito soporte.')
            ->assertSee('Respuesta inicial de Gemini.')
            ->assertSee('Respuesta del agente.')
            ->assertDontSee('id="chat-message-form"', false);
        $this->getJson(route('chat.conversations.messages', $conversation))
            ->assertOk()
            ->assertJsonPath('status', 'closed');
        $this->get(route('chat.agent.index'))
            ->assertOk()
            ->assertDontSee('Necesito soporte.');
        $this->get(route('chat.agent.conversations.show', $conversation))
            ->assertOk()
            ->assertSee('Conversación finalizada')
            ->assertSee('Respuesta del agente.')
            ->assertDontSee('id="agent-chat-message-form"', false);

        $this->postJson(route('chat.conversations.messages.store', $conversation), ['message' => 'Mensaje posterior'])
            ->assertStatus(409)
            ->assertJsonPath('message', 'La conversación ya finalizó. Inicia otra para enviar un nuevo mensaje.');
        $this->postJson(route('chat.agent.conversations.messages.store', $conversation), ['message' => 'Respuesta posterior'])
            ->assertStatus(409);
        $this->postJson(route('chat.agent.conversations.take-over', $conversation))
            ->assertStatus(409);

        $this->assertDatabaseCount('chat_messages', 3);
        Http::assertSent(fn ($request) => str_contains($request['contents'][0]['parts'][0]['text'], 'Necesito soporte.'));
    }

    public function test_agent_suggestions_are_drafts_and_do_not_send_messages(): void
    {
        config(['services.gemini.api_key' => null]);
        config(['services.chat.agent_access_key' => 'agent-secret']);
        $this->withSession(['chat_owner_token' => 'owner-one'])
            ->post(route('chat.conversations.store'), ['message' => 'No carga el curso.'])
            ->assertRedirect();
        $conversation = Conversation::query()->firstOrFail();
        $this->post(route('chat.agent.login.store'), ['agent_name' => 'Luis', 'access_key' => 'agent-secret'])
            ->assertRedirect();
        config(['services.gemini.api_key' => 'test-key']);
        Http::fake(['*' => $this->geminiResponse('Lamento el inconveniente. ¿Podrías compartir el curso afectado?')]);
        $before = ChatMessage::query()->count();

        $this->postJson(route('chat.agent.conversations.suggestion', $conversation))
            ->assertOk()
            ->assertJsonPath('provider', 'Gemini')
            ->assertJsonPath('suggestion', 'Lamento el inconveniente. ¿Podrías compartir el curso afectado?');

        $this->assertSame($before, ChatMessage::query()->count());
        Http::assertSent(fn ($request) => str_contains($request['contents'][0]['parts'][0]['text'], 'No carga el curso.'));
    }

    public function test_missing_gemini_key_and_provider_failures_are_clear_and_keep_user_messages(): void
    {
        config(['services.gemini.api_key' => null]);
        $this->withSession(['chat_owner_token' => 'owner-one'])
            ->post(route('chat.conversations.store'), ['message' => 'Necesito soporte.'])
            ->assertRedirect();

        $conversation = Conversation::query()->firstOrFail();
        $this->get(route('chat.conversations.show', $conversation))
            ->assertOk()
            ->assertSee('Tu mensaje quedó guardado', false)
            ->assertSee('GEMINI_API_KEY');
        $this->assertDatabaseCount('chat_messages', 1);

        config(['services.gemini.api_key' => 'test-key']);
        Http::fake(['*' => Http::response(['error' => ['message' => 'quota']], 429)]);
        $this->postJson(route('chat.conversations.messages.store', $conversation), ['message' => 'Sigo esperando ayuda.'])
            ->assertCreated()
            ->assertJsonPath('ai_error', 'Gemini alcanzó el límite de uso disponible. Espera un momento o revisa la cuota del proyecto.');
        $this->assertDatabaseHas('chat_messages', ['body' => 'Sigo esperando ayuda.', 'sender_type' => 'user']);
    }

    public function test_gemini_connection_error_keeps_the_message_and_reports_unavailable_service(): void
    {
        config(['services.gemini.api_key' => 'test-key']);
        Http::fake(fn () => throw new ConnectionException('offline'));

        $this->withSession(['chat_owner_token' => 'owner-one'])
            ->post(route('chat.conversations.store'), ['message' => 'El sistema no abre.'])
            ->assertRedirect();

        $conversation = Conversation::query()->firstOrFail();
        $this->get(route('chat.conversations.show', $conversation))
            ->assertOk()
            ->assertSee('No se pudo conectar con Gemini.')
            ->assertSee('El sistema no abre.');
        $this->assertDatabaseCount('chat_messages', 1);
    }

    public function test_agent_panel_requires_access_and_chat_input_is_validated(): void
    {
        $this->get(route('chat.agent.index'))->assertRedirect(route('chat.agent.login'));
        $this->post(route('chat.conversations.store'), ['message' => ''])->assertSessionHasErrors('message');

        config(['services.gemini.api_key' => null]);
        $this->withSession(['chat_owner_token' => 'owner-one'])
            ->post(route('chat.conversations.store'), ['message' => 'Consulta válida'])
            ->assertRedirect();
        $conversation = Conversation::query()->firstOrFail();

        $this->postJson(route('chat.conversations.messages.store', $conversation), ['message' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('message');
    }

    public function test_chat_timestamps_are_stored_in_utc_and_displayed_in_bogota(): void
    {
        config(['services.gemini.api_key' => 'test-key']);
        Http::fake(['*' => $this->geminiResponse('Recibido.')]);
        $this->travelTo(CarbonImmutable::parse('2026-05-10 09:25:00', 'America/Bogota'));

        $this->withSession(['chat_owner_token' => 'owner-one'])
            ->post(route('chat.conversations.store'), ['message' => 'Necesito ayuda con el horario.'])
            ->assertRedirect();

        $conversation = Conversation::query()->firstOrFail();
        $message = ChatMessage::query()->firstOrFail();

        $this->assertSame('2026-05-10 14:25:00', DB::table('chat_messages')->value('created_at'));
        $this->assertSame('2026-05-10 14:25:00', DB::table('chat_conversations')->value('last_message_at'));
        $this->assertSame('2026-05-10 09:25:00', $message->created_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-05-10 09:25:00', $conversation->last_message_at->format('Y-m-d H:i:s'));

        $this->withSession(['chat_owner_token' => 'owner-one'])
            ->get(route('chat.conversations.show', $conversation))
            ->assertOk()
            ->assertSee('09:25');

        $this->withSession(['chat_owner_token' => 'owner-one'])
            ->getJson(route('chat.conversations.messages', $conversation))
            ->assertOk()
            ->assertJsonPath('messages.0.created_at', '2026-05-10T09:25:00-05:00');

        Http::assertSent(fn ($request) => str_contains($request['contents'][0]['parts'][0]['text'], 'hora Colombia America/Bogota: 10/05/2026 09:25'));
    }

    private function geminiResponse(string $text)
    {
        return Http::response([
            'candidates' => [[
                'content' => ['parts' => [['text' => $text]]],
                'finishReason' => 'STOP',
            ]],
        ], 200);
    }
}
