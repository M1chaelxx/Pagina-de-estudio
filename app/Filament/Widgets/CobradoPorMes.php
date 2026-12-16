<?php

namespace App\Filament\Widgets;

use App\Models\Pago;
use Filament\Widgets\ChartWidget;

class CobradoPorMes extends ChartWidget
{
    protected static ?int $sort = 5;

    protected ?string $heading = 'Cobrado por mes (pesos)';

    protected ?string $maxHeight = '240px';

    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        return auth()->user()?->hasRole('admin') ?? false;
    }

    protected function getData(): array
    {
        $pagos = Pago::where('estado', 'aprobado')->where('pagado_en', '>=', now()->subMonths(5)->startOfMonth())->get(['monto', 'pagado_en'])
            ->groupBy(fn ($p) => $p->pagado_en->format('Y-m'))->map->sum('monto');
        $meses = collect(range(5, 0))->map(fn ($m) => now()->startOfMonth()->subMonths($m));

        return [
            'datasets' => [[
                'label' => 'Cobrado',
                'data' => $meses->map(fn ($m) => (float) ($pagos[$m->format('Y-m')] ?? 0))->all(),
                'backgroundColor' => '#10b981',
                'borderRadius' => 6,
            ]],
            'labels' => $meses->map(fn ($m) => ucfirst($m->translatedFormat('M Y')))->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return ['plugins' => ['legend' => ['display' => false]], 'scales' => ['y' => ['beginAtZero' => true, 'suggestedMax' => 10000, 'ticks' => ['precision' => 0]]]];
    }
}
