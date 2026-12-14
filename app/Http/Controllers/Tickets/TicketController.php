<?php

namespace App\Http\Controllers\Tickets;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTicketRequest;
use App\Http\Requests\TicketFilterRequest;
use App\Http\Requests\UpdateTicketRequest;
use App\Services\Tickets\TicketService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class TicketController extends Controller
{
    public function __construct(private readonly TicketService $ticketService)
    {
    }

    /**
     * Display a listing of the resource.
     */
    public function index(TicketFilterRequest $request): View
    {
        $filters = $request->validated();

        return view('tickets.index', [
            'tickets' => $this->ticketService->getAll($filters),
            'categories' => $this->ticketService->getCategories(),
            'filters' => $filters,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('tickets.create', [
            'ticket' => null,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreTicketRequest $request): RedirectResponse
    {
        $ticket = $this->ticketService->create($request->validated());

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('success', 'El ticket se creó correctamente.');
    }

    /**
     * Display the specified resource.
     */
    public function show(int $id): View
    {
        $ticket = $this->ticketService->findByIdWithStatusHistory($id);

        abort_if($ticket === null, 404);

        return view('tickets.show', [
            'ticket' => $ticket,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(int $id): View
    {
        $ticket = $this->ticketService->findById($id);

        abort_if($ticket === null, 404);

        return view('tickets.edit', [
            'ticket' => $ticket,
            'availableStatuses' => $this->ticketService->getAvailableStatuses($ticket->status),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateTicketRequest $request, int $id): RedirectResponse
    {
        $ticket = $this->ticketService->update($id, $request->validated());

        abort_if($ticket === null, 404);

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('success', 'El ticket se actualizó correctamente.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(int $id): RedirectResponse
    {
        $ticket = $this->ticketService->findById($id);

        abort_if($ticket === null, 404);

        if ($ticket->status !== 'Cerrado') {
            return redirect()
                ->route('tickets.index')
                ->with('error', 'Solo se pueden eliminar tickets cerrados.');
        }

        abort_unless($this->ticketService->delete($id), 404);

        return redirect()
            ->route('tickets.index')
            ->with('success', 'El ticket se eliminó correctamente.');
    }
}
