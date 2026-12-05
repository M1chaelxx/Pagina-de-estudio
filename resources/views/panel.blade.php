@extends('layouts.app')
@section('titulo', 'Mi panel')
@section('contenido')
@php($rol = auth()->user()->getRoleNames()->first())
<h1 class="text-3xl font-bold">¡Hola, {{ auth()->user()->name }}! 👋</h1>
<p class="mt-2 text-slate-600">Tu rol: <span class="rounded-full bg-sky-100 px-3 py-1 text-sm font-semibold text-sky-700">{{ ucfirst($rol ?? 'sin rol') }}</span></p>

<div class="mt-8 grid gap-4 sm:grid-cols-2">
    @role('admin')
        <a href="{{ route('admin') }}" class="rounded-xl bg-white p-6 shadow-sm hover:shadow-md">⚙️ <b>Administración</b><p class="text-sm text-slate-500">Usuarios, materias y pagos (Etapa 3).</p></a>
    @endrole
    @role('profesor')
        <div class="rounded-xl bg-white p-6 shadow-sm">🎬 <b>Mis materias</b><p class="text-sm text-slate-500">Próximamente.</p></div>
    @endrole
    @role('alumno')
        <div class="rounded-xl bg-white p-6 shadow-sm">📚 <b>Mis materias</b><p class="text-sm text-slate-500">Próximamente (Etapa 5).</p></div>
    @endrole
</div>
@endsection
