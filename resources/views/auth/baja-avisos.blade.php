@extends('layouts.app')
@section('noindex', true)
@section('titulo', 'Avisos por correo · '.config('app.name'))
@section('contenido')
<div class="mx-auto max-w-md rounded-2xl bg-white p-8 text-center shadow-sm">
    <div class="text-5xl">✅</div>
    <h1 class="mt-3 text-2xl font-bold">Listo, no te escribiremos más</h1>
    <p class="mt-3 text-sm text-slate-600">Dejaste de recibir novedades, recordatorios y avisos del foro. Seguirás recibiendo los correos de tus pagos y de tu cuenta, que son necesarios.</p>
    <p class="mt-4 text-xs text-slate-500">Si cambias de idea, puedes volver a activarlos desde «Mi panel».</p>
    <a href="{{ route('inicio') }}" class="mt-5 inline-block text-sm text-sky-700 hover:underline">Ir al inicio</a>
</div>
@endsection
