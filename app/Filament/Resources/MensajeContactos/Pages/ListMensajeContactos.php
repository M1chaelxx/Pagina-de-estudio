<?php

namespace App\Filament\Resources\MensajeContactos\Pages;

use App\Filament\Resources\MensajeContactos\MensajeContactoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMensajeContactos extends ListRecords
{
    protected static string $resource = MensajeContactoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
