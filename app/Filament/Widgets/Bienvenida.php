<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Documentos\DocumentoResource;
use App\Filament\Resources\Leccions\LeccionResource;
use App\Filament\Resources\Materias\MateriaResource;
use Filament\Widgets\Widget;

/** Saludo y accesos rápidos a lo que más se hace. */
class Bienvenida extends Widget
{
    protected static ?int $sort = 0;

    protected string $view = 'filament.widgets.bienvenida';

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $usuario = auth()->user();
        $hora = (int) now('America/Argentina/Buenos_Aires')->format('G');
        $saludo = $hora < 6 ? 'Buenas noches' : ($hora < 13 ? 'Buenos días' : ($hora < 20 ? 'Buenas tardes' : 'Buenas noches'));

        $atajos = [
            ['texto' => 'Nueva lección', 'icono' => 'heroicon-o-play-circle', 'url' => LeccionResource::getUrl('create')],
            ['texto' => 'Subir documento', 'icono' => 'heroicon-o-document-arrow-up', 'url' => DocumentoResource::getUrl('create')],
        ];

        if ($usuario->hasRole('admin')) {
            array_unshift($atajos, ['texto' => 'Nueva materia', 'icono' => 'heroicon-o-book-open', 'url' => MateriaResource::getUrl('create')]);
        }

        return [
            'saludo' => $saludo,
            'nombre' => collect(preg_split('/\s+/', trim($usuario->name)))->first(fn ($palabra) => ! preg_match('/^(prof|profe|profesor|profesora|dr|dra|lic|ing|mg|sr|sra)\.?$/i', $palabra)) ?? $usuario->name,
            'rol' => $usuario->hasRole('admin') ? 'Administración' : 'Equipo docente',
            'fecha' => ucfirst(now('America/Argentina/Buenos_Aires')->translatedFormat('l j \d\e F')),
            'atajos' => $atajos,
        ];
    }
}
