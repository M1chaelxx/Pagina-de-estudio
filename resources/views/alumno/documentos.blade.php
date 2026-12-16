@extends('layouts.app')
@section('sin_decoracion', true)
@section('noindex', true)
@section('titulo', 'Documentos · '.config('app.name'))
@section('contenido')
@php($iconos = ['pdf' => '📕', 'doc' => '📘', 'docx' => '📘', 'xls' => '📗', 'xlsx' => '📗', 'ppt' => '📙', 'pptx' => '📙'])
<h1 class="text-3xl font-bold">Documentos y guías</h1>
<p class="mb-6 mt-2 text-slate-600">Apuntes, fórmulas y resúmenes para descargar.</p>

<form method="GET" class="mb-8 flex gap-2">
    <input aria-label="Buscar documentos" name="q" value="{{ $buscar }}" placeholder="🔎 Buscar documento…" class="w-full max-w-sm rounded-lg border border-slate-300 bg-white px-3 py-2 outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-200">
    <button class="rounded-lg bg-sky-700 px-4 py-2 font-semibold text-white hover:bg-sky-800">Buscar</button>
    @if ($buscar !== '')<a href="{{ route('documentos.index') }}" class="px-3 py-2 text-sm text-slate-500 hover:underline">Limpiar</a>@endif
</form>

@forelse ($documentos as $materia => $lista)
    <h2 class="mb-3 mt-6 text-lg font-semibold">{{ $materia }}</h2>
    <div class="rv rounded-2xl bg-white p-2 shadow-sm">
        @foreach ($lista as $doc)
            <a href="{{ route('documentos.descargar', $doc) }}" class="flex items-center gap-3 rounded-xl px-4 py-3 hover:bg-slate-50">
                <span class="text-2xl">{{ $iconos[strtolower(pathinfo($doc->nombre_original ?? $doc->archivo, PATHINFO_EXTENSION))] ?? '📄' }}</span>
                <span class="flex-1">
                    <b class="text-sm">{{ $doc->titulo }}</b>
                    @if ($doc->descripcion)<span class="block text-xs text-slate-500">{{ $doc->descripcion }}</span>@endif
                </span>
                @if ($doc->tamano)<span class="hidden text-xs text-slate-500 sm:block">{{ \Illuminate\Support\Number::fileSize($doc->tamano) }}</span>@endif
                <span class="text-sm text-sky-700">Descargar</span>
            </a>
        @endforeach
    </div>
@empty
    <div class="rv rounded-2xl bg-white p-10 text-center text-slate-500 shadow-sm">{{ $buscar !== '' ? 'No encontramos documentos con esa búsqueda.' : 'Todavía no hay documentos publicados.' }}</div>
@endforelse
@endsection
