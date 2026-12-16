<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function afterCreate(): void
    {
        // Las cuentas creadas por administración ya vienen con el correo confirmado.
        $this->record->forceFill(['email_verified_at' => now()])->save();

        // Un alumno nuevo creado desde el panel recibe la prueba gratuita, como si se hubiera registrado.
        if ($this->record->hasRole('alumno') && $this->record->trial_hasta === null) {
            $this->record->forceFill(['trial_hasta' => now()->addDays((int) config('estudio.dias_de_prueba', 7))])->save();
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
