<?php

namespace App\Filament\Resources\Suscripcions\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SuscripcionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Suscripción')->columns(2)->columnSpanFull()->schema([
                TextEntry::make('user.name')->label('Alumno'),
                TextEntry::make('user.email')->label('Correo')->copyable(),
                TextEntry::make('plan.nombre')->label('Plan'),
                TextEntry::make('monto')->label('Monto que paga')->formatStateUsing(fn ($state) => '$'.number_format($state, 0, ',', '.')),
                TextEntry::make('estado')->label('Estado')->badge(),
                TextEntry::make('mp_estado')->label('Estado en Mercado Pago')->placeholder('—'),
                TextEntry::make('acceso_hasta')->label('Acceso pagado hasta')->dateTime('d/m/Y')->placeholder('—'),
                TextEntry::make('proximo_cobro')->label('Próximo cobro')->dateTime('d/m/Y')->placeholder('—'),
                TextEntry::make('cancelada_en')->label('Cancelada el')->dateTime('d/m/Y')->placeholder('—'),
                TextEntry::make('mp_preapproval_id')->label('ID en Mercado Pago')->copyable()->placeholder('—'),
            ]),
        ]);
    }
}
