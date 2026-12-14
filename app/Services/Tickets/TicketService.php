<?php

namespace App\Services\Tickets;

use App\Models\Ticket;
use App\Repositories\Tickets\TicketRepository;
use Illuminate\Database\Eloquent\Collection;

class TicketService
{
    public function __construct(private readonly TicketRepository $ticketRepository)
    {
    }

    public function getAll(): Collection
    {
        return $this->ticketRepository->getAll();
    }

    public function findById(int $id): ?Ticket
    {
        return $this->ticketRepository->findById($id);
    }

    public function create(array $data): Ticket
    {
        return $this->ticketRepository->create($data);
    }

    public function update(int $id, array $data): ?Ticket
    {
        return $this->ticketRepository->update($id, $data);
    }

    public function delete(int $id): bool
    {
        return $this->ticketRepository->delete($id);
    }
}
