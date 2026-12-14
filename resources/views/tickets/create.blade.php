@extends('layouts.app')

@section('title', 'Crear ticket')

@section('content')
    <div class="mx-auto max-w-3xl">
        <a href="{{ route('tickets.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">← Volver a tickets</a>
        <div class="mb-6 mt-4">
            <h1 class="text-3xl font-bold tracking-tight text-slate-900">Crear ticket</h1>
            <p class="mt-2 text-sm text-slate-600">Completa los datos de la solicitud de soporte.</p>
        </div>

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
