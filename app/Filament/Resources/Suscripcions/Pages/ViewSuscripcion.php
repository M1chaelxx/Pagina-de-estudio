<?php

namespace App\Filament\Resources\Suscripcions\Pages;

use App\Exceptions\MercadoPagoException;
use App\Filament\Resources\Suscripcions\SuscripcionResource;
use App\Services\MercadoPago;
use App\Services\SuscripcionService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewSuscripcion extends ViewRecord
{
    protected static string $resource = SuscripcionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sincronizar')
                ->label('Sincronizar con Mercado Pago')
                ->icon('heroicon-o-arrow-path')
                ->visible(fn () => MercadoPago::configurado() && filled($this->record->mp_preapproval_id))
                ->action(function (SuscripcionService $servicio) {
                    try {
                        $servicio->sincronizar($this->record);
                        $servicio->sincronizarPagos($this->record->refresh());
                        $this->record->refresh();
                        Notification::make()->title('Suscripción actualizada')->success()->send();
                    } catch (MercadoPagoException $e) {
                        Notification::make()->title('No se pudo sincronizar')->body($e->getMessage())->danger()->send();
                    }
                }),
        ];
    }
}
