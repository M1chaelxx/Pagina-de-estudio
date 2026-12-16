@extends('layouts.app')
@section('noindex', true)
@section('titulo', 'Nueva contraseña')
@section('contenido')
<div class="mx-auto max-w-md rounded-2xl bg-white p-8 shadow-sm">
    <h1 class="mb-6 text-2xl font-bold">Elegir nueva contraseña</h1>
    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        @include('auth._campo', ['nombre' => 'email', 'etiqueta' => 'Correo electrónico', 'tipo' => 'email', 'auto' => 'email', 'valor' => $email])
        @include('auth._campo', ['nombre' => 'password', 'etiqueta' => 'Contraseña nueva (mínimo 8, con letras y números)', 'tipo' => 'password', 'auto' => 'new-password', 'autofocus' => true])
        @include('auth._campo', ['nombre' => 'password_confirmation', 'etiqueta' => 'Repetir contraseña', 'tipo' => 'password', 'auto' => 'new-password'])
        <button class="w-full rounded-lg bg-sky-700 py-2.5 font-semibold text-white hover:bg-sky-800">Guardar contraseña</button>
    </form>
</div>
@endsection
