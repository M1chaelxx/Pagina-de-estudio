<?php

namespace App\Filament\Resources\Leccions\Pages;

use App\Filament\Resources\Leccions\LeccionResource;
use App\Services\AvisoNuevaClase;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateLeccion extends CreateRecord
{
    protected static string $resource = LeccionResource::class;

    protected function afterCreate(): void
    {
        if ($this->data['avisar_alumnos'] ?? false) {
            $enviados = app(AvisoNuevaClase::class)->enviar($this->record);

            if ($enviados > 0) {
                Notification::make()->title("Aviso enviado a {$enviados} alumnos")->success()->send();
            } elseif ($this->record->aviso_enviado_en === null) {
                Notification::make()->title('No se envió el aviso por correo')
                    ->body($this->record->publicada && $this->record->materia?->publicada
                        ? 'No hay alumnos con acceso que acepten avisos.'
                        : 'La clase o su materia todavía no están publicadas. Publícalas y guarda de nuevo para avisar.')
                    ->warning()->send();
            }
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
