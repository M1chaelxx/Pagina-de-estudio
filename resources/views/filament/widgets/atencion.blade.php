<x-filament-widgets::widget>
    <x-filament::section heading="Requiere tu atención" icon="heroicon-o-bell-alert" :compact="true">
        @if (count($items) === 0)
            <div style="display:flex;align-items:center;gap:.75rem;">
                <x-filament::icon icon="heroicon-o-check-circle" style="width:1.75rem;height:1.75rem;color:#10b981;" />
                <div>
                    <p style="font-weight:600;">Todo al día</p>
                    <p style="font-size:.85rem;opacity:.65;">No hay nada pendiente por revisar ahora mismo.</p>
                </div>
            </div>
        @else
            <ul style="display:grid;gap:.5rem;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));">
                @foreach ($items as $item)
                    <li>
                        <a href="{{ $item['url'] }}" style="display:flex;align-items:center;gap:.75rem;padding:.65rem .8rem;border:1px solid rgba(128,128,128,.25);border-radius:.6rem;transition:background .15s;" onmouseover="this.style.background='rgba(128,128,128,.08)'" onmouseout="this.style.background='transparent'">
                            <x-filament::icon :icon="$item['icono']" style="width:1.4rem;height:1.4rem;flex:none;color:{{ ['danger' => '#e11d48', 'warning' => '#d97706', 'gray' => '#64748b'][$item['color']] ?? '#64748b' }};" />
                            <span style="font-size:.9rem;font-weight:500;">{{ $item['texto'] }}</span>
                            <x-filament::icon icon="heroicon-m-chevron-right" style="width:1rem;height:1rem;margin-left:auto;opacity:.4;" />
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
