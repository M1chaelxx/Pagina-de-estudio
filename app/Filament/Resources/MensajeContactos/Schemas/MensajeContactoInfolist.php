<?php

namespace App\Filament\Resources\MensajeContactos\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MensajeContactoInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Mensaje recibido')->columns(2)->columnSpanFull()->schema([
                TextEntry::make('nombre')->label('Nombre'),
                TextEntry::make('email')->label('Correo')->copyable(),
                TextEntry::make('created_at')->label('Recibido')->dateTime('d/m/Y H:i'),
                TextEntry::make('mensaje')->label('Mensaje')->columnSpanFull()->prose(),
            ]),
        ]);
    }
}
