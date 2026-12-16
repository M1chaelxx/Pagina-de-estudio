@php
    $clave = $getState();
    $nombre = $field->getNombreVideo();
    $tamano = $field->getTamanoVideo();
    $caja = 'border:1px solid rgba(128,128,128,.35);border-radius:.75rem;padding:.75rem 1rem;';
    $nota = 'font-size:.75rem;opacity:.7;margin-top:.5rem;';
@endphp
<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div x-data="subidaDeVideo(@js($field->configuracionDeSubida()))" style="display:flex;flex-direction:column;gap:.75rem;">
        @if (filled($clave))
            <div style="{{ $caja }}display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.75rem;">
                <div>
                    <div style="font-weight:600;">🎬 {{ $nombre ?: 'Video cargado' }}</div>
                    @if ($tamano)<div style="font-size:.75rem;opacity:.7;">{{ $tamano < 1048576 ? number_format($tamano / 1024, 0, ',', '.').' KB' : number_format($tamano / 1048576, 1, ',', '.').' MB' }} · guardado en la nube</div>@endif
                </div>
                <x-filament::button type="button" color="danger" size="sm" outlined x-on:click="quitar()">Quitar video</x-filament::button>
            </div>
            <p style="{{ $nota }}">Para cambiarlo, quita este video y sube otro. Los cambios se aplican cuando guardas el formulario.</p>
        @else
            <div x-show="estado !== 'subiendo'">
                <input type="file" x-ref="archivo" accept="video/mp4,video/webm,.mp4,.webm" x-on:change="elegir($event)" style="{{ $caja }}width:100%;cursor:pointer;">
                <p style="{{ $nota }}">MP4 o WebM. Conviene comprimirlo antes con HandBrake (720p, «Web optimized»). Se sube directo a la nube, por partes si es grande.</p>
            </div>
        @endif

        <div x-show="estado === 'subiendo'" x-cloak style="display:none;">
            <div style="height:.75rem;width:100%;overflow:hidden;border-radius:999px;background:rgba(128,128,128,.25);">
                <div style="height:100%;border-radius:999px;background:#0ea5e9;transition:width .2s;" x-bind:style="`width:${progreso}%`"></div>
            </div>
            <div style="display:flex;align-items:center;justify-content:space-between;gap:.75rem;margin-top:.5rem;font-size:.8rem;">
                <span x-text="`Subiendo… ${progreso}%` + (partes ? ` (parte ${parteActual} de ${partes})` : '')"></span>
                <x-filament::button type="button" color="gray" size="xs" x-on:click="cancelar()">Cancelar</x-filament::button>
            </div>
            <p style="font-size:.75rem;color:#b45309;margin-top:.5rem;">No cierres ni recargues esta página hasta que termine. Cuando llegue a 100 %, guarda el formulario.</p>
        </div>

        <p x-show="estado === 'listo'" x-cloak style="display:none;border-radius:.5rem;background:#dcfce7;color:#166534;padding:.5rem .75rem;font-size:.875rem;">✅ Video subido. Guarda el formulario (botón Crear o Guardar cambios) para dejarlo asociado a la clase. Mientras la clase esté en borrador, los alumnos no la ven.</p>
        <p x-show="error" x-cloak x-text="error" style="display:none;border-radius:.5rem;background:#fee2e2;color:#991b1b;padding:.5rem .75rem;font-size:.875rem;"></p>
    </div>
</x-dynamic-component>
