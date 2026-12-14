@extends('layouts.app')

@section('title', 'Crear ticket')

@section('content')
    <div class="mx-auto max-w-3xl">
        <a href="{{ route('tickets.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">← Volver a tickets</a>
        <div class="mb-6 mt-4">
            <h1 class="text-3xl font-bold tracking-tight text-slate-900">Crear ticket</h1>
            <p class="mt-2 text-sm text-slate-600">Completa los datos de la solicitud de soporte.</p>
        </div>

        <section id="ticket-assistant-create" class="mb-6 rounded-xl border border-indigo-200 bg-indigo-50 p-5 sm:p-6"
            data-endpoint="{{ route('tickets.assistant.suggestions') }}">
            <h2 class="text-lg font-semibold text-slate-900">Asistencia para redactar el ticket</h2>
            <p class="mt-1 text-sm text-slate-600">Las sugerencias se generan con Gemini en el servidor. El servicio requiere GEMINI_API_KEY configurada.</p>
            <p id="ticket-assistant-create-status" class="mt-2 text-sm text-slate-600" role="status">Listo para consultar Gemini.</p>
            <button id="ticket-assistant-suggest" type="button" class="mt-4 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                Generar sugerencias
            </button>
            <p id="ticket-assistant-create-error" class="mt-3 hidden text-sm text-red-700" role="alert"></p>
            <div id="ticket-assistant-suggestions" class="mt-4 hidden rounded-lg bg-white p-4 text-sm text-slate-700" aria-live="polite">
                <p><span class="font-semibold">Categoría sugerida:</span> <span id="ticket-assistant-category"></span></p>
                <p class="mt-1"><span class="font-semibold">Prioridad sugerida:</span> <span id="ticket-assistant-priority"></span></p>
                <p class="mt-3 font-semibold">Título mejorado</p>
                <p id="ticket-assistant-title" class="mt-1"></p>
                <p class="mt-3 font-semibold">Descripción mejorada</p>
                <p id="ticket-assistant-description" class="mt-1 whitespace-pre-wrap"></p>
                <div class="mt-4 flex flex-wrap gap-2">
                    <button id="ticket-assistant-apply" type="button" class="rounded-lg bg-emerald-600 px-3 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Aplicar sugerencias</button>
                    <button id="ticket-assistant-ignore" type="button" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Ignorar</button>
                </div>
            </div>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            @include('tickets._form', [
                'ticket' => $ticket,
                'action' => route('tickets.store'),
                'method' => 'POST',
                'cancelUrl' => route('tickets.index'),
                'submitLabel' => 'Guardar ticket',
            ])
        </section>
    </div>
@endsection
