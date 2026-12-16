@extends('layouts.app')
@section('descripcion', 'Elige una materia y empieza a estudiar con clases en video, ejercicios y documentos.')
@section('titulo', 'Materias · '.config('app.name'))
@section('contenido')
@php($degradados = ['from-sky-400 to-indigo-500', 'from-emerald-400 to-sky-500', 'from-pink-400 to-amber-500', 'from-violet-400 to-slate-700'])
<h1 class="text-3xl font-bold">Materias</h1>
<p class="mb-8 mt-2 text-slate-600">Elige una materia para ver sus clases.</p>
@if ($materias->isEmpty())
    <div class="rv rounded-2xl bg-white p-10 text-center text-slate-500 shadow-sm">Muy pronto vas a encontrar acá las primeras materias.</div>
@else
    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($materias as $i => $materia)
            <a href="{{ route('materias.show', $materia->slug) }}" class="rv elevar block rounded-2xl bg-white p-5 shadow-sm" data-retardo="{{ ($i % 3) * 100 }}">
                <div class="mb-3 flex h-28 items-center justify-center rounded-xl bg-gradient-to-br {{ $degradados[$i % 4] }} text-5xl">{{ $materia->icono }}</div>
                <h2 class="text-lg font-semibold">{{ $materia->nombre }}</h2>
                @if ($materia->descripcion)<p class="mt-1 line-clamp-2 text-sm text-slate-600">{{ $materia->descripcion }}</p>@endif
                <p class="mt-3 text-xs text-slate-500">{{ $materia->lecciones_publicadas_count }} {{ $materia->lecciones_publicadas_count === 1 ? 'clase' : 'clases' }}@if ($materia->profesor) · {{ $materia->profesor->name }}@endif</p>
            </a>
        @endforeach
    </div>
@endif
@endsection
