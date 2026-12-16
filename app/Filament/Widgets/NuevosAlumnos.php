<?php

namespace App\Filament\Widgets;

use App\Models\User;
use Filament\Widgets\ChartWidget;

class NuevosAlumnos extends ChartWidget
{
    protected static ?int $sort = 4;

    protected ?string $heading = 'Nuevos alumnos (últimos 30 días)';

    protected ?string $maxHeight = '240px';

    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        return auth()->user()?->hasRole('admin') ?? false;
    }

    protected function getData(): array
    {
        $altas = User::role('alumno')->where('created_at', '>=', now()->subDays(29)->startOfDay())->pluck('created_at')
            ->countBy(fn ($d) => $d->format('Y-m-d'));
        $dias = collect(range(29, 0))->map(fn ($d) => now()->subDays($d));

        return [
            'datasets' => [[
                'label' => 'Altas',
                'data' => $dias->map(fn ($d) => (int) ($altas[$d->format('Y-m-d')] ?? 0))->all(),
                'borderColor' => '#0ea5e9',
                'backgroundColor' => 'rgba(14,165,233,.15)',
                'fill' => true,
                'tension' => .3,
            ]],
            'labels' => $dias->map(fn ($d) => $d->format('d/m'))->all(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array
    {
        return ['plugins' => ['legend' => ['display' => false]], 'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]]];
    }
}
