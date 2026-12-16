@extends('layouts.app')
@section('titulo', $materia->nombre.' · '.config('app.name'))
@section('descripcion', $materia->descripcion ?: 'Clases y ejercicios de '.$materia->nombre)
@section('contenido')
<a href="{{ route('materias.index') }}" class="text-sm text-sky-700 hover:underline miga">← Todas las materias</a>
<div class="mt-4 flex items-center gap-4">
    <div class="flex h-20 w-20 items-center justify-center rounded-2xl bg-white text-5xl shadow-sm">{{ $materia->icono }}</div>
    <div>
        <h1 class="text-3xl font-bold">{{ $materia->nombre }}</h1>
        @if ($materia->profesor)<p class="text-sm text-slate-500">Profesor: {{ $materia->profesor->name }}</p>@endif
    </div>
</div>
<div class="mt-5">
    @auth
        @if ($tieneAcceso)
            <a href="{{ route('foro.index', $materia->slug) }}" class="inline-block rounded-lg bg-white px-4 py-2 text-sm font-semibold text-sky-700 shadow-sm hover:bg-sky-50">💬 Foro de la materia</a>
        @else
            <span class="inline-block rounded-lg bg-white px-4 py-2 text-sm text-slate-500 shadow-sm">💬 Foro de la materia · {{ auth()->user()->estadoAcceso()['tipo'] === 'sin_verificar' ? 'confirma tu correo para entrar' : 'con suscripción' }}</span>
        @endif
    @endauth
</div>
@if ($materia->descripcion)<p class="mt-5 max-w-2xl text-slate-600">{{ $materia->descripcion }}</p>@endif

<h2 class="mb-4 mt-10 text-xl font-semibold">Clases</h2>
@if ($lecciones->isEmpty())
    <div class="rv rounded-2xl bg-white p-8 text-center text-slate-500 shadow-sm">Todavía no hay clases publicadas en esta materia.</div>
@else
    <div class="space-y-3">
        @foreach ($lecciones as $i => $leccion)
            <a href="{{ route('lecciones.show', [$materia->slug, $leccion->id]) }}" class="rv elevar flex items-center gap-4 rounded-xl bg-white p-4 shadow-sm" data-retardo="{{ min($i, 5) * 80 }}">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full {{ $leccion->es_gratis ? 'bg-green-100 text-green-700' : 'bg-slate-100 text-slate-500' }} font-semibold">{{ $loop->iteration }}</span>
                <span class="flex-1">
                    <b>{{ $leccion->titulo }}</b>
                    <span class="block text-xs text-slate-500">
                        @if ($leccion->duracion_minutos){{ $leccion->duracion_minutos }} min · @endif{{ $leccion->ejercicios_publicados_count }} {{ $leccion->ejercicios_publicados_count === 1 ? 'ejercicio' : 'ejercicios' }}
                    </span>
                </span>
                @if ($completadas->contains($leccion->id))
                    <span class="rounded-full bg-green-100 px-3 py-1 text-xs text-green-800">✓ Completada</span>
                @elseif ($leccion->es_gratis)
                    <span class="rounded-full bg-green-100 px-3 py-1 text-xs text-green-800">Gratis</span>
                @elseif (! $tieneAcceso)
                    <span class="text-slate-500" title="Con suscripción">🔒</span>
                @endif
            </a>
        @endforeach
    </div>
@endif
@endsection
