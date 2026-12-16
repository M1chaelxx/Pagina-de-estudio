@extends('layouts.app')
@section('sin_decoracion', true)
@section('noindex', true)
@section('titulo', 'Mi panel')
@section('contenido')
@php
    $usuario = auth()->user();
    $rol = $usuario->getRoleNames()->first();
    $iconos = ['pdf' => '📕', 'doc' => '📘', 'docx' => '📘', 'xls' => '📗', 'xlsx' => '📗', 'ppt' => '📙', 'pptx' => '📙'];
@endphp

<div class="flex flex-wrap items-center gap-3">
    <h1 class="text-3xl font-bold">¡Hola, {{ $usuario->name }}! 👋</h1>
    <span class="rounded-full bg-sky-100 px-3 py-1 text-sm font-semibold text-sky-700">{{ ucfirst($rol ?? 'sin rol') }}</span>
</div>

@hasanyrole('admin|profesor')
    <a href="{{ url('/admin') }}" class="rv elevar mt-6 flex items-center gap-4 rounded-2xl bg-white p-5 shadow-sm">
        <span class="text-3xl">⚙️</span>
        <span class="flex-1"><b>Administración</b><span class="block text-sm text-slate-500">Cargar y editar materias, lecciones, ejercicios y documentos.</span></span>
        @if (($pendientes['sin_responder'] ?? 0) > 0)<span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">💬 {{ $pendientes['sin_responder'] }} {{ $pendientes['sin_responder'] === 1 ? 'pregunta' : 'preguntas' }} sin responder</span>@endif
        @if (($pendientes['reportes'] ?? 0) > 0)<span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-800">🚩 {{ $pendientes['reportes'] }} {{ $pendientes['reportes'] === 1 ? 'reporte' : 'reportes' }}</span>@endif
    </a>
@endhasanyrole

{{-- Estado de acceso --}}
@php
    $dias = ($acceso['hasta'] ?? null) ? max(0, (int) ceil(now()->diffInDays($acceso['hasta'], false))) : 0;
@endphp
@if ($acceso['tipo'] === 'sin_verificar')
    <a href="{{ route('verification.notice') }}" class="rv mt-6 flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-amber-100 px-5 py-3 text-sm text-amber-900 hover:bg-amber-200">
        <span>📬 Confirma tu correo para activar tu prueba gratuita y ver las clases.</span><span class="font-semibold">Confirmar →</span>
    </a>
@elseif ($acceso['tipo'] === 'prueba')
    <a href="{{ route('suscripcion') }}" class="rv mt-6 flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-sky-50 px-5 py-3 text-sm text-sky-900 hover:bg-sky-100">
        <span>🎁 Prueba gratuita: te {{ $dias === 1 ? 'queda' : 'quedan' }} <b>{{ $dias }} {{ $dias === 1 ? 'día' : 'días' }}</b>.</span><span class="font-semibold">Ver planes →</span>
    </a>
@elseif (in_array($acceso['tipo'], ['sin_acceso', 'pago_pendiente'], true))
    <a href="{{ route('suscripcion') }}" class="rv mt-6 flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-amber-100 px-5 py-3 text-sm text-amber-900 hover:bg-amber-200">
        <span>{{ $acceso['tipo'] === 'pago_pendiente' ? 'No pudimos confirmar tu último pago.' : (($acceso['hasta'] ?? null) ? 'Tu acceso a las clases de pago terminó.' : 'Aún no tienes un plan.') }}</span><span class="font-semibold">Suscribirme →</span>
    </a>
@elseif ($acceso['tipo'] === 'cancelada')
    <a href="{{ route('suscripcion') }}" class="rv mt-6 block rounded-2xl bg-amber-50 px-5 py-3 text-sm text-amber-900 hover:bg-amber-100">
        Cancelaste tu suscripción: conservas el acceso hasta el <b>{{ $acceso['hasta']->translatedFormat('j \d\e F') }}</b>. <span class="font-semibold underline">Volver a suscribirme →</span>
    </a>
@endif

{{-- Continuar donde dejaste --}}
@if ($continuar)
    <a href="{{ route('lecciones.show', [$continuar->materia->slug, $continuar->id]) }}" class="rv elevar mt-6 grid items-center gap-5 rounded-2xl bg-gradient-to-r from-sky-50 to-white p-5 shadow-sm sm:grid-cols-[180px_1fr_auto]">
        <div class="flex h-24 items-center justify-center rounded-xl bg-gradient-to-br from-slate-800 to-slate-600 text-3xl text-sky-300">▶</div>
        <div>
            <small class="text-xs font-semibold uppercase tracking-wide text-slate-500">Continuar donde dejaste</small>
            <h2 class="mt-1 text-lg font-semibold">{{ $continuar->titulo }}</h2>
            <p class="text-sm text-slate-500">{{ $continuar->materia->icono }} {{ $continuar->materia->nombre }}</p>
        </div>
        <span class="rounded-lg bg-sky-700 px-5 py-2.5 text-center font-semibold text-white">Continuar ▶</span>
    </a>
@endif

{{-- Mis materias --}}
<h2 class="mb-4 mt-10 text-xl font-semibold">Mis materias</h2>
@if ($materias->isEmpty())
    <div class="rv rounded-2xl bg-white p-8 text-center text-slate-500 shadow-sm">Todavía no hay materias publicadas. ¡Vuelve pronto!</div>
@else
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($materias as $i => $materia)
            <a href="{{ route('materias.show', $materia->slug) }}" class="rv elevar block rounded-2xl bg-white p-5 shadow-sm" data-retardo="{{ ($i % 3) * 100 }}">
                <div class="flex items-center gap-3"><span class="text-3xl">{{ $materia->icono }}</span><b>{{ $materia->nombre }}</b></div>
                <div class="mt-4 h-2.5 overflow-hidden rounded-full bg-slate-200"><div class="h-full rounded-full bg-sky-500" style="width: {{ $materia->porcentaje }}%"></div></div>
                <p class="mt-2 text-xs text-slate-500">
                    @if ($materia->total_clases === 0) Sin clases todavía
                    @elseif ($materia->clases_completadas === 0) Sin empezar · {{ $materia->total_clases }} {{ $materia->total_clases === 1 ? 'clase' : 'clases' }}
                    @else {{ $materia->clases_completadas }} de {{ $materia->total_clases }} clases · {{ $materia->porcentaje }}% @endif
                </p>
            </a>
        @endforeach
    </div>
@endif

{{-- Documentos recientes --}}
@if ($documentos->isNotEmpty())
    <div class="mb-4 mt-10 flex items-center justify-between"><h2 class="text-xl font-semibold">Documentos recientes</h2><a href="{{ route('documentos.index') }}" class="text-sm text-sky-700 hover:underline">Ver todos →</a></div>
    <div class="rv rounded-2xl bg-white p-2 shadow-sm">
        @foreach ($documentos as $doc)
            <a href="{{ route('documentos.descargar', $doc) }}" class="flex items-center gap-3 rounded-xl px-4 py-3 hover:bg-slate-50">
                <span class="text-2xl">{{ $iconos[strtolower(pathinfo($doc->nombre_original ?? $doc->archivo, PATHINFO_EXTENSION))] ?? '📄' }}</span>
                <span class="flex-1"><b class="text-sm">{{ $doc->titulo }}</b><span class="block text-xs text-slate-500">{{ $doc->materia->nombre }}</span></span>
                <span class="text-sm text-sky-700">Descargar</span>
            </a>
        @endforeach
    </div>
@endif

{{-- Avisos por correo --}}
<form method="POST" action="{{ route('avisos.cambiar') }}" class="rv mt-10 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-white px-5 py-4 text-sm shadow-sm">
    @csrf
    <label class="flex items-center gap-3">
        <input type="checkbox" name="avisos_por_correo" value="1" @checked(auth()->user()->avisos_por_correo) onchange="this.form.submit()" class="h-4 w-4 rounded border-slate-300">
        <span><b>Avisos por correo</b><span class="block text-xs text-slate-500">Clases nuevas, recordatorio de fin de prueba y respuestas en el foro. Los correos de pagos y de tu cuenta se envían siempre.</span></span>
    </label>
    <noscript><button class="rounded-lg bg-slate-800 px-3 py-1.5 text-white">Guardar</button></noscript>
</form>
@endsection
