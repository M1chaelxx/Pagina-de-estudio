@extends('layouts.app')
@section('descripcion', 'Ingresa a tu cuenta para seguir con tus clases, ejercicios y el foro.')
@section('titulo', 'Ingresar')
@section('contenido')
<div class="mx-auto max-w-md rounded-2xl bg-white p-8 shadow-sm">
    <h1 class="mb-6 text-2xl font-bold">Ingresar</h1>
    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf
        @include('auth._campo', ['nombre' => 'email', 'etiqueta' => 'Correo electrónico', 'tipo' => 'email', 'auto' => 'email', 'autofocus' => true])
        @include('auth._campo', ['nombre' => 'password', 'etiqueta' => 'Contraseña', 'tipo' => 'password', 'auto' => 'current-password'])
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" class="rounded"> Mantener la sesión iniciada</label>
        <button class="w-full rounded-lg bg-sky-700 py-2.5 font-semibold text-white hover:bg-sky-800">Ingresar</button>
    </form>
    <div class="mt-6 flex justify-between text-sm text-slate-500">
        <a href="{{ route('password.request') }}" class="text-sky-700 hover:underline">Olvidé mi contraseña</a>
        <a href="{{ route('registro') }}" class="text-sky-700 hover:underline">Crear cuenta</a>
    </div>
</div>
@endsection
