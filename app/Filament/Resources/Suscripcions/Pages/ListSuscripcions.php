<?php

namespace App\Filament\Resources\Suscripcions\Pages;

use App\Filament\Resources\Suscripcions\SuscripcionResource;
use Filament\Resources\Pages\ListRecords;

class ListSuscripcions extends ListRecords
{
    protected static string $resource = SuscripcionResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
