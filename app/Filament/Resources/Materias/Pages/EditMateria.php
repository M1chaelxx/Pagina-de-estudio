<?php

namespace App\Filament\Resources\Materias\Pages;

use App\Filament\Resources\Materias\MateriaResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMateria extends EditRecord
{
    protected static string $resource = MateriaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->modalHeading('¿Borrar esta materia?')
                ->modalDescription(fn ($record) => 'Se borrarán también sus '.$record->lecciones()->count().' lecciones (con sus ejercicios y videos), sus '.$record->documentos()->count().' documentos y todas las preguntas de su foro. No se puede deshacer.')
                ->modalSubmitActionLabel('Sí, borrar todo'),
        ];
    }

    protected function getRedirectUrl(): ?string
    {
        return $this->getResource()::getUrl('index');
    }
}
