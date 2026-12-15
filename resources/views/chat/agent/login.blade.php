@extends('layouts.app')

@section('title', 'Acceso del agente')

@section('content')
    <div class="mx-auto max-w-md">
        <h1 class="text-3xl font-bold tracking-tight text-slate-900">Acceso del agente</h1>
        <p class="mt-2 text-sm text-slate-600">Ingresa la clave compartida configurada para el equipo de soporte.</p>
        <section class="mt-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            <form method="POST" action="{{ route('chat.agent.login.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="agent_name" class="mb-1.5 block text-sm font-medium text-slate-700">Nombre visible</label>
                    <input id="agent_name" name="agent_name" value="{{ old('agent_name') }}" maxlength="100" required class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-100">
                    @error('agent_name')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="access_key" class="mb-1.5 block text-sm font-medium text-slate-700">Clave de acceso</label>
                    <input id="access_key" name="access_key" type="password" maxlength="255" required autocomplete="current-password" class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-100">
                    @error('access_key')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Entrar al panel</button>
            </form>
        </section>
    </div>
@endsection
