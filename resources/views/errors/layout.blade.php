<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('codigo') · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-100 px-6 text-slate-800 antialiased">
    <div class="max-w-md text-center">
        <div class="text-6xl">@yield('icono')</div>
        <p class="mt-4 text-sm font-semibold tracking-widest text-sky-500">ERROR @yield('codigo')</p>
        <h1 class="mt-2 text-3xl font-bold">@yield('titulo')</h1>
        <p class="mt-3 text-slate-600">@yield('mensaje')</p>
        <a href="/" class="mt-8 inline-block rounded-lg bg-sky-500 px-6 py-2.5 font-semibold text-white hover:bg-sky-600">Volver al inicio</a>
    </div>
</body>
</html>
