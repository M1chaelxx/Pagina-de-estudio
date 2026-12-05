<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', config('app.name'))</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-800 antialiased">
    <nav class="flex items-center justify-between border-b border-slate-200 bg-white px-6 py-4">
        <a href="{{ route('inicio') }}" class="text-xl font-bold">Estudio<span class="text-sky-500">Pro</span></a>
        <div class="flex items-center gap-4 text-sm">
            @auth
                <a href="{{ route('panel') }}" class="text-slate-600 hover:text-sky-500">Mi panel</a>
                <span class="rounded-full bg-sky-100 px-3 py-1 text-sky-700">👤 {{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="text-slate-600 hover:text-red-500">Salir</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="text-slate-600 hover:text-sky-500">Ingresar</a>
                <a href="{{ route('registro') }}" class="rounded-lg bg-sky-500 px-4 py-2 font-semibold text-white hover:bg-sky-600">Crear cuenta</a>
            @endauth
        </div>
    </nav>

    <main class="mx-auto max-w-5xl px-6 py-10">
        @if (session('estado'))
            <div class="mb-6 rounded-lg bg-green-100 px-4 py-3 text-sm text-green-800">{{ session('estado') }}</div>
        @endif
        @yield('contenido')
    </main>
</body>
</html>
