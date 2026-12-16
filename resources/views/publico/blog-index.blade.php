@extends('layouts.app')
@section('descripcion', 'Consejos de estudio y novedades de la plataforma.')
@section('titulo', 'Blog · '.config('app.name'))
@section('contenido')
<h1 class="text-3xl font-bold">Blog y recursos</h1>
<p class="mb-6 mt-2 text-slate-600">Consejos para estudiar mejor y material abierto para todos.</p>

@if ($categorias->isNotEmpty())
    <div class="mb-8 flex flex-wrap gap-2 text-sm">
        <a href="{{ route('blog.index') }}" class="rounded-full px-4 py-1 {{ $categoria ? 'bg-white text-slate-600' : 'bg-sky-700 text-white' }}">Todos</a>
        @foreach ($categorias as $cat)
            <a href="{{ route('blog.index', ['categoria' => $cat]) }}" class="rounded-full px-4 py-1 {{ $categoria === $cat ? 'bg-sky-700 text-white' : 'bg-white text-slate-600' }}">{{ $cat }}</a>
        @endforeach
    </div>
@endif

@if ($articulos->isEmpty())
    <div class="rv rounded-2xl bg-white p-10 text-center text-slate-500 shadow-sm">Todavía no hay artículos publicados.</div>
@else
    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($articulos as $i => $articulo)
            <a href="{{ route('blog.show', $articulo->slug) }}" class="rv elevar block rounded-2xl bg-white p-5 shadow-sm" data-retardo="{{ ($i % 3) * 100 }}">
                @if ($articulo->categoria)<span class="rounded-full bg-sky-100 px-3 py-0.5 text-xs text-sky-700">{{ $articulo->categoria }}</span>@endif
                <h2 class="mt-3 font-semibold">{{ $articulo->titulo }}</h2>
                @if ($articulo->extracto)<p class="mt-1 text-sm text-slate-600">{{ $articulo->extracto }}</p>@endif
                <p class="mt-3 text-xs text-slate-500">{{ ($articulo->publicado_en ?? $articulo->created_at)->translatedFormat('d \d\e F \d\e Y') }}</p>
            </a>
        @endforeach
    </div>
    <div class="mt-8">{{ $articulos->links() }}</div>
@endif
@endsection
