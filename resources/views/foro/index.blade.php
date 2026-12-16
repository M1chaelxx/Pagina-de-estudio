@extends('layouts.app')
@section('sin_decoracion', true)
@section('noindex', true)
@section('titulo', 'Foro de '.$materia->nombre.' · '.config('app.name'))
@section('contenido')
<a href="{{ route('materias.show', $materia->slug) }}" class="text-sm text-sky-700 hover:underline">← {{ $materia->icono }} {{ $materia->nombre }}</a>
<div class="mt-3 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-balance text-3xl font-bold">💬 Foro de {{ $materia->nombre }}</h1>
        @if (auth()->user()->foro_silenciado)
            <p class="mt-1 text-sm text-slate-500">Puedes leer las preguntas y respuestas. Si crees que tu cuenta fue silenciada por error, <a href="{{ route('contacto') }}" class="text-sky-700 underline">escríbenos desde Contacto</a>.</p>
        @else
            <p class="mt-1 text-sm text-slate-500">Haz tus preguntas y ayuda a tus compañeros. El equipo docente responde y modera.</p>
        @endif
    </div>
    @if (auth()->user()->foro_silenciado)
        <span class="rounded-lg bg-amber-100 px-4 py-2 text-sm text-amber-900">Tu cuenta solo puede leer el foro.</span>
    @else
        <a href="{{ route('foro.crear', ['slug' => $materia->slug, 'leccion' => $leccionId]) }}" class="rounded-lg bg-sky-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-sky-800">+ Hacer una pregunta</a>
    @endif
</div>

<form method="GET" class="mt-6 grid gap-3 rounded-2xl bg-white p-4 shadow-sm sm:grid-cols-[1fr_auto_auto_auto]">
    <input type="search" aria-label="Buscar en el foro" name="q" value="{{ $buscar }}" placeholder="Buscar en el foro…" maxlength="100" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
    <select aria-label="Filtrar por estado" name="estado" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <option value="">Todas</option>
        <option value="sin_resolver" @selected($estado === 'sin_resolver')>Sin resolver</option>
        <option value="resueltas" @selected($estado === 'resueltas')>Resueltas</option>
        <option value="sin_respuestas" @selected($estado === 'sin_respuestas')>Sin respuestas</option>
    </select>
    <select aria-label="Filtrar por clase" name="leccion" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <option value="">Todas las clases</option>
        @foreach ($lecciones as $l)<option value="{{ $l->id }}" @selected($leccionId === $l->id)>{{ \Illuminate\Support\Str::limit($l->titulo, 40) }}</option>@endforeach
    </select>
    <button class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Filtrar</button>
</form>

<div class="mt-6 space-y-3">
    @forelse ($hilos as $hilo)
        <a href="{{ route('foro.hilo', [$materia->slug, $hilo]) }}" class="block rounded-xl bg-white p-4 shadow-sm transition hover:shadow-md {{ $hilo->oculto ? 'opacity-60' : '' }}">
            <div class="flex flex-wrap items-center gap-2">
                @if ($hilo->fijado)<span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs text-amber-800">📌 Fijada</span>@endif
                @if ($hilo->estaResuelto())<span class="rounded-full bg-green-100 px-2 py-0.5 text-xs text-green-800">✅ Resuelta</span>@endif
                @if ($hilo->cerrado)<span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600">🔒 Cerrada</span>@endif
                @if ($moderador && $hilo->oculto)<span class="rounded-full bg-red-100 px-2 py-0.5 text-xs text-red-800">🙈 Oculta</span>@endif
                @if ($moderador && $hilo->reportes > 0)<span class="rounded-full bg-red-100 px-2 py-0.5 text-xs text-red-800">🚩 {{ $hilo->reportes }}</span>@endif
                <b class="text-slate-800">{{ $hilo->titulo }}</b>
            </div>
            <p class="mt-1 line-clamp-2 text-sm text-slate-500">{{ \Illuminate\Support\Str::limit($hilo->cuerpo, 160) }}</p>
            <p class="mt-2 text-xs text-slate-500">
                {{ $hilo->autor->name }} · {{ \App\Support\Tiempo::hace($hilo->ultima_actividad_en) }} ·
                {{ $hilo->respuestas_visibles_count }} {{ $hilo->respuestas_visibles_count === 1 ? 'respuesta' : 'respuestas' }}
                @if ($hilo->leccion) · 🎬 {{ \Illuminate\Support\Str::limit($hilo->leccion->titulo, 40) }}@endif
            </p>
        </a>
    @empty
        <div class="rounded-2xl bg-white p-8 text-center text-slate-500 shadow-sm">
            @if ($buscar !== '' || $estado !== '' || $leccionId)
                No hay preguntas con esos filtros.
            @else
                Todavía no hay preguntas en esta materia. ¡Sé el primero en preguntar!
            @endif
        </div>
    @endforelse
</div>
<div class="mt-6">{{ $hilos->links() }}</div>
@endsection
