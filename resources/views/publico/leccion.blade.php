@extends('layouts.app')
@section('titulo', $leccion->titulo.' · '.$materia->nombre)
@section('contenido')
<a href="{{ route('materias.show', $materia->slug) }}" class="text-sm text-sky-600 hover:underline">← {{ $materia->icono }} {{ $materia->nombre }}</a>
<div class="mt-3 flex flex-wrap items-center gap-3">
    <h1 class="text-3xl font-bold">{{ $leccion->titulo }}</h1>
    @if ($leccion->es_gratis)<span class="rounded-full bg-green-100 px-3 py-1 text-xs text-green-800">Clase gratuita</span>@endif
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-[1fr_320px]">
    <div>
        @if ($abierta)
            <div class="flex h-80 items-center justify-center rounded-2xl bg-gradient-to-br from-slate-800 to-slate-600 text-center text-white shadow-lg">
                <div>
                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-sky-400 text-2xl text-slate-900">▶</div>
                    <p class="mt-3 text-sm text-slate-300">El video de esta clase estará disponible muy pronto.</p>
                </div>
            </div>
            @if ($leccion->descripcion)
                <div class="rv mt-5 rounded-2xl bg-white p-6 shadow-sm"><h2 class="mb-2 font-semibold">De qué trata esta clase</h2><p class="text-sm leading-relaxed text-slate-600">{{ $leccion->descripcion }}</p></div>
            @endif

            @foreach ($ejercicios as $ejercicio)
                <div class="rv mt-5 rounded-2xl bg-white p-6 shadow-sm">
                    <h2 class="mb-2 font-semibold">📝 {{ $ejercicio->titulo }}</h2>
                    @if (filled($ejercicio->enunciado))
                        <div class="prose prose-sm max-w-none text-slate-700">{!! \Filament\Forms\Components\RichEditor\RichContentRenderer::make($ejercicio->enunciado)->toHtml() !!}</div>
                    @endif
                    @if (! empty($ejercicio->archivos))
                        <p class="mt-3 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-500">📎 Incluye {{ count($ejercicio->archivos) }} {{ count($ejercicio->archivos) === 1 ? 'archivo' : 'archivos' }} para descargar (disponible con tu cuenta).</p>
                    @endif
                </div>
            @endforeach
        @else
            <div class="rv rounded-2xl bg-white p-10 text-center shadow-sm">
                <div class="text-5xl">🔒</div>
                <h2 class="mt-3 text-xl font-semibold">Esta clase es para suscriptores</h2>
                <p class="mx-auto mt-2 max-w-md text-sm text-slate-600">Prueba {{ config('estudio.dias_de_prueba') }} días gratis y accede a todas las clases, ejercicios y documentos.</p>
                <a href="{{ route('registro') }}" class="mt-5 inline-block rounded-lg bg-sky-500 px-6 py-3 font-semibold text-white hover:bg-sky-600">Desbloquear todo · {{ config('estudio.dias_de_prueba') }} días gratis</a>
                <p class="mt-3 text-xs text-slate-500">¿Quieres ver cómo son las clases? <a href="{{ route('clase-gratis') }}" class="text-sky-600 hover:underline">Mira las clases gratuitas</a>.</p>
            </div>
        @endif
    </div>

    <aside class="rv rv-r h-fit rounded-2xl bg-white p-5 shadow-sm">
        <h2 class="mb-3 font-semibold">Clases de {{ $materia->nombre }}</h2>
        <div class="space-y-1 text-sm">
            @foreach ($siguientes as $otra)
                <a href="{{ route('lecciones.show', [$materia->slug, $otra->id]) }}" class="flex items-center gap-2 rounded-lg px-2 py-2 hover:bg-slate-50 {{ $otra->id === $leccion->id ? 'bg-sky-50 font-semibold' : '' }}">
                    <span class="w-5 text-center text-xs text-slate-400">{{ $loop->iteration }}</span>
                    <span class="flex-1">{{ $otra->titulo }}</span>
                    {!! $otra->es_gratis ? '<span class="text-xs text-green-600">Gratis</span>' : '<span class="text-slate-300">🔒</span>' !!}
                </a>
            @endforeach
        </div>
    </aside>
</div>
@endsection
