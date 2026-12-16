@extends('layouts.app')
@section('noindex', true)
@section('titulo', 'Recuperar contraseña')
@section('contenido')
<div class="mx-auto max-w-md rounded-2xl bg-white p-8 shadow-sm">
    <h1 class="mb-2 text-2xl font-bold">Recuperar contraseña</h1>
    <p class="mb-6 text-sm text-slate-500">Escribe tu correo y te enviaremos un enlace para elegir una contraseña nueva.</p>
    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        @include('auth._campo', ['nombre' => 'email', 'etiqueta' => 'Correo electrónico', 'tipo' => 'email', 'auto' => 'email', 'autofocus' => true])
        @include('auth._captcha')
        <button class="w-full rounded-lg bg-sky-700 py-2.5 font-semibold text-white hover:bg-sky-800">Enviar enlace</button>
    </form>
    <p class="mt-6 text-center text-sm"><a href="{{ route('login') }}" class="text-sky-700 hover:underline">Volver a ingresar</a></p>
</div>
@endsection
