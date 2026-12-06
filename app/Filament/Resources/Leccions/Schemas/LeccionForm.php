<?php

namespace App\Filament\Resources\Leccions\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class LeccionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Datos de la lección')->columns(2)->columnSpanFull()->schema([
                Select::make('materia_id')
                    ->label('Materia')
                    ->relationship('materia', 'nombre', fn (Builder $query) => $query->gestionablePor(auth()->user()))
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('titulo')->label('Título')->required()->maxLength(255),
                Textarea::make('descripcion')->label('Descripción')->rows(3)->columnSpanFull(),
                TextInput::make('orden')->label('Número de orden en la materia')->numeric()->integer()->minValue(0)->default(0)->required(),
                TextInput::make('duracion_minutos')->label('Duración (minutos)')->numeric()->minValue(1),
                TextInput::make('video_id')
                    ->label('ID del video (Cloudflare Stream)')
                    ->helperText('Por ahora déjalo vacío: la subida de videos se conecta en la Etapa 6.')
                    ->maxLength(255)
                    ->columnSpanFull(),
                Toggle::make('es_gratis')->label('Clase gratuita de muestra')->inline(false),
                Toggle::make('publicada')->label('Publicada (visible para los alumnos)')->inline(false),
            ]),
        ]);
    }
}
