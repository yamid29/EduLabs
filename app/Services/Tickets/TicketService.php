<?php

namespace App\Services\Tickets;

use App\Models\Ticket;
use App\Repositories\Tickets\TicketRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Validation\ValidationException;

class TicketService
{
    private const NEXT_STATUS = [
        'Abierto' => 'En Progreso',
        'En Progreso' => 'Resuelto',
        'Resuelto' => 'Cerrado',
    ];

    public function __construct(private readonly TicketRepository $ticketRepository)
    {
    }

    public function getAll(array $filters = []): Collection
    {
        return $this->ticketRepository->getAll($filters);
    }

    public function getCategories(): SupportCollection
    {
        return $this->ticketRepository->getCategories();
    }

    public function findById(int $id): ?Ticket
    {
        return $this->ticketRepository->findById($id);
    }

    public function findByIdWithStatusHistory(int $id): ?Ticket
    {
        return $this->ticketRepository->findByIdWithStatusHistory($id);
    }

    public function create(array $data): Ticket
    {
        $data['status'] = 'Abierto';

        return $this->ticketRepository->create($data);
    }

    public function update(int $id, array $data): ?Ticket
    {
        $ticket = $this->ticketRepository->findById($id);

        if ($ticket === null) {
            return null;
        }

        if (isset($data['status']) && $data['status'] !== $ticket->status) {
            $nextStatus = self::NEXT_STATUS[$ticket->status] ?? null;

            if ($data['status'] !== $nextStatus) {
                throw ValidationException::withMessages([
                    'status' => 'El estado solo puede avanzar en este orden: Abierto → En Progreso → Resuelto → Cerrado.',
                ]);
            }
        }

        return $this->ticketRepository->update($id, $data);
    }

    public function getAvailableStatuses(string $currentStatus): array
    {
        return array_values(array_filter([
            $currentStatus,
            self::NEXT_STATUS[$currentStatus] ?? null,
        ]));
    }

    public function delete(int $id): bool
    {
        return $this->ticketRepository->delete($id);
    }
}
