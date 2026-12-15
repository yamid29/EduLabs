@extends('layouts.app')

@section('title', 'Conversación de soporte')

@section('content')
    <div class="mx-auto max-w-4xl">
        <a href="{{ route('chat.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">← Volver al historial</a>
        <div class="mb-5 mt-4">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $conversation->subject }}</h1>
            <p id="chat-handling-status" class="mt-2 text-sm font-medium text-indigo-700">
                @if ($conversation->status === 'closed') Conversación finalizada
                @elseif ($conversation->handling_mode === 'agent') Atención humana · {{ $conversation->agent_name }}
                @else Atención automática con Gemini
                @endif
            </p>
        </div>

        <p id="chat-closed-notice" class="mb-4 rounded-lg border border-slate-200 bg-slate-100 px-4 py-3 text-sm text-slate-700 {{ $conversation->status === 'closed' ? '' : 'hidden' }}" role="status">
            Esta conversación finalizó. El historial se conserva. Si necesitas más ayuda, puedes iniciar otra conversación.
        </p>

        @if (session('chat_ai_error'))
            <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="alert">
                Tu mensaje quedó guardado, pero la atención automática no está disponible: {{ session('chat_ai_error') }}
            </div>
        @endif
        <p id="chat-error" class="mb-4 hidden rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="alert"></p>

        <section id="chat-conversation" data-poll-url="{{ route('chat.conversations.messages', $conversation->id) }}" data-send-url="{{ route('chat.conversations.messages.store', $conversation->id) }}" data-mode="{{ $conversation->handling_mode }}" data-status="{{ $conversation->status }}" class="rounded-xl border border-slate-200 bg-white shadow-sm">
            <div id="chat-message-list" class="max-h-[60vh] space-y-3 overflow-y-auto p-5" aria-live="polite">
                @foreach ($conversation->messages as $message)
                    <article data-message-id="{{ $message->id }}" class="max-w-[85%] rounded-xl px-4 py-3 text-sm {{ $message->sender_type === 'user' ? 'ml-auto bg-indigo-600 text-white' : 'bg-slate-100 text-slate-800' }}">
                        <p class="mb-1 text-xs font-semibold {{ $message->sender_type === 'user' ? 'text-indigo-100' : 'text-slate-500' }}">{{ $message->sender_name }}</p>
                        <p class="whitespace-pre-wrap">{{ $message->body }}</p>
                        <time class="mt-2 block text-right text-[11px] opacity-70">{{ $message->created_at->format('H:i') }}</time>
                    </article>
                @endforeach
            </div>
            @if ($conversation->status === 'active')
                <form id="chat-message-form" class="flex flex-col gap-2 border-t border-slate-200 p-4 sm:flex-row">
                    <input id="chat-message" name="message" type="text" maxlength="5000" required class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-100" placeholder="Escribe tu mensaje…">
                    <button id="chat-send-button" type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Enviar</button>
                </form>
            @endif
        </section>
        <p class="mt-3 text-xs text-slate-500">Los mensajes nuevos se consultan periódicamente mientras esta página está abierta.</p>
    </div>
@endsection
