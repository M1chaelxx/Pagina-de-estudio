<?php

namespace App\Filament\Resources\Leccions\Pages;

use App\Filament\Resources\Leccions\LeccionResource;
use Filament\Resources\Pages\CreateRecord;

class CreateLeccion extends CreateRecord
{
    protected static string $resource = LeccionResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
