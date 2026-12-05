<?php

namespace App\Filament\Resources\Ejercicios\Pages;

use App\Filament\Resources\Ejercicios\EjercicioResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEjercicio extends CreateRecord
{
    protected static string $resource = EjercicioResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
