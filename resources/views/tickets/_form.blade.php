<form id="ticket-form" method="POST" action="{{ $action }}" class="space-y-6">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div>
        <label for="title" class="mb-1.5 block text-sm font-medium text-slate-700">Título</label>
        <input id="title" name="title" type="text" value="{{ old('title', $ticket?->title) }}" maxlength="255" required
            class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 @error('title') border-red-400 @enderror">
        @error('title')
            <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="description" class="mb-1.5 block text-sm font-medium text-slate-700">Descripción</label>
        <textarea id="description" name="description" rows="5" required
            class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 @error('description') border-red-400 @enderror">{{ old('description', $ticket?->description) }}</textarea>
        @error('description')
            <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
        <div>
            <label for="category" class="mb-1.5 block text-sm font-medium text-slate-700">Categoría</label>
            <input id="category" name="category" type="text" value="{{ old('category', $ticket?->category) }}" maxlength="255" required
                class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 @error('category') border-red-400 @enderror">
            @error('category')
                <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="requester_name" class="mb-1.5 block text-sm font-medium text-slate-700">Nombre del solicitante</label>
            <input id="requester_name" name="requester_name" type="text" value="{{ old('requester_name', $ticket?->requester_name) }}" maxlength="255" required
                class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 @error('requester_name') border-red-400 @enderror">
            @error('requester_name')
                <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="assigned_to" class="mb-1.5 block text-sm font-medium text-slate-700">Responsable</label>
            <input id="assigned_to" name="assigned_to" type="text" value="{{ old('assigned_to', $ticket?->assigned_to) }}" maxlength="255"
                class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 @error('assigned_to') border-red-400 @enderror">
            @error('assigned_to')
                <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="priority" class="mb-1.5 block text-sm font-medium text-slate-700">Prioridad</label>
            <select id="priority" name="priority"
                class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 @error('priority') border-red-400 @enderror">
                @foreach (['Baja', 'Media', 'Alta'] as $priority)
                    <option value="{{ $priority }}" @selected(old('priority', $ticket?->priority ?? 'Media') === $priority)>{{ $priority }}</option>
                @endforeach
            </select>
            @error('priority')
                <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        @if ($ticket)
            <div>
                <label for="status" class="mb-1.5 block text-sm font-medium text-slate-700">Estado</label>
                <select id="status" name="status"
                    class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 @error('status') border-red-400 @enderror">
                    @foreach ($availableStatuses as $status)
                        <option value="{{ $status }}" @selected(old('status', $ticket->status) === $status)>{{ $status }}</option>
                    @endforeach
                </select>
                @error('status')
                    <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        @endif
    </div>

    <div class="flex flex-col-reverse gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:justify-end">
        <a href="{{ $cancelUrl }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
            Cancelar
        </a>
        <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-200">
            {{ $submitLabel }}
        </button>
    </div>
</form>
