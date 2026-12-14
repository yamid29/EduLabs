<?php

namespace App\Repositories\Tickets;

use App\Models\Ticket;
use Illuminate\Database\Eloquent\Collection;

class TicketRepository
{
    public function __construct(private readonly Ticket $ticket)
    {
    }

    /**
     * Get all tickets, ordered from newest to oldest.
     *
     * @return Collection<int, Ticket>
     */
    public function getAll(): Collection
    {
        return $this->ticket->newQuery()->latest()->get();
    }

    public function findById(int $id): ?Ticket
    {
        return $this->ticket->newQuery()->find($id);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Ticket
    {
        return $this->ticket->newQuery()->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $id, array $data): ?Ticket
    {
        $ticket = $this->findById($id);

        if ($ticket === null) {
            return null;
        }

        $ticket->update($data);

        return $ticket;
    }

    public function delete(int $id): bool
    {
        $ticket = $this->findById($id);

        return $ticket !== null && $ticket->delete();
    }
}