@extends('layouts.app')

@section('title', 'Atender conversación')

@section('content')
    <div class="mx-auto max-w-4xl">
        <span id="chat-agent-presence" data-url="{{ route('chat.agent.availability') }}" hidden></span>
        <a href="{{ route('chat.agent.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">← Volver a conversaciones</a>
        <div class="mb-5 mt-4 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $conversation->subject }}</h1>
                <p id="agent-chat-status" class="mt-2 text-sm font-medium text-indigo-700">
                    @if ($conversation->status === 'closed') Conversación finalizada
                    @elseif ($conversation->handling_mode === 'agent') Atención humana · {{ $conversation->agent_name }}
                    @else Atención automática con Gemini
                    @endif
                </p>
            </div>
            @if ($conversation->status === 'active')
                <div class="flex flex-wrap gap-2">
                    @if ($conversation->handling_mode !== 'agent')
                        <button id="agent-take-over" type="button" data-url="{{ route('chat.agent.conversations.take-over', $conversation->id) }}" class="rounded-lg border border-indigo-300 bg-white px-4 py-2.5 text-sm font-semibold text-indigo-700 hover:bg-indigo-50">Tomar conversación</button>
                    @endif
                    <button id="agent-chat-close" type="button" data-url="{{ route('chat.agent.conversations.close', $conversation->id) }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cerrar conversación</button>
                </div>
            @endif
        </div>

        @if ($conversation->status === 'closed')
            <p class="mb-4 rounded-lg border border-slate-200 bg-slate-100 px-4 py-3 text-sm text-slate-700" role="status">Conversación finalizada. El historial se conserva y no admite nuevos mensajes.</p>
        @endif

        <p id="agent-chat-error" class="mb-4 hidden rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="alert"></p>
        <section id="agent-chat-conversation" data-poll-url="{{ route('chat.agent.conversations.messages', $conversation->id) }}" data-send-url="{{ route('chat.agent.conversations.messages.store', $conversation->id) }}" data-suggestion-url="{{ route('chat.agent.conversations.suggestion', $conversation->id) }}" data-status="{{ $conversation->status }}" class="rounded-xl border border-slate-200 bg-white shadow-sm">
            <div id="agent-chat-message-list" class="max-h-[60vh] space-y-3 overflow-y-auto p-5" aria-live="polite">
                @foreach ($conversation->messages as $message)
                    <article data-message-id="{{ $message->id }}" class="max-w-[85%] rounded-xl px-4 py-3 text-sm {{ $message->sender_type === 'agent' ? 'ml-auto bg-indigo-600 text-white' : 'bg-slate-100 text-slate-800' }}">
                        <p class="mb-1 text-xs font-semibold {{ $message->sender_type === 'agent' ? 'text-indigo-100' : 'text-slate-500' }}">{{ $message->sender_name }}</p>
                        <p class="whitespace-pre-wrap">{{ $message->body }}</p>
                        <time class="mt-2 block text-right text-[11px] opacity-70">{{ $message->created_at->format('H:i') }}</time>
                    </article>
                @endforeach
            </div>
            @if ($conversation->status === 'active')
                <form id="agent-chat-message-form" class="space-y-3 border-t border-slate-200 p-4">
                    <textarea id="agent-chat-message" name="message" rows="3" maxlength="5000" required class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-100" placeholder="Escribe una respuesta para el usuario…"></textarea>
                    <div class="flex flex-wrap justify-between gap-2">
                        <button id="agent-chat-suggest" type="button" class="rounded-lg border border-indigo-300 px-4 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-50">Sugerir respuesta con Gemini</button>
                        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Enviar como agente</button>
                    </div>
                    <p id="agent-chat-suggestion-note" class="hidden rounded-lg bg-indigo-50 p-3 text-sm text-indigo-900" role="status">La sugerencia solo llena el borrador; debes revisar y enviar tu respuesta.</p>
                </form>
            @endif
        </section>
        <p class="mt-3 text-xs text-slate-500">Los mensajes nuevos se consultan periódicamente mientras esta página está abierta.</p>
    </div>
@endsection
