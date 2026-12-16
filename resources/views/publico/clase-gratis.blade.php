@extends('layouts.app')
@section('descripcion', 'Mira clases gratuitas de muestra, sin crear cuenta.')
@section('titulo', 'Clases gratis · '.config('app.name'))
@section('contenido')
<h1 class="text-3xl font-bold">Clases gratis</h1>
<p class="mb-8 mt-2 max-w-2xl text-slate-600">Mira cómo son nuestras clases antes de suscribirte. Cada materia tiene una clase abierta para todos.</p>
@if ($clases->isEmpty())
    <div class="rv rounded-2xl bg-white p-10 text-center text-slate-500 shadow-sm">Todavía no hay clases gratuitas publicadas. ¡Vuelve pronto!</div>
@else
    <div class="grid gap-5 sm:grid-cols-2">
        @foreach ($clases as $i => $clase)
            <a href="{{ route('lecciones.show', [$clase->materia->slug, $clase->id]) }}" class="rv elevar flex gap-4 rounded-2xl bg-white p-5 shadow-sm" data-retardo="{{ ($i % 2) * 100 }}">
                <div class="flex h-20 w-28 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-slate-800 to-slate-600 text-2xl text-sky-300">▶</div>
                <div>
                    <span class="text-xs text-slate-500">{{ $clase->materia->icono }} {{ $clase->materia->nombre }}</span>
                    <h2 class="font-semibold">{{ $clase->titulo }}</h2>
                    @if ($clase->duracion_minutos)<span class="text-xs text-slate-500">{{ $clase->duracion_minutos }} min</span>@endif
                </div>
            </a>
        @endforeach
    </div>
    <div class="rv mt-10 rounded-2xl bg-gradient-to-r from-sky-700 to-indigo-700 p-8 text-center text-white">
        <h2 class="text-2xl font-bold">¿Te gustó? Accede a todo</h2>
        <a href="{{ route('registro') }}" class="mt-4 inline-block rounded-lg bg-white px-6 py-3 font-semibold text-sky-700">Empezar {{ config('estudio.dias_de_prueba') }} días gratis</a>
    </div>
@endif
@endsection
