<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Documentos\DocumentoResource;
use App\Filament\Resources\Ejercicios\EjercicioResource;
use App\Filament\Resources\Leccions\LeccionResource;
use App\Filament\Resources\Materias\MateriaResource;
use App\Models\Documento;
use App\Models\Ejercicio;
use App\Models\Leccion;
use App\Models\Materia;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Cuánto contenido hay cargado (de cada profesor, o de todo para el administrador). */
class Contenido extends StatsOverviewWidget
{
    protected static ?int $sort = 6;

    protected ?string $heading = 'Contenido';

    protected ?string $pollingInterval = null;

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $u = auth()->user();

        return [
            Stat::make('Materias', Materia::gestionablePor($u)->count())
                ->description(Materia::gestionablePor($u)->where('publicada', true)->count().' publicadas')
                ->icon('heroicon-o-book-open')->url(MateriaResource::getUrl('index')),
            Stat::make('Lecciones', Leccion::gestionablePor($u)->count())
                ->description(Leccion::gestionablePor($u)->where('publicada', true)->count().' publicadas')
                ->icon('heroicon-o-play-circle')->url(LeccionResource::getUrl('index')),
            Stat::make('Ejercicios', Ejercicio::gestionablePor($u)->count())
                ->icon('heroicon-o-pencil-square')->url(EjercicioResource::getUrl('index')),
            Stat::make('Documentos', Documento::gestionablePor($u)->count())
                ->icon('heroicon-o-document-text')->url(DocumentoResource::getUrl('index')),
        ];
    }
}
