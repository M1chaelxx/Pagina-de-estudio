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
            @if ($urlVideoPropio)
                <div id="reproductor" class="relative overflow-hidden rounded-2xl bg-black shadow-lg">
                    <video controls playsinline preload="metadata" controlsList="nodownload nofullscreen" disablePictureInPicture
                           class="aspect-video w-full" src="{{ $urlVideoPropio }}" oncontextmenu="return false">
                        Tu navegador no puede reproducir este video.
                    </video>
                    @auth
                        {{-- Marca con el nombre del alumno: disuade de compartir grabaciones. Cambia de lugar cada pocos segundos. --}}
                        <div id="marca-video" aria-hidden="true"
                             style="position:absolute;left:8%;top:12%;max-width:60%;pointer-events:none;user-select:none;z-index:5;color:rgba(255,255,255,.38);text-shadow:0 1px 3px rgba(0,0,0,.6);font:600 14px/1.2 system-ui,sans-serif;transition:left 1.2s ease,top 1.2s ease;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ auth()->user()->name }}</div>
                        <button type="button" id="pantalla-completa" title="Pantalla completa" aria-label="Pantalla completa"
                                style="display:none;position:absolute;right:10px;top:10px;z-index:6;width:34px;height:34px;border:0;border-radius:8px;background:rgba(0,0,0,.45);color:#fff;font-size:18px;line-height:34px;cursor:pointer;">⛶</button>
                        <div id="aviso-pantalla" style="display:none;position:absolute;left:50%;top:14px;transform:translateX(-50%);z-index:7;background:rgba(0,0,0,.75);color:#fff;font:500 13px system-ui,sans-serif;padding:8px 12px;border-radius:8px;">Para ver en pantalla completa usa el botón ⛶ de la esquina superior derecha.</div>
                    @endauth
                </div>
                <script>
                    (function () {
                        const caja = document.getElementById('reproductor');
                        const video = caja.querySelector('video');
                        const marca = document.getElementById('marca-video');

                        if (marca) {
                            const mover = () => {
                                marca.style.left = (4 + Math.random() * 50) + '%';
                                marca.style.top = (8 + Math.random() * 58) + '%'; // lejos de la barra de controles
                            };
                            setInterval(mover, 9000);
                        }

                        // La pantalla completa se hace sobre la caja (no sobre el video) para que la marca siga visible.
                        const boton = document.getElementById('pantalla-completa');
                        const elementoCompleto = () => document.fullscreenElement || document.webkitFullscreenElement;
                        const salir = () => (document.exitFullscreen || document.webkitExitFullscreen).call(document);
                        const entrar = () => (caja.requestFullscreen || caja.webkitRequestFullscreen).call(caja);
                        const aviso = document.getElementById('aviso-pantalla');
                        let avisoTimer;

                        if (boton && (caja.requestFullscreen || caja.webkitRequestFullscreen)) {
                            boton.style.display = 'block';
                            boton.addEventListener('click', () => { elementoCompleto() ? salir() : entrar(); });
                        }

                        // Si el navegador abre la pantalla completa nativa del video (Firefox, Safari), se cierra y se avisa.
                        const alCambiar = () => {
                            if (boton && elementoCompleto() === video) {
                                Promise.resolve(salir()).catch(() => {});
                                aviso.style.display = 'block';
                                clearTimeout(avisoTimer);
                                avisoTimer = setTimeout(() => { aviso.style.display = 'none'; }, 5000);
                            }
                        };
                        document.addEventListener('fullscreenchange', alCambiar);
                        document.addEventListener('webkitfullscreenchange', alCambiar);
                    })();
                </script>
            @elseif ($urlVideo)
                <div class="overflow-hidden rounded-2xl bg-black shadow-lg">
                    <iframe src="{{ $urlVideo }}" title="{{ $leccion->titulo }}" class="aspect-video w-full" loading="lazy"
                            allow="accelerometer; gyroscope; autoplay; encrypted-media; picture-in-picture;" allowfullscreen></iframe>
                </div>
            @else
                <div class="flex h-80 items-center justify-center rounded-2xl bg-gradient-to-br from-slate-800 to-slate-600 text-center text-white shadow-lg">
                    <div class="px-6">
                        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-sky-400 text-2xl text-slate-900">▶</div>
                        <p class="mt-3 text-sm text-slate-300">El video de esta clase estará disponible muy pronto.</p>
                        @if ($videoPendiente && auth()->user()?->hasAnyRole(['admin', 'profesor']))
                            <p class="mx-auto mt-3 max-w-sm rounded-lg bg-amber-100 px-3 py-2 text-xs text-amber-900">Aviso para administración: esta clase ya tiene video cargado, pero falta conectar Cloudflare Stream en el archivo <code>.env</code>. Los alumnos no ven este aviso.</p>
                        @endif
                    </div>
                </div>
            @endif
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
                        <div class="mt-4 space-y-2">
                            @foreach ($ejercicio->archivos as $n => $ruta)
                                @auth
                                    <a href="{{ route('ejercicios.archivo', [$ejercicio, $n]) }}" class="flex items-center justify-between rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm hover:bg-sky-50">
                                        <span>📎 {{ $ejercicio->nombreArchivo($ruta) }}</span><span class="text-sky-600">Descargar</span>
                                    </a>
                                @else
                                    <div class="flex items-center justify-between rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-500">
                                        <span>📎 {{ $ejercicio->nombreArchivo($ruta) }}</span>
                                        <a href="{{ route('login') }}" class="text-sky-600 hover:underline">Ingresa para descargar</a>
                                    </div>
                                @endauth
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach

            @auth
                <div class="rv mt-6 flex flex-wrap items-center gap-3">
                    <form method="POST" action="{{ route('lecciones.completar', [$materia->slug, $leccion->id]) }}">
                        @csrf
                        <button class="rounded-lg px-6 py-3 font-semibold shadow-sm {{ $completada ? 'bg-green-100 text-green-800 hover:bg-green-200' : 'bg-sky-500 text-white hover:bg-sky-600' }}">
                            {{ $completada ? '✓ Completada (clic para desmarcar)' : '✓ Marcar como completada' }}
                        </button>
                    </form>
                    @if ($siguiente)
                        <a href="{{ route('lecciones.show', [$materia->slug, $siguiente->id]) }}" class="rounded-lg border border-sky-500 bg-white px-6 py-3 font-semibold text-sky-600 hover:bg-sky-50">Siguiente clase →</a>
                    @endif
                </div>
            @else
                <div class="rv mt-6 rounded-2xl bg-sky-50 p-5 text-sm text-slate-700">
                    ¿Te gustó la clase? <a href="{{ route('registro') }}" class="font-semibold text-sky-600 hover:underline">Crea tu cuenta gratis</a> para guardar tu progreso y acceder a todas las clases.
                </div>
            @endauth
        @else
            <div class="rv rounded-2xl bg-white p-10 text-center shadow-sm">
                <div class="text-5xl">🔒</div>
                @if (($acceso['tipo'] ?? null) === 'sin_verificar')
                    <h2 class="mt-3 text-xl font-semibold">Confirma tu correo para ver esta clase</h2>
                @else
                    <h2 class="mt-3 text-xl font-semibold">Esta clase es para suscriptores</h2>
                @endif
                @auth
                    @if (($acceso['tipo'] ?? null) === 'sin_verificar')
                        <p class="mx-auto mt-2 max-w-md text-sm text-slate-600">Te enviamos un enlace a <b>{{ auth()->user()->email }}</b>. Al confirmarlo se activa tu prueba gratuita con todas las clases.</p>
                        <a href="{{ route('verification.notice') }}" class="mt-5 inline-block rounded-lg bg-sky-500 px-6 py-3 font-semibold text-white hover:bg-sky-600">Confirmar mi correo</a>
                    @else
                        <p class="mx-auto mt-2 max-w-md text-sm text-slate-600">
                            {{ ($acceso['tipo'] ?? null) === 'pago_pendiente' ? 'No pudimos confirmar tu último pago.' : 'Tu prueba gratuita terminó o aún no tienes un plan.' }}
                            Elige un plan para seguir con todas las clases, ejercicios y documentos.
                        </p>
                        <a href="{{ route('suscripcion') }}" class="mt-5 inline-block rounded-lg bg-sky-500 px-6 py-3 font-semibold text-white hover:bg-sky-600">Ver planes y suscribirme</a>
                    @endif
                @else
                    <p class="mx-auto mt-2 max-w-md text-sm text-slate-600">Prueba {{ config('estudio.dias_de_prueba') }} días gratis y accede a todas las clases, ejercicios y documentos.</p>
                    <a href="{{ route('registro') }}" class="mt-5 inline-block rounded-lg bg-sky-500 px-6 py-3 font-semibold text-white hover:bg-sky-600">Desbloquear todo · {{ config('estudio.dias_de_prueba') }} días gratis</a>
                @endauth
                <p class="mt-3 text-xs text-slate-500">¿Quieres ver cómo son las clases? <a href="{{ route('clase-gratis') }}" class="text-sky-600 hover:underline">Mira las clases gratuitas</a>.</p>
            </div>
        @endif
    </div>

    <aside class="rv rv-r h-fit rounded-2xl bg-white p-5 shadow-sm">
        <h2 class="mb-3 font-semibold">Clases de {{ $materia->nombre }}</h2>
        <div class="space-y-1 text-sm">
            @foreach ($clases as $otra)
                <a href="{{ route('lecciones.show', [$materia->slug, $otra->id]) }}" class="flex items-center gap-2 rounded-lg px-2 py-2 hover:bg-slate-50 {{ $otra->id === $leccion->id ? 'bg-sky-50 font-semibold' : '' }}">
                    <span class="w-5 text-center text-xs text-slate-400">{{ $loop->iteration }}</span>
                    <span class="flex-1">{{ $otra->titulo }}</span>
                    @if ($completadas->contains($otra->id))
                        <span class="text-green-600" title="Completada">✓</span>
                    @elseif ($otra->es_gratis)
                        <span class="text-xs text-green-600">Gratis</span>
                    @elseif (! $tieneAcceso)
                        <span class="text-slate-300">🔒</span>
                    @endif
                </a>
            @endforeach
        </div>

        @if ($tieneAcceso)
            <div class="mt-5 border-t border-slate-100 pt-4">
                <h2 class="mb-1 font-semibold">💬 Dudas de esta clase</h2>
                <p class="text-xs text-slate-500">{{ $dudas }} {{ $dudas === 1 ? 'pregunta' : 'preguntas' }} en el foro.</p>
                <div class="mt-3 flex flex-col gap-2 text-sm">
                    @if ($dudas > 0)<a href="{{ route('foro.index', ['slug' => $materia->slug, 'leccion' => $leccion->id]) }}" class="text-sky-600 hover:underline">Ver las preguntas</a>@endif
                    @if (auth()->user()->foro_silenciado)
                        <span class="text-xs text-slate-500">Tu cuenta solo puede leer el foro.</span>
                    @else
                        <a href="{{ route('foro.crear', ['slug' => $materia->slug, 'leccion' => $leccion->id]) }}" class="rounded-lg bg-sky-500 px-3 py-2 text-center font-semibold text-white hover:bg-sky-600">Hacer una pregunta</a>
                    @endif
                </div>
            </div>
        @endif
    </aside>
</div>
@endsection
