@extends('layouts.app')

@section('title', 'Iniciar conversación')

@section('content')
    <div class="mx-auto max-w-2xl">
        <a href="{{ route('chat.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">← Volver al historial</a>
        <div class="mb-6 mt-4">
            <h1 class="text-3xl font-bold tracking-tight text-slate-900">Iniciar conversación</h1>
            <p class="mt-2 text-sm text-slate-600">Cuéntanos qué necesitas y el asistente de soporte revisará tu consulta.</p>
        </div>
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            <form method="POST" action="{{ route('chat.conversations.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="message" class="mb-1.5 block text-sm font-medium text-slate-700">Tu mensaje</label>
                    <textarea id="message" name="message" rows="6" maxlength="5000" required class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 @error('message') border-red-400 @enderror">{{ old('message') }}</textarea>
                    @error('message')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="flex justify-end gap-3 border-t border-slate-200 pt-5">
                    <a href="{{ route('chat.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancelar</a>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Enviar consulta</button>
                </div>
            </form>
        </section>
    </div>
@endsection
