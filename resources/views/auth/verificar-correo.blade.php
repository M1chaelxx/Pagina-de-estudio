@extends('layouts.app')
@section('noindex', true)
@section('titulo', 'Confirma tu correo · '.config('app.name'))
@section('contenido')
<div class="mx-auto max-w-md rounded-2xl bg-white p-8 text-center shadow-sm">
    <div class="text-5xl">📬</div>
    <h1 class="mt-3 text-2xl font-bold">Revisa tu correo</h1>
    <p class="mt-3 text-sm text-slate-600">
        Te enviamos un enlace a <b>{{ auth()->user()->email }}</b>. Confírmalo para activar tu prueba gratuita y entrar a las clases.
    </p>
    <form method="POST" action="{{ route('verification.send') }}" class="mt-6">
        @csrf
        <button class="rounded-lg bg-sky-700 px-5 py-2.5 font-semibold text-white hover:bg-sky-800">Reenviar el correo</button>
    </form>
    <p class="mt-4 text-xs text-slate-500">¿No llega? Mira la carpeta de spam o revisa que el correo esté bien escrito.</p>
    <form method="POST" action="{{ route('logout') }}" class="mt-4">@csrf<button class="text-xs text-slate-500 hover:text-red-500">Salir y usar otro correo</button></form>
</div>
@endsection
