@extends('layouts.app')
@section('titulo', $articulo->titulo.' · Blog')
@section('descripcion', $articulo->extracto ?: $articulo->titulo)
@section('contenido')
<a href="{{ route('blog.index') }}" class="text-sm text-sky-700 hover:underline miga">← Volver al blog</a>
<article class="mx-auto mt-4 max-w-3xl rounded-2xl bg-white p-8 shadow-sm">
    @if ($articulo->categoria)<span class="rounded-full bg-sky-100 px-3 py-0.5 text-xs text-sky-700">{{ $articulo->categoria }}</span>@endif
    <h1 class="mt-3 text-3xl font-bold">{{ $articulo->titulo }}</h1>
    <p class="mt-1 text-xs text-slate-500">{{ ($articulo->publicado_en ?? $articulo->created_at)->translatedFormat('d \d\e F \d\e Y') }}</p>
    <div class="prose mt-6 max-w-none text-slate-700">{!! $articulo->contenidoHtml() !!}</div>
</article>
@endsection
