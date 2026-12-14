@extends('layouts.app')

@section('title', 'Editar ticket')

@section('content')
    <div class="mx-auto max-w-3xl">
        <a href="{{ route('tickets.show', $ticket) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">← Volver al detalle</a>
        <div class="mb-6 mt-4">
            <p class="text-sm font-semibold uppercase tracking-wider text-indigo-600">Ticket #{{ $ticket->id }}</p>
            <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-900">Editar ticket</h1>
            <p class="mt-2 text-sm text-slate-600">Actualiza la información de esta solicitud.</p>
        </div>

        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            @include('tickets._form', [
                'ticket' => $ticket,
                'action' => route('tickets.update', $ticket),
                'method' => 'PUT',
                'cancelUrl' => route('tickets.show', $ticket),
                'submitLabel' => 'Guardar cambios',
            ])
        </section>
    </div>
@endsection
