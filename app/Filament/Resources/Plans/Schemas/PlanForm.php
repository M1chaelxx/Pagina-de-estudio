<?php

namespace App\Filament\Resources\Plans\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PlanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Datos del plan')
                ->description('Si cambias el precio, solo se aplica a las suscripciones nuevas. Las que ya existen siguen pagando el precio con el que se suscribieron.')
                ->columns(2)->columnSpanFull()->schema([
                    TextInput::make('nombre')->label('Nombre')->required()->maxLength(100),
                    TextInput::make('clave')
                        ->label('Identificador')
                        ->helperText('Se usa en la dirección de pago. No lo cambies una vez creado.')
                        ->required()->maxLength(50)->alphaDash()->unique(ignoreRecord: true)
                        ->disabled(fn (string $operation) => $operation === 'edit')->dehydrated(),
                    TextInput::make('precio')->label('Precio (en pesos)')->numeric()->integer()->minValue(1)->prefix('$')->required(),
                    Select::make('meses')
                        ->label('Se cobra cada')
                        ->options([1 => 'Mes', 3 => '3 meses', 6 => '6 meses', 12 => 'Año'])
                        ->required(),
                    TextInput::make('orden')->label('Orden en la lista')->numeric()->integer()->minValue(0)->default(0)->required(),
                    Toggle::make('activo')->label('Disponible para contratar')->default(true)->inline(false),
                ]),
        ]);
    }
}
