@extends('layouts.app')
@section('titulo', config('app.name').' · Aprende a tu ritmo')
@section('mascota', true)
@section('clase_main', '')

@php
    $degradados = ['from-sky-400 to-indigo-500', 'from-emerald-400 to-sky-500', 'from-pink-400 to-amber-500', 'from-violet-400 to-slate-700'];
    $primeraGratis = $clasesGratis->first();
    $beneficios = [
        ['🎬', 'Clases en video', 'Explicaciones claras y cortas que puedes ver cuando quieras, las veces que quieras.'],
        ['📝', 'Ejercicios con archivos', 'Enunciados y guías descargables para practicar.'],
        ['💬', 'Foro de dudas', 'Pregunta y recibe respuesta de los profesores y de otros alumnos.'],
        ['📄', 'Biblioteca de documentos', 'Apuntes, fórmulas y resúmenes para descargar y estudiar sin conexión.'],
        ['📊', 'Sigue tu progreso', 'Mira qué clases completaste y cuánto te falta de cada materia.'],
        ['📱', 'Desde cualquier lugar', 'Funciona en el celular, la tablet o la computadora.'],
    ];
    $pasos = [['Crea tu cuenta', 'Gratis y en un minuto'], ['Prueba '.$diasDePrueba.' días gratis', 'Sin tarjeta'], ['Estudia y practica', 'Clases, guías y ejercicios'], ['Consulta tus dudas', 'En el foro de cada materia']];
    $apoyo = [
        ['🙋', 'Respuesta de los profesores', 'Las dudas del foro las responden los profesores de cada materia.'],
        ['📄', 'Material para descargar', 'Apuntes, fórmulas y resúmenes en PDF, con tu nombre para que sea solo tuyo.'],
        ['📈', 'Tu avance, a la vista', 'Marca las clases que terminaste y retoma justo donde dejaste.'],
    ];
    $preguntas = [
        ['¿Puedo cancelar cuando quiera?', 'Sí, desde la sección "Suscripción". No hay permanencia.'],
        ['¿Necesito tarjeta para la prueba gratis?', 'No. Solo la pedimos si decides suscribirte.'],
        ['¿Desde qué dispositivos puedo estudiar?', 'Celular, tablet o computadora, con tu mismo usuario.'],
        ['¿Cómo pago desde Argentina?', 'Con Mercado Pago, en pesos: tarjeta, débito o saldo en cuenta.'],
    ];
@endphp

@section('contenido')
{{-- ===== Portada ===== --}}
<section class="relative overflow-hidden bg-gradient-to-b from-sky-100 to-slate-100">
    <div class="blob h-64 w-64 rounded-full bg-sky-200/60" data-blob="0.35" style="top:-60px;right:30%"></div>
    <div class="blob h-44 w-44 rounded-full bg-indigo-200/60" data-blob="0.18" style="bottom:-50px;left:35%"></div>
    <div class="blob text-6xl font-bold text-sky-300/70" data-blob="0.5" style="top:30px;left:46%">∑</div>
    <div class="blob text-6xl font-bold text-sky-300/70" data-blob="0.28" style="bottom:40px;right:6%">π</div>

    <div class="relative z-10 mx-auto grid max-w-6xl items-center gap-10 px-6 py-16 lg:grid-cols-2 lg:py-24">
        <div>
            <span class="mb-4 inline-block rounded-full bg-sky-100 px-3 py-1 text-sm text-sky-700">🎓 Clases, ejercicios y un foro para tus dudas</span>
            <h1 class="text-4xl font-bold leading-tight lg:text-5xl">Aprende a tu ritmo,<br>con clases y ejercicios</h1>
            <p class="mt-4 text-lg text-slate-600">Videos explicados paso a paso, guías en PDF, práctica con ejercicios y un foro donde se resuelven tus dudas.</p>
            <div class="mt-6 flex flex-wrap gap-3">
                <a href="{{ auth()->check() ? route('panel') : route('registro') }}" class="rounded-lg bg-sky-700 px-6 py-3 font-semibold text-white shadow hover:bg-sky-800">{{ auth()->check() ? 'Ir a mi panel' : 'Empezar '.$diasDePrueba.' días gratis' }}</a>
                <a href="{{ $primeraGratis ? route('lecciones.show', [$primeraGratis->materia->slug, $primeraGratis->id]) : route('clase-gratis') }}" class="rounded-lg border border-sky-500 bg-white px-6 py-3 font-semibold text-sky-700 hover:bg-sky-50">▶ Ver una clase de muestra</a>
            </div>
            <p class="mt-3 text-xs text-slate-500">Sin tarjeta · Cancelas cuando quieras</p>
        </div>
        <a href="{{ $primeraGratis ? route('lecciones.show', [$primeraGratis->materia->slug, $primeraGratis->id]) : route('clase-gratis') }}" class="relative flex h-72 items-center justify-center rounded-2xl bg-gradient-to-br from-slate-800 to-slate-600 shadow-xl">
            <span class="flex h-20 w-20 items-center justify-center rounded-full bg-sky-400 text-3xl text-slate-900">▶</span>
            <span class="absolute left-4 top-4 rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-800">Clase gratuita</span>
        </a>
    </div>
</section>

{{-- ===== Cifras (reales; se ocultan si todavía no hay contenido) ===== --}}
@if ($totalClases > 0)
<section class="mx-auto max-w-5xl px-6 pb-8 pt-10">
    <div class="grid grid-cols-3 gap-4 text-center">
        @foreach ([[$materias->count(), 'materias'], [$totalClases, 'clases en video'], [$totalEjercicios, 'ejercicios']] as [$n, $t])
            <div class="rv elevar rounded-2xl bg-white p-5 shadow-sm"><b class="text-3xl text-sky-700">{{ $n }}</b><br><span class="text-sm text-slate-600">{{ $t }}</span></div>
        @endforeach
    </div>
</section>
@endif

{{-- ===== Beneficios ===== --}}
<section class="rv mx-auto max-w-6xl px-6 py-12">
    <h2 class="text-center text-3xl font-bold">Todo lo que necesitas para aprobar</h2>
    <p class="mb-8 mt-2 text-center text-slate-600">Una sola suscripción, todo el material</p>
    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($beneficios as $i => [$icono, $titulo, $texto])
            <div class="rv elevar rounded-2xl bg-white p-6 shadow-sm" data-retardo="{{ ($i % 3) * 100 }}">
                <div class="text-3xl">{{ $icono }}</div>
                <h3 class="mt-3 font-semibold">{{ $titulo }}</h3>
                <p class="mt-1 text-sm text-slate-600">{{ $texto }}</p>
            </div>
        @endforeach
    </div>
</section>

{{-- ===== Materias ===== --}}
<section id="materias" class="rv rv-l bg-white py-14">
    <div class="mx-auto max-w-6xl px-6">
        <h2 class="text-center text-3xl font-bold">Materias disponibles</h2>
        <p class="mb-8 mt-2 text-center text-slate-600">Elige por dónde empezar</p>
        @forelse ($materias as $i => $materia)
            @if ($loop->first)<div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">@endif
            <a href="{{ route('materias.show', $materia->slug) }}" class="elevar block rounded-2xl border border-slate-200 bg-white p-5">
                <div class="mb-3 flex h-24 items-center justify-center rounded-xl bg-gradient-to-br {{ $degradados[$i % 4] }} text-4xl">{{ $materia->icono }}</div>
                <h3 class="font-semibold">{{ $materia->nombre }}</h3>
                <p class="text-sm text-slate-500">{{ $materia->lecciones_publicadas_count }} {{ $materia->lecciones_publicadas_count === 1 ? 'clase' : 'clases' }}</p>
                @if ($clasesGratis->contains('materia_id', $materia->id))
                    <span class="mt-2 inline-block rounded-full bg-green-100 px-3 py-0.5 text-xs text-green-800">Clase gratis</span>
                @endif
            </a>
            @if ($loop->last)</div>@endif
        @empty
            <p class="text-center text-slate-500">Muy pronto vas a encontrar acá las primeras materias.</p>
        @endforelse
    </div>
</section>

{{-- ===== Cómo funciona ===== --}}
<section id="como" class="rv mx-auto max-w-6xl px-6 py-14">
    <h2 class="mb-8 text-center text-3xl font-bold">¿Cómo funciona?</h2>
    <div class="grid gap-6 text-center sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($pasos as $i => [$titulo, $texto])
            <div class="rv" data-retardo="{{ $i * 120 }}">
                <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-sky-700 text-lg font-bold text-white">{{ $i + 1 }}</div>
                <b>{{ $titulo }}</b>
                <p class="mt-1 text-sm text-slate-600">{{ $texto }}</p>
            </div>
        @endforeach
    </div>
</section>

{{-- ===== Plan de apoyo ===== --}}
<section class="rv rv-r bg-slate-900 py-14 text-white">
    <div class="mx-auto max-w-6xl px-6">
        <h2 class="text-center text-3xl font-bold">Plan de apoyo</h2>
        <p class="mb-8 mt-2 text-center text-slate-500">No estás solo: te acompañamos en todo el proceso</p>
        <div class="grid gap-5 md:grid-cols-3">
            @foreach ($apoyo as [$icono, $titulo, $texto])
                <div class="elevar rounded-2xl bg-slate-800 p-6"><div class="text-3xl">{{ $icono }}</div><h3 class="mt-3 font-semibold">{{ $titulo }}</h3><p class="mt-1 text-sm text-slate-400">{{ $texto }}</p></div>
            @endforeach
        </div>
    </div>
</section>

{{-- ===== Profesores (solo si hay) ===== --}}
@if ($profesores->isNotEmpty())
<section class="rv mx-auto max-w-6xl px-6 py-14">
    <h2 class="mb-8 text-center text-3xl font-bold">Tus profesores</h2>
    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($profesores as $profe)
            <div class="elevar rounded-2xl bg-white p-6 text-center shadow-sm">
                <div class="mx-auto mb-3 flex h-16 w-16 items-center justify-center rounded-full bg-sky-100 text-2xl font-bold text-sky-700">{{ mb_strtoupper(mb_substr($profe->name, 0, 1)) }}</div>
                <b>{{ $profe->name }}</b>
                <p class="mt-1 text-sm text-slate-500">{{ $profe->materias->where('publicada', true)->pluck('nombre')->join(' · ') }}</p>
            </div>
        @endforeach
    </div>
</section>
@endif

{{-- ===== Planes ===== --}}
<section id="precios" class="rv bg-white py-14">
    <div class="mx-auto max-w-5xl px-6">
        <h2 class="text-center text-3xl font-bold">Elige tu plan</h2>
        <p class="mb-8 mt-2 text-center text-slate-600">Cancelas cuando quieras</p>
        <div class="grid gap-5 md:grid-cols-3">
            <div class="elevar rounded-2xl border border-slate-200 p-6 text-center">
                <h3 class="font-semibold">Prueba</h3>
                <div class="my-3 text-3xl font-bold">Gratis</div>
                <p class="space-y-1 text-sm text-slate-600">{{ $diasDePrueba }} días de acceso<br>Acceso a todo el contenido<br>Sin tarjeta</p>
                <a href="{{ auth()->check() ? route('panel') : route('registro') }}" class="mt-5 inline-block rounded-lg border border-sky-500 px-5 py-2 font-semibold text-sky-700 hover:bg-sky-50">{{ auth()->check() ? 'Ir a mi panel' : 'Probar' }}</a>
            </div>
            @php($mensual = $planes->firstWhere('clave', 'mensual'))
            @foreach ($planes as $plan)
                @php($gratis = ($mensual && $plan->meses === 12) ? (int) round(12 - $plan->precio / $mensual->precio) : 0)
                <div class="elevar rounded-2xl p-6 text-center {{ $plan->clave === 'mensual' ? 'border-2 border-sky-500 shadow-lg' : 'border border-slate-200' }}">
                    <h3 class="font-semibold">{{ $plan->nombre }} @if ($plan->clave === 'mensual')⭐@endif</h3>
                    <div class="my-3 text-3xl font-bold">{{ $plan->precioFormateado() }}<small class="text-sm font-normal text-slate-500">/{{ $plan->periodo() }}</small></div>
                    <p class="text-sm text-slate-600">
                        Todas las materias<br>Documentos descargables<br>Foro de dudas
                        @if ($gratis >= 1)<br><b class="text-green-700">{{ $gratis }} {{ $gratis === 1 ? 'mes gratis' : 'meses gratis' }}</b>@endif
                    </p>
                    <a href="{{ auth()->check() ? route('suscripcion') : route('registro') }}" class="mt-5 inline-block rounded-lg px-5 py-2 font-semibold {{ $plan->clave === 'mensual' ? 'bg-sky-700 text-white hover:bg-sky-800' : 'border border-sky-500 text-sky-700 hover:bg-sky-50' }}">Suscribirme</a>
                </div>
            @endforeach
        </div>
        <p class="mt-5 text-center text-xs text-slate-500">💳 Pagas con Mercado Pago: tarjeta, débito o saldo en cuenta.</p>
    </div>
</section>

{{-- ===== Preguntas frecuentes ===== --}}
<section class="rv rv-r mx-auto max-w-2xl px-6 py-14">
    <h2 class="mb-6 text-center text-3xl font-bold">Preguntas frecuentes</h2>
    <div class="space-y-3">
        @foreach ($preguntas as [$pregunta, $respuesta])
            <details class="faq rounded-xl bg-white p-4 shadow-sm">
                <summary class="flex items-center justify-between font-semibold">{{ $pregunta }}<span class="mas text-xl text-sky-500">＋</span></summary>
                <p class="mt-2 text-sm text-slate-600">{{ $respuesta }}</p>
            </details>
        @endforeach
    </div>
</section>

{{-- ===== Cierre ===== --}}
<section class="bg-gradient-to-r from-sky-700 to-indigo-700 px-6 py-14 text-center text-white">
    <h2 class="text-3xl font-bold">Empieza hoy: tus primeros {{ $diasDePrueba }} días son gratis</h2>
    <a href="{{ auth()->check() ? route('panel') : route('registro') }}" class="mt-6 inline-block rounded-lg bg-white px-6 py-3 font-semibold text-sky-700 hover:bg-sky-50">{{ auth()->check() ? 'Ir a mi panel' : 'Crear mi cuenta' }}</a>
</section>
@endsection
