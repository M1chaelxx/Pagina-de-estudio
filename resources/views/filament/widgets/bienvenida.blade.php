<x-filament-widgets::widget>
    <x-filament::section>
        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:1rem;">
            <div>
                <p style="font-size:.8rem;opacity:.65;">{{ $fecha }} · {{ $rol }}</p>
                <h2 style="font-size:1.5rem;font-weight:700;line-height:1.2;margin-top:.15rem;">{{ $saludo }}, {{ $nombre }} 👋</h2>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:.5rem;">
                @foreach ($atajos as $atajo)
                    <x-filament::button tag="a" :href="$atajo['url']" :icon="$atajo['icono']" size="sm">{{ $atajo['texto'] }}</x-filament::button>
                @endforeach
                <x-filament::button tag="a" href="/" target="_blank" icon="heroicon-o-globe-alt" color="gray" size="sm">Ver el sitio</x-filament::button>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
