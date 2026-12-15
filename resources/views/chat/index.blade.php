@extends('layouts.app')

@section('title', 'Chat de soporte')

@section('content')
    <div class="mx-auto max-w-4xl">
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-slate-900">Chat de soporte</h1>
                <p class="mt-2 text-sm text-slate-600">Inicia una conversación o consulta tu historial desde este navegador.</p>
            </div>
            <a href="{{ route('chat.create') }}" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Iniciar conversación</a>
        </div>

        @if ($conversations->isEmpty())
            <section class="rounded-xl border border-slate-200 bg-white p-8 text-center shadow-sm">
                <h2 class="font-semibold text-slate-900">Todavía no tienes conversaciones</h2>
                <p class="mt-2 text-sm text-slate-600">Cuando necesites ayuda, inicia un chat con soporte.</p>
            </section>
        @else
            <div class="space-y-3">
                @foreach ($conversations as $conversation)
                    <a href="{{ route('chat.conversations.show', $conversation->id) }}" class="block rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-indigo-300">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <h2 class="font-semibold text-slate-900">{{ $conversation->subject }}</h2>
                            <time class="text-xs text-slate-500">{{ $conversation->last_message_at?->format('d/m/Y H:i') }}</time>
                        </div>
                        <p class="mt-2 text-sm text-slate-600">
                            @if ($conversation->status === 'closed')
                                Conversación finalizada
                            @elseif ($conversation->handling_mode === 'agent')
                                Atención humana · {{ $conversation->agent_name }}
                            @else
                                Atención automática con Gemini
                            @endif
                            <span class="px-1 text-slate-300">·</span>
                            {{ $conversation->status === 'closed' ? 'Historial disponible' : 'Conversación activa' }}
                        </p>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
@endsection
