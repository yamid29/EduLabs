@extends('layouts.app')

@section('title', 'Tickets')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm font-semibold uppercase tracking-wider text-indigo-600">Mesa de ayuda</p>
            <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-900">Tickets de soporte</h1>
            <p class="mt-2 text-sm text-slate-600">Consulta y gestiona las solicitudes de soporte.</p>
        </div>
        <a href="{{ route('tickets.create') }}" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-200">
            Crear ticket
        </a>
    </div>

    <form method="GET" action="{{ route('tickets.index') }}" class="mb-6 grid grid-cols-1 gap-4 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-[1fr_1fr_auto_auto] sm:items-end">
        <div>
            <label for="status" class="mb-1.5 block text-sm font-medium text-slate-700">Estado</label>
            <select id="status" name="status" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                <option value="">Todos los estados</option>
                @foreach (['Abierto', 'En Progreso', 'Resuelto', 'Cerrado'] as $status)
                    <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $status }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="category" class="mb-1.5 block text-sm font-medium text-slate-700">Categoría</label>
            <select id="category" name="category" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                <option value="">Todas las categorías</option>
                @foreach ($categories as $category)
                    <option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>{{ $category }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-200">
            Filtrar
        </button>
        @if (filled($filters['status'] ?? null) || filled($filters['category'] ?? null))
            <a href="{{ route('tickets.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                Limpiar
            </a>
        @endif
    </form>

    @if (session('error'))
        <div role="alert" class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-800">
            {{ session('error') }}
        </div>
    @endif

    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        @if ($tickets->isEmpty())
            <div class="px-6 py-16 text-center">
                @if (filled($filters['status'] ?? null) || filled($filters['category'] ?? null))
                    <h2 class="text-lg font-semibold text-slate-900">No hay tickets con esos filtros</h2>
                    <p class="mt-2 text-sm text-slate-600">Prueba con otro estado o categoría, o limpia los filtros.</p>
                    <a href="{{ route('tickets.index') }}" class="mt-5 inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                        Limpiar filtros
                    </a>
                @else
                    <h2 class="text-lg font-semibold text-slate-900">Aún no hay tickets</h2>
                    <p class="mt-2 text-sm text-slate-600">Cuando registres una solicitud, aparecerá aquí.</p>
                    <a href="{{ route('tickets.create') }}" class="mt-5 inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700">
                        Crear el primer ticket
                    </a>
                @endif
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Título</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Categoría</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Solicitante</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Responsable</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Prioridad</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Estado</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($tickets as $ticket)
                            <tr class="transition hover:bg-slate-50">
                                <td class="whitespace-nowrap px-5 py-4 font-semibold text-slate-900">
                                    <a href="{{ route('tickets.show', $ticket) }}" class="hover:text-indigo-600">{{ $ticket->title }}</a>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ $ticket->category }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ $ticket->requester_name }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ $ticket->assigned_to ?: 'Sin asignar' }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ $ticket->priority }}</td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">{{ $ticket->status }}</span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <a href="{{ route('tickets.show', $ticket) }}" class="font-medium text-indigo-600 hover:text-indigo-800">Ver</a>
                                        <a href="{{ route('tickets.edit', $ticket) }}" class="font-medium text-slate-600 hover:text-slate-900">Editar</a>
                                        @if ($ticket->status === 'Cerrado')
                                            <form method="POST" action="{{ route('tickets.destroy', $ticket) }}" onsubmit="return confirm('¿Seguro que deseas eliminar este ticket?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="font-medium text-red-600 hover:text-red-800">Eliminar</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
