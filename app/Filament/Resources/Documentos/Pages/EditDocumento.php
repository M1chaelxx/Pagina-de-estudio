<?php

namespace App\Filament\Resources\Documentos\Pages;

use App\Filament\Resources\Documentos\DocumentoResource;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditDocumento extends EditRecord
{
    protected static string $resource = DocumentoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->modalHeading('¿Borrar este documento?')
                ->modalDescription('Los alumnos dejarán de poder descargarlo. No se puede deshacer.')
                ->modalSubmitActionLabel('Sí, borrar'),
        ];
    }

    protected function afterSave(): void
    {
        if ($this->record->con_marca_agua && $this->record->esPdf() && $this->record->marca_agua_ok === false) {
            Notification::make()
                ->title('Este PDF no se puede estampar con el nombre del alumno')
                ->body('Suele pasar si tiene contraseña o está dañado. Si lo dejas así, los alumnos lo descargan SIN marca de agua. Quítale la protección y súbelo de nuevo, o desactiva «Con marca de agua» si es a propósito.')
                ->warning()
                ->persistent()
                ->send();
        }
    }

    protected function getRedirectUrl(): ?string
    {
        return $this->getResource()::getUrl('index');
    }
}
