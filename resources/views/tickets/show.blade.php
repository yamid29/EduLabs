@extends('layouts.app')

@section('title', 'Ticket #' . $ticket->id)

@section('content')
    <div class="mx-auto max-w-4xl">
        <a href="{{ route('tickets.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">← Volver a tickets</a>

        <div class="mb-6 mt-4 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="text-sm font-semibold uppercase tracking-wider text-indigo-600">Ticket #{{ $ticket->id }}</p>
                <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-900">{{ $ticket->title }}</h1>
                <p class="mt-2 text-sm text-slate-600">Creado el {{ $ticket->created_at?->format('d/m/Y H:i') }}</p>
            </div>
            <a href="{{ route('tickets.edit', $ticket) }}" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-200">
                Editar ticket
            </a>
        </div>

        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            <dl class="grid grid-cols-1 gap-x-8 gap-y-6 sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Categoría</dt>
                    <dd class="mt-1.5 text-sm font-medium text-slate-900">{{ $ticket->category }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Solicitante</dt>
                    <dd class="mt-1.5 text-sm font-medium text-slate-900">{{ $ticket->requester_name }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Responsable</dt>
                    <dd class="mt-1.5 text-sm font-medium text-slate-900">{{ $ticket->assigned_to ?: 'Sin asignar' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Prioridad</dt>
                    <dd class="mt-1.5 text-sm font-medium text-slate-900">{{ $ticket->priority }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Estado</dt>
                    <dd class="mt-1.5 text-sm font-medium text-slate-900">{{ $ticket->status }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Descripción</dt>
                    <dd class="mt-2 whitespace-pre-wrap text-sm leading-6 text-slate-700">{{ $ticket->description }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Última actualización</dt>
                    <dd class="mt-1.5 text-sm font-medium text-slate-900">{{ $ticket->updated_at?->format('d/m/Y H:i') }}</dd>
                </div>
            </dl>
        </section>

        <section id="ticket-assistant-detail" class="mt-6 rounded-xl border border-indigo-200 bg-indigo-50 p-5 shadow-sm sm:p-7"
            data-analysis-url="{{ route('tickets.assistant.analyze', $ticket) }}"
            data-question-url="{{ route('tickets.assistant.questions', $ticket) }}">
            <h2 class="text-lg font-semibold text-slate-900">Asistencia para gestionar el ticket</h2>
            <p class="mt-1 text-sm text-slate-600">El análisis y las respuestas se generan con Gemini en el servidor. El servicio requiere GEMINI_API_KEY configurada.</p>
            <p id="ticket-assistant-detail-status" class="mt-2 text-sm text-slate-600" role="status">Consultando Gemini…</p>
            <div id="ticket-assistant-analysis" class="mt-4 text-sm text-slate-700" aria-live="polite"></div>
            <p id="ticket-assistant-detail-error" class="mt-3 hidden text-sm text-red-700" role="alert"></p>

            <form id="ticket-assistant-question-form" class="mt-6 border-t border-indigo-200 pt-5">
                <label for="ticket-assistant-question" class="mb-1.5 block text-sm font-medium text-slate-700">Pregunta sobre este ticket</label>
                <div class="flex flex-col gap-2 sm:flex-row">
                    <input id="ticket-assistant-question" name="question" type="text" maxlength="1000" required
                        class="min-w-0 flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-100"
                        placeholder="Por ejemplo: ¿Cuál es su estado actual?">
                    <button id="ticket-assistant-ask" type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Consultar</button>
                </div>
                <p id="ticket-assistant-answer" class="mt-3 hidden rounded-lg bg-white p-3 text-sm text-slate-700" aria-live="polite"></p>
            </form>
        </section>

        <section class="mt-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            <h2 class="text-lg font-semibold text-slate-900">Historial de estados</h2>
            @if ($ticket->statusHistories->isEmpty())
                <p class="mt-3 text-sm text-slate-600">Este ticket todavía no tiene cambios de estado registrados.</p>
            @else
                <ol class="mt-4 divide-y divide-slate-100">
                    @foreach ($ticket->statusHistories as $history)
                        <li class="flex flex-col gap-1 py-3 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between">
                            <p class="text-sm font-medium text-slate-800">
                                {{ $history->previous_status }} <span class="px-1 text-slate-400">→</span> {{ $history->new_status }}
                            </p>
                            <time datetime="{{ $history->changed_at->toIso8601String() }}" class="text-xs text-slate-500">
                                {{ $history->changed_at->format('d/m/Y H:i:s') }}
                            </time>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>

        <div class="mt-5 flex justify-end">
            @if ($ticket->status === 'Cerrado')
                <form method="POST" action="{{ route('tickets.destroy', $ticket) }}" onsubmit="return confirm('¿Seguro que deseas eliminar este ticket?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-lg px-4 py-2.5 text-sm font-semibold text-red-600 transition hover:bg-red-50">Eliminar ticket</button>
                </form>
            @endif
        </div>
    </div>
@endsection
