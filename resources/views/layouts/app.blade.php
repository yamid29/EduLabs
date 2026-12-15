<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Tickets') · EduLabs Help Desk</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
    <header class="border-b border-slate-200 bg-white">
        <nav class="mx-auto flex max-w-7xl items-center justify-between px-4 py-4 sm:px-6 lg:px-8" aria-label="Navegación principal">
            <a href="{{ route('tickets.index') }}" class="text-lg font-bold tracking-tight text-slate-900">
                EduLabs <span class="font-medium text-indigo-600">Help Desk</span>
            </a>
            <div class="flex gap-4">
                <a href="{{ route('tickets.index') }}" class="text-sm font-medium text-slate-600 transition hover:text-indigo-600">Tickets</a>
                <a href="{{ route('chat.index') }}" class="text-sm font-medium text-slate-600 transition hover:text-indigo-600">Chat de soporte</a>
                <a href="{{ route('chat.agent.login') }}" class="text-sm font-medium text-slate-600 transition hover:text-indigo-600">Panel agente</a>
            </div>
        </nav>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        @if (session('success'))
            <div role="status" class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
