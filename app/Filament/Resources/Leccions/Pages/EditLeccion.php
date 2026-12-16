<?php

namespace App\Filament\Resources\Leccions\Pages;

use App\Filament\Resources\Leccions\LeccionResource;
use App\Services\AvisoNuevaClase;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditLeccion extends EditRecord
{
    protected static string $resource = LeccionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->modalHeading('¿Borrar esta lección?')
                ->modalDescription(fn ($record) => 'Se borrarán también sus '.$record->ejercicios()->count().' ejercicios y su video. No se puede deshacer.')
                ->modalSubmitActionLabel('Sí, borrar'),
        ];
    }

    protected function afterSave(): void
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

    protected function getRedirectUrl(): ?string
    {
        return $this->getResource()::getUrl('index');
    }
}
