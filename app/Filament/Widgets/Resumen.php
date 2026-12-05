<?php

namespace App\Filament\Widgets;

use App\Models\Documento;
use App\Models\Ejercicio;
use App\Models\Leccion;
use App\Models\Materia;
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
