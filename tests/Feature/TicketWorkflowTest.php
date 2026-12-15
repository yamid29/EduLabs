<?php

namespace Tests\Feature;

use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.chat.agent_access_key' => 'test-agent-key']);

        $this->post(route('chat.agent.login.store'), [
            'agent_name' => 'Agente de pruebas',
            'access_key' => 'test-agent-key',
        ])->assertRedirect(route('chat.agent.index'));
    }

    public function test_ticket_list_can_filter_by_status_and_category(): void
    {
        Ticket::query()->create($this->ticketData([
            'title' => 'Coincidente',
            'category' => 'Acceso',
            'status' => 'En Progreso',
        ]));
        Ticket::query()->create($this->ticketData([
            'title' => 'Otro estado',
            'category' => 'Acceso',
            'status' => 'Abierto',
        ]));
        Ticket::query()->create($this->ticketData([
            'title' => 'Otra categoría',
            'category' => 'Red',
            'status' => 'En Progreso',
        ]));

        $this->get(route('tickets.index', [
            'status' => 'En Progreso',
            'category' => 'Acceso',
        ]))
            ->assertOk()
            ->assertSee('Coincidente')
            ->assertDontSee('Otro estado')
            ->assertDontSee('Otra categoría')
            ->assertSee('value="En Progreso" selected', false)
            ->assertSee('value="Acceso" selected', false);

        $this->get(route('tickets.index', [
            'status' => 'Cerrado',
            'category' => 'Acceso',
        ]))
            ->assertOk()
            ->assertSee('No hay tickets con esos filtros');
    }

    public function test_ticket_status_must_advance_sequentially_and_changes_are_recorded(): void
    {
        $this->get(route('tickets.create'))
            ->assertOk()
            ->assertDontSee('name="status"', false);

        $this->post(route('tickets.store'), $this->ticketData([
            'status' => 'Cerrado',
        ]))->assertRedirect();

        $ticket = Ticket::query()->latest('id')->firstOrFail();
        $this->assertSame('Abierto', $ticket->status);
        $this->assertDatabaseCount('ticket_status_histories', 0);

        $this->put(route('tickets.update', $ticket), $this->ticketData([
            'status' => 'Resuelto',
        ]))->assertSessionHasErrors('status');

        $this->assertSame('Abierto', $ticket->fresh()->status);
        $this->assertDatabaseCount('ticket_status_histories', 0);

        $this->put(route('tickets.update', $ticket), $this->ticketData([
            'status' => 'Abierto',
        ]))->assertRedirect(route('tickets.show', $ticket));

        $this->assertDatabaseCount('ticket_status_histories', 0);

        $this->put(route('tickets.update', $ticket), $this->ticketData([
            'status' => 'En Progreso',
        ]))->assertRedirect(route('tickets.show', $ticket));

        $this->put(route('tickets.update', $ticket), $this->ticketData([
            'status' => 'Abierto',
        ]))->assertSessionHasErrors('status');

        $this->assertSame('En Progreso', $ticket->fresh()->status);
        $this->assertDatabaseCount('ticket_status_histories', 1);

        $this->put(route('tickets.update', $ticket), $this->ticketData([
            'status' => 'Resuelto',
        ]))->assertRedirect(route('tickets.show', $ticket));

        $this->put(route('tickets.update', $ticket), $this->ticketData([
            'status' => 'Cerrado',
        ]))->assertRedirect(route('tickets.show', $ticket));

        $this->assertDatabaseCount('ticket_status_histories', 3);
        $this->assertDatabaseHas('ticket_status_histories', [
            'ticket_id' => $ticket->id,
            'previous_status' => 'Abierto',
            'new_status' => 'En Progreso',
        ]);
        $this->assertSame(
            ['Cerrado', 'Resuelto', 'En Progreso'],
            $ticket->fresh()->statusHistories->pluck('new_status')->all(),
        );

        $this->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Historial de estados')
            ->assertSee('Abierto')
            ->assertSee('Cerrado');
    }

    public function test_only_closed_tickets_can_be_deleted(): void
    {
        $open = Ticket::query()->create($this->ticketData([
            'title' => 'Ticket abierto',
            'status' => 'Abierto',
        ]));

        $this->get(route('tickets.index'))
            ->assertDontSee('<form method="POST" action="'.route('tickets.destroy', $open).'"', false);
        $this->get(route('tickets.show', $open))
            ->assertDontSee('Eliminar ticket');

        $this->from(route('tickets.index'))
            ->delete(route('tickets.destroy', $open))
            ->assertRedirect(route('tickets.index'))
            ->assertSessionHas('error', 'Solo se pueden eliminar tickets cerrados.');

        $this->assertDatabaseHas('tickets', ['id' => $open->id]);

        foreach (['En Progreso', 'Resuelto', 'Cerrado'] as $status) {
            $this->put(route('tickets.update', $open), $this->ticketData([
                'status' => $status,
            ]))->assertRedirect(route('tickets.show', $open));
        }

        $closed = $open->fresh();
        $deleteForm = '<form method="POST" action="'.route('tickets.destroy', $closed).'"';

        $this->get(route('tickets.index'))
            ->assertSee($deleteForm, false)
            ->assertSee("return confirm('¿Seguro que deseas eliminar este ticket?');", false);
        $this->get(route('tickets.show', $closed))
            ->assertSee('Eliminar ticket')
            ->assertSee("return confirm('¿Seguro que deseas eliminar este ticket?');", false);

        $this->assertDatabaseCount('ticket_status_histories', 3);

        $this->delete(route('tickets.destroy', $closed))
            ->assertRedirect(route('tickets.index'))
            ->assertSessionHas('success', 'El ticket se eliminó correctamente.');

        $this->assertDatabaseMissing('tickets', ['id' => $closed->id]);
        $this->assertDatabaseMissing('ticket_status_histories', ['ticket_id' => $closed->id]);
    }

    private function ticketData(array $overrides = []): array
    {
        return array_merge([
            'title' => 'No funciona el acceso',
            'description' => 'La aplicación muestra un error al iniciar sesión.',
            'category' => 'Acceso',
            'requester_name' => 'Ana Pérez',
            'assigned_to' => 'Equipo de soporte',
            'priority' => 'Media',
        ], $overrides);
    }
}
