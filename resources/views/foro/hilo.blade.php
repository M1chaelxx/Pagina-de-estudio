@extends('layouts.app')
@section('sin_decoracion', true)
@section('noindex', true)
@section('titulo', $hilo->titulo.' · Foro de '.$materia->nombre)
@section('contenido')
@php
    $yo = auth()->user();
    $esEquipo = fn ($u) => $u->roles->pluck('name')->intersect(['admin', 'profesor'])->isNotEmpty();
    $yaReporto = fn (string $tipo, int $id) => ($reportadas[$tipo] ?? collect())->contains($id);
    $boton = 'text-xs text-slate-400 hover:text-sky-600';
@endphp
<a href="{{ route('foro.index', $materia->slug) }}" class="text-sm text-sky-700 hover:underline">← Foro de {{ $materia->nombre }}</a>

<article class="mt-4 rounded-2xl bg-white p-6 shadow-sm {{ $hilo->oculto ? 'opacity-60' : '' }}">
    <div class="flex flex-wrap items-center gap-2">
        @if ($hilo->fijado)<span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs text-amber-800">📌 Fijada</span>@endif
        @if ($hilo->estaResuelto())<span class="rounded-full bg-green-100 px-2 py-0.5 text-xs text-green-800">✅ Resuelta</span>@endif
        @if ($hilo->cerrado)<span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600">🔒 Cerrada</span>@endif
        @if ($hilo->oculto)<span class="rounded-full bg-red-100 px-2 py-0.5 text-xs text-red-800">🙈 Oculta (solo la ve el equipo)</span>@endif
        @if ($moderador && $hilo->reportes > 0)<span class="rounded-full bg-red-100 px-2 py-0.5 text-xs text-red-800">🚩 {{ $hilo->reportes }} {{ $hilo->reportes === 1 ? 'reporte' : 'reportes' }}</span>@endif
    </div>
    <h1 class="mt-2 text-balance text-2xl font-bold">{{ $hilo->titulo }}</h1>
    <p class="mt-1 text-xs text-slate-500">
        {{ $hilo->autor->name }} · {{ \App\Support\Tiempo::hace($hilo->created_at) }}
        @if ($hilo->leccion) · 🎬 <a class="text-sky-700 hover:underline" href="{{ route('lecciones.show', [$materia->slug, $hilo->leccion->id]) }}">{{ $hilo->leccion->titulo }}</a>@endif
    </p>
    <div class="mt-4 whitespace-pre-line break-words text-slate-700">{{ $hilo->cuerpo }}</div>

    <div class="mt-5 flex flex-wrap items-center gap-4 border-t border-slate-100 pt-3">
        @if ($hilo->user_id !== $yo->id)
            @if ($yaReporto('hilo', $hilo->id))
                <span class="text-xs text-slate-500">🚩 Ya reportaste esta pregunta</span>
            @else
                <form method="POST" action="{{ route('foro.reportar', $hilo) }}" onsubmit="return confirm('¿Reportar esta pregunta al equipo?')">@csrf<button class="{{ $boton }}">🚩 Reportar</button></form>
            @endif
        @endif
        @if ($moderador)
            <form method="POST" action="{{ route('foro.fijar', $hilo) }}">@csrf<button class="{{ $boton }}">{{ $hilo->fijado ? '📌 Desfijar' : '📌 Fijar' }}</button></form>
            <form method="POST" action="{{ route('foro.cerrar', $hilo) }}">@csrf<button class="{{ $boton }}">{{ $hilo->cerrado ? '🔓 Reabrir' : '🔒 Cerrar' }}</button></form>
            <form method="POST" action="{{ route('foro.ocultar', $hilo) }}">@csrf<button class="{{ $boton }}">{{ $hilo->oculto ? '👁 Mostrar' : '🙈 Ocultar' }}</button></form>
        @endif
        @if ($moderador || ($hilo->user_id === $yo->id && $respuestas->isEmpty()))
            <form method="POST" action="{{ route('foro.eliminar', $hilo) }}" onsubmit="return confirm('¿Eliminar esta pregunta para siempre?')">@csrf @method('DELETE')<button class="text-xs text-red-400 hover:text-red-600">🗑 Eliminar</button></form>
        @endif
    </div>
</article>

<h2 class="mb-3 mt-8 text-lg font-semibold">{{ $respuestas->where('oculta', false)->count() }} {{ $respuestas->where('oculta', false)->count() === 1 ? 'respuesta' : 'respuestas' }}</h2>
<div class="space-y-3">
    @foreach ($respuestas as $r)
        @php $esSolucion = $hilo->solucion_id === $r->id; @endphp
        <article id="respuesta-{{ $r->id }}" class="rounded-xl p-5 shadow-sm {{ $esSolucion ? 'border-2 border-green-400 bg-green-50' : 'bg-white' }} {{ $r->oculta ? 'opacity-60' : '' }}">
            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                <b class="text-sm text-slate-700">{{ $r->autor->name }}</b>
                @if ($esEquipo($r->autor))<span class="rounded-full bg-sky-100 px-2 py-0.5 text-sky-700">Equipo docente</span>@endif
                · {{ \App\Support\Tiempo::hace($r->created_at) }}
                @if ($esSolucion)<span class="rounded-full bg-green-200 px-2 py-0.5 text-green-900">✅ Solución</span>@endif
                @if ($r->oculta)<span class="rounded-full bg-red-100 px-2 py-0.5 text-red-800">🙈 Oculta</span>@endif
                @if ($moderador && $r->reportes > 0)<span class="rounded-full bg-red-100 px-2 py-0.5 text-red-800">🚩 {{ $r->reportes }}</span>@endif
            </div>
            <div class="mt-2 whitespace-pre-line break-words text-slate-700">{{ $r->cuerpo }}</div>
            <div class="mt-3 flex flex-wrap items-center gap-4">
                @if (! $r->oculta && ($hilo->user_id === $yo->id || $moderador))
                    <form method="POST" action="{{ route('foro.solucion', $r) }}">@csrf<button class="text-xs font-semibold text-green-700 hover:underline">{{ $esSolucion ? 'Quitar marca de solución' : '✅ Marcar como solución' }}</button></form>
                @endif
                @if ($r->user_id !== $yo->id && ! $r->oculta)
                    @if ($yaReporto('respuesta', $r->id))
                        <span class="text-xs text-slate-500">🚩 Ya reportaste esta respuesta</span>
                    @else
                        <form method="POST" action="{{ route('foro.respuesta.reportar', $r) }}" onsubmit="return confirm('¿Reportar esta respuesta al equipo?')">@csrf<button class="{{ $boton }}">🚩 Reportar</button></form>
                    @endif
                @endif
                @if ($moderador)
                    <form method="POST" action="{{ route('foro.respuesta.ocultar', $r) }}">@csrf<button class="{{ $boton }}">{{ $r->oculta ? '👁 Mostrar' : '🙈 Ocultar' }}</button></form>
                @endif
                @if ($moderador || $r->user_id === $yo->id)
                    <form method="POST" action="{{ route('foro.respuesta.eliminar', $r) }}" onsubmit="return confirm('¿Eliminar esta respuesta?')">@csrf @method('DELETE')<button class="text-xs text-red-400 hover:text-red-600">🗑 Eliminar</button></form>
                @endif
            </div>
        </article>
    @endforeach
</div>

<div class="mt-8">
    @if ($yo->foro_silenciado)
        <div class="rounded-xl bg-amber-100 p-4 text-sm text-amber-900">Tu cuenta no puede publicar en el foro.</div>
    @elseif ($hilo->cerrado && ! $moderador)
        <div class="rounded-xl bg-slate-200 p-4 text-sm text-slate-600">🔒 Esta pregunta está cerrada y ya no admite respuestas.</div>
    @else
        <form method="POST" action="{{ route('foro.responder', [$materia->slug, $hilo]) }}" class="rounded-2xl bg-white p-6 shadow-sm">
            @csrf
            <label class="mb-1 block text-sm font-semibold" for="cuerpo">Tu respuesta</label>
            <textarea id="cuerpo" name="cuerpo" rows="5" maxlength="5000" required class="w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('cuerpo') }}</textarea>
            @error('cuerpo')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            <button class="mt-3 rounded-lg bg-sky-700 px-5 py-2.5 font-semibold text-white hover:bg-sky-800">Responder</button>
        </form>
    @endif
</div>
@endsection
