<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $tituloPagina = trim($__env->yieldContent('titulo')) ?: config('app.name');
        $tituloPagina = str_contains($tituloPagina, config('app.name')) ? $tituloPagina : $tituloPagina.' · '.config('app.name');
        $descripcionPagina = trim($__env->yieldContent('descripcion')) ?: 'Clases en video, ejercicios, documentos y un foro de dudas con profesores. Prueba gratis, sin tarjeta.';
    @endphp
    <title>{{ $tituloPagina }}</title>
    <meta name="description" content="{{ $descripcionPagina }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="canonical" href="{{ url()->current() }}">
    @hasSection('noindex')<meta name="robots" content="noindex, nofollow">@endif
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ config('app.name') }}">
    <meta property="og:title" content="{{ $tituloPagina }}">
    <meta property="og:description" content="{{ $descripcionPagina }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:locale" content="es_AR">
    <meta property="og:image" content="{{ asset('og-image.png') }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="#0369a1">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-slate-100 text-slate-800 antialiased">
    <a href="#contenido" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-[60] focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:font-semibold focus:text-sky-700 focus:shadow-lg">Saltar al contenido</a>
    <div id="progreso" class="fixed left-0 top-0 z-50 h-1 w-0 bg-gradient-to-r from-sky-500 to-amber-500"></div>
    @hasSection('mascota')
        <div id="mascota" aria-hidden="true">🎓</div>
    @endif

    @php
        $enlace = fn (bool $activo) => 'text-sm transition hover:text-sky-700 '.($activo ? 'font-semibold text-sky-600' : 'text-slate-600');
    @endphp
    <header class="relative z-30 border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-6 py-4">
            <a href="{{ route('inicio') }}" class="text-xl font-bold">Estudio<span class="text-sky-500">Pro</span></a>

            <nav class="hidden items-center gap-6 lg:flex" aria-label="Menú principal">
                @auth
                    <a href="{{ route('panel') }}" class="{{ $enlace(request()->routeIs('panel')) }}">Mi panel</a>
                    <a href="{{ route('materias.index') }}" class="{{ $enlace(request()->routeIs('materias.*', 'lecciones.*')) }}">Materias</a>
                    <a href="{{ route('documentos.index') }}" class="{{ $enlace(request()->routeIs('documentos.*')) }}">Documentos</a>
                    <a href="{{ route('suscripcion') }}" class="{{ $enlace(request()->routeIs('suscripcion*')) }}">Suscripción</a>
                    <a href="{{ route('blog.index') }}" class="{{ $enlace(request()->routeIs('blog.*')) }}">Blog</a>
                    <a href="{{ route('contacto') }}" class="{{ $enlace(request()->routeIs('contacto')) }}">Contacto</a>
                @else
                    <a href="{{ route('materias.index') }}" class="{{ $enlace(request()->routeIs('materias.*', 'lecciones.*')) }}">Materias</a>
                    <a href="{{ route('clase-gratis') }}" class="{{ $enlace(request()->routeIs('clase-gratis')) }}">Clase gratis</a>
                    <a href="{{ route('inicio') }}#como" class="{{ $enlace(false) }}">Cómo funciona</a>
                    <a href="{{ route('inicio') }}#precios" class="{{ $enlace(false) }}">Precios</a>
                    <a href="{{ route('blog.index') }}" class="{{ $enlace(request()->routeIs('blog.*')) }}">Blog</a>
                    <a href="{{ route('contacto') }}" class="{{ $enlace(request()->routeIs('contacto')) }}">Contacto</a>
                @endauth
            </nav>

            <div class="hidden items-center gap-4 text-sm lg:flex">
                @auth
                    <span class="rounded-full bg-sky-100 px-3 py-1 text-sky-700">👤 {{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="text-slate-600 hover:text-red-500">Salir</button></form>
                @else
                    <a href="{{ route('login') }}" class="text-slate-600 hover:text-sky-700">Ingresar</a>
                    <a href="{{ route('registro') }}" class="rounded-lg bg-sky-700 px-4 py-2 font-semibold text-white hover:bg-sky-800">Probar gratis</a>
                @endauth
            </div>

            <button id="menu-boton" class="rounded-lg p-3 text-2xl lg:hidden" aria-label="Abrir menú" aria-controls="menu-movil" aria-expanded="false">☰</button>
        </div>

        <div id="menu-movil" class="hidden border-t border-slate-100 px-6 pb-4 lg:hidden">
            <div class="flex flex-col pt-2 text-sm [&_a]:block [&_a]:py-3 [&_button]:py-3">
                @auth
                    <a href="{{ route('panel') }}">Mi panel</a>
                    <a href="{{ route('materias.index') }}">Materias</a>
                    <a href="{{ route('documentos.index') }}">Documentos</a>
                    <a href="{{ route('suscripcion') }}">Suscripción</a>
                @else
                    <a href="{{ route('materias.index') }}">Materias</a>
                    <a href="{{ route('clase-gratis') }}">Clase gratis</a>
                    <a href="{{ route('inicio') }}#como">Cómo funciona</a>
                    <a href="{{ route('inicio') }}#precios">Precios</a>
                @endauth
                <a href="{{ route('blog.index') }}">Blog</a>
                <a href="{{ route('contacto') }}">Contacto</a>
                <hr class="my-1 border-slate-200">
                @auth
                    <span class="text-slate-500">👤 {{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="text-red-500">Salir</button></form>
                @else
                    <a href="{{ route('login') }}">Ingresar</a>
                    <a href="{{ route('registro') }}" class="font-semibold text-sky-700">Probar gratis</a>
                @endauth
            </div>
        </div>
    </header>

    <div class="relative flex-1 overflow-hidden">
        @unless (View::hasSection('sin_decoracion'))<div class="deco" data-deco aria-hidden="true"></div>@endunless
        <div class="relative z-10">
            @if (session('clase_completada'))
                <div id="confeti-disparar" class="hidden"></div>
                <div class="mx-auto mt-6 max-w-5xl px-6"><div class="rounded-lg bg-green-100 px-4 py-3 text-sm font-semibold text-green-800">🎉 ¡Clase completada! Muy buen trabajo.</div></div>
            @endif
            @if (session('estado'))
                <div class="mx-auto mt-6 max-w-5xl px-6"><div class="rounded-lg bg-green-100 px-4 py-3 text-sm text-green-800">{{ session('estado') }}</div></div>
            @endif
            @if (session('aviso'))
                <div class="mx-auto mt-6 max-w-5xl px-6"><div class="rounded-lg bg-amber-100 px-4 py-3 text-sm text-amber-900">{{ session('aviso') }}</div></div>
            @endif
            @if (session('error'))
                <div class="mx-auto mt-6 max-w-5xl px-6"><div class="rounded-lg bg-red-100 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div></div>
            @endif
            <main id="contenido" tabindex="-1" class="@yield('clase_main', 'mx-auto max-w-5xl px-6 py-10')">
                @yield('contenido')
            </main>
        </div>
    </div>

    <footer class="relative z-10 bg-slate-900 px-6 py-8 text-sm text-slate-400">
        <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-3 sm:flex-row">
            <span>© {{ now()->year }} {{ config('app.name') }}</span>
            <div class="flex gap-5">
                <a href="{{ route('materias.index') }}" class="hover:text-white">Materias</a>
                <a href="{{ route('blog.index') }}" class="hover:text-white">Blog</a>
                <a href="{{ route('contacto') }}" class="hover:text-white">Contacto</a>
            </div>
        </div>
    </footer>
</body>
</html>
