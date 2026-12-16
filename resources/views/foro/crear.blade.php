@extends('layouts.app')
@section('sin_decoracion', true)
@section('noindex', true)
@section('titulo', 'Nueva pregunta · '.$materia->nombre)
@section('contenido')
<a href="{{ route('foro.index', $materia->slug) }}" class="text-sm text-sky-700 hover:underline">← Foro de {{ $materia->nombre }}</a>
<h1 class="mt-3 text-3xl font-bold">Hacer una pregunta</h1>
<form method="POST" action="{{ route('foro.guardar', $materia->slug) }}" class="mt-6 max-w-2xl space-y-4 rounded-2xl bg-white p-6 shadow-sm">
    @csrf
    <div>
        <label class="mb-1 block text-sm font-semibold" for="titulo">Título</label>
        <input id="titulo" name="titulo" value="{{ old('titulo') }}" maxlength="150" required placeholder="Ej.: ¿Cómo calculo el límite de x/sen(x)?" class="w-full rounded-lg border border-slate-300 px-3 py-2">
        @error('titulo')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="mb-1 block text-sm font-semibold" for="leccion_id">¿Sobre qué clase? <span class="font-normal text-slate-500">(opcional)</span></label>
        <select id="leccion_id" name="leccion_id" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <option value="">Pregunta general de la materia</option>
            @foreach ($lecciones as $l)<option value="{{ $l->id }}" @selected((int) old('leccion_id', $leccionId) === $l->id)>{{ $l->titulo }}</option>@endforeach
        </select>
        @error('leccion_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="mb-1 block text-sm font-semibold" for="cuerpo">Tu duda</label>
        <textarea id="cuerpo" name="cuerpo" rows="8" maxlength="5000" required placeholder="Cuenta qué intentaste y dónde te trabaste." class="w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('cuerpo') }}</textarea>
        @error('cuerpo')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        <p class="mt-1 text-xs text-slate-500">Texto simple. Sé respetuoso: el equipo puede ocultar publicaciones que no cumplan las normas.</p>
    </div>
    <button class="rounded-lg bg-sky-700 px-5 py-2.5 font-semibold text-white hover:bg-sky-800">Publicar pregunta</button>
</form>
@endsection
