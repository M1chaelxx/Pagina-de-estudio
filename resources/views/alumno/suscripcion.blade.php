@extends('layouts.app')
@section('sin_decoracion', true)
@section('noindex', true)
@section('titulo', 'Mi suscripción · '.config('app.name'))
@section('contenido')
@php
    $tipo = $acceso['tipo'];
    $hasta = $acceso['hasta'];
    $dias = $hasta ? max(0, (int) ceil(now()->diffInDays($hasta, false))) : 0;
    $fecha = fn ($d) => $d?->translatedFormat('j \d\e F \d\e Y');
    $estados = ['aprobado' => ['Aprobado', 'bg-green-100 text-green-800'], 'rechazado' => ['Rechazado', 'bg-red-100 text-red-800'], 'pendiente' => ['Pendiente', 'bg-amber-100 text-amber-800']];
@endphp

<h1 class="text-3xl font-bold">Mi suscripción</h1>

{{-- ===== Estado actual ===== --}}
<div class="rv mt-6 rounded-2xl bg-white p-6 shadow-sm">
    @switch($tipo)
        @case('equipo')
            <span class="rounded-full bg-sky-100 px-3 py-1 text-sm font-semibold text-sky-700">Cuenta del equipo</span>
            <p class="mt-3 text-slate-600">Tienes acceso completo a todo el contenido. No necesitas una suscripción.</p>
            @break
        @case('suscripcion')
            <span class="rounded-full bg-green-100 px-3 py-1 text-sm font-semibold text-green-800">● Suscripción activa</span>
            <h2 class="mt-3 text-xl font-semibold">Plan {{ $actual->plan->nombre }} · {{ $actual->plan->precioFormateado() }}/{{ $actual->plan->periodo() }}</h2>
            <p class="mt-2 text-sm text-slate-600">
                @if ($actual->proximo_cobro)Próximo cobro: <b>{{ $fecha($actual->proximo_cobro) }}</b>.@endif
                Acceso pagado hasta el <b>{{ $fecha($hasta) }}</b>.
            </p>
            <form method="POST" action="{{ route('suscripcion.cancelar') }}" class="mt-4" onsubmit="return confirm('¿Cancelar tu suscripción? Conservarás el acceso hasta la fecha ya pagada y no se te volverá a cobrar.')">
                @csrf
                <button class="rounded-lg border border-red-300 px-4 py-2 text-sm font-semibold text-red-600 hover:bg-red-50">Cancelar suscripción</button>
            </form>
            @break
        @case('cancelada')
            <span class="rounded-full bg-amber-100 px-3 py-1 text-sm font-semibold text-amber-800">Suscripción cancelada</span>
            <p class="mt-3 text-slate-600">No se te volverá a cobrar. Conservas el acceso hasta el <b>{{ $fecha($hasta) }}</b>.</p>
            @break
        @case('cortesia')
            <span class="rounded-full bg-sky-100 px-3 py-1 text-sm font-semibold text-sky-700">Acceso de cortesía</span>
            <p class="mt-3 text-slate-600">Tienes acceso completo hasta el <b>{{ $fecha($hasta) }}</b>.</p>
            @break
        @case('prueba')
            <span class="rounded-full bg-sky-100 px-3 py-1 text-sm font-semibold text-sky-700">Prueba gratuita</span>
            <h2 class="mt-3 text-xl font-semibold">Te {{ $dias === 1 ? 'queda' : 'quedan' }} {{ $dias }} {{ $dias === 1 ? 'día' : 'días' }}</h2>
            <p class="mt-1 text-sm text-slate-600">Tienes acceso completo hasta el {{ $fecha($hasta) }}. Para seguir después, elige un plan.</p>
            @break
        @case('pago_pendiente')
            <span class="rounded-full bg-red-100 px-3 py-1 text-sm font-semibold text-red-800">No pudimos confirmar tu pago</span>
            <p class="mt-3 text-slate-600">Tu último cobro no se completó. Revisa tu medio de pago en Mercado Pago o vuelve a suscribirte para recuperar el acceso.</p>
            @break
        @case('sin_verificar')
            <span class="rounded-full bg-amber-100 px-3 py-1 text-sm font-semibold text-amber-800">Falta confirmar tu correo</span>
            <p class="mt-3 text-slate-600">Confirma tu correo para activar tu prueba gratuita y poder suscribirte.</p>
            <a href="{{ route('verification.notice') }}" class="mt-4 inline-block rounded-lg bg-sky-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-sky-800">Confirmar mi correo</a>
            @break
        @default
            <span class="rounded-full bg-slate-100 px-3 py-1 text-sm font-semibold text-slate-600">Sin plan</span>
            <p class="mt-3 text-slate-600">
                @if ($hasta && $hasta->isPast())Tu prueba gratuita terminó el {{ $fecha($hasta) }}. @endif
                Elige un plan para acceder a todas las clases, ejercicios y documentos.
            </p>
    @endswitch
</div>

{{-- ===== Planes ===== --}}
@if ($puedeSuscribirse)
    <h2 class="mb-4 mt-10 text-xl font-semibold">{{ in_array($tipo, ['cancelada', 'prueba', 'cortesia'], true) ? 'Elige tu plan' : 'Planes' }}</h2>
    <div class="grid gap-5 sm:grid-cols-2">
        @foreach ($planes as $i => $plan)
            <div class="rv elevar rounded-2xl bg-white p-6 text-center shadow-sm {{ $plan->clave === 'mensual' ? 'border-2 border-sky-500' : '' }}" data-retardo="{{ $i * 100 }}">
                <h3 class="font-semibold">{{ $plan->nombre }}</h3>
                <div class="my-3 text-3xl font-bold">{{ $plan->precioFormateado() }}<small class="text-sm font-normal text-slate-500">/{{ $plan->periodo() }}</small></div>
                @php($mensualRef = $planes->firstWhere('clave', 'mensual'))
                @php($mesesGratis = ($mensualRef && $plan->meses === 12) ? (int) round(12 - $plan->precio / $mensualRef->precio) : 0)
                <p class="text-sm text-slate-600">
                    Todas las materias<br>Documentos descargables<br>Cancelas cuando quieras
                    @if ($mesesGratis >= 1)<br><b class="text-green-700">{{ $mesesGratis }} {{ $mesesGratis === 1 ? 'mes gratis' : 'meses gratis' }}</b>@endif
                </p>
                @if ($pagosHabilitados)
                    <form method="POST" action="{{ route('suscripcion.suscribir', $plan->clave) }}" class="mt-5">
                        @csrf
                        <button class="rounded-lg bg-sky-700 px-6 py-2.5 font-semibold text-white hover:bg-sky-800">Suscribirme con Mercado Pago</button>
                    </form>
                @else
                    <p class="mt-5 rounded-lg bg-slate-100 px-3 py-2 text-xs text-slate-500">Los pagos todavía no están habilitados.</p>
                @endif
            </div>
        @endforeach
    </div>
    <p class="mt-4 text-center text-xs text-slate-500">💳 El pago se hace en Mercado Pago. No guardamos los datos de tu tarjeta.</p>

    <div class="rv mt-8 rounded-2xl bg-white p-6 text-sm text-slate-600 shadow-sm">
        <h3 class="mb-2 font-semibold text-slate-800">¿Cómo funciona?</h3>
        <ul class="list-disc space-y-1.5 pl-5">
            <li>Tu prueba gratuita no pide tarjeta: cuando termina, <b>no se cobra nada</b> hasta que tú elijas un plan.</li>
            <li>Al suscribirte, Mercado Pago cobra automáticamente cada {{ $planes->contains('meses', 12) ? 'mes o año, según el plan' : 'mes' }}.</li>
            <li>Puedes cancelar cuando quieras desde esta misma página: conservas el acceso hasta el final del período ya pagado y no se te vuelve a cobrar.</li>
            <li>Si un cobro falla, te avisamos por correo y tienes unos días para regularizarlo antes de perder el acceso.</li>
        </ul>
    </div>
@endif

{{-- ===== Historial de pagos ===== --}}
@if ($pagos->isNotEmpty())
    <h2 class="mb-3 mt-10 text-xl font-semibold">Historial de pagos</h2>
    <div class="rv overflow-hidden rounded-2xl bg-white shadow-sm">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-500"><tr><th class="px-4 py-3 font-medium">Fecha</th><th class="px-4 py-3 font-medium">Monto</th><th class="px-4 py-3 font-medium">Estado</th></tr></thead>
            <tbody>
                @foreach ($pagos as $pago)
                    @php([$texto, $clase] = $estados[$pago->estado] ?? [$pago->estado, 'bg-slate-100 text-slate-600'])
                    <tr class="border-t border-slate-100">
                        <td class="px-4 py-3">{{ $pago->pagado_en?->format('d/m/Y') ?? '—' }}</td>
                        <td class="px-4 py-3">${{ number_format($pago->monto, 0, ',', '.') }}</td>
                        <td class="px-4 py-3"><span class="rounded-full px-3 py-0.5 text-xs {{ $clase }}">{{ $texto }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection
