<?php

namespace App\Filament\Resources\MensajeContactos\Pages;

use App\Filament\Resources\MensajeContactos\MensajeContactoResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\ViewRecord;

class ViewMensajeContacto extends ViewRecord
{
    protected static string $resource = MensajeContactoResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        // Al abrirlo, queda marcado como leído.
        if (! $this->record->leido) {
            $this->record->update(['leido' => true]);
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->modalHeading('¿Borrar este mensaje?')->modalSubmitActionLabel('Sí, borrar')->successRedirectUrl(static::getResource()::getUrl('index')),
        ];
    }
}
