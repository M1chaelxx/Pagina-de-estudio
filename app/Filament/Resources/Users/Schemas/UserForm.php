<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Datos del usuario')->columns(2)->columnSpanFull()->schema([
                TextInput::make('name')->label('Nombre')->required()->maxLength(255),
                TextInput::make('email')->label('Correo electrónico')->email()->required()->maxLength(255)->unique(ignoreRecord: true),
                TextInput::make('password')
                    ->label('Contraseña')
                    ->password()
                    ->revealable()
                    ->minLength(8)
                    ->required(fn (string $operation) => $operation === 'create')
                    ->dehydrated(fn (?string $state) => filled($state))
                    ->helperText(fn (string $operation) => $operation === 'edit' ? 'Déjala vacía para no cambiarla.' : null),
                DateTimePicker::make('trial_hasta')
                    ->label('Prueba gratuita hasta')
                    ->helperText('Se completa sola al registrarse (7 días). Cámbiala para alargar o cortar la prueba.'),
                DateTimePicker::make('acceso_cortesia_hasta')
                    ->label('Acceso de cortesía hasta')
                    ->helperText('Para regalar acceso completo (por ejemplo a un amigo o a un revisor) sin que pague.'),
                Toggle::make('foro_silenciado')
                    ->label('Silenciado en el foro')
                    ->helperText('Si lo activas, esta persona puede leer el foro pero no publicar preguntas ni respuestas.')
                    ->inline(false),
                Select::make('roles')
                    ->label('Rol')
                    ->relationship('roles', 'name')
                    ->getOptionLabelFromRecordUsing(fn ($record) => ['admin' => 'Administración', 'profesor' => 'Profesor', 'alumno' => 'Alumno'][$record->name] ?? $record->name)
                    ->multiple()
                    ->maxItems(1)
                    ->helperText('Una sola función por persona: para cambiarla, quita la actual y elige otra.')
                    ->preload()
                    ->required(),
            ]),
        ]);
    }
}
