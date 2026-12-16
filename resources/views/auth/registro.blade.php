@extends('layouts.app')
@section('titulo', 'Crear cuenta')
@section('contenido')
<div class="mx-auto max-w-md rounded-2xl bg-white p-8 shadow-sm">
    <h1 class="mb-6 text-2xl font-bold">Crear cuenta</h1>
    <form method="POST" action="{{ route('registro') }}" class="space-y-4">
        @csrf
        @include('auth._campo', ['nombre' => 'name', 'etiqueta' => 'Nombre completo', 'auto' => 'name', 'autofocus' => true])
        @include('auth._campo', ['nombre' => 'email', 'etiqueta' => 'Correo electrónico', 'tipo' => 'email', 'auto' => 'email'])
        @include('auth._campo', ['nombre' => 'password', 'etiqueta' => 'Contraseña (mínimo 8, con letras y números)', 'tipo' => 'password', 'auto' => 'new-password'])
        @include('auth._campo', ['nombre' => 'password_confirmation', 'etiqueta' => 'Repetir contraseña', 'tipo' => 'password', 'auto' => 'new-password'])
        @include('auth._captcha')
        <button class="w-full rounded-lg bg-sky-500 py-2.5 font-semibold text-white hover:bg-sky-600">Crear mi cuenta</button>
    </form>
    <p class="mt-6 text-center text-sm text-slate-500">¿Ya tienes cuenta? <a href="{{ route('login') }}" class="text-sky-600 hover:underline">Ingresar</a></p>
</div>
@endsection
