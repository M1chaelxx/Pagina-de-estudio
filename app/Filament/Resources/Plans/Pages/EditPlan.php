<?php

namespace App\Filament\Resources\Plans\Pages;

use App\Filament\Resources\Plans\PlanResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPlan extends EditRecord
{
    protected static string $resource = PlanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->disabled(fn ($record) => $record->suscripciones()->exists())
                ->tooltip(fn ($record) => $record->suscripciones()->exists() ? 'No se puede borrar: hay suscripciones con este plan. Desactívalo para que no se ofrezca más.' : null)
                ->modalHeading('¿Borrar este plan?')
                ->modalDescription('Dejará de ofrecerse. No se puede deshacer.')
                ->modalSubmitActionLabel('Sí, borrar'),
        ];
    }

    protected function getRedirectUrl(): ?string
    {
        return $this->getResource()::getUrl('index');
    }
}
