<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-800 antialiased">
    <main class="mx-auto flex min-h-screen max-w-3xl flex-col items-center justify-center px-6 text-center">
        <div class="text-5xl">🎓</div>
        <h1 class="mt-4 text-4xl font-bold">Estudio<span class="text-sky-500">Pro</span></h1>
        <p class="mt-3 text-slate-600">Etapa 1 completa: la base del proyecto está funcionando.</p>

        <ul class="mt-8 w-full max-w-md space-y-2 text-left text-sm">
            <li class="rounded-lg bg-white p-3 shadow-sm">✅ Laravel {{ app()->version() }} · PHP {{ PHP_VERSION }}</li>
            <li class="rounded-lg bg-white p-3 shadow-sm">✅ Idioma: {{ app()->getLocale() }} · Zona horaria: {{ config('app.timezone') }}</li>
            <li class="rounded-lg bg-white p-3 shadow-sm">✅ Base de datos: {{ config('database.default') }}</li>
            <li class="rounded-lg bg-white p-3 shadow-sm">✅ Livewire instalado</li>
            <li class="rounded-lg bg-white p-3 shadow-sm">✅ Tailwind CSS funcionando</li>
        </ul>

        <div class="mt-8 flex gap-3">
            @auth
                <a href="{{ route('panel') }}" class="rounded-lg bg-sky-500 px-5 py-2.5 font-semibold text-white hover:bg-sky-600">Ir a mi panel</a>
            @else
                <a href="{{ route('login') }}" class="rounded-lg border border-sky-500 px-5 py-2.5 font-semibold text-sky-600 hover:bg-sky-50">Ingresar</a>
                <a href="{{ route('registro') }}" class="rounded-lg bg-sky-500 px-5 py-2.5 font-semibold text-white hover:bg-sky-600">Crear cuenta</a>
            @endauth
        </div>
        <p class="mt-6 text-xs text-slate-400">Etapa 2 lista: usuarios y roles.</p>
    </main>
</body>
</html>
