@extends('layouts.app')
@section('descripcion', 'Escríbenos: te respondemos a la brevedad.')
@section('titulo', 'Contacto · '.config('app.name'))
@section('contenido')
<h1 class="text-3xl font-bold">Contacto</h1>
<p class="mb-8 mt-2 text-slate-600">¿Tienes una duda antes de empezar? Escríbenos.</p>
<div class="grid gap-6 lg:grid-cols-[1fr_320px]">
    <form method="POST" action="{{ route('contacto.enviar') }}" class="rv space-y-4 rounded-2xl bg-white p-6 shadow-sm">
        @csrf
        <div class="hidden" aria-hidden="true"><label>No completar<input type="text" name="sitio_web" tabindex="-1" autocomplete="off"></label></div>
        @include('auth._campo', ['nombre' => 'nombre', 'etiqueta' => 'Nombre', 'auto' => 'name'])
        @include('auth._campo', ['nombre' => 'email', 'etiqueta' => 'Correo electrónico', 'tipo' => 'email', 'auto' => 'email'])
        <div>
            <label for="mensaje" class="mb-1 block text-sm font-semibold">Mensaje</label>
            <textarea id="mensaje" name="mensaje" rows="5" required class="w-full rounded-lg border border-slate-300 px-3 py-2 outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-200 @error('mensaje') border-red-400 @enderror">{{ old('mensaje') }}</textarea>
            @error('mensaje')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        @include('auth._captcha')
        <button class="rounded-lg bg-sky-700 px-6 py-2.5 font-semibold text-white hover:bg-sky-800">Enviar mensaje</button>
    </form>
    <aside class="rv rv-r space-y-4">
        @if ($whatsapp)
            <div class="rounded-2xl bg-white p-6 shadow-sm">
                <h2 class="font-semibold">Escríbenos por WhatsApp</h2>
                <p class="mb-3 mt-1 text-sm text-slate-600">Respondemos de lunes a viernes.</p>
                <a href="https://wa.me/{{ preg_replace('/\D/', '', $whatsapp) }}" target="_blank" rel="noopener" class="inline-block rounded-lg bg-green-500 px-5 py-2 font-semibold text-white hover:bg-green-600">💬 Abrir WhatsApp</a>
            </div>
        @endif
        <div class="rounded-2xl bg-white p-6 text-sm text-slate-600 shadow-sm">
            <h2 class="mb-2 font-semibold text-slate-800">Otros datos</h2>
            <p>📧 {{ config('estudio.email_contacto') }}</p>
        </div>
    </aside>
</div>
@endsection
