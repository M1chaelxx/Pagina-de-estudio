<?php

namespace App\Filament\Widgets;

use App\Models\Documento;
use App\Models\Ejercicio;
use App\Models\Leccion;
use App\Models\Materia;
use App\Models\Pago;
use App\Models\Suscripcion;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class Resumen extends StatsOverviewWidget
{
    protected ?string $heading = 'Resumen';

    protected function getStats(): array
    {
        $usuario = auth()->user();
        $stats = [];

        if ($usuario->hasRole('admin')) {
            $stats[] = Stat::make('Alumnos', User::role('alumno')->count())
                ->description('Registrados en el sitio')
                ->icon('heroicon-o-users');
        }

        if ($usuario->hasRole('admin')) {
            $cobrado = Pago::where('estado', 'aprobado')->whereBetween('pagado_en', [now()->startOfMonth(), now()->endOfMonth()])->sum('monto');
            $enPrueba = User::role('alumno')->where('trial_hasta', '>', now())
                ->whereDoesntHave('suscripciones', fn ($q) => $q->where('estado', 'activa'))->count();

            $stats[] = Stat::make('Suscripciones activas', Suscripcion::where('estado', 'activa')->count())
                ->description($enPrueba.' alumnos en prueba gratuita')
                ->icon('heroicon-o-credit-card');
            $stats[] = Stat::make('Cobrado este mes', '$'.number_format($cobrado, 0, ',', '.'))
                ->description('Pagos aprobados')
                ->icon('heroicon-o-banknotes');
        }

        return [
            ...$stats,
            Stat::make('Materias', Materia::gestionablePor($usuario)->count())
                ->description(Materia::gestionablePor($usuario)->where('publicada', true)->count().' publicadas')
                ->icon('heroicon-o-book-open'),
            Stat::make('Lecciones', Leccion::gestionablePor($usuario)->count())
                ->description(Leccion::gestionablePor($usuario)->where('publicada', true)->count().' publicadas')
                ->icon('heroicon-o-play-circle'),
            Stat::make('Ejercicios', Ejercicio::gestionablePor($usuario)->count())
                ->icon('heroicon-o-pencil-square'),
            Stat::make('Documentos', Documento::gestionablePor($usuario)->count())
                ->icon('heroicon-o-document-text'),
        ];
    }
}
