<?php

namespace Tests\Feature;

use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_ticket_and_assistant_routes(): void
    {
        $ticket = $this->makeTicket();
        $login = route('chat.agent.login');

        $this->get(route('tickets.index'))->assertRedirect($login);
        $this->get(route('tickets.create'))->assertRedirect($login);
        $this->get(route('tickets.show', $ticket))->assertRedirect($login);
        $this->get(route('tickets.edit', $ticket))->assertRedirect($login);
        $this->post(route('tickets.store'), $this->ticketData())->assertRedirect($login);
        $this->put(route('tickets.update', $ticket), ['title' => 'Cambio no autorizado'])->assertRedirect($login);
        $this->delete(route('tickets.destroy', $ticket))->assertRedirect($login);

        $this->postJson(route('tickets.assistant.suggestions'), [
            'title' => 'Error de acceso',
            'description' => 'No puedo iniciar sesión.',
        ])->assertRedirect($login);
        $this->getJson(route('tickets.assistant.analyze', $ticket))->assertRedirect($login);
        $this->postJson(route('tickets.assistant.questions', $ticket), [
            'question' => '¿Qué debería revisar?',
        ])->assertRedirect($login);

        $this->assertDatabaseCount('tickets', 1);
        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'title' => 'Ticket de prueba',
        ]);
    }

    public function test_agent_login_returns_to_the_requested_ticket_creation_form(): void
    {
        config(['services.chat.agent_access_key' => 'test-agent-key']);

        $this->get(route('tickets.create'))
            ->assertRedirect(route('chat.agent.login'));

        $this->post(route('chat.agent.login.store'), [
            'agent_name' => 'Agente de pruebas',
            'access_key' => 'test-agent-key',
        ])->assertRedirect(route('tickets.create'));

        $this->get(route('tickets.create'))
            ->assertOk()
            ->assertSee('name="title"', false)
            ->assertSee('name="description"', false)
            ->assertSee('name="category"', false)
            ->assertSee('name="assigned_to"', false)
            ->assertSee('name="requester_name"', false);
    }
    public function test_public_chat_remains_available_without_agent_login(): void
    {
        $this->get(route('chat.index'))->assertOk();
        $this->get(route('chat.create'))->assertOk();
    }

    public function test_agent_login_grants_ticket_and_assistant_access(): void
    {
        config([
            'services.chat.agent_access_key' => 'test-agent-key',
            'services.gemini.api_key' => null,
        ]);
        $ticket = $this->makeTicket();

        $this->post(route('chat.agent.login.store'), [
            'agent_name' => 'Agente de pruebas',
            'access_key' => 'test-agent-key',
        ])->assertRedirect(route('chat.agent.index'));

        $this->get(route('tickets.index'))->assertOk();
        $this->get(route('tickets.create'))->assertOk();
        $this->get(route('tickets.show', $ticket))->assertOk();
        $this->get(route('tickets.edit', $ticket))->assertOk();

        $this->postJson(route('tickets.assistant.suggestions'), [
            'title' => 'Error de acceso',
            'description' => 'No puedo iniciar sesión.',
        ])->assertStatus(503)->assertJsonPath('code', 'missing_api_key');

        $this->getJson(route('tickets.assistant.analyze', $ticket))
            ->assertStatus(503)
            ->assertJsonPath('code', 'missing_api_key');

        $this->postJson(route('tickets.assistant.questions', $ticket), [
            'question' => '¿Qué debería revisar?',
        ])->assertStatus(503)->assertJsonPath('code', 'missing_api_key');
    }

    private function makeTicket(): Ticket
    {
        return Ticket::query()->create($this->ticketData());
    }

    private function ticketData(): array
    {
        return [
            'title' => 'Ticket de prueba',
            'description' => 'Descripción del ticket de prueba.',
            'category' => 'Acceso',
            'requester_name' => 'Persona solicitante',
            'assigned_to' => null,
            'status' => 'Abierto',
            'priority' => 'Media',
        ];
    }
}
