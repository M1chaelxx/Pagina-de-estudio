<?php

namespace App\Filament\Widgets;

use App\Models\Pago;
use App\Models\Suscripcion;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Cifras del negocio: solo para administración. */
class Resumen extends StatsOverviewWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Resumen del negocio';

    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        return auth()->user()?->hasRole('admin') ?? false;
    }

    protected function getStats(): array
    {
        $inicioMes = now()->startOfMonth();
        $cobrado = (float) Pago::where('estado', 'aprobado')->whereBetween('pagado_en', [$inicioMes, now()->endOfMonth()])->sum('monto');
        $mesPasado = (float) Pago::where('estado', 'aprobado')
            ->whereBetween('pagado_en', [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()])->sum('monto');

        [$descripcion, $icono, $color] = match (true) {
            $mesPasado <= 0 && $cobrado <= 0 => ['Sin cobros todavía este mes', null, 'gray'],
            $mesPasado <= 0 => ['Primer mes con cobros', 'heroicon-m-arrow-trending-up', 'success'],
            $cobrado >= $mesPasado => ['+'.round(($cobrado - $mesPasado) / $mesPasado * 100).' % frente al mes pasado', 'heroicon-m-arrow-trending-up', 'success'],
            default => [round(($cobrado - $mesPasado) / $mesPasado * 100).' % frente al mes pasado', 'heroicon-m-arrow-trending-down', 'danger'],
        };

        // Cobros por día de los últimos 14 días (la mini gráfica de la tarjeta).
        $porDia = Pago::where('estado', 'aprobado')->where('pagado_en', '>=', now()->subDays(13)->startOfDay())->get(['monto', 'pagado_en'])
            ->groupBy(fn ($p) => $p->pagado_en->format('Y-m-d'))->map->sum('monto');
        $serie = collect(range(13, 0))->map(fn ($d) => (float) ($porDia[now()->subDays($d)->format('Y-m-d')] ?? 0))->all();

        $enPrueba = User::role('alumno')->whereNotNull('email_verified_at')->where('trial_hasta', '>', now())
            ->whereDoesntHave('suscripciones', fn ($q) => $q->where('estado', 'activa'))->count();

        $altas = User::role('alumno')->where('created_at', '>=', now()->subDays(6)->startOfDay())->pluck('created_at')
            ->countBy(fn ($d) => $d->format('Y-m-d'));
        $serieAltas = collect(range(6, 0))->map(fn ($d) => (int) ($altas[now()->subDays($d)->format('Y-m-d')] ?? 0))->all();

        return [
            Stat::make('Cobrado este mes', '$'.number_format($cobrado, 0, ',', '.'))
                ->description($descripcion)->descriptionIcon($icono)->color($color)->chart($serie),
            Stat::make('Suscripciones activas', Suscripcion::where('estado', 'activa')->count())
                ->description('Pagando hoy')->icon('heroicon-o-credit-card')->color('primary'),
            Stat::make('En prueba gratuita', $enPrueba)
                ->description('Posibles suscriptores')->icon('heroicon-o-clock')->color('warning'),
            Stat::make('Alumnos', User::role('alumno')->count())
                ->description(array_sum($serieAltas).' '.(array_sum($serieAltas) === 1 ? 'nuevo' : 'nuevos').' en 7 días')->icon('heroicon-o-users')->chart($serieAltas),
        ];
    }
}
