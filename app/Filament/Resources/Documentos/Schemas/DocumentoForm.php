<?php

namespace App\Filament\Resources\Documentos\Schemas;

use App\Support\Archivos;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class DocumentoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Datos del documento')->columns(2)->columnSpanFull()->schema([
                Select::make('materia_id')
                    ->label('Materia')
                    ->relationship('materia', 'nombre', fn (Builder $query) => $query->gestionablePor(auth()->user()))
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('titulo')->label('Título')->required()->maxLength(255),
                Textarea::make('descripcion')->label('Descripción')->rows(2)->columnSpanFull(),
                FileUpload::make('archivo')
                    ->label('Archivo (PDF, Word, Excel o PowerPoint)')
                    ->required()
                    ->disk(Archivos::disco())
                    ->directory('documentos')
                    ->visibility('private')
                    ->acceptedFileTypes([
                        'application/pdf',
                        'application/msword',
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                        'application/vnd.ms-excel',
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'application/vnd.ms-powerpoint',
                        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                    ])
                    ->maxSize(51200)
                    ->helperText('PDF, Word, Excel o PowerPoint, hasta 50 MB.')
                    ->validationMessages(['mimetypes' => 'Solo se aceptan archivos PDF, Word, Excel o PowerPoint.'])
                    ->storeFileNamesIn('nombre_original')
                    ->downloadable()
                    ->columnSpanFull(),
                Toggle::make('con_marca_agua')
                    ->label('Con marca de agua')
                    ->helperText('Solo PDF: al descargarlo, cada página lleva el nombre del alumno y la fecha. Si no se puede estampar, se entrega el original.')
                    ->default(true)
                    ->inline(false),
                Toggle::make('publicado')->label('Publicado (visible para los alumnos)')->default(true)->inline(false),
            ]),
        ]);
    }
}
