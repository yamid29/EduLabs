@extends('layouts.app')

@section('title', 'Conversaciones activas')

@section('content')
    <div class="mx-auto max-w-5xl">
        <span id="chat-agent-presence" data-url="{{ route('chat.agent.availability') }}" hidden></span>
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-slate-900">Conversaciones activas</h1>
                <p class="mt-2 text-sm text-slate-600">Hola, {{ session('chat_agent_name', 'Agente') }}. Selecciona una conversación para atenderla.</p>
            </div>
            <form method="POST" action="{{ route('chat.agent.logout') }}">@csrf<button class="text-sm font-semibold text-slate-600 hover:text-indigo-600">Cerrar sesión</button></form>
        </div>

        <div id="agent-active-conversations" aria-live="polite">
            @if ($conversations->isEmpty())
                <section class="rounded-xl border border-slate-200 bg-white p-8 text-center shadow-sm">
                    <h2 class="font-semibold text-slate-900">No hay conversaciones activas</h2>
                    <p class="mt-2 text-sm text-slate-600">Las nuevas consultas aparecerán aquí.</p>
                </section>
            @else
                <div class="space-y-3">
                    @foreach ($conversations as $conversation)
                        <a data-conversation-id="{{ $conversation->id }}" href="{{ route('chat.agent.conversations.show', $conversation->id) }}" class="block rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-indigo-300">
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                <h2 class="font-semibold text-slate-900">{{ $conversation->subject }}</h2>
                                <time class="text-xs text-slate-500">{{ $conversation->last_message_at?->format('d/m/Y H:i') }}</time>
                            </div>
                            <p class="mt-2 text-sm text-slate-600">{{ $conversation->messages_count }} mensajes <span class="px-1 text-slate-300">·</span>
                                @if ($conversation->handling_mode === 'agent') Atención humana · {{ $conversation->agent_name }}
                                @else Atención automática con Gemini
                                @endif
                            </p>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection
