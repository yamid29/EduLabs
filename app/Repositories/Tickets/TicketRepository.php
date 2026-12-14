<?php

namespace App\Repositories\Tickets;

use App\Models\Ticket;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;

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
    public function getAll(array $filters = []): Collection
    {
        $query = $this->ticket->newQuery();

        if (isset($filters['status']) && $filters['status'] !== '') {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['category']) && $filters['category'] !== '') {
            $query->where('category', $filters['category']);
        }

        return $query->latest()->get();
    }

    public function getCategories(): SupportCollection
    {
        return $this->ticket->newQuery()
            ->select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');
    }

    public function findById(int $id): ?Ticket
    {
        return $this->ticket->newQuery()->find($id);
    }

    public function findByIdWithStatusHistory(int $id): ?Ticket
    {
        return $this->ticket->newQuery()
            ->with('statusHistories')
            ->find($id);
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
        return DB::transaction(function () use ($id, $data): ?Ticket {
            $ticket = $this->findById($id);

            if ($ticket === null) {
                return null;
            }

            $previousStatus = $ticket->status;
            $ticket->update($data);

            if ($ticket->wasChanged('status')) {
                $ticket->statusHistories()->create([
                    'previous_status' => $previousStatus,
                    'new_status' => $ticket->status,
                    'changed_at' => now(),
                ]);
            }

            return $ticket;
        });
    }

    public function delete(int $id): bool
    {
        $ticket = $this->findById($id);

        return $ticket !== null && $ticket->delete();
    }
}
