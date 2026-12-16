<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->hidden(fn ($record) => $record->is(auth()->user()))
                ->disabled(fn ($record) => $record->suscripciones()->exists())
                ->tooltip(fn ($record) => $record->suscripciones()->exists() ? 'No se puede borrar: tiene suscripciones y pagos registrados. Quítale el acceso en lugar de borrarla.' : null)
                ->modalHeading('¿Borrar esta cuenta?')
                ->modalDescription(fn ($record) => 'Se borrarán también sus avances, sus preguntas y respuestas del foro y sus preferencias. No se puede deshacer.')
                ->modalSubmitActionLabel('Sí, borrar la cuenta'),
        ];
    }

    protected function getRedirectUrl(): ?string
    {
        return $this->getResource()::getUrl('index');
    }
}
